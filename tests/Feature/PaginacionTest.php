<?php

use App\Models\Asistencia;
use App\Models\Contrato;
use App\Models\Personal;
use App\Models\Vacacion;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('el listado de personal pagina de a 10 y la búsqueda se conserva al cambiar de página', function () {
    Personal::factory()->count(12)->create(['apellido_paterno' => 'Torres']);
    Personal::factory()->count(3)->create(['apellido_paterno' => 'Rojas']);

    $primera = $this->get(route('panel.personal.listado.index', ['q' => 'Torres']))->assertOk();

    expect($primera->viewData('personal'))->toHaveCount(10)
        ->and($primera->viewData('personal')->total())->toBe(12);
    $primera->assertSee('q=Torres', false)->assertSee('page=2', false);

    $segunda = $this->get(route('panel.personal.listado.index', ['q' => 'Torres', 'page' => 2]))->assertOk();

    expect($segunda->viewData('personal'))->toHaveCount(2);
    $segunda->assertDontSee('Rojas');
});

it('el listado de asistencias pagina de a 15 y el filtro se conserva al cambiar de página', function () {
    $persona = Personal::factory()->create();
    $otra = Personal::factory()->create();

    foreach (range(0, 19) as $dia) {
        Asistencia::factory()->for($persona)->create(['fecha' => CarbonImmutable::parse('2026-09-30')->subDays($dia)->toDateString()]);
    }
    Asistencia::factory()->for($otra)->create(['fecha' => '2026-09-10']);

    $filtros = ['personal_id' => $persona->id, 'desde' => '2026-09-01', 'hasta' => '2026-09-30'];

    $primera = $this->get(route('panel.personal.asistencias.index', $filtros))->assertOk();

    expect($primera->viewData('asistencias'))->toHaveCount(15)
        ->and($primera->viewData('asistencias')->total())->toBe(20);
    $primera->assertSee('personal_id='.$persona->id, false)
        ->assertSee('desde=2026-09-01', false)
        ->assertSee('page=2', false);

    $segunda = $this->get(route('panel.personal.asistencias.index', [...$filtros, 'page' => 2]))->assertOk();

    expect($segunda->viewData('asistencias'))->toHaveCount(5);
});

it('los listados de contratos y vacaciones paginan de a 10', function () {
    Contrato::factory()->count(12)->create();
    Vacacion::factory()->count(12)->create();

    $contratos = $this->get(route('panel.personal.contratos.index'))->assertOk();
    $vacaciones = $this->get(route('panel.personal.vacaciones.index'))->assertOk();

    expect($contratos->viewData('contratos'))->toHaveCount(10)
        ->and($contratos->viewData('contratos')->total())->toBe(12)
        ->and($vacaciones->viewData('vacaciones'))->toHaveCount(10)
        ->and($vacaciones->viewData('vacaciones')->total())->toBe(12);

    $this->get(route('panel.personal.contratos.index', ['page' => 2]))->assertOk()->assertViewHas('contratos', fn ($contratos) => $contratos->count() === 2);
    $this->get(route('panel.personal.vacaciones.index', ['page' => 2]))->assertOk()->assertViewHas('vacaciones', fn ($vacaciones) => $vacaciones->count() === 2);
});

it('no muestra la paginación cuando todo cabe en una sola página', function () {
    Personal::factory()->count(3)->create();

    $this->get(route('panel.personal.listado.index'))
        ->assertOk()
        ->assertDontSee('class="pagination"', false);
});

it('el pie de paginación ocupa todo el ancho, con el texto a la izquierda y los botones a la derecha', function () {
    Personal::factory()->count(12)->create();

    $html = $this->get(route('panel.personal.listado.index'))->assertOk()->getContent();

    expect($html)->toContain('Mostrando')
        ->toContain('class="pagination"')
        ->not->toContain('mt-4 d-flex justify-content-center')
        ->toContain('.page-item.active .page-link');
});
