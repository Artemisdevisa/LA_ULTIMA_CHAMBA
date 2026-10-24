<?php

use App\Models\ColorVehiculo;
use App\Models\Marca;
use App\Models\Modelo;
use App\Models\Personal;
use App\Models\TipoVehiculo;
use App\Models\Vehiculo;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->actingAs(Personal::factory()->conAccesoPanelWeb()->create(), 'personal');
});

/**
 * Valida un solo campo del formulario de vehículos, como lo hace la pantalla al salir del campo.
 */
function validarCampoDeVehiculo(string $campo, mixed $valor, ?int $id = null)
{
    return test()->postJson(route('panel.vehiculos.listado.validar-campo'), ['campo' => $campo, 'valor' => $valor, 'id' => $id]);
}

/**
 * @return array<string, mixed>
 */
function datosVehiculoDecimales(array $sobrescribir = []): array
{
    $marca = Marca::firstOrCreate(['nombre' => 'Volvo'], ['descripcion' => 'x']);

    return array_merge([
        'placa' => 'ABC123',
        'nombre' => 'Unidad '.uniqid(),
        'anio' => 2022,
        'capacidad_ocupantes' => 3,
        'capacidad_carga' => 7.5,
        'capacidad_combustible' => 100,
        'capacidad_compactacion' => 4.25,
        'descripcion' => 'Unidad de prueba',
        'modelo_id' => Modelo::firstOrCreate(['nombre' => 'FMX'], ['marca_id' => $marca->id])->id,
        'color_id' => ColorVehiculo::firstOrCreate(['nombre' => 'Blanco'], ['color_rgb' => '#FFFFFF', 'descripcion' => 'x'])->id,
        'tipo_vehiculo_id' => TipoVehiculo::firstOrCreate(['nombre' => 'Compactador'], ['descripcion' => 'x'])->id,
    ], $sobrescribir);
}

// Validación de un campo ------------------------------------------------------

it('acepta una placa bien escrita y le avisa si no lo está', function (string $placa, bool $valida) {
    validarCampoDeVehiculo('placa', $placa)->assertOk()->assertJson(['valido' => $valida]);
})->with([
    'XXXXXX' => ['ABC123', true],
    'XX-XXXX' => ['AB-1234', true],
    'XXX-XXX' => ['ABC-123', true],
    'en minúsculas' => ['abc-123', true],
    'muy corta' => ['AB12', false],
    'guion mal puesto' => ['A-BC123', false],
    'con espacio' => ['A1B 123', false],
    'vacía' => ['', false],
]);

it('explica por qué la placa no vale', function () {
    validarCampoDeVehiculo('placa', 'AB12')->assertJson(['valido' => false])
        ->assertJsonPath('mensaje', fn (?string $mensaje) => filled($mensaje));

    validarCampoDeVehiculo('placa', 'ABC123')->assertJson(['valido' => true, 'mensaje' => null]);
});

it('avisa que la placa ya existe aunque cambie el guion, pero no choca con el propio vehículo', function () {
    $vehiculo = Vehiculo::factory()->create(['placa' => 'ABC123']);

    validarCampoDeVehiculo('placa', 'ABC-123')->assertJson(['valido' => false]);
    validarCampoDeVehiculo('placa', 'abc123')->assertJson(['valido' => false]);
    validarCampoDeVehiculo('placa', 'ABC123', $vehiculo->id)->assertJson(['valido' => true]);
    validarCampoDeVehiculo('placa', 'XYZ999')->assertJson(['valido' => true]);
});

it('avisa que el nombre ya existe, salvo en el propio vehículo', function () {
    $vehiculo = Vehiculo::factory()->create(['nombre' => 'Unidad Norte']);

    validarCampoDeVehiculo('nombre', 'Unidad Norte')->assertJson(['valido' => false]);
    validarCampoDeVehiculo('nombre', 'Unidad Norte', $vehiculo->id)->assertJson(['valido' => true]);
    validarCampoDeVehiculo('nombre', '')->assertJson(['valido' => false]);
});

it('valida el año, las capacidades y los campos obligatorios', function (string $campo, mixed $valor, bool $valida) {
    validarCampoDeVehiculo($campo, $valor)->assertOk()->assertJson(['valido' => $valida]);
})->with([
    'año válido' => ['anio', '2020', true],
    'año antiguo' => ['anio', '1900', false],
    'año futuro' => ['anio', '2999', false],
    'año con texto' => ['anio', 'abcd', false],
    'personas válidas' => ['capacidad_ocupantes', '3', true],
    'personas de más' => ['capacidad_ocupantes', '99', false],
    'cero personas' => ['capacidad_ocupantes', '0', false],
    'combustible entero' => ['capacidad_combustible', '120', true],
    'combustible con decimales' => ['capacidad_combustible', '120.5', false],
    'descripción vacía' => ['descripcion', '', false],
    'modelo inexistente' => ['modelo_id', '999', false],
    'tipo vacío' => ['tipo_vehiculo_id', '', false],
]);

it('acepta decimales en la carga y la compactación, hasta 2 decimales', function (string $campo, string $valor, bool $valida) {
    validarCampoDeVehiculo($campo, $valor)->assertJson(['valido' => $valida]);
})->with([
    ['capacidad_carga', '7.5', true],
    ['capacidad_carga', '7.50', true],
    ['capacidad_carga', '8', true],
    ['capacidad_carga', '7.555', false],
    ['capacidad_carga', '-1', false],
    ['capacidad_carga', '10000', false],
    ['capacidad_carga', 'mucho', false],
    ['capacidad_carga', '', false],
    ['capacidad_compactacion', '4.25', true],
    ['capacidad_compactacion', '4.256', false],
]);

it('rechaza un campo que no existe en el formulario', function () {
    validarCampoDeVehiculo('codigo_secreto', 'x')->assertStatus(422);
    $this->postJson(route('panel.vehiculos.listado.validar-campo'), [])->assertStatus(422);
});

// Guardado con decimales ----------------------------------------------------

it('guarda la carga y la compactación con decimales', function () {
    $this->post(route('panel.vehiculos.listado.store'), datosVehiculoDecimales())->assertSessionHasNoErrors();

    $vehiculo = Vehiculo::firstOrFail();

    expect((float) $vehiculo->capacidad_carga)->toBe(7.5)
        ->and((float) $vehiculo->capacidad_compactacion)->toBe(4.25);
});

it('rechaza más de 2 decimales al guardar', function () {
    $this->post(route('panel.vehiculos.listado.store'), datosVehiculoDecimales(['capacidad_carga' => 7.555]))
        ->assertSessionHasErrors('capacidad_carga');

    $this->post(route('panel.vehiculos.listado.store'), datosVehiculoDecimales(['capacidad_compactacion' => 1.234]))
        ->assertSessionHasErrors('capacidad_compactacion');

    expect(Vehiculo::count())->toBe(0);
});

it('actualiza un vehículo con carga decimal', function () {
    $vehiculo = Vehiculo::factory()->create(['placa' => 'ABC123', 'nombre' => 'Unidad X']);

    $this->put(route('panel.vehiculos.listado.update', $vehiculo), datosVehiculoDecimales([
        'placa' => 'ABC123',
        'nombre' => 'Unidad X',
        'capacidad_carga' => 12.25,
    ]))->assertSessionHasNoErrors();

    expect((float) $vehiculo->refresh()->capacidad_carga)->toBe(12.25);
});

// Pantalla --------------------------------------------------------------------

it('el formulario valida en vivo y acepta decimales en carga y compactación', function () {
    $this->get(route('panel.vehiculos.listado'))
        ->assertOk()
        ->assertSee('validar-campo', false)
        ->assertSee('id="capacidad_carga" name="capacidad_carga" min="0" max="9999.99" step="0.01"', false)
        ->assertSee('id="capacidad_compactacion" name="capacidad_compactacion" min="0" max="9999.99" step="0.01"', false);
});
