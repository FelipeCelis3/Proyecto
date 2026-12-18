<?php $__env->startSection('title', 'Mis radicaciones'); ?>

<?php $__env->startSection('content'); ?>
    <?php
        $formatoCop = function ($valor) {
            if ($valor === null) return null;
            return '$ ' . number_format((float) $valor, 0, ',', '.');
        };
        $totalCasos = $historial->total();
        $nombreFirma = $usuario->firma?->nombre ?? $usuario->nombre;
    ?>

    <?php if(session('estado')): ?>
        <div class="rad-panel" style="margin-bottom:1.25rem;border-left:4px solid #0f766e;">
            <div class="rad-panel-body" style="padding:1rem 1.25rem;">
                <strong style="color:#0f172a;"><?php echo e(session('estado')); ?></strong>
            </div>
        </div>
    <?php endif; ?>

    <header class="rad-hero">
        <div class="rad-hero-body">
            <p class="rad-hero-eyebrow">Portal del usuario</p>
            <h1 class="rad-page-title">Mis radicaciones</h1>
            <p class="rad-page-lead">Hola, <?php echo e($nombreFirma); ?>. Consulta el estado de tus solicitudes y el avance de cada proceso.</p>
            <p style="margin-top:1rem;"><a class="rad-logout" href="<?php echo e(route('radicacion.publica.create')); ?>" style="text-decoration:none;">Nueva radicación</a></p>
        </div>
        <div class="rad-hero-stats" aria-label="Resumen de tus radicaciones">
            <div class="rad-hero-stat">
                <strong><?php echo e(number_format($totalCasos, 0, ',', '.')); ?></strong>
                <span><?php echo e($totalCasos === 1 ? 'Radicación' : 'Radicaciones'); ?></span>
            </div>
            <div class="rad-hero-stat">
                <strong><?php echo e($formatoCop($deudaTotal)); ?></strong>
                <span>Deuda total</span>
            </div>
        </div>
    </header>

    <?php if(! $seleccionada): ?>
        <section class="rad-panel rad-empty-panel" aria-label="Sin radicaciones">
            <div class="rad-empty">
                <span class="rad-empty-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><path d="M9 13h6"/><path d="M9 17h4"/></svg>
                </span>
                <strong>Aún no tienes radicaciones</strong>
                <p>Cuando se reciba una radicación asociada a tu correo, aparecerá aquí con su seguimiento.</p>
            </div>
        </section>
    <?php else: ?>
        <?php
            $etapas = $seleccionada->etapas;
            $etapaActualId = $seleccionada->etapaActual()?->id;
            $totalPagado = $seleccionada->totalPagado();
            $saldo = $seleccionada->saldo();
            $porcentaje = $seleccionada->porcentajePago();
            $estadoPago = $seleccionada->estadoPago();
            $valorTotal = $seleccionada->valor_total;
            $completadas = $etapas->whereNotNull('completada_en')->count();
            $totalEtapas = $etapas->count();
            $avanceEtapas = $totalEtapas > 0 ? min(100, max(0, round($completadas / $totalEtapas * 100))) : 0;
            $procesoCompleto = $etapas->firstWhere('numero', 5)?->completada_en !== null;
        ?>

        <div class="rad-grid">
            <aside class="rad-panel rad-historial" aria-labelledby="titulo-historial">
                <div class="rad-panel-header">
                    <div>
                        <h2 id="titulo-historial" class="rad-panel-title">Historial</h2>
                        <p class="rad-panel-sub">Tus radicaciones, de la más reciente a la más antigua.</p>
                    </div>
                    <span class="rad-count"><?php echo e(number_format($totalCasos, 0, ',', '.')); ?></span>
                </div>
                <?php if($seleccionada->etapas->firstWhere('numero', 5)?->completada_en !== null): ?>
                    <p class="rad-panel-body" style="padding-bottom:0">
                        <a class="rad-doc-link" href="<?php echo e(route('radicaciones.documentos_proceso', $seleccionada)); ?>">Visualiza tu proceso</a>
                    </p>
                <?php endif; ?>
                <div class="rad-panel-body">
                    <?php if($historial->isEmpty()): ?>
                        <p class="rad-panel-sub">No hay radicaciones para mostrar.</p>
                    <?php else: ?>
                        <ul class="rad-history-list">
                            <?php $__currentLoopData = $historial; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <?php
                                    $activaItem = (int) $item->id === (int) $seleccionada->id;
                                    $etapaItem = $item->etapaActual();
                                    $estadoTexto = $etapaItem?->nombre ?? 'Finalizado';
                                ?>
                                <li class="rad-history-item <?php echo e($activaItem ? 'active' : ''); ?>">
                                    <a href="<?php echo e(route('radicaciones.show', $item)); ?>" <?php if($activaItem): ?> aria-current="true" <?php endif; ?>>
                                        <span class="rad-history-marker" aria-hidden="true"></span>
                                        <span class="rad-history-info">
                                            <span class="rad-history-name"><?php echo e($item->titular_nombre ?: $usuario->nombre); ?></span>
                                            <span class="rad-history-meta">
                                                <span class="rad-history-stage <?php echo e($etapaItem ? '' : 'is-finished'); ?>"><?php echo e($estadoTexto); ?></span>
                                            </span>
                                        </span>
                                    </a>
                                </li>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </ul>

                        <?php if($historial->hasPages()): ?>
                            <nav class="rad-pagination" aria-label="Paginación del historial">
                                <?php if($historial->onFirstPage()): ?>
                                    <span class="rad-page-link disabled" aria-hidden="true">Anterior</span>
                                <?php else: ?>
                                    <a class="rad-page-link" href="<?php echo e($historial->previousPageUrl()); ?>">Anterior</a>
                                <?php endif; ?>

                                <?php $__currentLoopData = $historial->getUrlRange(1, $historial->lastPage()); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $pagina => $url): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <?php if($pagina == $historial->currentPage()): ?>
                                        <span class="rad-page-link active" aria-current="page"><?php echo e($pagina); ?></span>
                                    <?php else: ?>
                                        <a class="rad-page-link" href="<?php echo e($url); ?>"><?php echo e($pagina); ?></a>
                                    <?php endif; ?>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>

                                <?php if($historial->hasMorePages()): ?>
                                    <a class="rad-page-link" href="<?php echo e($historial->nextPageUrl()); ?>">Siguiente</a>
                                <?php else: ?>
                                    <span class="rad-page-link disabled" aria-hidden="true">Siguiente</span>
                                <?php endif; ?>
                            </nav>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </aside>

            <section class="rad-panel rad-seguimiento" aria-labelledby="titulo-seguimiento">
                <div class="rad-panel-header">
                    <div>
                        <h2 id="titulo-seguimiento" class="rad-panel-title">Seguimiento</h2>
                        <p class="rad-panel-sub">Avance de la radicación seleccionada.</p>
                    </div>
                </div>
                <div class="rad-panel-body">
                    <div class="rad-process-meta">
                        <?php if($totalEtapas > 0): ?>
                            <span class="rad-meta-item">
                                <span>Etapas completadas</span>
                                <strong><?php echo e($completadas); ?> de <?php echo e($totalEtapas); ?></strong>
                            </span>
                        <?php endif; ?>
                        <?php if(isset($sesionActual) && $sesionActual?->ingreso_en): ?>
                            <?php
                                $ingresoTxt = $sesionActual->ingreso_en->copy()->timezone('America/Bogota')->format('d/m/Y g:i a');
                                $salidaTxt = $sesionActual->salida_en
                                    ? $sesionActual->salida_en->copy()->timezone('America/Bogota')->format('d/m/Y g:i a')
                                    : null;
                            ?>
                            <span class="rad-meta-item">
                                <span>Ingreso</span>
                                <strong><?php echo e($ingresoTxt); ?></strong>
                            </span>
                            <?php if($salidaTxt): ?>
                                <span class="rad-meta-item">
                                    <span>Salida</span>
                                    <strong><?php echo e($salidaTxt); ?></strong>
                                </span>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>

                    <?php if($etapas->isEmpty()): ?>
                        <p class="rad-panel-sub">Todavía no hay etapas registradas para esta radicación.</p>
                    <?php else: ?>
                        <div class="rad-stage-progress" aria-hidden="true">
                            <span style="width: <?php echo e($avanceEtapas); ?>%"></span>
                        </div>

                        <ol class="rad-stepper" aria-label="Etapas del proceso">
                            <?php $__currentLoopData = $etapas; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $etapa): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <?php
                                    $completada = $etapa->completada_en !== null;
                                    $esActual = ! $completada && $etapaActualId === $etapa->id;
                                    $clase = $completada ? 'done' : ($esActual ? 'current' : 'pending');
                                    $marcador = $completada ? '✓' : (string) $etapa->numero;
                                    $documento = $completada ? $etapa->documentos->first() : null;
                                    $fechaEtapa = null;
                                    if ($completada && (int) $etapa->numero >= 2 && $etapa->completada_en) {
                                        $momento = $etapa->completada_en->copy()->timezone('America/Bogota');
                                        $fechaEtapa = $momento->format('d/m/Y g:i') . ' ' . ($momento->format('a') === 'am' ? 'a. m.' : 'p. m.');
                                    }
                                ?>
                                <li class="rad-step <?php echo e($clase); ?>" <?php if($esActual): ?> aria-current="step" <?php endif; ?>>
                                    <span class="rad-step-dot" aria-hidden="true"><?php echo e($marcador); ?></span>
                                    <div class="rad-step-body">
                                        <p class="rad-step-title"><?php echo e($etapa->nombre); ?></p>
                                        <p class="rad-step-desc">
                                            <?php echo e($completada ? 'Completada' : ($esActual ? 'En curso' : 'Pendiente')); ?>

                                            <?php if($fechaEtapa): ?>
                                                · <?php echo e($fechaEtapa); ?>

                                                <?php if($documento?->subidoPor?->nombre): ?>
                                                    · Subido por <?php echo e($documento->subidoPor->nombre); ?>

                                                <?php endif; ?>
                                            <?php endif; ?>
                                        </p>
                                        <?php if($documento): ?>
                                            <a class="rad-doc-link" href="<?php echo e(route('radicaciones.documentos.descargar', [$seleccionada, $documento])); ?>">
                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/></svg>
                                                Ver documento
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                </li>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </ol>

                        <?php if($procesoCompleto): ?>
                            <div class="rad-approved" role="status">
                                <span class="rad-approved-icon" aria-hidden="true">✓</span>
                                <a href="<?php echo e(route('radicaciones.documentos_proceso', $seleccionada)); ?>">Visualiza tu proceso</a>
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </section>

            <section class="rad-panel rad-datos" aria-labelledby="titulo-datos">
                <div class="rad-case-hero">
                    <p class="rad-case-label">Titular de la radicación</p>
                    <p class="rad-case-name"><?php echo e($seleccionada->titular_nombre ?: ($seleccionada->usuario?->nombre ?? '—')); ?></p>
                    <p class="rad-case-cedula">C.C. <?php echo e($seleccionada->titular_cedula ?: ($seleccionada->usuario?->cedula ?? '—')); ?></p>
                    <span class="rad-badge rad-badge-proceso"><?php echo e($seleccionada->numero); ?></span>
                </div>
                <div class="rad-panel-body">
                    <dl class="rad-kv">
                        <div class="rad-kv-row">
                            <dt>Abogado</dt>
                            <dd><?php echo e($seleccionada->abogado_nombre ?: '—'); ?></dd>
                        </div>
                        <?php if(filled($seleccionada->abogado_cedula)): ?>
                        <div class="rad-kv-row">
                            <dt>Cédula abogado</dt>
                            <dd><?php echo e($seleccionada->abogado_cedula); ?></dd>
                        </div>
                        <?php endif; ?>
                        <?php if(filled($seleccionada->abogado_tarjeta_profesional)): ?>
                        <div class="rad-kv-row">
                            <dt>Tarjeta profesional</dt>
                            <dd><?php echo e($seleccionada->abogado_tarjeta_profesional); ?></dd>
                        </div>
                        <?php endif; ?>
                        <div class="rad-kv-row">
                            <dt>Operadora que atiende</dt>
                            <dd><?php echo e($seleccionada->operador?->nombre ?? 'Por asignar'); ?></dd>
                        </div>
                        <div class="rad-kv-row">
                            <dt>Tipo de proceso</dt>
                            <dd><?php echo e($seleccionada->etiquetaTipoProceso()); ?></dd>
                        </div>
                        <?php if($seleccionada->etiquetaArea()): ?>
                        <div class="rad-kv-row">
                            <dt>Área</dt>
                            <dd><?php echo e($seleccionada->etiquetaArea()); ?></dd>
                        </div>
                        <?php endif; ?>
                        <div class="rad-kv-row">
                            <dt>Asesor</dt>
                            <dd><?php echo e($seleccionada->asesor?->nombre ?? 'Por asignar'); ?></dd>
                        </div>
                        <div class="rad-kv-row">
                            <dt>Estado de pago</dt>
                            <dd>
                                <span class="rad-pay-status <?php echo e($estadoPago === 'Pagado' ? 'is-paid' : ''); ?>"><?php echo e($estadoPago); ?></span>
                            </dd>
                        </div>
                    </dl>

                    <div class="rad-payment" aria-label="Estado de pago">
                        <div class="rad-payment-head">
                            <span class="rad-payment-label">Avance de pago</span>
                            <span class="rad-payment-pct"><?php echo e($porcentaje !== null ? number_format($porcentaje, 0, ',', '.') . ' %' : 'Por definir'); ?></span>
                        </div>
                        <div class="rad-progress" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?php echo e($porcentaje !== null ? (int) round($porcentaje) : 0); ?>" aria-label="Porcentaje pagado">
                            <div class="rad-progress-bar <?php echo e($estadoPago === 'Pagado' ? 'is-paid' : ''); ?>" style="width: <?php echo e($porcentaje !== null ? min(100, max(0, $porcentaje)) : 0); ?>%"></div>
                        </div>

                        <div class="rad-payment-amounts">
                            <div class="rad-amount">
                                <span>Ha pagado</span>
                                <strong><?php echo e($valorTotal !== null ? $formatoCop($totalPagado) : 'Por definir'); ?></strong>
                            </div>
                            <div class="rad-amount">
                                <span>Debe</span>
                                <strong><?php echo e($saldo !== null ? $formatoCop($saldo) : 'Por definir'); ?></strong>
                            </div>
                        </div>

                        <?php if($seleccionada->pagoAprobado()): ?>
                            <div class="rad-approved" role="status">
                                <span class="rad-approved-icon" aria-hidden="true">✓</span> Aprobado
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="rad-deuda">
                        <span>Deuda total acumulada</span>
                        <strong><?php echo e($formatoCop($deudaTotal)); ?></strong>
                        <?php if($conValorPorDefinir): ?>
                            <p class="rad-panel-sub">Una o más radicaciones tienen el valor total por definir; su saldo no se incluye en esta suma.</p>
                        <?php endif; ?>
                    </div>

                    <?php if($seleccionada->archivos->isNotEmpty()): ?>
                        <div class="rad-archivos">
                            <span class="rad-archivos-title">Documentos adjuntos</span>
                            <ul class="rad-docs">
                                <?php $__currentLoopData = $seleccionada->archivos; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $archivo): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <li>
                                        <a href="<?php echo e(route('radicaciones.archivos.descargar', [$seleccionada, $archivo])); ?>"><?php echo e($archivo->nombre_original); ?></a>
                                        <span class="rad-docs-size"><?php echo e($archivo->tamanoLegible()); ?></span>
                                    </li>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            </ul>
                        </div>
                    <?php endif; ?>
                </div>
            </section>
        </div>
    <?php endif; ?>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.radicacion', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\MATT JURIDICA\Documents\Proyecto\resources\views/radicaciones/index.blade.php ENDPATH**/ ?>