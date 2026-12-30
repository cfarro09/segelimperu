<?php defined('BASEPATH') OR exit('No direct script access allowed');
// Celda "Fecha" de las listas de asignaciones: día de envío (o de creación si sigue en borrador) y, debajo, la revisión.
$f = function ($valor) { return $valor ? date('d/m/Y', strtotime($valor)) : ''; };
$base = $a->publicado_en ?: $a->creado_en;
$revision = array('aprobado' => 'Aprobada', 'rechazado' => 'Devuelta');
?>
<td class="asignacion-fecha" data-order="<?= html_escape($base) ?>">
    <strong><?= html_escape($f($base)) ?></strong>
    <small class="d-block text-muted"><?= $a->publicado_en ? 'Enviada' : 'Creada' ?> <?= html_escape(date('H:i', strtotime($base))) ?></small>
    <?php if (isset($revision[$a->estado]) && $a->revisado_en): ?><small class="d-block text-muted"><?= $revision[$a->estado] ?> <?= html_escape($f($a->revisado_en)) ?></small><?php endif; ?>
</td>
