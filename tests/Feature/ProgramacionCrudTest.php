<?php

use App\Models\Contrato;
use App\Models\Funcion;
use App\Models\Personal;
use App\Models\Programacion;
use App\Models\Recorrido;
use App\Models\Turno;
use App\Models\Vacacion;
use App\Models\Vehiculo;
use App\Models\Zona;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function crearEntidadesBase(): array
{
    $funcionConductor = Funcion::firstOrCreate(['nombre' => 'Conductor'], ['descripcion' => 'Conduce']);
    $funcionAyudante = Funcion::firstOrCreate(['nombre' => 'Ayudante'], ['descripcion' => 'Ayuda']);

    $conductor = Personal::factory()->create(['funcion_id' => $funcionConductor->id]);
    $ayudante = Personal::factory()->create(['funcion_id' => $funcionAyudante->id]);

    // Contratos vigentes de tipo no nombrado (contratado / permanente)
    Contrato::factory()->create([
        'personal_id' => $conductor->id,
        'tipo' => Contrato::TIPO_PERMANENTE,
        'fecha_inicio' => '2026-01-01',
        'fecha_termino' => null,
    ]);

    Contrato::factory()->create([
        'personal_id' => $ayudante->id,
        'tipo' => Contrato::TIPO_PERMANENTE,
        'fecha_inicio' => '2026-01-01',
        'fecha_termino' => null,
    ]);

    $vehiculo = Vehiculo::factory()->create(['estado' => true, 'capacidad_ocupantes' => 4]);
    $turno = Turno::create(['nombre' => 'Mañana', 'hora_inicio' => '07:00:00', 'hora_fin' => '15:00:00']);
    $zona = Zona::factory()->create();

    return compact('conductor', 'ayudante', 'vehiculo', 'turno', 'zona', 'funcionConductor', 'funcionAyudante');
}

it('redirecciona a login si el usuario no esta autenticado', function () {
    $this->get(route('panel.programaciones.index'))
        ->assertRedirect(route('login'));
});

it('muestra el listado de programaciones y sus catalogos a un usuario autenticado', function () {
    $user = Personal::factory()->conAccesoPanelWeb()->create();
    $base = crearEntidadesBase();

    $programacion = Programacion::create([
        'zona_id' => $base['zona']->id,
        'vehiculo_id' => $base['vehiculo']->id,
        'conductor_id' => $base['conductor']->id,
        'turno_id' => $base['turno']->id,
        'dias_semana' => ['Lunes', 'Miércoles', 'Viernes'],
        'fecha_inicio' => '2026-10-01',
        'fecha_termino' => '2026-10-31',
    ]);
    $programacion->ayudantes()->sync([$base['ayudante']->id]);

    $this->actingAs($user)
        ->get(route('panel.programaciones.index'))
        ->assertOk()
        ->assertSee($base['turno']->nombre)
        ->assertSee($base['vehiculo']->placa)
        ->assertSee($base['conductor']->nombres)
        ->assertSee($base['ayudante']->nombres);
});

it('filtra conductores y ayudantes contratados y por su funcion', function () {
    $user = Personal::factory()->conAccesoPanelWeb()->create();
    $base = crearEntidadesBase();

    // Personal de otra función
    $funcionOtro = Funcion::firstOrCreate(['nombre' => 'Barrendero'], ['descripcion' => 'Limpia']);
    $personalOtro = Personal::factory()->create(['funcion_id' => $funcionOtro->id]);
    Contrato::factory()->create(['personal_id' => $personalOtro->id, 'tipo' => Contrato::TIPO_PERMANENTE]);

    // Personal con función Conductor y contrato NOMBRADO (cualquier contrato lo hace disponible)
    $conductorNombrado = Personal::factory()->create(['funcion_id' => $base['funcionConductor']->id]);
    Contrato::factory()->create(['personal_id' => $conductorNombrado->id, 'tipo' => Contrato::TIPO_NOMBRADO]);

    $respuesta = $this->actingAs($user)->get(route('panel.programaciones.index'));

    $conductores = $respuesta->viewData('conductores');
    $ayudantes = $respuesta->viewData('ayudantes');

    expect($conductores->pluck('id'))->toContain($base['conductor']->id)
        ->and($conductores->pluck('id'))->not->toContain($personalOtro->id)
        ->and($conductores->pluck('id'))->toContain($conductorNombrado->id)
        ->and($ayudantes->pluck('id'))->toContain($base['ayudante']->id)
        ->and($ayudantes->pluck('id'))->not->toContain($personalOtro->id);
});

it('registra una nueva programacion con array de ayudantes y checkboxes de dias', function () {
    $user = Personal::factory()->conAccesoPanelWeb()->create();
    $base = crearEntidadesBase();

    // Crear un segundo ayudante para probar múltiples
    $segundoAyudante = Personal::factory()->create(['funcion_id' => $base['funcionAyudante']->id]);
    Contrato::factory()->create([
        'personal_id' => $segundoAyudante->id,
        'tipo' => Contrato::TIPO_PERMANENTE,
        'fecha_inicio' => '2026-01-01',
    ]);

    $this->actingAs($user)
        ->post(route('panel.programaciones.store'), [
            'zona_id' => $base['zona']->id,
            'vehiculo_id' => $base['vehiculo']->id,
            'conductor_id' => $base['conductor']->id,
            'ayudantes' => [$base['ayudante']->id, $segundoAyudante->id],
            'turno_id' => $base['turno']->id,
            'dias_semana' => ['Lunes', 'Miércoles', 'Viernes'],
            'fecha_inicio' => '2026-10-01',
            'fecha_termino' => '2026-10-31',
        ])
        ->assertRedirect(route('panel.programaciones.index'))
        ->assertSessionHas('exito', 'Programación registrada correctamente.');

    $this->assertDatabaseHas('programaciones', [
        'zona_id' => $base['zona']->id,
        'vehiculo_id' => $base['vehiculo']->id,
        'conductor_id' => $base['conductor']->id,
    ]);

    $programacion = Programacion::where('conductor_id', $base['conductor']->id)->first();
    expect($programacion->ayudantes)->toHaveCount(2)
        ->and($programacion->dias_semana)->toBe(['Lunes', 'Miércoles', 'Viernes']);
});

it('no programa a personal sin contrato vigente durante todo el periodo', function () {
    $user = Personal::factory()->conAccesoPanelWeb()->create();
    $base = crearEntidadesBase();
    Contrato::query()->where('personal_id', $base['conductor']->id)->update(['fecha_termino' => '2026-10-15']);
    Contrato::query()->where('personal_id', $base['ayudante']->id)->delete();

    $this->actingAs($user)
        ->post(route('panel.programaciones.store'), [
            'zona_id' => $base['zona']->id,
            'vehiculo_id' => $base['vehiculo']->id,
            'conductor_id' => $base['conductor']->id,
            'ayudantes' => [$base['ayudante']->id],
            'turno_id' => $base['turno']->id,
            'dias_semana' => ['Lunes'],
            'fecha_inicio' => '2026-10-01',
            'fecha_termino' => '2026-10-31',
        ])
        ->assertSessionHasErrors(['conductor_id', 'ayudantes']);

    $this->assertDatabaseCount('programaciones', 0);
});

it('no programa a personal que esta de vacaciones dentro del periodo', function () {
    $user = Personal::factory()->conAccesoPanelWeb()->create();
    $base = crearEntidadesBase();
    Vacacion::factory()->create([
        'personal_id' => $base['conductor']->id,
        'anio' => 2026,
        'fecha_inicio' => '2026-10-10',
        'fecha_fin' => '2026-10-20',
    ]);

    $this->actingAs($user)
        ->post(route('panel.programaciones.store'), [
            'zona_id' => $base['zona']->id,
            'vehiculo_id' => $base['vehiculo']->id,
            'conductor_id' => $base['conductor']->id,
            'ayudantes' => [$base['ayudante']->id],
            'turno_id' => $base['turno']->id,
            'dias_semana' => ['Lunes'],
            'fecha_inicio' => '2026-10-01',
            'fecha_termino' => '2026-10-31',
        ])
        ->assertSessionHasErrors(['conductor_id'])
        ->assertSessionDoesntHaveErrors(['ayudantes']);

    $this->assertDatabaseCount('programaciones', 0);
});

it('valida campos obligatorios y exige al menos un ayudante', function () {

    $user = Personal::factory()->conAccesoPanelWeb()->create();
    $base = crearEntidadesBase();

    $this->actingAs($user)
        ->post(route('panel.programaciones.store'), [
            'zona_id' => '',
            'vehiculo_id' => '',
            'conductor_id' => $base['conductor']->id,
            'ayudantes' => [], // Vacío: debe fallar porque al menos 1 es obligatorio
            'turno_id' => '',
            'dias_semana' => [],
            'fecha_inicio' => '2026-10-15',
            'fecha_termino' => '2026-10-01',
        ])
        ->assertSessionHasErrors([
            'zona_id',
            'vehiculo_id',
            'turno_id',
            'dias_semana',
            'ayudantes',
            'fecha_termino',
        ]);
});

it('rechaza al conductor si no tiene contrato vigente no nombrado', function () {
    $user = Personal::factory()->conAccesoPanelWeb()->create();
    $base = crearEntidadesBase();

    $conductorSinContrato = Personal::factory()->create(['funcion_id' => $base['funcionConductor']->id]);

    $this->actingAs($user)
        ->post(route('panel.programaciones.store'), [
            'zona_id' => $base['zona']->id,
            'vehiculo_id' => $base['vehiculo']->id,
            'conductor_id' => $conductorSinContrato->id,
            'ayudantes' => [$base['ayudante']->id],
            'turno_id' => $base['turno']->id,
            'dias_semana' => ['Lunes'],
            'fecha_inicio' => '2026-10-01',
            'fecha_termino' => '2026-10-31',
        ])
        ->assertSessionHasErrors(['conductor_id']);
});

it('bloquea la programacion si el personal tiene vacaciones que se superponen con las fechas', function () {
    $user = Personal::factory()->conAccesoPanelWeb()->create();
    $base = crearEntidadesBase();

    // Crear vacaciones para el conductor que se superpongan con el turno
    Vacacion::factory()->create([
        'personal_id' => $base['conductor']->id,
        'fecha_inicio' => '2026-10-10',
        'fecha_fin' => '2026-10-20',
    ]);

    $this->actingAs($user)
        ->post(route('panel.programaciones.store'), [
            'zona_id' => $base['zona']->id,
            'vehiculo_id' => $base['vehiculo']->id,
            'conductor_id' => $base['conductor']->id,
            'ayudantes' => [$base['ayudante']->id],
            'turno_id' => $base['turno']->id,
            'dias_semana' => ['Lunes', 'Martes'],
            'fecha_inicio' => '2026-10-01',
            'fecha_termino' => '2026-10-31',
        ])
        ->assertSessionHasErrors(['conductor_id']);
});

it('rechaza programaciones duplicadas en mismo turno con vehiculo superpuesto', function () {
    $user = Personal::factory()->conAccesoPanelWeb()->create();
    $base = crearEntidadesBase();

    $prog1 = Programacion::create([
        'zona_id' => $base['zona']->id,
        'vehiculo_id' => $base['vehiculo']->id,
        'conductor_id' => $base['conductor']->id,
        'turno_id' => $base['turno']->id,
        'dias_semana' => ['Lunes'],
        'fecha_inicio' => '2031-10-01',
        'fecha_termino' => '2031-10-31',
    ]);
    $prog1->ayudantes()->sync([$base['ayudante']->id]);

    $otroConductor = Personal::factory()->create(['funcion_id' => $base['funcionConductor']->id]);
    Contrato::factory()->create(['personal_id' => $otroConductor->id, 'tipo' => Contrato::TIPO_PERMANENTE]);

    $otroAyudante = Personal::factory()->create(['funcion_id' => $base['funcionAyudante']->id]);
    Contrato::factory()->create(['personal_id' => $otroAyudante->id, 'tipo' => Contrato::TIPO_PERMANENTE]);

    // Mismo vehículo y mismo turno en fechas superpuestas
    $this->actingAs($user)
        ->post(route('panel.programaciones.store'), [
            'zona_id' => $base['zona']->id,
            'vehiculo_id' => $base['vehiculo']->id,
            'conductor_id' => $otroConductor->id,
            'ayudantes' => [$otroAyudante->id],
            'turno_id' => $base['turno']->id,
            'dias_semana' => ['Viernes'],
            'fecha_inicio' => '2031-10-15',
            'fecha_termino' => '2031-11-15',
        ])
        ->assertSessionHasErrors(['vehiculo_id']);
});

it('actualiza una programacion existente respetando su propia asignacion', function () {
    $user = Personal::factory()->conAccesoPanelWeb()->create();
    $base = crearEntidadesBase();

    $programacion = Programacion::create([
        'zona_id' => $base['zona']->id,
        'vehiculo_id' => $base['vehiculo']->id,
        'conductor_id' => $base['conductor']->id,
        'turno_id' => $base['turno']->id,
        'dias_semana' => ['Lunes', 'Miércoles'],
        'fecha_inicio' => '2026-10-01',
        'fecha_termino' => '2026-10-31',
    ]);
    $programacion->ayudantes()->sync([$base['ayudante']->id]);

    $this->actingAs($user)
        ->put(route('panel.programaciones.update', $programacion), [
            'zona_id' => $base['zona']->id,
            'vehiculo_id' => $base['vehiculo']->id,
            'conductor_id' => $base['conductor']->id,
            'ayudantes' => [$base['ayudante']->id],
            'turno_id' => $base['turno']->id,
            'dias_semana' => ['Lunes', 'Miércoles', 'Viernes'],
            'fecha_inicio' => '2026-10-01',
            'fecha_termino' => '2026-11-15',
        ])
        ->assertRedirect(route('panel.programaciones.index'))
        ->assertSessionHas('exito', 'Programación actualizada correctamente.');

    expect($programacion->fresh()->dias_semana)->toBe(['Lunes', 'Miércoles', 'Viernes']);
});

it('permite actualizacion masiva de turno o vehiculo para multiples programaciones', function () {
    $user = Personal::factory()->conAccesoPanelWeb()->create();
    $base = crearEntidadesBase();

    $prog1 = Programacion::create([
        'zona_id' => $base['zona']->id,
        'vehiculo_id' => $base['vehiculo']->id,
        'conductor_id' => $base['conductor']->id,
        'turno_id' => $base['turno']->id,
        'dias_semana' => ['Lunes'],
        'fecha_inicio' => '2031-10-01',
        'fecha_termino' => '2031-10-31',
    ]);

    $otroVehiculo = Vehiculo::factory()->create(['estado' => true]);
    $otroConductor = Personal::factory()->create(['funcion_id' => $base['funcionConductor']->id]);
    Contrato::factory()->create(['personal_id' => $otroConductor->id, 'tipo' => Contrato::TIPO_PERMANENTE]);

    $prog2 = Programacion::create([
        'zona_id' => $base['zona']->id,
        'vehiculo_id' => $otroVehiculo->id,
        'conductor_id' => $otroConductor->id,
        'turno_id' => $base['turno']->id,
        'dias_semana' => ['Martes'],
        'fecha_inicio' => '2031-10-01',
        'fecha_termino' => '2031-10-31',
    ]);

    $nuevoTurno = Turno::create(['nombre' => 'Noche', 'hora_inicio' => '22:00:00', 'hora_fin' => '06:00:00']);

    $this->actingAs($user)
        ->post(route('panel.programaciones.actualizacion-masiva'), [
            'programacion_ids' => [$prog1->id, $prog2->id],
            'turno_id' => $nuevoTurno->id,
        ])
        ->assertRedirect(route('panel.programaciones.index'))
        ->assertSessionHas('exito');

    expect($prog1->fresh()->turno_id)->toBe($nuevoTurno->id)
        ->and($prog2->fresh()->turno_id)->toBe($nuevoTurno->id);
});

it('endpoint datos-zona retorna vehiculos, personal y turnos en formato json', function () {
    $user = Personal::factory()->conAccesoPanelWeb()->create();
    $base = crearEntidadesBase();

    $this->actingAs($user)
        ->getJson(route('panel.programaciones.datos-zona', ['zona' => $base['zona']->id]))
        ->assertOk()
        ->assertJsonStructure([
            'zona',
            'vehiculos',
            'turnos',
            'conductores',
            'ayudantes',
        ]);
});

it('elimina una programacion que no tiene recorridos y desvincula sus ayudantes', function () {
    $user = Personal::factory()->conAccesoPanelWeb()->create();
    $base = crearEntidadesBase();

    $programacion = Programacion::create([
        'zona_id' => $base['zona']->id,
        'vehiculo_id' => $base['vehiculo']->id,
        'conductor_id' => $base['conductor']->id,
        'turno_id' => $base['turno']->id,
        'dias_semana' => ['Lunes'],
        'fecha_inicio' => '2026-10-01',
        'fecha_termino' => '2026-10-31',
    ]);
    $programacion->ayudantes()->sync([$base['ayudante']->id]);

    $this->actingAs($user)
        ->delete(route('panel.programaciones.destroy', $programacion))
        ->assertRedirect(route('panel.programaciones.index'))
        ->assertSessionHas('exito', 'Programación eliminada correctamente.');

    $this->assertDatabaseMissing('programaciones', ['id' => $programacion->id]);
    $this->assertDatabaseMissing('ayudante_programacion', ['programacion_id' => $programacion->id]);
});

it('impide eliminar una programacion si tiene recorridos vinculados', function () {
    $user = Personal::factory()->conAccesoPanelWeb()->create();
    $base = crearEntidadesBase();

    $programacion = Programacion::create([
        'zona_id' => $base['zona']->id,
        'vehiculo_id' => $base['vehiculo']->id,
        'conductor_id' => $base['conductor']->id,
        'turno_id' => $base['turno']->id,
        'dias_semana' => ['Lunes'],
        'fecha_inicio' => '2026-10-01',
        'fecha_termino' => '2026-10-31',
    ]);

    Recorrido::create([
        'programacion_id' => $programacion->id,
        'fecha_ejecucion' => '2026-10-05',
        'conductor_id' => $base['conductor']->id,
        'estado' => 'completado',
    ]);

    $this->actingAs($user)
        ->delete(route('panel.programaciones.destroy', $programacion))
        ->assertSessionHas('error', 'No se puede eliminar una programación que tiene recorridos iniciados o completados.');

    $this->assertDatabaseHas('programaciones', ['id' => $programacion->id]);
});
