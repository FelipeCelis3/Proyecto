<?php $__env->startSection('title', 'Papelera de radicaciones'); ?>

<?php $__env->startSection('content'); ?>
    <div class="page-header">
        <div>
            <h1>Papelera de radicaciones</h1>
            <p class="muted">Radicaciones movidas a la papelera por el programador. Se pueden restaurar.</p>
        </div>
        <a href="<?php echo e(route('gestion_radicaciones.index')); ?>" class="btn">Volver a la lista</a>
    </div>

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

    <section class="card-panel">
        <?php if($radicaciones->isEmpty()): ?>
            <p class="muted">No hay radicaciones en la papelera.</p>
        <?php else: ?>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Radicado</th>
                            <th>Titular</th>
                            <th>Firma</th>
                            <th>Operadora</th>
                            <th>Movida a papelera</th>
                            <th>Por</th>
                            <th>Motivo</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $__currentLoopData = $radicaciones; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $radicacion): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <tr>
                                <td><?php echo e($radicacion->numero); ?></td>
                                <td><?php echo e($radicacion->titular_nombre ?: ($radicacion->usuario?->nombre ?? '—')); ?></td>
                                <td><?php echo e($radicacion->firma?->nombre ?? '—'); ?></td>
                                <td><?php echo e($radicacion->operador?->nombre ?? 'Por asignar'); ?></td>
                                <td><?php echo e($radicacion->deleted_at?->format('d/m/Y H:i')); ?></td>
                                <td><?php echo e($radicacion->eliminadaPor?->nombre ?? '—'); ?></td>
                                <td><?php echo e($radicacion->motivo_eliminacion ?: '—'); ?></td>
                                <td>
                                    <form method="POST" action="<?php echo e(route('gestion_radicaciones.papelera.restaurar', $radicacion->id)); ?>" data-verificando>
                                        <?php echo csrf_field(); ?>
                                        <div class="field">
                                            <label for="restaurar_nota_<?php echo e($radicacion->id); ?>">Nota de restauración</label>
                                            <input id="restaurar_nota_<?php echo e($radicacion->id); ?>" type="text" name="nota" maxlength="1000" required>
                                        </div>
                                        <button type="submit" class="btn btn-sm btn-primary" data-submit>Restaurar</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </tbody>
                </table>
            </div>
            <div class="pagination"><?php echo e($radicaciones->links()); ?></div>
        <?php endif; ?>
    </section>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\MATT JURIDICA\Documents\Proyecto\resources\views/gestion/radicaciones/papelera.blade.php ENDPATH**/ ?>