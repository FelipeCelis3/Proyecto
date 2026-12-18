@extends('layouts.app')

@section('title', 'Ficha de usuario')

@section('content')
    @php
        $partes = preg_split('/\s+/u', trim((string) $usuario->nombre)) ?: [];
        $iniciales = mb_strtoupper(mb_substr($partes[0] ?? '', 0, 1));
        if (count($partes) > 1) {
            $iniciales .= mb_strtoupper(mb_substr(end($partes), 0, 1));
        }
        $rolSlug = $usuario->rol?->slug ?? 'sin-rol';
        $permisosTexto = $usuario->esProgramador() ? 'Todos' : (string) $usuario->permisos->count();
    @endphp

    <div class="page-header usuarios-header">
        <div>
            <p class="page-eyebrow">Usuarios / Ficha</p>
            <h1>Ficha de usuario</h1>
            <p class="page-subtitle">Consulta y actualiza los datos, permisos y accesos de esta cuenta.</p>
        </div>
        <a href="{{ route('usuarios.index') }}" class="btn">← Volver a la lista</a>
    </div>

    @if (session('estado'))
        <div class="alert show alert-success alert-inline" role="status">{{ session('estado') }}</div>
    @endif

    @if ($errors->any())
        <div class="alert show alert-inline" role="alert">Revisa los campos marcados e inténtalo de nuevo.</div>
    @endif

    @if (session('contrasena_temporal'))
        <div class="card-panel user-temp-password" style="border-left:4px solid var(--brand)">
            <h2 class="section-title" style="margin-top:0">Contraseña temporal</h2>
            <p>{{ session('contrasena_temporal_mensaje', 'Cópiala ahora: se mostrará una sola vez.') }}</p>
            <div class="copy-box">
                <code id="contrasena-temporal">{{ session('contrasena_temporal') }}</code>
                <button type="button" class="btn btn-sm" data-copy-target="contrasena-temporal">Copiar</button>
                <span id="copy-status" class="muted" aria-live="polite"></span>
            </div>
        </div>
    @endif

    <section class="user-hero" aria-label="Resumen del usuario">
        <span class="user-avatar user-avatar-lg role-{{ $rolSlug }}" aria-hidden="true">{{ $iniciales ?: '?' }}</span>
        <div class="user-hero-main">
            <div class="user-hero-title">
                <h2>{{ $usuario->nombre }}</h2>
                <span class="role-chip role-{{ $rolSlug }}">{{ $usuario->rol?->nombre ?? 'Sin rol' }}</span>
                <span class="user-hero-status {{ $usuario->activo ? 'is-active' : 'is-inactive' }}">
                    <span class="user-status-dot" aria-hidden="true"></span>{{ $usuario->activo ? 'Activo' : 'Inactivo' }}
                </span>
            </div>
            <p class="user-hero-mail">{{ $usuario->correo }}</p>
            <div class="user-hero-meta">
                <span><strong>C.C.</strong> {{ $usuario->cedula ?? '—' }}</span>
                <span><strong>Último ingreso:</strong> {{ $usuario->ultimo_acceso ? $usuario->ultimo_acceso->format('d/m/Y H:i') : 'Sin ingreso' }}</span>
                <span><strong>Desde:</strong> {{ $usuario->created_at?->format('d/m/Y') ?? '—' }}</span>
                @if($rolSlug === 'operador' && $usuario->orden)
                    <span><strong>Orden:</strong> #{{ $usuario->orden }}</span>
                @endif
            </div>
        </div>
        <div class="user-hero-stats">
            <div class="user-hero-stat">
                <strong>{{ $permisosTexto }}</strong>
                <span>Permisos</span>
            </div>
            <div class="user-hero-stat">
                <strong>{{ $sesiones->total() }}</strong>
                <span>Sesiones</span>
            </div>
            <div class="user-hero-stat">
                <strong>{{ $historial->total() }}</strong>
                <span>Actividad</span>
            </div>
        </div>
    </section>

    <div class="user-grid-2">
        <div class="card-panel">
            <div class="card-head">
                <div>
                    <h2 class="section-title">Datos del usuario</h2>
                    <p class="card-sub">Identificación, contacto y rol dentro del centro.</p>
                </div>
            </div>

            <form method="POST" action="{{ route('usuarios.update', $usuario) }}" id="form-usuario" novalidate>
                @csrf
                @method('PUT')

                <div class="grid-2">
                    <div class="field">
                        <label for="nombre">Nombre</label>
                        <input id="nombre" name="nombre" type="text" value="{{ old('nombre', $usuario->nombre) }}" required @error('nombre') aria-invalid="true" @enderror>
                        <p class="msg">@error('nombre') {{ $message }} @enderror</p>
                    </div>
                    <div class="field">
                        <label for="cedula">Cédula</label>
                        <input id="cedula" name="cedula" type="text" inputmode="numeric" value="{{ old('cedula', $usuario->cedula) }}" required @error('cedula') aria-invalid="true" @enderror>
                        <p class="msg">@error('cedula') {{ $message }} @enderror</p>
                    </div>
                </div>

                <div class="field">
                    <label for="correo">Correo electrónico</label>
                    <input id="correo" name="correo" type="email" value="{{ old('correo', $usuario->correo) }}" required @error('correo') aria-invalid="true" @enderror>
                    <p class="msg">@error('correo') {{ $message }} @enderror</p>
                </div>

                <div class="grid-2">
                    <div class="field">
                        <label for="rol_id">Rol</label>
                        <select id="rol_id" name="rol_id" required @error('rol_id') aria-invalid="true" @enderror data-rol-actual="{{ $usuario->rol_id }}">
                            @foreach($roles as $rol)
                                <option value="{{ $rol->id }}" data-slug="{{ $rol->slug }}" @selected((string)old('rol_id', $usuario->rol_id) === (string)$rol->id)>{{ $rol->nombre }}</option>
                            @endforeach
                        </select>
                        <p class="msg">@error('rol_id') {{ $message }} @enderror</p>
                        @if(auth()->id() === $usuario->id)
                            <p class="help">No puedes cambiar tu propio rol.</p>
                        @endif
                    </div>
                    <div class="field">
                        <label for="activo">Estado</label>
                        @php $valorActivo = (string) old('activo', $usuario->activo ? '1' : '0'); @endphp
                        <select id="activo" name="activo" required @error('activo') aria-invalid="true" @enderror>
                            <option value="1" @selected($valorActivo === '1')>Activo</option>
                            <option value="0" @selected($valorActivo === '0')>Inactivo</option>
                        </select>
                        <p class="msg">@error('activo') {{ $message }} @enderror</p>
                        @if(auth()->id() === $usuario->id)
                            <p class="help">No puedes desactivarte a ti mismo.</p>
                        @endif
                        @if($esUltimoProgramadorActivo)
                            <p class="help">Este es el último programador activo: no puede desactivarse ni cambiar de rol.</p>
                        @endif
                    </div>
                </div>

                <div id="campos-cliente" style="display:none;">
                    <div class="field">
                        <label for="firma_id">Firma del cliente</label>
                        <select id="firma_id" name="firma_id" @error('firma_id') aria-invalid="true" @enderror>
                            <option value="">Selecciona una firma</option>
                            @foreach($firmasDisponibles as $firmaDisponible)
                                <option value="{{ $firmaDisponible->id }}" @selected((string) old('firma_id', $usuario->firma_id) === (string) $firmaDisponible->id)>{{ $firmaDisponible->nombre }}</option>
                            @endforeach
                        </select>
                        <p class="msg">@error('firma_id') {{ $message }} @enderror</p>
                        <p class="help">Solo aparecen firmas activas sin otra cuenta de cliente.</p>
                    </div>
                    <div class="field">
                        <label for="correo_acceso">Correo de acceso (opcional)</label>
                        <input id="correo_acceso" name="correo_acceso" type="email" maxlength="255" value="{{ old('correo_acceso', $usuario->correo_acceso) }}" @error('correo_acceso') aria-invalid="true" @enderror>
                        <p class="msg">@error('correo_acceso') {{ $message }} @enderror</p>
                        <p class="help">El cliente puede ingresar con su firma o con este correo. Es distinto del correo de contacto de sus radicaciones.</p>
                    </div>
                </div>

                <div id="campos-operador" style="display:none;">
                    <div class="field">
                        <label for="orden">Orden en la rotación global</label>
                        <input id="orden" name="orden" type="number" min="1" step="1" value="{{ old('orden', $usuario->orden) }}" @error('orden') aria-invalid="true" @enderror>
                        <p class="msg">@error('orden') {{ $message }} @enderror</p>
                        <p class="help">Las operadoras se reordenan de 1 en adelante. Este orden define la rotación de asignación de firmas nuevas.</p>
                    </div>
                </div>

                <div class="field">
                    <label class="check-inline" for="reemplazar_permisos">
                        <input type="checkbox" id="reemplazar_permisos" name="reemplazar_permisos" value="1" {{ old('reemplazar_permisos') ? 'checked' : '' }}>
                        Si cambia el rol, reemplazar los permisos por los de partida del nuevo rol.
                    </label>
                    <p class="help">Al cambiar el rol se te preguntará si deseas reemplazar los permisos cuando envíes el formulario.</p>
                </div>

                <div class="user-form-actions">
                    @puede('usuarios', 'editar')
                        <button type="submit" class="btn btn-primary">Guardar cambios</button>
                    @endpuede
                </div>
            </form>

            @if (auth()->user()?->esProgramador() && auth()->id() !== $usuario->id)
                <form method="POST" action="{{ route('usuarios.eliminar', $usuario) }}" data-verificando onsubmit="return confirm('¿Mover este usuario a la papelera?');">
                    @csrf
                    <div class="field">
                        <label for="eliminar_usuario_nota">Motivo de eliminación (obligatorio)</label>
                        <textarea id="eliminar_usuario_nota" name="nota" rows="2" maxlength="1000" required></textarea>
                    </div>
                    <button type="submit" class="btn" data-submit>Eliminar usuario</button>
                </form>
            @endif
        </div>

        <div class="card-panel user-security-card">
            <div class="card-head">
                <div>
                    <h2 class="section-title">Seguridad</h2>
                    <p class="card-sub">Acceso y contraseña de la cuenta.</p>
                </div>
                <span class="user-security-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/><path d="M12 14v3"/></svg>
                </span>
            </div>
            <p class="muted user-security-text">Genera una nueva contraseña temporal, se mostrará una sola vez y obliga al usuario a cambiarla en su próximo ingreso.</p>
            @puede('usuarios', 'editar')
                <form method="POST" action="{{ route('usuarios.restablecer-contrasena', $usuario) }}" onsubmit="return confirm('¿Generar una nueva contraseña temporal para este usuario?');">
                    @csrf
                    <button type="submit" class="btn">Generar contraseña temporal</button>
                </form>
            @else
                <p class="muted">No tienes permiso para realizar esta acción.</p>
            @endpuede
        </div>
    </div>

    <div class="card-panel">
        <div class="card-head">
            <div>
                <h2 class="section-title">Permisos por ventana</h2>
                <p class="card-sub">Lo que esté marcado aquí determina el acceso de esta persona.</p>
            </div>
        </div>

        @if($usuario->esProgramador())
            <div class="user-note">
                <span class="user-note-icon" aria-hidden="true">i</span>
                <p>El rol programador tiene todos los permisos por defecto del sistema. Estos permisos no son editables.</p>
            </div>
        @elseif(auth()->id() === $usuario->id)
            <div class="user-note">
                <span class="user-note-icon" aria-hidden="true">i</span>
                <p>No puedes modificar tus propios permisos.</p>
            </div>
        @else
            <form method="POST" action="{{ route('usuarios.permisos', $usuario) }}">
                @csrf
                @method('PUT')
                <div class="check-grid user-perm-grid">
                    @foreach($modulos as $modulo)
                        <div class="module-perms">
                            <div class="perm-module-head">
                                <h3>{{ $modulo->nombre }}</h3>
                                <span class="perm-count">{{ $modulo->permisos->count() }} {{ $modulo->permisos->count() === 1 ? 'acción' : 'acciones' }}</span>
                            </div>
                            <div class="check-row">
                                @foreach($modulo->permisos as $permiso)
                                    <label class="check-pill">
                                        <input type="checkbox" name="permisos[]" value="{{ $permiso->id }}"
                                            @checked(in_array($permiso->id, old('permisos', $permisosUsuarioIds)))>
                                        {{ ucfirst($permiso->accion) }}
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
                @error('permisos')
                    <p class="msg">{{ $message }}</p>
                @enderror
                <div class="user-form-actions">
                    @puede('usuarios', 'editar')
                        <button type="submit" class="btn btn-primary">Guardar permisos</button>
                    @endpuede
                </div>
            </form>
        @endif
    </div>

    <div class="card-panel user-table-panel">
        <div class="user-table-head">
            <div>
                <h2 class="section-title">Sesiones de acceso</h2>
                <p class="card-sub">Ingresos registrados, actividad y cierre de la cuenta.</p>
            </div>
            @if(!$sesiones->isEmpty())
                <span class="user-table-hint">{{ $sesiones->total() }} {{ $sesiones->total() === 1 ? 'sesión' : 'sesiones' }}</span>
            @endif
        </div>

        @if($sesiones->isEmpty())
            <div class="user-empty-state user-empty-inline">
                <span class="user-empty-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
                </span>
                <strong>Sin sesiones registradas</strong>
                <span class="muted">Este usuario todavía no tiene sesiones registradas.</span>
            </div>
        @else
            <div class="table-wrap">
                <table class="user-table user-sessions-table">
                    <thead>
                        <tr>
                            <th>Ingreso</th>
                            <th>Última actividad</th>
                            <th>Salida</th>
                            <th>Duración</th>
                            <th>Cierre</th>
                            <th>IP</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($sesiones as $sesion)
                            <tr>
                                <td>{{ $sesion->ingreso_en?->format('d/m/Y H:i') }}</td>
                                <td>{{ $sesion->ultima_actividad?->format('d/m/Y H:i') }}</td>
                                <td>{{ $sesion->salida_en?->format('d/m/Y H:i') ?? '—' }}</td>
                                <td>{{ $sesion->duracion() }}</td>
                                <td>
                                    @if($sesion->salida_en === null)
                                        <span class="badge-ok">En curso</span>
                                    @else
                                        <span class="user-close-chip">{{ $sesion->etiquetaMotivoSalida() }}</span>
                                    @endif
                                </td>
                                <td class="user-ip">{{ $sesion->ip ?? '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="pagination user-pagination">{{ $sesiones->links() }}</div>
        @endif
    </div>

    <div class="card-panel">
        <div class="card-head">
            <div>
                <h2 class="section-title">Historial de actividad</h2>
                <p class="card-sub">Cambios y acciones registradas sobre esta cuenta.</p>
            </div>
        </div>

        @if($historial->isEmpty())
            <div class="user-empty-state user-empty-inline">
                <span class="user-empty-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M3 12a9 9 0 1 0 3-6.7"/><path d="M3 4v5h5"/><path d="M12 8v4l3 2"/></svg>
                </span>
                <strong>Sin actividad</strong>
                <span class="muted">No hay actividad registrada para este usuario.</span>
            </div>
        @else
            <ul class="history-timeline">
                @foreach($historial as $item)
                    <li>
                        <span class="history-timeline-dot" aria-hidden="true"></span>
                        <div class="history-timeline-body">
                            <div class="history-timeline-top">
                                <strong>{{ str_replace('_', ' ', ucfirst($item->accion)) }}</strong>
                                <span class="history-meta">{{ $item->created_at?->format('d/m/Y H:i') }}</span>
                            </div>
                            <div class="history-meta">
                                @if($item->usuarioQueActua)
                                    Por: {{ $item->usuarioQueActua->nombre }}
                                @endif
                                @if($item->ip)
                                    · IP: {{ $item->ip }}
                                @endif
                            </div>
                            @if(!empty($item->detalle))
                                <pre class="history-detalle">{{ json_encode($item->detalle, JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT) }}</pre>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ul>
            <div class="pagination user-pagination">{{ $historial->links() }}</div>
        @endif
    </div>

    @push('scripts')
    <script>
    (function(){
        var btn = document.querySelector('[data-copy-target]');
        if (btn) {
            btn.addEventListener('click', async function () {
                var id = btn.getAttribute('data-copy-target');
                var el = document.getElementById(id);
                var status = document.getElementById('copy-status');
                if (!el) return;
                try {
                    await navigator.clipboard.writeText(el.textContent.trim());
                    if (status) status.textContent = 'Copiada.';
                } catch (e) {
                    if (status) status.textContent = 'No se pudo copiar automáticamente.';
                }
            });
        }

        var form = document.getElementById('form-usuario');
        var rol = document.getElementById('rol_id');
        var check = document.getElementById('reemplazar_permisos');
        var camposOperador = document.getElementById('campos-operador');
        var camposCliente = document.getElementById('campos-cliente');

        function toggleCamposOperador() {
            if (!rol || !camposOperador) return;
            var opt = rol.options[rol.selectedIndex];
            var esOperador = opt && opt.getAttribute('data-slug') === 'operador';
            var esCliente = opt && opt.getAttribute('data-slug') === 'usuario';
            camposOperador.style.display = esOperador ? '' : 'none';
            if (camposCliente) camposCliente.style.display = esCliente ? '' : 'none';
        }

        if (rol) {
            rol.addEventListener('change', toggleCamposOperador);
            toggleCamposOperador();
        }

        if (form && rol && check) {
            form.addEventListener('submit', function (e) {
                var actual = rol.getAttribute('data-rol-actual');
                if (actual && rol.value !== actual) {
                    var reemplazar = confirm('El rol cambió. ¿Deseas reemplazar los permisos de este usuario por los de partida del nuevo rol?');
                    check.checked = reemplazar;
                }
            });
        }
    })();
    </script>
    @endpush
@endsection
