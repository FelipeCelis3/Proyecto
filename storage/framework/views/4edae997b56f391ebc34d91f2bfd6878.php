<?php $__env->startSection('title', 'Inicio'); ?>

<?php $__env->startSection('content'); ?>
    <div class="card-panel">
        <h1 style="font-family: var(--serif); margin-top:0;">Hola, <?php echo e($usuario->nombre); ?></h1>
        <p class="muted">Has ingresado correctamente al sistema.</p>
        <div class="badge" style="display:inline-block;padding:4px 10px;border-radius:999px;background:color-mix(in srgb,var(--brand) 14%,transparent);color:var(--brand);font-size:.85rem;font-weight:600;margin:8px 0 16px;">
            Rol: <?php echo e($usuario->rol?->nombre ?? 'Sin rol'); ?>

        </div>

        <?php if(session('estado')): ?>
            <div class="alert show alert-success" role="status" style="margin-top:12px"><?php echo e(session('estado')); ?></div>
        <?php endif; ?>

        <?php
            $tieneVentanas = $usuario->modulosVisibles()->isNotEmpty();
        ?>

        <?php if(! $tieneVentanas): ?>
            <div class="alert show alert-inline" role="status" style="background:color-mix(in srgb,var(--brand) 10%,transparent);color:var(--ink);border-left-color:var(--brand);display:block;">
                Aún no tienes ventanas asignadas. Comunícate con el personal del centro.
            </div>
        <?php else: ?>
            <p>Selecciona una ventana en el menú para comenzar.</p>
        <?php endif; ?>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\MATT JURIDICA\Documents\Proyecto\resources\views/inicio.blade.php ENDPATH**/ ?>