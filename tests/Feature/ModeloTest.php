<?php

use App\Models\ColorVehiculo;
use App\Models\Marca;
use App\Models\Modelo;
use App\Models\TipoVehiculo;
use App\Models\Vehiculo;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->marca = Marca::create(['nombre' => 'Volvo', 'descripcion' => 'Camiones suecos']);
});

it('muestra el listado de modelos con su marca', function () {
    Modelo::create(['nombre' => 'FMX', 'marca_id' => $this->marca->id]);

    $this->get(route('panel.vehiculos.modelos'))
        ->assertOk()
        ->assertSee('FMX')
        ->assertSee('Volvo');
});

it('registra un modelo nuevo', function () {
    $this->post(route('panel.vehiculos.modelos.store'), [
        'nombre' => 'FMX',
        'marca_id' => $this->marca->id,
    ])->assertRedirect(route('panel.vehiculos.modelos'));

    $this->assertDatabaseHas('modelos', ['nombre' => 'FMX', 'marca_id' => $this->marca->id]);
});

it('no registra un modelo sin marca valida', function () {
    $this->post(route('panel.vehiculos.modelos.store'), [
        'nombre' => 'FMX',
        'marca_id' => 999,
    ])->assertSessionHasErrors('marca_id');
});

it('actualiza un modelo', function () {
    $modelo = Modelo::create(['nombre' => 'FMX', 'marca_id' => $this->marca->id]);

    $this->put(route('panel.vehiculos.modelos.update', $modelo), [
        'nombre' => 'FMX 2024',
        'descripcion' => 'Versión nueva',
        'marca_id' => $this->marca->id,
    ])->assertRedirect(route('panel.vehiculos.modelos'));

    expect($modelo->fresh())
        ->nombre->toBe('FMX 2024')
        ->descripcion->toBe('Versión nueva');
});

it('elimina un modelo sin vehiculos', function () {
    $modelo = Modelo::create(['nombre' => 'FMX', 'marca_id' => $this->marca->id]);

    $this->delete(route('panel.vehiculos.modelos.destroy', $modelo))
        ->assertRedirect(route('panel.vehiculos.modelos'));

    $this->assertModelMissing($modelo);
});

it('no elimina un modelo usado por vehiculos', function () {
    $modelo = Modelo::create(['nombre' => 'FMX', 'marca_id' => $this->marca->id]);
    Vehiculo::create([
        'placa' => 'ABC-123',
        'anio' => 2022,
        'capacidad_ocupantes' => 2,
        'capacidad_carga' => 8000,
        'descripcion' => 'Unidad de prueba',
        'estado' => true,
        'modelo_id' => $modelo->id,
        'color_id' => ColorVehiculo::create(['nombre' => 'Blanco', 'color_rgb' => '#FFFFFF', 'descripcion' => 'Base'])->id,
        'tipo_vehiculo_id' => TipoVehiculo::create(['nombre' => 'Compactador', 'descripcion' => 'Caja'])->id,
    ]);

    $this->delete(route('panel.vehiculos.modelos.destroy', $modelo))
        ->assertSessionHas('error');

    $this->assertModelExists($modelo);
});
