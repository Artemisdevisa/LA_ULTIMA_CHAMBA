<?php

use App\Models\ColorVehiculo;
use App\Models\Marca;
use App\Models\Modelo;
use App\Models\Personal;
use App\Models\Programacion;
use App\Models\TipoVehiculo;
use App\Models\Turno;
use App\Models\Vehiculo;
use App\Models\Zona;
use Database\Seeders\CatalogoVehiculoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->actingAs(Personal::factory()->conAccesoPanelWeb()->create(), 'personal');
});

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

    $this->getJson(route('panel.vehiculos.listado'))
        ->assertOk()
        ->assertJsonPath('data.0.placa', 'ABC-123')
        ->assertJsonPath('data.0.marca', 'Volvo')
        ->assertJsonPath('data.0.modelo', 'FMX 2022');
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

it('entrega todas las filas para la paginacion de DataTables', function () {
    Vehiculo::factory(12)->create();

    $this->getJson(route('panel.vehiculos.listado'))
        ->assertOk()
        ->assertJsonCount(12, 'data');
});

it('permite iniciar la busqueda de DataTables desde la URL', function () {
    Vehiculo::factory()->create(['placa' => 'AAA-111']);
    Vehiculo::factory()->create(['placa' => 'BBB-222']);

    $this->get(route('panel.vehiculos.listado', ['buscar' => 'AAA']))
        ->assertOk()
        ->assertSee('busqueda: "AAA"', false)
        ->assertDontSee('AAA-111')
        ->assertDontSee('BBB-222');
});

it('conserva el tipo elegido en la URL para filtrar con DataTables', function () {
    $this->seed(CatalogoVehiculoSeeder::class);
    $tipos = TipoVehiculo::orderBy('id')->pluck('id');

    Vehiculo::factory()->create(['placa' => 'AAA-111', 'tipo_vehiculo_id' => $tipos[0]]);
    Vehiculo::factory()->create(['placa' => 'BBB-222', 'tipo_vehiculo_id' => $tipos[1]]);

    $this->get(route('panel.vehiculos.listado', ['tipo' => $tipos[0]]))
        ->assertOk()
        ->assertSee('value="'.$tipos[0].'" selected', false)
        ->assertSee('filtroTipo');
});

it('no recorta los datos con el antiguo parametro filas', function () {
    Vehiculo::factory(10)->create();

    $this->getJson(route('panel.vehiculos.listado', ['filas' => 5]))
        ->assertOk()
        ->assertJsonCount(10, 'data');
});

it('ignora un valor de filas invalido', function () {
    Vehiculo::factory(12)->create();

    $this->getJson(route('panel.vehiculos.listado', ['filas' => 0]))
        ->assertOk()
        ->assertJsonCount(12, 'data');
});

it('registra por AJAX y entrega el siguiente codigo para el formulario', function () {
    $this->postJson(route('panel.vehiculos.listado.store'), datosDeVehiculo())
        ->assertCreated()->assertJsonPath('message', 'Vehículo registrado correctamente.');

    $this->assertDatabaseHas('vehicle', ['codigo' => 'VEH-0001', 'placa' => 'ABC-123']);
});

it('incluye el siguiente codigo y la imagen principal en los datos del listado', function () {
    $vehiculo = Vehiculo::factory()->create(['codigo' => 'VEH-0001']);
    $vehiculo->imagenes()->create(['imagen' => 'vehiculos/secundaria.jpg', 'es_perfil' => false]);
    $vehiculo->imagenes()->create(['imagen' => 'vehiculos/principal.jpg', 'es_perfil' => true]);

    $this->getJson(route('panel.vehiculos.listado'))
        ->assertOk()->assertJsonPath('siguienteCodigo', 'VEH-0002')
        ->assertJsonPath('data.0.imagen_url', fn ($url) => str_ends_with($url, '/vehiculos/principal.jpg'))
        ->assertJsonPath('data.0.imagenes_url', route('panel.vehiculos.listado.imagenes.index', $vehiculo));
});

it('actualiza un vehiculo por AJAX sin redireccionar', function () {
    $datos = datosDeVehiculo();
    $vehiculo = Vehiculo::factory()->create($datos);

    $this->putJson(route('panel.vehiculos.listado.update', $vehiculo), [...$datos, 'placa' => 'XYZ-987'])
        ->assertOk()->assertJsonPath('message', 'Vehículo actualizado correctamente.');

    $this->assertDatabaseHas('vehicle', ['id' => $vehiculo->id, 'placa' => 'XYZ-987']);
});

it('cambia el estado del vehiculo por AJAX', function () {
    $vehiculo = Vehiculo::factory()->create(['estado' => true]);

    $this->patchJson(route('panel.vehiculos.listado.estado', $vehiculo))->assertOk();

    expect($vehiculo->fresh()->estado)->toBeFalse();
});

it('elimina un vehiculo por AJAX y borra sus archivos', function () {
    Storage::fake('public');
    $vehiculo = Vehiculo::factory()->create();
    Storage::disk('public')->put('vehiculos/eliminar.jpg', 'imagen');
    $vehiculo->imagenes()->create(['imagen' => 'vehiculos/eliminar.jpg', 'es_perfil' => true]);

    $this->deleteJson(route('panel.vehiculos.listado.destroy', $vehiculo))->assertOk();

    $this->assertModelMissing($vehiculo);
    Storage::disk('public')->assertMissing('vehiculos/eliminar.jpg');
});

it('rechaza eliminar por AJAX un vehiculo con programaciones', function () {
    $vehiculo = Vehiculo::factory()->create();
    Programacion::create([
        'vehiculo_id' => $vehiculo->id,
        'zona_id' => Zona::factory()->create()->id,
        'conductor_id' => Personal::factory()->create()->id,
        'turno_id' => Turno::create(['nombre' => 'Prueba', 'hora_inicio' => '07:00', 'hora_fin' => '15:00'])->id,
        'dias_semana' => ['Lunes'], 'fecha_inicio' => '2030-01-01', 'fecha_termino' => '2030-01-31',
    ]);

    $this->deleteJson(route('panel.vehiculos.listado.destroy', $vehiculo))->assertUnprocessable()
        ->assertJsonPath('message', 'No se puede eliminar: el vehículo tiene programaciones.');

    $this->assertModelExists($vehiculo);
});
