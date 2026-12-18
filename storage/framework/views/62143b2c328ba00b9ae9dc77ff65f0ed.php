<?php $__env->startSection('title', 'Ficha de usuario'); ?>

<?php $__env->startSection('content'); ?>
    <?php
        $partes = preg_split('/\s+/u', trim((string) $usuario->nombre)) ?: [];
        $iniciales = mb_strtoupper(mb_substr($partes[0] ?? '', 0, 1));
        if (count($partes) > 1) {
            $iniciales .= mb_strtoupper(mb_substr(end($partes), 0, 1));
        }
        $rolSlug = $usuario->rol?->slug ?? 'sin-rol';
        $permisosTexto = $usuario->esProgramador() ? 'Todos' : (string) $usuario->permisos->count();
    ?>

    <div class="page-header usuarios-header">
        <div>
            <p class="page-eyebrow">Usuarios / Ficha</p>
            <h1>Ficha de usuario</h1>
            <p class="page-subtitle">Consulta y actualiza los datos, permisos y accesos de esta cuenta.</p>
        </div>
        <a href="<?php echo e(route('usuarios.index')); ?>" class="btn">← Volver a la lista</a>
    </div>

    <?php if(session('estado')): ?>
        <div class="alert show alert-success alert-inline" role="status"><?php echo e(session('estado')); ?></div>
    <?php endif; ?>

    <?php if($errors->any()): ?>
        <div class="alert show alert-inline" role="alert">Revisa los campos marcados e inténtalo de nuevo.</div>
    <?php endif; ?>

    <?php if(session('contrasena_temporal')): ?>
        <div class="card-panel user-temp-password" style="border-left:4px solid var(--brand)">
            <h2 class="section-title" style="margin-top:0">Contraseña temporal</h2>
            <p><?php echo e(session('contrasena_temporal_mensaje', 'Cópiala ahora: se mostrará una sola vez.')); ?></p>
            <div class="copy-box">
                <code id="contrasena-temporal"><?php echo e(session('contrasena_temporal')); ?></code>
                <button type="button" class="btn btn-sm" data-copy-target="contrasena-temporal">Copiar</button>
                <span id="copy-status" class="muted" aria-live="polite"></span>
            </div>
        </div>
    <?php endif; ?>

    <section class="user-hero" aria-label="Resumen del usuario">
        <span class="user-avatar user-avatar-lg role-<?php echo e($rolSlug); ?>" aria-hidden="true"><?php echo e($iniciales ?: '?'); ?></span>
        <div class="user-hero-main">
            <div class="user-hero-title">
                <h2><?php echo e($usuario->nombre); ?></h2>
                <span class="role-chip role-<?php echo e($rolSlug); ?>"><?php echo e($usuario->rol?->nombre ?? 'Sin rol'); ?></span>
                <span class="user-hero-status <?php echo e($usuario->activo ? 'is-active' : 'is-inactive'); ?>">
                    <span class="user-status-dot" aria-hidden="true"></span><?php echo e($usuario->activo ? 'Activo' : 'Inactivo'); ?>

                </span>
            </div>
            <p class="user-hero-mail"><?php echo e($usuario->correo); ?></p>
            <div class="user-hero-meta">
                <span><strong>C.C.</strong> <?php echo e($usuario->cedula ?? '—'); ?></span>
                <span><strong>Último ingreso:</strong> <?php echo e($usuario->ultimo_acceso ? $usuario->ultimo_acceso->format('d/m/Y H:i') : 'Sin ingreso'); ?></span>
                <span><strong>Desde:</strong> <?php echo e($usuario->created_at?->format('d/m/Y') ?? '—'); ?></span>
                <?php if($rolSlug === 'operador' && $usuario->orden): ?>
                    <span><strong>Orden:</strong> #<?php echo e($usuario->orden); ?></span>
                <?php endif; ?>
            </div>
        </div>
        <div class="user-hero-stats">
            <div class="user-hero-stat">
                <strong><?php echo e($permisosTexto); ?></strong>
                <span>Permisos</span>
            </div>
            <div class="user-hero-stat">
                <strong><?php echo e($sesiones->total()); ?></strong>
                <span>Sesiones</span>
            </div>
            <div class="user-hero-stat">
                <strong><?php echo e($historial->total()); ?></strong>
                <span>Actividad</span>
            </div>
        </div>
    </section>

    <div class="user-grid-2">
        <div class="card-panel">
            <div class="card-head">
                <div>
                    <h2 class="section-title">Datos del usuario</h2>
                    <p class="card-sub">Identificación, contacto y rol dentro del centro.</p>
                </div>
            </div>

            <form method="POST" action="<?php echo e(route('usuarios.update', $usuario)); ?>" id="form-usuario" novalidate>
                <?php echo csrf_field(); ?>
                <?php echo method_field('PUT'); ?>

                <div class="grid-2">
                    <div class="field">
                        <label for="nombre">Nombre</label>
                        <input id="nombre" name="nombre" type="text" value="<?php echo e(old('nombre', $usuario->nombre)); ?>" required <?php $__errorArgs = ['nombre'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> aria-invalid="true" <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>>
                        <p class="msg"><?php $__errorArgs = ['nombre'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <?php echo e($message); ?> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?></p>
                    </div>
                    <div class="field">
                        <label for="cedula">Cédula</label>
                        <input id="cedula" name="cedula" type="text" inputmode="numeric" value="<?php echo e(old('cedula', $usuario->cedula)); ?>" required <?php $__errorArgs = ['cedula'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> aria-invalid="true" <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>>
                        <p class="msg"><?php $__errorArgs = ['cedula'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <?php echo e($message); ?> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?></p>
                    </div>
                </div>

                <div class="field">
                    <label for="correo">Correo electrónico</label>
                    <input id="correo" name="correo" type="email" value="<?php echo e(old('correo', $usuario->correo)); ?>" required <?php $__errorArgs = ['correo'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> aria-invalid="true" <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>>
                    <p class="msg"><?php $__errorArgs = ['correo'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <?php echo e($message); ?> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?></p>
                </div>

                <div class="grid-2">
                    <div class="field">
                        <label for="rol_id">Rol</label>
                        <select id="rol_id" name="rol_id" required <?php $__errorArgs = ['rol_id'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> aria-invalid="true" <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?> data-rol-actual="<?php echo e($usuario->rol_id); ?>">
                            <?php $__currentLoopData = $roles; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $rol): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <option value="<?php echo e($rol->id); ?>" data-slug="<?php echo e($rol->slug); ?>" <?php if((string)old('rol_id', $usuario->rol_id) === (string)$rol->id): echo 'selected'; endif; ?>><?php echo e($rol->nombre); ?></option>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </select>
                        <p class="msg"><?php $__errorArgs = ['rol_id'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <?php echo e($message); ?> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?></p>
                        <?php if(auth()->id() === $usuario->id): ?>
                            <p class="help">No puedes cambiar tu propio rol.</p>
                        <?php endif; ?>
                    </div>
                    <div class="field">
                        <label for="activo">Estado</label>
                        <?php $valorActivo = (string) old('activo', $usuario->activo ? '1' : '0'); ?>
                        <select id="activo" name="activo" required <?php $__errorArgs = ['activo'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> aria-invalid="true" <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>>
                            <option value="1" <?php if($valorActivo === '1'): echo 'selected'; endif; ?>>Activo</option>
                            <option value="0" <?php if($valorActivo === '0'): echo 'selected'; endif; ?>>Inactivo</option>
                        </select>
                        <p class="msg"><?php $__errorArgs = ['activo'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <?php echo e($message); ?> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?></p>
                        <?php if(auth()->id() === $usuario->id): ?>
                            <p class="help">No puedes desactivarte a ti mismo.</p>
                        <?php endif; ?>
                        <?php if($esUltimoProgramadorActivo): ?>
                            <p class="help">Este es el último programador activo: no puede desactivarse ni cambiar de rol.</p>
                        <?php endif; ?>
                    </div>
                </div>

                <div id="campos-cliente" style="display:none;">
                    <div class="field">
                        <label for="firma_id">Firma del cliente</label>
                        <select id="firma_id" name="firma_id" <?php $__errorArgs = ['firma_id'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> aria-invalid="true" <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>>
                            <option value="">Selecciona una firma</option>
                            <?php $__currentLoopData = $firmasDisponibles; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $firmaDisponible): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <option value="<?php echo e($firmaDisponible->id); ?>" <?php if((string) old('firma_id', $usuario->firma_id) === (string) $firmaDisponible->id): echo 'selected'; endif; ?>><?php echo e($firmaDisponible->nombre); ?></option>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </select>
                        <p class="msg"><?php $__errorArgs = ['firma_id'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <?php echo e($message); ?> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?></p>
                        <p class="help">Solo aparecen firmas activas sin otra cuenta de cliente.</p>
                    </div>
                    <div class="field">
                        <label for="correo_acceso">Correo de acceso (opcional)</label>
                        <input id="correo_acceso" name="correo_acceso" type="email" maxlength="255" value="<?php echo e(old('correo_acceso', $usuario->correo_acceso)); ?>" <?php $__errorArgs = ['correo_acceso'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> aria-invalid="true" <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>>
                        <p class="msg"><?php $__errorArgs = ['correo_acceso'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <?php echo e($message); ?> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?></p>
                        <p class="help">El cliente puede ingresar con su firma o con este correo. Es distinto del correo de contacto de sus radicaciones.</p>
                    </div>
                </div>

                <div id="campos-operador" style="display:none;">
                    <div class="field">
                        <label for="orden">Orden en la rotación global</label>
                        <input id="orden" name="orden" type="number" min="1" step="1" value="<?php echo e(old('orden', $usuario->orden)); ?>" <?php $__errorArgs = ['orden'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> aria-invalid="true" <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>>
                        <p class="msg"><?php $__errorArgs = ['orden'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <?php echo e($message); ?> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?></p>
                        <p class="help">Las operadoras se reordenan de 1 en adelante. Este orden define la rotación de asignación de firmas nuevas.</p>
                    </div>
                </div>

                <div class="field">
                    <label class="check-inline" for="reemplazar_permisos">
                        <input type="checkbox" id="reemplazar_permisos" name="reemplazar_permisos" value="1" <?php echo e(old('reemplazar_permisos') ? 'checked' : ''); ?>>
                        Si cambia el rol, reemplazar los permisos por los de partida del nuevo rol.
                    </label>
                    <p class="help">Al cambiar el rol se te preguntará si deseas reemplazar los permisos cuando envíes el formulario.</p>
                </div>

                <div class="user-form-actions">
                    <?php if (\Illuminate\Support\Facades\Blade::check('puede', 'usuarios', 'editar')): ?>
                        <button type="submit" class="btn btn-primary">Guardar cambios</button>
                    <?php endif; ?>
                </div>
            </form>

            <?php if(auth()->user()?->esProgramador() && auth()->id() !== $usuario->id): ?>
                <form method="POST" action="<?php echo e(route('usuarios.eliminar', $usuario)); ?>" data-verificando onsubmit="return confirm('¿Mover este usuario a la papelera?');">
                    <?php echo csrf_field(); ?>
                    <div class="field">
                        <label for="eliminar_usuario_nota">Motivo de eliminación (obligatorio)</label>
                        <textarea id="eliminar_usuario_nota" name="nota" rows="2" maxlength="1000" required></textarea>
                    </div>
                    <button type="submit" class="btn" data-submit>Eliminar usuario</button>
                </form>
            <?php endif; ?>
        </div>

        <div class="card-panel user-security-card">
            <div class="card-head">
                <div>
                    <h2 class="section-title">Seguridad</h2>
                    <p class="card-sub">Acceso y contraseña de la cuenta.</p>
                </div>
                <span class="user-security-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/><path d="M12 14v3"/></svg>
                </span>
            </div>
            <p class="muted user-security-text">Genera una nueva contraseña temporal, se mostrará una sola vez y obliga al usuario a cambiarla en su próximo ingreso.</p>
            <?php if (\Illuminate\Support\Facades\Blade::check('puede', 'usuarios', 'editar')): ?>
                <form method="POST" action="<?php echo e(route('usuarios.restablecer-contrasena', $usuario)); ?>" onsubmit="return confirm('¿Generar una nueva contraseña temporal para este usuario?');">
                    <?php echo csrf_field(); ?>
                    <button type="submit" class="btn">Generar contraseña temporal</button>
                </form>
            <?php else: ?>
                <p class="muted">No tienes permiso para realizar esta acción.</p>
            <?php endif; ?>
        </div>
    </div>

    <div class="card-panel">
        <div class="card-head">
            <div>
                <h2 class="section-title">Permisos por ventana</h2>
                <p class="card-sub">Lo que esté marcado aquí determina el acceso de esta persona.</p>
            </div>
        </div>

        <?php if($usuario->esProgramador()): ?>
            <div class="user-note">
                <span class="user-note-icon" aria-hidden="true">i</span>
                <p>El rol programador tiene todos los permisos por defecto del sistema. Estos permisos no son editables.</p>
            </div>
        <?php elseif(auth()->id() === $usuario->id): ?>
            <div class="user-note">
                <span class="user-note-icon" aria-hidden="true">i</span>
                <p>No puedes modificar tus propios permisos.</p>
            </div>
        <?php else: ?>
            <form method="POST" action="<?php echo e(route('usuarios.permisos', $usuario)); ?>">
                <?php echo csrf_field(); ?>
                <?php echo method_field('PUT'); ?>
                <div class="check-grid user-perm-grid">
                    <?php $__currentLoopData = $modulos; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $modulo): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <div class="module-perms">
                            <div class="perm-module-head">
                                <h3><?php echo e($modulo->nombre); ?></h3>
                                <span class="perm-count"><?php echo e($modulo->permisos->count()); ?> <?php echo e($modulo->permisos->count() === 1 ? 'acción' : 'acciones'); ?></span>
                            </div>
                            <div class="check-row">
                                <?php $__currentLoopData = $modulo->permisos; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $permiso): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <label class="check-pill">
                                        <input type="checkbox" name="permisos[]" value="<?php echo e($permiso->id); ?>"
                                            <?php if(in_array($permiso->id, old('permisos', $permisosUsuarioIds))): echo 'checked'; endif; ?>>
                                        <?php echo e(ucfirst($permiso->accion)); ?>

                                    </label>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            </div>
                        </div>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </div>
                <?php $__errorArgs = ['permisos'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                    <p class="msg"><?php echo e($message); ?></p>
                <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                <div class="user-form-actions">
                    <?php if (\Illuminate\Support\Facades\Blade::check('puede', 'usuarios', 'editar')): ?>
                        <button type="submit" class="btn btn-primary">Guardar permisos</button>
                    <?php endif; ?>
                </div>
            </form>
        <?php endif; ?>
    </div>

    <div class="card-panel user-table-panel">
        <div class="user-table-head">
            <div>
                <h2 class="section-title">Sesiones de acceso</h2>
                <p class="card-sub">Ingresos registrados, actividad y cierre de la cuenta.</p>
            </div>
            <?php if(!$sesiones->isEmpty()): ?>
                <span class="user-table-hint"><?php echo e($sesiones->total()); ?> <?php echo e($sesiones->total() === 1 ? 'sesión' : 'sesiones'); ?></span>
            <?php endif; ?>
        </div>

        <?php if($sesiones->isEmpty()): ?>
            <div class="user-empty-state user-empty-inline">
                <span class="user-empty-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
                </span>
                <strong>Sin sesiones registradas</strong>
                <span class="muted">Este usuario todavía no tiene sesiones registradas.</span>
            </div>
        <?php else: ?>
            <div class="table-wrap">
                <table class="user-table user-sessions-table">
                    <thead>
                        <tr>
                            <th>Ingreso</th>
                            <th>Última actividad</th>
                            <th>Salida</th>
                            <th>Duración</th>
                            <th>Cierre</th>
                            <th>IP</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $__currentLoopData = $sesiones; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $sesion): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <tr>
                                <td><?php echo e($sesion->ingreso_en?->format('d/m/Y H:i')); ?></td>
                                <td><?php echo e($sesion->ultima_actividad?->format('d/m/Y H:i')); ?></td>
                                <td><?php echo e($sesion->salida_en?->format('d/m/Y H:i') ?? '—'); ?></td>
                                <td><?php echo e($sesion->duracion()); ?></td>
                                <td>
                                    <?php if($sesion->salida_en === null): ?>
                                        <span class="badge-ok">En curso</span>
                                    <?php else: ?>
                                        <span class="user-close-chip"><?php echo e($sesion->etiquetaMotivoSalida()); ?></span>
                                    <?php endif; ?>
                                </td>
                                <td class="user-ip"><?php echo e($sesion->ip ?? '—'); ?></td>
                            </tr>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </tbody>
                </table>
            </div>
            <div class="pagination user-pagination"><?php echo e($sesiones->links()); ?></div>
        <?php endif; ?>
    </div>

    <div class="card-panel">
        <div class="card-head">
            <div>
                <h2 class="section-title">Historial de actividad</h2>
                <p class="card-sub">Cambios y acciones registradas sobre esta cuenta.</p>
            </div>
        </div>

        <?php if($historial->isEmpty()): ?>
            <div class="user-empty-state user-empty-inline">
                <span class="user-empty-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M3 12a9 9 0 1 0 3-6.7"/><path d="M3 4v5h5"/><path d="M12 8v4l3 2"/></svg>
                </span>
                <strong>Sin actividad</strong>
                <span class="muted">No hay actividad registrada para este usuario.</span>
            </div>
        <?php else: ?>
            <ul class="history-timeline">
                <?php $__currentLoopData = $historial; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <li>
                        <span class="history-timeline-dot" aria-hidden="true"></span>
                        <div class="history-timeline-body">
                            <div class="history-timeline-top">
                                <strong><?php echo e(str_replace('_', ' ', ucfirst($item->accion))); ?></strong>
                                <span class="history-meta"><?php echo e($item->created_at?->format('d/m/Y H:i')); ?></span>
                            </div>
                            <div class="history-meta">
                                <?php if($item->usuarioQueActua): ?>
                                    Por: <?php echo e($item->usuarioQueActua->nombre); ?>

                                <?php endif; ?>
                                <?php if($item->ip): ?>
                                    · IP: <?php echo e($item->ip); ?>

                                <?php endif; ?>
                            </div>
                            <?php if(!empty($item->detalle)): ?>
                                <pre class="history-detalle"><?php echo e(json_encode($item->detalle, JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT)); ?></pre>
                            <?php endif; ?>
                        </div>
                    </li>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </ul>
            <div class="pagination user-pagination"><?php echo e($historial->links()); ?></div>
        <?php endif; ?>
    </div>

    <?php $__env->startPush('scripts'); ?>
    <script>
    (function(){
        var btn = document.querySelector('[data-copy-target]');
        if (btn) {
            btn.addEventListener('click', async function () {
                var id = btn.getAttribute('data-copy-target');
                var el = document.getElementById(id);
                var status = document.getElementById('copy-status');
                if (!el) return;
                try {
                    await navigator.clipboard.writeText(el.textContent.trim());
                    if (status) status.textContent = 'Copiada.';
                } catch (e) {
                    if (status) status.textContent = 'No se pudo copiar automáticamente.';
                }
            });
        }

        var form = document.getElementById('form-usuario');
        var rol = document.getElementById('rol_id');
        var check = document.getElementById('reemplazar_permisos');
        var camposOperador = document.getElementById('campos-operador');
        var camposCliente = document.getElementById('campos-cliente');

        function toggleCamposOperador() {
            if (!rol || !camposOperador) return;
            var opt = rol.options[rol.selectedIndex];
            var esOperador = opt && opt.getAttribute('data-slug') === 'operador';
            var esCliente = opt && opt.getAttribute('data-slug') === 'usuario';
            camposOperador.style.display = esOperador ? '' : 'none';
            if (camposCliente) camposCliente.style.display = esCliente ? '' : 'none';
        }

        if (rol) {
            rol.addEventListener('change', toggleCamposOperador);
            toggleCamposOperador();
        }

        if (form && rol && check) {
            form.addEventListener('submit', function (e) {
                var actual = rol.getAttribute('data-rol-actual');
                if (actual && rol.value !== actual) {
                    var reemplazar = confirm('El rol cambió. ¿Deseas reemplazar los permisos de este usuario por los de partida del nuevo rol?');
                    check.checked = reemplazar;
                }
            });
        }
    })();
    </script>
    <?php $__env->stopPush(); ?>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\MATT JURIDICA\Documents\Proyecto\resources\views/usuarios/editar.blade.php ENDPATH**/ ?>