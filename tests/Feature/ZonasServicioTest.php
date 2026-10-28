<?php

use App\Models\CoordenadasZona;
use App\Models\Distrito;
use App\Models\Personal;
use App\Models\Provincia;
use App\Models\Zona;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->actingAs(Personal::factory()->conAccesoPanelWeb()->create(), 'personal');
});

/**
 * Cuadrado de `$ladoMetros` por lado cerca de Chiclayo, como lista de puntos lat/lng.
 *
 * @return array<int, array{lat: float, lng: float}>
 */
function cuadradoEnPeru(float $ladoMetros): array
{
    $latitudInicial = -6.77;
    $longitudInicial = -79.84;
    $deltaLat = $ladoMetros / 111_320;
    $deltaLng = $ladoMetros / (111_320 * cos(deg2rad($latitudInicial + $deltaLat / 2)));

    return [
        ['lat' => $latitudInicial, 'lng' => $longitudInicial],
        ['lat' => $latitudInicial, 'lng' => $longitudInicial + $deltaLng],
        ['lat' => $latitudInicial + $deltaLat, 'lng' => $longitudInicial + $deltaLng],
        ['lat' => $latitudInicial + $deltaLat, 'lng' => $longitudInicial],
    ];
}

it('crea una zona junto con su perímetro y calcula el área en el servidor', function () {
    $distrito = Distrito::factory()->create();

    // Cuadrado de 1km x 1km en Chiclayo, para predecir el área esperada
    // sin depender de la propia fórmula del controlador.
    $cuadrado = cuadradoEnPeru(1000);

    $respuesta = $this->post(route('panel.zonas.zonas-servicio.store'), [
        'distrito_id' => $distrito->id,
        'nombre' => 'Sector A',
        'descripcion' => 'Zona de prueba',
        'estado' => true,
        'area' => 999, // valor manipulado a propósito: el servidor debe ignorarlo
        'coordenadas' => [
            ...$cuadrado,
        ],
    ]);

    $respuesta->assertRedirect(route('panel.zonas.zonas-servicio.index'));

    $zona = Zona::where('nombre', 'Sector A')->firstOrFail();

    expect($zona->area)->toEqualWithDelta(1.0, 0.01); // ~1 km², no los 999 enviados
    expect($zona->coordenadas)->toHaveCount(4);
    expect($zona->coordenadas->pluck('orden_punto')->all())->toBe([1, 2, 3, 4]);
});

it('no crea una zona con un perímetro de menos de 3 puntos', function () {
    $distrito = Distrito::factory()->create();

    $this->post(route('panel.zonas.zonas-servicio.store'), [
        'distrito_id' => $distrito->id,
        'nombre' => 'Sector Inválido',
        'estado' => true,
        'coordenadas' => [
            ['lat' => -6.77, 'lng' => -79.84],
            ['lat' => -6.77, 'lng' => -79.83],
        ],
    ])->assertSessionHasErrors('coordenadas');

    $this->assertDatabaseMissing('zonas', ['nombre' => 'Sector Inválido']);
});

it('actualiza una zona reemplazando su perímetro anterior por completo', function () {
    $zona = Zona::factory()->create();
    CoordenadasZona::factory()->for($zona)->create(['orden_punto' => 1]);
    CoordenadasZona::factory()->for($zona)->create(['orden_punto' => 2]);
    CoordenadasZona::factory()->for($zona)->create(['orden_punto' => 3]);

    $cuadrado = cuadradoEnPeru(2000);

    $this->put(route('panel.zonas.zonas-servicio.update', $zona), [
        'distrito_id' => $zona->distrito_id,
        'nombre' => 'Sector Actualizado',
        'estado' => true,
        'coordenadas' => [
            ...$cuadrado,
        ],
    ])->assertRedirect(route('panel.zonas.zonas-servicio.index'));

    $zona->refresh();

    expect($zona->nombre)->toBe('Sector Actualizado');
    expect($zona->area)->toEqualWithDelta(4.0, 0.02); // (2km)^2 = 4km²
    expect($zona->coordenadas)->toHaveCount(4); // las 3 antiguas fueron reemplazadas, no acumuladas
});

it('elimina una zona y sus coordenadas en cascada', function () {
    $zona = Zona::factory()->create();
    CoordenadasZona::factory()->for($zona)->create();

    $this->delete(route('panel.zonas.zonas-servicio.destroy', $zona))
        ->assertRedirect(route('panel.zonas.zonas-servicio.index'));

    $this->assertModelMissing($zona);
    $this->assertDatabaseMissing('coordenadas_zona', ['zona_id' => $zona->id]);
});

it('cambia el estado de una zona de activa a inactiva y viceversa', function () {
    $zona = Zona::factory()->create(['estado' => true]);

    $this->patch(route('panel.zonas.zonas-servicio.estado', $zona))
        ->assertRedirect();

    expect($zona->fresh()->estado)->toBeFalse();

    $this->patch(route('panel.zonas.zonas-servicio.estado', $zona))
        ->assertRedirect();

    expect($zona->fresh()->estado)->toBeTrue();
});

it('el scope deChiclayo solo incluye distritos de la provincia de Chiclayo', function () {
    $chiclayo = Provincia::factory()->create(['nombre' => 'Chiclayo']);
    $otraProvincia = Provincia::factory()->create(['nombre' => 'Piura']);

    $distritoDeChiclayo = Distrito::factory()->for($chiclayo)->create([
        'departamento_id' => $chiclayo->departamento_id,
        'nombre' => 'José Leonardo Ortiz',
    ]);
    Distrito::factory()->for($otraProvincia)->create([
        'departamento_id' => $otraProvincia->departamento_id,
        'nombre' => 'Castilla',
    ]);

    $resultado = Distrito::deChiclayo()->pluck('nombre');

    expect($resultado)->toContain('José Leonardo Ortiz');
    expect($resultado)->not->toContain('Castilla');
});

it('muestra el mapa con todas las zonas registradas', function () {
    $zona = Zona::factory()->create(['nombre' => 'Sector Mapa', 'estado' => true]);
    CoordenadasZona::factory()->for($zona)->create(['orden_punto' => 1, 'latitud' => -6.77, 'longitud' => -79.84]);
    Zona::factory()->create(['nombre' => 'Sector Inactivo', 'estado' => false]);

    $this->get(route('panel.zonas.mapa'))
        ->assertOk()
        ->assertSee('Mapa de Zonas')
        ->assertSee('Sector Mapa')
        ->assertSee('Sector Inactivo')
        ->assertViewHas('perimetros', fn (array $perimetros) => count($perimetros) === 2);
});

it('muestra el mapa aunque no haya zonas', function () {
    $this->get(route('panel.zonas.mapa'))->assertOk()->assertSee('0 zonas registradas');
});

it('ofrece el acceso al mapa desde la pantalla de programación', function () {
    $this->actingAs(Personal::factory()->conAccesoPanelWeb()->create())
        ->get(route('panel.programaciones.index'))
        ->assertOk()
        ->assertSee('Ver Mapa de Zonas')
        ->assertSee(route('panel.zonas.mapa'));
});

it('la tabla de zonas pide sus filas en JSON, con la ubicación, el perímetro y las URLs de cada acción', function () {
    $zona = Zona::factory()->create(['nombre' => 'Sector Tabla']);
    CoordenadasZona::factory()->for($zona)->create(['orden_punto' => 1]);

    $this->get(route('panel.zonas.zonas-servicio.index'))->assertOk()->assertSee('tablaZonas');

    $this->getJson(route('panel.zonas.zonas-servicio.index'))
        ->assertOk()
        ->assertJsonPath('data.0.nombre', 'Sector Tabla')
        ->assertJsonPath('data.0.coordenadas_count', 1)
        ->assertJsonPath('data.0.distrito_id', $zona->distrito_id)
        ->assertJsonStructure(['data' => [['departamento_id', 'provincia_id', 'puntos', 'coordenadas' => [['latitud', 'longitud']], 'creado' => ['mostrar', 'ordenar'], 'actualizar_url', 'eliminar_url', 'estado_url']], 'perimetros'])
        ->assertJsonCount(1, 'perimetros');
});

it('guarda, actualiza y elimina zonas por JSON, y devuelve los errores del perímetro como JSON', function () {
    $distrito = Distrito::factory()->create();
    $datos = ['distrito_id' => $distrito->id, 'nombre' => 'Sector JSON', 'coordenadas' => cuadradoEnPeru(1000)];

    $this->postJson(route('panel.zonas.zonas-servicio.store'), $datos)->assertCreated()->assertJsonStructure(['message']);
    $this->postJson(route('panel.zonas.zonas-servicio.store'), ['distrito_id' => $distrito->id, 'nombre' => 'Corta', 'coordenadas' => array_slice(cuadradoEnPeru(500), 0, 2)])
        ->assertUnprocessable()->assertJsonValidationErrors('coordenadas');

    $zona = Zona::firstWhere('nombre', 'Sector JSON');
    $this->putJson(route('panel.zonas.zonas-servicio.update', $zona), [...$datos, 'nombre' => 'Sector JSON 2'])->assertOk();
    expect($zona->fresh()->nombre)->toBe('Sector JSON 2');

    $this->deleteJson(route('panel.zonas.zonas-servicio.destroy', $zona))->assertOk();
    $this->assertModelMissing($zona);
});
