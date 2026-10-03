<?php

use App\Models\ColorVehiculo;
use App\Models\Marca;
use App\Models\Modelo;
use App\Models\TipoVehiculo;
use App\Models\Vehiculo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake('public');
    $this->marca = Marca::create(['nombre' => 'Volvo', 'descripcion' => 'Camiones suecos']);
});

it('muestra el listado de modelos con su marca', function () {
    Modelo::create(['nombre' => 'FMX', 'marca_id' => $this->marca->id]);

    $this->get(route('panel.vehiculos.modelos'))
        ->assertOk()
        ->assertSee('FMX')
        ->assertSee('Volvo');
});

it('registra un modelo con imagen', function () {
    $this->post(route('panel.vehiculos.modelos.store'), [
        'nombre' => 'FMX',
        'marca_id' => $this->marca->id,
        'imagen' => UploadedFile::fake()->create('fmx.jpg', 100, 'image/jpeg'),
    ])->assertRedirect(route('panel.vehiculos.modelos'));

    $modelo = Modelo::firstWhere('nombre', 'FMX');

    expect($modelo->imagen)->not->toBeNull();
    Storage::disk('public')->assertExists($modelo->imagen);
});

it('rechaza archivos que no son imagen', function () {
    $this->post(route('panel.vehiculos.modelos.store'), [
        'nombre' => 'FMX',
        'marca_id' => $this->marca->id,
        'imagen' => UploadedFile::fake()->create('documento.pdf', 10, 'application/pdf'),
    ])->assertSessionHasErrors('imagen');
});

it('actualiza un modelo conservando la imagen si no se envia otra', function () {
    $modelo = Modelo::create(['nombre' => 'FMX', 'marca_id' => $this->marca->id, 'imagen' => 'modelos/fmx.jpg']);

    $this->put(route('panel.vehiculos.modelos.update', $modelo), [
        'nombre' => 'FMX 2024',
        'marca_id' => $this->marca->id,
    ])->assertRedirect(route('panel.vehiculos.modelos'));

    expect($modelo->fresh())
        ->nombre->toBe('FMX 2024')
        ->imagen->toBe('modelos/fmx.jpg');
});

it('reemplaza la imagen anterior al subir una nueva', function () {
    $anterior = UploadedFile::fake()->create('vieja.jpg', 100, 'image/jpeg')->store('modelos', 'public');
    $modelo = Modelo::create(['nombre' => 'FMX', 'marca_id' => $this->marca->id, 'imagen' => $anterior]);

    $this->put(route('panel.vehiculos.modelos.update', $modelo), [
        'nombre' => 'FMX',
        'marca_id' => $this->marca->id,
        'imagen' => UploadedFile::fake()->create('nueva.jpg', 100, 'image/jpeg'),
    ]);

    Storage::disk('public')->assertMissing($anterior);
    Storage::disk('public')->assertExists($modelo->fresh()->imagen);
});

it('elimina un modelo y su imagen', function () {
    $imagen = UploadedFile::fake()->create('fmx.jpg', 100, 'image/jpeg')->store('modelos', 'public');
    $modelo = Modelo::create(['nombre' => 'FMX', 'marca_id' => $this->marca->id, 'imagen' => $imagen]);

    $this->delete(route('panel.vehiculos.modelos.destroy', $modelo))
        ->assertRedirect(route('panel.vehiculos.modelos'));

    $this->assertModelMissing($modelo);
    Storage::disk('public')->assertMissing($imagen);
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
