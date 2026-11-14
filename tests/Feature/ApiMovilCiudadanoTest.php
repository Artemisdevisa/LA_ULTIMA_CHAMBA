<?php

use App\Models\CoordenadaRecorrido;
use App\Models\CoordenadasZona;
use App\Models\Funcion;
use App\Models\Personal;
use App\Models\Programacion;
use App\Models\Recorrido;
use App\Models\Resena;
use App\Models\Turno;
use App\Models\User;
use App\Models\Vehiculo;
use App\Models\Zona;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

// Lunes 2 de noviembre de 2026, 07:00
beforeEach(fn () => Carbon::setTestNow('2026-11-02 07:00:00'));
afterEach(fn () => Carbon::setTestNow());

/**
 * Zona cuadrada alrededor de (lat, lng), de unos 1,1 km de lado.
 */
function zonaCuadradaDeCiudadano(string $nombre, float $latitud = -6.77, float $longitud = -79.84): Zona
{
    $zona = Zona::factory()->create(['nombre' => $nombre, 'estado' => true]);
    $esquinas = [[0.005, -0.005], [0.005, 0.005], [-0.005, 0.005], [-0.005, -0.005]];

    foreach ($esquinas as $orden => [$dLat, $dLng]) {
        CoordenadasZona::create(['zona_id' => $zona->id, 'latitud' => $latitud + $dLat, 'longitud' => $longitud + $dLng, 'orden_punto' => $orden + 1]);
    }

    return $zona;
}

function ciudadanoDeApp(Zona $zona, array $atributos = []): User
{
    return User::factory()->create(array_merge([
        'email' => 'vecino@correo.pe',
        'password' => 'secreto123',
        'activo' => true,
        'zona_id' => $zona->id,
        'distrito_id' => $zona->distrito_id,
    ], $atributos));
}

/**
 * Programación de lunes a viernes en noviembre, con un registro por día (como la crea el panel).
 */
function programacionDeZonaCiudadano(Zona $zona): Programacion
{
    $funcion = Funcion::firstOrCreate(['nombre' => 'Conductor'], ['descripcion' => 'Conduce', 'acceso_app' => true, 'requiere_cuenta' => true]);
    $conductor = Personal::factory()->create(['funcion_id' => $funcion->id, 'activo' => true]);

    $programacion = Programacion::create([
        'zona_id' => $zona->id,
        'vehiculo_id' => Vehiculo::factory()->create(['estado' => true])->id,
        'conductor_id' => $conductor->id,
        'turno_id' => Turno::create(['nombre' => 'Mañana', 'hora_inicio' => '06:00:00', 'hora_fin' => '14:00:00'])->id,
        'dias_semana' => ['Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes'],
        'fecha_inicio' => '2026-11-02',
        'fecha_termino' => '2026-11-30',
        'estado' => Programacion::ESTADO_PENDIENTE,
    ]);
    $programacion->generarDias();

    return $programacion;
}

function diaDeProgramacionCiudadano(Programacion $programacion, string $fecha): Recorrido
{
    return $programacion->recorridos()->whereDate('fecha_ejecucion', $fecha)->firstOrFail();
}

it('registra un ciudadano con su zona y devuelve un token', function () {
    $zona = zonaCuadradaDeCiudadano('Zona Norte');

    $this->postJson(route('api.movil.ciudadano.registro'), [
        'dni' => '45678912',
        'nombres' => 'Ana',
        'apellidos' => 'Torres Díaz',
        'email' => 'Ana@Correo.pe',
        'password' => 'secreto123',
        'zona_id' => $zona->id,
    ])
        ->assertCreated()
        ->assertJsonStructure(['token', 'ciudadano' => ['id', 'nombre', 'dni', 'email', 'zona' => ['id', 'nombre']]])
        ->assertJsonPath('ciudadano.nombre', 'Ana Torres Díaz')
        ->assertJsonPath('ciudadano.email', 'ana@correo.pe')
        ->assertJsonPath('ciudadano.zona.nombre', 'Zona Norte');

    expect(User::firstWhere('dni', '45678912'))
        ->zona_id->toBe($zona->id)
        ->distrito_id->toBe($zona->distrito_id);
});

it('valida el registro: dni de 8 digitos, dni y correo unicos y zona activa', function () {
    $zona = zonaCuadradaDeCiudadano('Zona Norte');
    $inactiva = zonaCuadradaDeCiudadano('Zona Cerrada');
    $inactiva->update(['estado' => false]);
    ciudadanoDeApp($zona, ['dni' => '11111111']);

    $this->postJson(route('api.movil.ciudadano.registro'), [
        'dni' => '11111111',
        'nombres' => 'Ana',
        'apellidos' => 'Torres',
        'email' => 'vecino@correo.pe',
        'password' => 'corta',
        'zona_id' => $inactiva->id,
    ])->assertUnprocessable()->assertJsonValidationErrors(['dni', 'email', 'password', 'zona_id']);

    $this->postJson(route('api.movil.ciudadano.registro'), ['dni' => '123'])->assertJsonValidationErrors('dni');
});

it('inicia sesion como ciudadano y rechaza credenciales incorrectas o cuentas desactivadas', function () {
    $zona = zonaCuadradaDeCiudadano('Zona Norte');
    ciudadanoDeApp($zona);
    ciudadanoDeApp($zona, ['email' => 'inactivo@correo.pe', 'activo' => false]);

    $this->postJson(route('api.movil.ciudadano.login'), ['email' => 'vecino@correo.pe', 'password' => 'secreto123'])
        ->assertOk()
        ->assertJsonStructure(['token', 'ciudadano' => ['id', 'nombre', 'zona']]);

    $this->postJson(route('api.movil.ciudadano.login'), ['email' => 'vecino@correo.pe', 'password' => 'otra'])->assertUnauthorized();
    $this->postJson(route('api.movil.ciudadano.login'), ['email' => 'inactivo@correo.pe', 'password' => 'secreto123'])->assertForbidden();
});

it('no deja que un token de ciudadano use las rutas del conductor ni al reves', function () {
    $zona = zonaCuadradaDeCiudadano('Zona Norte');
    Sanctum::actingAs(ciudadanoDeApp($zona));
    $this->getJson(route('api.movil.programaciones'))->assertForbidden();

    $funcion = Funcion::firstOrCreate(['nombre' => 'Conductor'], ['descripcion' => 'Conduce', 'acceso_app' => true, 'requiere_cuenta' => true]);
    Sanctum::actingAs(Personal::factory()->create(['funcion_id' => $funcion->id, 'activo' => true]));
    $this->getJson(route('api.movil.ciudadano.programaciones'))->assertForbidden();
});

it('lista las zonas activas con su perimetro y encuentra la zona segun la ubicacion', function () {
    zonaCuadradaDeCiudadano('Zona Norte', -6.77, -79.84);
    zonaCuadradaDeCiudadano('Zona Sur', -6.79, -79.84);

    $this->getJson(route('api.movil.ciudadano.zonas'))
        ->assertOk()
        ->assertJsonCount(2, 'zonas')
        ->assertJsonCount(4, 'zonas.0.perimetro');

    $this->getJson(route('api.movil.ciudadano.zonas.ubicar', ['latitud' => -6.791, 'longitud' => -79.841]))
        ->assertOk()
        ->assertJsonPath('zona.nombre', 'Zona Sur');

    $this->getJson(route('api.movil.ciudadano.zonas.ubicar', ['latitud' => -6.70, 'longitud' => -79.70]))
        ->assertNotFound()
        ->assertJsonPath('zona', null);
});

it('cambia la zona del ciudadano', function () {
    $norte = zonaCuadradaDeCiudadano('Zona Norte');
    $sur = zonaCuadradaDeCiudadano('Zona Sur', -6.79, -79.84);
    Sanctum::actingAs(ciudadanoDeApp($norte));

    $this->putJson(route('api.movil.ciudadano.zona'), ['zona_id' => $sur->id])
        ->assertOk()
        ->assertJsonPath('ciudadano.zona.nombre', 'Zona Sur');
});

it('lista los dias de recoleccion de la zona del ciudadano en el mes, sin los de otras zonas', function () {
    $norte = zonaCuadradaDeCiudadano('Zona Norte');
    programacionDeZonaCiudadano($norte);
    programacionDeZonaCiudadano(zonaCuadradaDeCiudadano('Zona Sur', -6.79, -79.84));
    Sanctum::actingAs(ciudadanoDeApp($norte));

    $this->getJson(route('api.movil.ciudadano.programaciones', ['mes' => '2026-11']))
        ->assertOk()
        ->assertJsonPath('mes', '2026-11')
        ->assertJsonCount(21, 'programaciones') // días hábiles del 2 al 30 de noviembre
        ->assertJsonPath('programaciones.0.fecha', '2026-11-02')
        ->assertJsonPath('programaciones.0.estado', 'pendiente')
        ->assertJsonPath('programaciones.0.zona.nombre', 'Zona Norte')
        ->assertJsonPath('programaciones.0.turno.hora_inicio', '06:00');

    $this->getJson(route('api.movil.ciudadano.programaciones', ['mes' => '2026-12']))
        ->assertOk()
        ->assertJsonCount(0, 'programaciones');
});

it('pide elegir zona antes de ver programaciones', function () {
    Sanctum::actingAs(User::factory()->create(['activo' => true]));

    $this->getJson(route('api.movil.ciudadano.programaciones'))->assertStatus(409);
});

it('muestra el detalle y el seguimiento en vivo de un recorrido de su zona', function () {
    $norte = zonaCuadradaDeCiudadano('Zona Norte');
    $dia = diaDeProgramacionCiudadano(programacionDeZonaCiudadano($norte), '2026-11-02');
    $dia->update(['estado' => 'en_curso', 'hora_inicio_real' => now()]);
    $primero = CoordenadaRecorrido::create(['recorrido_id' => $dia->id, 'latitud' => -6.7701, 'longitud' => -79.8401, 'registrado_en' => now()]);
    CoordenadaRecorrido::create(['recorrido_id' => $dia->id, 'latitud' => -6.7705, 'longitud' => -79.8405, 'registrado_en' => now()->addSeconds(5)]);
    Sanctum::actingAs(ciudadanoDeApp($norte));

    $this->getJson(route('api.movil.ciudadano.recorridos.detalle', $dia))
        ->assertOk()
        ->assertJsonPath('recorrido.estado', 'en_curso')
        ->assertJsonCount(4, 'recorrido.zona.perimetro')
        ->assertJsonCount(2, 'recorrido.coordenadas')
        ->assertJsonPath('recorrido.puede_calificar', false);

    $this->getJson(route('api.movil.ciudadano.recorridos.seguimiento', ['recorrido' => $dia, 'despues_de' => $primero->id]))
        ->assertOk()
        ->assertJsonCount(1, 'coordenadas')
        ->assertJsonPath('ultima.latitud', -6.7705);
});

it('no muestra recorridos de otra zona', function () {
    $dia = diaDeProgramacionCiudadano(programacionDeZonaCiudadano(zonaCuadradaDeCiudadano('Zona Sur', -6.79, -79.84)), '2026-11-02');
    Sanctum::actingAs(ciudadanoDeApp(zonaCuadradaDeCiudadano('Zona Norte')));

    $this->getJson(route('api.movil.ciudadano.recorridos.detalle', $dia))->assertForbidden();
    $this->getJson(route('api.movil.ciudadano.recorridos.seguimiento', $dia))->assertForbidden();
    $this->postJson(route('api.movil.ciudadano.recorridos.calificar', $dia), ['calificacion' => 5])->assertForbidden();
});

it('califica un recorrido finalizado una sola vez', function () {
    $norte = zonaCuadradaDeCiudadano('Zona Norte');
    $programacion = programacionDeZonaCiudadano($norte);
    $finalizado = diaDeProgramacionCiudadano($programacion, '2026-11-02');
    $finalizado->update(['estado' => 'completado', 'hora_inicio_real' => now(), 'hora_fin_real' => now()->addHours(7)]);
    $pendiente = diaDeProgramacionCiudadano($programacion, '2026-11-03');
    $ciudadano = ciudadanoDeApp($norte);
    Sanctum::actingAs($ciudadano);

    $this->postJson(route('api.movil.ciudadano.recorridos.calificar', $pendiente), ['calificacion' => 5])->assertStatus(409);
    $this->postJson(route('api.movil.ciudadano.recorridos.calificar', $finalizado), ['calificacion' => 6])->assertJsonValidationErrors('calificacion');

    $this->postJson(route('api.movil.ciudadano.recorridos.calificar', $finalizado), ['calificacion' => 4, 'comentario' => ' Llegaron a tiempo. '])
        ->assertCreated()
        ->assertJsonPath('resena.comentario', 'Llegaron a tiempo.');

    $this->postJson(route('api.movil.ciudadano.recorridos.calificar', $finalizado), ['calificacion' => 5])->assertStatus(409);

    expect(Resena::where('recorrido_id', $finalizado->id)->first())
        ->usuario_id->toBe($ciudadano->id)
        ->zona_id->toBe($norte->id)
        ->calificacion->toBe(4);
});

it('lista el historial de recorridos finalizados de la zona con su calificacion promedio', function () {
    $norte = zonaCuadradaDeCiudadano('Zona Norte');
    $programacion = programacionDeZonaCiudadano($norte);
    $finalizado = diaDeProgramacionCiudadano($programacion, '2026-11-02');
    $finalizado->update(['estado' => 'completado', 'hora_inicio_real' => now(), 'hora_fin_real' => now()->addHours(7)]);
    $ciudadano = ciudadanoDeApp($norte);
    $vecino = ciudadanoDeApp($norte, ['email' => 'otro@correo.pe']);
    Resena::create(['usuario_id' => $ciudadano->id, 'zona_id' => $norte->id, 'recorrido_id' => $finalizado->id, 'calificacion' => 4]);
    Resena::create(['usuario_id' => $vecino->id, 'zona_id' => $norte->id, 'recorrido_id' => $finalizado->id, 'calificacion' => 5]);
    Sanctum::actingAs($ciudadano);

    $this->getJson(route('api.movil.ciudadano.recorridos.historial'))
        ->assertOk()
        ->assertJsonCount(1, 'recorridos')
        ->assertJsonPath('recorridos.0.fecha', '2026-11-02')
        ->assertJsonPath('recorridos.0.calificacion_promedio', 4.5)
        ->assertJsonPath('recorridos.0.total_calificaciones', 2)
        ->assertJsonPath('recorridos.0.mi_calificacion', 4);
});
