<?php

use App\Models\Funcion;
use App\Models\Personal;
use Database\Seeders\FuncionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('crea una función personalizada aunque se intente marcar como predefinida', function () {
    $this->post(route('panel.personal.funciones.store'), [
        'nombre' => 'Supervisor',
        'descripcion' => 'Supervisa el recorrido',
        'es_predefinida' => 1,
    ])->assertRedirect(route('panel.personal.funciones.index'));

    $funcion = Funcion::where('nombre', 'Supervisor')->firstOrFail();
    expect($funcion->es_predefinida)->toBeFalse();
});

it('no permite nombres de función repetidos', function () {
    Funcion::factory()->create(['nombre' => 'Supervisor']);

    $this->post(route('panel.personal.funciones.store'), ['nombre' => 'Supervisor'])
        ->assertSessionHasErrors('nombre');
});

it('permite guardar una función sin cambiar su nombre', function () {
    $funcion = Funcion::factory()->create(['nombre' => 'Supervisor']);

    $this->put(route('panel.personal.funciones.update', $funcion), [
        'nombre' => 'Supervisor',
        'descripcion' => 'Nueva descripción',
    ])->assertSessionHasNoErrors();

    expect($funcion->fresh()->descripcion)->toBe('Nueva descripción');
});

it('elimina una función personalizada sin personal', function () {
    $funcion = Funcion::factory()->create();

    $this->delete(route('panel.personal.funciones.destroy', $funcion))
        ->assertRedirect(route('panel.personal.funciones.index'));

    $this->assertModelMissing($funcion);
});

it('no elimina una función predefinida', function () {
    $funcion = Funcion::factory()->predefinida()->create();

    $this->delete(route('panel.personal.funciones.destroy', $funcion))
        ->assertSessionHas('error');

    $this->assertModelExists($funcion);
});

it('no elimina una función que tiene personal asignado', function () {
    $funcion = Funcion::factory()->create();
    Personal::factory()->for($funcion)->create();

    $this->delete(route('panel.personal.funciones.destroy', $funcion))
        ->assertSessionHas('error');

    $this->assertModelExists($funcion);
});

it('el seeder crea Conductor y Ayudante como predefinidas sin duplicarlas', function () {
    $this->seed(FuncionSeeder::class);
    $this->seed(FuncionSeeder::class);

    expect(Funcion::where('es_predefinida', true)->pluck('nombre')->all())
        ->toEqualCanonicalizing(['Conductor', 'Ayudante']);
});

it('no permite renombrar una funcion predefinida pero si cambiar su descripcion', function () {
    $conductor = Funcion::factory()->predefinida()->create(['nombre' => 'Conductor', 'descripcion' => 'Conduce']);

    $this->put(route('panel.personal.funciones.update', $conductor), ['nombre' => 'Chofer', 'descripcion' => 'Conduce'])
        ->assertSessionHasErrors('nombre');
    expect($conductor->fresh()->nombre)->toBe('Conductor');

    $this->put(route('panel.personal.funciones.update', $conductor), ['nombre' => 'Conductor', 'descripcion' => 'Nueva descripción'])
        ->assertSessionHasNoErrors();
    expect($conductor->fresh()->descripcion)->toBe('Nueva descripción');
});
