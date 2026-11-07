<?php

use App\Http\Controllers\Api\AuthConductorController;
use App\Http\Controllers\Api\ConductorController;
use App\Http\Controllers\Api\CoordenadaController;
use App\Http\Controllers\Api\MarcaController;
use Illuminate\Support\Facades\Route;

Route::get('/marcas', [MarcaController::class, 'index'])->name('api.marcas.index');
Route::post('/coordenadas', [CoordenadaController::class, 'store'])->name('api.coordenadas.store');

/*
| App móvil del conductor (token de Sanctum: "Authorization: Bearer <token>")
*/
Route::prefix('movil')->name('api.movil.')->group(function () {
    Route::post('/login', [AuthConductorController::class, 'login'])->middleware('throttle:6,1')->name('login');

    Route::middleware('auth:sanctum')->group(function () {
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
});
