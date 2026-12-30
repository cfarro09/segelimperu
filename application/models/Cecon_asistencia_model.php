<?php
defined('BASEPATH') OR exit('No direct script access allowed');

// CECON · Monitor de asistencia: qué clientes y supervisores ya registraron la asistencia de un día y, sobre todo, cuáles no.
// Solo lectura sobre app_attendances (la escribe el API). Los nombres y observaciones de los operarios solo se leen en el detalle y en el reporte.
// Lo único que escribe es la marca «no aplica» de un cliente en un día (cecon_asistencia_no_aplica).
class Cecon_asistencia_model extends CI_Model
{
    const VISTAS = array('sin' => 'Sin asistencia', 'con' => 'Con asistencia', 'no_aplica' => 'No aplica', 'todos' => 'Todos los clientes', 'supervisores' => 'Por supervisor');

    const REPORTE_DIAS = 31; // Máximo de días por reporte.

    // Días de almacen_cliente_horarios.dias en el orden de DateTime::format('w') (0 = domingo).
    const DIAS = array('dom', 'lun', 'mar', 'mie', 'jue', 'vie', 'sab');

    public function __construct() { parent::__construct(); $this->load->database(); $this->load->model('Almacen_clientes_model'); }

    public function permite_no_aplica() { return $this->db->table_exists('cecon_asistencia_no_aplica'); }

    public function disponible()
    {
        foreach (array('app_attendances', 'almacen_clientes', 'Usuarios') as $tabla) {
            if (!$this->db->table_exists($tabla)) return false;
        }
        return true;
    }

    // El día de asistencia es el día calendario en America/Lima (así lo guarda el API en attendance_date).
    public static function hoy() { return (new DateTime('now', new DateTimeZone('America/Lima')))->format('Y-m-d'); }

    public static function fecha_valida($fecha)
    {
        if (!is_string($fecha) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha)) return null;
        $d = DateTime::createFromFormat('!Y-m-d', $fecha);
        return $d && $d->format('Y-m-d') === $fecha ? $fecha : null;
    }

    // Todos los clientes activos con lo que se registró ese día (solo filas REGISTERED; las anuladas no cuentan).
    public function clientes($fecha)
    {
        $sql = "SELECT c.id, c.codigo, c.nombre, c.supervisor_id,
                       TRIM(CONCAT(COALESCE(u.nombre_usu,''), ' ', COALESCE(u.apellido_pat,''))) AS supervisor,
                       c.dias_servicio, c.hora_ingreso, c.hora_salida,
                       COALESCE(a.operarios, 0) AS operarios, COALESCE(a.envios, 0) AS envios, a.primero, a.ultimo
                  FROM almacen_clientes c
                  LEFT JOIN Usuarios u ON u.id_usu = c.supervisor_id
                  LEFT JOIN (SELECT client_id, COUNT(*) AS operarios, COUNT(DISTINCT submission_id) AS envios,
                                    MIN(attended_at) AS primero, MAX(attended_at) AS ultimo
                               FROM app_attendances WHERE attendance_date = ? AND status = 'REGISTERED' GROUP BY client_id) a
                    ON a.client_id = c.id
                 WHERE c.activo = 1
                 ORDER BY (a.client_id IS NOT NULL), c.nombre, c.id";
        $filas = $this->db->query($sql, array($fecha))->result();
        foreach ($filas as $f) {
            $f->operarios = (int) $f->operarios;
            $f->envios = (int) $f->envios;
            $f->registrada = $f->operarios > 0;
            $f->supervisor = trim((string) $f->supervisor);
            $f->con_supervisor = $f->supervisor_id !== null;
        }
        $this->agregar_horarios($filas, $fecha);
        $this->agregar_no_aplica($filas, $fecha);
        return $filas;
    }

    // Horario vigente (almacen_cliente_horarios). Los textos dias_servicio y hora_* son un respaldo que ya no se edita:
    // solo se muestran, señalados, si el cliente no tiene horario, y nunca sirven para sugerir que no trabaja ese día.
    private function agregar_horarios($clientes, $fecha)
    {
        $por_cliente = array();
        if ($this->db->table_exists('almacen_cliente_horarios')) {
            $filas = $this->db->select("cliente_id, dias, TIME_FORMAT(hora_ingreso,'%H:%i') AS entrada, TIME_FORMAT(hora_salida,'%H:%i') AS salida, detalle", false)
                ->order_by('cliente_id')->order_by('orden')->order_by('id')->get('almacen_cliente_horarios')->result();
            foreach ($filas as $h) { $h->dias = $h->dias === '' ? array() : explode(',', $h->dias); $por_cliente[$h->cliente_id][] = $h; }
        }
        $dia = self::DIAS[(int) DateTime::createFromFormat('!Y-m-d', $fecha)->format('w')];
        foreach ($clientes as $c) {
            $horarios = $por_cliente[$c->id] ?? array();
            $dias = $horarios ? array_merge(...array_column($horarios, 'dias')) : array();
            $c->horario_antiguo = !$horarios;
            $c->servicio = $horarios ? Almacen_clientes_model::resumen_horarios($horarios)
                : trim(trim($c->dias_servicio) . ' ' . trim($c->hora_ingreso . ($c->hora_ingreso !== '' && $c->hora_salida !== '' ? ' – ' : '') . $c->hora_salida));
            $c->fuera_de_horario = $dias && !in_array($dia, $dias, true);
        }
    }

    // Una asistencia registrada manda sobre la marca: si llegó, el cliente cuenta aunque se haya marcado.
    private function agregar_no_aplica($clientes, $fecha)
    {
        $marcas = array();
        if ($this->permite_no_aplica()) {
            $filas = $this->db->query("SELECT n.cliente_id, n.motivo, n.creado_en, TRIM(CONCAT(COALESCE(u.nombre_usu,''), ' ', COALESCE(u.apellido_pat,''))) AS usuario
                                         FROM cecon_asistencia_no_aplica n LEFT JOIN Usuarios u ON u.id_usu = n.usuario_id WHERE n.fecha = ?", array($fecha))->result();
            foreach ($filas as $m) $marcas[$m->cliente_id] = $m;
        }
        foreach ($clientes as $c) {
            $m = $c->registrada ? null : ($marcas[$c->id] ?? null);
            $c->no_aplica = $m !== null;
            $c->motivo = $m ? $m->motivo : '';
            $c->marcado = $m ? trim($m->usuario . ' · ' . Cecon_model::fecha($m->creado_en), ' ·') : '';
        }
    }

    // Marca clientes activos como «no aplica» en un día. Repetir la marca no cambia la primera. Devuelve false si falla.
    public function marcar_no_aplica($ids, $fecha, $motivo, $usuario_id)
    {
        return (bool) $this->db->query("INSERT INTO cecon_asistencia_no_aplica (cliente_id, fecha, motivo, usuario_id, creado_en)
                                 SELECT c.id, ?, ?, ?, UTC_TIMESTAMP() FROM almacen_clientes c WHERE c.activo = 1 AND c.id IN ?
                                 ON DUPLICATE KEY UPDATE cecon_asistencia_no_aplica.id = cecon_asistencia_no_aplica.id", array($fecha, $motivo, (int) $usuario_id, $ids));
    }

    public function quitar_no_aplica($ids, $fecha)
    {
        return (bool) $this->db->query("DELETE FROM cecon_asistencia_no_aplica WHERE fecha = ? AND cliente_id IN ?", array($fecha, $ids));
    }

    // Quiénes registró cada supervisor para un cliente y día. Los nombres de los operarios son datos personales:
    // se devuelven solo a administradores, bajo demanda, y nunca se escriben en logs.
    public function detalle_cliente($cliente_id, $fecha)
    {
        $c = $this->db->query("SELECT c.id, c.codigo, c.nombre, TRIM(CONCAT(COALESCE(u.nombre_usu,''), ' ', COALESCE(u.apellido_pat,''))) AS supervisor
                                 FROM almacen_clientes c LEFT JOIN Usuarios u ON u.id_usu = c.supervisor_id WHERE c.id = ?", array((int) $cliente_id))->row();
        if (!$c) return null;
        $filas = $this->db->query("SELECT operator_first_name, operator_last_name, observation, attended_at, status
                                     FROM app_attendances WHERE client_id = ? AND attendance_date = ?
                                    ORDER BY attended_at, submission_id, position, id", array((int) $cliente_id, $fecha))->result();
        $operarios = array(); $anulados = 0;
        foreach ($filas as $f) {
            if ($f->status !== 'REGISTERED') { $anulados++; continue; }
            $operarios[] = array('nombre' => trim($f->operator_first_name . ' ' . $f->operator_last_name), 'hora' => Cecon_model::hora($f->attended_at), 'observacion' => trim((string) $f->observation));
        }
        return array('codigo' => $c->codigo, 'cliente' => $c->nombre, 'supervisor' => trim((string) $c->supervisor), 'fecha' => $fecha,
            'operarios' => $operarios, 'anulados' => $anulados);
    }

    // Una fila por operario registrado entre dos fechas. $supervisor: null = todos, 0 = clientes sin supervisor.
    public function reporte_operarios($desde, $hasta, $supervisor)
    {
        $filtro = $supervisor === null ? '' : ($supervisor === 0 ? ' AND c.supervisor_id IS NULL' : ' AND c.supervisor_id = ' . (int) $supervisor);
        $filas = $this->db->query("SELECT a.attendance_date AS fecha, c.codigo, c.nombre AS cliente, TRIM(CONCAT(COALESCE(u.nombre_usu,''), ' ', COALESCE(u.apellido_pat,''))) AS supervisor,
                                          TRIM(CONCAT(a.operator_first_name, ' ', COALESCE(a.operator_last_name,''))) AS operario, a.attended_at, TRIM(COALESCE(a.observation,'')) AS observacion, r.fullname AS registrado_por
                                     FROM app_attendances a
                                     LEFT JOIN almacen_clientes c ON c.id = a.client_id
                                     LEFT JOIN Usuarios u ON u.id_usu = c.supervisor_id
                                     LEFT JOIN app_users r ON r.id = a.supervisor_id
                                    WHERE a.attendance_date BETWEEN ? AND ? AND a.status = 'REGISTERED'" . $filtro . "
                                    ORDER BY a.attendance_date, c.nombre, c.id, a.attended_at, a.id", array($desde, $hasta));
        if (!$filas) throw new RuntimeException('No se pudo leer la asistencia.');
        return $filas->result();
    }

    // Una fila por cliente activo y día, con el mismo estado que muestra el monitor.
    public function reporte_clientes($desde, $hasta, $supervisor)
    {
        $filas = array();
        for ($d = new DateTime($desde), $fin = new DateTime($hasta); $d <= $fin; $d->modify('+1 day')) {
            $fecha = $d->format('Y-m-d'); $dia = array();
            foreach ($this->clientes($fecha) as $c) {
                if ($supervisor !== null && (int) $c->supervisor_id !== $supervisor) continue;
                $c->fecha = $fecha; $dia[] = $c;
            }
            usort($dia, function ($a, $b) { return array($a->nombre, (int) $a->id) <=> array($b->nombre, (int) $b->id); });
            $filas = array_merge($filas, $dia);
        }
        return $filas;
    }

    // Resumen por supervisor a partir de la lista de clientes (los clientes sin supervisor van en su propio grupo).
    public static function supervisores($clientes)
    {
        $grupos = array();
        foreach ($clientes as $c) {
            $clave = $c->con_supervisor ? (int) $c->supervisor_id : 0;
            if (!isset($grupos[$clave])) {
                $grupos[$clave] = (object) array('id' => $clave, 'nombre' => $c->con_supervisor ? ($c->supervisor !== '' ? $c->supervisor : 'Supervisor #' . $clave) : 'Sin supervisor asignado',
                    'asignado' => $c->con_supervisor, 'clientes' => 0, 'con' => 0, 'no_aplica' => 0, 'operarios' => 0, 'ultimo' => null, 'lista' => array());
            }
            $g = $grupos[$clave];
            $g->lista[] = $c;
            $g->clientes++;
            if ($c->no_aplica) $g->no_aplica++;
            if ($c->registrada) { $g->con++; $g->operarios += $c->operarios; if ($g->ultimo === null || $c->ultimo > $g->ultimo) $g->ultimo = $c->ultimo; }
        }
        foreach ($grupos as $g) {
            // El cumplimiento se mide solo sobre los clientes que aplican ese día.
            $g->aplican = $g->clientes - $g->no_aplica;
            $g->sin = $g->aplican - $g->con;
            $g->porcentaje = $g->aplican ? (int) round($g->con * 100 / $g->aplican) : 100;
            if (!$g->asignado) $g->estado = array('Sin supervisor', 'badge-secondary');
            elseif ($g->aplican === 0) $g->estado = array('No aplica', 'badge-secondary');
            elseif ($g->con === 0) $g->estado = array('Sin registros', 'badge-danger');
            elseif ($g->sin > 0) $g->estado = array('Parcial', 'badge-warning');
            else $g->estado = array('Completo', 'badge-success');
        }
        uasort($grupos, function ($a, $b) { return array($b->asignado, $a->porcentaje, $a->nombre) <=> array($a->asignado, $b->porcentaje, $b->nombre); });
        return array_values($grupos);
    }

    public static function resumen($clientes, $supervisores)
    {
        $con = 0; $no_aplica = 0; $sin_supervisor = 0; $operarios = 0;
        foreach ($clientes as $c) { if ($c->registrada) { $con++; $operarios += $c->operarios; } if ($c->no_aplica) $no_aplica++; if (!$c->con_supervisor) $sin_supervisor++; }
        $total = count($clientes); $aplican = $total - $no_aplica;
        $sin_registrar = 0; $asignados = 0;
        foreach ($supervisores as $s) { if ($s->asignado) { $asignados++; if ($s->con === 0 && $s->sin > 0) $sin_registrar++; } }
        return array('total' => $total, 'con' => $con, 'sin' => $aplican - $con, 'no_aplica' => $no_aplica, 'sin_supervisor' => $sin_supervisor, 'operarios' => $operarios,
            'porcentaje' => $aplican ? (int) round($con * 100 / $aplican) : 0, 'supervisores' => $asignados, 'supervisores_sin_registrar' => $sin_registrar);
    }
}
