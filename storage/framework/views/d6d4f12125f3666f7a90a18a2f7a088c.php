<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="<?php echo e(csrf_token()); ?>">
    <title><?php echo $__env->yieldContent('title', 'Acceso'); ?> · <?php echo e(config('centro.nombre')); ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Newsreader:opsz,wght@6..72,400;6..72,500;6..72,600&family=Public+Sans:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?php echo e(asset('css/auth.css')); ?>">
</head>
<body>
<main class="page">
    <section class="intro" aria-label="Presentación">
        <svg class="rings" viewBox="0 0 560 560" aria-hidden="true">
            <circle cx="210" cy="280" r="190"/><circle cx="350" cy="280" r="190"/>
        </svg>
        <div class="org">
            <img
                class="org-logo"
                src="<?php echo e(asset(config('centro.logo'))); ?>"
                alt="<?php echo e(config('centro.logo_alt', config('centro.nombre'))); ?>"
                width="279"
                height="145"
                decoding="async"
            >
            <span class="org-name"><?php echo e(config('centro.nombre')); ?></span>
        </div>
        <div class="intro-main">
            <h1><?php echo e(config('centro.titulo')); ?></h1>
            <p><?php echo e(config('centro.frase')); ?></p>
        </div>
        <small><?php echo e(config('centro.nota_legal')); ?></small>
    </section>

    <section class="access" aria-label="<?php echo $__env->yieldContent('aria_access', 'Acceso'); ?>">
        <div class="card">
            <?php echo $__env->yieldContent('content'); ?>
        </div>
    </section>
</main>
<script src="<?php echo e(asset('js/auth.js')); ?>"></script>
<?php echo $__env->yieldPushContent('scripts'); ?>
</body>
</html>
<?php /**PATH C:\Users\MATT JURIDICA\Documents\Proyecto\resources\views/layouts/auth.blade.php ENDPATH**/ ?>