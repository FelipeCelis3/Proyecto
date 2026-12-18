<?php

namespace App\Http\Controllers\Usuarios;

use App\Http\Controllers\Controller;
use App\Http\Requests\Usuarios\ActualizarPermisosRequest;
use App\Http\Requests\Usuarios\ActualizarUsuarioRequest;
use App\Http\Requests\Usuarios\GuardarUsuarioRequest;
use App\Http\Requests\Usuarios\RestablecerContrasenaUsuarioRequest;
use App\Models\Firma;
use App\Models\RegistroActividad;
use App\Models\Role;
use App\Models\User;
use App\Models\SesionAcceso;
use App\Services\ActividadService;
use App\Services\OrdenOperadorasService;
use App\Services\PermisosService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class UsuariosController extends Controller
{
    public function __construct(
        protected PermisosService $permisosService,
        protected ActividadService $actividadService,
        protected OrdenOperadorasService $ordenOperadoras,
    ) {
    }

    public function index(Request $request): View
    {
        $busqueda = trim((string) $request->query('q', ''));
        $rolId = $request->query('rol_id');

        $usuarios = User::query()
            ->with('rol')
            ->when($busqueda !== '', function ($query) use ($busqueda) {
                $query->where(function ($q) use ($busqueda) {
                    $q->where('nombre', 'like', "%{$busqueda}%")
                      ->orWhere('correo', 'like', "%{$busqueda}%")
                      ->orWhere('cedula', 'like', "%{$busqueda}%");
                });
            })
            ->when($rolId, fn ($q) => $q->where('rol_id', $rolId))
            ->orderBy('nombre')
            ->paginate(15)
            ->withQueryString();

        return view('usuarios.index', [
            'usuarios' => $usuarios,
            'roles' => Role::query()->orderBy('nombre')->get(),
            'busqueda' => $busqueda,
            'rolId' => $rolId,
            'resumen' => [
                'total' => User::query()->count(),
                'activos' => User::query()->where('activo', true)->count(),
                'inactivos' => User::query()->where('activo', false)->count(),
                'operadoras' => User::query()
                    ->whereHas('rol', fn ($q) => $q->where('slug', 'operador'))
                    ->count(),
            ],
        ]);
    }

    public function create(): View
    {
        return view('usuarios.crear', [
            'roles' => Role::query()->orderBy('nombre')->get(),
            'siguienteOrden' => $this->ordenOperadoras->siguienteOrden(),
            'firmasDisponibles' => $this->firmasDisponibles(),
        ]);
    }

    public function store(GuardarUsuarioRequest $request): RedirectResponse
    {
        $actor = $request->user();
        $rol = Role::query()->findOrFail($request->integer('rol_id'));
        $contrasenaTemporal = $this->permisosService->generarContrasenaTemporal();

        $usuario = new User();
        $usuario->nombre = $request->string('nombre')->toString();
        $usuario->cedula = $request->string('cedula')->toString();
        $usuario->correo = $request->string('correo')->toString();
        $usuario->rol_id = $rol->id;
        $usuario->orden = $rol->slug === 'operador'
            ? (int) ($request->input('orden') ?: $this->ordenOperadoras->siguienteOrden())
            : null;
        $usuario->firma_id = $rol->slug === 'usuario' ? $request->integer('firma_id') : null;
        $usuario->correo_acceso = $rol->slug === 'usuario' ? $request->input('correo_acceso') : null;
        $usuario->password = Hash::make($contrasenaTemporal);
        $usuario->activo = true;
        $usuario->debe_cambiar_password = true;
        $usuario->save();

        if ($rol->slug === 'operador') {
            $this->ordenOperadoras->renumerar();
        }

        $this->permisosService->copiarPermisosDeRol($usuario);

        $this->actividadService->registrar($actor->id, 'crear_usuario', $usuario->id, [
            'nombre' => $usuario->nombre,
            'correo' => $usuario->correo,
            'rol' => $rol->slug,
        ], $request);

        return redirect()->route('usuarios.show', $usuario)
            ->with('estado', 'Usuario creado correctamente.')
            ->with('contrasena_temporal', $contrasenaTemporal)
            ->with('contrasena_temporal_mensaje', 'Contraseña temporal generada. Cópiela ahora: se mostrará una sola vez.');
    }

    public function show(Request $request, User $usuario): View
    {
        if (! $request->user()->tienePermiso('usuarios', 'ver')) {
            abort(403, 'No tienes permiso para acceder a esta sección.');
        }

        $usuario->load(['rol', 'permisos.modulo']);
        $modulos = $this->permisosService->modulosConPermisos();
        $roles = Role::query()->orderBy('nombre')->get();
        $historial = RegistroActividad::query()
            ->with(['usuarioQueActua'])
            ->where('usuario_afectado_id', $usuario->id)
            ->orderByDesc('created_at')
            ->paginate(10, ['*'], 'historial');

        $permisosUsuarioIds = $usuario->esProgramador() ? [] : $usuario->permisos->pluck('id')->all();

        $sesiones = SesionAcceso::query()
            ->where('usuario_id', $usuario->id)
            ->orderByDesc('ingreso_en')
            ->orderByDesc('id')
            ->paginate(10, ['*'], 'sesiones')
            ->withQueryString();

        return view('usuarios.editar', [
            'usuario' => $usuario,
            'roles' => $roles,
            'modulos' => $modulos,
            'permisosUsuarioIds' => $permisosUsuarioIds,
            'historial' => $historial,
            'sesiones' => $sesiones,
            'esUltimoProgramadorActivo' => $this->permisosService->esUltimoProgramadorActivo($usuario),
            'firmasDisponibles' => $this->firmasDisponibles($usuario),
        ]);
    }

    private function firmasDisponibles(?User $usuario = null): \Illuminate\Support\Collection
    {
        return Firma::query()
            ->where('activa', true)
            ->where(function ($q) use ($usuario) {
                $q->whereDoesntHave('cuentaCliente');
                if ($usuario?->firma_id) {
                    $q->orWhere('id', $usuario->firma_id);
                }
            })
            ->orderBy('nombre')
            ->get(['id', 'nombre']);
    }

    public function papelera(): View
    {
        $usuarios = User::onlyTrashed()
            ->with(['rol:id,nombre,slug', 'eliminadoPor:id,nombre'])
            ->orderByDesc('deleted_at')
            ->paginate(20);

        return view('usuarios.papelera', ['usuarios' => $usuarios]);
    }

    public function eliminar(Request $request, User $usuario): RedirectResponse
    {
        $request->validate([
            'nota' => ['required', 'string', 'max:1000'],
        ], [
            'nota.required' => 'La nota es obligatoria para eliminar un usuario.',
        ]);

        $actor = $request->user();

        if ($actor->id === $usuario->id) {
            return back()->withErrors(['nota' => 'No puedes eliminarte a ti mismo.']);
        }

        if ($this->permisosService->esUltimoProgramadorActivo($usuario)) {
            return back()->withErrors(['nota' => 'No se puede eliminar al último programador activo.']);
        }

        $nota = (string) $request->input('nota');
        $usuario->eliminado_por_id = $actor->id;
        $usuario->motivo_eliminacion = $nota;
        $usuario->save();
        $usuario->delete();

        $this->actividadService->registrar($actor->id, 'eliminar_usuario', $usuario->id, [
            'correo' => $usuario->correo,
            'nota' => $nota,
        ], $request);

        return redirect()->route('usuarios.index')->with('estado', 'El usuario se movió a la papelera.');
    }

    public function restaurar(Request $request, int $usuario): RedirectResponse
    {
        $request->validate([
            'nota' => ['required', 'string', 'max:1000'],
        ], [
            'nota.required' => 'La nota es obligatoria para restaurar un usuario.',
        ]);

        $actor = $request->user();
        $registro = User::onlyTrashed()->whereKey($usuario)->firstOrFail();

        $registro->restore();
        $registro->eliminado_por_id = null;
        $registro->motivo_eliminacion = null;
        $registro->save();

        $this->actividadService->registrar($actor->id, 'restaurar_usuario', $registro->id, [
            'correo' => $registro->correo,
            'nota' => (string) $request->input('nota'),
        ], $request);

        return redirect()->route('usuarios.show', $registro)->with('estado', 'El usuario se restauró correctamente.');
    }

    public function update(ActualizarUsuarioRequest $request, User $usuario): RedirectResponse
    {
        $actor = $request->user();

        if ($actor->id === $usuario->id) {
            if ((int) $request->input('rol_id') !== (int) $usuario->rol_id) {
                return back()->withErrors(['rol_id' => 'No puedes cambiar tu propio rol.'])->withInput();
            }
            if (! $request->boolean('activo')) {
                return back()->withErrors(['activo' => 'No puedes desactivarte a ti mismo.'])->withInput();
            }
        }

        $rolNuevo = Role::query()->findOrFail($request->integer('rol_id'));
        $rolAnterior = $usuario->rol;

        $ultimoProgramador = $this->permisosService->esUltimoProgramadorActivo($usuario);
        if ($ultimoProgramador) {
            if (! $request->boolean('activo')) {
                return back()->withErrors(['activo' => 'No se puede desactivar al último programador activo.'])->withInput();
            }
            if ($rolNuevo->slug !== 'programador') {
                return back()->withErrors(['rol_id' => 'No se puede quitar el rol al último programador activo.'])->withInput();
            }
        }

        $cambios = [];
        if ($usuario->nombre !== $request->string('nombre')->toString()) {
            $cambios['nombre'] = ['de' => $usuario->nombre, 'a' => $request->string('nombre')->toString()];
        }
        if ((string) $usuario->cedula !== $request->string('cedula')->toString()) {
            $cambios['cedula'] = ['de' => $usuario->cedula, 'a' => $request->string('cedula')->toString()];
        }
        if ($usuario->correo !== $request->string('correo')->toString()) {
            $cambios['correo'] = ['de' => $usuario->correo, 'a' => $request->string('correo')->toString()];
        }
        if ((int) $usuario->rol_id !== (int) $rolNuevo->id) {
            $cambios['rol'] = ['de' => $rolAnterior?->slug, 'a' => $rolNuevo->slug];
        }
        if ((bool) $usuario->activo !== $request->boolean('activo')) {
            $cambios['activo'] = ['de' => $usuario->activo, 'a' => $request->boolean('activo')];
        }

        $esClienteNuevo = $rolNuevo->slug === 'usuario';
        $firmaNueva = $esClienteNuevo ? $request->integer('firma_id') : null;
        $correoAccesoNuevo = $esClienteNuevo ? $request->input('correo_acceso') : null;
        if ((int) $usuario->firma_id !== (int) $firmaNueva) {
            $cambios['firma_id'] = ['de' => $usuario->firma_id, 'a' => $firmaNueva];
        }
        if ((string) $usuario->correo_acceso !== (string) $correoAccesoNuevo) {
            $cambios['correo_acceso'] = ['de' => $usuario->correo_acceso, 'a' => $correoAccesoNuevo];
        }

        $usuario->nombre = $request->string('nombre')->toString();
        $usuario->cedula = $request->string('cedula')->toString();
        $usuario->correo = $request->string('correo')->toString();
        $usuario->rol_id = $rolNuevo->id;
        $usuario->activo = $request->boolean('activo');
        $usuario->firma_id = $firmaNueva;
        $usuario->correo_acceso = $correoAccesoNuevo;

        if ($rolNuevo->slug === 'operador') {
            $usuario->orden = (int) ($request->input('orden') ?: ($usuario->orden ?: $this->ordenOperadoras->siguienteOrden()));
        } else {
            $usuario->orden = null;
        }

        $usuario->save();

        if ($rolNuevo->slug === 'operador' || $rolAnterior?->slug === 'operador') {
            $this->ordenOperadoras->renumerar();
        }

        if ((int) ($rolAnterior?->id ?? 0) !== (int) $rolNuevo->id) {
            $this->actividadService->registrar($actor->id, 'cambio_rol', $usuario->id, [
                'de' => $rolAnterior?->slug,
                'a' => $rolNuevo->slug,
            ], $request);

            if ($request->boolean('reemplazar_permisos')) {
                $this->permisosService->reemplazarPermisosPorRol($usuario, $rolNuevo);
                $this->actividadService->registrar($actor->id, 'cambio_permisos', $usuario->id, [
                    'motivo' => 'reemplazo_por_rol',
                    'rol' => $rolNuevo->slug,
                ], $request);
            }

            if ($rolNuevo->slug === 'programador') {
                $usuario->permisos()->sync([]);
                $usuario->limpiarCachePermisos();
            }
        }

        if (isset($cambios['activo'])) {
            $this->actividadService->registrar($actor->id, $usuario->activo ? 'activar_usuario' : 'desactivar_usuario', $usuario->id, $cambios['activo'], $request);
        }

        if (! empty($cambios)) {
            $this->actividadService->registrar($actor->id, 'editar_usuario', $usuario->id, $cambios, $request);
        }

        return redirect()->route('usuarios.show', $usuario)->with('estado', 'Usuario actualizado correctamente.');
    }

    public function permisos(ActualizarPermisosRequest $request, User $usuario): RedirectResponse
    {
        $actor = $request->user();

        if ($actor->id === $usuario->id) {
            return back()->withErrors(['permisos' => 'No puedes modificar tus propios permisos.']);
        }

        if ($usuario->esProgramador()) {
            return back()->withErrors(['permisos' => 'Los permisos del rol programador no son editables.']);
        }

        $seleccionados = $request->input('permisos', []);
        $permitidos = $this->permisosService->filtrarPermisosAsignables($usuario, $seleccionados);

        $usuario->permisos()->sync($permitidos);
        $usuario->limpiarCachePermisos();

        $this->actividadService->registrar($actor->id, 'cambio_permisos', $usuario->id, [
            'permisos_ids' => array_values($permitidos),
        ], $request);

        return redirect()->route('usuarios.show', $usuario)->with('estado', 'Permisos actualizados correctamente.');
    }

    public function restablecerContrasena(RestablecerContrasenaUsuarioRequest $request, User $usuario): RedirectResponse
    {
        $actor = $request->user();
        $contrasenaTemporal = $this->permisosService->generarContrasenaTemporal();

        $usuario->forceFill([
            'password' => Hash::make($contrasenaTemporal),
            'debe_cambiar_password' => true,
        ])->save();

        $this->actividadService->registrar($actor->id, 'restablecer_contrasena', $usuario->id, null, $request);

        return redirect()->route('usuarios.show', $usuario)
            ->with('estado', 'Contraseña restablecida correctamente.')
            ->with('contrasena_temporal', $contrasenaTemporal)
            ->with('contrasena_temporal_mensaje', 'Nueva contraseña temporal generada. Cópiela ahora: se mostrará una sola vez.');
    }
}
