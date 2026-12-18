<?php $__env->startSection('title', 'Gestión de radicaciones'); ?>

<?php $__env->startSection('content'); ?>
    <?php
        $formatoCop = function ($valor) {
            if ($valor === null) return 'Por definir';
            return '$ ' . number_format((float) $valor, 0, ',', '.');
        };
    ?>

    <div class="page-header">
        <h1>Gestión de radicaciones</h1>
    </div>

    <?php if(session('estado')): ?>
        <div class="alert show alert-success alert-inline" role="status"><?php echo e(session('estado')); ?></div>
    <?php endif; ?>

    <div class="gestion-stats" aria-label="Resumen de radicaciones">
        <div class="gestion-stat"><span>Total</span><strong><?php echo e($contadores['total']); ?></strong></div>
        <div class="gestion-stat"><span>Sin asignar</span><strong><?php echo e($contadores['sin_asignar']); ?></strong></div>
        <div class="gestion-stat"><span>En proceso</span><strong><?php echo e($contadores['en_proceso']); ?></strong></div>
        <div class="gestion-stat"><span>Finalizadas</span><strong><?php echo e($contadores['finalizadas']); ?></strong></div>
        <div class="gestion-stat"><span>Con saldo pendiente</span><strong><?php echo e($contadores['con_saldo_pendiente']); ?></strong></div>
        <div class="gestion-stat"><span>Por revisar</span><strong><?php echo e($contadores['por_revisar']); ?></strong></div>
    </div>

    <nav class="gestion-tabs" aria-label="Vistas de casos">
        <a href="<?php echo e(route('gestion_radicaciones.index', array_merge(request()->except(['vista', 'page']), ['vista' => 'todas']))); ?>" class="<?php echo e($filtros['vista'] === 'todas' ? 'active' : ''); ?>">Todos</a>
        <a href="<?php echo e(route('gestion_radicaciones.index', array_merge(request()->except(['vista', 'page']), ['vista' => 'sin_operadora']))); ?>" class="<?php echo e($filtros['vista'] === 'sin_operadora' ? 'active' : ''); ?>">Sin operadora (<?php echo e($contadores['sin_asignar']); ?>)</a>
        <a href="<?php echo e(route('gestion_radicaciones.index', array_merge(request()->except(['vista', 'page']), ['vista' => 'con_operadora']))); ?>" class="<?php echo e($filtros['vista'] === 'con_operadora' ? 'active' : ''); ?>">Con operadora</a>
    </nav>

    <?php if($filtros['vista'] === 'con_operadora'): ?>
        <div class="card-panel">
            <h2 class="section-title" style="margin-top:0">Firmas por operadora</h2>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr><th>Operadora</th><th>Firmas asignadas</th></tr>
                    </thead>
                    <tbody>
                        <?php $__empty_1 = true; $__currentLoopData = $operadoras; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $operadora): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                            <tr>
                                <td><?php echo e($operadora->nombre); ?></td>
                                <td>
                                    <?php $__empty_2 = true; $__currentLoopData = ($firmasPorOperadora[$operadora->id] ?? collect()); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $firma): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_2 = false; ?>
                                        <span class="<?php echo e($firma->activa ? 'badge-ok' : 'badge-off'); ?>"><?php echo e($firma->nombre); ?></span>
                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_2): ?>
                                        <span class="muted">Sin firmas fijas</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                            <tr><td colspan="2" class="muted">No hay operadoras.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>

    <div class="card-panel">
        <form method="GET" action="<?php echo e(route('gestion_radicaciones.index')); ?>" class="filters" role="search">
            <input type="hidden" name="vista" value="<?php echo e($filtros['vista']); ?>">
            <div class="field">
                <label for="q">Buscar</label>
                <input id="q" name="q" type="text" value="<?php echo e($filtros['q']); ?>" placeholder="Número, titular, cédula, correo o firma">
            </div>
            <div class="field small">
                <label for="estado">Estado del proceso</label>
                <select id="estado" name="estado">
                    <option value="">Todos</option>
                    <option value="en_proceso" <?php if($filtros['estado'] === 'en_proceso'): echo 'selected'; endif; ?>>En proceso</option>
                    <option value="finalizado" <?php if($filtros['estado'] === 'finalizado'): echo 'selected'; endif; ?>>Finalizado</option>
                </select>
            </div>
            <div class="field small">
                <label for="estado_pago">Estado de pago</label>
                <select id="estado_pago" name="estado_pago">
                    <option value="">Todos</option>
                    <option value="definir" <?php if($filtros['estado_pago'] === 'definir'): echo 'selected'; endif; ?>>Por definir</option>
                    <option value="pendiente" <?php if($filtros['estado_pago'] === 'pendiente'): echo 'selected'; endif; ?>>Pendiente</option>
                    <option value="pagado" <?php if($filtros['estado_pago'] === 'pagado'): echo 'selected'; endif; ?>>Aprobado</option>
                </select>
            </div>
            <div class="field small">
                <label for="area">Área</label>
                <select id="area" name="area">
                    <option value="">Todas</option>
                    <?php $__currentLoopData = $areas; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $clave => $etiqueta): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <option value="<?php echo e($clave); ?>" <?php if($filtros['area'] === $clave): echo 'selected'; endif; ?>><?php echo e($etiqueta); ?></option>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </select>
            </div>
            <div class="field small">
                <label><input type="checkbox" name="sin_asignar" value="1" <?php if(!empty($filtros['sin_asignar'])): echo 'checked'; endif; ?>> Solo sin asignar</label>
            </div>
            <div class="field small">
                <label for="firma_id">Firma</label>
                <select id="firma_id" name="firma_id">
                    <option value="">Todas</option>
                    <?php $__currentLoopData = $firmas; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $firma): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <option value="<?php echo e($firma->id); ?>" <?php if((int) $filtros['firma_id'] === (int) $firma->id): echo 'selected'; endif; ?>>
                            <?php echo e($firma->nombre); ?><?php echo e($firma->activa ? '' : ' (inactiva)'); ?>

                        </option>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </select>
            </div>
            <div class="field small">
                <label for="etapa">Etapa actual</label>
                <select id="etapa" name="etapa">
                    <option value="">Todas</option>
                    <?php $__currentLoopData = $etapasFiltro; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $clave => $etiqueta): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <option value="<?php echo e($clave); ?>" <?php if($filtros['etapa'] === (string) $clave): echo 'selected'; endif; ?>><?php echo e($etiqueta); ?></option>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </select>
            </div>
            <div class="field small">
                <label for="operador_id">Operadora</label>
                <select id="operador_id" name="operador_id">
                    <option value="">Todas</option>
                    <?php $__currentLoopData = $operadoras; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $operadora): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <option value="<?php echo e($operadora->id); ?>" <?php if((int) $filtros['operador_id'] === (int) $operadora->id): echo 'selected'; endif; ?>><?php echo e($operadora->nombre); ?></option>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </select>
            </div>
            <div class="field small">
                <label for="asesor_id">Asesor</label>
                <select id="asesor_id" name="asesor_id">
                    <option value="">Todos</option>
                    <?php $__currentLoopData = $asesores; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $asesor): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <option value="<?php echo e($asesor->id); ?>" <?php if((int) $filtros['asesor_id'] === (int) $asesor->id): echo 'selected'; endif; ?>><?php echo e($asesor->nombre); ?></option>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </select>
            </div>
            <div class="field small">
                <label for="tipo_proceso">Tipo de proceso</label>
                <select id="tipo_proceso" name="tipo_proceso">
                    <option value="">Todos</option>
                    <?php $__currentLoopData = $tiposProceso; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $clave => $etiqueta): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <option value="<?php echo e($clave); ?>" <?php if($filtros['tipo_proceso'] === $clave): echo 'selected'; endif; ?>><?php echo e($etiqueta); ?></option>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </select>
            </div>
            <div class="field small">
                <label for="revisar">Revisión</label>
                <select id="revisar" name="revisar">
                    <option value="">Todas</option>
                    <option value="1" <?php if($filtros['revisar'] === '1'): echo 'selected'; endif; ?>>Por revisar</option>
                    <option value="0" <?php if($filtros['revisar'] === '0'): echo 'selected'; endif; ?>>Sin pendiente</option>
                </select>
            </div>
            <div class="field small">
                <label for="orden">Orden</label>
                <select id="orden" name="orden">
                    <option value="fecha" <?php if($filtros['orden'] === 'fecha'): echo 'selected'; endif; ?>>Fecha (más reciente)</option>
                    <option value="saldo" <?php if($filtros['orden'] === 'saldo'): echo 'selected'; endif; ?>>Saldo (mayor primero)</option>
                </select>
            </div>
            <div class="field small">
                <button type="submit" class="btn btn-primary">Filtrar</button>
            </div>
        </form>
    </div>

    <?php if (\Illuminate\Support\Facades\Blade::check('puede', 'gestion_radicaciones', 'editar')): ?>
    <div class="card-panel">
        <h2 class="section-title" style="margin-top:0">Asignar seleccionadas</h2>
        <form method="POST" action="<?php echo e(route('gestion_radicaciones.asignar_lote')); ?>" id="form-asignar-lote">
            <?php echo csrf_field(); ?>
            <div class="filters">
                <div class="field small">
                    <label for="lote_operador_id">Operadora (activa)</label>
                    <select id="lote_operador_id" name="operador_id" required>
                        <option value="">Selecciona</option>
                        <?php $__currentLoopData = $operadoras; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $op): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <option value="<?php echo e($op->id); ?>"><?php echo e($op->nombre); ?></option>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </select>
                </div>
                <div class="field small">
                    <label for="lote_asesor_id">Asesor (opcional)</label>
                    <select id="lote_asesor_id" name="asesor_id">
                        <option value="">Sin asignar</option>
                        <?php $__currentLoopData = $asesores; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $as): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <option value="<?php echo e($as->id); ?>"><?php echo e($as->nombre); ?></option>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </select>
                </div>
                <div class="field small">
                    <label for="lote_nota">Nota (obligatoria si reasignas)</label>
                    <input id="lote_nota" name="nota" type="text" maxlength="1000" placeholder="Opcional si es primera asignación">
                </div>
                <div class="field small">
                    <button type="submit" class="btn btn-primary">Asignar a seleccionadas</button>
                </div>
            </div>
            <p class="muted" style="margin-top:.5rem">Marca las casillas de las filas y luego aplica. Si alguna ya tenía operadora, escribe nota.</p>
        </form>
    </div>
    <?php endif; ?>
    <div class="card-panel">
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <?php if (\Illuminate\Support\Facades\Blade::check('puede', 'gestion_radicaciones', 'editar')): ?>
                            <th><input type="checkbox" id="chk-all" aria-label="Seleccionar todas"></th>
                        <?php endif; ?>
                        <th>Radicado</th>
                        <th>Titular</th>
                        <th>Cédula</th>
                        <th>Celular</th>
                        <th>Abogado</th>
                        <th>Firma</th>
                        <th>Etapa actual</th>
                        <th>Operadora</th>
                        <th>Asesor</th>
                        <th>Tipo de proceso</th>
                        <th>Estado</th>
                        <th>Pago</th>
                        <th>Valor total</th>
                        <th>Pagado</th>
                        <th>Saldo</th>
                        <th>Avance</th>
                        <th>Fecha</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php $__empty_1 = true; $__currentLoopData = $radicaciones; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $radicacion): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <?php
                            $porcentaje = $radicacion->porcentajePago();
                            $estadoPago = $radicacion->estadoPago();
                            $clasePago = $estadoPago === 'Pagado' ? 'badge-ok' : 'badge-off';
                        ?>
                        <tr>
                            <?php if (\Illuminate\Support\Facades\Blade::check('puede', 'gestion_radicaciones', 'editar')): ?>
                                <td><input type="checkbox" name="radicacion_ids[]" value="<?php echo e($radicacion->id); ?>" form="form-asignar-lote" class="chk-row"></td>
                            <?php endif; ?>
                            <td>
                                <a href="<?php echo e(route('gestion_radicaciones.show', $radicacion)); ?>" class="gestion-numero"><?php echo e($radicacion->numero); ?></a>
                                <?php if($radicacion->revisar_misma_cedula_otra_firma !== null && $radicacion->revisada_en === null): ?>
                                    <span class="badge-revisar" title="<?php echo e($radicacion->revisar_misma_cedula_otra_firma); ?>">Revisar</span>
                                <?php endif; ?>
                            </td>
                            <td><?php echo e($radicacion->titular_nombre ?: ($radicacion->usuario?->nombre ?? '—')); ?></td>
                            <td><?php echo e($radicacion->titular_cedula ?: ($radicacion->usuario?->cedula ?? '—')); ?></td>
                            <td><?php echo e($radicacion->titular_celular ?: '—'); ?></td>
                            <td><?php echo e($radicacion->abogado_nombre ?: '—'); ?></td>
                            <td><?php echo e($radicacion->firma?->nombre ?? '—'); ?></td>
                            <td><?php echo e($radicacion->etiquetaEstadoProceso()); ?></td>
                            <td><?php echo e($radicacion->operador?->nombre ?? 'Por asignar'); ?></td>
                            <td><?php echo e($radicacion->asesor?->nombre ?? 'Por asignar'); ?></td>
                            <td>
                                <?php echo e($radicacion->etiquetaTipoProceso()); ?>

                                <?php if($radicacion->etiquetaArea()): ?>
                                    <br><small class="muted"><?php echo e($radicacion->etiquetaArea()); ?></small>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="<?php echo e($radicacion->estaFinalizada() ? 'badge-ok' : 'badge-off'); ?>">
                                    <?php echo e($radicacion->estaFinalizada() ? 'Finalizado' : 'En proceso'); ?>

                                </span>
                            </td>
                            <td><span class="<?php echo e($clasePago); ?>"><?php echo e($radicacion->etiquetaEstadoPago()); ?></span></td>
                            <td><?php echo e($formatoCop($radicacion->valor_total)); ?></td>
                            <td><?php echo e($radicacion->valor_total === null ? '—' : $formatoCop($radicacion->totalPagado())); ?></td>
                            <td><?php echo e($formatoCop($radicacion->saldo())); ?></td>
                            <td class="gestion-avance">
                                <div class="gestion-bar" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?php echo e($porcentaje !== null ? (int) round($porcentaje) : 0); ?>">
                                    <span style="width: <?php echo e($porcentaje !== null ? min(100, max(0, $porcentaje)) : 0); ?>%"></span>
                                </div>
                                <small><?php echo e($porcentaje !== null ? number_format($porcentaje, 0, ',', '.') . ' %' : 'Por definir'); ?></small>
                            </td>
                            <td><?php echo e($radicacion->created_at?->format('d/m/Y')); ?></td>
                            <td><a class="btn btn-sm" href="<?php echo e(route('gestion_radicaciones.show', $radicacion)); ?>">Ver</a></td>
                        </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <tr><td colspan="<?php echo e(auth()->user()?->tienePermiso('gestion_radicaciones','editar') ? 20 : 19); ?>" class="muted">No hay radicaciones que coincidan con los filtros.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <div class="pagination"><?php echo e($radicaciones->links()); ?></div>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\MATT JURIDICA\Documents\Proyecto\resources\views/gestion/radicaciones/index.blade.php ENDPATH**/ ?>