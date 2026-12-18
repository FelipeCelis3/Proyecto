@extends('layouts.app')

@section('title', 'Crear usuario')

@section('content')
    <div class="page-header usuarios-header">
        <div>
            <p class="page-eyebrow">Usuarios / Nuevo</p>
            <h1>Crear usuario</h1>
            <p class="page-subtitle">Registra una cuenta y define su rol de partida.</p>
        </div>
        <a href="{{ route('usuarios.index') }}" class="btn">← Volver</a>
    </div>

    <div class="user-create-layout">
        <div class="card-panel">
            <div class="card-head">
                <div>
                    <h2 class="section-title">Datos de la cuenta</h2>
                    <p class="card-sub">La persona recibirá una contraseña temporal para su primer ingreso.</p>
                </div>
            </div>

            <form method="POST" action="{{ route('usuarios.store') }}" novalidate>
                @csrf

                <div class="grid-2">
                    <div class="field">
                        <label for="nombre">Nombre</label>
                        <input id="nombre" name="nombre" type="text" value="{{ old('nombre') }}" required @error('nombre') aria-invalid="true" @enderror>
                        <p class="msg">@error('nombre') {{ $message }} @enderror</p>
                    </div>

                    <div class="field">
                        <label for="cedula">Cédula</label>
                        <input id="cedula" name="cedula" type="text" inputmode="numeric" value="{{ old('cedula') }}" required @error('cedula') aria-invalid="true" @enderror>
                        <p class="msg">@error('cedula') {{ $message }} @enderror</p>
                    </div>
                </div>

                <div class="field">
                    <label for="correo">Correo electrónico</label>
                    <input id="correo" name="correo" type="email" value="{{ old('correo') }}" required @error('correo') aria-invalid="true" @enderror>
                    <p class="msg">@error('correo') {{ $message }} @enderror</p>
                </div>

                <div class="field">
                    <label for="rol_id">Rol</label>
                    <select id="rol_id" name="rol_id" required @error('rol_id') aria-invalid="true" @enderror>
                        <option value="">Seleccione un rol</option>
                        @foreach($roles as $rol)
                            <option value="{{ $rol->id }}" data-slug="{{ $rol->slug }}" @selected(old('rol_id') == $rol->id)>{{ $rol->nombre }}</option>
                        @endforeach
                    </select>
                    <p class="msg">@error('rol_id') {{ $message }} @enderror</p>
                </div>

                <div id="campos-cliente" style="display:none;">
                    <div class="field">
                        <label for="firma_id">Firma del cliente</label>
                        <select id="firma_id" name="firma_id" @error('firma_id') aria-invalid="true" @enderror>
                            <option value="">Selecciona una firma</option>
                            @foreach($firmasDisponibles as $firmaDisponible)
                                <option value="{{ $firmaDisponible->id }}" @selected(old('firma_id') == $firmaDisponible->id)>{{ $firmaDisponible->nombre }}</option>
                            @endforeach
                        </select>
                        <p class="msg">@error('firma_id') {{ $message }} @enderror</p>
                        <p class="help">Solo aparecen firmas activas que aún no tienen cuenta de cliente.</p>
                    </div>
                    <div class="field">
                        <label for="correo_acceso">Correo de acceso (opcional)</label>
                        <input id="correo_acceso" name="correo_acceso" type="email" maxlength="255" value="{{ old('correo_acceso') }}" @error('correo_acceso') aria-invalid="true" @enderror>
                        <p class="msg">@error('correo_acceso') {{ $message }} @enderror</p>
                        <p class="help">El cliente puede ingresar con su firma o con este correo. Es distinto del correo de contacto de sus radicaciones.</p>
                    </div>
                </div>

                <div id="campos-operador" style="display:none;">
                    <div class="field">
                        <label for="orden">Orden en la rotación global</label>
                        <input id="orden" name="orden" type="number" min="1" step="1" value="{{ old('orden', $siguienteOrden ?? '') }}" @error('orden') aria-invalid="true" @enderror>
                        <p class="msg">@error('orden') {{ $message }} @enderror</p>
                        <p class="help">Las operadoras se reordenan de 1 en adelante. Si deja el valor sugerido, la nueva operadora queda al final.</p>
                    </div>
                </div>

                <div class="user-form-actions">
                    <button type="submit" class="btn btn-primary">Crear usuario</button>
                    <a href="{{ route('usuarios.index') }}" class="btn btn-ghost">Cancelar</a>
                </div>
            </form>
        </div>

        <aside class="user-create-aside">
            <div class="card-panel user-tip-card">
                <span class="user-tip-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3v3"/><path d="M12 18v3"/><path d="M3 12h3"/><path d="M18 12h3"/><path d="m5.6 5.6 2.1 2.1"/><path d="m16.3 16.3 2.1 2.1"/><path d="m18.4 5.6-2.1 2.1"/><path d="m7.7 16.3-2.1 2.1"/><circle cx="12" cy="12" r="3.2"/></svg>
                </span>
                <h2 class="section-title">Qué pasa al crear</h2>
                <ol class="user-tip-list">
                    <li>Se genera una contraseña temporal segura.</li>
                    <li>Se copian los permisos de partida del rol elegido.</li>
                    <li>La contraseña se muestra una sola vez, en la ficha del usuario.</li>
                    <li>La persona deberá cambiarla en su primer ingreso.</li>
                </ol>
            </div>
        </aside>
    </div>

    <script>
        (function () {
            var rol = document.getElementById('rol_id');
            var campos = document.getElementById('campos-operador');
            var camposCliente = document.getElementById('campos-cliente');
            function toggle() {
                var opt = rol.options[rol.selectedIndex];
                var esOperador = opt && opt.getAttribute('data-slug') === 'operador';
                var esCliente = opt && opt.getAttribute('data-slug') === 'usuario';
                campos.style.display = esOperador ? '' : 'none';
                camposCliente.style.display = esCliente ? '' : 'none';
            }
            if (rol && campos && camposCliente) {
                rol.addEventListener('change', toggle);
                toggle();
            }
        })();
    </script>
@endsection
