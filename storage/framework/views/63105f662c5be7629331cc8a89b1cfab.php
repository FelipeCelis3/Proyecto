<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Acceso no autorizado · <?php echo e(config('centro.nombre')); ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Newsreader:opsz,wght@6..72,500;6..72,600&family=Public+Sans:wght@400;500;600&display=swap" rel="stylesheet">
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
            <h1>Acceso no autorizado</h1>
            <p>No cuentas con los permisos necesarios para ver esta sección.</p>
        </div>
        <small><?php echo e(config('centro.nota_legal')); ?></small>
    </section>
    <section class="access" aria-label="Acceso no autorizado">
        <div class="card">
            <h2>No tienes permiso</h2>
            <p class="lead">Si crees que esto es un error, comunícate con el personal del centro.</p>
            <a class="submit" href="<?php echo e(url('/inicio')); ?>" style="display:inline-flex;align-items:center;justify-content:center;text-decoration:none;">Volver al inicio</a>
        </div>
    </section>
</main>
</body>
</html>
<?php /**PATH C:\Users\MATT JURIDICA\Documents\Proyecto\resources\views/errors/403.blade.php ENDPATH**/ ?>