<?php defined('BASEPATH') OR exit('No direct script access allowed');
$entrega = $asignacion->entrega ?? ($despacho ? 'completa' : 'ninguna');
?>
<?php if ($despacho): ?>
<a class="btn btn-sm btn-light" href="<?= site_url('almacen/guia_salida/'.$despacho->id) ?>" target="_blank" rel="noopener" title="Guía de la última entrega"><i class="mdi mdi-file-pdf" aria-hidden="true"></i> Guía PDF</a>
<?php endif; ?>
<?php if ($asignacion->estado==='aprobado' && $entrega!=='completa'): ?>
<a class="btn btn-sm btn-outline-primary" href="<?= site_url('almacen/despacho/'.$asignacion->id).'?tipo=adelanto' ?>" data-almacen-formulario="despacho" data-editor-titulo="Adelanto de materiales"><i class="mdi mdi-clock-fast" aria-hidden="true"></i> Adelanto</a>
<a class="btn btn-sm btn-primary" href="<?= site_url('almacen/despacho/'.$asignacion->id) ?>" data-almacen-formulario="despacho" data-editor-titulo="<?= $entrega==='parcial'?'Despachar lo pendiente':'Despachar asignación' ?>"><i class="mdi mdi-truck-delivery" aria-hidden="true"></i> <?= $entrega==='parcial'?'Despachar pendiente':'Despachar' ?></a>
<?php endif; ?>
