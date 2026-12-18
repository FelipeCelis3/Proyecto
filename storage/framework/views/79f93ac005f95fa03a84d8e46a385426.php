<?php $__env->startSection('title', 'Iniciar sesión'); ?>
<?php $__env->startSection('aria_access', 'Inicio de sesión'); ?>

<?php $__env->startSection('content'); ?>
    <h2>Iniciar sesión</h2>
    <p class="lead">Ingresa con tu firma (si eres cliente) o con tu correo (si eres del personal).</p>

    <?php if(session('estado')): ?>
        <div class="alert show alert-success" role="status"><?php echo e(session('estado')); ?></div>
    <?php endif; ?>

    <?php if($errors->has('identificador')): ?>
        <div class="alert show" role="alert"><?php echo e($errors->first('identificador')); ?></div>
    <?php endif; ?>

    <form method="POST" action="<?php echo e(route('login.store')); ?>" novalidate data-verificando>
        <?php echo csrf_field(); ?>

        <div class="field">
            <label for="identificador">Firma o correo del personal</label>
            <input id="identificador" name="identificador" type="text" autocomplete="username" placeholder="Tu firma o nombre@correo.com"
                   value="<?php echo e(old('identificador')); ?>"
                   <?php $__errorArgs = ['identificador'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> aria-invalid="true" <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>>
            <p class="msg"><?php $__errorArgs = ['identificador'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <?php echo e($message); ?> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?></p>
        </div>

        <div class="field">
            <label for="password">Contraseña</label>
            <div class="control">
                <input id="password" name="password" type="password" class="has-btn" autocomplete="current-password"
                       aria-describedby="passwordMsg"
                       <?php $__errorArgs = ['password'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> aria-invalid="true" <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>>
                <button type="button" class="toggle" data-toggle-password="password" aria-label="Mostrar contraseña" aria-pressed="false">Mostrar</button>
            </div>
            <p id="passwordMsg" class="msg"><?php $__errorArgs = ['password'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <?php echo e($message); ?> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?></p>
        </div>

        <div class="row"><span class="help">¿Olvidaste tu contraseña? Comunícate con el centro para restablecerla.</span></div>
        <button class="submit" type="submit" data-submit>Ingresar</button>
    </form>

    <p class="note">¿No tienes acceso? Comunícate con el centro.</p>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.auth', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\MATT JURIDICA\Documents\Proyecto\resources\views/auth/login.blade.php ENDPATH**/ ?>