<?php
defined('BASEPATH') OR exit('No direct script access allowed');

// CECON: tareas registradas por los supervisores y su descargo. Solo escriben aprobar un descargo y marcar que un cliente no aplica un día.
class Cecon extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        if (!$this->session->userdata('id_usu')) { redirect('login'); exit; }
        require_once APPPATH.'libraries/Almacen_acceso.php';
        if (!Almacen_acceso::puede_operaciones($this->session->userdata('tipo_usu'), $this->session->userdata('id_usu'))) {
            show_error('Tu rol no tiene permiso para este módulo.', 403); exit;
        }
        $this->load->library('layout');
        $this->load->model('Cecon_model');
        $this->load->model('General_model');
        $this->db->db_debug = false;
        if (!$this->session->userdata('cecon_token')) $this->session->set_userdata('cecon_token', bin2hex(random_bytes(32)));
    }

    public function index()
    {
        if (!$this->Cecon_model->disponible()) { show_error('CECON aún no está disponible: faltan las tablas de tareas.', 503); exit; }
        $vista = $this->input->get('vista');
        $vista = is_string($vista) && isset(Cecon_model::vistas()[$vista]) ? $vista : 'PENDING';
        $this->layout->view('cecon/index', array(
            'menu_tables' => $this->General_model->get_tables_active(),
            'tareas'      => $this->Cecon_model->listar($vista),
            'conteos'     => $this->Cecon_model->conteos(),
            'vista'       => $vista,
            'token'       => $this->session->userdata('cecon_token'),
        ));
    }

    // Aprueba el descargo de una tarea (DISCHARGED -> COMPLETED). Responde JSON.
    public function aprobar()
    {
        $json = function ($datos, $codigo = 200) {
            $this->output->set_status_header($codigo)->set_content_type('application/json', 'utf-8')
                ->set_header('Cache-Control: no-store')->set_output(json_encode($datos, JSON_UNESCAPED_UNICODE));
        };
        if ($this->input->method() !== 'post') { $json(array('error' => 'Método no permitido.'), 405); return; }
        $token = $this->input->post('token');
        if (!is_string($token) || !hash_equals((string) $this->session->userdata('cecon_token'), $token)) { $json(array('error' => 'La sesión venció. Actualice la página.'), 403); return; }
        $id = $this->input->post('id');
        if (!is_string($id) || !ctype_digit($id) || (int) $id === 0) { $json(array('error' => 'Tarea inválida.'), 400); return; }
        $r = $this->Cecon_model->aprobar((int) $id);
        if ($r === 'ok') { $json(array('ok' => true)); return; }
        if ($r === 'no_existe') { $json(array('error' => 'La tarea no existe.'), 404); return; }
        if ($r === 'estado') { $json(array('error' => 'Esta tarea ya no está pendiente de aprobación (puede que otra persona la haya aprobado). Actualice la página.'), 409); return; }
        $json(array('error' => 'No se pudo aprobar la tarea.'), 500);
    }

    // Monitor de asistencia: qué clientes y supervisores registraron la asistencia del día y cuáles faltan.
    public function asistencia()
    {
        $this->load->model('Cecon_asistencia_model');
        if (!$this->Cecon_asistencia_model->disponible()) { show_error('El monitor de asistencia aún no está disponible: faltan las tablas de asistencia.', 503); exit; }
        $hoy = Cecon_asistencia_model::hoy();
        $fecha = Cecon_asistencia_model::fecha_valida($this->input->get('fecha')) ?: $hoy;
        if ($fecha > $hoy) $fecha = $hoy;
        $vista = $this->input->get('vista');
        $vista = is_string($vista) && isset(Cecon_asistencia_model::VISTAS[$vista]) ? $vista : 'sin';
        $clientes = $this->Cecon_asistencia_model->clientes($fecha);
        $supervisores = Cecon_asistencia_model::supervisores($clientes);
        $resumen = Cecon_asistencia_model::resumen($clientes, $supervisores);
        $conteos = array('sin' => $resumen['sin'], 'con' => $resumen['con'], 'no_aplica' => $resumen['no_aplica'], 'todos' => $resumen['total'], 'supervisores' => count($supervisores));
        if ($vista === 'sin') $clientes = array_values(array_filter($clientes, function ($c) { return !$c->registrada && !$c->no_aplica; }));
        elseif ($vista === 'no_aplica') $clientes = array_values(array_filter($clientes, function ($c) { return $c->no_aplica; }));
        elseif ($vista === 'con') $clientes = array_values(array_filter($clientes, function ($c) { return $c->registrada; }));
        $this->layout->view('cecon/asistencia', array('menu_tables' => $this->General_model->get_tables_active(), 'fecha' => $fecha, 'hoy' => $hoy,
            'vista' => $vista, 'clientes' => $clientes, 'supervisores' => $supervisores, 'resumen' => $resumen, 'conteos' => $conteos,
            'puede_marcar' => $this->puede_marcar(), 'token' => $this->session->userdata('cecon_token')));
    }

    private function puede_marcar() { return Almacen_acceso::puede_operaciones($this->session->userdata('tipo_usu'), $this->session->userdata('id_usu')) && $this->Cecon_asistencia_model->permite_no_aplica(); }

    // Marca (accion=marcar) o desmarca (accion=quitar) clientes que no aplican un día. Responde JSON.
    public function asistencia_no_aplica()
    {
        $this->load->model('Cecon_asistencia_model');
        $json = function ($datos, $codigo = 200) {
            $this->output->set_status_header($codigo)->set_content_type('application/json', 'utf-8')
                ->set_header('Cache-Control: no-store')->set_output(json_encode($datos, JSON_UNESCAPED_UNICODE));
        };
        if ($this->input->method() !== 'post') { $json(array('error' => 'Método no permitido.'), 405); return; }
        $token = $this->input->post('token');
        if (!is_string($token) || !hash_equals((string) $this->session->userdata('cecon_token'), $token)) { $json(array('error' => 'La sesión venció. Actualice la página.'), 403); return; }
        if (!$this->puede_marcar()) { $json(array('error' => 'No tiene permiso para marcar clientes que no aplican.'), 403); return; }
        $fecha = Cecon_asistencia_model::fecha_valida($this->input->post('fecha'));
        $ids = $this->input->post('ids'); $accion = $this->input->post('accion'); $motivo = $this->input->post('motivo');
        $motivo = is_string($motivo) ? trim($motivo) : '';
        $validos = is_array($ids) && $ids && count($ids) <= 1000 && !array_filter($ids, function ($id) { return !is_string($id) || !ctype_digit($id) || (int) $id === 0; });
        if ($fecha === null || $fecha > Cecon_asistencia_model::hoy() || !$validos || !in_array($accion, array('marcar', 'quitar'), true)) { $json(array('error' => 'Solicitud inválida.'), 400); return; }
        if (mb_strlen($motivo) > 100) { $json(array('error' => 'El motivo admite hasta 100 caracteres.'), 400); return; }
        $ids = array_values(array_unique(array_map('intval', $ids)));
        $ok = $accion === 'marcar' ? $this->Cecon_asistencia_model->marcar_no_aplica($ids, $fecha, $motivo, $this->session->userdata('id_usu')) : $this->Cecon_asistencia_model->quitar_no_aplica($ids, $fecha);
        if ($ok) $json(array('ok' => true)); else $json(array('error' => 'No se pudo guardar el cambio.'), 500);
    }

    // Operarios que registró el supervisor para un cliente y día (JSON, solo administradores, sin caché).
    public function asistencia_detalle($cliente_id = '')
    {
        $this->load->model('Cecon_asistencia_model');
        $json = function ($datos, $codigo = 200) {
            $this->output->set_status_header($codigo)->set_content_type('application/json', 'utf-8')
                ->set_header('Cache-Control: no-store')->set_output(json_encode($datos, JSON_UNESCAPED_UNICODE));
        };
        $fecha = Cecon_asistencia_model::fecha_valida($this->input->get('fecha'));
        if (!ctype_digit((string) $cliente_id) || $fecha === null) { $json(array('error' => 'Solicitud inválida.'), 400); return; }
        $detalle = $this->Cecon_asistencia_model->detalle_cliente((int) $cliente_id, $fecha);
        if ($detalle === null) { $json(array('error' => 'El cliente no existe.'), 404); return; }
        $json($detalle);
    }

    // Reporte de asistencia en Excel, por fechas y supervisor. No depende de la vista abierta.
    public function asistencia_reporte()
    {
        $this->load->model('Cecon_asistencia_model');
        $desde = Cecon_asistencia_model::fecha_valida($this->input->get('desde')); $hasta = Cecon_asistencia_model::fecha_valida($this->input->get('hasta'));
        $supervisor = $this->input->get('supervisor');
        if ($desde === null || $hasta === null || $desde > $hasta || $hasta > Cecon_asistencia_model::hoy() || ($supervisor !== null && $supervisor !== '' && (!is_string($supervisor) || !ctype_digit($supervisor)))) { show_error('Revise las fechas del reporte.', 400, 'Reporte de asistencia'); return; }
        if ((new DateTime($desde))->diff(new DateTime($hasta))->days >= Cecon_asistencia_model::REPORTE_DIAS) { show_error('El reporte admite hasta '.Cecon_asistencia_model::REPORTE_DIAS.' días.', 400, 'Reporte de asistencia'); return; }
        $supervisor = $supervisor === null || $supervisor === '' ? null : (int) $supervisor;
        $this->load->library('Cecon_asistencia_excel');
        $contenido = $this->cecon_asistencia_excel->reporte($this->Cecon_asistencia_model->reporte_operarios($desde, $hasta, $supervisor), $this->Cecon_asistencia_model->reporte_clientes($desde, $hasta, $supervisor), 'Asistencia '.$desde.' a '.$hasta);
        $this->output->set_content_type('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
            ->set_header('Content-Disposition: attachment; filename="asistencia-'.$desde.($desde === $hasta ? '' : '-a-'.$hasta).'.xlsx"')
            ->set_header('Cache-Control: private, no-store')->set_header('X-Content-Type-Options: nosniff')->set_output($contenido);
    }

    // Detalle de una tarea en JSON, para la ventana de detalle. Las coordenadas y las fotos no viajan en el listado.
    public function detalle($id = '')
    {
        $json = function ($datos, $codigo = 200) {
            $this->output->set_status_header($codigo)->set_content_type('application/json', 'utf-8')
                ->set_header('Cache-Control: no-store')->set_output(json_encode($datos, JSON_UNESCAPED_UNICODE));
        };
        if (!ctype_digit((string) $id)) { $json(array('error' => 'Tarea inválida.'), 400); return; }
        $t = $this->Cecon_model->detalle((int) $id);
        if (!$t) { $json(array('error' => 'La tarea no existe.'), 404); return; }
        $estado = Cecon_model::ESTADOS[$t->status] ?? array($t->status, 'badge-secondary');
        $lat = is_numeric($t->latitude) ? (float) $t->latitude : null;
        $lng = is_numeric($t->longitude) ? (float) $t->longitude : null;
        $json(array(
            'codigo'     => $t->ticket_code,
            'estado'     => array('codigo' => $t->status, 'etiqueta' => $estado[0], 'clase' => $estado[1]),
            'categoria'  => (string) $t->categoria,
            'cliente'    => (string) $t->cliente,
            'area'       => (string) $t->area,
            'supervisor' => (string) $t->supervisor,
            'registro'   => Cecon_model::fecha($t->created_at),
            'comentario' => trim((string) $t->supervisor_comment),
            'ubicacion'  => $lat !== null && $lng !== null ? array('texto' => number_format($lat, 5, '.', '') . ', ' . number_format($lng, 5, '.', ''),
                'mapa' => 'https://www.google.com/maps?q=' . number_format($lat, 6, '.', '') . ',' . number_format($lng, 6, '.', '')) : null,
            'fotos_campo' => $t->fotos_campo,
            'cierre'     => $t->closed_at ? Cecon_model::fecha($t->closed_at) : '',
            'descargo'   => $t->descargo === null ? null : array(
                'comentario' => trim((string) $t->descargo), 'por' => (string) $t->descargo_por, 'area' => (string) $t->descargo_area,
                'hora' => Cecon_model::fecha($t->descargo_en), 'fotos' => $t->fotos_descargo),
        ));
    }
}
