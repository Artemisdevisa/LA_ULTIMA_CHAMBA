<?php

use App\Models\Asistencia;
use App\Models\ColorVehiculo;
use App\Models\Contrato;
use App\Models\Distrito;
use App\Models\Funcion;
use App\Models\Marca;
use App\Models\Modelo;
use App\Models\Personal;
use App\Models\Programacion;
use App\Models\Recorrido;
use App\Models\TipoVehiculo;
use App\Models\Turno;
use App\Models\Vehiculo;
use App\Models\Zona;
use Database\Seeders\FuncionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

/**
 * Personal con contrato permanente vigente y la función indicada ('Conductor' o 'Ayudante').
 */
function personalContratado(string $funcion): Personal
{
    $persona = Personal::factory()->create([
        'funcion_id' => Funcion::where('nombre', $funcion)->value('id'),
    ]);

    Contrato::factory()->create([
        'personal_id' => $persona->id,
        'tipo' => Contrato::TIPO_PERMANENTE,
        'fecha_inicio' => '2020-01-01',
        'fecha_termino' => null,
        'activo' => true,
    ]);

    return $persona;
}

/**
 * Datos de una programación válida, sobreescribibles.
 *
 * @return array<string, mixed>
 */
function datosDeProgramacion(array $sobrescribir = []): array
{
    return array_merge([
        'zona_id' => Zona::factory()->create()->id,
        'vehiculo_id' => Vehiculo::factory()->create(['estado' => true, 'capacidad_ocupantes' => 3])->id,
        'conductor_id' => personalContratado('Conductor')->id,
        'ayudantes' => [personalContratado('Ayudante')->id],
        'turno_id' => Turno::firstOrCreate(['nombre' => 'Mañana'], ['hora_inicio' => '07:00', 'hora_fin' => '15:00'])->id,
        'dias_semana' => ['Lunes'],
        'fecha_inicio' => '2030-03-01',
        'fecha_termino' => '2030-03-31',
    ], $sobrescribir);
}

beforeEach(function () {
    $this->seed(FuncionSeeder::class);
    $this->actingAs(Personal::factory()->conAccesoPanelWeb()->create(), 'personal');
});

// Vehículos ----------------------------------------------------------------

/**
 * @return array<string, mixed>
 */
function datosDeVehiculoValido(array $sobrescribir = []): array
{
    $marca = Marca::firstOrCreate(['nombre' => 'Volvo'], ['descripcion' => 'x']);

    return array_merge([
        'placa' => 'ABC123',
        'nombre' => 'Unidad '.uniqid(),
        'anio' => 2022,
        'capacidad_ocupantes' => 3,
        'capacidad_carga' => 8,
        'capacidad_combustible' => 100,
        'capacidad_compactacion' => 5,
        'descripcion' => 'Unidad de prueba',
        'modelo_id' => Modelo::firstOrCreate(['nombre' => 'FMX'], ['marca_id' => $marca->id])->id,
        'color_id' => ColorVehiculo::firstOrCreate(['nombre' => 'Blanco'], ['color_rgb' => '#FFFFFF', 'descripcion' => 'x'])->id,
        'tipo_vehiculo_id' => TipoVehiculo::firstOrCreate(['nombre' => 'Compactador'], ['descripcion' => 'x'])->id,
    ], $sobrescribir);
}

it('acepta las placas con los tres formatos de la guía', function (string $placa) {
    $this->post(route('panel.vehiculos.listado.store'), datosDeVehiculoValido(['placa' => $placa]))
        ->assertSessionHasNoErrors();

    $this->assertDatabaseHas('vehicle', ['placa' => $placa]);
})->with(['XXXXXX' => 'ABC123', 'XX-XXXX' => 'AB-1234', 'XXX-XXX' => 'ABC-123']);

it('rechaza placas con otro formato', function (string $placa) {
    $this->post(route('panel.vehiculos.listado.store'), datosDeVehiculoValido(['placa' => $placa]))
        ->assertSessionHasErrors('placa');
})->with(['muy corta' => 'AB12', 'muy larga' => 'ABCD1234', 'guion mal puesto' => 'A-BC123', 'con espacio' => 'A1B 123', 'símbolo' => 'AB@123']);

it('considera repetida una placa que solo cambia por el guion', function () {
    Vehiculo::factory()->create(['placa' => 'ABC123']);

    $this->post(route('panel.vehiculos.listado.store'), datosDeVehiculoValido(['placa' => 'ABC-123']))
        ->assertSessionHasErrors('placa');
});

it('permite editar un vehículo conservando su propia placa', function () {
    $vehiculo = Vehiculo::factory()->create(['placa' => 'ABC-123']);

    $this->put(route('panel.vehiculos.listado.update', $vehiculo), datosDeVehiculoValido(['placa' => 'ABC-123', 'nombre' => $vehiculo->nombre]))
        ->assertSessionHasNoErrors();
});

it('rechaza una capacidad de personas absurda', function () {
    $this->post(route('panel.vehiculos.listado.store'), datosDeVehiculoValido(['placa' => 'ZZZ999', 'capacidad_ocupantes' => 9999]))
        ->assertSessionHasErrors('capacidad_ocupantes');
});

// Programaciones -----------------------------------------------------------

it('rechaza programar un vehículo inactivo', function () {
    $inactivo = Vehiculo::factory()->create(['estado' => false]);

    $this->post(route('panel.programaciones.store'), datosDeProgramacion(['vehiculo_id' => $inactivo->id]))
        ->assertSessionHasErrors('vehiculo_id');
});

it('rechaza más personas que la capacidad del vehículo', function () {
    $pequeno = Vehiculo::factory()->create(['estado' => true, 'capacidad_ocupantes' => 2]);

    $this->post(route('panel.programaciones.store'), datosDeProgramacion([
        'vehiculo_id' => $pequeno->id,
        'ayudantes' => [personalContratado('Ayudante')->id, personalContratado('Ayudante')->id],
    ]))->assertSessionHasErrors('ayudantes');
});

it('acepta personal justo en la capacidad del vehículo', function () {
    $pequeno = Vehiculo::factory()->create(['estado' => true, 'capacidad_ocupantes' => 2]);

    $this->post(route('panel.programaciones.store'), datosDeProgramacion(['vehiculo_id' => $pequeno->id]))
        ->assertSessionHasNoErrors();
});

it('exige que el conductor tenga la función Conductor', function () {
    $this->post(route('panel.programaciones.store'), datosDeProgramacion(['conductor_id' => personalContratado('Ayudante')->id]))
        ->assertSessionHasErrors('conductor_id');
});

it('exige que los ayudantes tengan la función Ayudante', function () {
    $this->post(route('panel.programaciones.store'), datosDeProgramacion(['ayudantes' => [personalContratado('Conductor')->id]]))
        ->assertSessionHasErrors('ayudantes');
});

it('rechaza días de la semana inválidos o repetidos', function (array $dias) {
    $this->post(route('panel.programaciones.store'), datosDeProgramacion(['dias_semana' => $dias]))
        ->assertSessionHasErrors('dias_semana.0');
})->with(['texto libre' => [['xyz']], 'repetido' => [['Lunes', 'Lunes']], 'sin tilde' => [['Miercoles']]]);

it('revalida los choques en la actualización masiva', function () {
    $this->post(route('panel.programaciones.store'), $primera = datosDeProgramacion());
    $segunda = datosDeProgramacion([
        'turno_id' => Turno::firstOrCreate(['nombre' => 'Tarde'], ['hora_inicio' => '15:00', 'hora_fin' => '23:00'])->id,
    ]);
    $this->post(route('panel.programaciones.store'), $segunda);

    $programacionTarde = Programacion::where('turno_id', $segunda['turno_id'])->firstOrFail();

    // Pasar la programación de la tarde al turno de la mañana con el vehículo ya usado por la primera
    $this->post(route('panel.programaciones.actualizacion-masiva'), [
        'programacion_ids' => [$programacionTarde->id],
        'turno_id' => $primera['turno_id'],
        'vehiculo_id' => $primera['vehiculo_id'],
    ])->assertSessionHasErrors('edicion_masiva');

    expect($programacionTarde->refresh()->turno_id)->toBe($segunda['turno_id']);
});

it('rechaza en la actualización masiva un vehículo inactivo o sin capacidad', function () {
    $this->post(route('panel.programaciones.store'), datosDeProgramacion());
    $programacion = Programacion::firstOrFail();
    $inactivo = Vehiculo::factory()->create(['estado' => false]);
    $pequeno = Vehiculo::factory()->create(['estado' => true, 'capacidad_ocupantes' => 1]);

    $this->post(route('panel.programaciones.actualizacion-masiva'), ['programacion_ids' => [$programacion->id], 'vehiculo_id' => $inactivo->id])
        ->assertSessionHasErrors('edicion_masiva');
    $this->post(route('panel.programaciones.actualizacion-masiva'), ['programacion_ids' => [$programacion->id], 'vehiculo_id' => $pequeno->id])
        ->assertSessionHasErrors('edicion_masiva');
});

it('aplica la actualización masiva cuando no hay choques', function () {
    $this->post(route('panel.programaciones.store'), datosDeProgramacion());
    $programacion = Programacion::firstOrFail();
    $libre = Vehiculo::factory()->create(['estado' => true, 'capacidad_ocupantes' => 4]);

    $this->post(route('panel.programaciones.actualizacion-masiva'), ['programacion_ids' => [$programacion->id], 'vehiculo_id' => $libre->id])
        ->assertSessionHasNoErrors();

    expect($programacion->refresh()->vehiculo_id)->toBe($libre->id);
});

// Recorridos ---------------------------------------------------------------

/**
 * Programación de hoy con su personal presente, lista para iniciar recorrido.
 *
 * @return array{programacion: Programacion, hoy: string}
 */
function programacionDeHoyConAsistencia(array $sobrescribir = []): array
{
    $hoy = now()->toDateString();
    $conductor = personalContratado('Conductor');
    $ayudante = personalContratado('Ayudante');
    $turno = Turno::firstOrCreate(['nombre' => 'Mañana'], ['hora_inicio' => '07:00', 'hora_fin' => '15:00']);

    $programacion = Programacion::create(array_merge([
        'zona_id' => Zona::factory()->create()->id,
        'vehiculo_id' => Vehiculo::factory()->create(['estado' => true])->id,
        'conductor_id' => $conductor->id,
        'turno_id' => $turno->id,
        'dias_semana' => [Programacion::DIAS_SEMANA[now()->dayOfWeekIso - 1]],
        'fecha_inicio' => $hoy,
        'fecha_termino' => $hoy,
    ], $sobrescribir));
    $programacion->ayudantes()->sync([$ayudante->id]);

    foreach ([$conductor, $ayudante] as $persona) {
        Asistencia::factory()->create(['personal_id' => $persona->id, 'fecha' => $hoy, 'estado' => 'presente']);
    }

    return compact('programacion', 'hoy');
}

it('inicia el recorrido y marca la programación como iniciada', function () {
    ['programacion' => $programacion] = programacionDeHoyConAsistencia();

    expect($programacion->refresh()->estado)->toBe(Programacion::ESTADO_PENDIENTE);

    $this->post(route('panel.recorridos.store'), ['programacion_id' => $programacion->id])
        ->assertSessionHasNoErrors();

    expect($programacion->refresh()->estado)->toBe(Programacion::ESTADO_INICIADO);
});

it('no inicia el recorrido en un día de la semana no programado', function () {
    $otroDia = Programacion::DIAS_SEMANA[now()->addDay()->dayOfWeekIso - 1];
    ['programacion' => $programacion] = programacionDeHoyConAsistencia(['dias_semana' => [$otroDia]]);

    $this->post(route('panel.recorridos.store'), ['programacion_id' => $programacion->id])
        ->assertSessionHasErrors('programacion_id');

    expect(Recorrido::count())->toBe(0);
});

it('no inicia el recorrido en una fecha fuera del rango de la programación', function () {
    ['programacion' => $programacion] = programacionDeHoyConAsistencia();

    $this->post(route('panel.recorridos.store'), [
        'programacion_id' => $programacion->id,
        'fecha_ejecucion' => now()->addYear()->toDateString(),
    ])->assertSessionHasErrors('fecha_ejecucion');
});

it('no inicia el recorrido con el vehículo inactivo', function () {
    ['programacion' => $programacion] = programacionDeHoyConAsistencia();
    $programacion->vehiculo->update(['estado' => false]);

    $this->post(route('panel.recorridos.store'), ['programacion_id' => $programacion->id])
        ->assertSessionHasErrors('programacion_id');
});

it('no deja cambiar el estado de un recorrido ya terminado', function () {
    ['programacion' => $programacion, 'hoy' => $hoy] = programacionDeHoyConAsistencia();
    $recorrido = Recorrido::create(['programacion_id' => $programacion->id, 'conductor_id' => $programacion->conductor_id, 'fecha_ejecucion' => $hoy, 'estado' => 'completado']);

    $this->put(route('panel.recorridos.update', $recorrido), ['estado' => 'en_curso'])
        ->assertSessionHasErrors('estado');

    expect($recorrido->refresh()->estado)->toBe('completado');
});

it('permite completar un recorrido en curso', function () {
    ['programacion' => $programacion, 'hoy' => $hoy] = programacionDeHoyConAsistencia();
    $recorrido = Recorrido::create(['programacion_id' => $programacion->id, 'conductor_id' => $programacion->conductor_id, 'fecha_ejecucion' => $hoy, 'estado' => 'en_curso']);

    $this->put(route('panel.recorridos.update', $recorrido), ['estado' => 'completado'])
        ->assertSessionHasNoErrors();

    expect($recorrido->refresh()->estado)->toBe('completado');
});

// Turnos -------------------------------------------------------------------

it('rechaza un turno con la misma hora de inicio y fin', function () {
    $this->post(route('panel.turnos.store'), ['nombre' => 'Raro', 'hora_inicio' => '07:00', 'hora_fin' => '07:00'])
        ->assertSessionHasErrors('hora_fin');
});

it('rechaza un turno que se cruza con otro', function (string $inicio, string $fin) {
    Turno::create(['nombre' => 'Mañana', 'hora_inicio' => '07:00', 'hora_fin' => '15:00']);

    $this->post(route('panel.turnos.store'), ['nombre' => 'Solape', 'hora_inicio' => $inicio, 'hora_fin' => $fin])
        ->assertSessionHasErrors('hora_inicio');
})->with([
    'dentro' => ['10:00', '12:00'],
    'por el inicio' => ['05:00', '08:00'],
    'por el final' => ['14:00', '18:00'],
    'cruzando medianoche' => ['20:00', '08:00'],
]);

it('acepta turnos contiguos y turnos que cruzan la medianoche sin pisar a otros', function () {
    Turno::create(['nombre' => 'Mañana', 'hora_inicio' => '07:00', 'hora_fin' => '15:00']);

    $this->post(route('panel.turnos.store'), ['nombre' => 'Tarde', 'hora_inicio' => '15:00', 'hora_fin' => '23:00'])
        ->assertSessionHasNoErrors();
    $this->post(route('panel.turnos.store'), ['nombre' => 'Noche', 'hora_inicio' => '23:00', 'hora_fin' => '07:00'])
        ->assertSessionHasNoErrors();

    expect(Turno::count())->toBe(3);
});

it('permite editar un turno sin chocar consigo mismo', function () {
    $turno = Turno::create(['nombre' => 'Mañana', 'hora_inicio' => '07:00', 'hora_fin' => '15:00']);

    $this->put(route('panel.turnos.update', $turno), ['nombre' => 'Mañana', 'hora_inicio' => '06:00', 'hora_fin' => '14:00'])
        ->assertSessionHasNoErrors();

    expect(substr($turno->refresh()->hora_inicio, 0, 5))->toBe('06:00');
});

// Zonas --------------------------------------------------------------------

/**
 * @return array<int, array{lat: float, lng: float}>
 */
function perimetroDeEjemplo(float $latitud = -6.77, float $longitud = -79.84): array
{
    return [
        ['lat' => $latitud, 'lng' => $longitud],
        ['lat' => $latitud - 0.01, 'lng' => $longitud],
        ['lat' => $latitud - 0.01, 'lng' => $longitud + 0.01],
    ];
}

it('rechaza dos zonas con el mismo nombre en el mismo distrito', function () {
    $distrito = Distrito::factory()->create();
    $datos = ['distrito_id' => $distrito->id, 'nombre' => 'Sector A', 'coordenadas' => perimetroDeEjemplo()];

    $this->post(route('panel.zonas.zonas-servicio.store'), $datos)->assertSessionHasNoErrors();
    $this->post(route('panel.zonas.zonas-servicio.store'), $datos)->assertSessionHasErrors('nombre');
});

it('permite el mismo nombre de zona en distritos distintos', function () {
    $this->post(route('panel.zonas.zonas-servicio.store'), ['distrito_id' => Distrito::factory()->create()->id, 'nombre' => 'Centro', 'coordenadas' => perimetroDeEjemplo()])
        ->assertSessionHasNoErrors();
    $this->post(route('panel.zonas.zonas-servicio.store'), ['distrito_id' => Distrito::factory()->create()->id, 'nombre' => 'Centro', 'coordenadas' => perimetroDeEjemplo(-6.80, -79.90)])
        ->assertSessionHasNoErrors();
});

it('rechaza un perímetro con los puntos en línea recta', function () {
    $this->post(route('panel.zonas.zonas-servicio.store'), [
        'distrito_id' => Distrito::factory()->create()->id,
        'nombre' => 'Línea',
        'coordenadas' => [['lat' => -6.77, 'lng' => -79.84], ['lat' => -6.78, 'lng' => -79.85], ['lat' => -6.79, 'lng' => -79.86]],
    ])->assertSessionHasErrors('coordenadas');
});

it('rechaza un perímetro fuera del Perú', function () {
    $this->post(route('panel.zonas.zonas-servicio.store'), [
        'distrito_id' => Distrito::factory()->create()->id,
        'nombre' => 'Madrid',
        'coordenadas' => perimetroDeEjemplo(40.4, -3.7),
    ])->assertSessionHasErrors('coordenadas.0.lat');
});

it('permite editar una zona conservando su nombre', function () {
    $this->post(route('panel.zonas.zonas-servicio.store'), ['distrito_id' => ($distrito = Distrito::factory()->create())->id, 'nombre' => 'Sector A', 'coordenadas' => perimetroDeEjemplo()]);
    $zona = Zona::firstOrFail();

    $this->put(route('panel.zonas.zonas-servicio.update', $zona), ['distrito_id' => $distrito->id, 'nombre' => 'Sector A', 'coordenadas' => perimetroDeEjemplo()])
        ->assertSessionHasNoErrors();
});

// Asistencias y funciones --------------------------------------------------

it('rechaza registrar una asistencia manual con fecha futura', function () {
    $persona = personalContratado('Ayudante');

    $this->post(route('panel.personal.asistencias.store'), [
        'personal_id' => $persona->id,
        'fecha' => now()->addDay()->toDateString(),
        'hora_marcado' => '08:00',
        'estado' => 'presente',
    ])->assertSessionHasErrors('fecha');
});

it('no deja desactivar las funciones predefinidas', function () {
    $conductor = Funcion::where('nombre', 'Conductor')->firstOrFail();

    $this->patch(route('panel.personal.funciones.estado', $conductor))
        ->assertSessionHas('error');

    expect($conductor->refresh()->activo)->toBeTrue();
});

it('sí deja desactivar y reactivar una función propia', function () {
    $propia = Funcion::create(['nombre' => 'Supervisor de campo', 'descripcion' => 'x']);

    $this->patch(route('panel.personal.funciones.estado', $propia));
    expect($propia->refresh()->activo)->toBeFalse();

    $this->patch(route('panel.personal.funciones.estado', $propia));
    expect($propia->refresh()->activo)->toBeTrue();
});

// Migración de zona_id de programaciones -------------------------------------

it('la migración pasa las programaciones de distrito a la zona de ese distrito', function () {
    // Distritos de relleno para que el id del distrito no coincida con el de la zona
    Distrito::factory(3)->create();
    $distrito = Distrito::factory()->create();
    $zona = Zona::factory()->create(['distrito_id' => $distrito->id]);
    $distritoSinZona = Distrito::factory()->create();

    expect($zona->id)->not->toBe($distrito->id);

    // Simula los datos de antes de la migración: la programación guardaba el id de un distrito en zona_id
    DB::statement('PRAGMA defer_foreign_keys = ON');

    $crear = fn (int $zonaId) => Programacion::create([
        'zona_id' => $zonaId,
        'vehiculo_id' => Vehiculo::factory()->create(['estado' => true])->id,
        'conductor_id' => personalContratado('Conductor')->id,
        'turno_id' => Turno::firstOrCreate(['nombre' => 'Mañana'], ['hora_inicio' => '07:00', 'hora_fin' => '15:00'])->id,
        'dias_semana' => ['Lunes'],
        'fecha_inicio' => '2030-01-01',
        'fecha_termino' => '2030-01-31',
    ]);

    $conZona = $crear($distrito->id);
    $sinZona = $crear($distritoSinZona->id);

    (include database_path('migrations/2026_10_23_192758_cambiar_zona_de_programaciones_a_zonas.php'))->up();

    expect($conZona->refresh()->zona_id)->toBe($zona->id)
        ->and($sinZona->refresh()->zona_id)->toBe($distritoSinZona->id);

});

it('la programación usa las zonas del módulo de Zonas', function () {
    $zona = Zona::factory()->create(['nombre' => 'Zona Real', 'estado' => true]);
    $inactiva = Zona::factory()->create(['nombre' => 'Zona Cerrada', 'estado' => false]);

    $this->get(route('panel.programaciones.index'))
        ->assertOk()
        ->assertSee('Zona Real')
        ->assertDontSee('Zona Cerrada');

    $this->post(route('panel.programaciones.store'), datosDeProgramacion(['zona_id' => $zona->id]))
        ->assertSessionHasNoErrors();

    expect(Programacion::firstOrFail()->zona->nombre)->toBe('Zona Real');
});
