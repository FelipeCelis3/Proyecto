<?php $__env->startSection('title', 'Usuarios'); ?>

<?php $__env->startSection('content'); ?>
    <div class="page-header usuarios-header">
        <div>
            <p class="page-eyebrow">Administración</p>
            <h1>Usuarios</h1>
            <p class="page-subtitle">Gestiona quién entra al centro, sus roles y sus permisos.</p>
        </div>
        <?php if(auth()->user()?->esProgramador()): ?>
            <a href="<?php echo e(route('usuarios.papelera')); ?>" class="btn">Papelera</a>
        <?php endif; ?>
        <?php if (\Illuminate\Support\Facades\Blade::check('puede', 'usuarios', 'crear')): ?>
            <a href="<?php echo e(route('usuarios.create')); ?>" class="btn btn-primary">
                <span class="btn-plus" aria-hidden="true">+</span> Crear usuario
            </a>
        <?php endif; ?>
    </div>

    <?php if(session('estado')): ?>
        <div class="alert show alert-success alert-inline" role="status"><?php echo e(session('estado')); ?></div>
    <?php endif; ?>

    <div class="user-stats" aria-label="Resumen de usuarios">
        <div class="user-stat is-total">
            <span class="user-stat-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H7a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
            </span>
            <span class="user-stat-body">
                <span class="user-stat-label">Total</span>
                <strong><?php echo e(number_format($resumen['total'], 0, ',', '.')); ?></strong>
            </span>
        </div>
        <div class="user-stat is-active">
            <span class="user-stat-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><path d="m9 11 3 3L22 4"/></svg>
            </span>
            <span class="user-stat-body">
                <span class="user-stat-label">Activos</span>
                <strong><?php echo e(number_format($resumen['activos'], 0, ',', '.')); ?></strong>
            </span>
        </div>
        <div class="user-stat is-inactive">
            <span class="user-stat-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M8 12h8"/></svg>
            </span>
            <span class="user-stat-body">
                <span class="user-stat-label">Inactivos</span>
                <strong><?php echo e(number_format($resumen['inactivos'], 0, ',', '.')); ?></strong>
            </span>
        </div>
        <div class="user-stat is-operators">
            <span class="user-stat-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M16 3h5v5"/><path d="M4 20 21 3"/><path d="M21 16v5h-5"/><path d="m15 15 6 6"/><path d="m4 4 5 5"/></svg>
            </span>
            <span class="user-stat-body">
                <span class="user-stat-label">Operadoras</span>
                <strong><?php echo e(number_format($resumen['operadoras'], 0, ',', '.')); ?></strong>
            </span>
        </div>
    </div>

    <div class="card-panel user-filters-panel">
        <form method="GET" action="<?php echo e(route('usuarios.index')); ?>" class="filters" role="search">
            <div class="field">
                <label for="q">Buscar por nombre, cédula o correo</label>
                <input id="q" name="q" type="text" value="<?php echo e($busqueda); ?>" placeholder="Ej. María Pérez, 1020304050 o correo@centro.com">
            </div>
            <div class="field small">
                <label for="rol_id">Rol</label>
                <select id="rol_id" name="rol_id">
                    <option value="">Todos los roles</option>
                    <?php $__currentLoopData = $roles; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $rol): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <option value="<?php echo e($rol->id); ?>" <?php if((string)$rolId === (string)$rol->id): echo 'selected'; endif; ?>><?php echo e($rol->nombre); ?></option>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </select>
            </div>
            <div class="user-filter-actions">
                <button type="submit" class="btn btn-primary">Buscar</button>
                <?php if($busqueda !== '' || $rolId): ?>
                    <a href="<?php echo e(route('usuarios.index')); ?>" class="btn btn-ghost">Limpiar</a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <div class="card-panel user-table-panel">
        <div class="user-table-head">
            <div>
                <h2 class="section-title">Directorio</h2>
                <p class="card-sub">
                    <?php echo e($usuarios->total()); ?> <?php echo e($usuarios->total() === 1 ? 'usuario' : 'usuarios'); ?>

                    <?php if($busqueda !== '' || $rolId): ?>
                        con los filtros aplicados
                    <?php endif; ?>
                </p>
            </div>
            <span class="user-table-hint"><?php echo e($usuarios->firstItem() ?? 0); ?>–<?php echo e($usuarios->lastItem() ?? 0); ?> de <?php echo e($usuarios->total()); ?></span>
        </div>

        <div class="table-wrap">
            <table class="user-table">
                <thead>
                    <tr>
                        <th>Usuario</th>
                        <th>Cédula</th>
                        <th>Rol</th>
                        <th>Estado</th>
                        <th>Último ingreso</th>
                        <th class="user-th-actions">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                <?php $__empty_1 = true; $__currentLoopData = $usuarios; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $u): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <?php
                        $partes = preg_split('/\s+/u', trim((string) $u->nombre)) ?: [];
                        $iniciales = mb_strtoupper(mb_substr($partes[0] ?? '', 0, 1));
                        if (count($partes) > 1) {
                            $iniciales .= mb_strtoupper(mb_substr(end($partes), 0, 1));
                        }
                        $rolSlug = $u->rol?->slug ?? 'sin-rol';
                    ?>
                    <tr>
                        <td>
                            <div class="user-cell">
                                <span class="user-avatar role-<?php echo e($rolSlug); ?>" aria-hidden="true"><?php echo e($iniciales ?: '?'); ?></span>
                                <div class="user-cell-data">
                                    <?php if (\Illuminate\Support\Facades\Blade::check('puede', 'usuarios', 'ver')): ?>
                                        <a class="user-cell-name" href="<?php echo e(route('usuarios.show', $u)); ?>"><?php echo e($u->nombre); ?></a>
                                    <?php else: ?>
                                        <span class="user-cell-name"><?php echo e($u->nombre); ?></span>
                                    <?php endif; ?>
                                    <span class="user-cell-sub"><?php echo e($u->correo); ?></span>
                                </div>
                            </div>
                        </td>
                        <td class="user-cedula"><?php echo e($u->cedula ?? '—'); ?></td>
                        <td>
                            <span class="role-chip role-<?php echo e($rolSlug); ?>"><?php echo e($u->rol?->nombre ?? 'Sin rol'); ?></span>
                        </td>
                        <td>
                            <?php if($u->activo): ?>
                                <span class="user-status is-active"><span class="user-status-dot" aria-hidden="true"></span>Activo</span>
                            <?php else: ?>
                                <span class="user-status is-inactive"><span class="user-status-dot" aria-hidden="true"></span>Inactivo</span>
                            <?php endif; ?>
                        </td>
                        <td class="user-last">
                            <?php if($u->ultimo_acceso): ?>
                                <?php echo e($u->ultimo_acceso->format('d/m/Y H:i')); ?>

                            <?php else: ?>
                                <span class="muted">Sin ingreso</span>
                            <?php endif; ?>
                        </td>
                        <td class="actions-cell">
                            <?php if (\Illuminate\Support\Facades\Blade::check('puede', 'usuarios', 'ver')): ?>
                                <a class="btn btn-sm" href="<?php echo e(route('usuarios.show', $u)); ?>">Ver ficha</a>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <tr>
                        <td colspan="6">
                            <div class="user-empty-state">
                                <span class="user-empty-icon" aria-hidden="true">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
                                </span>
                                <strong>No se encontraron usuarios</strong>
                                <span class="muted">Prueba con otro término de búsqueda o cambia el rol seleccionado.</span>
                            </div>
                        </td>
                    </tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
        <div class="pagination user-pagination"><?php echo e($usuarios->links()); ?></div>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\MATT JURIDICA\Documents\Proyecto\resources\views/usuarios/index.blade.php ENDPATH**/ ?>