<?php $__env->startSection('title', 'Clave de documentos'); ?>

<?php $__env->startSection('content'); ?>
    <section class="rad-panel" style="max-width: 560px; margin: 0 auto;">
        <div class="rad-panel-header">
            <div>
                <h1 class="rad-panel-title">Documentos protegidos</h1>
                <p class="rad-panel-sub">Radicación <?php echo e($radicacion->numero); ?>. Escribe la clave que te entregó el centro para ver los documentos.</p>
            </div>
        </div>
        <div class="rad-panel-body">
            <?php if($errors->any()): ?>
                <div class="alert show alert-error alert-inline" role="alert"><?php echo e($errors->first('clave') ?: $errors->first()); ?></div>
            <?php endif; ?>

            <form method="POST" action="<?php echo e(route('radicaciones.documentos_proceso.clave', $radicacion)); ?>">
                <?php echo csrf_field(); ?>
                <div class="field">
                    <label for="clave">Clave</label>
                    <input id="clave" name="clave" type="text" autocomplete="off" required autofocus>
                </div>
                <button type="submit" class="rad-btn rad-btn--primary">Ver documentos</button>
            </form>
        </div>
    </section>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.radicacion', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\MATT JURIDICA\Documents\Proyecto\resources\views/radicaciones/documentos_clave.blade.php ENDPATH**/ ?>