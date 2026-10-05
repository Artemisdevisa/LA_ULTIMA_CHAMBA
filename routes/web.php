<?php

use App\Http\Controllers\AsistenciaController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ColorVehiculoController;
use App\Http\Controllers\ContratoController;
use App\Http\Controllers\DepartamentoController;
use App\Http\Controllers\DistritoController;
use App\Http\Controllers\FuncionController;
use App\Http\Controllers\ImagenVehiculoController;
use App\Http\Controllers\MarcaController;
use App\Http\Controllers\ModeloController;
use App\Http\Controllers\PersonalController;
use App\Http\Controllers\ProgramacionController;
use App\Http\Controllers\ProvinciaController;
use App\Http\Controllers\RecorridoController;
use App\Http\Controllers\RolController;
use App\Http\Controllers\TipoVehiculoController;
use App\Http\Controllers\TurnoController;
use App\Http\Controllers\UsuarioController;
use App\Http\Controllers\VacacionController;
use App\Http\Controllers\VehiculoController;
use App\Http\Controllers\ZonaController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'InicioRsu')->name('inicio');

Route::view('/login', 'Login')->name('login');
Route::post('/login', [AuthController::class, 'store'])->name('login.store');
Route::post('/logout', [AuthController::class, 'destroy'])->name('logout');

Route::prefix('panel')->name('panel.')->group(function () {
    Route::view('/', 'PanelAdministracion')->name('dashboard');

    Route::prefix('vehiculos')->name('vehiculos.')->group(function () {
        Route::view('/', 'panel.vehiculos.Index')->name('index');
        Route::get('/listado', [VehiculoController::class, 'index'])->name('listado');
        Route::post('/listado', [VehiculoController::class, 'store'])->name('listado.store');
        Route::put('/listado/{vehiculo}', [VehiculoController::class, 'update'])->name('listado.update');
        Route::delete('/listado/{vehiculo}', [VehiculoController::class, 'destroy'])->name('listado.destroy');
        Route::patch('/listado/{vehiculo}/estado', [VehiculoController::class, 'cambiarEstado'])->name('listado.estado');

        Route::post('/listado/{vehiculo}/imagenes', [ImagenVehiculoController::class, 'store'])->name('listado.imagenes.store');
        Route::patch('/imagenes/{imagen}/principal', [ImagenVehiculoController::class, 'principal'])->name('imagenes.principal');
        Route::delete('/imagenes/{imagen}', [ImagenVehiculoController::class, 'destroy'])->name('imagenes.destroy');
        Route::get('/marcas', [MarcaController::class, 'index'])->name('marcas');
        Route::post('/marcas', [MarcaController::class, 'store'])->name('marcas.store');
        Route::put('/marcas/{marca}', [MarcaController::class, 'update'])->name('marcas.update');
        Route::delete('/marcas/{marca}', [MarcaController::class, 'destroy'])->name('marcas.destroy');
        Route::patch('/marcas/{marca}/estado', [MarcaController::class, 'cambiarEstado'])->name('marcas.estado');

        Route::get('/modelos', [ModeloController::class, 'index'])->name('modelos');
        Route::post('/modelos', [ModeloController::class, 'store'])->name('modelos.store');
        Route::put('/modelos/{modelo}', [ModeloController::class, 'update'])->name('modelos.update');
        Route::delete('/modelos/{modelo}', [ModeloController::class, 'destroy'])->name('modelos.destroy');

        Route::get('/colores', [ColorVehiculoController::class, 'index'])->name('colores');
        Route::post('/colores', [ColorVehiculoController::class, 'store'])->name('colores.store');
        Route::put('/colores/{color}', [ColorVehiculoController::class, 'update'])->name('colores.update');
        Route::delete('/colores/{color}', [ColorVehiculoController::class, 'destroy'])->name('colores.destroy');

        //
        Route::get('/tipos', [TipoVehiculoController::class, 'index'])->name('tipos');
        Route::post('/tipos', [TipoVehiculoController::class, 'store'])->name('tipos.store');
        Route::put('/tipos/{tipo}', [TipoVehiculoController::class, 'update'])->name('tipos.update');
        Route::delete('/tipos/{tipo}', [TipoVehiculoController::class, 'destroy'])->name('tipos.destroy');
        Route::patch('/tipos/{tipo}/estado', [TipoVehiculoController::class, 'cambiarEstado'])->name('tipos.estado');
    });

    Route::prefix('personal')->name('personal.')->group(function () {
        Route::view('/', 'panel.personal.Index')->name('index');

        Route::resource('listado', PersonalController::class)
            ->only(['index', 'store', 'update', 'destroy'])
            ->parameters(['listado' => 'personal']);
        Route::patch('/listado/{personal}/estado', [PersonalController::class, 'cambiarEstado'])->name('listado.estado');

        Route::resource('funciones', FuncionController::class)
            ->only(['index', 'store', 'update', 'destroy'])
            ->parameters(['funciones' => 'funcion']);
        Route::patch('/funciones/{funcion}/estado', [FuncionController::class, 'cambiarEstado'])->name('funciones.estado');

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

    Route::prefix('zonas-servicio')->name('zonas-servicio.')->group(function () {
        Route::resource('listado', ZonaController::class)
            ->only(['index', 'store', 'update', 'destroy'])
            ->parameters(['listado' => 'zona']);
        Route::patch('/listado/{zona}/estado', [ZonaController::class, 'cambiarEstado'])->name('listado.estado');
    });

    Route::get('/programaciones/datos-zona/{zona}', [ProgramacionController::class, 'getDatosPorZona'])
        ->middleware('auth')
        ->name('programaciones.datos-zona');
    Route::post('/programaciones/actualizacion-masiva', [ProgramacionController::class, 'actualizacionMasiva'])
        ->middleware('auth')
        ->name('programaciones.actualizacion-masiva');
    Route::resource('programaciones', ProgramacionController::class)
        ->middleware('auth')
        ->parameters(['programaciones' => 'programacion']);
    Route::get('/programacion', fn () => redirect()->route('panel.programaciones.index'))->name('programacion');

    Route::resource('turnos', TurnoController::class)
        ->parameters(['turnos' => 'turno']);

    Route::resource('recorridos', RecorridoController::class)
        ->middleware('auth')
        ->parameters(['recorridos' => 'recorrido']);
    Route::get('/recorrido', fn () => redirect()->route('panel.recorridos.index'))->name('recorridos');

    Route::prefix('usuarios-roles')->name('usuarios-roles.')->group(function () {
        Route::view('/', 'panel.usuariosRoles.Index')->name('index');

        Route::resource('roles', RolController::class)
            ->only(['index', 'store', 'update', 'destroy'])
            ->parameters(['roles' => 'rol']);
        Route::patch('roles/{rol}/estado', [RolController::class, 'cambiarEstado'])->name('roles.estado');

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
