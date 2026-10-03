<?php

use App\Models\ColorVehiculo;
use App\Models\ImagenVehiculo;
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

    $marca = Marca::create(['nombre' => 'Volvo', 'descripcion' => 'Marca de prueba']);

    $this->datos = [
        'placa' => 'ABC-123',
        'anio' => 2022,
        'capacidad_ocupantes' => 2,
        'capacidad_carga' => 8000,
        'descripcion' => 'Unidad de prueba',
        'estado' => 1,
        'modelo_id' => Modelo::create(['nombre' => 'FMX', 'marca_id' => $marca->id])->id,
        'color_id' => ColorVehiculo::create(['nombre' => 'Blanco', 'color_rgb' => '#FFFFFF', 'descripcion' => 'Base'])->id,
        'tipo_vehiculo_id' => TipoVehiculo::create(['nombre' => 'Compactador', 'descripcion' => 'Caja'])->id,
    ];
});

function imagenFalsa(string $nombre = 'foto.jpg'): UploadedFile
{
    return UploadedFile::fake()->create($nombre, 100, 'image/jpeg');
}

it('registra un vehiculo con varias imagenes y la primera es la principal', function () {
    $this->post(route('panel.vehiculos.listado.store'), [
        ...$this->datos,
        'imagenes' => [imagenFalsa('frente.jpg'), imagenFalsa('lado.jpg')],
    ])->assertRedirect(route('panel.vehiculos.listado'));

    $imagenes = Vehiculo::firstWhere('placa', 'ABC-123')->imagenes()->oldest('id')->get();

    expect($imagenes)->toHaveCount(2)
        ->and($imagenes[0]->es_perfil)->toBeTrue()
        ->and($imagenes[1]->es_perfil)->toBeFalse();

    Storage::disk('public')->assertExists($imagenes->pluck('imagen')->all());
});

it('registra un vehiculo sin imagenes', function () {
    $this->post(route('panel.vehiculos.listado.store'), $this->datos)
        ->assertRedirect(route('panel.vehiculos.listado'));

    expect(Vehiculo::firstWhere('placa', 'ABC-123')->imagenes)->toBeEmpty();
});

it('rechaza archivos que no son imagen', function () {
    $this->post(route('panel.vehiculos.listado.store'), [
        ...$this->datos,
        'imagenes' => [UploadedFile::fake()->create('documento.pdf', 10, 'application/pdf')],
    ])->assertSessionHasErrors('imagenes.0');
});

it('muestra el modal de imagenes en el listado', function () {
    $vehiculo = Vehiculo::create($this->datos);
    $vehiculo->agregarImagenes([imagenFalsa()]);

    $this->get(route('panel.vehiculos.listado'))
        ->assertOk()
        ->assertSee('modalImagenes'.$vehiculo->id)
        ->assertSee('Principal');
});

it('si la subida falla vuelve al listado con el error en su propio grupo', function () {
    $vehiculo = Vehiculo::create($this->datos);

    $this->from(route('panel.vehiculos.listado'))
        ->post(route('panel.vehiculos.listado.imagenes.store', $vehiculo), ['galeria' => $vehiculo->id])
        ->assertRedirect(route('panel.vehiculos.listado'))
        ->assertSessionHasErrors('imagenes', null, 'imagenes');
});

it('agrega imagenes desde la galeria sin cambiar la principal', function () {
    $vehiculo = Vehiculo::create($this->datos);
    $vehiculo->agregarImagenes([imagenFalsa()]);
    $principal = $vehiculo->imagenPrincipal;

    $this->from(route('panel.vehiculos.listado'))
        ->post(route('panel.vehiculos.listado.imagenes.store', $vehiculo), [
            'imagenes' => [imagenFalsa('otra.jpg')],
        ])
        ->assertRedirect(route('panel.vehiculos.listado'))
        ->assertSessionHas('abrir_imagenes', $vehiculo->id);

    expect($vehiculo->imagenes()->count())->toBe(2)
        ->and($vehiculo->fresh()->imagenPrincipal->id)->toBe($principal->id);
});

it('cambia la imagen principal', function () {
    $vehiculo = Vehiculo::create($this->datos);
    $vehiculo->agregarImagenes([imagenFalsa('a.jpg'), imagenFalsa('b.jpg')]);
    $segunda = $vehiculo->imagenes()->where('es_perfil', false)->first();

    $this->from(route('panel.vehiculos.listado'))
        ->patch(route('panel.vehiculos.imagenes.principal', $segunda))
        ->assertRedirect(route('panel.vehiculos.listado'));

    expect($vehiculo->imagenes()->where('es_perfil', true)->pluck('id')->all())->toBe([$segunda->id]);
});

it('al eliminar la principal otra imagen pasa a ser principal', function () {
    $vehiculo = Vehiculo::create($this->datos);
    $vehiculo->agregarImagenes([imagenFalsa('a.jpg'), imagenFalsa('b.jpg')]);
    $principal = $vehiculo->imagenPrincipal;

    $this->from(route('panel.vehiculos.listado'))
        ->delete(route('panel.vehiculos.imagenes.destroy', $principal))
        ->assertRedirect(route('panel.vehiculos.listado'));

    $this->assertModelMissing($principal);
    Storage::disk('public')->assertMissing($principal->imagen);
    expect($vehiculo->fresh()->imagenPrincipal)->not->toBeNull();
});

it('al eliminar el vehiculo se borran los archivos de sus imagenes', function () {
    $vehiculo = Vehiculo::create($this->datos);
    $vehiculo->agregarImagenes([imagenFalsa()]);
    $ruta = $vehiculo->imagenes()->value('imagen');

    $this->delete(route('panel.vehiculos.listado.destroy', $vehiculo));

    Storage::disk('public')->assertMissing($ruta);
    expect(ImagenVehiculo::count())->toBe(0);
});
