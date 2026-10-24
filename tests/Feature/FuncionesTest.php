<?php

use App\Models\Funcion;
use App\Models\Personal;
use Database\Seeders\FuncionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->actingAs(Personal::factory()->conAccesoPanelWeb()->create(), 'personal');
});

it('muestra la lista de funciones', function () {
    Funcion::factory()->create(['nombre' => 'Barrendero']);

    $this->get(route('panel.personal.funciones.index'))->assertOk()->assertSee('tablaFunciones');

    $this->getJson(route('panel.personal.funciones.index'))
        ->assertOk()
        ->assertJsonPath('data.0.nombre', 'Barrendero')
        ->assertJsonPath('data.0.tipo', 'Personalizada');
});

it('guarda, cambia el estado y elimina por JSON, y devuelve los errores como JSON', function () {
    $this->postJson(route('panel.personal.funciones.store'), ['nombre' => 'Supervisor'])->assertCreated()->assertJsonStructure(['message']);

    $funcion = Funcion::where('nombre', 'Supervisor')->firstOrFail();

    $this->postJson(route('panel.personal.funciones.store'), ['nombre' => 'Supervisor'])->assertUnprocessable()->assertJsonValidationErrors('nombre');
    $this->patchJson(route('panel.personal.funciones.estado', $funcion))->assertOk();
    expect($funcion->fresh()->activo)->toBeFalse();
    $this->deleteJson(route('panel.personal.funciones.destroy', $funcion))->assertOk();
    $this->assertSoftDeleted($funcion);
});

it('no renombra una función predefinida y lo avisa como error de validación', function () {
    $funcion = Funcion::factory()->predefinida()->create(['nombre' => 'Conductor']);

    $this->putJson(route('panel.personal.funciones.update', $funcion), ['nombre' => 'Otro'])
        ->assertUnprocessable()->assertJsonValidationErrors('nombre');
});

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

    $this->assertSoftDeleted($funcion);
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
