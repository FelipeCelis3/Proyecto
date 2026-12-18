<?php

use App\Http\Controllers\Api\FirmasRadicacionController;
use App\Http\Controllers\Api\RecepcionRadicacionController;
use Illuminate\Support\Facades\Route;

Route::post('/radicaciones/recepcion', [RecepcionRadicacionController::class, 'store'])
    ->middleware(['throttle:radicaciones-recepcion', 'firma.radicacion'])
    ->name('api.radicaciones.recepcion');

// Ruta pública de firmas eliminada (ya no se expone).
