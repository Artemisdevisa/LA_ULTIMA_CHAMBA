<?php

use App\Models\Personal;
use App\Models\Programacion;
use App\Models\Turno;
use App\Models\Vehiculo;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->actingAs(Personal::factory()->conAccesoPanelWeb()->create(), 'personal');
});

it('muestra el listado de turnos', function () {
    Turno::create([
        'nombre' => 'Turno Mañana',
        'hora_inicio' => '07:00:00',
        'hora_fin' => '15:00:00',
    ]);

    $this->get(route('panel.turnos.index'))
        ->assertOk()
        ->assertSee('Turno Mañana')
        ->assertSee('07:00')
        ->assertSee('15:00');
});

it('permite buscar turnos por nombre', function () {
    Turno::create(['nombre' => 'Turno Matutino', 'hora_inicio' => '06:00:00', 'hora_fin' => '14:00:00']);
    Turno::create(['nombre' => 'Turno Nocturno', 'hora_inicio' => '22:00:00', 'hora_fin' => '06:00:00']);

    $this->get(route('panel.turnos.index', ['q' => 'Matutino']))
        ->assertOk()
        ->assertSee('Turno Matutino')
        ->assertDontSee('Turno Nocturno');
});

it('registra un nuevo turno correctamente', function () {
    $this->post(route('panel.turnos.store'), [
        'nombre' => 'Turno Vespertino',
        'hora_inicio' => '14:00',
        'hora_fin' => '22:00',
    ])->assertRedirect(route('panel.turnos.index'))
        ->assertSessionHas('exito', 'Turno registrado correctamente.');

    $this->assertDatabaseHas('turnos', [
        'nombre' => 'Turno Vespertino',
    ]);
});

it('valida campos obligatorios y formato de horas al registrar turno', function () {
    $this->post(route('panel.turnos.store'), [
        'nombre' => '',
        'hora_inicio' => 'invalido',
        'hora_fin' => '99:99',
    ])->assertSessionHasErrors(['nombre', 'hora_inicio', 'hora_fin']);
});

it('no permite registrar turnos con nombre duplicado', function () {
    Turno::create(['nombre' => 'Turno Duplicado', 'hora_inicio' => '08:00:00', 'hora_fin' => '16:00:00']);

    $this->post(route('panel.turnos.store'), [
        'nombre' => 'Turno Duplicado',
        'hora_inicio' => '10:00',
        'hora_fin' => '18:00',
    ])->assertSessionHasErrors(['nombre']);
});

it('actualiza un turno existente', function () {
    $turno = Turno::create(['nombre' => 'Turno Antiguo', 'hora_inicio' => '08:00:00', 'hora_fin' => '16:00:00']);

    $this->put(route('panel.turnos.update', $turno), [
        'nombre' => 'Turno Modificado',
        'hora_inicio' => '09:00',
        'hora_fin' => '17:00',
    ])->assertRedirect(route('panel.turnos.index'))
        ->assertSessionHas('exito', 'Turno actualizado correctamente.');

    expect($turno->fresh()->nombre)->toBe('Turno Modificado');
});

it('permite guardar un turno manteniendo su propio nombre en update', function () {
    $turno = Turno::create(['nombre' => 'Turno Mismo Nombre', 'hora_inicio' => '08:00:00', 'hora_fin' => '16:00:00']);

    $this->put(route('panel.turnos.update', $turno), [
        'nombre' => 'Turno Mismo Nombre',
        'hora_inicio' => '08:30',
        'hora_fin' => '16:30',
    ])->assertRedirect(route('panel.turnos.index'))
        ->assertSessionHasNoErrors();
});

it('elimina un turno que no tiene programaciones', function () {
    $turno = Turno::create(['nombre' => 'Turno A Eliminar', 'hora_inicio' => '08:00:00', 'hora_fin' => '16:00:00']);

    $this->delete(route('panel.turnos.destroy', $turno))
        ->assertRedirect(route('panel.turnos.index'))
        ->assertSessionHas('exito', 'Turno eliminado correctamente.');

    $this->assertDatabaseMissing('turnos', ['id' => $turno->id]);
});

it('impide eliminar un turno si tiene programaciones asociadas', function () {
    $turno = Turno::create(['nombre' => 'Turno Ocupado', 'hora_inicio' => '08:00:00', 'hora_fin' => '16:00:00']);
    $vehiculo = Vehiculo::factory()->create();
    $conductor = Personal::factory()->create();

    Programacion::create([
        'zona_id' => 1,
        'vehiculo_id' => $vehiculo->id,
        'conductor_id' => $conductor->id,
        'turno_id' => $turno->id,
        'dias_semana' => 'L-M',
        'fecha_inicio' => '2026-10-01',
        'fecha_termino' => '2026-10-31',
    ]);

    $this->delete(route('panel.turnos.destroy', $turno))
        ->assertSessionHas('error', 'No se puede eliminar un turno que tiene programaciones asociadas.');

    $this->assertDatabaseHas('turnos', ['id' => $turno->id]);
});
