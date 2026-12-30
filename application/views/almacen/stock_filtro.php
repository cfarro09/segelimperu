<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<div class="custom-control almacen-switch almacen-stock-switch" data-stock-filtro>
    <input type="checkbox" class="custom-control-input" id="solo-con-stock" role="switch">
    <label class="custom-control-label" for="solo-con-stock">Solo con stock</label>
</div>
<?php if(empty($sin_fumi)): ?><div class="custom-control almacen-switch almacen-stock-switch" data-fumi-filtro>
    <input type="checkbox" class="custom-control-input" id="solo-fumi" role="switch">
    <label class="custom-control-label" for="solo-fumi">Producto fumi</label>
</div><?php endif; ?>
