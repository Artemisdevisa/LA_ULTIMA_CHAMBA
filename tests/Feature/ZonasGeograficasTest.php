<?php

use App\Models\Departamento;
use App\Models\Distrito;
use App\Models\Personal;
use App\Models\Provincia;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->actingAs(Personal::factory()->conAccesoPanelWeb()->create(), 'personal');
});

// ---------- Departamentos ----------

it('muestra la lista de departamentos', function () {
    Departamento::factory()->create(['nombre' => 'Lambayeque']);

    $this->get(route('panel.zonas.departamentos.index'))
        ->assertOk()
        ->assertSee('Lambayeque');
});

it('crea un departamento', function () {
    $this->post(route('panel.zonas.departamentos.store'), [
        'nombre' => 'Lambayeque',
        'codigo' => 'LAM',
    ])->assertRedirect(route('panel.zonas.departamentos.index'));

    $this->assertDatabaseHas('departamentos', ['nombre' => 'Lambayeque', 'codigo' => 'LAM']);
});

it('no permite departamentos con código repetido', function () {
    Departamento::factory()->create(['codigo' => 'LAM']);

    $this->post(route('panel.zonas.departamentos.store'), ['nombre' => 'Otro', 'codigo' => 'LAM'])
        ->assertSessionHasErrors('codigo');
});

it('actualiza un departamento', function () {
    $departamento = Departamento::factory()->create();

    $this->put(route('panel.zonas.departamentos.update', $departamento), [
        'nombre' => 'Piura',
        'codigo' => 'PIU',
    ])->assertSessionHasNoErrors();

    expect($departamento->fresh()->nombre)->toBe('Piura');
});

it('no elimina un departamento con provincias registradas', function () {
    $provincia = Provincia::factory()->create();

    $this->delete(route('panel.zonas.departamentos.destroy', $provincia->departamento))
        ->assertSessionHas('error');

    $this->assertModelExists($provincia->departamento);
});

it('elimina un departamento sin provincias', function () {
    $departamento = Departamento::factory()->create();

    $this->delete(route('panel.zonas.departamentos.destroy', $departamento))
        ->assertRedirect(route('panel.zonas.departamentos.index'));

    $this->assertModelMissing($departamento);
});

// ---------- Provincias ----------

it('muestra la lista de provincias', function () {
    Provincia::factory()->create(['nombre' => 'Chiclayo']);

    $this->get(route('panel.zonas.provincias.index'))
        ->assertOk()
        ->assertSee('Chiclayo');
});

it('crea una provincia asociada a un departamento', function () {
    $departamento = Departamento::factory()->create();

    $this->post(route('panel.zonas.provincias.store'), [
        'departamento_id' => $departamento->id,
        'nombre' => 'Chiclayo',
        'codigo' => 'CHI',
    ])->assertRedirect(route('panel.zonas.provincias.index'));

    $this->assertDatabaseHas('provincias', ['nombre' => 'Chiclayo', 'departamento_id' => $departamento->id]);
});

it('no crea una provincia sin departamento válido', function () {
    $this->post(route('panel.zonas.provincias.store'), [
        'departamento_id' => 999,
        'nombre' => 'Chiclayo',
        'codigo' => 'CHI',
    ])->assertSessionHasErrors('departamento_id');
});

it('no elimina una provincia con distritos registrados', function () {
    $distrito = Distrito::factory()->create();

    $this->delete(route('panel.zonas.provincias.destroy', $distrito->provincia))
        ->assertSessionHas('error');

    $this->assertModelExists($distrito->provincia);
});

// ---------- Distritos ----------

it('muestra la lista de distritos', function () {
    Distrito::factory()->create(['nombre' => 'José Leonardo Ortiz']);

    $this->get(route('panel.zonas.distritos.index'))
        ->assertOk()
        ->assertSee('José Leonardo Ortiz');
});

it('crea un distrito cuando la provincia pertenece al departamento seleccionado', function () {
    $provincia = Provincia::factory()->create();

    $this->post(route('panel.zonas.distritos.store'), [
        'departamento_id' => $provincia->departamento_id,
        'provincia_id' => $provincia->id,
        'nombre' => 'José Leonardo Ortiz',
        'codigo' => 'JLO',
    ])->assertRedirect(route('panel.zonas.distritos.index'));

    $this->assertDatabaseHas('distritos', ['nombre' => 'José Leonardo Ortiz', 'provincia_id' => $provincia->id]);
});

it('no crea un distrito si la provincia no pertenece al departamento seleccionado', function () {
    $otroDepartamento = Departamento::factory()->create();
    $provincia = Provincia::factory()->create();

    $this->post(route('panel.zonas.distritos.store'), [
        'departamento_id' => $otroDepartamento->id,
        'provincia_id' => $provincia->id,
        'nombre' => 'José Leonardo Ortiz',
        'codigo' => 'JLO',
    ])->assertSessionHasErrors('provincia_id');
});

it('elimina un distrito', function () {
    $distrito = Distrito::factory()->create();

    $this->delete(route('panel.zonas.distritos.destroy', $distrito))
        ->assertRedirect(route('panel.zonas.distritos.index'));

    $this->assertModelMissing($distrito);
});

// ---------- Filtros ----------

it('filtra departamentos por nombre o código', function () {
    Departamento::factory()->create(['nombre' => 'Lambayeque', 'codigo' => 'LAM']);
    Departamento::factory()->create(['nombre' => 'Piura', 'codigo' => 'PIU']);

    $respuesta = $this->get(route('panel.zonas.departamentos.index', ['buscar' => 'Lambayeque']));

    $respuesta->assertSee('Lambayeque')->assertDontSee('Piura');
});

it('filtra provincias por departamento', function () {
    $departamento = Departamento::factory()->create();
    $provinciaDentro = Provincia::factory()->for($departamento)->create(['nombre' => 'Chiclayo']);
    $provinciaFuera = Provincia::factory()->create(['nombre' => 'Piura']);

    $respuesta = $this->get(route('panel.zonas.provincias.index', ['departamento_id' => $departamento->id]));

    $respuesta->assertSee($provinciaDentro->nombre)->assertDontSee($provinciaFuera->nombre);
});

it('filtra distritos por departamento y provincia', function () {
    $provinciaDentro = Provincia::factory()->create();
    $distritoDentro = Distrito::factory()->for($provinciaDentro)->create([
        'departamento_id' => $provinciaDentro->departamento_id,
        'nombre' => 'José Leonardo Ortiz',
    ]);
    $distritoFuera = Distrito::factory()->create(['nombre' => 'Castilla']);

    $respuesta = $this->get(route('panel.zonas.distritos.index', [
        'departamento_id' => $provinciaDentro->departamento_id,
        'provincia_id' => $provinciaDentro->id,
    ]));

    $respuesta->assertSee($distritoDentro->nombre)->assertDontSee($distritoFuera->nombre);
});
