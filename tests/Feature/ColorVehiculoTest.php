<?php

use App\Models\ColorVehiculo;
use App\Models\Personal;
use App\Models\Vehiculo;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->actingAs(Personal::factory()->conAccesoPanelWeb()->create(), 'personal');
});

it('muestra la pantalla de colores sin incrustar los registros en el HTML', function () {
    ColorVehiculo::create(['nombre' => 'Color de prueba AJAX', 'color_rgb' => '#ABCDEF', 'descripcion' => 'Prueba']);

    $this->get(route('panel.vehiculos.colores'))
        ->assertOk()
        ->assertSee('tablaColores')
        ->assertDontSee('Color de prueba AJAX');
});

it('entrega todos los colores para paginar y buscar en el navegador', function () {
    foreach (range(1, 12) as $numero) {
        ColorVehiculo::create(['nombre' => 'Color '.$numero, 'color_rgb' => '#ABCDEF', 'descripcion' => 'Prueba']);
    }

    $this->getJson(route('panel.vehiculos.colores'))
        ->assertOk()
        ->assertJsonCount(12, 'data')
        ->assertJsonStructure(['data' => [['id', 'nombre', 'color_rgb', 'descripcion', 'creacion', 'actualizacion', 'actualizar_url', 'eliminar_url']]]);
});

it('entrega una lista vacia si no hay colores', function () {
    $this->getJson(route('panel.vehiculos.colores'))->assertExactJson(['data' => []]);
});

it('entrega las fechas y los datos del color sin convertir el texto en HTML', function () {
    $color = ColorVehiculo::create([
        'nombre' => '<img src=x onerror=alert(1)>',
        'color_rgb' => '#ABCDEF',
        'descripcion' => '<script>alert(1)</script>',
    ]);

    $this->getJson(route('panel.vehiculos.colores'))
        ->assertJsonPath('data.0.id', $color->id)
        ->assertJsonPath('data.0.nombre', '<img src=x onerror=alert(1)>')
        ->assertJsonPath('data.0.descripcion', '<script>alert(1)</script>')
        ->assertJsonPath('data.0.actualizar_url', route('panel.vehiculos.colores.update', $color))
        ->assertJsonStructure(['data' => [['creacion' => ['mostrar', 'ordenar'], 'actualizacion' => ['mostrar', 'ordenar']]]]);
});

it('registra un color mediante AJAX', function () {
    $this->postJson(route('panel.vehiculos.colores.store'), [
        'nombre' => 'Rojo', 'color_rgb' => '#FF0000', 'descripcion' => 'Color rojo',
    ])->assertCreated()->assertJsonPath('message', 'Color registrado correctamente.');

    $this->assertDatabaseHas('color_vehicle', ['nombre' => 'Rojo', 'color_rgb' => '#FF0000', 'descripcion' => 'Color rojo']);
});

it('actualiza un color desde el formulario AJAX con metodo PUT', function () {
    $color = ColorVehiculo::create(['nombre' => 'Rojo', 'color_rgb' => '#FF0000', 'descripcion' => 'Color rojo']);

    $this->post(route('panel.vehiculos.colores.update', $color), [
        '_method' => 'PUT', 'nombre' => 'Azul', 'color_rgb' => '#0000FF', 'descripcion' => 'Color azul',
    ], ['Accept' => 'application/json'])
        ->assertOk()->assertJsonPath('message', 'Color actualizado correctamente.');

    $this->assertDatabaseHas('color_vehicle', ['id' => $color->id, 'nombre' => 'Azul', 'color_rgb' => '#0000FF']);
});

it('devuelve 422 con los campos requeridos sin registrar un color', function () {
    $this->postJson(route('panel.vehiculos.colores.store'), [])
        ->assertUnprocessable()->assertJsonValidationErrors(['nombre', 'color_rgb', 'descripcion']);

    $this->assertDatabaseEmpty('color_vehicle');
});

it('devuelve 422 si el codigo RGB no es hexadecimal', function () {
    $this->postJson(route('panel.vehiculos.colores.store'), [
        'nombre' => 'Rojo', 'color_rgb' => 'red; color:black', 'descripcion' => 'Color rojo',
    ])->assertUnprocessable()->assertJsonValidationErrors('color_rgb');

    $this->assertDatabaseEmpty('color_vehicle');
});

it('rechaza un nombre repetido sin modificar el color existente', function () {
    ColorVehiculo::create(['nombre' => 'Rojo', 'color_rgb' => '#FF0000', 'descripcion' => 'Original']);

    $this->postJson(route('panel.vehiculos.colores.store'), [
        'nombre' => 'Rojo', 'color_rgb' => '#000000', 'descripcion' => 'Repetido',
    ])->assertUnprocessable()->assertJsonValidationErrors('nombre');

    $this->assertDatabaseCount('color_vehicle', 1);
    $this->assertDatabaseHas('color_vehicle', ['nombre' => 'Rojo', 'descripcion' => 'Original']);
});

it('permite editar un color conservando su propio nombre', function () {
    $color = ColorVehiculo::create(['nombre' => 'Rojo', 'color_rgb' => '#FF0000', 'descripcion' => 'Original']);

    $this->putJson(route('panel.vehiculos.colores.update', $color), [
        'nombre' => 'Rojo', 'color_rgb' => '#AA0000', 'descripcion' => 'Actualizado',
    ])->assertOk();

    $this->assertDatabaseHas('color_vehicle', ['id' => $color->id, 'color_rgb' => '#AA0000']);
});

it('elimina un color sin vehiculos mediante AJAX', function () {
    $color = ColorVehiculo::create(['nombre' => 'Rojo', 'color_rgb' => '#FF0000', 'descripcion' => 'Color rojo']);

    $this->deleteJson(route('panel.vehiculos.colores.destroy', $color))
        ->assertOk()->assertJsonPath('message', 'Color eliminado correctamente.');

    $this->assertModelMissing($color);
});

it('devuelve 422 al intentar eliminar un color usado por un vehiculo', function () {
    $vehiculo = Vehiculo::factory()->create();
    $color = $vehiculo->color;

    $this->deleteJson(route('panel.vehiculos.colores.destroy', $color))
        ->assertUnprocessable()
        ->assertJsonPath('message', 'No se puede eliminar: hay vehículos con este color.');

    $this->assertModelExists($color);
    $this->assertModelExists($vehiculo);
});

it('conserva el registro tradicional con redireccion', function () {
    $this->post(route('panel.vehiculos.colores.store'), [
        'nombre' => 'Rojo', 'color_rgb' => '#FF0000', 'descripcion' => 'Color rojo',
    ])->assertRedirect(route('panel.vehiculos.colores'));

    $this->assertDatabaseHas('color_vehicle', ['nombre' => 'Rojo']);
});

it('conserva la edicion tradicional con redireccion', function () {
    $color = ColorVehiculo::create(['nombre' => 'Rojo', 'color_rgb' => '#FF0000', 'descripcion' => 'Original']);

    $this->put(route('panel.vehiculos.colores.update', $color), [
        'nombre' => 'Azul', 'color_rgb' => '#0000FF', 'descripcion' => 'Actualizado',
    ])->assertRedirect(route('panel.vehiculos.colores'));

    $this->assertDatabaseHas('color_vehicle', ['id' => $color->id, 'nombre' => 'Azul']);
});

it('conserva la eliminacion tradicional con redireccion', function () {
    $color = ColorVehiculo::create(['nombre' => 'Rojo', 'color_rgb' => '#FF0000', 'descripcion' => 'Original']);

    $this->delete(route('panel.vehiculos.colores.destroy', $color))
        ->assertRedirect(route('panel.vehiculos.colores'));

    $this->assertModelMissing($color);
});

it('conserva el rechazo tradicional al eliminar un color usado por un vehiculo', function () {
    $vehiculo = Vehiculo::factory()->create();
    $color = $vehiculo->color;

    $this->delete(route('panel.vehiculos.colores.destroy', $color))
        ->assertRedirect(route('panel.vehiculos.colores'))
        ->assertSessionHas('error', 'No se puede eliminar: hay vehículos con este color.');

    $this->assertModelExists($color);
});
