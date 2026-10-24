<?php

use App\Models\Contrato;
use App\Models\Personal;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->actingAs(Personal::factory()->conAccesoPanelWeb()->create());
});

/**
 * Datos del formulario de edición de un contrato, sobreescribibles.
 *
 * @return array<string, mixed>
 */
function datosDeEdicionDeContrato(Contrato $contrato, array $sobrescribir = []): array
{
    return array_merge([
        'tipo' => $contrato->tipo,
        'fecha_inicio' => $contrato->fecha_inicio->toDateString(),
        'fecha_termino' => $contrato->fecha_termino?->toDateString(),
        'salario' => 1500,
        'activo' => 1,
    ], $sobrescribir);
}

function contratoTemporal(): Contrato
{
    return Contrato::factory()->create([
        'personal_id' => Personal::factory()->create()->id,
        'tipo' => Contrato::TIPO_EVENTUAL,
        'fecha_inicio' => '2030-01-01',
        'fecha_termino' => '2030-03-01',
        'activo' => true,
    ]);
}

function contratoIndefinido(string $tipo = Contrato::TIPO_PERMANENTE, ?string $termino = null): Contrato
{
    return Contrato::factory()->create([
        'personal_id' => Personal::factory()->create()->id,
        'tipo' => $tipo,
        'fecha_inicio' => '2030-01-01',
        'fecha_termino' => $termino,
        'activo' => true,
    ]);
}

it('al pasar de temporal a permanente o nombrado exige quitar la fecha de término del temporal', function (string $nuevoTipo) {
    $contrato = contratoTemporal();

    $this->put(route('panel.personal.contratos.update', $contrato), datosDeEdicionDeContrato($contrato, ['tipo' => $nuevoTipo]))
        ->assertSessionHasErrors('fecha_termino');

    expect($contrato->refresh()->tipo)->toBe(Contrato::TIPO_EVENTUAL)
        ->and($contrato->fecha_termino->toDateString())->toBe('2030-03-01');
})->with([Contrato::TIPO_PERMANENTE, Contrato::TIPO_NOMBRADO]);

it('pasa de temporal a permanente o nombrado cuando se quita la fecha de término', function (string $nuevoTipo) {
    $contrato = contratoTemporal();

    $this->put(route('panel.personal.contratos.update', $contrato), datosDeEdicionDeContrato($contrato, ['tipo' => $nuevoTipo, 'fecha_termino' => null]))
        ->assertSessionHasNoErrors();

    $contrato->refresh();

    expect($contrato->tipo)->toBe($nuevoTipo)->and($contrato->fecha_termino)->toBeNull();
})->with([Contrato::TIPO_PERMANENTE, Contrato::TIPO_NOMBRADO]);

it('sigue vigente la persona cuyo contrato pasó de temporal a permanente', function () {
    $contrato = contratoTemporal();

    $this->put(route('panel.personal.contratos.update', $contrato), datosDeEdicionDeContrato($contrato, ['tipo' => Contrato::TIPO_PERMANENTE, 'fecha_termino' => null]));

    expect(Personal::conContratoVigente('2035-06-01')->whereKey($contrato->personal_id)->exists())->toBeTrue();
});

it('de permanente a temporal exige la fecha de término', function () {
    $contrato = contratoIndefinido();

    $this->put(route('panel.personal.contratos.update', $contrato), datosDeEdicionDeContrato($contrato, ['tipo' => Contrato::TIPO_EVENTUAL, 'fecha_termino' => null]))
        ->assertSessionHasErrors('fecha_termino');

    $this->put(route('panel.personal.contratos.update', $contrato), datosDeEdicionDeContrato($contrato, ['tipo' => Contrato::TIPO_EVENTUAL, 'fecha_termino' => '2030-02-01']))
        ->assertSessionHasNoErrors();

    expect($contrato->refresh()->tipo)->toBe(Contrato::TIPO_EVENTUAL);
});

it('un contrato que ya era permanente puede recibir fecha de término cuando la persona se va', function () {
    $contrato = contratoIndefinido();

    $this->put(route('panel.personal.contratos.update', $contrato), datosDeEdicionDeContrato($contrato, ['fecha_termino' => '2031-12-31']))
        ->assertSessionHasNoErrors();

    expect($contrato->refresh()->fecha_termino->toDateString())->toBe('2031-12-31');
});

it('entre nombrado y permanente se conserva la fecha de término que ya tenía', function () {
    $contrato = contratoIndefinido(Contrato::TIPO_PERMANENTE, '2031-12-31');

    $this->put(route('panel.personal.contratos.update', $contrato), datosDeEdicionDeContrato($contrato, ['tipo' => Contrato::TIPO_NOMBRADO]))
        ->assertSessionHasNoErrors();

    $contrato->refresh();

    expect($contrato->tipo)->toBe(Contrato::TIPO_NOMBRADO)->and($contrato->fecha_termino->toDateString())->toBe('2031-12-31');
});

it('el formulario avisa cuando quita la fecha de término al pasar a contrato indefinido', function () {
    $this->get(route('panel.personal.contratos.index'))
        ->assertOk()
        ->assertSee('aviso_fecha_termino', false)
        ->assertSee('ultimaFechaTemporal', false);
});

it('la tabla de contratos pide sus datos en JSON y guarda, activa y elimina sin recargar', function () {
    $personal = Personal::factory()->create();
    $datos = ['activo' => '1', 'personal_id' => $personal->id, 'tipo' => 'permanente', 'fecha_inicio' => '2031-01-01', 'salario' => 1500];

    $this->postJson(route('panel.personal.contratos.store'), $datos)->assertCreated()->assertJsonStructure(['message']);

    $contrato = Contrato::firstOrFail();

    $this->getJson(route('panel.personal.contratos.index'))
        ->assertOk()
        ->assertJsonPath('data.0.dni', $personal->dni)
        ->assertJsonPath('data.0.tipo_texto', Contrato::etiquetaTipo('permanente'))
        ->assertJsonPath('data.0.inicio.mostrar', '01/01/2031');

    $this->patchJson(route('panel.personal.contratos.estado', $contrato))->assertOk();
    expect($contrato->fresh()->activo)->toBeFalse();

    $this->putJson(route('panel.personal.contratos.update', $contrato), ['tipo' => 'eventual', 'fecha_inicio' => '2031-01-01', 'salario' => 1500])
        ->assertUnprocessable()->assertJsonValidationErrors('fecha_termino');

    $this->deleteJson(route('panel.personal.contratos.destroy', $contrato))->assertOk();
    $this->assertModelMissing($contrato);
});
