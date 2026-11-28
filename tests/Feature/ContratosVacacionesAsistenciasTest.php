<?php

use App\Models\Asistencia;
use App\Models\Contrato;
use App\Models\Funcion;
use App\Models\Personal;
use App\Models\Turno;
use App\Models\Vacacion;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->actingAs(Personal::factory()->conAccesoPanelWeb()->create(), 'personal');
});

// ---------------------------------------------------------------- Contratos

it('registra un contrato permanente sin fecha de término', function () {
    $personal = Personal::factory()->create();

    $this->post(route('panel.personal.contratos.store'), [
        'activo' => '1',
        'personal_id' => $personal->id,
        'tipo' => 'permanente',
        'fecha_inicio' => '2026-01-01',
        'salario' => 1500,
    ])->assertRedirect(route('panel.personal.contratos.index'));

    $this->assertDatabaseHas('contratos', ['personal_id' => $personal->id, 'tipo' => 'permanente']);
});

it('exige fecha de término en los contratos eventuales', function () {
    $personal = Personal::factory()->create();

    $this->post(route('panel.personal.contratos.store'), [
        'activo' => '1',
        'personal_id' => $personal->id,
        'tipo' => 'eventual',
        'fecha_inicio' => '2026-01-01',
        'salario' => 1500,
    ])->assertSessionHasErrors('fecha_termino');
});

it('limita los contratos eventuales a 3 meses', function () {
    $personal = Personal::factory()->create();
    $datos = ['personal_id' => $personal->id, 'tipo' => 'eventual', 'fecha_inicio' => '2026-01-15', 'salario' => 1500, 'activo' => '1'];

    $this->post(route('panel.personal.contratos.store'), $datos + ['fecha_termino' => '2026-04-16'])
        ->assertSessionHasErrors('fecha_termino');

    $this->post(route('panel.personal.contratos.store'), $datos + ['fecha_termino' => '2026-04-15'])
        ->assertSessionHasNoErrors();

    $this->post(route('panel.personal.contratos.store'), ['tipo' => 'permanente', 'personal_id' => $personal->id, 'fecha_inicio' => '2026-01-15', 'fecha_termino' => '2030-01-15', 'salario' => 1500, 'activo' => '1'])
        ->assertSessionHasErrors('fecha_inicio');
});

it('rechaza tipos de contrato desconocidos y términos anteriores al inicio', function () {
    $personal = Personal::factory()->create();

    $this->post(route('panel.personal.contratos.store'), [
        'activo' => '1',
        'personal_id' => $personal->id,
        'tipo' => 'temporal',
        'fecha_inicio' => '2026-05-01',
        'fecha_termino' => '2026-04-01',
    ])->assertSessionHasErrors(['tipo', 'fecha_termino']);
});

it('no permite dos contratos que se crucen para la misma persona', function () {
    $personal = Personal::factory()->create();
    Contrato::create(['personal_id' => $personal->id, 'tipo' => 'permanente', 'fecha_inicio' => '2026-01-01']);

    $this->post(route('panel.personal.contratos.store'), [
        'activo' => '1',
        'personal_id' => $personal->id,
        'tipo' => 'nombrado',
        'fecha_inicio' => '2026-06-01',
        'fecha_termino' => '2026-06-30',
        'salario' => 1500,
    ])->assertSessionHasErrors('fecha_inicio');
});

it('al editar un contrato no se choca consigo mismo', function () {
    $personal = Personal::factory()->create();
    $contrato = Contrato::create(['personal_id' => $personal->id, 'tipo' => 'permanente', 'fecha_inicio' => '2026-01-01']);

    $this->put(route('panel.personal.contratos.update', $contrato), [
        'activo' => '1',
        'tipo' => 'permanente',
        'fecha_inicio' => '2026-01-01',
        'salario' => 1500,
    ])->assertSessionHasNoErrors();
});

it('espera 2 meses despues de un contrato eventual antes de volver a contratar', function () {
    $personal = Personal::factory()->create();
    Contrato::create(['personal_id' => $personal->id, 'tipo' => 'eventual', 'fecha_inicio' => '2026-01-01', 'fecha_termino' => '2026-02-01']);

    $this->post(route('panel.personal.contratos.store'), [
        'activo' => '1',
        'personal_id' => $personal->id,
        'tipo' => 'eventual',
        'fecha_inicio' => '2026-03-15',
        'fecha_termino' => '2026-04-15',
        'salario' => 1500,
    ])->assertSessionHasErrors('fecha_inicio');

    $this->post(route('panel.personal.contratos.store'), [
        'activo' => '1',
        'personal_id' => $personal->id,
        'tipo' => 'eventual',
        'fecha_inicio' => '2026-04-01',
        'fecha_termino' => '2026-05-01',
        'salario' => 1500,
    ])->assertSessionHasNoErrors();
});

// ---------------------------------------------------------------- Vacaciones

it('registra vacaciones para personal con contrato permanente o nombrado', function () {
    $this->travelTo(now()->startOfYear()); // la fecha de inicio no puede ser anterior a hoy
    $permanente = Personal::factory()->create();
    Contrato::factory()->for($permanente)->create(['fecha_inicio' => '2000-01-01']);
    $nombrado = Personal::factory()->create();
    Contrato::factory()->nombrado()->for($nombrado)->create(['fecha_inicio' => '2000-01-01']);

    foreach ([$permanente, $nombrado] as $personal) {
        $this->post(route('panel.personal.vacaciones.store'), [
            'personal_id' => $personal->id,
            'anio' => now()->year,
            'fecha_inicio' => now()->year.'-03-01',
            'dias_solicitados' => 20,
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('vacaciones', [
            'personal_id' => $personal->id, 'estado' => 'pendiente',
            'fecha_inicio' => now()->year.'-03-01', 'fecha_fin' => now()->year.'-03-20',
            'dias_programados' => 20, 'dias_pendientes' => 10,
        ]);
    }
});

it('no registra vacaciones para personal eventual ni sin contrato', function () {
    $this->travelTo(now()->startOfYear()); // la fecha de inicio no puede ser anterior a hoy
    $eventual = Personal::factory()->create();
    Contrato::factory()->eventual()->for($eventual)->create();
    $sinContrato = Personal::factory()->create();

    foreach ([$eventual, $sinContrato] as $personal) {
        $this->post(route('panel.personal.vacaciones.store'), [
            'personal_id' => $personal->id,
            'anio' => now()->year,
            'fecha_inicio' => now()->year.'-03-01',
            'dias_solicitados' => 10,
        ])->assertSessionHasErrors('personal_id');
    }

    expect(Vacacion::count())->toBe(0);
});

it('limita las vacaciones a 30 días por año', function () {
    $this->travelTo(now()->startOfYear()); // la fecha de inicio no puede ser anterior a hoy
    $personal = Personal::factory()->create();
    Contrato::factory()->for($personal)->create(['fecha_inicio' => '2000-01-01']);
    $anio = now()->year;

    $this->post(route('panel.personal.vacaciones.store'), [
        'personal_id' => $personal->id,
        'anio' => $anio,
        'fecha_inicio' => "{$anio}-03-01",
        'dias_solicitados' => 31,
    ])->assertSessionHasErrors('dias_solicitados');

    $this->post(route('panel.personal.vacaciones.store'), [
        'personal_id' => $personal->id,
        'anio' => $anio,
        'fecha_inicio' => "{$anio}-03-01",
        'dias_solicitados' => 30,
    ])->assertSessionHasNoErrors();

    $this->assertDatabaseHas('vacaciones', ['personal_id' => $personal->id, 'dias_programados' => 30, 'dias_pendientes' => 0]);
});

it('exige que las vacaciones esten dentro del periodo del contrato', function () {
    $this->travelTo(now()->startOfYear()); // la fecha de inicio no puede ser anterior a hoy
    $personal = Personal::factory()->create();
    Contrato::factory()->for($personal)->create(['fecha_inicio' => now()->year.'-04-01']);
    $anio = now()->year;
    $datos = ['personal_id' => $personal->id, 'anio' => $anio];

    $this->post(route('panel.personal.vacaciones.store'), $datos + ['fecha_inicio' => "{$anio}-03-10", 'dias_solicitados' => 11])
        ->assertSessionHasErrors('dias_solicitados');
    $this->assertDatabaseCount('vacaciones', 0);

    $this->post(route('panel.personal.vacaciones.store'), $datos + ['fecha_inicio' => "{$anio}-04-10", 'dias_solicitados' => 11])
        ->assertSessionHasNoErrors();
    $this->assertDatabaseCount('vacaciones', 1);
});

it('valida los datos de las vacaciones', function () {
    $this->travelTo(now()->startOfYear()); // la fecha de inicio no puede ser anterior a hoy
    $personal = Personal::factory()->create();
    Contrato::factory()->for($personal)->create();
    $anio = now()->year;
    $datos = ['personal_id' => $personal->id, 'anio' => $anio];

    $this->post(route('panel.personal.vacaciones.store'), $datos)
        ->assertSessionHasErrors(['fecha_inicio', 'dias_solicitados']);
    $this->post(route('panel.personal.vacaciones.store'), $datos + ['fecha_inicio' => "{$anio}-03-10", 'dias_solicitados' => 0])
        ->assertSessionHasErrors('dias_solicitados');
    $this->post(route('panel.personal.vacaciones.store'), $datos + ['fecha_inicio' => ($anio + 1).'-03-10', 'dias_solicitados' => 5])
        ->assertSessionHasErrors('fecha_inicio');

    $this->assertDatabaseCount('vacaciones', 0);
});

it('la solicitud queda pendiente y recién al aprobarla se resta del saldo anual', function () {
    $this->travelTo(now()->startOfYear()); // la fecha de inicio no puede ser anterior a hoy
    $personal = Personal::factory()->create();
    Contrato::factory()->for($personal)->create(['fecha_inicio' => '2000-01-01']);
    $anio = now()->year;
    $datos = ['personal_id' => $personal->id, 'anio' => $anio];

    $this->post(route('panel.personal.vacaciones.store'), $datos + ['fecha_inicio' => "{$anio}-02-01", 'dias_solicitados' => 15])
        ->assertSessionHasNoErrors();
    $this->assertDatabaseHas('vacaciones', ['personal_id' => $personal->id, 'estado' => 'pendiente', 'dias_programados' => 15, 'dias_pendientes' => 15]);

    $this->post(route('panel.personal.vacaciones.store'), $datos + ['fecha_inicio' => "{$anio}-04-01", 'dias_solicitados' => 15])
        ->assertSessionHasNoErrors();

    // Nada se descontó todavía: las dos solicitudes siguen pendientes.
    $this->assertDatabaseHas('vacaciones', ['personal_id' => $personal->id, 'fecha_inicio' => "{$anio}-04-01", 'estado' => 'pendiente', 'dias_pendientes' => 15]);

    $primera = Vacacion::where('personal_id', $personal->id)->where('fecha_inicio', "{$anio}-02-01")->firstOrFail();
    $this->patch(route('panel.personal.vacaciones.aprobar', $primera))->assertSessionHasNoErrors();
    expect($primera->fresh())->estado->toBe('aprobado')->dias_pendientes->toBe(15);

    expect(Vacacion::where('personal_id', $personal->id)->where('anio', $anio)->count())->toBe(2);
});

it('rechazar una solicitud no descuenta del saldo anual', function () {
    $this->travelTo(now()->startOfYear()); // la fecha de inicio no puede ser anterior a hoy
    $personal = Personal::factory()->create();
    Contrato::factory()->for($personal)->create(['fecha_inicio' => '2000-01-01']);
    $anio = now()->year;

    $this->post(route('panel.personal.vacaciones.store'), [
        'personal_id' => $personal->id, 'anio' => $anio, 'fecha_inicio' => "{$anio}-02-01", 'dias_solicitados' => 15,
    ]);
    $vacacion = Vacacion::where('personal_id', $personal->id)->firstOrFail();

    $this->patch(route('panel.personal.vacaciones.rechazar', $vacacion))->assertSessionHasNoErrors();

    expect($vacacion->fresh()->estado)->toBe('rechazado');

    // Al estar rechazada, el mismo periodo se puede volver a pedir.
    $this->post(route('panel.personal.vacaciones.store'), [
        'personal_id' => $personal->id, 'anio' => $anio, 'fecha_inicio' => "{$anio}-02-01", 'dias_solicitados' => 15,
    ])->assertSessionHasNoErrors();
});

it('bloquea una nueva solicitud cuando ya se aprobaron los 30 días del año', function () {
    $this->travelTo(now()->startOfYear()); // la fecha de inicio no puede ser anterior a hoy
    $personal = Personal::factory()->create();
    Contrato::factory()->for($personal)->create(['fecha_inicio' => '2000-01-01']);
    $anio = now()->year;
    $datos = ['personal_id' => $personal->id, 'anio' => $anio];

    $this->post(route('panel.personal.vacaciones.store'), $datos + ['fecha_inicio' => "{$anio}-02-01", 'dias_solicitados' => 30]);
    $primera = Vacacion::where('personal_id', $personal->id)->firstOrFail();
    $this->patch(route('panel.personal.vacaciones.aprobar', $primera))->assertSessionHasNoErrors();

    $this->post(route('panel.personal.vacaciones.store'), $datos + ['fecha_inicio' => "{$anio}-06-01", 'dias_solicitados' => 5])
        ->assertSessionHasErrors('dias_solicitados');

    expect(Vacacion::where('personal_id', $personal->id)->count())->toBe(1);
});

it('la aprobación revisa de nuevo el saldo, por si otra solicitud se aprobó mientras tanto', function () {
    $this->travelTo(now()->startOfYear()); // la fecha de inicio no puede ser anterior a hoy
    $personal = Personal::factory()->create();
    Contrato::factory()->for($personal)->create(['fecha_inicio' => '2000-01-01']);
    $anio = now()->year;
    $datos = ['personal_id' => $personal->id, 'anio' => $anio];

    $this->post(route('panel.personal.vacaciones.store'), $datos + ['fecha_inicio' => "{$anio}-02-01", 'dias_solicitados' => 20]);
    $this->post(route('panel.personal.vacaciones.store'), $datos + ['fecha_inicio' => "{$anio}-06-01", 'dias_solicitados' => 15]);
    [$primera, $segunda] = Vacacion::where('personal_id', $personal->id)->orderBy('fecha_inicio')->get();

    $this->patch(route('panel.personal.vacaciones.aprobar', $primera))->assertSessionHasNoErrors();
    $this->patch(route('panel.personal.vacaciones.aprobar', $segunda))->assertSessionHas('error');

    expect($segunda->fresh()->estado)->toBe('pendiente');
});

it('no se puede editar, aprobar ni rechazar una solicitud que ya fue resuelta', function () {
    $this->travelTo(now()->startOfYear()); // la fecha de inicio no puede ser anterior a hoy
    $vacacion = Vacacion::factory()->create();

    $this->patch(route('panel.personal.vacaciones.rechazar', $vacacion))->assertStatus(409);
    $this->put(route('panel.personal.vacaciones.update', $vacacion), [
        'anio' => $vacacion->anio, 'fecha_inicio' => $vacacion->anio.'-01-01', 'dias_solicitados' => 10,
    ])->assertStatus(409);
});

it('no permite eliminar una solicitud que ya fue resuelta', function () {
    $vacacion = Vacacion::factory()->create();

    $this->delete(route('panel.personal.vacaciones.destroy', $vacacion))->assertStatus(409);
    $this->assertDatabaseHas('vacaciones', ['id' => $vacacion->id]);
});

it('no permite periodos de vacaciones que se crucen para la misma persona', function () {
    $this->travelTo(now()->startOfYear()); // la fecha de inicio no puede ser anterior a hoy
    $personal = Personal::factory()->create();
    Contrato::factory()->for($personal)->create(['fecha_inicio' => '2000-01-01']);
    $anio = now()->year;
    $datos = ['personal_id' => $personal->id, 'anio' => $anio];

    $this->post(route('panel.personal.vacaciones.store'), $datos + ['fecha_inicio' => "{$anio}-02-01", 'dias_solicitados' => 15])
        ->assertSessionHasNoErrors();

    $this->post(route('panel.personal.vacaciones.store'), $datos + ['fecha_inicio' => "{$anio}-02-10", 'dias_solicitados' => 11])
        ->assertSessionHasErrors('dias_solicitados');
});

it('al editar un periodo no cuenta sus propios días como si ya estuvieran usados', function () {
    $this->travelTo(now()->startOfYear()); // la fecha de inicio no puede ser anterior a hoy
    $personal = Personal::factory()->create();
    Contrato::factory()->for($personal)->create(['fecha_inicio' => '2000-01-01']);
    $anio = now()->year;
    $this->post(route('panel.personal.vacaciones.store'), [
        'personal_id' => $personal->id, 'anio' => $anio,
        'fecha_inicio' => "{$anio}-02-01", 'dias_solicitados' => 15,
    ]);
    $vacacion = Vacacion::where('personal_id', $personal->id)->firstOrFail();

    $this->put(route('panel.personal.vacaciones.update', $vacacion), [
        'anio' => $anio,
        'fecha_inicio' => "{$anio}-02-01",
        'dias_solicitados' => 20,
    ])->assertSessionHasNoErrors();

    expect($vacacion->fresh())->dias_programados->toBe(20)->fecha_fin->toEqual(Carbon::parse("{$anio}-02-20"));
});

it('la solicitud registra notas opcionales', function () {
    $this->travelTo(now()->startOfYear()); // la fecha de inicio no puede ser anterior a hoy
    $personal = Personal::factory()->create();
    Contrato::factory()->for($personal)->create(['fecha_inicio' => '2000-01-01']);
    $anio = now()->year;

    $this->post(route('panel.personal.vacaciones.store'), [
        'personal_id' => $personal->id, 'anio' => $anio, 'fecha_inicio' => "{$anio}-02-01",
        'dias_solicitados' => 10, 'notas' => 'Viaje familiar',
    ])->assertSessionHasNoErrors();

    $this->assertDatabaseHas('vacaciones', ['personal_id' => $personal->id, 'notas' => 'Viaje familiar']);
});

it('la tabla de vacaciones pide todas sus filas en JSON, con las URLs de cada acción', function () {
    Vacacion::factory()->for(Personal::factory()->create(['nombres' => 'Ana', 'apellido_paterno' => 'Torres']))->pendiente()->create();
    Vacacion::factory()->for(Personal::factory()->create(['nombres' => 'Luis', 'apellido_paterno' => 'Rojas']))->create();

    $this->get(route('panel.personal.vacaciones.index'))->assertOk()->assertSee('tablaVacaciones');

    $respuesta = $this->getJson(route('panel.personal.vacaciones.index'))->assertOk()->assertJsonCount(2, 'data')->assertJsonStructure(['usoAnual', 'data' => [['personal', 'estado', 'aprobar_url', 'rechazar_url', 'actualizar_url', 'eliminar_url']]]);

    expect(collect($respuesta->json('data'))->pluck('personal')->implode(' '))->toContain('Torres')->toContain('Rojas');
});

it('aprobar, rechazar y eliminar por JSON devuelven un mensaje y los errores como JSON', function () {
    $pendiente = Vacacion::factory()->pendiente()->create(['fecha_inicio' => now()->startOfYear()->addMonths(2)->toDateString(), 'fecha_fin' => now()->startOfYear()->addMonths(2)->addDays(14)->toDateString()]);
    Contrato::factory()->for($pendiente->personal)->create(['fecha_inicio' => '2000-01-01']);

    $this->patchJson(route('panel.personal.vacaciones.aprobar', $pendiente))->assertOk()->assertJsonStructure(['message']);
    $this->patchJson(route('panel.personal.vacaciones.rechazar', $pendiente))->assertStatus(409)->assertJsonStructure(['message']);

    $otra = Vacacion::factory()->pendiente()->create();
    $this->deleteJson(route('panel.personal.vacaciones.destroy', $otra))->assertOk()->assertJsonStructure(['message']);
    $this->assertDatabaseMissing('vacaciones', ['id' => $otra->id]);
});

it('permite actualizar vacaciones sin cambiar el año', function () {
    $this->travelTo(now()->startOfYear()); // la fecha de inicio no puede ser anterior a hoy
    $vacacion = Vacacion::factory()->pendiente()->create();
    Contrato::factory()->for($vacacion->personal)->create(['fecha_inicio' => '2000-01-01']);

    $this->put(route('panel.personal.vacaciones.update', $vacacion), [
        'anio' => $vacacion->anio,
        'fecha_inicio' => $vacacion->anio.'-01-01',
        'dias_solicitados' => 30,
    ])->assertSessionHasNoErrors();

    expect($vacacion->fresh())->dias_programados->toBe(30)->dias_pendientes->toBe(0);
});

// ---------------------------------------------------------------- Asistencias

it('alterna entrada y salida durante el dia, y asigna el turno segun la hora', function () {
    Turno::create(['nombre' => 'Mañana', 'hora_inicio' => '06:00:00', 'hora_fin' => '14:00:00']);
    $personal = Personal::factory()->create();

    foreach (['06:30', '12:00', '13:00'] as $hora) {
        $this->post(route('panel.personal.asistencias.store'), [
            'personal_id' => $personal->id,
            'fecha' => '2026-09-21',
            'hora_marcado' => $hora,
            'estado' => 'presente',
        ])->assertSessionHasNoErrors();
    }

    $marcas = Asistencia::where('personal_id', $personal->id)->orderBy('hora_marcado')->get();

    expect($marcas->pluck('tipo')->all())->toBe(['entrada', 'salida', 'entrada'])
        ->and($marcas->first()->turno->nombre)->toBe('Mañana');
});

it('rechaza una hora que no pertenece a ningun turno', function () {
    Turno::create(['nombre' => 'Mañana', 'hora_inicio' => '06:00:00', 'hora_fin' => '14:00:00']);
    $personal = Personal::factory()->create();

    $this->post(route('panel.personal.asistencias.store'), [
        'personal_id' => $personal->id,
        'fecha' => '2026-09-21',
        'hora_marcado' => '15:00',
        'estado' => 'presente',
    ])->assertSessionHasErrors('hora_marcado');

    expect(Asistencia::count())->toBe(0);
});

it('exige la hora de marcado y no acepta ausente manual (lo marca el comando al terminar el turno)', function () {
    $personal = Personal::factory()->create();

    $this->post(route('panel.personal.asistencias.store'), [
        'personal_id' => $personal->id,
        'fecha' => '2026-09-21',
        'estado' => 'presente',
    ])->assertSessionHasErrors('hora_marcado');

    $this->post(route('panel.personal.asistencias.store'), [
        'personal_id' => $personal->id,
        'fecha' => '2026-09-22',
        'estado' => 'ausente',
    ])->assertSessionHasErrors('estado');
});

it('filtra las asistencias por persona y rango de fechas', function () {
    $ana = Personal::factory()->create(['nombres' => 'Ana', 'apellido_paterno' => 'Torres']);
    $luis = Personal::factory()->create(['nombres' => 'Luis', 'apellido_paterno' => 'Rojas']);
    Asistencia::factory()->for($ana)->create(['fecha' => '2026-09-10']);
    Asistencia::factory()->for($ana)->create(['fecha' => '2026-09-25']);
    Asistencia::factory()->for($luis)->create(['fecha' => '2026-09-10']);

    $this->get(route('panel.personal.asistencias.index'))->assertOk()->assertSee('tablaAsistencias');

    $respuesta = $this->getJson(route('panel.personal.asistencias.index', [
        'personal_id' => $ana->id,
        'desde' => '2026-09-01',
        'hasta' => '2026-09-15',
    ]));

    $respuesta->assertOk()->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.personal_id', $ana->id)
        ->assertJsonPath('data.0.fecha_texto', '10/09/2026');
});

it('sin fechas en la URL, la tabla de asistencias muestra solo las de hoy', function () {
    $persona = Personal::factory()->create();
    $hoy = Asistencia::factory()->for($persona)->create(['fecha' => now()->toDateString()]);
    Asistencia::factory()->for($persona)->create(['fecha' => now()->subDays(3)->toDateString()]);

    $this->getJson(route('panel.personal.asistencias.index'))->assertOk()
        ->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $hoy->id);

    $this->getJson(route('panel.personal.asistencias.index', ['desde' => '', 'hasta' => '']))->assertOk()
        ->assertJsonCount(2, 'data');
});

it('guarda y elimina asistencias por JSON y devuelve los errores como JSON', function () {
    $persona = Personal::factory()->create();
    Turno::create(['nombre' => 'Mañana', 'hora_inicio' => '07:00', 'hora_fin' => '15:00']);
    $datos = ['personal_id' => $persona->id, 'fecha' => '2026-09-21', 'hora_marcado' => '07:05', 'estado' => 'presente'];

    $this->postJson(route('panel.personal.asistencias.store'), $datos)->assertCreated()->assertJsonStructure(['message']);
    $this->postJson(route('panel.personal.asistencias.store'), ['personal_id' => $persona->id, 'fecha' => '2026-09-22', 'estado' => 'presente'])
        ->assertUnprocessable()->assertJsonValidationErrors('hora_marcado');

    $asistencia = Asistencia::firstOrFail();
    $this->deleteJson(route('panel.personal.asistencias.destroy', $asistencia))->assertOk();
    $this->assertModelMissing($asistencia);
});

it('rechaza un rango de fechas invertido', function () {
    $this->getJson(route('panel.personal.asistencias.index', ['desde' => '2026-09-20', 'hasta' => '2026-09-01']))
        ->assertUnprocessable()->assertJsonValidationErrors('hasta');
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

it('exige el salario del contrato y acepta el periodo de prueba como opcional', function () {
    $personal = Personal::factory()->create();
    $datos = ['personal_id' => $personal->id, 'tipo' => 'permanente', 'fecha_inicio' => '2026-01-01'];

    $this->post(route('panel.personal.contratos.store'), $datos)
        ->assertSessionHasErrors('salario');

    $this->post(route('panel.personal.contratos.store'), $datos + ['salario' => 1500, 'periodo_prueba_meses' => 3])
        ->assertSessionHasNoErrors();

    $this->assertDatabaseHas('contratos', ['personal_id' => $personal->id, 'salario' => 1500, 'periodo_prueba_meses' => 3]);
});

it('un conductor con contrato nombrado aparece disponible para programar rutas', function () {
    $conductor = Personal::factory()->create([
        'nombres' => 'Nombrado',
        'apellido_paterno' => 'Disponible',
        'funcion_id' => Funcion::firstOrCreate(['nombre' => 'Conductor'])->id,
    ]);
    Contrato::create(['personal_id' => $conductor->id, 'tipo' => 'nombrado', 'fecha_inicio' => '2020-01-01', 'salario' => 1500]);

    $this->actingAs(Personal::factory()->conAccesoPanelWeb()->create(), 'personal');

    $this->get(route('panel.programaciones.index'))
        ->assertOk()
        ->assertSee('Nombrado');
});

it('la espera de 2 meses solo aplica a un nuevo contrato eventual, no a nombrados o permanentes', function () {
    $personal = Personal::factory()->create();
    Contrato::create(['personal_id' => $personal->id, 'tipo' => 'eventual', 'fecha_inicio' => '2026-01-01', 'fecha_termino' => '2026-02-01', 'salario' => 1500]);

    $this->post(route('panel.personal.contratos.store'), [
        'activo' => '1',
        'personal_id' => $personal->id,
        'tipo' => 'nombrado',
        'fecha_inicio' => '2026-02-15',
        'salario' => 1500,
    ])->assertSessionHasNoErrors();

    $this->post(route('panel.personal.contratos.store'), [
        'activo' => '1',
        'personal_id' => $personal->id,
        'tipo' => 'eventual',
        'fecha_inicio' => '2026-03-01',
        'fecha_termino' => '2026-04-01',
        'salario' => 1500,
    ])->assertSessionHasErrors('fecha_inicio');
});

it('un contrato permanente o nombrado no guarda fecha de término aunque llegue', function () {
    $personal = Personal::factory()->create();

    $this->post(route('panel.personal.contratos.store'), [
        'activo' => '1',
        'personal_id' => $personal->id,
        'tipo' => 'nombrado',
        'fecha_inicio' => '2026-01-01',
        'fecha_termino' => '2027-01-01',
        'salario' => 1500,
    ])->assertSessionHasNoErrors();

    $this->assertDatabaseHas('contratos', ['personal_id' => $personal->id, 'tipo' => 'nombrado', 'fecha_termino' => null]);
});

it('guarda el switch de contrato activo y un contrato inactivo no bloquea fechas', function () {
    $personal = Personal::factory()->create();
    Contrato::create(['personal_id' => $personal->id, 'tipo' => 'permanente', 'fecha_inicio' => '2026-01-01', 'salario' => 1500, 'activo' => false]);

    $this->post(route('panel.personal.contratos.store'), [
        'activo' => '1',
        'personal_id' => $personal->id,
        'tipo' => 'nombrado',
        'fecha_inicio' => '2026-06-01',
        'salario' => 1500,
        'activo' => '1',
    ])->assertSessionHasNoErrors();

    $this->assertDatabaseHas('contratos', ['personal_id' => $personal->id, 'tipo' => 'nombrado', 'activo' => true]);
});

it('el badge de contrato alterna el estado activo', function () {
    $personal = Personal::factory()->create();
    $contrato = Contrato::create(['personal_id' => $personal->id, 'tipo' => 'permanente', 'fecha_inicio' => '2026-01-01', 'salario' => 1500]);

    $this->actingAs(Personal::factory()->conAccesoPanelWeb()->create(), 'personal')
        ->patchJson(route('panel.personal.contratos.estado', $contrato))
        ->assertOk()
        ->assertJson(['activo' => false]);

    expect($contrato->fresh()->activo)->toBeFalse();
});

it('marca tardanza cuando la entrada llega mas de 10 minutos despues del inicio del turno', function () {
    Turno::create(['nombre' => 'Mañana', 'hora_inicio' => '07:00:00', 'hora_fin' => '15:00:00']);
    $personal = Personal::factory()->create();

    $this->post(route('panel.personal.asistencias.store'), [
        'personal_id' => $personal->id, 'fecha' => '2026-09-21', 'hora_marcado' => '07:25', 'estado' => 'presente',
    ])->assertSessionHasNoErrors();

    $this->post(route('panel.personal.asistencias.store'), [
        'personal_id' => $personal->id, 'fecha' => '2026-09-22', 'hora_marcado' => '07:08', 'estado' => 'presente',
    ])->assertSessionHasNoErrors();

    expect(Asistencia::where('fecha', '2026-09-21')->first()->estado)->toBe('tardanza')
        ->and(Asistencia::where('fecha', '2026-09-22')->first()->estado)->toBe('presente');
});

it('el turno de noche cruza la medianoche', function () {
    Turno::create(['nombre' => 'Mañana', 'hora_inicio' => '07:00:00', 'hora_fin' => '15:00:00']);
    $noche = Turno::create(['nombre' => 'Noche', 'hora_inicio' => '23:00:00', 'hora_fin' => '07:00:00']);
    $personal = Personal::factory()->create();

    $this->post(route('panel.personal.asistencias.store'), [
        'personal_id' => $personal->id, 'fecha' => '2026-09-21', 'hora_marcado' => '02:00', 'estado' => 'presente',
    ])->assertSessionHasNoErrors();

    expect(Asistencia::first()->turno_id)->toBe($noche->id);
});

it('el resumen de asistencia devuelve datos de la persona, sus registros y el tipo sugerido', function () {
    Turno::create(['nombre' => 'Mañana', 'hora_inicio' => '07:00:00', 'hora_fin' => '15:00:00']);
    $personal = Personal::factory()->create(['telefono' => '987654321']);
    Asistencia::create(['personal_id' => $personal->id, 'fecha' => '2026-09-21', 'hora_marcado' => '07:00:00', 'tipo' => 'entrada', 'estado' => 'presente']);

    $this->actingAs(Personal::factory()->conAccesoPanelWeb()->create(), 'personal')
        ->getJson(route('panel.personal.asistencias.resumen', ['personal_id' => $personal->id, 'fecha' => '2026-09-21', 'hora_marcado' => '12:00']))
        ->assertOk()
        ->assertJsonPath('telefono', '987654321')
        ->assertJsonPath('turno', 'Mañana')
        ->assertJsonPath('tipo', 'Salida')
        ->assertJsonCount(1, 'registros');
});

it('la salida toma el turno de su entrada aunque se marque en otra hora', function () {
    $personal = Personal::factory()->create();
    $manana = Turno::create(['nombre' => 'Mañana', 'hora_inicio' => '07:00', 'hora_fin' => '15:00']);
    Turno::create(['nombre' => 'Tarde', 'hora_inicio' => '15:00', 'hora_fin' => '23:00']);

    $this->post(route('panel.personal.asistencias.store'), [
        'personal_id' => $personal->id, 'fecha' => '2026-09-21', 'hora_marcado' => '07:05', 'estado' => 'presente',
    ])->assertSessionHasNoErrors();

    $this->post(route('panel.personal.asistencias.store'), [
        'personal_id' => $personal->id, 'fecha' => '2026-09-21', 'hora_marcado' => '19:15', 'estado' => 'presente',
    ])->assertSessionHasNoErrors();

    $this->assertDatabaseHas('asistencias', ['personal_id' => $personal->id, 'tipo' => 'salida', 'hora_marcado' => '19:15', 'turno_id' => $manana->id]);
});

it('el administrador puede ajustar el turno y el tipo a mano', function () {
    $personal = Personal::factory()->create();
    Turno::create(['nombre' => 'Mañana', 'hora_inicio' => '07:00', 'hora_fin' => '15:00']);
    $tarde = Turno::create(['nombre' => 'Tarde', 'hora_inicio' => '15:00', 'hora_fin' => '23:00']);

    // La hora debe caer dentro del turno elegido a mano (Tarde: 15:00-23:00), aunque el tipo se fuerce.
    $this->post(route('panel.personal.asistencias.store'), [
        'personal_id' => $personal->id, 'fecha' => '2026-09-21', 'hora_marcado' => '16:00', 'estado' => 'presente',
        'turno_id' => $tarde->id, 'tipo' => 'entrada',
    ])->assertSessionHasNoErrors();

    $this->assertDatabaseHas('asistencias', ['personal_id' => $personal->id, 'tipo' => 'entrada', 'turno_id' => $tarde->id]);
});

it('un contrato inactivo no se valida contra los demás, aunque se cruce', function () {
    $personal = Personal::factory()->create();
    Contrato::create(['personal_id' => $personal->id, 'tipo' => 'permanente', 'fecha_inicio' => '2026-01-01']);

    $this->post(route('panel.personal.contratos.store'), [
        'personal_id' => $personal->id,
        'tipo' => 'nombrado',
        'fecha_inicio' => '2026-06-01',
        'salario' => 1500,
        'activo' => '0',
    ])->assertSessionHasNoErrors();
});
