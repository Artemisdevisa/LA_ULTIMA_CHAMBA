<?php

use App\Models\Marca;
use App\Models\Modelo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake('public');
});

it('registra una marca con imagen', function () {
    $this->post(route('panel.vehiculos.marcas.store'), [
        'nombre' => 'Volvo',
        'descripcion' => 'Camiones suecos',
        'estado' => 1,
        'imagen' => UploadedFile::fake()->create('volvo.jpg', 100, 'image/jpeg'),
    ])->assertRedirect(route('panel.vehiculos.marcas'));

    $marca = Marca::firstWhere('nombre', 'Volvo');

    expect($marca->imagen)->not->toBeNull();
    Storage::disk('public')->assertExists($marca->imagen);
});

it('rechaza archivos que no son imagen', function () {
    $this->post(route('panel.vehiculos.marcas.store'), [
        'nombre' => 'Volvo',
        'descripcion' => 'Camiones suecos',
        'estado' => 1,
        'imagen' => UploadedFile::fake()->create('documento.pdf', 10, 'application/pdf'),
    ])->assertSessionHasErrors('imagen');
});

it('conserva la imagen si al editar no se envia otra', function () {
    $marca = Marca::create(['nombre' => 'Volvo', 'descripcion' => 'Camiones suecos', 'imagen' => 'marcas/volvo.jpg']);

    $this->put(route('panel.vehiculos.marcas.update', $marca), [
        'nombre' => 'Volvo',
        'descripcion' => 'Otra descripción',
        'estado' => 1,
    ]);

    expect($marca->fresh()->imagen)->toBe('marcas/volvo.jpg');
});

it('reemplaza la imagen anterior al subir una nueva', function () {
    $anterior = UploadedFile::fake()->create('vieja.jpg', 100, 'image/jpeg')->store('marcas', 'public');
    $marca = Marca::create(['nombre' => 'Volvo', 'descripcion' => 'Camiones suecos', 'imagen' => $anterior]);

    $this->put(route('panel.vehiculos.marcas.update', $marca), [
        'nombre' => 'Volvo',
        'descripcion' => 'Camiones suecos',
        'estado' => 1,
        'imagen' => UploadedFile::fake()->create('nueva.jpg', 100, 'image/jpeg'),
    ]);

    Storage::disk('public')->assertMissing($anterior);
    Storage::disk('public')->assertExists($marca->fresh()->imagen);
});

it('al eliminar la marca se borra su imagen', function () {
    $imagen = UploadedFile::fake()->create('volvo.jpg', 100, 'image/jpeg')->store('marcas', 'public');
    $marca = Marca::create(['nombre' => 'Volvo', 'descripcion' => 'Camiones suecos', 'imagen' => $imagen]);

    $this->delete(route('panel.vehiculos.marcas.destroy', $marca));

    $this->assertModelMissing($marca);
    Storage::disk('public')->assertMissing($imagen);
});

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
