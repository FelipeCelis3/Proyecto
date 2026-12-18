<?php $__env->startSection('title', 'Papelera de usuarios'); ?>

<?php $__env->startSection('content'); ?>
    <div class="page-header usuarios-header">
        <div>
            <p class="page-eyebrow">Usuarios</p>
            <h1>Papelera de usuarios</h1>
            <p class="page-subtitle">Usuarios eliminados. No pueden ingresar y se pueden restaurar.</p>
        </div>
        <a href="<?php echo e(route('usuarios.index')); ?>" class="btn">← Volver a la lista</a>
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
        <?php if($usuarios->isEmpty()): ?>
            <p class="muted">No hay usuarios en la papelera.</p>
        <?php else: ?>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Nombre</th>
                            <th>Correo</th>
                            <th>Rol</th>
                            <th>Eliminado</th>
                            <th>Por</th>
                            <th>Motivo</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $__currentLoopData = $usuarios; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $usuario): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <tr>
                                <td><?php echo e($usuario->nombre); ?></td>
                                <td><?php echo e($usuario->correo); ?></td>
                                <td><?php echo e($usuario->rol?->nombre ?? '—'); ?></td>
                                <td><?php echo e($usuario->deleted_at?->format('d/m/Y H:i')); ?></td>
                                <td><?php echo e($usuario->eliminadoPor?->nombre ?? '—'); ?></td>
                                <td><?php echo e($usuario->motivo_eliminacion ?: '—'); ?></td>
                                <td>
                                    <form method="POST" action="<?php echo e(route('usuarios.restaurar', $usuario->id)); ?>" data-verificando>
                                        <?php echo csrf_field(); ?>
                                        <div class="field">
                                            <label for="restaurar_usuario_<?php echo e($usuario->id); ?>">Nota de restauración</label>
                                            <input id="restaurar_usuario_<?php echo e($usuario->id); ?>" type="text" name="nota" maxlength="1000" required>
                                        </div>
                                        <button type="submit" class="btn btn-sm btn-primary" data-submit>Restaurar</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </tbody>
                </table>
            </div>
            <div class="pagination"><?php echo e($usuarios->links()); ?></div>
        <?php endif; ?>
    </section>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\MATT JURIDICA\Documents\Proyecto\resources\views/usuarios/papelera.blade.php ENDPATH**/ ?>