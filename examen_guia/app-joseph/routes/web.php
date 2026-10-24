<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\CategoriaController;
use App\Http\Controllers\ProductoController;
use App\Http\Controllers\PhotoController;
use App\Http\Controllers\VentaController;

Route::get('/home', function () {
    return view('home');
})->middleware('auth');

Route::middleware([
    'auth:sanctum',
    config('jetstream.auth_session'),
    'verified',
])->group(function () {
    Route::get('/dashboard', function () {
        return view('dashboard');
    })->name('dashboard');
});

// Categorías
Route::get('/categorias', [CategoriaController::class, 'index'])->name('categorias.index')->middleware('auth');
Route::get('/categorias/{categoria}', [CategoriaController::class, 'show'])->name('categorias.show')->middleware('auth');
Route::post('/categorias', [CategoriaController::class, 'store'])->name('categorias.store')->middleware('auth');
Route::put('/categorias/{categoria}', [CategoriaController::class, 'update'])->name('categorias.update')->middleware('auth');
Route::delete('/categorias/{categoria}', [CategoriaController::class, 'destroy'])->name('categorias.destroy')->middleware('auth');

// Productos
Route::get('/productos', [ProductoController::class, 'index'])->name('productos.index')->middleware('auth');
Route::get('/productos/{producto}', [ProductoController::class, 'show'])->name('productos.show')->middleware('auth');
Route::post('/productos', [ProductoController::class, 'store'])->name('productos.store')->middleware('auth');
Route::put('/productos/{producto}', [ProductoController::class, 'update'])->name('productos.update')->middleware('auth');
Route::delete('/productos/{producto}', [ProductoController::class, 'destroy'])->name('productos.destroy')->middleware('auth');

// Fotos
Route::get('/productos/{producto}/fotos', [PhotoController::class, 'index'])->name('fotos.index')->middleware('auth');
Route::post('/productos/{producto}/fotos', [PhotoController::class, 'store'])->name('fotos.store')->middleware('auth');
Route::put('/fotos/{photo}/perfil', [PhotoController::class, 'perfil'])->name('fotos.perfil')->middleware('auth');
Route::delete('/fotos/{photo}', [PhotoController::class, 'destroy'])->name('fotos.destroy')->middleware('auth');

// Ventas
Route::get('/ventas', [VentaController::class, 'index'])->name('ventas.index')->middleware('auth');
Route::get('/ventas/nueva', [VentaController::class, 'create'])->name('ventas.create')->middleware('auth');
Route::post('/ventas', [VentaController::class, 'store'])->name('ventas.store')->middleware('auth');
Route::get('/ventas/{venta}', [VentaController::class, 'show'])->name('ventas.show')->middleware('auth');
Route::delete('/ventas/{venta}', [VentaController::class, 'destroy'])->name('ventas.destroy')->middleware('auth');
Route::patch('/ventas/{venta}/anular', [VentaController::class, 'anular'])->name('ventas.anular')->middleware('auth');
Route::post('/ventas/{venta}/detalle', [VentaController::class, 'agregarDetalle'])->name('ventas.detalle.store')->middleware('auth');
Route::delete('/ventas/detalle/{detalle}', [VentaController::class, 'quitarDetalle'])->name('ventas.detalle.destroy')->middleware('auth');