<?php

use App\Http\Controllers\Api\AuthCiudadanoController;
use App\Http\Controllers\Api\AuthConductorController;
use App\Http\Controllers\Api\CiudadanoController;
use App\Http\Controllers\Api\ConductorController;
use App\Http\Controllers\Api\CoordenadaController;
use App\Http\Controllers\Api\MarcaController;
use App\Http\Middleware\CuentaMovil;
use Illuminate\Support\Facades\Route;

Route::get('/marcas', [MarcaController::class, 'index'])->name('api.marcas.index');
Route::post('/coordenadas', [CoordenadaController::class, 'store'])->name('api.coordenadas.store');

/*
| App móvil del conductor (token de Sanctum: "Authorization: Bearer <token>")
*/
Route::prefix('movil')->name('api.movil.')->group(function () {
    Route::post('/login', [AuthConductorController::class, 'login'])->middleware('throttle:6,1')->name('login');

    Route::middleware(['auth:sanctum', CuentaMovil::class.':conductor'])->group(function () {
        Route::get('/yo', [AuthConductorController::class, 'yo'])->name('yo');
        Route::post('/logout', [AuthConductorController::class, 'logout'])->name('logout');

        Route::get('/programaciones', [ConductorController::class, 'programaciones'])->name('programaciones');
        Route::get('/programacion-hoy', [ConductorController::class, 'programacionDeHoy'])->name('programacion-hoy');

        Route::post('/recorridos/iniciar', [ConductorController::class, 'iniciar'])->name('recorridos.iniciar');
        Route::get('/recorridos', [ConductorController::class, 'historial'])->name('recorridos.historial');
        Route::get('/recorridos/{recorrido}', [ConductorController::class, 'detalle'])->name('recorridos.detalle');
        Route::post('/recorridos/{recorrido}/coordenadas', [ConductorController::class, 'guardarCoordenadas'])->name('recorridos.coordenadas');
        Route::post('/recorridos/{recorrido}/finalizar', [ConductorController::class, 'finalizar'])->name('recorridos.finalizar');
    });

    /*
    | App móvil del ciudadano
    */
    Route::prefix('ciudadano')->name('ciudadano.')->group(function () {
        Route::post('/registro', [AuthCiudadanoController::class, 'registro'])->middleware('throttle:6,1')->name('registro');
        Route::post('/login', [AuthCiudadanoController::class, 'login'])->middleware('throttle:6,1')->name('login');

        // Públicas: se usan al registrarse, antes de tener cuenta
        Route::get('/zonas', [CiudadanoController::class, 'zonas'])->name('zonas');
        Route::get('/zonas/ubicar', [CiudadanoController::class, 'ubicarZona'])->name('zonas.ubicar');

        Route::middleware(['auth:sanctum', CuentaMovil::class.':ciudadano'])->group(function () {
            Route::get('/yo', [AuthCiudadanoController::class, 'yo'])->name('yo');
            Route::put('/zona', [AuthCiudadanoController::class, 'cambiarZona'])->name('zona');
            Route::post('/logout', [AuthCiudadanoController::class, 'logout'])->name('logout');

            Route::get('/programaciones', [CiudadanoController::class, 'programaciones'])->name('programaciones');
            Route::get('/recorridos', [CiudadanoController::class, 'historial'])->name('recorridos.historial');
            Route::get('/recorridos/{recorrido}', [CiudadanoController::class, 'detalle'])->name('recorridos.detalle');
            Route::get('/recorridos/{recorrido}/seguimiento', [CiudadanoController::class, 'seguimiento'])->name('recorridos.seguimiento');
            Route::post('/recorridos/{recorrido}/calificar', [CiudadanoController::class, 'calificar'])->name('recorridos.calificar');
        });
    });
});
