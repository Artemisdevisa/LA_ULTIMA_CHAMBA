<?php

use App\Models\Marca;
use App\Models\Modelo;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('muestra el listado de marcas', function () {
    Marca::create(['nombre' => 'Volvo', 'descripcion' => 'Camiones suecos']);

    $this->get(route('panel.vehiculos.marcas'))
        ->assertOk()
        ->assertSee('Volvo');
});

it('registra una marca nueva', function () {
    $this->post(route('panel.vehiculos.marcas.store'), [
        'nombre' => 'Volvo',
        'descripcion' => 'Camiones suecos',
        'estado' => 1,
    ])->assertRedirect(route('panel.vehiculos.marcas'));

    $this->assertDatabaseHas('marcas', ['nombre' => 'Volvo', 'estado' => true]);
});

it('no registra marcas con nombre repetido', function () {
    Marca::create(['nombre' => 'Volvo', 'descripcion' => 'Camiones suecos']);

    $this->post(route('panel.vehiculos.marcas.store'), [
        'nombre' => 'Volvo',
        'descripcion' => 'Otra',
        'estado' => 1,
    ])->assertSessionHasErrors('nombre');
});

it('actualiza una marca', function () {
    $marca = Marca::create(['nombre' => 'Volvo', 'descripcion' => 'Camiones suecos']);

    $this->put(route('panel.vehiculos.marcas.update', $marca), [
        'nombre' => 'Volvo',
        'descripcion' => 'Descripción nueva',
        'estado' => 0,
    ])->assertRedirect(route('panel.vehiculos.marcas'));

    expect($marca->fresh())
        ->descripcion->toBe('Descripción nueva')
        ->estado->toBeFalse();
});

it('elimina una marca sin modelos', function () {
    $marca = Marca::create(['nombre' => 'Volvo', 'descripcion' => 'Camiones suecos']);

    $this->delete(route('panel.vehiculos.marcas.destroy', $marca))
        ->assertRedirect(route('panel.vehiculos.marcas'));

    $this->assertModelMissing($marca);
});

it('no elimina una marca que tiene modelos', function () {
    $marca = Marca::create(['nombre' => 'Volvo', 'descripcion' => 'Camiones suecos']);
    Modelo::create(['nombre' => 'FMX', 'marca_id' => $marca->id]);

    $this->delete(route('panel.vehiculos.marcas.destroy', $marca))
        ->assertSessionHas('error');

    $this->assertModelExists($marca);
});
