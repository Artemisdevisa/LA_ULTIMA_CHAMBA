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

/**
 * Rectángulo de coordenadas [lat, lng] por sus esquinas, en el orden en que se dibujaría.
 *
 * @return array<int, array{0: float, 1: float}>
 */
function rectangulo(float $norte, float $sur, float $oeste, float $este): array
{
    return [[$norte, $oeste], [$norte, $este], [$sur, $este], [$sur, $oeste]];
}

/**
 * Convierte puntos [lat, lng] al formato del formulario.
 *
 * @param  array<int, array{0: float, 1: float}>  $puntos
 * @return array<int, array{lat: float, lng: float}>
 */
function comoCoordenadas(array $puntos): array
{
    return array_map(fn (array $punto) => ['lat' => $punto[0], 'lng' => $punto[1]], $puntos);
}

/**
 * Registra una zona con ese perímetro directamente en la BD.
 *
 * @param  array<int, array{0: float, 1: float}>  $puntos
 */
function zonaConPerimetro(string $nombre, array $puntos, bool $estado = true): Zona
{
    $zona = Zona::factory()->create(['nombre' => $nombre, 'estado' => $estado]);

    foreach ($puntos as $indice => [$lat, $lng]) {
        CoordenadasZona::factory()->for($zona)->create(['latitud' => $lat, 'longitud' => $lng, 'orden_punto' => $indice + 1]);
    }

    return $zona;
}

/**
 * @param  array<int, array{0: float, 1: float}>  $puntos
 */
function intentarRegistrarZona(array $puntos, string $nombre = 'Zona Nueva')
{
    return test()->post(route('panel.zonas.zonas-servicio.store'), [
        'distrito_id' => Distrito::factory()->create()->id,
        'nombre' => $nombre,
        'coordenadas' => comoCoordenadas($puntos),
    ]);
}

// Superposición de perímetros (geometría) ---------------------------------------

// Zona base: cuadrado de ~1,1 km en José Leonardo Ortiz, entre lat -6.760 y -6.770 y lng -79.840 y -79.830
it('detecta cuándo dos perímetros se superponen', function (array $otro, bool $seSuperponen) {
    $base = rectangulo(-6.760, -6.770, -79.840, -79.830);

    expect(Zona::perimetrosSeSuperponen($base, $otro))->toBe($seSuperponen)
        ->and(Zona::perimetrosSeSuperponen($otro, $base))->toBe($seSuperponen);
})->with([
    'se cruzan a medias' => [rectangulo(-6.765, -6.775, -79.835, -79.825), true],
    'uno dentro del otro' => [rectangulo(-6.763, -6.767, -79.837, -79.833), true],
    'idénticos' => [rectangulo(-6.760, -6.770, -79.840, -79.830), true],
    'uno cubre al otro por completo' => [rectangulo(-6.750, -6.780, -79.850, -79.820), true],
    'forman una cruz' => [rectangulo(-6.750, -6.780, -79.837, -79.833), true],
    'la mitad exacta del otro' => [[[-6.760, -79.840], [-6.760, -79.830], [-6.770, -79.830]], true],
    'comparten solo un borde' => [rectangulo(-6.760, -6.770, -79.830, -79.820), false],
    'comparten parte de un borde' => [rectangulo(-6.765, -6.775, -79.830, -79.820), false],
    'se tocan en una esquina' => [rectangulo(-6.770, -6.780, -79.830, -79.820), false],
    'están separados' => [rectangulo(-6.780, -6.790, -79.840, -79.830), false],
]);

it('no considera superposición un margen menor a la tolerancia pero sí una invasión clara', function () {
    $base = rectangulo(-6.760, -6.770, -79.840, -79.830);
    // 0,0000045° de longitud son unos 0,5 m: dentro de la tolerancia de 1 m
    $rozando = rectangulo(-6.760, -6.770, -79.8300045, -79.820);
    // 0,0001° son unos 11 m: una invasión clara
    $invadiendo = rectangulo(-6.760, -6.770, -79.8301, -79.820);

    expect(Zona::perimetrosSeSuperponen($base, $rozando))->toBeFalse()
        ->and(Zona::perimetrosSeSuperponen($base, $invadiendo))->toBeTrue();
});

it('ignora polígonos con menos de 3 puntos', function () {
    expect(Zona::perimetrosSeSuperponen(rectangulo(-6.760, -6.770, -79.840, -79.830), [[-6.765, -79.835], [-6.766, -79.836]]))->toBeFalse();
});

// Registro y edición ---------------------------------------------------------------

it('rechaza registrar una zona que se superpone con otra y dice con cuál', function () {
    zonaConPerimetro('Sector Norte', rectangulo(-6.760, -6.770, -79.840, -79.830));

    intentarRegistrarZona(rectangulo(-6.765, -6.775, -79.835, -79.825))
        ->assertSessionHasErrors(['coordenadas' => 'El perímetro se superpone con la zona «Sector Norte». Las zonas no pueden superponerse: ajusta los puntos.']);

    expect(Zona::count())->toBe(1);
});

it('rechaza una zona que cubre por completo a otra o que queda dentro de otra', function (array $perimetro) {
    zonaConPerimetro('Sector Norte', rectangulo(-6.760, -6.770, -79.840, -79.830));

    intentarRegistrarZona($perimetro)->assertSessionHasErrors('coordenadas');
})->with([
    'cubre' => [rectangulo(-6.750, -6.780, -79.850, -79.820)],
    'dentro' => [rectangulo(-6.763, -6.767, -79.837, -79.833)],
]);

it('nombra varias zonas cuando choca con más de una', function () {
    zonaConPerimetro('Sector A', rectangulo(-6.760, -6.770, -79.840, -79.830));
    zonaConPerimetro('Sector B', rectangulo(-6.760, -6.770, -79.830, -79.820));

    intentarRegistrarZona(rectangulo(-6.765, -6.775, -79.835, -79.825))
        ->assertSessionHasErrors('coordenadas');

    expect(session('errors')->first('coordenadas'))->toContain('las zonas «Sector A», «Sector B»');
});

it('permite registrar zonas que comparten un borde o están separadas', function () {
    zonaConPerimetro('Sector Norte', rectangulo(-6.760, -6.770, -79.840, -79.830));

    intentarRegistrarZona(rectangulo(-6.760, -6.770, -79.830, -79.820), 'Vecina')->assertSessionHasNoErrors();
    intentarRegistrarZona(rectangulo(-6.780, -6.790, -79.840, -79.830), 'Lejana')->assertSessionHasNoErrors();

    expect(Zona::count())->toBe(3);
});

it('también cuenta como superposición con una zona inactiva', function () {
    zonaConPerimetro('Sector Cerrado', rectangulo(-6.760, -6.770, -79.840, -79.830), estado: false);

    intentarRegistrarZona(rectangulo(-6.765, -6.775, -79.835, -79.825))->assertSessionHasErrors('coordenadas');
});

it('al editar una zona no choca consigo misma', function () {
    $zona = zonaConPerimetro('Sector Norte', rectangulo(-6.760, -6.770, -79.840, -79.830));

    $this->put(route('panel.zonas.zonas-servicio.update', $zona), [
        'distrito_id' => $zona->distrito_id,
        'nombre' => 'Sector Norte',
        'coordenadas' => comoCoordenadas(rectangulo(-6.761, -6.771, -79.841, -79.831)),
    ])->assertSessionHasNoErrors();
});

it('al editar una zona no puede invadir a otra', function () {
    $zona = zonaConPerimetro('Sector Norte', rectangulo(-6.760, -6.770, -79.840, -79.830));
    zonaConPerimetro('Sector Este', rectangulo(-6.760, -6.770, -79.830, -79.820));

    $this->put(route('panel.zonas.zonas-servicio.update', $zona), [
        'distrito_id' => $zona->distrito_id,
        'nombre' => 'Sector Norte',
        'coordenadas' => comoCoordenadas(rectangulo(-6.760, -6.770, -79.840, -79.825)),
    ])->assertSessionHasErrors('coordenadas');

    expect($zona->coordenadas()->count())->toBe(4);
});

// Verificación inmediata al dibujar -------------------------------------------------

it('avisa al terminar de dibujar si el perímetro choca con otra zona', function () {
    $otra = zonaConPerimetro('Sector Norte', rectangulo(-6.760, -6.770, -79.840, -79.830));

    $this->postJson(route('panel.zonas.zonas-servicio.verificar-perimetro'), ['coordenadas' => comoCoordenadas(rectangulo(-6.765, -6.775, -79.835, -79.825))])
        ->assertOk()
        ->assertJson(['valido' => false, 'zonas' => [$otra->id]])
        ->assertJsonPath('mensaje', fn (string $mensaje) => str_contains($mensaje, 'Sector Norte'));

    $this->postJson(route('panel.zonas.zonas-servicio.verificar-perimetro'), ['coordenadas' => comoCoordenadas(rectangulo(-6.780, -6.790, -79.840, -79.830))])
        ->assertOk()
        ->assertJson(['valido' => true, 'mensaje' => null, 'zonas' => []]);
});

it('la verificación ignora la zona que se está editando', function () {
    $zona = zonaConPerimetro('Sector Norte', rectangulo(-6.760, -6.770, -79.840, -79.830));

    $this->postJson(route('panel.zonas.zonas-servicio.verificar-perimetro'), [
        'zona_id' => $zona->id,
        'coordenadas' => comoCoordenadas(rectangulo(-6.761, -6.771, -79.841, -79.831)),
    ])->assertOk()->assertJson(['valido' => true]);
});

it('la verificación exige un perímetro de al menos 3 puntos dentro del Perú', function () {
    $this->postJson(route('panel.zonas.zonas-servicio.verificar-perimetro'), ['coordenadas' => comoCoordenadas([[-6.76, -79.84], [-6.77, -79.83]])])
        ->assertStatus(422);

    $this->postJson(route('panel.zonas.zonas-servicio.verificar-perimetro'), ['coordenadas' => comoCoordenadas(rectangulo(40.5, 40.4, -3.8, -3.7))])
        ->assertStatus(422);
});

// Estado ---------------------------------------------------------------------------

it('el botón de estado recibe la clave que necesita para repintarse', function () {
    $zona = Zona::factory()->create(['estado' => true]);

    $this->patchJson(route('panel.zonas.zonas-servicio.estado', $zona))
        ->assertOk()
        ->assertJson(['activo' => false, 'estado' => false]);

    $this->patchJson(route('panel.zonas.zonas-servicio.estado', $zona))
        ->assertOk()
        ->assertJson(['activo' => true, 'estado' => true]);
});

// José Leonardo Ortiz predeterminado -----------------------------------------------

it('propone José Leonardo Ortiz como distrito al registrar una zona', function () {
    $lambayeque = Departamento::factory()->create(['nombre' => 'Lambayeque']);
    $chiclayo = Provincia::factory()->create(['nombre' => 'Chiclayo', 'departamento_id' => $lambayeque->id]);
    $jlo = Distrito::factory()->create(['nombre' => 'Jose Leonardo Ortiz', 'provincia_id' => $chiclayo->id]);
    // Un homónimo en otra provincia no debe confundirse
    Distrito::factory()->create(['nombre' => 'Jose Leonardo Ortiz', 'provincia_id' => Provincia::factory()->create(['nombre' => 'Otra'])->id]);

    $this->get(route('panel.zonas.zonas-servicio.index'))
        ->assertOk()
        ->assertViewHas('distritoPredeterminado', $jlo->id);
});

it('no falla si José Leonardo Ortiz aún no está cargado', function () {
    $this->get(route('panel.zonas.zonas-servicio.index'))
        ->assertOk()
        ->assertViewHas('distritoPredeterminado', null);
});

// Modal ----------------------------------------------------------------------------

it('el modal de registrar y editar zona es ancho y con cuerpo desplazable', function () {
    $this->get(route('panel.zonas.zonas-servicio.index'))
        ->assertOk()
        ->assertSee('modal-xl modal-zona modal-dialog-scrollable', false)
        ->assertSee('verificar-perimetro', false);
});

it('al reabrir por error muestra el mensaje real de superposición', function () {
    zonaConPerimetro('Sector Norte', rectangulo(-6.760, -6.770, -79.840, -79.830));

    $this->from(route('panel.zonas.zonas-servicio.index'))
        ->post(route('panel.zonas.zonas-servicio.store'), [
            '_modal' => 'modalZona',
            'distrito_id' => Distrito::factory()->create()->id,
            'nombre' => 'Choca',
            'coordenadas' => comoCoordenadas(rectangulo(-6.765, -6.775, -79.835, -79.825)),
        ])
        ->assertRedirect(route('panel.zonas.zonas-servicio.index'));

    $this->get(route('panel.zonas.zonas-servicio.index'))
        ->assertSee('El perímetro se superpone con la zona «Sector Norte»', false);
});

it('el mapa de dibujo permite arrastrar los puntos mientras se edita el perímetro', function () {
    $this->get(route('panel.zonas.zonas-servicio.index'))
        ->assertOk()
        ->assertSee('draggable: editando', false)
        ->assertSee("marcador.on('drag'", false)
        ->assertSee('arrastra un punto numerado para ajustarlo');
});
