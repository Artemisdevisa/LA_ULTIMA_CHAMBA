<?php

use App\Models\Marca;
use App\Models\Modelo;
use App\Models\Personal;
use App\Models\TipoVehiculo;
use App\Models\Vehiculo;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->actingAs(Personal::factory()->conAccesoPanelWeb()->create(), 'personal');
});

/** @return class-string<Model> */
function claseCatalogoVehiculo(string $catalogo): string
{
    return match ($catalogo) {
        'marcas' => Marca::class,
        'modelos' => Modelo::class,
        'tipos_vehiculos' => TipoVehiculo::class,
    };
}

/** @return array<string, mixed> */
function datosCatalogoVehiculo(string $catalogo, array $valores = []): array
{
    $datos = ['nombre' => 'Registro de prueba', 'descripcion' => 'Descripción de prueba'];
    if ($catalogo === 'modelos') {
        $datos['marca_id'] = Marca::firstOrCreate(['nombre' => 'Marca del modelo'], ['descripcion' => 'Marca padre'])->id;
    }

    return [...$datos, ...$valores];
}

it('carga la pantalla sin incrustar las filas del catalogo', function (string $catalogo) {
    $clase = claseCatalogoVehiculo($catalogo);
    $clase::create(datosCatalogoVehiculo($catalogo));

    $this->get(route('panel.vehiculos.'.$catalogo))
        ->assertOk()->assertDontSee('Registro de prueba');
})->with(['marcas', 'modelos', 'tipos_vehiculos']);

it('entrega el catalogo completo para buscar y paginar en DataTables', function (string $catalogo) {
    $clase = claseCatalogoVehiculo($catalogo);
    foreach (range(1, 12) as $numero) {
        $clase::create(datosCatalogoVehiculo($catalogo, ['nombre' => 'Registro '.$numero]));
    }

    $this->getJson(route('panel.vehiculos.'.$catalogo))
        ->assertOk()->assertJsonCount(12, 'data')
        ->assertJsonStructure(['data' => [['id', 'nombre', 'descripcion', 'creacion' => ['mostrar', 'ordenar'], 'actualizar_url', 'eliminar_url']]]);
})->with(['marcas', 'modelos', 'tipos_vehiculos']);

it('entrega una lista vacia sin registros', function (string $catalogo) {
    $this->getJson(route('panel.vehiculos.'.$catalogo))->assertExactJson(['data' => []]);
})->with(['marcas', 'modelos', 'tipos_vehiculos']);

it('registra por AJAX sin redireccionar', function (string $catalogo) {
    $datos = datosCatalogoVehiculo($catalogo);
    $clase = claseCatalogoVehiculo($catalogo);

    $this->postJson(route('panel.vehiculos.'.$catalogo.'.store'), $datos)->assertCreated();

    $this->assertDatabaseHas((new $clase)->getTable(), $datos);
})->with(['marcas', 'modelos', 'tipos_vehiculos']);

it('actualiza desde el formulario AJAX con el metodo PUT', function (string $catalogo) {
    $clase = claseCatalogoVehiculo($catalogo);
    $datos = datosCatalogoVehiculo($catalogo);
    $registro = $clase::create($datos);

    $this->post(route('panel.vehiculos.'.$catalogo.'.update', $registro), [
        ...$datos, '_method' => 'PUT', 'nombre' => 'Actualizado',
    ], ['Accept' => 'application/json'])->assertOk();

    $this->assertDatabaseHas($registro->getTable(), ['id' => $registro->id, 'nombre' => 'Actualizado']);
})->with(['marcas', 'modelos', 'tipos_vehiculos']);

it('elimina por AJAX un registro que no esta en uso', function (string $catalogo) {
    $clase = claseCatalogoVehiculo($catalogo);
    $registro = $clase::create(datosCatalogoVehiculo($catalogo));

    $this->deleteJson(route('panel.vehiculos.'.$catalogo.'.destroy', $registro))->assertOk();

    $this->assertModelMissing($registro);
})->with(['marcas', 'modelos', 'tipos_vehiculos']);

it('rechaza eliminar por AJAX un catalogo usado por vehiculos', function (string $catalogo) {
    $clase = claseCatalogoVehiculo($catalogo);
    $registro = $clase::create(datosCatalogoVehiculo($catalogo));
    $relacion = match ($catalogo) {
        'marcas' => ['modelo_id' => Modelo::create(['nombre' => 'Modelo dependiente', 'marca_id' => $registro->id])->id],
        'modelos' => ['modelo_id' => $registro->id],
        'tipos_vehiculos' => ['tipo_vehiculo_id' => $registro->id],
    };
    $vehiculo = Vehiculo::factory()->create($relacion);

    $this->deleteJson(route('panel.vehiculos.'.$catalogo.'.destroy', $registro))->assertUnprocessable();

    $this->assertModelExists($registro);
    $this->assertModelExists($vehiculo);
})->with(['marcas', 'modelos', 'tipos_vehiculos']);

it('devuelve los errores de validacion en JSON sin guardar registros', function (string $catalogo) {
    $clase = claseCatalogoVehiculo($catalogo);

    $this->postJson(route('panel.vehiculos.'.$catalogo.'.store'), [])
        ->assertUnprocessable()->assertJsonValidationErrors('nombre');

    $this->assertDatabaseEmpty((new $clase)->getTable());
})->with(['marcas', 'modelos', 'tipos_vehiculos']);

it('rechaza duplicar el nombre sin cambiar el registro original', function (string $catalogo) {
    $clase = claseCatalogoVehiculo($catalogo);
    $datos = datosCatalogoVehiculo($catalogo);
    $clase::create($datos);

    $this->postJson(route('panel.vehiculos.'.$catalogo.'.store'), $datos)
        ->assertUnprocessable()->assertJsonValidationErrors('nombre');

    $this->assertDatabaseCount((new $clase)->getTable(), 1);
})->with(['marcas', 'modelos', 'tipos_vehiculos']);

it('conserva el registro tradicional para formularios sin AJAX', function (string $catalogo) {
    $datos = datosCatalogoVehiculo($catalogo);
    $clase = claseCatalogoVehiculo($catalogo);

    $this->post(route('panel.vehiculos.'.$catalogo.'.store'), $datos)
        ->assertRedirect(route('panel.vehiculos.'.$catalogo));

    $this->assertDatabaseHas((new $clase)->getTable(), $datos);
})->with(['marcas', 'modelos', 'tipos_vehiculos']);

it('cambia el estado de marcas y tipos por AJAX', function (string $catalogo) {
    $clase = claseCatalogoVehiculo($catalogo);
    $registro = $clase::create(datosCatalogoVehiculo($catalogo, ['estado' => true]));

    $this->patchJson(route('panel.vehiculos.'.$catalogo.'.estado', $registro))->assertOk();

    expect($registro->fresh()->estado)->toBeFalse();
})->with(['marcas', 'tipos_vehiculos']);

it('entrega el nombre de la marca para buscar modelos por su marca', function () {
    $marca = Marca::create(['nombre' => 'Volvo', 'descripcion' => 'Marca de prueba']);
    Modelo::create(['nombre' => 'FMX', 'marca_id' => $marca->id]);

    $this->getJson(route('panel.vehiculos.modelos'))->assertJsonPath('data.0.marca', 'Volvo');
});

it('sube la imagen de una marca desde el formulario AJAX', function () {
    Storage::fake('public');

    $this->post(route('panel.vehiculos.marcas.store'), [
        'nombre' => 'Marca con foto', 'descripcion' => 'Prueba', 'imagen' => UploadedFile::fake()->image('marca.png'),
    ], ['Accept' => 'application/json'])->assertCreated();

    $marca = Marca::where('nombre', 'Marca con foto')->firstOrFail();
    Storage::disk('public')->assertExists($marca->imagen);
});

it('conserva la imagen de la marca si se edita sin subir otra', function () {
    Storage::fake('public');
    Storage::disk('public')->put('marcas/original.png', 'imagen');
    $marca = Marca::create(['nombre' => 'Marca', 'descripcion' => 'Prueba', 'imagen' => 'marcas/original.png']);

    $this->putJson(route('panel.vehiculos.marcas.update', $marca), ['nombre' => 'Marca editada', 'descripcion' => 'Prueba'])->assertOk();

    expect($marca->fresh()->imagen)->toBe('marcas/original.png');
    Storage::disk('public')->assertExists('marcas/original.png');
});

it('reemplaza la imagen de la marca y elimina la anterior', function () {
    Storage::fake('public');
    Storage::disk('public')->put('marcas/original.png', 'imagen');
    $marca = Marca::create(['nombre' => 'Marca', 'descripcion' => 'Prueba', 'imagen' => 'marcas/original.png']);

    $this->post(route('panel.vehiculos.marcas.update', $marca), [
        '_method' => 'PUT', 'nombre' => 'Marca', 'descripcion' => 'Prueba', 'imagen' => UploadedFile::fake()->image('nueva.png'),
    ], ['Accept' => 'application/json'])->assertOk();

    Storage::disk('public')->assertMissing('marcas/original.png');
    Storage::disk('public')->assertExists($marca->fresh()->imagen);
});
