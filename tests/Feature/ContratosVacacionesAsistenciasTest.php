<?php

use App\Models\Asistencia;
use App\Models\Contrato;
use App\Models\Personal;
use App\Models\Vacacion;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;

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
    $ana = Personal::factory()->create(['nombres' => 'Ana', 'apellido_paterno' => 'Torres']);
    $luis = Personal::factory()->create(['nombres' => 'Luis', 'apellido_paterno' => 'Rojas']);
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

it('muestra cada listado con sus modales de crear, editar y ver', function (string $ruta, string $modal, string $modalVer) {
    Contrato::factory()->create();
    Vacacion::factory()->create();
    Asistencia::factory()->create();

    $this->get(route($ruta))
        ->assertOk()
        ->assertSee('id="'.$modal.'"', false)
        ->assertSee('id="'.$modalVer.'"', false)
        ->assertSee('data-crear="'.$modal.'"', false)
        ->assertSee('data-editar="'.$modal.'"', false)
        ->assertSee('data-ver="'.$modalVer.'"', false)
        ->assertSee('data-eliminar', false);
})->with([
    'contratos' => ['panel.personal.contratos.index', 'modalContrato', 'modalContratoVer'],
    'vacaciones' => ['panel.personal.vacaciones.index', 'modalVacacion', 'modalVacacionVer'],
    'asistencias' => ['panel.personal.asistencias.index', 'modalAsistencia', 'modalAsistenciaVer'],
]);

it('ya no existen las pantallas de crear, editar ni ver de estos módulos', function () {
    foreach (['contratos', 'vacaciones', 'asistencias', 'funciones'] as $modulo) {
        expect(Route::has("panel.personal.{$modulo}.create"))->toBeFalse()
            ->and(Route::has("panel.personal.{$modulo}.edit"))->toBeFalse()
            ->and(Route::has("panel.personal.{$modulo}.show"))->toBeFalse();
    }
});

it('lleva las fechas del contrato en formato de campo date al botón de editar', function () {
    Contrato::factory()->create(['fecha_inicio' => '2026-03-15']);

    $this->get(route('panel.personal.contratos.index'))
        ->assertSee('&quot;fecha_inicio&quot;:&quot;2026-03-15&quot;', false);
});

it('lleva la hora de la asistencia como HH:MM al botón de editar', function () {
    Asistencia::factory()->create(['hora_marcado' => '07:05:00']);

    $this->get(route('panel.personal.asistencias.index'))
        ->assertSee('&quot;hora_marcado&quot;:&quot;07:05&quot;', false);
});

it('actualiza una asistencia desde el modal sin enviar la persona y sin chocar consigo misma', function () {
    $asistencia = Asistencia::factory()->create(['fecha' => '2026-09-21', 'hora_marcado' => '07:00:00']);

    $this->put(route('panel.personal.asistencias.update', $asistencia), [
        '_modal' => 'modalAsistencia',
        'registro_id' => (string) $asistencia->id,
        'fecha' => '2026-09-21',
        'hora_marcado' => '07:30',
        'estado' => 'tardanza',
    ])->assertSessionHasNoErrors();

    expect($asistencia->fresh())
        ->estado->toBe('tardanza')
        ->personal_id->toBe($asistencia->personal_id);
});

it('ofrece en vacaciones al personal con derecho y al de las filas mostradas, no al resto', function () {
    $conDerecho = Personal::factory()->create();
    Contrato::factory()->for($conDerecho)->create();

    $yaNoTieneDerecho = Personal::factory()->create();
    Contrato::factory()->eventual()->for($yaNoTieneDerecho)->create();
    Vacacion::factory()->for($yaNoTieneDerecho)->create();

    $sinContrato = Personal::factory()->create();

    $ofrecidos = $this->get(route('panel.personal.vacaciones.index'))
        ->assertOk()
        ->viewData('personal')
        ->pluck('id');

    expect($ofrecidos)->toContain($conDerecho->id, $yaNoTieneDerecho->id)
        ->not->toContain($sinContrato->id);
});

it('reabre el modal de contratos con lo escrito cuando falla la validación', function () {
    $personal = Personal::factory()->create();

    $this->followingRedirects()
        ->from(route('panel.personal.contratos.index'))
        ->post(route('panel.personal.contratos.store'), [
            '_modal' => 'modalContrato',
            'registro_id' => '',
            'personal_id' => $personal->id,
            'tipo' => 'eventual',
            'fecha_inicio' => '2026-01-01',
        ])
        ->assertSee('data-reabrir="1"', false)
        ->assertSee('is-invalid', false)
        ->assertSee('value="2026-01-01"', false);
});

it('reabre el modal de asistencias en modo editar cuando falla la validación', function () {
    $asistencia = Asistencia::factory()->create();

    $this->followingRedirects()
        ->from(route('panel.personal.asistencias.index'))
        ->put(route('panel.personal.asistencias.update', $asistencia), [
            '_modal' => 'modalAsistencia',
            'registro_id' => (string) $asistencia->id,
            'fecha' => $asistencia->fecha->format('Y-m-d'),
            'estado' => 'presente',
        ])
        ->assertSee('data-reabrir="1"', false)
        ->assertSee('name="registro_id" value="'.$asistencia->id.'"', false)
        ->assertSee('name="_method" value="PUT"', false);
});
