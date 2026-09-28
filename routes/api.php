<?php

use App\Http\Controllers\Api\CoordenadaController;
use App\Http\Controllers\Api\MarcaController;
use Illuminate\Support\Facades\Route;

Route::get('/marcas', [MarcaController::class, 'index'])->name('api.marcas.index');
Route::post('/coordenadas', [CoordenadaController::class, 'store'])->name('api.coordenadas.store');
