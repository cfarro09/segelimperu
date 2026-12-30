<?php
defined('BASEPATH') OR exit('No direct script access allowed');
/** Maquinaria de almacén: una ficha por máquina, su ubicación (almacén o alquilada) y su historial. */
class Almacen_maquinas_model extends CI_Model
{
    const ESTADOS = array('operativa' => 'Operativa', 'mantenimiento' => 'En mantenimiento', 'malograda' => 'Malograda', 'baja' => 'De baja');
    const VISTAS = array('activas' => 'Todas (sin las de baja)', 'almacen' => 'En almacén', 'alquiladas' => 'Alquiladas', 'baja' => 'De baja');
    const MOVIMIENTOS = array('registro' => 'Registro', 'alquiler' => 'Alquiler', 'devolucion' => 'Devolución', 'estado' => 'Cambio de estado');

    public function __construct() { parent::__construct(); $this->load->database(); }
    // Fuera de la carpeta pública: las fotos solo se entregan por el controlador, con sesión y permisos.
    public static function carpeta() { return dirname(FCPATH, 2).'/storage/maquinaria/'; }

    private function filtro_vista($vista, $alias = 'm.')
    {
        if ($vista === 'activas') $this->db->where($alias.'estado <>', 'baja');
        elseif ($vista === 'almacen') $this->db->where($alias.'estado <>', 'baja')->where($alias.'alquilada', 0);
        elseif ($vista === 'alquiladas') $this->db->where($alias.'alquilada', 1);
        elseif ($vista === 'baja') $this->db->where($alias.'estado', 'baja');
    }
    public function listar($vista)
    {
        $this->db->select('m.*, c.codigo AS cliente_codigo')->from('almacen_maquinas m')->join('almacen_clientes c', 'c.id = m.cliente_id', 'left');
        $this->filtro_vista($vista);
        return $this->db->order_by('m.tipo')->order_by('m.codigo')->get()->result();
    }
    public function conteos()
    {
        $c = array();
        foreach (array_keys(self::VISTAS) as $vista) { $this->filtro_vista($vista, ''); $c[$vista] = $this->db->count_all_results('almacen_maquinas'); }
        $filas = $this->db->select('estado, COUNT(*) AS n')->where('estado <>', 'baja')->group_by('estado')->get('almacen_maquinas')->result();
        $c['estados'] = array_fill_keys(array('operativa', 'mantenimiento', 'malograda'), 0);
        foreach ($filas as $f) $c['estados'][$f->estado] = (int) $f->n;
        return $c;
    }
    public function obtener($id)
    {
        return $this->db->select('m.*, c.codigo AS cliente_codigo')->from('almacen_maquinas m')->join('almacen_clientes c', 'c.id = m.cliente_id', 'left')
            ->where('m.id', (int) $id)->get()->row();
    }
    public function movimientos($id)
    {
        return $this->db->select("v.*, TRIM(CONCAT(COALESCE(u.nombre_usu,''),' ',COALESCE(u.apellido_pat,''))) AS usuario", false)
            ->from('almacen_maquinas_movimientos v')->join('Usuarios u', 'u.id_usu = v.usuario_id', 'left')
            ->where('v.maquina_id', (int) $id)->order_by('v.fecha', 'DESC')->order_by('v.id', 'DESC')->get()->result();
    }
    public function tipos()
    {
        return array_column($this->db->distinct()->select('tipo')->order_by('tipo')->get('almacen_maquinas')->result_array(), 'tipo');
    }
    public function serie_duplicada($serie, $id)
    {
        if ($serie === '') return null;
        $this->db->select('codigo')->where('serie', $serie);
        if ($id) $this->db->where('id <>', (int) $id);
        $m = $this->db->get('almacen_maquinas')->row();
        return $m ? $m->codigo : null;
    }
    // Si la sede escrita coincide con un cliente, se enlaza; si no, queda como texto (p. ej. un tercero).
    public function cliente_por_nombre($sede)
    {
        $c = $this->db->select('id')->where('nombre', $sede)->get('almacen_clientes')->row();
        return $c ? (int) $c->id : null;
    }
    private function movimiento($maquina_id, $tipo, $fecha, $detalle, $usuario, $cliente_id = null, $sede = '')
    {
        return $this->db->insert('almacen_maquinas_movimientos', array('maquina_id' => (int) $maquina_id, 'tipo' => $tipo, 'fecha' => $fecha,
            'cliente_id' => $cliente_id, 'sede' => $sede, 'detalle' => mb_substr($detalle, 0, 300), 'usuario_id' => (int) $usuario));
    }

    /** Crea o actualiza la ficha. Devuelve array('id'=>..., 'foto_anterior'=>...) o array('error'=>...). */
    public function guardar($id, $data, $usuario)
    {
        $this->db->trans_begin();
        $anterior = null;
        if ($id) {
            $anterior = $this->db->query('SELECT * FROM almacen_maquinas WHERE id = ? FOR UPDATE', array((int) $id))->row();
            if (!$anterior) { $this->db->trans_rollback(); return array('error' => 'La máquina ya no existe.'); }
            if ($anterior->alquilada && $data['estado'] === 'baja') { $this->db->trans_rollback(); return array('error' => 'La máquina está alquilada. Registra su devolución antes de darla de baja.'); }
            $ok = $this->db->where('id', (int) $id)->update('almacen_maquinas', $data);
            if ($ok && $anterior->estado !== $data['estado']) {
                $ok = $this->movimiento($id, 'estado', date('Y-m-d'), self::ESTADOS[$anterior->estado].' → '.self::ESTADOS[$data['estado']], $usuario);
            }
        } else {
            $n = $this->db->query("SELECT COALESCE(MAX(CAST(SUBSTRING(codigo, 5) AS UNSIGNED)), 0) + 1 AS n FROM almacen_maquinas WHERE codigo LIKE 'MAQ-%' FOR UPDATE")->row()->n;
            $data['codigo'] = 'MAQ-'.str_pad($n, 4, '0', STR_PAD_LEFT);
            $data['creado_por'] = (int) $usuario;
            $ok = $this->db->insert('almacen_maquinas', $data);
            $id = $ok ? (int) $this->db->insert_id() : 0;
            if ($ok) $ok = $this->movimiento($id, 'registro', date('Y-m-d'), 'Ficha registrada · '.self::ESTADOS[$data['estado']], $usuario);
        }
        if (!$ok || !$this->db->trans_status()) { $this->db->trans_rollback(); return array('error' => 'No se pudo guardar la máquina. Inténtalo de nuevo.'); }
        $this->db->trans_commit();
        return array('id' => (int) $id, 'foto_anterior' => $anterior && isset($data['foto']) && $anterior->foto !== $data['foto'] ? $anterior->foto : null);
    }

    public function alquilar($id, $fecha, $cliente_id, $sede, $detalle, $usuario)
    {
        $this->db->trans_begin();
        $m = $this->db->query('SELECT * FROM almacen_maquinas WHERE id = ? FOR UPDATE', array((int) $id))->row();
        $error = !$m ? 'La máquina ya no existe.' : ($m->alquilada ? 'La máquina ya figura como alquilada a '.$m->sede.'.' : ($m->estado !== 'operativa' ? 'Solo se puede alquilar una máquina operativa. Esta figura como "'.self::ESTADOS[$m->estado].'".' : null));
        if ($error) { $this->db->trans_rollback(); return $error; }
        $ok = $this->db->where('id', (int) $id)->update('almacen_maquinas', array('alquilada' => 1, 'cliente_id' => $cliente_id, 'sede' => $sede, 'alquilada_desde' => $fecha));
        if ($ok) $ok = $this->movimiento($id, 'alquiler', $fecha, $detalle, $usuario, $cliente_id, $sede);
        if (!$ok || !$this->db->trans_status()) { $this->db->trans_rollback(); return 'No se pudo registrar el alquiler.'; }
        $this->db->trans_commit(); return true;
    }

    public function devolver($id, $fecha, $estado, $detalle, $usuario)
    {
        $this->db->trans_begin();
        $m = $this->db->query('SELECT * FROM almacen_maquinas WHERE id = ? FOR UPDATE', array((int) $id))->row();
        if (!$m || !$m->alquilada) { $this->db->trans_rollback(); return $m ? 'La máquina ya está en el almacén.' : 'La máquina ya no existe.'; }
        if ($fecha < $m->alquilada_desde) { $this->db->trans_rollback(); return 'La fecha de devolución no puede ser anterior a la salida ('.date('d/m/Y', strtotime($m->alquilada_desde)).').'; }
        $texto = trim('Vuelve '.mb_strtolower(self::ESTADOS[$estado]).($detalle !== '' ? ' · '.$detalle : ''));
        $ok = $this->db->where('id', (int) $id)->update('almacen_maquinas', array('alquilada' => 0, 'cliente_id' => null, 'sede' => '', 'alquilada_desde' => null, 'estado' => $estado));
        if ($ok) $ok = $this->movimiento($id, 'devolucion', $fecha, $texto, $usuario, $m->cliente_id, $m->sede);
        if (!$ok || !$this->db->trans_status()) { $this->db->trans_rollback(); return 'No se pudo registrar la devolución.'; }
        $this->db->trans_commit(); return true;
    }

    public static function dias_alquilada($m)
    {
        if (!$m->alquilada || !$m->alquilada_desde) return null;
        return (int) floor((strtotime(date('Y-m-d')) - strtotime($m->alquilada_desde)) / 86400);
    }
}
