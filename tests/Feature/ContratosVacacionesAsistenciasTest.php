<?php

use App\Models\Asistencia;
use App\Models\Contrato;
use App\Models\Personal;
use App\Models\Vacacion;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

// ---------------------------------------------------------------- Contratos

it('registra un contrato permanente sin fecha de término', function () {
    $personal = Personal::factory()->create();

    $this->post(route('panel.personal.contratos.store'), [
        'personal_id' => $personal->id,
        'tipo' => 'permanente',
        'fecha_inicio' => '2026-01-01',
    ])->assertRedirect(route('panel.personal.contratos.index'));

    $this->assertDatabaseHas('contratos', ['personal_id' => $personal->id, 'tipo' => 'permanente']);
});

it('exige fecha de término en los contratos eventuales', function () {
    $personal = Personal::factory()->create();

    $this->post(route('panel.personal.contratos.store'), [
        'personal_id' => $personal->id,
        'tipo' => 'eventual',
        'fecha_inicio' => '2026-01-01',
    ])->assertSessionHasErrors('fecha_termino');
});

it('rechaza tipos de contrato desconocidos y términos anteriores al inicio', function () {
    $personal = Personal::factory()->create();

    $this->post(route('panel.personal.contratos.store'), [
        'personal_id' => $personal->id,
        'tipo' => 'temporal',
        'fecha_inicio' => '2026-05-01',
        'fecha_termino' => '2026-04-01',
    ])->assertSessionHasErrors(['tipo', 'fecha_termino']);
});

it('actualiza y elimina un contrato', function () {
    $contrato = Contrato::factory()->create();

    $this->put(route('panel.personal.contratos.update', $contrato), [
        'tipo' => 'nombrado',
        'fecha_inicio' => '2026-02-01',
    ])->assertSessionHasNoErrors();

    expect($contrato->fresh()->tipo)->toBe('nombrado');

    $this->delete(route('panel.personal.contratos.destroy', $contrato));
    $this->assertModelMissing($contrato);
});

// ---------------------------------------------------------------- Vacaciones

it('registra vacaciones para personal con contrato permanente o nombrado', function () {
    $permanente = Personal::factory()->create();
    Contrato::factory()->for($permanente)->create();
    $nombrado = Personal::factory()->create();
    Contrato::factory()->nombrado()->for($nombrado)->create();

    foreach ([$permanente, $nombrado] as $personal) {
        $this->post(route('panel.personal.vacaciones.store'), [
            'personal_id' => $personal->id,
            'anio' => now()->year,
            'dias_programados' => 20,
            'dias_pendientes' => 10,
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('vacaciones', ['personal_id' => $personal->id]);
    }
});

it('no registra vacaciones para personal eventual ni sin contrato', function () {
    $eventual = Personal::factory()->create();
    Contrato::factory()->eventual()->for($eventual)->create();
    $sinContrato = Personal::factory()->create();

    foreach ([$eventual, $sinContrato] as $personal) {
        $this->post(route('panel.personal.vacaciones.store'), [
            'personal_id' => $personal->id,
            'anio' => now()->year,
            'dias_programados' => 10,
            'dias_pendientes' => 10,
        ])->assertSessionHasErrors('personal_id');
    }

    expect(Vacacion::count())->toBe(0);
});

it('limita las vacaciones a 30 días por año', function () {
    $personal = Personal::factory()->create();
    Contrato::factory()->for($personal)->create();

    $this->post(route('panel.personal.vacaciones.store'), [
        'personal_id' => $personal->id,
        'anio' => now()->year,
        'dias_programados' => 20,
        'dias_pendientes' => 15,
    ])->assertSessionHasErrors('dias_pendientes');

    $this->post(route('panel.personal.vacaciones.store'), [
        'personal_id' => $personal->id,
        'anio' => now()->year,
        'dias_programados' => 31,
        'dias_pendientes' => 0,
    ])->assertSessionHasErrors('dias_programados');
});

it('no repite las vacaciones de una persona en el mismo año', function () {
    $personal = Personal::factory()->create();
    Contrato::factory()->for($personal)->create();
    Vacacion::factory()->for($personal)->create(['anio' => now()->year]);

    $this->post(route('panel.personal.vacaciones.store'), [
        'personal_id' => $personal->id,
        'anio' => now()->year,
        'dias_programados' => 5,
        'dias_pendientes' => 5,
    ])->assertSessionHasErrors('anio');
});

it('permite actualizar vacaciones sin cambiar el año', function () {
    $vacacion = Vacacion::factory()->create();

    $this->put(route('panel.personal.vacaciones.update', $vacacion), [
        'anio' => $vacacion->anio,
        'dias_programados' => 30,
        'dias_pendientes' => 0,
    ])->assertSessionHasNoErrors();

    expect($vacacion->fresh()->dias_programados)->toBe(30);
});

// ---------------------------------------------------------------- Asistencias

it('registra asistencias y no permite dos el mismo día para la misma persona', function () {
    $personal = Personal::factory()->create();
    $datos = [
        'personal_id' => $personal->id,
        'fecha' => '2026-09-21',
        'hora_marcado' => '07:05',
        'estado' => 'tardanza',
    ];

    $this->post(route('panel.personal.asistencias.store'), $datos)->assertSessionHasNoErrors();
    $this->post(route('panel.personal.asistencias.store'), $datos)->assertSessionHasErrors('fecha');

    expect(Asistencia::count())->toBe(1);
});

it('exige la hora de marcado salvo que la persona haya faltado', function () {
    $personal = Personal::factory()->create();

    $this->post(route('panel.personal.asistencias.store'), [
        'personal_id' => $personal->id,
        'fecha' => '2026-09-21',
        'estado' => 'presente',
    ])->assertSessionHasErrors('hora_marcado');

    $this->post(route('panel.personal.asistencias.store'), [
        'personal_id' => $personal->id,
        'fecha' => '2026-09-22',
        'estado' => 'falta',
    ])->assertSessionHasNoErrors();
});

it('filtra las asistencias por persona y rango de fechas', function () {
    $ana = Personal::factory()->create(['nombre' => 'Ana Torres']);
    $luis = Personal::factory()->create(['nombre' => 'Luis Rojas']);
    Asistencia::factory()->for($ana)->create(['fecha' => '2026-09-10']);
    Asistencia::factory()->for($ana)->create(['fecha' => '2026-09-25']);
    Asistencia::factory()->for($luis)->create(['fecha' => '2026-09-10']);

    $respuesta = $this->get(route('panel.personal.asistencias.index', [
        'personal_id' => $ana->id,
        'desde' => '2026-09-01',
        'hasta' => '2026-09-15',
    ]));

    $respuesta->assertOk()->assertSee('10/09/2026')->assertDontSee('25/09/2026');

    $encontradas = $respuesta->viewData('asistencias');
    expect($encontradas)->toHaveCount(1)
        ->and($encontradas->first()->personal_id)->toBe($ana->id);
});

it('rechaza un rango de fechas invertido', function () {
    $this->get(route('panel.personal.asistencias.index', ['desde' => '2026-09-20', 'hasta' => '2026-09-01']))
        ->assertSessionHasErrors('hasta');
});

// ---------------------------------------------------------------- Pantallas

it('carga las pantallas de contratos, vacaciones y asistencias', function () {
    $contrato = Contrato::factory()->create();
    $vacacion = Vacacion::factory()->create();
    $asistencia = Asistencia::factory()->create();

    foreach ([
        route('panel.personal.contratos.index'),
        route('panel.personal.contratos.create'),
        route('panel.personal.contratos.show', $contrato),
        route('panel.personal.contratos.edit', $contrato),
        route('panel.personal.vacaciones.index'),
        route('panel.personal.vacaciones.create'),
        route('panel.personal.vacaciones.show', $vacacion),
        route('panel.personal.vacaciones.edit', $vacacion),
        route('panel.personal.asistencias.index'),
        route('panel.personal.asistencias.create'),
        route('panel.personal.asistencias.show', $asistencia),
        route('panel.personal.asistencias.edit', $asistencia),
    ] as $url) {
        $this->get($url)->assertOk();
    }
});
