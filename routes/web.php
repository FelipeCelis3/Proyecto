<?php

use App\Http\Controllers\Auth\CambioPasswordController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Festivos\FestivosController;
use App\Http\Controllers\Firmas\FirmasController;
use App\Http\Controllers\GestionRadicaciones\GestionRadicacionesController;
use App\Http\Controllers\HistorialAccesos\HistorialAccesosController;
use App\Http\Controllers\InicioController;
use App\Http\Controllers\MisCasos\MisCasosController;
use App\Http\Controllers\RadicacionPublicaController;
use App\Http\Controllers\Radicaciones\ArchivoRadicacionController;
use App\Http\Controllers\Radicaciones\EtapaDocumentoController;
use App\Http\Controllers\Radicaciones\RadicacionUsuarioController;
use App\Http\Controllers\Usuarios\UsuariosController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');
});

Route::get('/radicaciones/{radicacion}/documentos-proceso', [RadicacionUsuarioController::class, 'documentosProceso'])
    ->name('radicaciones.documentos_proceso');
Route::post('/radicaciones/{radicacion}/documentos-proceso/clave', [RadicacionUsuarioController::class, 'desbloquearDocumentos'])
    ->middleware('throttle:5,1')->name('radicaciones.documentos_proceso.clave');
Route::get('/radicaciones/{radicacion}/etapas/{documento}/descargar', [EtapaDocumentoController::class, 'usuario'])
    ->name('radicaciones.documentos.descargar');

Route::middleware(['auth', 'usuario.activo', 'password.cambio'])->group(function () {
    Route::get('/radicacion', [RadicacionPublicaController::class, 'create'])->name('radicacion.publica.create');
    Route::post('/radicacion', [RadicacionPublicaController::class, 'store'])->name('radicacion.publica.store');
    Route::get('/cambiar-password', [CambioPasswordController::class, 'edit'])->name('password.cambio.form');
    Route::post('/cambiar-password', [CambioPasswordController::class, 'update'])->name('password.cambio.actualizar');

    Route::get('/inicio', [InicioController::class, 'index'])->name('inicio');



    Route::middleware('permiso:radicaciones,ver')->group(function () {
        Route::get('/radicaciones', [RadicacionUsuarioController::class, 'index'])->name('radicaciones.index');
        Route::get('/radicaciones/{radicacion}', [RadicacionUsuarioController::class, 'show'])->name('radicaciones.show');
        Route::get('/radicaciones/{radicacion}/archivos/{archivo}', [ArchivoRadicacionController::class, 'usuario'])
            ->name('radicaciones.archivos.descargar');
    });

    Route::prefix('gestion/radicaciones')->name('gestion_radicaciones.')->group(function () {
        Route::get('/', [GestionRadicacionesController::class, 'index'])
            ->middleware('permiso:gestion_radicaciones,ver')->name('index');
        Route::get('/papelera', [GestionRadicacionesController::class, 'papelera'])
            ->middleware(['solo.programador', 'permiso:gestion_radicaciones,ver'])->name('papelera');
        Route::get('/{radicacion}', [GestionRadicacionesController::class, 'show'])
            ->middleware('permiso:gestion_radicaciones,ver')->name('show');
        Route::get('/{radicacion}/archivos/{archivo}', [ArchivoRadicacionController::class, 'gestion'])
            ->middleware('permiso:gestion_radicaciones,ver')->name('archivos.descargar');
        Route::get('/{radicacion}/documentos/{documento}', [EtapaDocumentoController::class, 'gestion'])
            ->middleware('permiso:gestion_radicaciones,ver')->name('documentos.descargar');
        Route::post('/{radicacion}/etapas/{etapa}/documento', [GestionRadicacionesController::class, 'subirDocumento'])
            ->middleware('permiso:gestion_radicaciones,editar')->name('etapas.documento');
        Route::post('/{radicacion}/revisar', [GestionRadicacionesController::class, 'marcarRevisada'])
            ->middleware('permiso:gestion_radicaciones,editar')->name('revisar');
        Route::post('/{radicacion}/movimientos', [GestionRadicacionesController::class, 'storeMovimiento'])
            ->middleware('permiso:gestion_radicaciones,crear')->name('movimientos');
        Route::put('/{radicacion}', [GestionRadicacionesController::class, 'update'])
            ->middleware('permiso:gestion_radicaciones,editar')->name('update');
        Route::post('/{radicacion}/asignar', [GestionRadicacionesController::class, 'asignar'])
            ->middleware('permiso:gestion_radicaciones,editar')->name('asignar');
        Route::post('/asignar-lote', [GestionRadicacionesController::class, 'asignarLote'])
            ->middleware('permiso:gestion_radicaciones,editar')->name('asignar_lote');

        Route::post('/papelera/{radicacion}/restaurar', [GestionRadicacionesController::class, 'restaurar'])
            ->middleware(['solo.programador', 'permiso:gestion_radicaciones,editar'])->name('papelera.restaurar');
        Route::post('/{radicacion}/eliminar', [GestionRadicacionesController::class, 'eliminar'])
            ->middleware(['solo.programador', 'permiso:gestion_radicaciones,editar'])->name('eliminar');
        Route::post('/{radicacion}/avanzar', [GestionRadicacionesController::class, 'avanzarEtapa'])
            ->middleware(['solo.programador', 'permiso:gestion_radicaciones,editar'])->name('etapas.avanzar');
        Route::post('/{radicacion}/volver-etapa', [GestionRadicacionesController::class, 'volverEtapa'])
            ->middleware(['solo.programador', 'permiso:gestion_radicaciones,editar'])->name('etapas.volver');
        Route::post('/{radicacion}/documentos/{documento}/quitar', [GestionRadicacionesController::class, 'quitarDocumento'])
            ->middleware(['solo.programador', 'permiso:gestion_radicaciones,editar'])->name('documentos.quitar');
        Route::post('/{radicacion}/archivos/{archivo}/quitar', [GestionRadicacionesController::class, 'quitarArchivo'])
            ->middleware(['solo.programador', 'permiso:gestion_radicaciones,editar'])->name('archivos.quitar');
        Route::post('/{radicacion}/clave-documentos', [GestionRadicacionesController::class, 'generarClaveDocumentos'])
            ->middleware('permiso:gestion_radicaciones,editar')->name('clave_documentos.generar');
        Route::post('/{radicacion}/clave-documentos/quitar', [GestionRadicacionesController::class, 'quitarClaveDocumentos'])
            ->middleware('permiso:gestion_radicaciones,editar')->name('clave_documentos.quitar');
    });

    Route::prefix('mis-casos')->name('mis_casos.')->group(function () {
        Route::get('/', [MisCasosController::class, 'index'])
            ->middleware('permiso:mis_casos,ver')->name('index');
        Route::get('/{radicacion}', [MisCasosController::class, 'show'])
            ->middleware('permiso:mis_casos,ver')->name('show');
        Route::get('/{radicacion}/archivos/{archivo}', [ArchivoRadicacionController::class, 'misCasos'])
            ->middleware('permiso:mis_casos,ver')->name('archivos.descargar');
        Route::get('/{radicacion}/documentos/{documento}', [EtapaDocumentoController::class, 'misCasos'])
            ->middleware('permiso:mis_casos,ver')->name('documentos.descargar');
        Route::post('/{radicacion}/etapas/{etapa}/documento', [MisCasosController::class, 'subirDocumento'])
            ->middleware('permiso:mis_casos,editar')->name('etapas.documento');
    });

    Route::prefix('usuarios')->name('usuarios.')->group(function () {
        Route::get('/', [UsuariosController::class, 'index'])->middleware('permiso:usuarios,ver')->name('index');
        Route::get('/crear', [UsuariosController::class, 'create'])->middleware('permiso:usuarios,crear')->name('create');
        Route::post('/', [UsuariosController::class, 'store'])->middleware('permiso:usuarios,crear')->name('store');
        Route::get('/papelera', [UsuariosController::class, 'papelera'])->middleware(['solo.programador', 'permiso:usuarios,ver'])->name('papelera');
        Route::post('/papelera/{usuario}/restaurar', [UsuariosController::class, 'restaurar'])->middleware(['solo.programador', 'permiso:usuarios,editar'])->name('restaurar');
        Route::post('/{usuario}/eliminar', [UsuariosController::class, 'eliminar'])->middleware(['solo.programador', 'permiso:usuarios,editar'])->name('eliminar');
        Route::get('/{usuario}', [UsuariosController::class, 'show'])->middleware('permiso:usuarios,ver')->name('show');
        Route::put('/{usuario}', [UsuariosController::class, 'update'])->middleware('permiso:usuarios,editar')->name('update');
        Route::put('/{usuario}/permisos', [UsuariosController::class, 'permisos'])->middleware('permiso:usuarios,editar')->name('permisos');
        Route::post('/{usuario}/restablecer-contrasena', [UsuariosController::class, 'restablecerContrasena'])->middleware('permiso:usuarios,editar')->name('restablecer-contrasena');
    });

    Route::prefix('firmas')->name('firmas.')->group(function () {
        Route::get('/', [FirmasController::class, 'index'])->middleware('permiso:firmas,ver')->name('index');
        Route::get('/crear', [FirmasController::class, 'create'])->middleware('permiso:firmas,crear')->name('create');
        Route::post('/', [FirmasController::class, 'store'])->middleware('permiso:firmas,crear')->name('store');
        Route::get('/{firma}/editar', [FirmasController::class, 'edit'])->middleware('permiso:firmas,ver')->name('edit');
        Route::put('/{firma}', [FirmasController::class, 'update'])->middleware('permiso:firmas,editar')->name('update');
        Route::post('/{firma}/desactivar', [FirmasController::class, 'desactivar'])->middleware('permiso:firmas,editar')->name('desactivar');
    });

    Route::prefix('festivos')->name('festivos.')->middleware('solo.programador')->group(function () {
        Route::get('/', [FestivosController::class, 'index'])->name('index');
        Route::get('/generar', [FestivosController::class, 'previsualizar'])->name('previsualizar');
        Route::post('/generar', [FestivosController::class, 'guardar'])->name('guardar');
    });

    Route::prefix('historial_accesos')->name('historial_accesos.')->group(function () {
        Route::get('/', [HistorialAccesosController::class, 'index'])
            ->middleware('permiso:historial_accesos,ver')->name('index');
    });
});

Route::post('/logout', [LoginController::class, 'destroy'])->middleware(['auth', 'usuario.activo'])->name('logout');
