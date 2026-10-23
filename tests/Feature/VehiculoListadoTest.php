<?php

use App\Models\ColorVehiculo;
use App\Models\Marca;
use App\Models\Modelo;
use App\Models\TipoVehiculo;
use App\Models\Vehiculo;
use Database\Seeders\CatalogoVehiculoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * Catálogos mínimos para armar un vehículo válido.
 *
 * @return array<string, mixed>
 */
function datosDeVehiculo(array $sobrescribir = []): array
{
    $marca = Marca::firstOrCreate(['nombre' => 'Volvo'], ['descripcion' => 'Marca de prueba']);

    return array_merge([
        'placa' => 'ABC-123',
        'nombre' => 'Unidad de prueba',
        'anio' => 2022,
        'capacidad_ocupantes' => 2,
        'capacidad_carga' => 8000,
        'capacidad_combustible' => 200,
        'capacidad_compactacion' => 10,
        'descripcion' => 'Unidad de prueba',
        'estado' => 1,
        'modelo_id' => Modelo::firstOrCreate(['nombre' => 'FMX 2022'], ['marca_id' => $marca->id])->id,
        'color_id' => ColorVehiculo::firstOrCreate(['nombre' => 'Blanco'], ['color_rgb' => '#FFFFFF', 'descripcion' => 'Base'])->id,
        'tipo_vehiculo_id' => TipoVehiculo::firstOrCreate(['nombre' => 'Compactador'], ['descripcion' => 'Caja compactadora'])->id,
    ], $sobrescribir);
}

it('muestra el listado de vehiculos', function () {
    Vehiculo::factory()->create(datosDeVehiculo());

    $this->get(route('panel.vehiculos.listado'))
        ->assertOk()
        ->assertSee('ABC-123')
        ->assertSee('Volvo')
        ->assertSee('FMX 2022');
});

it('registra un vehiculo nuevo', function () {
    $this->post(route('panel.vehiculos.listado.store'), datosDeVehiculo())
        ->assertRedirect(route('panel.vehiculos.listado'));

    $this->assertDatabaseHas('vehicle', ['placa' => 'ABC-123', 'anio' => 2022]);
});

it('rechaza una placa repetida', function () {
    $datos = datosDeVehiculo();
    Vehiculo::factory()->create($datos);

    $this->post(route('panel.vehiculos.listado.store'), datosDeVehiculo([
        'modelo_id' => $datos['modelo_id'],
        'color_id' => $datos['color_id'],
        'tipo_vehiculo_id' => $datos['tipo_vehiculo_id'],
    ]))->assertSessionHasErrors('placa');

    expect(Vehiculo::count())->toBe(1);
});

it('actualiza un vehiculo existente', function () {
    $datos = datosDeVehiculo();
    $vehiculo = Vehiculo::factory()->create($datos);

    $this->put(route('panel.vehiculos.listado.update', $vehiculo), [...$datos, 'placa' => 'XYZ-987', 'estado' => 0])
        ->assertRedirect(route('panel.vehiculos.listado'));

    expect($vehiculo->refresh())
        ->placa->toBe('XYZ-987')
        ->estado->toBeFalse();
});

it('elimina un vehiculo', function () {
    $vehiculo = Vehiculo::factory()->create(datosDeVehiculo());

    $this->delete(route('panel.vehiculos.listado.destroy', $vehiculo))
        ->assertRedirect(route('panel.vehiculos.listado'));

    $this->assertDatabaseEmpty('vehicle');
});

it('pagina el listado de a 10', function () {
    Vehiculo::factory(12)->create();

    $this->get(route('panel.vehiculos.listado'))
        ->assertOk()
        ->assertViewHas('vehiculos', fn ($vehiculos) => $vehiculos->count() === 10 && $vehiculos->total() === 12);
});

it('busca por placa', function () {
    Vehiculo::factory()->create(['placa' => 'AAA-111']);
    Vehiculo::factory()->create(['placa' => 'BBB-222']);

    $this->get(route('panel.vehiculos.listado', ['buscar' => 'AAA']))
        ->assertOk()
        ->assertSee('AAA-111')
        ->assertDontSee('BBB-222');
});

it('filtra por tipo de vehiculo', function () {
    $this->seed(CatalogoVehiculoSeeder::class);
    $tipos = TipoVehiculo::orderBy('id')->pluck('id');

    Vehiculo::factory()->create(['placa' => 'AAA-111', 'tipo_vehiculo_id' => $tipos[0]]);
    Vehiculo::factory()->create(['placa' => 'BBB-222', 'tipo_vehiculo_id' => $tipos[1]]);

    $this->get(route('panel.vehiculos.listado', ['tipo' => $tipos[0]]))
        ->assertOk()
        ->assertSee('AAA-111')
        ->assertDontSee('BBB-222');
});

it('respeta las filas por pagina que pide el usuario', function () {
    Vehiculo::factory(10)->create();

    $this->get(route('panel.vehiculos.listado', ['filas' => 5]))
        ->assertOk()
        ->assertViewHas('vehiculos', fn ($vehiculos) => $vehiculos->count() === 5 && $vehiculos->lastPage() === 2)
        ->assertSee('pagination', escape: false)
        ->assertSee('page=2', escape: false);
});

it('ignora un valor de filas invalido', function () {
    Vehiculo::factory(12)->create();

    $this->get(route('panel.vehiculos.listado', ['filas' => 0]))
        ->assertOk()
        ->assertViewHas('vehiculos', fn ($vehiculos) => $vehiculos->perPage() === 10);
});
