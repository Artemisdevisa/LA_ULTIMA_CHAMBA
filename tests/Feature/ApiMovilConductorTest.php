<?php

use App\Models\Asistencia;
use App\Models\CoordenadaRecorrido;
use App\Models\Funcion;
use App\Models\Personal;
use App\Models\Programacion;
use App\Models\Recorrido;
use App\Models\Turno;
use App\Models\Vehiculo;
use App\Models\Zona;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

// Lunes 2 de noviembre de 2026, 07:00
beforeEach(fn () => Carbon::setTestNow('2026-11-02 07:00:00'));
afterEach(fn () => Carbon::setTestNow());

function conductorDeApp(array $atributos = []): Personal
{
    $funcion = Funcion::firstOrCreate(['nombre' => 'Conductor'], ['descripcion' => 'Conduce', 'acceso_app' => true, 'requiere_cuenta' => true]);

    return Personal::factory()->create(array_merge([
        'funcion_id' => $funcion->id,
        'email' => 'conductor@munijlo.gob.pe',
        'password' => 'secreto123',
        'activo' => true,
    ], $atributos));
}

function ayudanteDeApp(): Personal
{
    $funcion = Funcion::firstOrCreate(['nombre' => 'Ayudante'], ['descripcion' => 'Ayuda', 'acceso_app' => true, 'requiere_cuenta' => false]);

    return Personal::factory()->create(['funcion_id' => $funcion->id, 'activo' => true]);
}

/**
 * @param  array<int, Personal>  $ayudantes
 */
function programacionDeHoy(Personal $conductor, array $ayudantes = [], array $atributos = []): Programacion
{
    $programacion = Programacion::create(array_merge([
        'zona_id' => Zona::factory()->create(['nombre' => 'Zona Norte'])->id,
        'vehiculo_id' => Vehiculo::factory()->create(['estado' => true])->id,
        'conductor_id' => $conductor->id,
        'turno_id' => Turno::create(['nombre' => 'Mañana', 'hora_inicio' => '06:00:00', 'hora_fin' => '14:00:00'])->id,
        'dias_semana' => ['Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes'],
        'fecha_inicio' => '2026-11-02',
        'fecha_termino' => '2026-11-30',
        'estado' => Programacion::ESTADO_PENDIENTE,
    ], $atributos));

    $programacion->ayudantes()->sync(collect($ayudantes)->pluck('id'));

    return $programacion;
}

function marcarAsistencia(Personal ...$personas): void
{
    foreach ($personas as $persona) {
        Asistencia::create(['personal_id' => $persona->id, 'fecha' => '2026-11-02', 'hora_marcado' => '05:50:00', 'tipo' => 'entrada', 'estado' => 'presente']);
    }
}

it('inicia sesion y devuelve un token con los datos del conductor', function () {
    conductorDeApp(['dni' => '12345678']);

    $this->postJson(route('api.movil.login'), ['email' => 'conductor@munijlo.gob.pe', 'password' => 'secreto123'])
        ->assertOk()
        ->assertJsonStructure(['token', 'conductor' => ['id', 'nombre', 'dni', 'email', 'funcion']])
        ->assertJsonPath('conductor.dni', '12345678');
});

it('rechaza credenciales incorrectas, cuentas inactivas y funciones sin acceso a la app', function () {
    conductorDeApp();
    $this->postJson(route('api.movil.login'), ['email' => 'conductor@munijlo.gob.pe', 'password' => 'otra'])->assertUnauthorized();

    conductorDeApp(['email' => 'inactivo@munijlo.gob.pe', 'activo' => false]);
    $this->postJson(route('api.movil.login'), ['email' => 'inactivo@munijlo.gob.pe', 'password' => 'secreto123'])->assertForbidden();

    $administrativo = Funcion::create(['nombre' => 'Administrador', 'descripcion' => 'Panel', 'acceso_app' => false, 'requiere_cuenta' => true]);
    conductorDeApp(['email' => 'admin@munijlo.gob.pe', 'funcion_id' => $administrativo->id]);
    $this->postJson(route('api.movil.login'), ['email' => 'admin@munijlo.gob.pe', 'password' => 'secreto123'])->assertForbidden();
});

it('exige token en las rutas del conductor', function () {
    $this->getJson(route('api.movil.programaciones'))->assertUnauthorized();
});

it('lista las programaciones del conductor y no las de otros', function () {
    $conductor = conductorDeApp();
    programacionDeHoy($conductor);
    programacionDeHoy(conductorDeApp(['email' => 'otro@munijlo.gob.pe']));

    Sanctum::actingAs($conductor);

    $this->getJson(route('api.movil.programaciones'))
        ->assertOk()
        ->assertJsonCount(21, 'programaciones') // los días hábiles del 2 al 30 de noviembre
        ->assertJsonPath('programaciones.0.fecha', '2026-11-02')
        ->assertJsonPath('programaciones.1.fecha', '2026-11-03')
        ->assertJsonPath('programaciones.20.fecha', '2026-11-30')
        ->assertJsonPath('programaciones.0.zona.nombre', 'Zona Norte')
        ->assertJsonPath('programaciones.0.turno.hora_inicio', '06:00');
});

it('lista los dias siguientes respetando los intercambios y los dias ya cerrados', function () {
    $conductor = conductorDeApp();
    $otro = conductorDeApp(['email' => 'otro@munijlo.gob.pe']);
    $programacion = programacionDeHoy($conductor, [], ['fecha_termino' => '2026-11-06']);

    // El miércoles se lo cedieron a otro conductor y el lunes ya se completó
    Recorrido::create(['programacion_id' => $programacion->id, 'fecha_ejecucion' => '2026-11-04', 'estado' => 'pendiente', 'conductor_id' => $otro->id]);
    Recorrido::create(['programacion_id' => $programacion->id, 'fecha_ejecucion' => '2026-11-02', 'estado' => 'completado', 'conductor_id' => $conductor->id, 'hora_inicio_real' => now(), 'hora_fin_real' => now()]);

    Sanctum::actingAs($conductor);
    $fechas = collect($this->getJson(route('api.movil.programaciones'))->assertOk()->json('programaciones'))->pluck('fecha')->all();
    expect($fechas)->toBe(['2026-11-03', '2026-11-05', '2026-11-06']);

    Sanctum::actingAs($otro);
    $fechas = collect($this->getJson(route('api.movil.programaciones'))->assertOk()->json('programaciones'))->pluck('fecha')->all();
    expect($fechas)->toBe(['2026-11-04']);
});

it('muestra la programacion de hoy y solo permite iniciar si todos asistieron', function () {
    $conductor = conductorDeApp();
    $ayudante = ayudanteDeApp();
    $programacion = programacionDeHoy($conductor, [$ayudante]);
    marcarAsistencia($conductor);

    Sanctum::actingAs($conductor);

    $this->getJson(route('api.movil.programacion-hoy'))
        ->assertOk()
        ->assertJsonPath('hay_programacion', true)
        ->assertJsonPath('todos_asistieron', false)
        ->assertJsonPath('puede_iniciar', false)
        ->assertJsonCount(2, 'personal');

    $this->postJson(route('api.movil.recorridos.iniciar'), ['programacion_id' => $programacion->id])
        ->assertUnprocessable();

    marcarAsistencia($ayudante);

    $this->getJson(route('api.movil.programacion-hoy'))->assertJsonPath('puede_iniciar', true);

    $this->postJson(route('api.movil.recorridos.iniciar'), ['programacion_id' => $programacion->id])
        ->assertCreated()
        ->assertJsonPath('recorrido.estado', 'en_curso');

    expect($programacion->fresh()->estado)->toBe(Programacion::ESTADO_INICIADO);

    $this->getJson(route('api.movil.programacion-hoy'))
        ->assertJsonPath('recorrido.estado', 'en_curso')
        ->assertJsonPath('puede_iniciar', false);
});

it('no deja iniciar la programacion de otro conductor', function () {
    $otro = conductorDeApp(['email' => 'otro@munijlo.gob.pe']);
    $programacion = programacionDeHoy($otro);
    marcarAsistencia($otro);

    Sanctum::actingAs(conductorDeApp());

    $this->postJson(route('api.movil.recorridos.iniciar'), ['programacion_id' => $programacion->id])->assertForbidden();
});

it('guarda coordenadas en lote, finaliza con observacion y deja de aceptar coordenadas', function () {
    $conductor = conductorDeApp();
    $programacion = programacionDeHoy($conductor);
    marcarAsistencia($conductor);
    Sanctum::actingAs($conductor);

    $recorridoId = $this->postJson(route('api.movil.recorridos.iniciar'), ['programacion_id' => $programacion->id])->json('recorrido.id');

    Carbon::setTestNow('2026-11-02 07:00:10');

    $this->postJson(route('api.movil.recorridos.coordenadas', $recorridoId), [
        'coordenadas' => [
            ['latitud' => -6.7775, 'longitud' => -79.8401, 'registrado_en' => '2026-11-02T07:00:05-05:00'],
            ['latitud' => -6.7776, 'longitud' => -79.8402],
        ],
    ])->assertCreated()->assertJsonPath('guardadas', 2);

    $this->postJson(route('api.movil.recorridos.finalizar', $recorridoId), [])->assertUnprocessable();
    $this->postJson(route('api.movil.recorridos.finalizar', $recorridoId), ['observacion' => str_repeat('a', 501)])->assertUnprocessable();

    $this->postJson(route('api.movil.recorridos.finalizar', $recorridoId), ['observacion' => 'Sin incidencias.'])
        ->assertOk()
        ->assertJsonPath('recorrido.estado', 'completado')
        ->assertJsonPath('recorrido.observacion', 'Sin incidencias.');

    $this->postJson(route('api.movil.recorridos.coordenadas', $recorridoId), [
        'coordenadas' => [['latitud' => -6.7, 'longitud' => -79.8]],
    ])->assertStatus(409);

    $this->getJson(route('api.movil.recorridos.historial'))
        ->assertOk()
        ->assertJsonCount(1, 'recorridos')
        ->assertJsonPath('recorridos.0.estado', 'completado');

    $this->getJson(route('api.movil.recorridos.detalle', $recorridoId))
        ->assertOk()
        ->assertJsonCount(2, 'recorrido.coordenadas')
        ->assertJsonPath('recorrido.coordenadas.0.latitud', -6.7775);
});

it('no vuelve a registrar la misma coordenada si el vehiculo no se movio', function () {
    $conductor = conductorDeApp();
    $programacion = programacionDeHoy($conductor);
    marcarAsistencia($conductor);
    Sanctum::actingAs($conductor);

    $recorridoId = $this->postJson(route('api.movil.recorridos.iniciar'), ['programacion_id' => $programacion->id])->json('recorrido.id');
    Carbon::setTestNow('2026-11-02 07:05:00');

    // Detenido 3 lecturas, luego avanza, y vuelve a quedarse quieto
    $this->postJson(route('api.movil.recorridos.coordenadas', $recorridoId), [
        'coordenadas' => [
            ['latitud' => -6.7688594, 'longitud' => -79.8765038],
            ['latitud' => -6.7688594, 'longitud' => -79.8765038],
            ['latitud' => -6.76885940, 'longitud' => -79.87650380],
            ['latitud' => -6.7690000, 'longitud' => -79.8766000],
            ['latitud' => -6.7690000, 'longitud' => -79.8766000],
        ],
    ])->assertCreated()->assertJsonPath('guardadas', 2)->assertJsonPath('omitidas', 3);

    // Un lote nuevo que empieza en el mismo sitio donde quedó tampoco lo repite
    $this->postJson(route('api.movil.recorridos.coordenadas', $recorridoId), [
        'coordenadas' => [['latitud' => -6.769, 'longitud' => -79.8766]],
    ])->assertCreated()->assertJsonPath('guardadas', 0)->assertJsonPath('omitidas', 1);

    // Volver a un punto anterior sí es un movimiento y se registra
    $this->postJson(route('api.movil.recorridos.coordenadas', $recorridoId), [
        'coordenadas' => [['latitud' => -6.7688594, 'longitud' => -79.8765038]],
    ])->assertCreated()->assertJsonPath('guardadas', 1);

    expect(CoordenadaRecorrido::where('recorrido_id', $recorridoId)->count())->toBe(3);
});

it('no muestra ni modifica recorridos de otro conductor', function () {
    $otro = conductorDeApp(['email' => 'otro@munijlo.gob.pe']);
    $recorrido = Recorrido::create([
        'programacion_id' => programacionDeHoy($otro)->id,
        'fecha_ejecucion' => '2026-11-02',
        'estado' => 'en_curso',
        'hora_inicio_real' => now(),
        'conductor_id' => $otro->id,
    ]);

    Sanctum::actingAs(conductorDeApp());

    $this->getJson(route('api.movil.recorridos.detalle', $recorrido))->assertForbidden();
    $this->postJson(route('api.movil.recorridos.finalizar', $recorrido), ['observacion' => 'x'])->assertForbidden();
    $this->postJson(route('api.movil.recorridos.coordenadas', $recorrido), ['coordenadas' => [['latitud' => 0, 'longitud' => 0]]])->assertForbidden();
});

it('cierra la sesion revocando el token', function () {
    conductorDeApp();
    $token = $this->postJson(route('api.movil.login'), ['email' => 'conductor@munijlo.gob.pe', 'password' => 'secreto123'])->json('token');

    $this->withToken($token)->postJson(route('api.movil.logout'))->assertOk();

    expect(Personal::first()->tokens()->count())->toBe(0);
});
