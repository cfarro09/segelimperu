<?php
defined('BASEPATH') OR exit('No direct script access allowed');
require_once APPPATH.'models/Almacen_model.php'; // orden de productos con tallas

class Almacen_despachos_model extends CI_Model
{
    private $lock='';
    public function __construct() { parent::__construct(); $this->load->database(); }
    public function obtener($id) { return $this->db->get_where('almacen_despachos',array('id'=>$id))->row(); }
    const TIPOS=array('reparto'=>'Reparto','adelanto'=>'Adelanto de materiales');
    // Una asignación puede tener varias entregas (adelantos y el reparto). Devuelve la última.
    public function de_asignacion($id) { return $this->db->order_by('id','DESC')->limit(1)->get_where('almacen_despachos',array('asignacion_id'=>$id))->row(); }
    public function entregas($id) { return $this->db->order_by('id')->get_where('almacen_despachos',array('asignacion_id'=>$id))->result(); }
    // Milésimas entregadas por producto en todas las entregas de la asignación.
    public function entregado($id)
    {
        $r=array();
        foreach ($this->db->query('SELECT dd.producto_id, SUM(dd.cantidad) AS cantidad FROM almacen_despacho_detalles dd JOIN almacen_despachos s ON s.id=dd.despacho_id WHERE s.asignacion_id=? GROUP BY dd.producto_id',array((int)$id))->result() as $f) $r[$f->producto_id]=$this->milesimas($f->cantidad);
        return $r;
    }
    // 'ninguna', 'parcial' (hubo adelantos y queda pendiente) o 'completa', para varias asignaciones a la vez.
    public function estados_entrega(array $ids)
    {
        $ids=array_values(array_filter(array_map('intval',$ids))); $estados=array();
        if (!$ids) return $estados;
        $marcas=implode(',',array_fill(0,count($ids),'?'));
        $con=array_column($this->db->query("SELECT DISTINCT asignacion_id FROM almacen_despachos WHERE asignacion_id IN ($marcas)",$ids)->result_array(),'asignacion_id');
        foreach ($ids as $id) $estados[$id]='ninguna';
        if (!$con) return $estados;
        $marcas=implode(',',array_fill(0,count($con),'?'));
        foreach ($this->db->query("SELECT d.asignacion_id, SUM(GREATEST(d.cantidad-COALESCE(e.cantidad,0),0)) AS pendiente FROM almacen_asignacion_detalles d
            LEFT JOIN (SELECT s.asignacion_id, dd.producto_id, SUM(dd.cantidad) AS cantidad FROM almacen_despacho_detalles dd JOIN almacen_despachos s ON s.id=dd.despacho_id WHERE s.asignacion_id IN ($marcas) GROUP BY s.asignacion_id, dd.producto_id) e
            ON e.asignacion_id=d.asignacion_id AND e.producto_id=d.producto_id WHERE d.asignacion_id IN ($marcas) AND d.cantidad>0 GROUP BY d.asignacion_id",array_merge($con,$con))->result() as $f)
            $estados[(int)$f->asignacion_id]=(float)$f->pendiente>0.0005?'parcial':'completa';
        return $estados;
    }
    public function estado_entrega($id) { return $this->estados_entrega(array($id))[(int)$id]; }
    // Mismo orden que la revisión de la asignación: por categoría y luego por descripción.
    public function detalles($id)
    {
        return Almacen_model::ordenar_productos($this->db->select('dd.*, p.categoria')->from('almacen_despacho_detalles dd')->join('almacen_productos p', 'p.id = dd.producto_id', 'left')
            ->where('dd.despacho_id', (int) $id)
            ->order_by("CASE p.categoria WHEN 'MATERIALES' THEN 0 WHEN 'IMPLEMENTOS' THEN 1 ELSE 2 END", 'ASC', false)
            ->order_by('p.categoria')->order_by('dd.descripcion')->order_by('dd.id')->get()->result());
    }
    // Guía de traslado - almacén: serie propia del sistema (0002) para no cruzarse con el talonario impreso (0001).
    const SERIE_GUIA='0002';
    public static function numero($d) { return self::SERIE_GUIA.'-'.str_pad($d->id,6,'0',STR_PAD_LEFT); }
    // Última entrega de cada asignación del mes.
    public function del_mes($periodo)
    {
        $registros=array();
        foreach ($this->db->order_by('id')->get_where('almacen_despachos',array('periodo'=>$periodo))->result() as $d) $registros[$d->asignacion_id]=$d;
        return $registros;
    }
    // Asignaciones aprobadas con algo por entregar (sin despacho o con adelantos y saldo pendiente).
    public function pendientes($periodo)
    {
        $ids=array_column($this->db->select('a.id')->join('almacen_clientes c','c.id=a.cliente_id')->where('a.periodo',$periodo)->where('a.estado','aprobado')->where('c.activo',1)->get('almacen_asignaciones a')->result_array(),'id');
        return count(array_filter($this->estados_entrega($ids),function($e){return $e!=='completa';}));
    }
    private function milesimas($cantidad) { return (int)round((float)$cantidad*1000); }
    private function problema($a,$c,$d,$p)
    {
        if (!$p || !$p->activo) return 'Producto inactivo';
        if ($p->unidad==='POR DEFINIR' || $p->unidad!==$d->unidad) return 'Unidad modificada o sin definir';
        if (!$p->stock_confirmado) return 'Conteo pendiente';
        if ($this->milesimas($d->cantidad)<=0) return 'Cantidad inválida';
        if ($this->milesimas($p->stock)<$this->milesimas($d->cantidad)) return 'Stock insuficiente';
        return '';
    }
    public function preparar($id,$tipo='reparto')
    {
        $tipo=isset(self::TIPOS[$tipo])?$tipo:'reparto';
        $a=$this->db->get_where('almacen_asignaciones',array('id'=>$id))->row();
        if (!$a) return null;
        $c=$this->db->get_where('almacen_clientes',array('id'=>$a->cliente_id))->row();
        $s=$this->de_asignacion($id); $errores=array(); $lineas=array(); $entregado=$this->entregado($id); $pendiente_total=0;
        if ($a->estado!=='aprobado') $errores[]='La asignación debe estar aprobada.';
        if (!$c || !$c->activo) $errores[]='El cliente está inactivo.';
        $generales=$errores;
        foreach ($this->db->where('cantidad >',0)->order_by('producto_id')->get_where('almacen_asignacion_detalles',array('asignacion_id'=>$id))->result() as $d) {
            $p=$this->db->get_where('almacen_productos',array('id'=>$d->producto_id))->row();
            $d->aprobado=$d->cantidad;
            $d->entregado=($entregado[$d->producto_id] ?? 0)/1000;
            $d->pendiente=max(0,$this->milesimas($d->aprobado)-($entregado[$d->producto_id] ?? 0))/1000;
            $pendiente_total+=$d->pendiente;
            // En el reparto se entrega todo lo pendiente; en un adelanto, lo que se indique (se valida al confirmar).
            $d->cantidad=$tipo==='reparto'?$d->pendiente:0;
            $d->stock=$p && $p->stock_confirmado?$p->stock:null;
            $d->problema=$tipo==='reparto' && $d->pendiente>0?$this->problema($a,$c,$d,$p):'';
            $d->faltante=$d->stock===null?null:max(0,($this->milesimas($d->cantidad)-$this->milesimas($d->stock))/1000);
            if ($d->problema!=='') $errores[]=$d->descripcion.': '.$d->problema.'.';
            $lineas[]=$d;
        }
        if (!$lineas) { $errores[]='La asignación no contiene productos.'; $generales[]='La asignación no contiene productos.'; }
        $lineas=Almacen_model::ordenar_productos($lineas);
        return array('asignacion'=>$a,'cliente'=>$c,'despacho'=>$s,'detalles'=>$lineas,'errores'=>$errores,'errores_generales'=>$generales,'tipo'=>$tipo,
            'entregas'=>$this->entregas($id),'pendiente_total'=>$pendiente_total,
            'puede_despachar'=>$pendiente_total>0 && ($tipo==='adelanto'?!$generales:!$errores));
    }
    /**
     * Registra una entrega: reparto (todo lo pendiente) o adelanto ($cantidades por producto, sin pasar lo pendiente).
     * $base_entregas = entregas que había al abrir el formulario: si cambió, es un reenvío y se devuelve la última guía.
     */
    public function despachar($id,$revision,$usuario,$tipo='reparto',$cantidades=null,$base_entregas=null)
    {
        $tipo=isset(self::TIPOS[$tipo])?$tipo:'reparto';
        $referencia=$this->db->get_where('almacen_asignaciones',array('id'=>$id))->row();
        if (!$referencia) return array('errores'=>array('La asignación no existe.'));
        // Share the monthly lock with consolidation and receipt: neither can use
        // an old demand snapshot while a delivery is being committed.
        $nombre='almacen-compra-'.$referencia->periodo;
        $q=$this->db->query('SELECT GET_LOCK(?, 5) AS tomado',array($nombre));
        $tomado=$q?$q->row():null;
        if (!$tomado || !$tomado->tomado) return array('errores'=>array('Hay otra operación de almacén en este mes. Intenta nuevamente.'));
        $this->lock=$nombre;
        // La aprobación (y su costo) no cambia: cada entrega registra solo la salida física.
        $this->db->trans_begin();
        $q=$this->db->query('SELECT * FROM almacen_asignaciones WHERE id=? FOR UPDATE',array($id));
        $a=$q?$q->row():null;
        if (!$a) return $this->fallar('La asignación no existe o no se pudo consultar.');
        $s=$this->de_asignacion($id); $previas=count($this->entregas($id));
        // Un reenvío (respuesta perdida, doble clic) devuelve la guía ya generada, sin nuevos movimientos.
        if ($s && $base_entregas!==null && $previas!==(int)$base_entregas) { $this->db->trans_rollback(); $this->liberar(); return array('id'=>(int)$s->id,'existente'=>true); }
        if ($a->estado!=='aprobado' || (int)$a->revision!==$revision) return $this->fallar('La asignación cambió o no está aprobada. Vuelve a abrirla.');
        $q=$this->db->query('SELECT * FROM almacen_clientes WHERE id=? FOR UPDATE',array($a->cliente_id));
        $c=$q?$q->row():null;
        if (!$c || !$c->activo) return $this->fallar('El cliente está inactivo.');
        $q=$this->db->query('SELECT * FROM almacen_asignacion_detalles WHERE asignacion_id=? AND cantidad>0 ORDER BY producto_id FOR UPDATE',array($id));
        $aprobados=$q?$q->result():array();
        if (!$aprobados) return $this->fallar('La asignación no contiene productos.');
        // Cantidades de esta entrega: reparto = todo lo pendiente; adelanto = lo indicado (hasta lo pendiente).
        $entregado=$this->entregado($id); $detalles=array(); $errores=array();
        if ($tipo==='adelanto' && !is_array($cantidades)) return $this->fallar('Indica las cantidades del adelanto.');
        foreach ($aprobados as $d) {
            $pendiente=max(0,$this->milesimas($d->cantidad)-($entregado[$d->producto_id] ?? 0));
            if ($tipo==='reparto') $milesimas=$pendiente;
            else {
                $valor=isset($cantidades[$d->producto_id])?str_replace(',','.',trim((string)$cantidades[$d->producto_id])):'';
                if ($valor==='' || $valor==='0') continue;
                if (!preg_match('/^\d{1,9}(?:\.\d{1,3})?$/D',$valor)) { $errores[]=$d->descripcion.': cantidad inválida.'; continue; }
                $milesimas=$this->milesimas($valor);
                if ($milesimas>$pendiente) { $errores[]=$d->descripcion.': solo quedan '.number_format($pendiente/1000,3).' pendientes.'; continue; }
            }
            if ($milesimas<=0) continue;
            $d->cantidad=$milesimas/1000; $detalles[]=$d;
        }
        if ($errores) { $this->db->trans_rollback(); $this->liberar(); return array('errores'=>$errores); }
        if (!$detalles) return $this->fallar($tipo==='adelanto'?'Indica al menos un producto para el adelanto.':'No quedan cantidades pendientes por entregar.');
        $productos=array();
        // Lock every product in the same order used by purchase receipts/consolidation.
        // Validate the complete delivery before writing any exit.
        foreach ($detalles as $d) {
            $q=$this->db->query('SELECT * FROM almacen_productos WHERE id=? FOR UPDATE',array($d->producto_id));
            if (!$q) return $this->fallar('No se pudo verificar el stock. Vuelve a intentar.');
            $p=$q->row(); $problema=$this->problema($a,$c,$d,$p);
            if ($problema!=='') $errores[]=$d->descripcion.': '.$problema.'.';
            $productos[$d->producto_id]=$p;
        }
        if ($errores) { $this->db->trans_rollback(); $this->liberar(); return array('errores'=>$errores); }
        $fecha=(new DateTimeImmutable('now',new DateTimeZone('America/Lima')))->format('Y-m-d H:i:s');
        $ok=$this->db->insert('almacen_despachos',array('asignacion_id'=>$id,'cliente_id'=>$c->id,'cliente_codigo'=>$c->codigo,'cliente_nombre'=>$c->nombre,'cliente_ruc'=>$c->ruc,'cliente_direccion'=>$c->direccion,'periodo'=>$a->periodo,'tipo'=>$tipo,'usuario_id'=>$usuario,'creado_en'=>$fecha));
        $sid=$this->db->insert_id();
        foreach ($detalles as $d) {
            if (!$ok) break;
            $p=$productos[$d->producto_id];
            $nuevo=($this->milesimas($p->stock)-$this->milesimas($d->cantidad))/1000;
            $ok=$this->db->where('id',$p->id)->update('almacen_productos',array('stock'=>$nuevo)) &&
                $this->db->insert('almacen_movimientos',array('producto_id'=>$p->id,'tipo'=>'salida','cantidad'=>-$this->milesimas($d->cantidad)/1000,'stock_anterior'=>$p->stock,'stock_nuevo'=>$nuevo,'motivo'=>($tipo==='adelanto'?'Adelanto':'Despacho').' #'.$sid.' · Asignación #'.$id.' · Cliente '.$c->codigo,'usuario_id'=>$usuario));
            $mid=$this->db->insert_id();
            if ($ok) $ok=$this->db->insert('almacen_despacho_detalles',array('despacho_id'=>$sid,'producto_id'=>$p->id,'movimiento_id'=>$mid,'codigo'=>$p->codigo,'descripcion'=>$d->descripcion,'unidad'=>$d->unidad,'marca'=>$d->marca,'cantidad'=>$d->cantidad,'stock_anterior'=>$p->stock,'stock_nuevo'=>$nuevo));
        }
        // Cada despacho deja su cargo pendiente: la guía firmada y sellada se sube después en "Cargos de guías".
        if ($ok) $ok=$this->db->insert('almacen_cargos',array('despacho_id'=>$sid,'cliente_id'=>$c->id,'sede'=>$c->nombre,'numero_guia'=>self::SERIE_GUIA.'-'.str_pad($sid,6,'0',STR_PAD_LEFT),'fecha_guia'=>substr($fecha,0,10),'creado_por'=>$usuario));
        if (!$ok || !$this->db->trans_status()) return $this->fallar('No se pudo registrar el despacho. No se descontó stock.');
        $this->db->trans_commit(); $this->liberar(); return array('id'=>(int)$sid,'existente'=>false);
    }
    private function liberar() { if ($this->lock!=='') { $this->db->query('SELECT RELEASE_LOCK(?)',array($this->lock)); $this->lock=''; } }
    private function fallar($mensaje) { $this->db->trans_rollback(); $this->liberar(); return array('errores'=>array($mensaje)); }
}
