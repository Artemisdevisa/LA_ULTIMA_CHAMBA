<?php

use App\Models\Funcion;
use App\Models\Personal;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('redirige al login las rutas de vehiculos sin sesion', function (string $metodo, string $ruta) {
    $this->call($metodo, '/panel/vehiculos'.$ruta)->assertRedirect(route('login'));
})->with([
    'inicio' => ['GET', ''],
    'vehiculos' => ['GET', '/listado'],
    'crear vehiculo' => ['POST', '/listado'],
    'validar campo' => ['POST', '/listado/validar-campo'],
    'editar vehiculo' => ['PUT', '/listado/1'],
    'eliminar vehiculo' => ['DELETE', '/listado/1'],
    'estado vehiculo' => ['PATCH', '/listado/1/estado'],
    'subir imagen' => ['POST', '/listado/1/imagenes'],
    'consultar imagenes' => ['GET', '/listado/1/imagenes'],
    'imagen principal' => ['PATCH', '/imagenes/1/principal'],
    'eliminar imagen' => ['DELETE', '/imagenes/1'],
    'marcas' => ['GET', '/marcas'],
    'crear marca' => ['POST', '/marcas'],
    'editar marca' => ['PUT', '/marcas/1'],
    'eliminar marca' => ['DELETE', '/marcas/1'],
    'estado marca' => ['PATCH', '/marcas/1/estado'],
    'modelos' => ['GET', '/modelos'],
    'crear modelo' => ['POST', '/modelos'],
    'editar modelo' => ['PUT', '/modelos/1'],
    'eliminar modelo' => ['DELETE', '/modelos/1'],
    'colores' => ['GET', '/colores'],
    'crear color' => ['POST', '/colores'],
    'editar color' => ['PUT', '/colores/1'],
    'eliminar color' => ['DELETE', '/colores/1'],
    'tipos' => ['GET', '/tipos_vehiculos'],
    'crear tipo' => ['POST', '/tipos_vehiculos'],
    'editar tipo' => ['PUT', '/tipos_vehiculos/1'],
    'eliminar tipo' => ['DELETE', '/tipos_vehiculos/1'],
    'estado tipo' => ['PATCH', '/tipos_vehiculos/1/estado'],
]);

it('devuelve 401 al pedir datos de colores sin sesion', function () {
    $this->getJson(route('panel.vehiculos.colores'))->assertUnauthorized();
});

it('no registra colores por AJAX sin sesion', function () {
    $this->postJson(route('panel.vehiculos.colores.store'), [
        'nombre' => 'Rojo', 'color_rgb' => '#FF0000', 'descripcion' => 'Color rojo',
    ])->assertUnauthorized();

    $this->assertDatabaseEmpty('color_vehicle');
});

it('devuelve 401 si la sesion pertenece a un ciudadano', function () {
    $this->actingAs(User::factory()->create(), 'web')
        ->getJson(route('panel.vehiculos.colores'))->assertUnauthorized();
});

it('devuelve 403 al personal sin acceso al panel', function (bool $activo, bool $cuenta, bool $app) {
    $personal = Personal::factory()->for(Funcion::factory()->state([
        'requiere_cuenta' => $cuenta, 'acceso_app' => $app,
    ]), 'funcion')->create(['activo' => $activo]);

    $this->actingAs($personal, 'personal')
        ->getJson(route('panel.vehiculos.colores'))
        ->assertForbidden()
        ->assertJsonPath('message', 'Tu cuenta no tiene acceso al panel web.');
})->with([
    'cuenta desactivada' => [false, true, false],
    'funcion sin cuenta de panel' => [true, false, false],
    'funcion de la app movil' => [true, true, true],
]);

it('devuelve 403 si la funcion del personal fue eliminada', function () {
    $personal = Personal::factory()->conAccesoPanelWeb()->create();
    $personal->funcion->delete();

    $this->actingAs($personal->fresh(), 'personal')
        ->getJson(route('panel.vehiculos.colores'))->assertForbidden();
});

it('permite al personal autorizado abrir las cinco secciones', function (string $ruta) {
    $this->actingAs(Personal::factory()->conAccesoPanelWeb()->create(), 'personal')
        ->get(route($ruta))->assertOk();
})->with([
    'panel.vehiculos.listado',
    'panel.vehiculos.marcas',
    'panel.vehiculos.modelos',
    'panel.vehiculos.colores',
    'panel.vehiculos.tipos_vehiculos',
]);
