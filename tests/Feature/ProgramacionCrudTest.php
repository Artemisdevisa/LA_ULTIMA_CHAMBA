<?php

use App\Models\Distrito;
use App\Models\Funcion;
use App\Models\Personal;
use App\Models\Programacion;
use App\Models\Recorrido;
use App\Models\Turno;
use App\Models\User;
use App\Models\Vehiculo;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function crearEntidadesBase(): array
{
    $funcionConductor = Funcion::firstOrCreate(['nombre' => 'Conductor'], ['descripcion' => 'Conduce']);
    $funcionAyudante = Funcion::firstOrCreate(['nombre' => 'Ayudante'], ['descripcion' => 'Ayuda']);

    $conductor = Personal::factory()->create(['funcion_id' => $funcionConductor->id]);
    $ayudante = Personal::factory()->create(['funcion_id' => $funcionAyudante->id]);
    $vehiculo = Vehiculo::factory()->create(['estado' => true]);
    $turno = Turno::create(['nombre' => 'Mañana', 'hora_inicio' => '07:00:00', 'hora_fin' => '15:00:00']);
    $zona = Distrito::factory()->create();

    return compact('conductor', 'ayudante', 'vehiculo', 'turno', 'zona');
}

it('redirecciona a login si el usuario no esta autenticado', function () {
    $this->get(route('panel.programaciones.index'))
        ->assertRedirect(route('login'));
});

it('muestra el listado de programaciones y sus catalogos a un usuario autenticado', function () {
    $user = User::factory()->create();
    $base = crearEntidadesBase();

    Programacion::create([
        'zona_id' => $base['zona']->id,
        'vehiculo_id' => $base['vehiculo']->id,
        'conductor_id' => $base['conductor']->id,
        'ayudante_id' => $base['ayudante']->id,
        'turno_id' => $base['turno']->id,
        'dias_semana' => 'L-M-V',
        'fecha_inicio' => '2026-10-01',
        'fecha_termino' => '2026-10-31',
    ]);

    $this->actingAs($user)
        ->get(route('panel.programaciones.index'))
        ->assertOk()
        ->assertSee($base['turno']->nombre)
        ->assertSee($base['vehiculo']->placa)
        ->assertSee($base['conductor']->nombres);
});

it('filtra conductores y ayudantes estrictamente por su funcion', function () {
    $user = User::factory()->create();
    $base = crearEntidadesBase();

    $funcionOtro = Funcion::firstOrCreate(['nombre' => 'Barrendero'], ['descripcion' => 'Limpia']);
    $personalOtro = Personal::factory()->create([
        'funcion_id' => $funcionOtro->id,
        'nombres' => 'EmpleadoExterno',
    ]);

    $respuesta = $this->actingAs($user)->get(route('panel.programaciones.index'));

    $conductores = $respuesta->viewData('conductores');
    $ayudantes = $respuesta->viewData('ayudantes');

    expect($conductores->pluck('id'))->toContain($base['conductor']->id)
        ->and($conductores->pluck('id'))->not->toContain($personalOtro->id)
        ->and($ayudantes->pluck('id'))->toContain($base['ayudante']->id)
        ->and($ayudantes->pluck('id'))->not->toContain($personalOtro->id);
});

it('registra una nueva programacion con datos validos', function () {
    $user = User::factory()->create();
    $base = crearEntidadesBase();

    $this->actingAs($user)
        ->post(route('panel.programaciones.store'), [
            'zona_id' => $base['zona']->id,
            'vehiculo_id' => $base['vehiculo']->id,
            'conductor_id' => $base['conductor']->id,
            'ayudante_id' => $base['ayudante']->id,
            'turno_id' => $base['turno']->id,
            'dias_semana' => 'Lun - Sab',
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
});

it('valida campos obligatorios y fechas coherentes', function () {
    $user = User::factory()->create();
    $base = crearEntidadesBase();

    $this->actingAs($user)
        ->post(route('panel.programaciones.store'), [
            'zona_id' => '',
            'vehiculo_id' => '',
            'conductor_id' => $base['conductor']->id,
            'ayudante_id' => $base['conductor']->id,
            'turno_id' => '',
            'dias_semana' => '',
            'fecha_inicio' => '2026-10-15',
            'fecha_termino' => '2026-10-01',
        ])
        ->assertSessionHasErrors([
            'zona_id',
            'vehiculo_id',
            'turno_id',
            'dias_semana',
            'ayudante_id',
            'fecha_termino',
        ]);
});

it('no permite registrar el mismo vehiculo en el mismo turno y fecha', function () {
    $user = User::factory()->create();
    $base = crearEntidadesBase();

    Programacion::create([
        'zona_id' => $base['zona']->id,
        'vehiculo_id' => $base['vehiculo']->id,
        'conductor_id' => $base['conductor']->id,
        'ayudante_id' => null,
        'turno_id' => $base['turno']->id,
        'dias_semana' => 'L-M',
        'fecha_inicio' => '2026-10-01',
        'fecha_termino' => '2026-10-31',
    ]);

    $otroConductor = Personal::factory()->create(['funcion_id' => $base['conductor']->funcion_id]);

    $this->actingAs($user)
        ->post(route('panel.programaciones.store'), [
            'zona_id' => $base['zona']->id,
            'vehiculo_id' => $base['vehiculo']->id,
            'conductor_id' => $otroConductor->id,
            'ayudante_id' => null,
            'turno_id' => $base['turno']->id,
            'dias_semana' => 'V-S',
            'fecha_inicio' => '2026-10-01',
            'fecha_termino' => '2026-10-31',
        ])
        ->assertSessionHasErrors(['vehiculo_id']);
});

it('no permite registrar al mismo conductor en el mismo turno y fecha', function () {
    $user = User::factory()->create();
    $base = crearEntidadesBase();

    Programacion::create([
        'zona_id' => $base['zona']->id,
        'vehiculo_id' => $base['vehiculo']->id,
        'conductor_id' => $base['conductor']->id,
        'ayudante_id' => null,
        'turno_id' => $base['turno']->id,
        'dias_semana' => 'L-M',
        'fecha_inicio' => '2026-10-01',
        'fecha_termino' => '2026-10-31',
    ]);

    $otroVehiculo = Vehiculo::factory()->create(['estado' => true]);

    $this->actingAs($user)
        ->post(route('panel.programaciones.store'), [
            'zona_id' => $base['zona']->id,
            'vehiculo_id' => $otroVehiculo->id,
            'conductor_id' => $base['conductor']->id,
            'ayudante_id' => null,
            'turno_id' => $base['turno']->id,
            'dias_semana' => 'V-S',
            'fecha_inicio' => '2026-10-01',
            'fecha_termino' => '2026-10-31',
        ])
        ->assertSessionHasErrors(['conductor_id']);
});

it('actualiza una programacion existente respetando su propia asignacion', function () {
    $user = User::factory()->create();
    $base = crearEntidadesBase();

    $programacion = Programacion::create([
        'zona_id' => $base['zona']->id,
        'vehiculo_id' => $base['vehiculo']->id,
        'conductor_id' => $base['conductor']->id,
        'ayudante_id' => $base['ayudante']->id,
        'turno_id' => $base['turno']->id,
        'dias_semana' => 'L-M-V',
        'fecha_inicio' => '2026-10-01',
        'fecha_termino' => '2026-10-31',
    ]);

    $this->actingAs($user)
        ->put(route('panel.programaciones.update', $programacion), [
            'zona_id' => $base['zona']->id,
            'vehiculo_id' => $base['vehiculo']->id,
            'conductor_id' => $base['conductor']->id,
            'ayudante_id' => $base['ayudante']->id,
            'turno_id' => $base['turno']->id,
            'dias_semana' => 'L-M-M-J-V-S',
            'fecha_inicio' => '2026-10-01',
            'fecha_termino' => '2026-11-15',
        ])
        ->assertRedirect(route('panel.programaciones.index'))
        ->assertSessionHas('exito', 'Programación actualizada correctamente.');

    expect($programacion->fresh()->dias_semana)->toBe('L-M-M-J-V-S');
});

it('elimina una programacion que no tiene recorridos', function () {
    $user = User::factory()->create();
    $base = crearEntidadesBase();

    $programacion = Programacion::create([
        'zona_id' => $base['zona']->id,
        'vehiculo_id' => $base['vehiculo']->id,
        'conductor_id' => $base['conductor']->id,
        'turno_id' => $base['turno']->id,
        'dias_semana' => 'L-M',
        'fecha_inicio' => '2026-10-01',
        'fecha_termino' => '2026-10-31',
    ]);

    $this->actingAs($user)
        ->delete(route('panel.programaciones.destroy', $programacion))
        ->assertRedirect(route('panel.programaciones.index'))
        ->assertSessionHas('exito', 'Programación eliminada correctamente.');

    $this->assertDatabaseMissing('programaciones', ['id' => $programacion->id]);
});

it('impide eliminar una programacion si tiene recorridos vinculados', function () {
    $user = User::factory()->create();
    $base = crearEntidadesBase();

    $programacion = Programacion::create([
        'zona_id' => $base['zona']->id,
        'vehiculo_id' => $base['vehiculo']->id,
        'conductor_id' => $base['conductor']->id,
        'turno_id' => $base['turno']->id,
        'dias_semana' => 'L-M',
        'fecha_inicio' => '2026-10-01',
        'fecha_termino' => '2026-10-31',
    ]);

    Recorrido::create([
        'programacion_id' => $programacion->id,
        'fecha_ejecucion' => '2026-10-05',
        'conductor_id' => $base['conductor']->id,
    ]);

    $this->actingAs($user)
        ->delete(route('panel.programaciones.destroy', $programacion))
        ->assertSessionHas('error', 'No se puede eliminar una programación que tiene recorridos registrados.');

    $this->assertDatabaseHas('programaciones', ['id' => $programacion->id]);
});
