<?php defined('BASEPATH') OR exit('No direct script access allowed');
$clases_estado = array('operativa'=>'badge-success','mantenimiento'=>'badge-warning','malograda'=>'badge-danger','baja'=>'badge-secondary'); ?>
<div class="content"><div class="container-fluid">
<?php $this->load->view('almacen/cabecera', array('cabecera_titulo'=>'Maquinaria de almacén', 'cabecera_acciones'=>array(array('texto'=>'Nueva máquina','icono'=>'mdi-plus','url'=>site_url('almacen/maquina'),'clase'=>'btn-primary')))); ?>
<?php foreach(array('almacen_ok'=>'success','almacen_error'=>'danger') as $key=>$class): if($m=$this->session->flashdata($key)): ?><div class="alert alert-<?= $class ?>" role="status"><?= html_escape($m) ?></div><?php endif; endforeach; ?>
<div class="maquinaria-resumen">
    <div class="card-box"><h5>En almacén</h5><p><?= (int)$conteos['almacen'] ?></p></div>
    <div class="card-box"><h5>Alquiladas</h5><p><?= (int)$conteos['alquiladas'] ?></p></div>
    <div class="card-box"><h5>Operativas</h5><p class="text-success"><?= (int)$conteos['estados']['operativa'] ?></p></div>
    <div class="card-box"><h5>En mantenimiento</h5><p class="text-warning"><?= (int)$conteos['estados']['mantenimiento'] ?></p></div>
    <div class="card-box"><h5>Malogradas</h5><p class="text-danger"><?= (int)$conteos['estados']['malograda'] ?></p></div>
</div>
<div class="card-box">
    <div class="pendientes-barra">
        <nav class="pendientes-vistas" aria-label="Filtrar por ubicación">
            <?php foreach(Almacen_maquinas_model::VISTAS as $clave=>$texto): $actual=$vista===$clave; ?>
            <a class="btn btn-sm <?= $actual?'btn-primary':'btn-light' ?>" href="<?= site_url('almacen/maquinaria').'?vista='.$clave ?>"<?= $actual?' aria-current="page"':'' ?>><?= html_escape($texto) ?> <span class="badge <?= $actual?'badge-light':'badge-secondary' ?>"><?= (int)$conteos[$clave] ?></span></a>
            <?php endforeach; ?>
        </nav>
    </div>
    <div class="table-responsive"><table data-almacen-tabla data-filtros-columna class="table table-striped table-sm maquinaria-tabla"><thead><tr>
        <th>Foto</th><th>Código</th><th>Código SG</th><th data-filtro="lista">Tipo</th><th data-filtro="lista">Marca</th><th>Modelo</th><th>N° de serie</th><th>Medida</th><th data-filtro="lista">Estado</th><th data-filtro="lista">Ubicación</th><th>Desde</th><th>Ingreso</th><th>Observaciones</th><th>Acciones</th>
    </tr></thead><tbody>
    <?php foreach($maquinas as $m): $dias=Almacen_maquinas_model::dias_alquilada($m); ?>
    <tr>
        <td><?php if($m->foto): ?><a href="<?= site_url('almacen/maquina_foto/'.$m->id) ?>" target="_blank" rel="noopener" aria-label="Ver foto de <?= html_escape($m->codigo) ?>"><img class="maquina-miniatura" src="<?= site_url('almacen/maquina_foto/'.$m->id).'?v='.html_escape(substr($m->foto,0,8)) ?>" alt="" loading="lazy"></a><?php else: ?><span class="maquina-miniatura maquina-sin-foto" aria-label="Sin foto"><i class="mdi mdi-wrench" aria-hidden="true"></i></span><?php endif; ?></td>
        <td><a href="<?= site_url('almacen/maquina/'.$m->id) ?>"><?= html_escape($m->codigo) ?></a></td>
        <td><?= html_escape($m->codigo_sg) ?></td>
        <td><?= html_escape($m->tipo) ?><?php if($m->descripcion!==''): ?><div class="small text-muted"><?= html_escape($m->descripcion) ?></div><?php endif; ?></td>
        <td><?= html_escape($m->marca) ?></td>
        <td><?= html_escape($m->modelo) ?></td>
        <td><?= html_escape($m->serie) ?></td>
        <td><?= html_escape($m->medida) ?></td>
        <td><span class="badge <?= $clases_estado[$m->estado] ?>"><?= html_escape(Almacen_maquinas_model::ESTADOS[$m->estado]) ?></span></td>
        <td><?= $m->alquilada ? '<span class="badge badge-info">Alquilada</span> '.html_escape($m->sede) : 'Almacén' ?></td>
        <td data-order="<?= html_escape($m->alquilada_desde ?: '') ?>"><?= $m->alquilada_desde ? html_escape(date('d/m/Y',strtotime($m->alquilada_desde))).'<div class="small text-muted">'.($dias===0?'hoy':$dias.' día'.($dias===1?'':'s')).'</div>' : '—' ?></td>
        <td data-order="<?= html_escape($m->fecha_ingreso ?: '') ?>"><?= $m->fecha_ingreso ? html_escape(date('d/m/Y',strtotime($m->fecha_ingreso))) : '—' ?></td>
        <td class="small"><?= html_escape($m->observaciones) ?><?php if($m->accesorios!==''): ?><div class="text-muted">Accesorios: <?= html_escape($m->accesorios) ?></div><?php endif; ?></td>
        <td class="almacen-celda-acciones"><div class="almacen-acciones-iconos">
            <a class="btn btn-light" href="<?= site_url('almacen/maquina/'.$m->id) ?>" data-almacen-tooltip title="Ver ficha y editar" aria-label="Ver ficha de <?= html_escape($m->codigo) ?>"><i class="mdi mdi-pencil" aria-hidden="true"></i></a>
            <?php if($m->alquilada): ?><a class="btn btn-light text-info" href="<?= site_url('almacen/maquina/'.$m->id) ?>#ubicacion" data-almacen-tooltip title="Registrar devolución" aria-label="Registrar devolución de <?= html_escape($m->codigo) ?>"><i class="mdi mdi-keyboard-return" aria-hidden="true"></i></a>
            <?php elseif($m->estado==='operativa'): ?><a class="btn btn-light text-primary" href="<?= site_url('almacen/maquina/'.$m->id) ?>#ubicacion" data-almacen-tooltip title="Alquilar" aria-label="Alquilar <?= html_escape($m->codigo) ?>"><i class="mdi mdi-truck-delivery" aria-hidden="true"></i></a><?php endif; ?>
        </div></td>
    </tr>
    <?php endforeach; ?>
    </tbody></table></div>
</div></div></div>
<?php $this->load->view('almacen/datatables'); ?>
