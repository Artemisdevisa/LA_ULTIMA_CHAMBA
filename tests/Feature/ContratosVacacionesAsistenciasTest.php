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

it('limita los contratos eventuales a 2 meses', function () {
    $personal = Personal::factory()->create();
    $datos = ['personal_id' => $personal->id, 'tipo' => 'eventual', 'fecha_inicio' => '2026-01-15'];

    $this->post(route('panel.personal.contratos.store'), $datos + ['fecha_termino' => '2026-03-16'])
        ->assertSessionHasErrors('fecha_termino');

    $this->post(route('panel.personal.contratos.store'), $datos + ['fecha_termino' => '2026-03-15'])
        ->assertSessionHasNoErrors();

    $this->post(route('panel.personal.contratos.store'), ['tipo' => 'permanente', 'personal_id' => $personal->id, 'fecha_inicio' => '2026-01-15', 'fecha_termino' => '2030-01-15'])
        ->assertSessionHasNoErrors();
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

// ---------------------------------------------------------------- Vacaciones

it('registra vacaciones para personal con contrato permanente o nombrado', function () {
    $permanente = Personal::factory()->create();
    Contrato::factory()->for($permanente)->create(['fecha_inicio' => '2000-01-01']);
    $nombrado = Personal::factory()->create();
    Contrato::factory()->nombrado()->for($nombrado)->create(['fecha_inicio' => '2000-01-01']);

    foreach ([$permanente, $nombrado] as $personal) {
        $this->post(route('panel.personal.vacaciones.store'), [
            'personal_id' => $personal->id,
            'anio' => now()->year,
            'fecha_inicio' => now()->year.'-03-01',
            'fecha_fin' => now()->year.'-03-20',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('vacaciones', ['personal_id' => $personal->id, 'dias_programados' => 20, 'dias_pendientes' => 10]);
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
    Contrato::factory()->for($personal)->create(['fecha_inicio' => '2000-01-01']);
    $anio = now()->year;

    $this->post(route('panel.personal.vacaciones.store'), [
        'personal_id' => $personal->id,
        'anio' => $anio,
        'fecha_inicio' => "{$anio}-03-01",
        'fecha_fin' => "{$anio}-03-31",
    ])->assertSessionHasErrors('fecha_fin');

    $this->post(route('panel.personal.vacaciones.store'), [
        'personal_id' => $personal->id,
        'anio' => $anio,
        'fecha_inicio' => "{$anio}-03-01",
        'fecha_fin' => "{$anio}-03-30",
    ])->assertSessionHasNoErrors();

    $this->assertDatabaseHas('vacaciones', ['personal_id' => $personal->id, 'dias_programados' => 30, 'dias_pendientes' => 0]);
});

it('exige que las vacaciones esten dentro del periodo del contrato', function () {
    $personal = Personal::factory()->create();
    Contrato::factory()->for($personal)->create(['fecha_inicio' => now()->year.'-04-01']);
    $anio = now()->year;
    $datos = ['personal_id' => $personal->id, 'anio' => $anio];

    $this->post(route('panel.personal.vacaciones.store'), $datos + ['fecha_inicio' => "{$anio}-03-10", 'fecha_fin' => "{$anio}-03-20"])
        ->assertSessionHasErrors('fecha_fin');
    $this->assertDatabaseCount('vacaciones', 0);

    $this->post(route('panel.personal.vacaciones.store'), $datos + ['fecha_inicio' => "{$anio}-04-10", 'fecha_fin' => "{$anio}-04-20"])
        ->assertSessionHasNoErrors();
    $this->assertDatabaseCount('vacaciones', 1);
});

it('valida las fechas de las vacaciones', function () {
    $personal = Personal::factory()->create();
    Contrato::factory()->for($personal)->create();
    $anio = now()->year;
    $datos = ['personal_id' => $personal->id, 'anio' => $anio];

    $this->post(route('panel.personal.vacaciones.store'), $datos)
        ->assertSessionHasErrors(['fecha_inicio', 'fecha_fin']);
    $this->post(route('panel.personal.vacaciones.store'), $datos + ['fecha_inicio' => "{$anio}-03-10", 'fecha_fin' => "{$anio}-03-05"])
        ->assertSessionHasErrors('fecha_fin');
    $this->post(route('panel.personal.vacaciones.store'), $datos + ['fecha_inicio' => ($anio + 1).'-03-10', 'fecha_fin' => ($anio + 1).'-03-20'])
        ->assertSessionHasErrors('fecha_inicio');

    $this->assertDatabaseCount('vacaciones', 0);
});

it('permite varios periodos de vacaciones en el mismo año mientras no pasen de 30 días', function () {
    $personal = Personal::factory()->create();
    Contrato::factory()->for($personal)->create(['fecha_inicio' => '2000-01-01']);
    $anio = now()->year;
    $datos = ['personal_id' => $personal->id, 'anio' => $anio];

    $this->post(route('panel.personal.vacaciones.store'), $datos + ['fecha_inicio' => "{$anio}-02-01", 'fecha_fin' => "{$anio}-02-15"])
        ->assertSessionHasNoErrors();
    $this->assertDatabaseHas('vacaciones', ['personal_id' => $personal->id, 'dias_programados' => 15, 'dias_pendientes' => 15]);

    $this->post(route('panel.personal.vacaciones.store'), $datos + ['fecha_inicio' => "{$anio}-04-01", 'fecha_fin' => "{$anio}-04-15"])
        ->assertSessionHasNoErrors();
    $this->assertDatabaseHas('vacaciones', ['personal_id' => $personal->id, 'fecha_inicio' => "{$anio}-04-01", 'dias_programados' => 15, 'dias_pendientes' => 0]);

    expect(Vacacion::where('personal_id', $personal->id)->where('anio', $anio)->count())->toBe(2);
});

it('bloquea un nuevo periodo cuando ya se completaron los 30 días del año', function () {
    $personal = Personal::factory()->create();
    Contrato::factory()->for($personal)->create(['fecha_inicio' => '2000-01-01']);
    $anio = now()->year;
    $datos = ['personal_id' => $personal->id, 'anio' => $anio];

    $this->post(route('panel.personal.vacaciones.store'), $datos + ['fecha_inicio' => "{$anio}-02-01", 'fecha_fin' => "{$anio}-03-02"])
        ->assertSessionHasNoErrors();

    $this->post(route('panel.personal.vacaciones.store'), $datos + ['fecha_inicio' => "{$anio}-06-01", 'fecha_fin' => "{$anio}-06-05"])
        ->assertSessionHasErrors('fecha_fin');

    expect(Vacacion::where('personal_id', $personal->id)->count())->toBe(1);
});

it('no permite periodos de vacaciones que se crucen para la misma persona', function () {
    $personal = Personal::factory()->create();
    Contrato::factory()->for($personal)->create(['fecha_inicio' => '2000-01-01']);
    $anio = now()->year;
    $datos = ['personal_id' => $personal->id, 'anio' => $anio];

    $this->post(route('panel.personal.vacaciones.store'), $datos + ['fecha_inicio' => "{$anio}-02-01", 'fecha_fin' => "{$anio}-02-15"])
        ->assertSessionHasNoErrors();

    $this->post(route('panel.personal.vacaciones.store'), $datos + ['fecha_inicio' => "{$anio}-02-10", 'fecha_fin' => "{$anio}-02-20"])
        ->assertSessionHasErrors('fecha_fin');
});

it('al editar un periodo no cuenta sus propios días como si ya estuvieran usados', function () {
    $personal = Personal::factory()->create();
    Contrato::factory()->for($personal)->create(['fecha_inicio' => '2000-01-01']);
    $anio = now()->year;
    $this->post(route('panel.personal.vacaciones.store'), [
        'personal_id' => $personal->id, 'anio' => $anio,
        'fecha_inicio' => "{$anio}-02-01", 'fecha_fin' => "{$anio}-02-15",
    ]);
    $vacacion = Vacacion::where('personal_id', $personal->id)->firstOrFail();

    $this->put(route('panel.personal.vacaciones.update', $vacacion), [
        'anio' => $anio,
        'fecha_inicio' => "{$anio}-02-01",
        'fecha_fin' => "{$anio}-02-20",
    ])->assertSessionHasNoErrors();

    expect($vacacion->fresh()->dias_programados)->toBe(20);
});

it('permite actualizar vacaciones sin cambiar el año', function () {
    $vacacion = Vacacion::factory()->create();
    Contrato::factory()->for($vacacion->personal)->create(['fecha_inicio' => '2000-01-01']);

    $this->put(route('panel.personal.vacaciones.update', $vacacion), [
        'anio' => $vacacion->anio,
        'fecha_inicio' => $vacacion->anio.'-01-01',
        'fecha_fin' => $vacacion->anio.'-01-30',
    ])->assertSessionHasNoErrors();

    expect($vacacion->fresh())->dias_programados->toBe(30)->dias_pendientes->toBe(0);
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
