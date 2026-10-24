<?php

use App\Models\Personal;
use App\Models\Vehiculo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->actingAs(Personal::factory()->conAccesoPanelWeb()->create(), 'personal');
});

it('consulta solo las imagenes del vehiculo seleccionado con sus acciones', function () {
    $vehiculo = Vehiculo::factory()->create();
    $imagen = $vehiculo->imagenes()->create(['imagen' => 'vehiculos/propia.jpg', 'es_perfil' => true]);
    Vehiculo::factory()->create()->imagenes()->create(['imagen' => 'vehiculos/ajena.jpg', 'es_perfil' => true]);

    $this->getJson(route('panel.vehiculos.listado.imagenes.index', $vehiculo))
        ->assertOk()->assertJsonCount(1, 'imagenes')
        ->assertJsonPath('imagenes.0.id', $imagen->id)
        ->assertJsonPath('imagenes.0.principal_url', route('panel.vehiculos.imagenes.principal', $imagen))
        ->assertJsonPath('imagenes.0.eliminar_url', route('panel.vehiculos.imagenes.destroy', $imagen));
});

it('entrega una galeria vacia cuando el vehiculo no tiene imagenes', function () {
    $vehiculo = Vehiculo::factory()->create();

    $this->getJson(route('panel.vehiculos.listado.imagenes.index', $vehiculo))
        ->assertExactJson(['imagenes' => []]);
});

it('sube imagenes y la primera queda como principal', function () {
    Storage::fake('public');
    $vehiculo = Vehiculo::factory()->create();

    $respuesta = $this->postJson(route('panel.vehiculos.listado.imagenes.store', $vehiculo), [
        'imagenes' => [UploadedFile::fake()->image('a.jpg'), UploadedFile::fake()->image('b.jpg')],
    ]);

    $respuesta->assertCreated()
        ->assertJsonCount(2, 'imagenes')
        ->assertJsonPath('imagenes.0.es_perfil', true)
        ->assertJsonPath('imagenes.1.es_perfil', false);

    expect($vehiculo->imagenes()->count())->toBe(2);
});

it('rechaza un archivo que no es imagen', function () {
    Storage::fake('public');
    $vehiculo = Vehiculo::factory()->create();

    $this->postJson(route('panel.vehiculos.listado.imagenes.store', $vehiculo), [
        'imagenes' => [UploadedFile::fake()->create('documento.pdf', 100, 'application/pdf')],
    ])->assertJsonValidationErrorFor('imagenes.0');
});

it('marca una imagen como principal y desmarca las demas', function () {
    Storage::fake('public');
    $vehiculo = Vehiculo::factory()->create();
    $img1 = $vehiculo->imagenes()->create(['imagen' => 'vehiculos/a.jpg', 'es_perfil' => true]);
    $img2 = $vehiculo->imagenes()->create(['imagen' => 'vehiculos/b.jpg', 'es_perfil' => false]);

    $respuesta = $this->patchJson(route('panel.vehiculos.imagenes.principal', $img2));

    $respuesta->assertOk();

    expect($img1->fresh()->es_perfil)->toBeFalse()
        ->and($img2->fresh()->es_perfil)->toBeTrue();
});

it('elimina una imagen y borra el archivo del disco', function () {
    Storage::fake('public');
    Storage::disk('public')->put('vehiculos/a.jpg', 'contenido');
    $vehiculo = Vehiculo::factory()->create();
    $imagen = $vehiculo->imagenes()->create(['imagen' => 'vehiculos/a.jpg', 'es_perfil' => true]);

    $this->deleteJson(route('panel.vehiculos.imagenes.destroy', $imagen))
        ->assertOk()
        ->assertJsonCount(0, 'imagenes');

    $this->assertModelMissing($imagen);
    Storage::disk('public')->assertMissing('vehiculos/a.jpg');
});

it('al eliminar la imagen principal, otra pasa a serlo si quedan mas', function () {
    Storage::fake('public');
    $vehiculo = Vehiculo::factory()->create();
    $principal = $vehiculo->imagenes()->create(['imagen' => 'vehiculos/a.jpg', 'es_perfil' => true]);
    $otra = $vehiculo->imagenes()->create(['imagen' => 'vehiculos/b.jpg', 'es_perfil' => false]);

    $this->deleteJson(route('panel.vehiculos.imagenes.destroy', $principal))->assertOk();

    expect($otra->fresh()->es_perfil)->toBeTrue();
});
