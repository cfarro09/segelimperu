<?php defined('BASEPATH') OR exit('No direct script access allowed');
$dias = array('domingo','lunes','martes','miércoles','jueves','viernes','sábado');
$f = DateTime::createFromFormat('!Y-m-d', $fecha);
$fecha_texto = $dias[(int)$f->format('w')].' '.$f->format('d/m/Y');
$es_hoy = $fecha === $hoy;
$dia = $dias[(int)$f->format('w')]; $dia_plural = 'los '.$dia.(substr($dia, -1)==='s' ? '' : 's');
$url = function($vista) use ($fecha, $hoy) { return site_url('cecon/asistencia').'?vista='.urlencode($vista).($fecha !== $hoy ? '&fecha='.urlencode($fecha) : ''); };
// Cantidad de clientes de un supervisor: abre la ventana con esa lista. El cero no tiene nada que mostrar.
$cantidad = function($s, $n, $filtro, $texto) {
    if(!$n) { echo '0'; return; }
    echo '<button type="button" class="btn btn-link p-0 font-weight-bold" style="text-decoration:underline" data-cecon-clientes="'.$filtro.'" data-supervisor="'.(int)$s->id.'" aria-haspopup="dialog" title="Ver '.$texto.'" aria-label="'.$n.': ver '.$texto.' de '.html_escape($s->nombre).'">'.$n.'</button>';
};
?>
<div class="content"><div class="container-fluid">
<?php $this->load->view('almacen/cabecera', array('cabecera_titulo'=>'Monitor de asistencia', 'cabecera_solo_lectura'=>!$puede_marcar)); ?>

<div class="card-box">
    <form class="cecon-barra" method="get" action="<?= site_url('cecon/asistencia') ?>">
        <input type="hidden" name="vista" value="<?= html_escape($vista) ?>">
        <label for="cecon-fecha" class="mb-0 font-weight-bold">Día</label>
        <input type="date" id="cecon-fecha" name="fecha" class="form-control form-control-sm" value="<?= html_escape($fecha) ?>" max="<?= html_escape($hoy) ?>" required>
        <button type="submit" class="btn btn-sm btn-primary">Ver día</button>
        <?php if(!$es_hoy): ?><a class="btn btn-sm btn-light" href="<?= html_escape(site_url('cecon/asistencia').'?vista='.urlencode($vista)) ?>">Ir a hoy</a><?php endif; ?>
        <span class="cecon-barra-estado"><?= html_escape(ucfirst($fecha_texto)) ?> · <?= $es_hoy ? 'datos al '.html_escape((new DateTime('now', new DateTimeZone('America/Lima')))->format('H:i')).' (hora de Lima)' : 'día anterior' ?></span>
        <label class="cecon-auto mb-0"><input type="checkbox" data-cecon-auto<?= $es_hoy ? '' : ' disabled' ?>> Actualizar cada 60 s</label>
        <button type="button" class="btn btn-sm btn-outline-primary" data-toggle="modal" data-target="#cecon-reporte"><i class="mdi mdi-file-excel" aria-hidden="true"></i> Descargar reporte</button>
    </form>

    <?php if(!$es_hoy): ?><div class="alert alert-info mt-2 mb-0" role="status">Está viendo un día anterior. Una asistencia puede llegar con retraso si el supervisor la registró sin conexión; en ese caso se cuenta en el día en que llegó el operario.</div><?php endif; ?>

    <div class="cecon-kpis" role="group" aria-label="Resumen del día">
        <div class="cecon-kpi"><span class="cecon-kpi-valor"><?= (int)$resumen['total'] ?></span><span class="cecon-kpi-etiqueta">Clientes activos</span><small><?= (int)$resumen['sin_supervisor'] ?> sin supervisor asignado<?= $resumen['no_aplica'] ? ' · '.(int)$resumen['no_aplica'].' no aplica'.($resumen['no_aplica']===1?'':'n').' este día' : '' ?></small></div>
        <div class="cecon-kpi cecon-kpi-ok"><span class="cecon-kpi-valor"><?= (int)$resumen['con'] ?></span><span class="cecon-kpi-etiqueta">Con asistencia</span>
            <div class="progress" role="progressbar" aria-label="Clientes con asistencia" aria-valuenow="<?= (int)$resumen['porcentaje'] ?>" aria-valuemin="0" aria-valuemax="100"><div class="progress-bar bg-success" style="width: <?= (int)$resumen['porcentaje'] ?>%"></div></div>
            <small><?= (int)$resumen['porcentaje'] ?> % · <?= (int)$resumen['operarios'] ?> operario<?= $resumen['operarios']===1?'':'s' ?></small></div>
        <div class="cecon-kpi <?= $resumen['sin']?'cecon-kpi-alerta':'cecon-kpi-ok' ?>"><span class="cecon-kpi-valor"><?= (int)$resumen['sin'] ?></span><span class="cecon-kpi-etiqueta">Sin asistencia</span><small>clientes por registrar</small></div>
        <div class="cecon-kpi <?= $resumen['supervisores_sin_registrar']?'cecon-kpi-alerta':'cecon-kpi-ok' ?>"><span class="cecon-kpi-valor"><?= (int)$resumen['supervisores_sin_registrar'] ?></span><span class="cecon-kpi-etiqueta">Supervisores sin registrar nada</span><small>de <?= (int)$resumen['supervisores'] ?> supervisores</small></div>
    </div>

    <div class="pendientes-barra">
        <nav class="pendientes-vistas" aria-label="Cambiar de vista">
            <?php foreach(Cecon_asistencia_model::VISTAS as $clave=>$texto): $actual=$vista===$clave; ?>
            <a class="btn btn-sm <?= $actual?'btn-primary':'btn-light' ?>" href="<?= html_escape($url($clave)) ?>"<?= $actual?' aria-current="page"':'' ?>><?= html_escape($texto) ?> <span class="badge <?= $actual?'badge-light':($clave==='sin'&&$conteos['sin']?'badge-danger':'badge-secondary') ?>"><?= (int)$conteos[$clave] ?></span></a>
            <?php endforeach; ?>
        </nav>
    </div>

    <?php if($vista==='sin' && !$resumen['sin'] && $resumen['total']): ?><div class="alert alert-success" role="status">Todos los clientes que aplican tienen asistencia registrada este día.</div><?php endif; ?>

    <?php if($vista==='supervisores'): ?>
    <div class="table-responsive"><table data-almacen-tabla data-filtros-columna class="table table-striped cecon-tabla"><thead><tr>
        <th data-filtro="lista">Supervisor</th><th>Clientes asignados</th><th>Con asistencia</th><th>Sin asistencia</th><th>No aplica</th><th>Cumplimiento</th><th>Operarios</th><th>Última llegada</th><th data-filtro="lista">Estado</th>
    </tr></thead><tbody>
    <?php foreach($supervisores as $s): ?>
    <tr class="<?= $s->asignado && $s->con===0 && $s->sin>0 ? 'cecon-fila-alerta' : '' ?>">
        <td><?= html_escape($s->nombre) ?></td>
        <td class="text-right" data-order="<?= (int)$s->clientes ?>"><?php $cantidad($s, (int)$s->clientes, 'todos', 'clientes asignados'); ?></td>
        <td class="text-right" data-order="<?= (int)$s->con ?>"><?php $cantidad($s, (int)$s->con, 'con', 'clientes con asistencia'); ?></td>
        <td class="text-right" data-order="<?= (int)$s->sin ?>"><?php $cantidad($s, (int)$s->sin, 'sin', 'clientes sin asistencia'); ?></td>
        <td class="text-right" data-order="<?= (int)$s->no_aplica ?>"><?php $cantidad($s, (int)$s->no_aplica, 'no_aplica', 'clientes que no aplican'); ?></td>
        <td data-order="<?= (int)$s->porcentaje ?>"><?php if(!$s->aplican): ?>—<?php else: ?><div class="cecon-progreso"><div class="progress"><div class="progress-bar <?= $s->con===0?'bg-danger':($s->sin?'bg-warning':'bg-success') ?>" style="width: <?= (int)$s->porcentaje ?>%"></div></div><span><?= (int)$s->porcentaje ?> %</span></div><?php endif; ?></td>
        <td class="text-right"><?= (int)$s->operarios ?></td>
        <td data-order="<?= html_escape((string)$s->ultimo) ?>"><?= $s->ultimo ? html_escape(Cecon_model::hora($s->ultimo)) : '—' ?></td>
        <td><span class="badge <?= html_escape($s->estado[1]) ?>"><?= html_escape($s->estado[0]) ?></span></td>
    </tr>
    <?php endforeach; ?>
    </tbody></table></div>
    <?php else: ?>
    <div class="table-responsive"><table data-almacen-tabla data-filtros-columna class="table table-striped cecon-tabla"><thead><tr>
        <th>Código</th><th>Cliente</th><th data-filtro="lista">Supervisor</th><th>Servicio</th><th data-filtro="lista">Estado</th><th>Operarios</th><th>Registros</th><th>Primera llegada</th><th>Última llegada</th><th><span class="sr-only">Acciones</span></th>
    </tr></thead><tbody>
    <?php foreach($clientes as $c):
        if($c->registrada) $estado = array('Registrada', 'badge-success'); elseif($c->no_aplica) $estado = array('No aplica', 'badge-secondary'); elseif(!$c->con_supervisor) $estado = array('Sin supervisor', 'badge-secondary'); else $estado = array('Sin registrar', 'badge-danger');
 ?>
    <tr class="<?= !$c->registrada && !$c->no_aplica ? 'cecon-fila-alerta' : '' ?>">
        <td><?= html_escape($c->codigo) ?></td>
        <td><?= html_escape($c->nombre) ?></td>
        <td><?= $c->con_supervisor ? html_escape($c->supervisor!=='' ? $c->supervisor : 'Supervisor #'.$c->supervisor_id) : '—' ?></td>
        <td class="pendiente-detalle"><?= $c->servicio!=='' ? html_escape($c->servicio) : '<span class="text-muted">Sin horario</span>' ?><?php if($c->servicio!=='' && $c->horario_antiguo): ?><div class="small text-muted">Horario antiguo, sin actualizar</div><?php endif; ?><?php if($c->fuera_de_horario): ?><div class="small text-muted">No trabaja <?= html_escape($dia_plural) ?></div><?php endif; ?></td>
        <td><span class="badge <?= html_escape($estado[1]) ?>"><?= html_escape($estado[0]) ?></span><?php if($c->no_aplica): ?><?php if($c->motivo!==''): ?><div class="small"><?= html_escape($c->motivo) ?></div><?php endif; ?><div class="small text-muted"><?= html_escape($c->marcado) ?></div><?php endif; ?></td>
        <td class="text-right"><?= $c->registrada ? (int)$c->operarios : '—' ?></td>
        <td class="text-right"><?= $c->registrada ? (int)$c->envios : '—' ?></td>
        <td data-order="<?= html_escape((string)$c->primero) ?>"><?= $c->primero ? html_escape(Cecon_model::hora($c->primero)) : '—' ?></td>
        <td data-order="<?= html_escape((string)$c->ultimo) ?>"><?= $c->ultimo ? html_escape(Cecon_model::hora($c->ultimo)) : '—' ?></td>
        <td class="almacen-celda-acciones"><?php if($c->registrada): ?><div class="almacen-acciones-iconos">
            <button type="button" class="btn btn-light" data-cecon-asistencia data-id="<?= (int)$c->id ?>" data-codigo="<?= html_escape($c->codigo) ?>" data-nombre="<?= html_escape($c->nombre) ?>" data-almacen-tooltip title="Ver asistencia registrada" aria-label="Ver la asistencia registrada de <?= html_escape($c->nombre) ?>" aria-haspopup="dialog"><i class="mdi mdi-eye" aria-hidden="true"></i></button>
        </div><?php else: ?><span class="text-muted" aria-hidden="true">—</span><span class="sr-only">Sin asistencia registrada</span><?php endif; ?></td>
    </tr>
    <?php endforeach; ?>
    </tbody></table></div>
    <?php endif; ?>
</div>
</div></div>
<div class="modal fade cecon-modal cecon-modal-chico" id="cecon-reporte" tabindex="-1" role="dialog" aria-labelledby="cecon-reporte-titulo" aria-hidden="true">
    <div class="modal-dialog" role="document"><form class="modal-content" method="get" action="<?= site_url('cecon/asistencia_reporte') ?>">
        <div class="modal-header"><h5 class="modal-title mb-0" id="cecon-reporte-titulo">Descargar reporte de asistencia</h5><button type="button" class="close" data-dismiss="modal" aria-label="Cerrar"><span aria-hidden="true">&times;</span></button></div>
        <div class="modal-body">
            <div class="form-row">
                <div class="form-group col-sm-6"><label for="cecon-reporte-desde">Desde</label><input type="date" id="cecon-reporte-desde" name="desde" class="form-control" value="<?= html_escape($fecha) ?>" max="<?= html_escape($hoy) ?>" required></div>
                <div class="form-group col-sm-6"><label for="cecon-reporte-hasta">Hasta</label><input type="date" id="cecon-reporte-hasta" name="hasta" class="form-control" value="<?= html_escape($fecha) ?>" max="<?= html_escape($hoy) ?>" required></div>
            </div>
            <div class="form-group"><label for="cecon-reporte-supervisor">Supervisor</label><select id="cecon-reporte-supervisor" name="supervisor" class="form-control"><option value="">Todos</option>
                <?php foreach($supervisores as $s): ?><option value="<?= (int)$s->id ?>"><?= html_escape($s->nombre) ?></option><?php endforeach; ?></select></div>
            <p class="small text-muted mb-0">Excel con dos hojas: cada operario con su hora de llegada y observación, y el estado de cada cliente por día. Hasta <?= (int)Cecon_asistencia_model::REPORTE_DIAS ?> días.</p>
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-light" data-dismiss="modal">Cerrar</button><button type="submit" class="btn btn-primary">Descargar Excel</button></div>
    </form></div>
</div>
<div class="modal fade cecon-modal" id="cecon-asistencia" tabindex="-1" role="dialog" aria-labelledby="cecon-asistencia-titulo" aria-hidden="true">
    <div class="modal-dialog" role="document" style="max-width:760px"><div class="modal-content">
        <div class="modal-header">
            <div class="cecon-cabecera"><span class="cecon-codigo" data-cec="codigo"></span><h5 class="modal-title mb-0" id="cecon-asistencia-titulo" data-cec="cliente"></h5></div>
            <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar"><span aria-hidden="true">&times;</span></button>
        </div>
        <div class="modal-body">
            <p role="status" aria-live="polite" class="cecon-estado-carga" data-cec="carga">Cargando asistencia…</p>
            <div class="alert alert-danger" role="alert" data-cec="error" hidden></div>
            <div data-cec="contenido" hidden>
                <p class="cecon-resumen">
                    <span><i class="mdi mdi-account" aria-hidden="true"></i> <strong>Supervisor:</strong> <span data-cec="supervisor"></span></span>
                    <span><i class="mdi mdi-calendar" aria-hidden="true"></i> <strong>Día:</strong> <span data-cec="fecha"></span></span>
                </p>
                <div class="table-responsive"><table class="table table-sm table-striped cecon-operarios mb-1" data-cec="tabla">
                    <caption class="sr-only">Operarios registrados</caption>
                    <thead><tr><th scope="col" class="text-right">N.º</th><th scope="col">Operario</th><th scope="col">Llegada</th><th scope="col">Observación</th></tr></thead>
                    <tbody data-cec="filas"></tbody>
                </table></div>
                <p class="cecon-vacio" data-cec="vacio" hidden>No hay asistencia registrada para este día.</p>
                <p class="small text-muted mb-0"><span data-cec="total"></span><span data-cec="anulados"></span></p>
            </div>
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-light" data-dismiss="modal">Cerrar</button></div>
    </div></div>
</div>
<?php if($vista==='supervisores'):
$dato = function($c) { return array('id'=>(int)$c->id, 'codigo'=>(string)$c->codigo, 'nombre'=>(string)$c->nombre, 'asignado'=>$c->con_supervisor, 'registrada'=>$c->registrada, 'noAplica'=>$c->no_aplica, 'motivo'=>(string)$c->motivo, 'marcado'=>$c->marcado,
    'operarios'=>$c->operarios, 'ultimo'=>$c->ultimo ? Cecon_model::hora($c->ultimo) : '', 'servicio'=>$c->servicio, 'antiguo'=>$c->horario_antiguo, 'fuera'=>$c->fuera_de_horario); };
$listas = array();
foreach($supervisores as $s) $listas[(int)$s->id] = array('nombre'=>$s->nombre, 'clientes'=>array_map($dato, $s->lista));
?>
<div class="modal fade cecon-modal" id="cecon-clientes" tabindex="-1" role="dialog" aria-labelledby="cecon-clientes-titulo" aria-hidden="true">
    <div class="modal-dialog" role="document" style="max-width:860px"><div class="modal-content">
        <div class="modal-header">
            <div><h5 class="modal-title mb-0" id="cecon-clientes-titulo" data-cli="titulo"></h5><small class="text-muted">Clientes · <?= html_escape($fecha_texto) ?></small></div>
            <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar"><span aria-hidden="true">&times;</span></button>
        </div>
        <div class="modal-body">
            <div class="pendientes-vistas mb-2" role="group" aria-label="Filtrar clientes" data-cli="filtros">
                <?php foreach(array('todos'=>'Asignados','con'=>'Con asistencia','sin'=>'Sin asistencia','no_aplica'=>'No aplica') as $clave=>$texto): ?>
                <button type="button" class="btn btn-sm btn-light" data-cli-filtro="<?= $clave ?>" aria-pressed="false"><?= $texto ?> <span class="badge badge-secondary"></span></button>
                <?php endforeach; ?>
            </div>
            <div class="alert alert-danger" role="alert" data-cli="error" hidden></div>
            <?php if($puede_marcar): ?><div class="alert alert-secondary py-2 mb-2" data-cli="sugerencia" hidden><span data-cli="sugerencia-texto"></span> <button type="button" class="btn btn-sm btn-primary ml-2" data-cli="marcar-sugeridos"></button></div>
            <p class="small mb-2" role="status" aria-live="polite" data-cli="aviso"></p><?php endif; ?>
            <div class="table-responsive"><table class="table table-sm table-striped cecon-operarios mb-1" data-cli="tabla">
                <caption class="sr-only">Lista de clientes</caption>
                <thead><tr><th scope="col">Código</th><th scope="col">Cliente</th><th scope="col">Servicio</th><th scope="col">Estado</th><th scope="col" class="text-right">Operarios</th><th scope="col">Última llegada</th><?php if($puede_marcar): ?><th scope="col"><span class="sr-only">Acción</span></th><?php endif; ?></tr></thead>
                <tbody data-cli="filas"></tbody>
            </table></div>
            <p class="cecon-vacio" data-cli="vacio" role="status" hidden>No hay clientes en esta lista.</p>
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-light" data-dismiss="modal">Cerrar</button></div>
    </div></div>
</div>
<?php endif; ?>
<?php $this->load->view('almacen/datatables'); ?>
<?php if($vista==='supervisores'): ?>
<script>
jQuery(function($) {
    var listas=<?= json_encode((object)$listas, JSON_UNESCAPED_UNICODE|JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_INVALID_UTF8_SUBSTITUTE) ?>,
        puede=<?= json_encode($puede_marcar) ?>, fecha=<?= json_encode($fecha) ?>, dia=<?= json_encode($dia_plural, JSON_UNESCAPED_UNICODE) ?>, token=<?= json_encode($token) ?>, url=<?= json_encode(site_url('cecon/asistencia_no_aplica')) ?>;
    var modal=$('#cecon-clientes'), raiz=modal[0], clientes=[], filtro='todos', enviando=false, cambios=false, viendo=false;
    function campo(n) { return raiz.querySelector('[data-cli="'+n+'"]'); }
    function celda(fila, valor, clase) { var td=document.createElement('td'); td.textContent=valor; if(clase) td.className=clase; fila.appendChild(td); return td; }
    function nota(td, valor) { var el=document.createElement('div'); el.className='small text-muted'; el.textContent=valor; td.appendChild(el); }
    function boton(texto, clase, accion) { var b=document.createElement('button'); b.type='button'; b.className='btn btn-sm '+clase; b.textContent=texto; b.disabled=enviando; b.addEventListener('click', accion); return b; }
    function situacion(c) { return c.registrada ? 'con' : c.noAplica ? 'no_aplica' : 'sin'; }
    function lista(f) { return clientes.filter(function(c) { return f==='todos' || situacion(c)===f; }); }
    function sugeridos() { return lista('sin').filter(function(c) { return c.fuera; }); }
    function error(texto) { campo('error').textContent=texto || ''; campo('error').hidden=!texto; }
    function pintar() {
        var cuerpo=campo('filas'), visibles=lista(filtro), n; cuerpo.textContent='';
        visibles.forEach(function(c) {
            var tr=document.createElement('tr'), td, el, s=situacion(c);
            celda(tr, c.codigo); celda(tr, c.nombre);
            td=celda(tr, c.servicio || 'Sin horario', c.servicio ? '' : 'text-muted');
            if(c.servicio && c.antiguo) nota(td, 'Horario antiguo, sin actualizar');
            if(c.fuera) nota(td, 'No trabaja '+dia);
            td=celda(tr, ''); el=document.createElement('span');
            el.className='badge '+(s==='con' ? 'badge-success' : s==='sin' && c.asignado ? 'badge-danger' : 'badge-secondary');
            el.textContent=s==='con' ? 'Registrada' : s==='no_aplica' ? 'No aplica' : c.asignado ? 'Sin registrar' : 'Sin supervisor'; td.appendChild(el);
            if(c.marcado) nota(td, c.marcado);
            td=celda(tr, c.registrada ? '' : '—', 'text-right');
            if(c.registrada) {
                el=boton(String(c.operarios), 'btn-link p-0 font-weight-bold', function() { verOperarios(c); }); el.style.textDecoration='underline';
                el.title='Ver operarios'; el.setAttribute('aria-label', c.operarios+': ver operarios de '+c.nombre); td.appendChild(el);
            }
            celda(tr, c.ultimo || '—');
            if(puede) {
                td=celda(tr, '', 'text-right text-nowrap');
                if(s!=='con') {
                    el=boton(s==='sin' ? 'No aplica' : 'Volver a contar', s==='sin' ? 'btn-outline-secondary' : 'btn-light', function() { cambiar([c], s==='sin'); });
                    el.setAttribute('aria-label', el.textContent+': '+c.nombre); td.appendChild(el);
                }
            }
            cuerpo.appendChild(tr);
        });
        campo('tabla').hidden=!visibles.length; campo('vacio').hidden=!!visibles.length;
        raiz.querySelectorAll('[data-cli-filtro]').forEach(function(b) {
            var activo=b.dataset.cliFiltro===filtro;
            b.classList.toggle('btn-primary', activo); b.classList.toggle('btn-light', !activo); b.setAttribute('aria-pressed', String(activo));
            b.querySelector('.badge').className='badge '+(activo ? 'badge-light' : 'badge-secondary');
            b.querySelector('.badge').textContent=lista(b.dataset.cliFiltro).length;
        });
        if(!puede) return;
        n=sugeridos().length; campo('sugerencia').hidden=!n || (filtro!=='sin' && filtro!=='todos');
        campo('sugerencia-texto').textContent='Según su horario, '+n+(n===1 ? ' cliente no trabaja ' : ' clientes no trabajan ')+dia+'.';
        campo('marcar-sugeridos').textContent=n===1 ? 'Marcarlo como no aplica' : 'Marcar los '+n+' como no aplica'; campo('marcar-sugeridos').disabled=enviando;
    }
    // Guarda sin cerrar la ventana; la tabla de atrás se actualiza al cerrarla.
    function cambiar(grupo, marcar) {
        if(enviando || !grupo.length) return;
        enviando=true; error(''); pintar();
        $.ajax({url:url, method:'POST', dataType:'json', data:{token:token, fecha:fecha, accion:marcar ? 'marcar' : 'quitar', ids:grupo.map(function(c) { return c.id; }),
                motivo:marcar && grupo.every(function(c) { return c.fuera; }) ? 'No trabaja según su horario' : ''}})
            .done(function() {
                enviando=false; cambios=true;
                grupo.forEach(function(c) { c.noAplica=marcar; c.marcado=marcar ? 'Marcado ahora' : ''; });
                var aviso=campo('aviso'); aviso.textContent=(grupo.length===1 ? grupo[0].nombre : grupo.length+' clientes')+(marcar ? ' no aplica'+(grupo.length===1 ? '' : 'n')+' este día. ' : grupo.length===1 ? ' vuelve a contar. ' : ' vuelven a contar. ');
                aviso.appendChild(boton('Deshacer', 'btn-link p-0', function() { cambiar(grupo, !marcar); }));
                pintar(); aviso.querySelector('button').focus({preventScroll:true});
            })
            .fail(function(xhr) { enviando=false; pintar(); error(xhr.responseJSON && xhr.responseJSON.error ? xhr.responseJSON.error : 'No se pudo guardar. Actualice la página e intente nuevamente.'); });
    }
    $(document).on('click','[data-cecon-clientes]',function() {
        var l=listas[this.dataset.supervisor]; if(!l) return;
        clientes=l.clientes; filtro=this.dataset.ceconClientes; campo('titulo').textContent=l.nombre; error(''); if(puede) campo('aviso').textContent='';
        pintar(); modal.modal('show');
    });
    modal.on('click','[data-cli-filtro]',function() { filtro=this.dataset.cliFiltro; error(''); pintar(); });
    modal.on('click','[data-cli="marcar-sugeridos"]',function() { cambiar(sugeridos(), true); });
    // Una ventana a la vez: se cierra esta lista, se muestran los operarios y, al cerrarlos, se vuelve a la lista.
    function verOperarios(c) {
        viendo=true;
        modal.one('hidden.bs.modal',function() {
            $(document).trigger('cecon:operarios',[c]);
            $('#cecon-asistencia').one('hidden.bs.modal',function() { viendo=false; modal.modal('show'); });
        }).modal('hide');
    }
    modal.on('hidden.bs.modal',function() { if(cambios && !viendo) location.reload(); });
});
</script>
<?php endif; ?>
<script>
jQuery(function($) {
    var modal=$('#cecon-asistencia'), raiz=modal[0], url=<?= json_encode(site_url('cecon/asistencia_detalle')) ?>, fecha=<?= json_encode($fecha) ?>, peticion=null;
    function campo(n) { return raiz.querySelector('[data-cec="'+n+'"]'); }
    function texto(n, v) { campo(n).textContent=v || '—'; }
    function mostrar(n, v) { campo(n).hidden=!v; }
    function celda(fila, valor, clase) { var td=document.createElement('td'); td.textContent=valor; if(clase) td.className=clase; fila.appendChild(td); }
    function pintar(d) {
        texto('codigo', d.codigo); texto('cliente', d.cliente); texto('supervisor', d.supervisor);
        var partes=d.fecha.split('-'); texto('fecha', partes[2]+'/'+partes[1]+'/'+partes[0]);
        var cuerpo=campo('filas'), n=d.operarios.length; cuerpo.textContent='';
        d.operarios.forEach(function(o, i) {
            var tr=document.createElement('tr');
            celda(tr, String(i+1), 'text-right'); celda(tr, o.nombre); celda(tr, o.hora); celda(tr, o.observacion || '—', o.observacion ? '' : 'text-muted');
            cuerpo.appendChild(tr);
        });
        mostrar('tabla', n>0); mostrar('vacio', n===0);
        campo('total').textContent=n+' operario'+(n===1?'':'s');
        campo('anulados').textContent=d.anulados ? ' · '+d.anulados+' registro'+(d.anulados===1?'':'s')+' anulado'+(d.anulados===1?'':'s')+' no se cuenta'+(d.anulados===1?'':'n') : '';
        mostrar('contenido', true);
    }
    function abrir(id, codigo, nombre) {
        texto('codigo', codigo); texto('cliente', nombre);
        mostrar('contenido', false); mostrar('error', false); mostrar('carga', true);
        if(peticion) peticion.abort();
        modal.modal('show');
        peticion=$.ajax({url:url+'/'+encodeURIComponent(id)+'?fecha='+encodeURIComponent(fecha), dataType:'json', cache:false})
            .done(function(d) { mostrar('carga', false); pintar(d); })
            .fail(function(xhr, estado) {
                if(estado==='abort') return;
                mostrar('carga', false);
                campo('error').textContent=xhr.responseJSON && xhr.responseJSON.error ? xhr.responseJSON.error : 'No se pudo cargar la asistencia. Actualice la página e intente nuevamente.';
                mostrar('error', true);
            });
    }
    $(document).on('click','[data-cecon-asistencia]',function() { abrir(this.dataset.id, this.dataset.codigo, this.dataset.nombre); });
    $(document).on('cecon:operarios',function(e, c) { abrir(c.id, c.codigo, c.nombre); });
    // El reporte reemplaza al Excel de la tabla, que solo copiaba lo que se ve.
    $('table[data-almacen-tabla]').each(function() { $(this).DataTable().buttons('.buttons-excel').remove(); });
    // Fechas del reporte: en orden y sin pasar el máximo de días.
    var desde=$('#cecon-reporte-desde')[0], hasta=$('#cecon-reporte-hasta')[0], maximo=<?= (int)Cecon_asistencia_model::REPORTE_DIAS ?>;
    function revisar() {
        var dias=(Date.parse(hasta.value)-Date.parse(desde.value))/86400000;
        hasta.setCustomValidity(dias<0 ? 'Debe ser igual o posterior a la fecha «Desde».' : dias>=maximo ? 'El reporte admite hasta '+maximo+' días.' : '');
    }
    $([desde, hasta]).on('input change', revisar);
    $('#cecon-reporte form').on('submit',function() { $('#cecon-reporte').modal('hide'); });
    modal.on('hidden.bs.modal', function() { if(peticion) peticion.abort(); });
});
</script>
<script>
jQuery(function($) {
    var casilla=document.querySelector('[data-cecon-auto]'), clave='cecon-asistencia-auto', temporizador=null;
    if(!casilla) return;
    function guardado() { try { return sessionStorage.getItem(clave)==='1'; } catch(e) { return false; } }
    function guardar(v) { try { sessionStorage.setItem(clave, v?'1':'0'); } catch(e) {} }
    function ajustar() {
        clearTimeout(temporizador);
        if(casilla.checked && !casilla.disabled) temporizador=setTimeout(function() { if(document.querySelector('.modal.show')) ajustar(); else location.reload(); }, 60000); // No recarga con una ventana abierta.
    }
    casilla.checked=guardado() && !casilla.disabled;
    casilla.addEventListener('change', function() { guardar(casilla.checked); ajustar(); });
    ajustar();
});
</script>
