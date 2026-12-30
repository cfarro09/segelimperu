<?php defined('BASEPATH') OR exit('No direct script access allowed');
// Estado de entrega de una asignación aprobada: con adelantos queda "Entrega parcial" hasta entregar todo.
$entrega = $entrega ?? 'ninguna';
if ($entrega === 'completa'): ?><span class="badge badge-info">Despachada</span><?php
elseif ($entrega === 'parcial'): ?><span class="badge badge-warning">Entrega parcial</span><?php endif;
