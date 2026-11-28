<?php

use App\Http\Controllers\AsistenciaController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CambioController;
use App\Http\Controllers\ColorVehiculoController;
use App\Http\Controllers\ContratoController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DepartamentoController;
use App\Http\Controllers\DiaMantenimientoController;
use App\Http\Controllers\DistritoController;
use App\Http\Controllers\FeriadoController;
use App\Http\Controllers\FuncionController;
use App\Http\Controllers\GrupoPersonalController;
use App\Http\Controllers\HorarioMantenimientoController;
use App\Http\Controllers\ImagenVehiculoController;
use App\Http\Controllers\MantenimientoController;
use App\Http\Controllers\MarcaController;
use App\Http\Controllers\ModeloController;
use App\Http\Controllers\MotivoCambioController;
use App\Http\Controllers\PermisoController;
use App\Http\Controllers\PersonalController;
use App\Http\Controllers\ProgramacionController;
use App\Http\Controllers\ProvinciaController;
use App\Http\Controllers\RecorridoController;
use App\Http\Controllers\ResenaController;
use App\Http\Controllers\TipoVehiculoController;
use App\Http\Controllers\TurnoController;
use App\Http\Controllers\UsuarioController;
use App\Http\Controllers\VacacionController;
use App\Http\Controllers\VehiculoController;
use App\Http\Controllers\ZonaController;
use App\Http\Middleware\AccesoPanelWeb;
use App\Http\Middleware\VerificarPermiso;
use Illuminate\Support\Facades\Route;

Route::view('/', 'InicioRsu')->name('inicio');

Route::view('/login', 'Login')->name('login');
Route::post('/login', [AuthController::class, 'store'])->name('login.store');
Route::post('/logout', [AuthController::class, 'destroy'])->middleware('auth:personal')->name('logout');

Route::view('/marcar-asistencia', 'MarcarAsistencia')->name('marcar-asistencia');
Route::post('/marcar-asistencia', [AsistenciaController::class, 'marcar'])
    ->middleware('throttle:10,1')
    ->name('marcar-asistencia.store');

Route::prefix('panel')->name('panel.')->middleware(['auth:personal', AccesoPanelWeb::class, VerificarPermiso::class])->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/dashboard/personal-disponible/{recorrido}', [DashboardController::class, 'personalDisponible'])->name('dashboard.personal-disponible');
    Route::post('/dashboard/asignar-personal/{recorrido}', [DashboardController::class, 'asignarPersonal'])->name('dashboard.asignar-personal');

    Route::prefix('vehiculos')->name('vehiculos.')->group(function () {
        Route::view('/', 'panel.vehiculos.Index')->name('index');
        Route::get('/listado', [VehiculoController::class, 'index'])->name('listado');
        Route::post('/listado', [VehiculoController::class, 'store'])->name('listado.store');
        Route::post('/listado/validar-campo', [VehiculoController::class, 'validarCampo'])
            ->middleware('throttle:120,1')
            ->name('listado.validar-campo');
        Route::put('/listado/{vehiculo}', [VehiculoController::class, 'update'])->name('listado.update');
        Route::delete('/listado/{vehiculo}', [VehiculoController::class, 'destroy'])->name('listado.destroy');
        Route::patch('/listado/{vehiculo}/estado', [VehiculoController::class, 'cambiarEstado'])->name('listado.estado');

        Route::get('/listado/{vehiculo}/imagenes', [ImagenVehiculoController::class, 'index'])->name('listado.imagenes.index');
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
        Route::patch('/modelos/{modelo}/estado', [ModeloController::class, 'cambiarEstado'])->name('modelos.estado');

        Route::get('/colores', [ColorVehiculoController::class, 'index'])->name('colores');
        Route::post('/colores', [ColorVehiculoController::class, 'store'])->name('colores.store');
        Route::put('/colores/{color}', [ColorVehiculoController::class, 'update'])->name('colores.update');
        Route::delete('/colores/{color}', [ColorVehiculoController::class, 'destroy'])->name('colores.destroy');

        Route::get('/tipos_vehiculos', [TipoVehiculoController::class, 'index'])->name('tipos_vehiculos');
        Route::post('/tipos_vehiculos', [TipoVehiculoController::class, 'store'])->name('tipos_vehiculos.store');
        Route::put('/tipos_vehiculos/{tipo}', [TipoVehiculoController::class, 'update'])->name('tipos_vehiculos.update');
        Route::delete('/tipos_vehiculos/{tipo}', [TipoVehiculoController::class, 'destroy'])->name('tipos_vehiculos.destroy');
        Route::patch('/tipos_vehiculos/{tipo}/estado', [TipoVehiculoController::class, 'cambiarEstado'])->name('tipos_vehiculos.estado');

        // RUTAS MANTENIMIENTOS

        Route::get('/mantenimientos', [MantenimientoController::class, 'index'])->name('mantenimientos');
        Route::post('/mantenimientos', [MantenimientoController::class, 'store'])->name('mantenimientos.store');
        Route::put('/mantenimientos/{mantenimiento}', [MantenimientoController::class, 'update'])->name('mantenimientos.update');
        Route::delete('/mantenimientos/{mantenimiento}', [MantenimientoController::class, 'destroy'])->name('mantenimientos.destroy');

        Route::get('/mantenimientos/{mantenimiento}/horarios', [HorarioMantenimientoController::class, 'index'])->name('mantenimientos.horarios');
        Route::post('/mantenimientos/{mantenimiento}/horarios', [HorarioMantenimientoController::class, 'store'])->name('mantenimientos.horarios.store');
        Route::put('/horarios-mantenimiento/{horario}', [HorarioMantenimientoController::class, 'update'])->name('horarios-mantenimiento.update');
        Route::delete('/horarios-mantenimiento/{horario}', [HorarioMantenimientoController::class, 'destroy'])->name('horarios-mantenimiento.destroy');

        Route::get('/horarios-mantenimiento/{horario}/dias', [DiaMantenimientoController::class, 'index'])->name('horarios-mantenimiento.dias');
        Route::put('/dias-mantenimiento/{dia}', [DiaMantenimientoController::class, 'update'])->name('dias-mantenimiento.update');
    });

    Route::prefix('personal')->name('personal.')->group(function () {
        Route::view('/', 'panel.personal.Index')->name('index');

        Route::resource('listado', PersonalController::class)
            ->only(['index', 'store', 'update', 'destroy'])
            ->parameters(['listado' => 'personal']);
        Route::post('/listado/validar-campo', [PersonalController::class, 'validarCampo'])
            ->middleware('throttle:120,1')
            ->name('listado.validar-campo');
        Route::patch('/listado/{personal}/estado', [PersonalController::class, 'cambiarEstado'])->name('listado.estado');
        Route::post('/listado/{personal}/foto', [PersonalController::class, 'actualizarFoto'])->name('listado.foto');

        Route::resource('funciones', FuncionController::class)
            ->only(['index', 'store', 'update', 'destroy'])
            ->parameters(['funciones' => 'funcion']);
        Route::patch('/funciones/{funcion}/estado', [FuncionController::class, 'cambiarEstado'])->name('funciones.estado');

        Route::resource('contratos', ContratoController::class)
            ->only(['index', 'store', 'update', 'destroy'])
            ->parameters(['contratos' => 'contrato']);
        Route::patch('/contratos/{contrato}/estado', [ContratoController::class, 'cambiarEstado'])->name('contratos.estado');

        Route::resource('vacaciones', VacacionController::class)
            ->only(['index', 'store', 'update', 'destroy'])
            ->parameters(['vacaciones' => 'vacacion']);
        Route::patch('/vacaciones/{vacacion}/aprobar', [VacacionController::class, 'aprobar'])->name('vacaciones.aprobar');
        Route::patch('/vacaciones/{vacacion}/rechazar', [VacacionController::class, 'rechazar'])->name('vacaciones.rechazar');
        Route::patch('/vacaciones/{vacacion}/devolver', [VacacionController::class, 'devolverDias'])->name('vacaciones.devolver');

        Route::get('/asistencias/resumen', [AsistenciaController::class, 'resumen'])->name('asistencias.resumen');
        Route::resource('asistencias', AsistenciaController::class)
            ->only(['index', 'store', 'update', 'destroy'])
            ->parameters(['asistencias' => 'asistencia']);
    });

    Route::prefix('zonas')->name('zonas.')->group(function () {
        Route::view('/', 'panel.zonas.Index')->name('index');

        Route::get('/mapa', [ZonaController::class, 'mapa'])->name('mapa');
        Route::get('/explorador', [ZonaController::class, 'mapa'])->name('explorador');

        Route::resource('departamentos', DepartamentoController::class)
            ->only(['index', 'store', 'update', 'destroy'])
            ->parameters(['departamentos' => 'departamento']);

        Route::resource('provincias', ProvinciaController::class)
            ->only(['index', 'store', 'update', 'destroy'])
            ->parameters(['provincias' => 'provincia']);

        Route::resource('distritos', DistritoController::class)
            ->only(['index', 'store', 'update', 'destroy'])
            ->parameters(['distritos' => 'distrito']);

        Route::resource('zonas-servicio', ZonaController::class)
            ->only(['index', 'show', 'store', 'update', 'destroy'])
            ->parameters(['zonas-servicio' => 'zona']);
        Route::post('/zonas-servicio/verificar-perimetro', [ZonaController::class, 'verificarPerimetro'])->name('zonas-servicio.verificar-perimetro');
        Route::patch('/zonas-servicio/{zona}/estado', [ZonaController::class, 'cambiarEstado'])->name('zonas-servicio.estado');
    });

    Route::get('/programaciones/exportar', [ProgramacionController::class, 'exportar'])
        ->name('programaciones.exportar');
    Route::get('/programaciones/imprimir', [ProgramacionController::class, 'imprimir'])
        ->name('programaciones.imprimir');
    Route::get('/programaciones/datos-zona/{zona}', [ProgramacionController::class, 'getDatosPorZona'])
        ->name('programaciones.datos-zona');
    Route::get('/programaciones/{programacion}/historial', [ProgramacionController::class, 'historial'])
        ->name('programaciones.historial');
    Route::get('/programaciones/feriados-rango', [ProgramacionController::class, 'feriadosEnRango'])
        ->name('programaciones.feriados-rango');
    Route::post('/programaciones/validar-disponibilidad', [ProgramacionController::class, 'validarDisponibilidad'])
        ->name('programaciones.validar-disponibilidad');
    Route::post('/programaciones/validar-masiva', [ProgramacionController::class, 'validarMasiva'])
        ->name('programaciones.validar-masiva');
    Route::post('/programaciones/generacion-masiva', [ProgramacionController::class, 'generacionMasiva'])
        ->name('programaciones.generacion-masiva');
    Route::post('/programaciones/{programacion}/modificar-cesta', [ProgramacionController::class, 'modificarCesta'])
        ->name('programaciones.modificar-cesta');
    // Eliminar varios días marcados en la tabla
    Route::delete('/programaciones/dias', [ProgramacionController::class, 'eliminarDias'])
        ->name('programaciones.eliminar-dias');
    // Acciones de un solo día de la programación
    Route::patch('/programaciones/{programacion}/dias/{recorrido}/finalizar', [ProgramacionController::class, 'finalizarDia'])
        ->name('programaciones.finalizar-dia')
        ->scopeBindings();
    Route::delete('/programaciones/{programacion}/dias/{recorrido}', [ProgramacionController::class, 'eliminarDia'])
        ->name('programaciones.eliminar-dia')
        ->scopeBindings();
    // Una programación no se edita ni se elimina entera: se trabaja día por día (modificar, finalizar o eliminar el día)
    Route::resource('programaciones', ProgramacionController::class)
        ->only(['index', 'store', 'show'])
        ->parameters(['programaciones' => 'programacion']);
    Route::get('/programacion', fn () => redirect()->route('panel.programaciones.index'))->name('programacion');

    Route::prefix('cambios')->name('cambios.')->group(function () {
        Route::view('/', 'panel.cambios.Index')->name('index');
        Route::get('/historial', [CambioController::class, 'index'])->name('historial.index');
        Route::get('/historial/{historial}', [CambioController::class, 'show'])->name('historial.show');
        Route::delete('/historial/{historial}', [CambioController::class, 'destroy'])->name('historial.destroy');
        Route::post('/previsualizar-masivo', [CambioController::class, 'previsualizarMasivo'])->name('previsualizar-masivo');
        Route::post('/masivo', [CambioController::class, 'masivo'])->name('masivo');

        Route::resource('motivos', MotivoCambioController::class)
            ->only(['index', 'store', 'show', 'update', 'destroy'])
            ->parameters(['motivos' => 'motivo']);
        Route::patch('/motivos/{motivo}/estado', [MotivoCambioController::class, 'cambiarEstado'])->name('motivos.estado');
    });

    Route::get('/grupos-personal/disponibles', [GrupoPersonalController::class, 'disponibles'])->name('grupos-personal.disponibles');
    Route::patch('/grupos-personal/{grupoPersonal}/estado', [GrupoPersonalController::class, 'cambiarEstado'])->name('grupos-personal.estado');
    Route::get('/grupos-personal/{grupoPersonal}/historial', [GrupoPersonalController::class, 'historial'])->name('grupos-personal.historial');
    Route::resource('grupos-personal', GrupoPersonalController::class)
        ->only(['index', 'store', 'update', 'destroy'])
        ->parameters(['grupos-personal' => 'grupoPersonal']);

    Route::resource('turnos', TurnoController::class)
        ->parameters(['turnos' => 'turno']);

    Route::post('/feriados/cargar', [FeriadoController::class, 'cargar'])->name('feriados.cargar');
    Route::resource('feriados', FeriadoController::class)
        ->only(['index', 'store', 'update', 'destroy'])
        ->parameters(['feriados' => 'feriado']);
    Route::patch('/feriados/{feriado}/estado', [FeriadoController::class, 'cambiarEstado'])->name('feriados.estado');

    Route::get('/recorridos/realizados', [RecorridoController::class, 'historial'])->name('recorridos.historial');
    // Un recorrido no se elimina desde el panel: se finaliza o se cancela
    Route::resource('recorridos', RecorridoController::class)
        ->except(['destroy'])
        ->parameters(['recorridos' => 'recorrido']);
    Route::get('/recorrido', fn () => redirect()->route('panel.recorridos.index'))->name('recorridos');

    Route::prefix('usuarios-roles')->name('usuarios-roles.')->group(function () {
        Route::view('/', 'panel.usuariosRoles.Index')->name('index');

        Route::get('usuarios', [UsuarioController::class, 'index'])->name('usuarios.index');
        Route::post('usuarios', [UsuarioController::class, 'store'])->name('usuarios.store');
        Route::put('usuarios/{usuario}', [UsuarioController::class, 'update'])->name('usuarios.update');
        Route::delete('usuarios/{usuario}', [UsuarioController::class, 'destroy'])->name('usuarios.destroy');
        Route::patch('usuarios/{usuario}/estado', [UsuarioController::class, 'alternarEstado'])->name('usuarios.estado');

        Route::get('personal', [PermisoController::class, 'index'])->name('personal.index');
        Route::get('personal/cuentas', [PermisoController::class, 'cuentas'])->name('personal.cuentas');
        Route::get('personal/funciones', [PermisoController::class, 'funciones'])->name('personal.funciones');
        Route::get('personal/{funcion}/permisos', [PermisoController::class, 'edit'])->name('personal.permisos.edit');
        Route::put('personal/{funcion}/permisos', [PermisoController::class, 'update'])->name('personal.permisos.update');

        Route::get('funciones', [PermisoController::class, 'funcionesPagina'])->name('funciones.index');
    });

    // Solo lectura: las reseñas las escriben los ciudadanos desde la app móvil
    Route::get('/resenas', [ResenaController::class, 'index'])->name('resenas');

    Route::view('/reportes', 'panel.EnConstruccion', [
        'modulo' => 'Reportes',
        'descripcion' => 'Reportes e indicadores del servicio',
    ])->name('reportes');
});
