<?php

use App\Http\Controllers\AsistenciaController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ContratoController;
use App\Http\Controllers\DepartamentoController;
use App\Http\Controllers\DistritoController;
use App\Http\Controllers\FuncionController;
use App\Http\Controllers\PersonalController;
use App\Http\Controllers\ProvinciaController;
use App\Http\Controllers\RolController;
use App\Http\Controllers\UsuarioController;
use App\Http\Controllers\VacacionController;
use App\Http\Controllers\VehiculoController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'InicioRsu')->name('inicio');

Route::view('/login', 'Login')->name('login');
Route::post('/login', [AuthController::class, 'store'])->name('login.store');
Route::post('/logout', [AuthController::class, 'destroy'])->name('logout');

// TODO: reactivar ->middleware('auth') cuando el equipo esté listo (rompe las pruebas de todos los módulos si no autentican un usuario antes).
Route::prefix('panel')->name('panel.')->group(function () {
    Route::view('/', 'PanelAdministracion')->name('dashboard');

    Route::prefix('vehiculos')->name('vehiculos.')->group(function () {
        Route::view('/', 'panel.vehiculos.Index')->name('index');
        Route::get('/listado', [VehiculoController::class, 'index'])->name('listado');
        Route::post('/listado', [VehiculoController::class, 'store'])->name('listado.store');
        Route::put('/listado/{vehiculo}', [VehiculoController::class, 'update'])->name('listado.update');
        Route::delete('/listado/{vehiculo}', [VehiculoController::class, 'destroy'])->name('listado.destroy');
        Route::view('/marcas', 'panel.vehiculos.Marcas')->name('marcas');
        Route::view('/modelos', 'panel.vehiculos.Modelos')->name('modelos');
        Route::view('/colores', 'panel.vehiculos.Colores')->name('colores');
        Route::view('/tipos', 'panel.vehiculos.Tipos')->name('tipos');
    });

    Route::prefix('personal')->name('personal.')->group(function () {
        Route::view('/', 'panel.personal.Index')->name('index');

        Route::resource('listado', PersonalController::class)
            ->only(['index', 'store', 'update', 'destroy'])
            ->parameters(['listado' => 'personal']);

        Route::resource('funciones', FuncionController::class)
            ->only(['index', 'store', 'update', 'destroy'])
            ->parameters(['funciones' => 'funcion']);

        Route::resource('contratos', ContratoController::class)
            ->only(['index', 'store', 'update', 'destroy'])
            ->parameters(['contratos' => 'contrato']);

        Route::resource('vacaciones', VacacionController::class)
            ->only(['index', 'store', 'update', 'destroy'])
            ->parameters(['vacaciones' => 'vacacion']);

        Route::resource('asistencias', AsistenciaController::class)
            ->only(['index', 'store', 'update', 'destroy'])
            ->parameters(['asistencias' => 'asistencia']);
    });

    Route::prefix('zonas')->name('zonas.')->group(function () {
        Route::view('/', 'panel.zonas.Index')->name('index');

        Route::resource('departamentos', DepartamentoController::class)
            ->only(['index', 'store', 'update', 'destroy'])
            ->parameters(['departamentos' => 'departamento']);

        Route::resource('provincias', ProvinciaController::class)
            ->only(['index', 'store', 'update', 'destroy'])
            ->parameters(['provincias' => 'provincia']);

        Route::resource('distritos', DistritoController::class)
            ->only(['index', 'store', 'update', 'destroy'])
            ->parameters(['distritos' => 'distrito']);
    });

    Route::view('/programacion', 'panel.EnConstruccion', [
        'modulo' => 'Programación',
        'descripcion' => 'Programación de la recolección',
    ])->name('programacion');

    Route::view('/turnos', 'panel.EnConstruccion', [
        'modulo' => 'Turnos',
        'descripcion' => 'Turnos de trabajo del personal',
    ])->name('turnos');

    Route::view('/recorridos', 'panel.EnConstruccion', [
        'modulo' => 'Recorridos',
        'descripcion' => 'Recorridos de las unidades',
    ])->name('recorridos');

    Route::prefix('usuarios-roles')->name('usuarios-roles.')->group(function () {
        Route::view('/', 'panel.usuariosRoles.Index')->name('index');

        Route::resource('roles', RolController::class)
            ->only(['index', 'store', 'update', 'destroy'])
            ->parameters(['roles' => 'rol']);

        Route::get('usuarios', [UsuarioController::class, 'index'])->name('usuarios.index');
        Route::post('usuarios', [UsuarioController::class, 'store'])->name('usuarios.store');
        Route::put('usuarios/{usuario}', [UsuarioController::class, 'actualizarDatos'])->name('usuarios.update');
        Route::patch('usuarios/{usuario}/estado', [UsuarioController::class, 'alternarEstado'])->name('usuarios.estado');

        Route::put('usuarios/{usuario}/roles', [UsuarioController::class, 'actualizarRoles'])->name('usuarios.roles.update');
    });

    Route::view('/resenas', 'panel.EnConstruccion', [
        'modulo' => 'Reseñas',
        'descripcion' => 'Calificaciones de los vecinos',
    ])->name('resenas');

    Route::view('/reportes', 'panel.EnConstruccion', [
        'modulo' => 'Reportes',
        'descripcion' => 'Reportes e indicadores del servicio',
    ])->name('reportes');
});
