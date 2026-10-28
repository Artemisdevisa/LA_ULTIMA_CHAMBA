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

    $this->get(route('panel.zonas.departamentos.index'))->assertOk()->assertSee('tablaDepartamentos');

    $this->getJson(route('panel.zonas.departamentos.index'))
        ->assertOk()
        ->assertJsonPath('data.0.nombre', 'Lambayeque')
        ->assertJsonStructure(['data' => [['id', 'codigo', 'provincias_count', 'actualizar_url', 'eliminar_url']]]);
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

    $this->get(route('panel.zonas.provincias.index'))->assertOk()->assertSee('tablaProvincias');

    $this->getJson(route('panel.zonas.provincias.index'))
        ->assertOk()
        ->assertJsonPath('data.0.nombre', 'Chiclayo')
        ->assertJsonStructure(['data' => [['departamento_id', 'departamento', 'distritos_count']]]);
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

    $this->get(route('panel.zonas.distritos.index'))->assertOk()->assertSee('tablaDistritos');

    $this->getJson(route('panel.zonas.distritos.index'))
        ->assertOk()
        ->assertJsonPath('data.0.nombre', 'José Leonardo Ortiz')
        ->assertJsonStructure(['data' => [['departamento_id', 'provincia_id', 'provincia', 'departamento']]]);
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

// ---------- Tablas asíncronas ----------

it('la tabla trae todos los registros y los filtros por departamento y provincia se hacen en el navegador', function () {
    $dentro = Provincia::factory()->create();
    $distrito = Distrito::factory()->for($dentro)->create(['departamento_id' => $dentro->departamento_id, 'nombre' => 'José Leonardo Ortiz']);
    $fuera = Distrito::factory()->create(['nombre' => 'Castilla']);

    $filas = collect($this->getJson(route('panel.zonas.distritos.index'))->assertOk()->assertJsonCount(2, 'data')->json('data'))->keyBy('nombre');

    expect($filas['José Leonardo Ortiz']['provincia_id'])->toBe($dentro->id)
        ->and($filas['José Leonardo Ortiz']['departamento_id'])->toBe($dentro->departamento_id)
        ->and($filas['Castilla']['provincia_id'])->toBe($fuera->provincia_id);
});

it('guarda, actualiza y elimina por JSON, y devuelve los errores como JSON', function () {
    $this->postJson(route('panel.zonas.departamentos.store'), ['nombre' => 'Piura', 'codigo' => 'PIU'])->assertCreated()->assertJsonStructure(['message']);
    $this->postJson(route('panel.zonas.departamentos.store'), ['nombre' => 'Piura', 'codigo' => 'PIU'])->assertUnprocessable()->assertJsonValidationErrors(['nombre', 'codigo']);

    $departamento = Departamento::firstWhere('codigo', 'PIU');
    $this->putJson(route('panel.zonas.departamentos.update', $departamento), ['nombre' => 'Piura Norte', 'codigo' => 'PIU'])->assertOk();

    $provincia = Provincia::factory()->for($departamento)->create();
    $this->deleteJson(route('panel.zonas.departamentos.destroy', $departamento))->assertUnprocessable()->assertJsonStructure(['message']);
    $this->deleteJson(route('panel.zonas.provincias.destroy', $provincia))->assertOk();
    $this->deleteJson(route('panel.zonas.departamentos.destroy', $departamento))->assertOk();
    $this->assertModelMissing($departamento);
});
