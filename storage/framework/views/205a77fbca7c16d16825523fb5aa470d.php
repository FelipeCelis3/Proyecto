<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="<?php echo e(csrf_token()); ?>">
    <title><?php echo $__env->yieldContent('title', 'Inicio'); ?> · <?php echo e(config('centro.nombre')); ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Newsreader:opsz,wght@6..72,500;6..72,600&family=Public+Sans:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?php echo e(asset('css/auth.css')); ?>">
    <link rel="stylesheet" href="<?php echo e(asset('css/app.css')); ?>">
</head>
<body>
<?php
    $usuarioMenu = auth()->user();
    $modulosMenu = $usuarioMenu ? $usuarioMenu->modulosVisibles() : collect();
?>
<header class="app-header">
    <a class="brand" href="<?php echo e(route('inicio')); ?>">
        <img class="brand-logo" src="<?php echo e(asset(config('centro.logo'))); ?>" alt="" aria-hidden="true" height="34" decoding="async">
        <span><?php echo e(config('centro.nombre')); ?></span>
    </a>
    <?php if($usuarioMenu): ?>
        <div class="app-userbar">
            <div class="app-user-info">
                <span class="app-user-name"><?php echo e($usuarioMenu->nombre); ?></span>
                <span class="app-user-role"><?php echo e($usuarioMenu->rol?->nombre); ?></span>
            </div>
            <form method="POST" action="<?php echo e(route('logout')); ?>" data-verificando>
                <?php echo csrf_field(); ?>
                <button type="submit" class="app-logout" data-submit>Cerrar sesión</button>
            </form>
        </div>
    <?php endif; ?>
</header>
<div class="app-shell">
    <aside class="sidebar" aria-label="Menú principal">
        <nav class="nav">
            <a href="<?php echo e(route('inicio')); ?>" class="<?php echo e(request()->routeIs('inicio') ? 'active' : ''); ?>">Inicio</a>
            <?php $__currentLoopData = $modulosMenu; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $modulo): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <?php
                    $esGestion = $modulo->slug === 'gestion_radicaciones';
                    $esProcesos = $modulo->slug === 'mis_casos';
                    $rutaNombre = $modulo->slug.'.index';
                    $url = \Illuminate\Support\Facades\Route::has($rutaNombre) ? route($rutaNombre) : '#';
                    $prefijo = $esGestion ? 'gestion/radicaciones' : ($esProcesos ? 'mis-casos' : $modulo->slug);
                    $activo = request()->is($prefijo) || request()->is($prefijo.'/*');
                    $etiquetaMenu = $esProcesos ? 'Procesos' : $modulo->nombre;
                ?>
                <a href="<?php echo e($url); ?>" class="<?php echo e($activo ? 'active' : ''); ?>"><?php echo e($etiquetaMenu); ?></a>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </nav>
    </aside>
    <div class="main">
        <main class="content" id="contenido">
            <?php echo $__env->yieldContent('content'); ?>
        </main>
    </div>
</div>
<script src="<?php echo e(asset('js/auth.js')); ?>"></script>
<?php echo $__env->yieldPushContent('scripts'); ?>
</body>
</html>
<?php /**PATH C:\Users\MATT JURIDICA\Documents\Proyecto\resources\views/layouts/app.blade.php ENDPATH**/ ?>