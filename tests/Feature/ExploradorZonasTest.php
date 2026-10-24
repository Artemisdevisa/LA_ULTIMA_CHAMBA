<?php

use App\Models\CoordenadasZona;
use App\Models\Departamento;
use App\Models\Distrito;
use App\Models\Personal;
use App\Models\Provincia;
use App\Models\Zona;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->actingAs(Personal::factory()->conAccesoPanelWeb()->create());
});

it('muestra el explorador de zonas geograficas con selectores de ubicacion', function () {
    $departamento = Departamento::factory()->create(['nombre' => 'Lambayeque']);
    $provincia = Provincia::factory()->for($departamento)->create(['nombre' => 'Chiclayo']);
    $distrito = Distrito::factory()->for($provincia)->create(['nombre' => 'José Leonardo Ortiz']);

    $zona = Zona::factory()->for($distrito)->create(['nombre' => 'Sector Test', 'estado' => true]);
    CoordenadasZona::factory()->for($zona)->create(['orden_punto' => 1, 'latitud' => -6.77, 'longitud' => -79.84]);

    $this->get(route('panel.zonas.mapa'))
        ->assertOk()
        ->assertSee('Explorador de Zonas Geográficas')
        ->assertSee('Mapa de Zonas')
        ->assertSee('Lambayeque')
        ->assertSee('Chiclayo')
        ->assertSee('José Leonardo Ortiz')
        ->assertViewHas('departamentos')
        ->assertViewHas('provincias')
        ->assertViewHas('distritos')
        ->assertViewHas('perimetros');
});

it('responde a la ruta alias explorador', function () {
    $this->get(route('panel.zonas.explorador'))
        ->assertOk()
        ->assertSee('Explorador de Zonas Geográficas');
});

it('filtra perimetros via json para peticiones asincronas segun departamento, provincia o distrito', function () {
    $dep1 = Departamento::factory()->create(['nombre' => 'Lambayeque']);
    $prov1 = Provincia::factory()->for($dep1)->create(['nombre' => 'Chiclayo']);
    $dist1 = Distrito::factory()->for($prov1)->create(['nombre' => 'JLO']);

    $dep2 = Departamento::factory()->create(['nombre' => 'La Libertad']);
    $prov2 = Provincia::factory()->for($dep2)->create(['nombre' => 'Trujillo']);
    $dist2 = Distrito::factory()->for($prov2)->create(['nombre' => 'Trujillo Centro']);

    $zona1 = Zona::factory()->for($dist1)->create(['nombre' => 'Zona Chiclayo']);
    $zona2 = Zona::factory()->for($dist2)->create(['nombre' => 'Zona Trujillo']);

    // Filtrar por Departamento 1
    $respDep = $this->getJson(route('panel.zonas.mapa', ['departamento_id' => $dep1->id]))
        ->assertOk()
        ->json();

    expect($respDep['total'])->toBe(1)
        ->and($respDep['perimetros'][0]['nombre'])->toBe('Zona Chiclayo');

    // Filtrar por Distrito 2
    $respDist = $this->getJson(route('panel.zonas.mapa', ['distrito_id' => $dist2->id]))
        ->assertOk()
        ->json();

    expect($respDist['total'])->toBe(1)
        ->and($respDist['perimetros'][0]['nombre'])->toBe('Zona Trujillo');
});
