<?php defined('BASEPATH') OR exit('No direct script access allowed');
$errores_formulario=$errores_generales ?? $errores; $tipo=$tipo ?? 'reparto'; $adelanto=$tipo==='adelanto';
$entregas=$entregas ?? array(); $con_entregas=(bool)$entregas; $completa=($pendiente_total ?? 1)<=0;
?>
<?= form_open('almacen/confirmar_despacho',array('data-almacen-edicion'=>'despacho')) ?>
<input type="hidden" name="token" value="<?= html_escape($token) ?>"><input type="hidden" name="id" value="<?= (int)$asignacion->id ?>"><input type="hidden" name="revision" value="<?= (int)$asignacion->revision ?>">
<input type="hidden" name="tipo" value="<?= $adelanto?'adelanto':'reparto' ?>"><input type="hidden" name="base_entregas" value="<?= count($entregas) ?>">
<div class="modal-body">
    <div data-formulario-errores class="alert alert-danger" role="alert" tabindex="-1" <?= !$errores_formulario || $completa?'hidden':'' ?>><?php if (!$completa && $errores_formulario): ?><ul class="mb-0"><?php foreach ($errores_formulario as $error): ?><li><?= html_escape($error) ?></li><?php endforeach; ?></ul><?php endif; ?></div>
    <h5 class="almacen-inventario-producto"><?= html_escape($cliente->nombre) ?></h5>
    <div class="almacen-inventario-datos"><span>Mes: <?= html_escape($asignacion->periodo) ?></span><span>Asignación #<?= (int)$asignacion->id ?></span><?php if ($con_entregas): ?><span><?= count($entregas) ?> entrega(s) previa(s)</span><?php endif; ?></div>
    <?php if ($completa): ?>
    <div class="alert alert-success" role="status">Esta asignación ya se entregó por completo.</div>
    <?php else: ?>
    <?php if ($adelanto): ?><p class="small text-muted">Indica lo que entregas hoy. Lo demás queda pendiente para el reparto. La guía saldrá como <strong>ADELANTO DE MATERIALES</strong> y no genera costo nuevo.</p><?php endif; ?>
    <div class="table-responsive"><table class="table table-sm almacen-despacho-tabla"><thead><tr><th>Producto</th><th>Unidad</th><?php if ($con_entregas || $adelanto): ?><th>Aprobado</th><th>Entregado</th><?php endif; ?><th><?= $adelanto?'Pendiente':'A entregar' ?></th><th>Stock</th><?php if ($adelanto): ?><th>Adelantar</th><?php endif; ?></tr></thead><tbody>
        <?php foreach ($detalles as $d): if (!$adelanto && $d->pendiente<=0 && !$con_entregas) continue; ?><tr class="<?= $d->problema!==''?'table-danger':($d->pendiente<=0?'text-muted':'') ?>">
            <td><?= html_escape($d->descripcion) ?><?php if ($d->problema!==''): ?><small class="d-block text-danger"><?= html_escape($d->problema) ?><?= $d->faltante>0?' · Faltan '.number_format($d->faltante,3):'' ?></small><?php endif; ?></td>
            <td><?= html_escape($d->unidad) ?></td>
            <?php if ($con_entregas || $adelanto): ?><td class="text-right"><?= number_format($d->aprobado,3) ?></td><td class="text-right"><?= number_format($d->entregado,3) ?></td><?php endif; ?>
            <td class="text-right"><?= number_format($d->pendiente,3) ?></td>
            <td class="text-right"><?= $d->stock===null?'Pendiente':number_format($d->stock,3) ?></td>
            <?php if ($adelanto): ?><td class="text-right"><?php if ($d->pendiente>0): ?><label class="sr-only" for="adelanto-<?= (int)$d->producto_id ?>">Adelantar <?= html_escape($d->descripcion) ?></label><input class="form-control form-control-sm text-right almacen-adelanto-cantidad" id="adelanto-<?= (int)$d->producto_id ?>" name="cantidades[<?= (int)$d->producto_id ?>]" type="number" min="0" max="<?= html_escape($d->pendiente) ?>" step="0.001" inputmode="decimal" placeholder="0"><?php else: ?>—<?php endif; ?></td><?php endif; ?>
        </tr><?php endforeach; ?>
    </tbody></table></div>
    <?php if ($puede_despachar && !$adelanto): ?><p class="mb-0">Se descontarán del stock todas las cantidades pendientes.</p><?php endif; ?>
    <?php endif; ?>
</div>
<div class="modal-footer"><button type="button" class="btn btn-light" <?= $en_modal?'data-dismiss="modal"':'' ?> <?php if (!$en_modal): ?>onclick="location.href='<?= site_url('almacen/revisar_asignacion/'.$asignacion->id) ?>'"<?php endif; ?>><?= $puede_despachar?'Cancelar':'Cerrar' ?></button>
<?php if ($completa && $despacho): ?><a class="btn btn-primary" href="<?= site_url('almacen/guia_salida/'.$despacho->id) ?>" target="_blank" rel="noopener"><i class="mdi mdi-file-pdf" aria-hidden="true"></i> Guía PDF</a>
<?php elseif ($puede_despachar): ?><button type="submit" class="btn btn-primary"><i class="mdi <?= $adelanto?'mdi-clock-fast':'mdi-truck-delivery' ?>" aria-hidden="true"></i> <?= $adelanto?'Registrar adelanto':($con_entregas?'Despachar lo pendiente':'Confirmar despacho') ?></button><?php endif; ?>
</div>
<?= form_close() ?>
