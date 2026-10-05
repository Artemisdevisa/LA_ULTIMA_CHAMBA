<?php

use App\Models\CoordenadasZona;
use App\Models\Distrito;
use App\Models\Provincia;
use App\Models\Zona;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('crea una zona junto con su perímetro y calcula el área en el servidor', function () {
    $distrito = Distrito::factory()->create();

    // Cuadrado de 1km x 1km sobre el ecuador (cos(0) = 1), para poder
    // predecir el área esperada sin depender de la propia fórmula del controlador.
    $lado = 1000 / 111_320;

    $respuesta = $this->post(route('panel.zonas-servicio.listado.store'), [
        'distrito_id' => $distrito->id,
        'nombre' => 'Sector A',
        'descripcion' => 'Zona de prueba',
        'estado' => true,
        'area' => 999, // valor manipulado a propósito: el servidor debe ignorarlo
        'coordenadas' => [
            ['lat' => 0, 'lng' => 0],
            ['lat' => 0, 'lng' => $lado],
            ['lat' => $lado, 'lng' => $lado],
            ['lat' => $lado, 'lng' => 0],
        ],
    ]);

    $respuesta->assertRedirect(route('panel.zonas-servicio.listado.index'));

    $zona = Zona::where('nombre', 'Sector A')->firstOrFail();

    expect($zona->area)->toEqualWithDelta(1.0, 0.01); // ~1 km², no los 999 enviados
    expect($zona->coordenadas)->toHaveCount(4);
    expect($zona->coordenadas->pluck('orden_punto')->all())->toBe([1, 2, 3, 4]);
});

it('no crea una zona con un perímetro de menos de 3 puntos', function () {
    $distrito = Distrito::factory()->create();

    $this->post(route('panel.zonas-servicio.listado.store'), [
        'distrito_id' => $distrito->id,
        'nombre' => 'Sector Inválido',
        'estado' => true,
        'coordenadas' => [
            ['lat' => 0, 'lng' => 0],
            ['lat' => 0, 'lng' => 0.01],
        ],
    ])->assertSessionHasErrors('coordenadas');

    $this->assertDatabaseMissing('zonas', ['nombre' => 'Sector Inválido']);
});

it('actualiza una zona reemplazando su perímetro anterior por completo', function () {
    $zona = Zona::factory()->create();
    CoordenadasZona::factory()->for($zona)->create(['orden_punto' => 1]);
    CoordenadasZona::factory()->for($zona)->create(['orden_punto' => 2]);
    CoordenadasZona::factory()->for($zona)->create(['orden_punto' => 3]);

    $lado = 2000 / 111_320;

    $this->put(route('panel.zonas-servicio.listado.update', $zona), [
        'distrito_id' => $zona->distrito_id,
        'nombre' => 'Sector Actualizado',
        'estado' => true,
        'coordenadas' => [
            ['lat' => 0, 'lng' => 0],
            ['lat' => 0, 'lng' => $lado],
            ['lat' => $lado, 'lng' => $lado],
            ['lat' => $lado, 'lng' => 0],
        ],
    ])->assertRedirect(route('panel.zonas-servicio.listado.index'));

    $zona->refresh();

    expect($zona->nombre)->toBe('Sector Actualizado');
    expect($zona->area)->toEqualWithDelta(4.0, 0.02); // (2km)^2 = 4km²
    expect($zona->coordenadas)->toHaveCount(4); // las 3 antiguas fueron reemplazadas, no acumuladas
});

it('elimina una zona y sus coordenadas en cascada', function () {
    $zona = Zona::factory()->create();
    CoordenadasZona::factory()->for($zona)->create();

    $this->delete(route('panel.zonas-servicio.listado.destroy', $zona))
        ->assertRedirect(route('panel.zonas-servicio.listado.index'));

    $this->assertModelMissing($zona);
    $this->assertDatabaseMissing('coordenadas_zona', ['zona_id' => $zona->id]);
});

it('cambia el estado de una zona de activa a inactiva y viceversa', function () {
    $zona = Zona::factory()->create(['estado' => true]);

    $this->patch(route('panel.zonas-servicio.listado.estado', $zona))
        ->assertRedirect();

    expect($zona->fresh()->estado)->toBeFalse();

    $this->patch(route('panel.zonas-servicio.listado.estado', $zona))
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
