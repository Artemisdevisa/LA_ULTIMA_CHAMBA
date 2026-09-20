<?php

use App\Http\Controllers\Api\MarcaController;
use Illuminate\Support\Facades\Route;

Route::get('/marcas', [MarcaController::class, 'index'])->name('api.marcas.index');
