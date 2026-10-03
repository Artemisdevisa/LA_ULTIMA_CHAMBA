<?php

use App\Models\ColorVehiculo;
use App\Models\Marca;
use App\Models\Modelo;
use App\Models\TipoVehiculo;
use App\Models\Vehiculo;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * @return array<string, string>
 */
function datosDeColor(array $sobrescribir = []): array
{
    return array_merge([
        'nombre' => 'Rojo',
        'color_rgb' => '#DC2626',
        'descripcion' => 'Rojo bombero',
    ], $sobrescribir);
}

it('muestra el listado de colores', function () {
    ColorVehiculo::create(datosDeColor());

    $this->get(route('panel.vehiculos.colores'))
        ->assertOk()
        ->assertSee('Rojo')
        ->assertSee('#DC2626');
});

it('busca colores por nombre', function () {
    ColorVehiculo::create(datosDeColor());
    ColorVehiculo::create(datosDeColor(['nombre' => 'Celeste', 'color_rgb' => '#38BDF8']));

    $this->get(route('panel.vehiculos.colores', ['buscar' => 'roj']))
        ->assertOk()
        ->assertSee('Rojo')
        ->assertDontSee('Celeste');
});

it('registra un color nuevo', function () {
    $this->post(route('panel.vehiculos.colores.store'), datosDeColor())
        ->assertRedirect(route('panel.vehiculos.colores'));

    $this->assertDatabaseHas('color_vehicle', ['nombre' => 'Rojo', 'color_rgb' => '#DC2626']);
});

it('valida nombre repetido y formato del codigo', function () {
    ColorVehiculo::create(datosDeColor());

    $this->post(route('panel.vehiculos.colores.store'), datosDeColor(['color_rgb' => 'rojo']))
        ->assertSessionHasErrors(['nombre', 'color_rgb']);
});

it('actualiza un color conservando su propio nombre', function () {
    $color = ColorVehiculo::create(datosDeColor());

    $this->put(route('panel.vehiculos.colores.update', $color), datosDeColor(['descripcion' => 'Nueva']))
        ->assertRedirect(route('panel.vehiculos.colores'));

    expect($color->fresh()->descripcion)->toBe('Nueva');
});

it('elimina un color sin vehiculos', function () {
    $color = ColorVehiculo::create(datosDeColor());

    $this->delete(route('panel.vehiculos.colores.destroy', $color))
        ->assertRedirect(route('panel.vehiculos.colores'));

    $this->assertModelMissing($color);
});

it('no elimina un color usado por vehiculos', function () {
    $color = ColorVehiculo::create(datosDeColor());
    $marca = Marca::create(['nombre' => 'Volvo', 'descripcion' => 'Marca']);

    Vehiculo::create([
        'placa' => 'ABC-123',
        'anio' => 2022,
        'capacidad_ocupantes' => 2,
        'capacidad_carga' => 8000,
        'descripcion' => 'Unidad de prueba',
        'estado' => true,
        'modelo_id' => Modelo::create(['nombre' => 'FMX', 'marca_id' => $marca->id])->id,
        'color_id' => $color->id,
        'tipo_vehiculo_id' => TipoVehiculo::create(['nombre' => 'Compactador', 'descripcion' => 'Caja'])->id,
    ]);

    $this->delete(route('panel.vehiculos.colores.destroy', $color))
        ->assertSessionHas('error');

    $this->assertModelExists($color);
});
