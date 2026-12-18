<?php $__env->startSection('title', 'Radicación '.$radicacion->numero); ?>

<?php $__env->startSection('content'); ?>
    <?php
        $formatoCop = function ($valor) {
            if ($valor === null) return 'Por definir';
            return '$ ' . number_format((float) $valor, 0, ',', '.');
        };
        $porcentaje = $radicacion->porcentajePago();
        $saldo = $radicacion->saldo();
        $totalPagado = $radicacion->totalPagado();
        $valorTexto = function ($valor) {
            if (is_array($valor) || is_object($valor)) {
                return json_encode($valor, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            }
            if ($valor === null) return '—';
            return (string) $valor;
        };
    ?>

    <?php
        $partesTitular = preg_split('/\s+/u', trim((string) ($radicacion->titular_nombre ?: ($radicacion->usuario?->nombre ?? '')))) ?: [];
        $inicialesTitular = mb_strtoupper(mb_substr($partesTitular[0] ?? '', 0, 1));
        if (count($partesTitular) > 1) {
            $inicialesTitular .= mb_strtoupper(mb_substr(end($partesTitular), 0, 1));
        }
    ?>

    <div class="page-header usuarios-header">
        <div>
            <p class="page-eyebrow">Gestión / Radicaciones</p>
            <h1>Radicación <?php echo e($radicacion->numero); ?></h1>
            <p class="page-subtitle">Consulta y gestiona el proceso, los pagos y los documentos de esta radicación.</p>
        </div>
        <a href="<?php echo e(route('gestion_radicaciones.index')); ?>" class="btn">← Volver a la lista</a>
    </div>

    <section class="user-hero" aria-label="Resumen de la radicación">
        <span class="user-avatar user-avatar-lg" aria-hidden="true"><?php echo e($inicialesTitular ?: '?'); ?></span>
        <div class="user-hero-main">
            <div class="user-hero-title">
                <h2><?php echo e($radicacion->titular_nombre ?: ($radicacion->usuario?->nombre ?? '—')); ?></h2>
                <span class="role-chip"><?php echo e($radicacion->etiquetaTipoProceso()); ?></span>
                <span class="user-hero-status <?php echo e($radicacion->estaFinalizada() ? 'is-active' : 'is-inactive'); ?>">
                    <span class="user-status-dot" aria-hidden="true"></span><?php echo e($radicacion->estaFinalizada() ? 'Finalizado' : 'En proceso'); ?>

                </span>
            </div>
            <p class="user-hero-mail"><?php echo e($radicacion->titular_correo ?: '—'); ?></p>
            <div class="user-hero-meta">
                <span><strong>C.C.</strong> <?php echo e($radicacion->titular_cedula ?: '—'); ?></span>
                <span><strong>Firma:</strong> <?php echo e($radicacion->firma?->nombre ?? '—'); ?></span>
                <span><strong>Operadora:</strong> <?php echo e($radicacion->operador?->nombre ?? 'Por asignar'); ?></span>
                <span><strong>Radicada:</strong> <?php echo e($radicacion->created_at?->format('d/m/Y H:i')); ?></span>
            </div>
        </div>
        <div class="user-hero-stats">
            <div class="user-hero-stat">
                <strong><?php echo e($formatoCop($radicacion->valor_total)); ?></strong>
                <span>Valor total</span>
            </div>
            <div class="user-hero-stat">
                <strong><?php echo e($formatoCop($saldo)); ?></strong>
                <span>Saldo</span>
            </div>
        </div>
    </section>

    <?php if(session('estado')): ?>
        <div class="alert show alert-success alert-inline" role="status"><?php echo e(session('estado')); ?></div>
    <?php endif; ?>

    <?php if($errors->any()): ?>
        <div class="alert show alert-error alert-inline" role="alert">
            <ul class="gestion-errores">
                <?php $__currentLoopData = $errors->all(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $error): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <li><?php echo e($error); ?></li>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </ul>
        </div>
    <?php endif; ?>

    <?php if (\Illuminate\Support\Facades\Blade::check('puede', 'gestion_radicaciones', 'editar')): ?>
        <section class="card-panel">
            <h2 class="section-title" style="margin-top:0">Clave de los documentos</h2>
            <p class="muted">Con clave, quien abra el enlace de “Visualiza tu proceso” debe escribirla para ver los PDFs. Dale la clave al externo por fuera del sistema.</p>
            <?php if(session('clave_generada')): ?>
                <div class="alert show alert-success alert-inline" role="status">
                    Clave nueva generada. Ya aparece abajo.
                </div>
            <?php endif; ?>
            <?php if($radicacion->clave_documentos_hash): ?>
                <p>Estado: <span class="badge-ok">Con clave</span>
                    <?php if($radicacion->clave_documentos_generada_en): ?>
                        · generada el <?php echo e($radicacion->clave_documentos_generada_en->format('d/m/Y H:i')); ?>

                    <?php endif; ?>
                </p>
                <?php if($claveDocumentos): ?>
                    <p>Clave: <strong style="font-size:1.1rem; letter-spacing:.08em;"><?php echo e($claveDocumentos); ?></strong></p>
                <?php else: ?>
                    <p class="muted">Esta clave se generó antes de guardarse visible. Usa “Generar clave nueva” para verla aquí.</p>
                <?php endif; ?>
            <?php else: ?>
                <p>Estado: <span class="badge-off">Sin clave</span> (el enlace se abre sin pedir nada).</p>
            <?php endif; ?>
            <div class="grid-2">
                <form method="POST" action="<?php echo e(route('gestion_radicaciones.clave_documentos.generar', $radicacion)); ?>" data-verificando>
                    <?php echo csrf_field(); ?>
                    <button type="submit" class="btn btn-primary" data-submit><?php echo e($radicacion->clave_documentos_hash ? 'Generar clave nueva' : 'Generar clave'); ?></button>
                </form>
                <?php if($radicacion->clave_documentos_hash): ?>
                    <form method="POST" action="<?php echo e(route('gestion_radicaciones.clave_documentos.quitar', $radicacion)); ?>" data-verificando onsubmit="return confirm('¿Quitar la clave? El enlace quedará abierto.');">
                        <?php echo csrf_field(); ?>
                        <button type="submit" class="btn" data-submit>Quitar clave</button>
                    </form>
                <?php endif; ?>
            </div>
        </section>
    <?php endif; ?>

    <?php if(auth()->user()?->esProgramador()): ?>
        <section class="card-panel">
            <h2 class="section-title" style="margin-top:0">Acciones del programador</h2>
            <p class="muted">Solo el rol programador puede ejecutarlas. Todas quedan registradas en el historial.</p>
            <div class="grid-2">
                <?php if($radicacion->etapaActual()): ?>
                    <form method="POST" action="<?php echo e(route('gestion_radicaciones.etapas.avanzar', $radicacion)); ?>" enctype="multipart/form-data" data-verificando>
                        <?php echo csrf_field(); ?>
                        <div class="field">
                            <label for="avanzar_nota">Nota (obligatoria)</label>
                            <textarea id="avanzar_nota" name="nota" rows="2" maxlength="1000" required><?php echo e(old('nota')); ?></textarea>
                        </div>
                        <div class="field">
                            <label for="avanzar_documento">PDF de la etapa (opcional)</label>
                            <input id="avanzar_documento" name="documento" type="file" accept="application/pdf">
                        </div>
                        <button type="submit" class="btn btn-primary" data-submit>Avanzar etapa sin esperar</button>
                    </form>
                    <form method="POST" action="<?php echo e(route('gestion_radicaciones.etapas.volver', $radicacion)); ?>" data-verificando onsubmit="return confirm('¿Devolver la última etapa completada a pendiente?');">
                        <?php echo csrf_field(); ?>
                        <div class="field">
                            <label for="volver_nota">Nota (obligatoria)</label>
                            <textarea id="volver_nota" name="nota" rows="2" maxlength="1000" required><?php echo e(old('nota')); ?></textarea>
                        </div>
                        <button type="submit" class="btn" data-submit>Volver etapa</button>
                    </form>
                <?php endif; ?>
                <form method="POST" action="<?php echo e(route('gestion_radicaciones.eliminar', $radicacion)); ?>" data-verificando onsubmit="return confirm('¿Mover esta radicación a la papelera?');">
                    <?php echo csrf_field(); ?>
                    <div class="field">
                        <label for="eliminar_nota">Motivo de la papelera (obligatorio)</label>
                        <textarea id="eliminar_nota" name="nota" rows="2" maxlength="1000" required><?php echo e(old('nota')); ?></textarea>
                    </div>
                    <button type="submit" class="btn" data-submit>Mover a papelera</button>
                </form>
            </div>
            <p><a href="<?php echo e(route('gestion_radicaciones.papelera')); ?>">Ver papelera</a></p>
        </section>
    <?php endif; ?>

    <?php if($radicacion->estaFinalizada()): ?>
        <div class="card-panel">
            <strong>Proceso finalizado.</strong>
            <p class="muted">Todas las etapas están completas. El pago es independiente del proceso y se puede seguir consultando o registrando.</p>
        </div>
    <?php endif; ?>

    <?php if($radicacion->revisar_misma_cedula_otra_firma !== null): ?>
        <section class="card-panel">
            <h2 class="section-title">Revisión de identidad</h2>
            <p><strong>Indicador:</strong> la cédula aparece en radicaciones de otra firma.</p>
            <p class="muted"><?php echo e($radicacion->revisar_misma_cedula_otra_firma); ?></p>
            <?php if($radicacion->revisada_en !== null): ?>
                <p><strong>Revisada</strong> el <?php echo e($radicacion->revisada_en?->format('d/m/Y H:i')); ?> por <?php echo e($radicacion->revisadaPor?->nombre ?? '—'); ?>.</p>
                <p class="muted"><?php echo e($radicacion->revisada_nota); ?></p>
            <?php else: ?>
                <?php if (\Illuminate\Support\Facades\Blade::check('puede', 'gestion_radicaciones', 'editar')): ?>
                    <form method="POST" action="<?php echo e(route('gestion_radicaciones.revisar', $radicacion)); ?>">
                        <?php echo csrf_field(); ?>
                        <div class="field">
                            <label for="revisar_nota">Nota de revisión</label>
                            <textarea id="revisar_nota" name="nota" rows="3" maxlength="1000" required><?php echo e(old('nota')); ?></textarea>
                        </div>
                        <button type="submit" class="btn btn-primary">Marcar como revisada</button>
                    </form>
                <?php endif; ?>
            <?php endif; ?>
        </section>
    <?php endif; ?>

    <?php if (\Illuminate\Support\Facades\Blade::check('puede', 'gestion_radicaciones', 'editar')): ?>
    <section class="card-panel">
        <h2 class="section-title" style="margin-top:0">Asignar operadora y asesor</h2>
        <p class="muted">Solo operadoras activas y asesores (administradores/programadores activos). Si ya estaba asignada, la nota es obligatoria al reasignar.</p>
        <form method="POST" action="<?php echo e(route('gestion_radicaciones.asignar', $radicacion)); ?>">
            <?php echo csrf_field(); ?>
            <div class="field">
                <label for="asig_operador_id">Operadora <span style="color:#c00">*</span></label>
                <select id="asig_operador_id" name="operador_id" required>
                    <option value="">Selecciona</option>
                    <?php $__currentLoopData = \App\Models\User::query()->where('activo',true)->whereHas('rol',fn($q)=>$q->where('slug','operador'))->orderBy('nombre')->get(['id','nombre']); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $op): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <option value="<?php echo e($op->id); ?>" <?php if((int) old('operador_id', $radicacion->operador_id) === (int) $op->id): echo 'selected'; endif; ?>><?php echo e($op->nombre); ?></option>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </select>
            </div>
            <div class="field">
                <label for="asig_asesor_id">Asesor (opcional)</label>
                <select id="asig_asesor_id" name="asesor_id">
                    <option value="">Sin asignar</option>
                    <?php $__currentLoopData = $asesores; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $as): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <option value="<?php echo e($as->id); ?>" <?php if((int) old('asesor_id', $radicacion->asesor_id) === (int) $as->id): echo 'selected'; endif; ?>><?php echo e($as->nombre); ?></option>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </select>
            </div>
            <div class="field">
                <label for="asig_nota">Nota <?php echo e($radicacion->operador_id ? '(obligatoria al reasignar)' : '(opcional)'); ?></label>
                <textarea id="asig_nota" name="nota" rows="2" maxlength="1000"><?php echo e(old('nota')); ?></textarea>
            </div>
            <button type="submit" class="btn btn-primary">Guardar asignación</button>
        </form>
    </section>
    <?php endif; ?>

    <section class="card-panel">
        <h2 class="section-title" style="margin-top:0">Etapas de la radicacion</h2>
        <ol class="gestion-timeline" aria-label="Etapas del proceso">
            <?php $__currentLoopData = $radicacion->etapas; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $etapa): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <?php
                    $completada = $etapa->completada_en !== null;
                    $actual = ! $completada && $radicacion->etapaActual()?->id === $etapa->id;
                ?>
                <li class="<?php echo e($completada ? 'is-done' : ($actual ? 'is-current' : 'is-pending')); ?>"
                    <?php if($actual): ?> aria-current="step" <?php endif; ?>>
                    <span class="gestion-timeline-dot" aria-hidden="true"><?php echo e($completada ? '✓' : $etapa->numero); ?></span>
                    <div>
                        <p class="gestion-timeline-title"><?php echo e($etapa->nombre); ?></p>
                        <p class="gestion-timeline-meta">
                            <?php if($completada): ?>
                                Completada el <?php echo e($etapa->completada_en?->format('d/m/Y H:i')); ?>

                            <?php elseif($actual): ?>
                                Etapa actual
                            <?php else: ?>
                                Pendiente
                            <?php endif; ?>
                        </p>
                        <?php if($etapa->documentos->isNotEmpty()): ?>
                            <ul class="history-list">
                                <?php $__currentLoopData = $etapa->documentos; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $documento): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <li>
                                        <a href="<?php echo e(route('gestion_radicaciones.documentos.descargar', [$radicacion, $documento])); ?>">
                                            Versión <?php echo e($documento->version); ?> · <?php echo e($documento->nombre_original); ?>

                                        </a>
                                        <span class="history-meta"><?php echo e($documento->created_at?->format('d/m/Y H:i')); ?><?php echo e($documento->subidoPor ? ' · '.$documento->subidoPor->nombre : ''); ?></span>
                                        <?php if(auth()->user()?->esProgramador()): ?>
                                            <form method="POST" action="<?php echo e(route('gestion_radicaciones.documentos.quitar', [$radicacion, $documento])); ?>" data-verificando onsubmit="return confirm('¿Quitar este PDF?');">
                                                <?php echo csrf_field(); ?>
                                                <input type="hidden" name="nota" value="PDF de etapa quitado desde la ficha de la radicación">
                                                <button type="submit" class="btn btn-sm" data-submit>Quitar PDF</button>
                                            </form>
                                        <?php endif; ?>
                                    </li>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            </ul>
                        <?php endif; ?>
                        <?php if($actual && $etapa->numero > 1): ?>
                            <?php if (\Illuminate\Support\Facades\Blade::check('puede', 'gestion_radicaciones', 'editar')): ?>
                                <form method="POST" action="<?php echo e(route('gestion_radicaciones.etapas.documento', [$radicacion, $etapa->numero])); ?>" enctype="multipart/form-data">
                                    <?php echo csrf_field(); ?>
                                    <div class="field">
                                        <label for="documento-<?php echo e($etapa->id); ?>">Subir PDF de esta etapa</label>
                                        <input id="documento-<?php echo e($etapa->id); ?>" name="documento" type="file" accept="application/pdf" required>
                                    </div>
                                    <button type="submit" class="btn btn-sm btn-primary">Guardar PDF</button>
                                </form>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                </li>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </ol>
        <?php if($radicacion->etapas->isEmpty()): ?>
            <p class="muted">Esta radicación no tiene etapas registradas.</p>
        <?php endif; ?>
    </section>

    <div class="grid-2">
        <section class="card-panel">
            <h2 class="section-title">Datos del caso</h2>
            <dl class="gestion-kv">
                <div><dt>Abogado</dt><dd><?php echo e($radicacion->abogado_nombre ?: '—'); ?></dd></div>
                <div><dt>Cédula del abogado</dt><dd><?php echo e($radicacion->abogado_cedula ?: '—'); ?></dd></div>
                <div><dt>Tarjeta profesional</dt><dd><?php echo e($radicacion->abogado_tarjeta_profesional ?: '—'); ?></dd></div>
                <div><dt>Titular (cliente)</dt><dd><?php echo e($radicacion->titular_nombre ?: ($radicacion->usuario?->nombre ?? '—')); ?></dd></div>
                <div><dt>Cédula del cliente</dt><dd><?php echo e($radicacion->titular_cedula ?: ($radicacion->usuario?->cedula ?? '—')); ?></dd></div>
                <div><dt>Correo del cliente</dt><dd><?php echo e($radicacion->titular_correo ?: ($radicacion->usuario?->correo ?? '—')); ?></dd></div>
                <div><dt>Celular del cliente</dt><dd><?php echo e($radicacion->titular_celular ?: '—'); ?></dd></div>
                <div><dt>Correo de acceso de la firma</dt><dd><?php echo e($radicacion->firma?->cuentaCliente?->correo_acceso ?? '—'); ?></dd></div>
                <div><dt>Número de radicado</dt><dd><?php echo e($radicacion->numero); ?></dd></div>
                <div><dt>Fecha de radicación</dt><dd><?php echo e($radicacion->created_at?->format('d/m/Y H:i')); ?></dd></div>
                <div><dt>Última actualización</dt><dd><?php echo e($radicacion->updated_at?->format('d/m/Y H:i')); ?></dd></div>
                <div><dt>Firma</dt><dd><?php echo e($radicacion->firma?->nombre ?? '—'); ?></dd></div>
                <div><dt>Operadora</dt><dd><?php echo e($radicacion->operador?->nombre ?? 'Por asignar'); ?></dd></div>
                <div><dt>Asesor</dt><dd><?php echo e($radicacion->asesor?->nombre ?? 'Por asignar'); ?></dd></div>
                <div><dt>Tipo de proceso</dt><dd><?php echo e($radicacion->etiquetaTipoProceso()); ?></dd></div>
                <div><dt>Área</dt><dd><?php echo e($radicacion->etiquetaArea() ?? '—'); ?></dd></div>
                <div><dt>Estado del proceso</dt><dd><?php echo e($radicacion->etiquetaEstadoProceso()); ?></dd></div>
                <div><dt>Estado de pago</dt><dd><?php echo e($radicacion->etiquetaEstadoPago()); ?></dd></div>
            </dl>
        </section>

        <section class="card-panel">
            <h2 class="section-title">Resumen de pago</h2>
            <div class="rad-payment" aria-label="Estado de pago">
                <div class="rad-payment-head">
                    <span class="rad-payment-label">Avance de pago</span>
                    <span class="rad-payment-pct"><?php echo e($porcentaje !== null ? number_format($porcentaje, 0, ',', '.') . ' %' : 'Por definir'); ?></span>
                </div>
                <div class="gestion-bar gestion-bar-grande" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?php echo e($porcentaje !== null ? (int) round($porcentaje) : 0); ?>" aria-label="Porcentaje pagado">
                    <span class="<?php echo e($porcentaje !== null && $porcentaje >= 100 ? 'is-paid' : ''); ?>" style="width: <?php echo e($porcentaje !== null ? min(100, max(0, $porcentaje)) : 0); ?>%"></span>
                </div>
                <div class="rad-payment-amounts">
                    <div class="rad-amount"><span>Valor total</span><strong><?php echo e($formatoCop($radicacion->valor_total)); ?></strong></div>
                    <div class="rad-amount"><span>Total pagado</span><strong><?php echo e($radicacion->valor_total === null ? '—' : $formatoCop($totalPagado)); ?></strong></div>
                    <div class="rad-amount"><span>Saldo</span><strong><?php echo e($formatoCop($saldo)); ?></strong></div>
                </div>
                <?php if($porcentaje !== null && $porcentaje >= 100): ?>
                    <div class="rad-approved" role="status">Aprobado</div>
                <?php endif; ?>
            </div>

            <hr class="sep">
            <h3 class="section-title">Deuda total acumulada del titular</h3>
            <p><strong><?php echo e($formatoCop($deudaTotal)); ?></strong> en radicaciones en proceso.</p>
            <?php if($conValorPorDefinir): ?>
                <p class="help">Una o más radicaciones en proceso tienen el valor total por definir; su saldo no se incluye en esta suma.</p>
            <?php endif; ?>

            <?php if($otrasRadicaciones->isNotEmpty()): ?>
                <ul class="history-list">
                    <?php $__currentLoopData = $otrasRadicaciones; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $otra): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <li>
                            <a href="<?php echo e(route('gestion_radicaciones.show', $otra)); ?>"><?php echo e($otra->numero); ?></a>
                            <span class="history-meta"><?php echo e($otra->created_at?->format('d/m/Y')); ?> · <?php echo e($otra->etiquetaEstadoProceso()); ?></span>
                        </li>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </ul>
            <?php endif; ?>
        </section>
    </div>

    <section class="card-panel">
        <h2 class="section-title">Archivos adjuntos</h2>
        <?php if($radicacion->archivos->isEmpty()): ?>
            <p class="muted">Esta radicación no tiene archivos adjuntos.</p>
        <?php else: ?>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr><th>Archivo</th><th>Tamaño</th><th>Tipo</th><th>SHA-256</th><th>Recibido</th><th></th></tr>
                    </thead>
                    <tbody>
                        <?php $__currentLoopData = $radicacion->archivos; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $archivo): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <tr>
                                <td><?php echo e($archivo->nombre_original); ?></td>
                                <td><?php echo e($archivo->tamanoLegible()); ?></td>
                                <td><?php echo e($archivo->mime); ?></td>
                                <td><code title="<?php echo e($archivo->hash_sha256); ?>"><?php echo e(substr($archivo->hash_sha256, 0, 12)); ?>…</code></td>
                                <td><?php echo e($archivo->created_at?->format('d/m/Y H:i')); ?></td>
                                <td>
                                    <a class="btn btn-sm" href="<?php echo e(route('gestion_radicaciones.archivos.descargar', [$radicacion, $archivo])); ?>">Descargar</a>
                                    <?php if(auth()->user()?->esProgramador()): ?>
                                        <form method="POST" action="<?php echo e(route('gestion_radicaciones.archivos.quitar', [$radicacion, $archivo])); ?>" data-verificando onsubmit="return confirm('¿Quitar este archivo?');">
                                            <?php echo csrf_field(); ?>
                                            <input type="hidden" name="nota" value="Archivo adjunto quitado desde la ficha de la radicación">
                                            <button type="submit" class="btn btn-sm" data-submit>Quitar</button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>

    <section class="card-panel">
        <h2 class="section-title">Datos del formulario</h2>
        <p class="muted">Información recibida, presentada tal como llegó (sin interpretar HTML).</p>
        <dl class="gestion-kv">
            <?php $__empty_1 = true; $__currentLoopData = (array) $radicacion->datos_formulario; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $clave => $valor): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                <div><dt><?php echo e($valorTexto($clave)); ?></dt><dd><?php echo e($valorTexto($valor)); ?></dd></div>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                <div><dt>—</dt><dd>No hay datos adicionales.</dd></div>
            <?php endif; ?>
        </dl>
    </section>

    <div class="grid-2">
        <?php if (\Illuminate\Support\Facades\Blade::check('puede', 'gestion_radicaciones', 'crear')): ?>
                <section class="card-panel">
                    <h2 class="section-title">Registrar pago o ajuste</h2>
                    <form method="POST" action="<?php echo e(route('gestion_radicaciones.movimientos', $radicacion)); ?>" data-verificando>
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="token_envio" value="<?php echo e($tokenEnvio); ?>">
                        <div class="field">
                            <label for="tipo">Tipo de movimiento</label>
                            <select id="tipo" name="tipo">
                                <option value="pago" <?php if(old('tipo') === 'pago'): echo 'selected'; endif; ?>>Pago</option>
                                <option value="ajuste" <?php if(old('tipo') === 'ajuste'): echo 'selected'; endif; ?>>Ajuste</option>
                            </select>
                        </div>
                        <div class="field">
                            <label for="monto">Monto (negativo para restar en ajustes)</label>
                            <input id="monto" name="monto" type="number" step="0.01" value="<?php echo e(old('monto')); ?>" required>
                        </div>
                        <div class="field">
                            <label for="fecha">Fecha</label>
                            <input id="fecha" name="fecha" type="date" max="<?php echo e(now()->toDateString()); ?>" value="<?php echo e(old('fecha', now()->toDateString())); ?>" required>
                        </div>
                        <div class="field">
                            <label for="nota">Nota (obligatoria en ajustes)</label>
                            <textarea id="nota" name="nota" rows="3" maxlength="500"><?php echo e(old('nota')); ?></textarea>
                        </div>
                        <button type="submit" class="btn btn-primary" data-submit>Registrar</button>
                    </form>
                </section>
            <?php endif; ?>

            <?php if (\Illuminate\Support\Facades\Blade::check('puede', 'gestion_radicaciones', 'editar')): ?>
                <section class="card-panel">
                    <h2 class="section-title">Editar radicación</h2>
                    <form method="POST" action="<?php echo e(route('gestion_radicaciones.update', $radicacion)); ?>" data-verificando>
                        <?php echo csrf_field(); ?>
                        <?php echo method_field('PUT'); ?>
                        <div class="field">
                            <label for="valor_total">Valor total (pesos colombianos)</label>
                            <input id="valor_total" name="valor_total" type="number" step="0.01" min="0.01" value="<?php echo e(old('valor_total', $radicacion->valor_total)); ?>">
                        </div>
                        <div class="field">
                            <label for="series_tipo_proceso">Tipo de proceso</label>
                            <select id="series_tipo_proceso" name="tipo_proceso" data-tipo-proceso>
                                <option value="">Sin cambiar</option>
                                <?php $__currentLoopData = $tiposProceso; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $clave => $etiqueta): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <option value="<?php echo e($clave); ?>" <?php if(old('tipo_proceso', $radicacion->tipo_proceso) === $clave): echo 'selected'; endif; ?>><?php echo e($etiqueta); ?></option>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            </select>
                        </div>
                        <div class="field" data-campo-area>
                            <label for="area">Área (solo conciliación extrajudicial)</label>
                            <select id="area" name="area">
                                <option value="">Sin área</option>
                                <?php $__currentLoopData = $areas; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $clave => $etiqueta): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <option value="<?php echo e($clave); ?>" <?php if(old('area', $radicacion->area) === $clave): echo 'selected'; endif; ?>><?php echo e($etiqueta); ?></option>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            </select>
                        </div>
                        <div class="field">
                            <label for="asesor_id">Asesor</label>
                            <select id="asesor_id" name="asesor_id">
                                <option value="">Sin asignar</option>
                                <?php $__currentLoopData = $asesores; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $asesor): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <option value="<?php echo e($asesor->id); ?>" <?php if((int) old('asesor_id', $radicacion->asesor_id) === (int) $asesor->id): echo 'selected'; endif; ?>><?php echo e($asesor->nombre); ?></option>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            </select>
                        </div>
                        <button type="submit" class="btn btn-primary" data-submit>Guardar cambios</button>
                    </form>
                </section>
        <?php endif; ?>
    </div>

    <section class="card-panel">
        <h2 class="section-title">Historial de pagos y ajustes</h2>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr><th>Fecha</th><th>Tipo</th><th>Monto</th><th>Nota</th><th>Registrado por</th></tr>
                </thead>
                <tbody>
                    <?php $__empty_1 = true; $__currentLoopData = $movimientos; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $movimiento): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <tr>
                            <td><?php echo e($movimiento->fecha?->format('d/m/Y')); ?></td>
                            <td><?php echo e($movimiento->tipo === \App\Models\Pago::TIPO_AJUSTE ? 'Ajuste' : 'Pago'); ?></td>
                            <td><?php echo e($formatoCop($movimiento->monto)); ?></td>
                            <td><?php echo e($movimiento->nota ?? '—'); ?></td>
                            <td><?php echo e($movimiento->registradoPor?->nombre ?? '—'); ?></td>
                        </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <tr><td colspan="5" class="muted">Todavía no hay pagos ni ajustes.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <div class="pagination"><?php echo e($movimientos->links()); ?></div>
    </section>

    <section class="card-panel">
        <h2 class="section-title">Historial de cambios</h2>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr><th>Fecha</th><th>Campo</th><th>Valor anterior</th><th>Valor nuevo</th><th>Nota</th><th>Realizado por</th></tr>
                </thead>
                <tbody>
                    <?php $__empty_1 = true; $__currentLoopData = $cambios; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $cambio): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <tr>
                            <td><?php echo e($cambio->created_at?->format('d/m/Y H:i')); ?></td>
                            <td><?php echo e($cambio->campo); ?></td>
                            <td><?php echo e($valorTexto($cambio->valor_anterior)); ?></td>
                            <td><?php echo e($valorTexto($cambio->valor_nuevo)); ?></td>
                            <td><?php echo e($cambio->motivo ?: '—'); ?></td>
                            <td><?php echo e($cambio->registradoPor?->nombre ?? '—'); ?></td>
                        </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <tr><td colspan="6" class="muted">Todavía no hay cambios registrados.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <div class="pagination"><?php echo e($cambios->links()); ?></div>
    </section>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\MATT JURIDICA\Documents\Proyecto\resources\views/gestion/radicaciones/show.blade.php ENDPATH**/ ?>