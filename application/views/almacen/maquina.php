<?php defined('BASEPATH') OR exit('No direct script access allowed');
$nuevo = !$maquina;
$v = function ($campo, $defecto = '') use ($datos) { return $datos && isset($datos->$campo) && $datos->$campo !== null ? $datos->$campo : $defecto; };
$clases_estado = array('operativa'=>'badge-success','mantenimiento'=>'badge-warning','malograda'=>'badge-danger','baja'=>'badge-secondary');
$clases_mov = array('registro'=>'badge-secondary','alquiler'=>'badge-info','devolucion'=>'badge-success','estado'=>'badge-warning');
$titulo = $nuevo ? 'Nueva máquina' : $maquina->codigo.' · '.$maquina->tipo; ?>
<div class="content"><div class="container-fluid">
<?php $this->load->view('almacen/cabecera', array('cabecera_titulo'=>$titulo, 'cabecera_acciones'=>array(array('texto'=>'Volver','icono'=>'mdi-arrow-left','clase'=>'btn-light','aria'=>'Volver a maquinaria','url'=>site_url('almacen/maquinaria'))))); ?>
<?php foreach(array('almacen_ok'=>'success','almacen_error'=>'danger') as $key=>$class): if($m=$this->session->flashdata($key)): ?><div class="alert alert-<?= $class ?>" role="status"><?= html_escape($m) ?></div><?php endif; endforeach; ?>
<div class="row">
<div class="<?= $nuevo?'col-xl-9':'col-xl-7' ?>"><div class="card-box">
    <h5 class="mt-0">Datos de la máquina</h5>
    <?= form_open_multipart('almacen/guardar_maquina', array('data-cargo-form'=>'1', 'id'=>'form-maquina')) ?>
    <?php if($errores): ?><div class="alert alert-danger" role="alert"><ul class="mb-0"><?php foreach($errores as $e): ?><li><?= html_escape($e) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
    <input type="hidden" name="token" value="<?= html_escape($token) ?>"><input type="hidden" name="id" value="<?= $nuevo?0:(int)$maquina->id ?>">
    <div class="row">
        <div class="col-md-4 form-group"><label for="maquina-codigo">Código</label><input id="maquina-codigo" class="form-control" value="<?= $nuevo?'Se asigna al guardar':html_escape($maquina->codigo) ?>" readonly></div>
        <div class="col-md-4 form-group"><label for="maquina-codigo-sg">Código SG <span class="text-muted">(opcional)</span></label><input id="maquina-codigo-sg" name="codigo_sg" maxlength="40" class="form-control" placeholder="Ej. AI-TAU-202001" value="<?= html_escape($v('codigo_sg')) ?>"></div>
        <div class="col-md-4 form-group"><label for="maquina-tipo">Tipo de máquina</label><input id="maquina-tipo" name="tipo" list="maquina-tipos" maxlength="80" required autocomplete="off" class="form-control" placeholder="Aspiradora, lustradora, hidrolavadora…" value="<?= html_escape($v('tipo')) ?>">
            <datalist id="maquina-tipos"><?php foreach($tipos as $t): ?><option value="<?= html_escape($t) ?>"><?php endforeach; ?></datalist></div>
        <div class="col-md-12 form-group"><label for="maquina-descripcion">Descripción <span class="text-muted">(opcional)</span></label><input id="maquina-descripcion" name="descripcion" maxlength="255" class="form-control" placeholder="Ej. Aspiradora industrial gris con rojo" value="<?= html_escape($v('descripcion')) ?>"></div>
        <div class="col-md-4 form-group"><label for="maquina-marca">Marca</label><input id="maquina-marca" name="marca" maxlength="80" class="form-control" value="<?= html_escape($v('marca')) ?>"></div>
        <div class="col-md-4 form-group"><label for="maquina-modelo">Modelo</label><input id="maquina-modelo" name="modelo" maxlength="80" class="form-control" value="<?= html_escape($v('modelo')) ?>"></div>
        <div class="col-md-4 form-group"><label for="maquina-serie">N° de serie</label><input id="maquina-serie" name="serie" maxlength="80" class="form-control" value="<?= html_escape($v('serie')) ?>"></div>
        <div class="col-md-4 form-group"><label for="maquina-medida">Medida / capacidad</label><input id="maquina-medida" name="medida" maxlength="40" class="form-control" placeholder='Ej. 17", 10 GL, 30 LT' value="<?= html_escape($v('medida')) ?>"></div>
        <div class="col-md-8 form-group"><label for="maquina-accesorios">Accesorios</label><input id="maquina-accesorios" name="accesorios" maxlength="500" class="form-control" placeholder="Manguera, escobilla, porta pad…" value="<?= html_escape($v('accesorios')) ?>"></div>
        <div class="col-md-4 form-group"><label for="maquina-estado">Estado</label><select id="maquina-estado" name="estado" class="form-control"><?php foreach(Almacen_maquinas_model::ESTADOS as $clave=>$texto): ?><option value="<?= $clave ?>" <?= $v('estado','operativa')===$clave?'selected':'' ?>><?= html_escape($texto) ?></option><?php endforeach; ?></select></div>
        <div class="col-md-4 form-group"><label for="maquina-ingreso">Fecha de ingreso <span class="text-muted">(opcional)</span></label><input id="maquina-ingreso" name="fecha_ingreso" type="date" max="<?= date('Y-m-d') ?>" class="form-control" value="<?= html_escape($v('fecha_ingreso')) ?>"></div>
        <div class="col-md-4 form-group"><label for="maquina-valor">Valor referencial S/ <span class="text-muted">(opcional)</span></label><input id="maquina-valor" name="valor" type="number" min="0" max="999999999.99" step="0.01" class="form-control" value="<?= html_escape($v('valor')) ?>"></div>
        <div class="col-md-12 form-group"><label for="maquina-observaciones">Observaciones</label><textarea id="maquina-observaciones" name="observaciones" rows="2" maxlength="500" class="form-control" placeholder="Accesorios, detalles, fallas conocidas…"><?= html_escape($v('observaciones')) ?></textarea></div>
        <div class="col-md-12 form-group"><label for="maquina-foto"><?= !$nuevo && $maquina->foto ? 'Reemplazar foto' : 'Foto' ?> <span class="text-muted">(opcional)</span></label>
            <input type="file" id="maquina-foto" name="foto" class="form-control-file" accept="image/*">
            <img data-cargo-vista class="cargo-vista mt-2" alt="Vista previa de la foto" hidden></div>
    </div>
    <div class="almacen-formulario-acciones"><button type="submit" class="btn btn-primary"><?= $nuevo ? 'Registrar máquina' : 'Guardar cambios' ?></button></div>
    <?= form_close() ?>
</div></div>
<?php if(!$nuevo): $dias=Almacen_maquinas_model::dias_alquilada($maquina); ?>
<div class="col-xl-5">
    <?php if($maquina->foto): ?><div class="card-box text-center"><a href="<?= site_url('almacen/maquina_foto/'.$maquina->id) ?>" target="_blank" rel="noopener"><img class="maquina-foto" src="<?= site_url('almacen/maquina_foto/'.$maquina->id).'?v='.html_escape(substr($maquina->foto,0,8)) ?>" alt="Foto de <?= html_escape($maquina->codigo.' '.$maquina->tipo) ?>"></a></div><?php endif; ?>
    <div class="card-box" id="ubicacion">
        <h5 class="mt-0">Ubicación</h5>
        <p class="mb-3"><span class="badge <?= $clases_estado[$maquina->estado] ?>"><?= html_escape(Almacen_maquinas_model::ESTADOS[$maquina->estado]) ?></span>
        <?php if($maquina->alquilada): ?> · <strong>Alquilada a <?= html_escape($maquina->sede) ?></strong> desde el <?= html_escape(date('d/m/Y',strtotime($maquina->alquilada_desde))) ?> (<?= $dias===0?'hoy':$dias.' día'.($dias===1?'':'s') ?>)<?php else: ?> · <strong>En almacén</strong><?php endif; ?></p>
        <?php if($maquina->alquilada): ?>
        <?= form_open('almacen/devolver_maquina') ?><input type="hidden" name="token" value="<?= html_escape($token) ?>"><input type="hidden" name="id" value="<?= (int)$maquina->id ?>">
        <h6>Registrar devolución</h6>
        <div class="row">
            <div class="col-sm-6 form-group"><label for="devolucion-fecha">Fecha de devolución</label><input id="devolucion-fecha" name="fecha" type="date" required min="<?= html_escape($maquina->alquilada_desde) ?>" max="<?= date('Y-m-d') ?>" value="<?= date('Y-m-d') ?>" class="form-control"></div>
            <div class="col-sm-6 form-group"><label for="devolucion-estado">¿En qué estado vuelve?</label><select id="devolucion-estado" name="estado" class="form-control"><option value="operativa">Operativa</option><option value="mantenimiento">Necesita mantenimiento</option><option value="malograda">Malograda</option></select></div>
            <div class="col-12 form-group"><label for="devolucion-detalle">Observación <span class="text-muted">(opcional)</span></label><input id="devolucion-detalle" name="detalle" maxlength="250" class="form-control" placeholder="Guía de retorno, faltan accesorios…"></div>
        </div>
        <button class="btn btn-success"><i class="mdi mdi-keyboard-return" aria-hidden="true"></i> Registrar devolución</button>
        <?= form_close() ?>
        <?php elseif($maquina->estado==='operativa'): ?>
        <?= form_open('almacen/alquilar_maquina') ?><input type="hidden" name="token" value="<?= html_escape($token) ?>"><input type="hidden" name="id" value="<?= (int)$maquina->id ?>">
        <h6>Alquilar</h6>
        <div class="row">
            <div class="col-12 form-group"><label for="alquiler-sede">Cliente o lugar</label><input id="alquiler-sede" name="sede" list="alquiler-sedes" maxlength="150" required autocomplete="off" class="form-control" placeholder="Elige un cliente o escribe el nombre">
                <datalist id="alquiler-sedes"><?php foreach($clientes as $c): ?><option value="<?= html_escape($c->nombre) ?>"><?php endforeach; ?></datalist></div>
            <div class="col-sm-5 form-group"><label for="alquiler-fecha">Fecha de salida</label><input id="alquiler-fecha" name="fecha" type="date" required max="<?= date('Y-m-d') ?>" value="<?= date('Y-m-d') ?>" class="form-control"></div>
            <div class="col-sm-7 form-group"><label for="alquiler-detalle">Observación <span class="text-muted">(opcional)</span></label><input id="alquiler-detalle" name="detalle" maxlength="300" class="form-control" placeholder="Precio, plazo, N° de guía…"></div>
        </div>
        <button class="btn btn-primary"><i class="mdi mdi-truck-delivery" aria-hidden="true"></i> Registrar alquiler</button>
        <?= form_close() ?>
        <?php else: ?>
        <p class="text-muted small mb-0">Solo se pueden alquilar máquinas operativas. Cambia el estado a "Operativa" cuando esté lista.</p>
        <?php endif; ?>
    </div>
</div>
<div class="col-12"><div class="card-box">
    <h5 class="mt-0">Historial</h5>
    <div class="table-responsive"><table class="table table-sm table-striped mb-0"><thead><tr><th>Fecha</th><th>Movimiento</th><th>Cliente o lugar</th><th>Detalle</th><th>Registrado por</th></tr></thead><tbody>
    <?php foreach($movimientos as $mv): ?>
        <tr><td><?= html_escape(date('d/m/Y',strtotime($mv->fecha))) ?></td><td><span class="badge <?= $clases_mov[$mv->tipo] ?>"><?= html_escape(Almacen_maquinas_model::MOVIMIENTOS[$mv->tipo]) ?></span></td>
        <td><?= html_escape($mv->sede) ?></td><td class="small"><?= html_escape($mv->detalle) ?></td><td class="small"><?= html_escape(trim($mv->usuario)) ?> · <?= html_escape(date('d/m/Y H:i',strtotime($mv->creado_en))) ?></td></tr>
    <?php endforeach; ?>
    </tbody></table></div>
</div></div>
<?php endif; ?>
</div>
</div></div>
