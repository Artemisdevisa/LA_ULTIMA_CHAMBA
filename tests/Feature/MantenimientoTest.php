<?php

use App\Models\Contrato;
use App\Models\Funcion;
use App\Models\Mantenimiento;
use App\Models\MantenimientoDia;
use App\Models\MantenimientoHorario;
use App\Models\Personal;
use App\Models\Vacacion;
use App\Models\Vehiculo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->actingAs(Personal::factory()->conAccesoPanelWeb()->create(), 'personal');
});

function nuevoResponsable(string $funcion = 'Conductor', array $contrato = []): Personal
{
    $persona = Personal::factory()->create([
        'activo' => true,
        'funcion_id' => Funcion::firstOrCreate(['nombre' => $funcion], ['descripcion' => $funcion])->id,
    ]);

    Contrato::factory()->for($persona)->create(array_merge(['fecha_inicio' => '2000-01-01'], $contrato));

    return $persona;
}

function datosDeHorario(array $cambios = []): array
{
    return array_merge([
        'vehiculo_id' => Vehiculo::factory()->create(['estado' => true])->id,
        'responsable_id' => nuevoResponsable()->id,
        'tipo' => 'preventivo',
        'dia_semana' => 'Martes',
        'hora_inicio' => '08:00',
        'hora_fin' => '11:00',
    ], $cambios);
}

it('muestra el listado de mantenimientos con sus horarios', function () {
    $mantenimiento = Mantenimiento::factory()->create(['nombre' => 'MANT. DICIEMBRE 2026']);
    MantenimientoHorario::factory()->for($mantenimiento, 'mantenimiento')->create();

    $this->get(route('panel.vehiculos.mantenimientos.index'))->assertOk()->assertSee('tablaMantenimientos');

    $this->getJson(route('panel.vehiculos.mantenimientos.index'))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonFragment(['nombre' => 'MANT. DICIEMBRE 2026', 'inicio_texto' => '01/12/2026', 'fin_texto' => '31/12/2026', 'horarios_count' => 1]);
});

it('aparece como una opción del menú Gestión de vehículos', function () {
    $this->get(route('panel.vehiculos.index'))->assertOk()->assertSee('Mantenimiento');
});

it('registra un mantenimiento con nombre, fecha de inicio y fecha de fin', function () {
    $this->postJson(route('panel.vehiculos.mantenimientos.store'), [
        'nombre' => 'MANT. FEBRERO 2027', 'fecha_inicio' => '2027-02-01', 'fecha_fin' => '2027-02-28',
    ])->assertCreated()->assertJsonStructure(['message']);

    expect(Mantenimiento::where('nombre', 'MANT. FEBRERO 2027')->exists())->toBeTrue();
});

it('exige los tres datos y que la fecha de fin no sea anterior a la de inicio', function () {
    $this->postJson(route('panel.vehiculos.mantenimientos.store'), [])
        ->assertStatus(422)->assertJsonValidationErrors(['nombre', 'fecha_inicio', 'fecha_fin']);

    $this->postJson(route('panel.vehiculos.mantenimientos.store'), [
        'nombre' => 'MANT. INVERTIDO', 'fecha_inicio' => '2027-03-10', 'fecha_fin' => '2027-03-01',
    ])->assertStatus(422)->assertJsonValidationErrors(['fecha_fin']);
});

it('no permite que las fechas de dos mantenimientos se solapen', function () {
    Mantenimiento::factory()->create(['nombre' => 'MANT. DICIEMBRE 2026', 'fecha_inicio' => '2026-12-01', 'fecha_fin' => '2026-12-31']);

    foreach ([['2026-12-15', '2027-01-15'], ['2026-11-15', '2026-12-01'], ['2026-12-31', '2027-01-31']] as [$inicio, $fin]) {
        $this->postJson(route('panel.vehiculos.mantenimientos.store'), ['nombre' => 'OTRO', 'fecha_inicio' => $inicio, 'fecha_fin' => $fin])
            ->assertStatus(422)->assertJsonValidationErrors(['fecha_inicio']);
    }

    $this->postJson(route('panel.vehiculos.mantenimientos.store'), ['nombre' => 'MANT. ENERO 2027', 'fecha_inicio' => '2027-01-01', 'fecha_fin' => '2027-01-31'])
        ->assertCreated();
});

it('edita un mantenimiento sin chocar consigo mismo', function () {
    $mantenimiento = Mantenimiento::factory()->create();

    $this->putJson(route('panel.vehiculos.mantenimientos.update', $mantenimiento), [
        'nombre' => 'MANT. RENOMBRADO', 'fecha_inicio' => '2026-12-01', 'fecha_fin' => '2026-12-20',
    ])->assertOk();

    expect($mantenimiento->fresh()->nombre)->toBe('MANT. RENOMBRADO')
        ->and($mantenimiento->fresh()->fecha_fin->toDateString())->toBe('2026-12-20');
});

it('al acortar un mantenimiento se borran los días que quedan fuera y se conservan los demás', function () {
    $mantenimiento = Mantenimiento::factory()->create();
    $this->postJson(route('panel.vehiculos.mantenimientos.horarios.store', $mantenimiento), datosDeHorario())->assertCreated();
    expect(MantenimientoDia::count())->toBe(5);

    $this->putJson(route('panel.vehiculos.mantenimientos.update', $mantenimiento), [
        'nombre' => $mantenimiento->nombre, 'fecha_inicio' => '2026-12-01', 'fecha_fin' => '2026-12-15',
    ])->assertOk();

    expect(MantenimientoDia::orderBy('fecha')->pluck('fecha')->map->toDateString()->all())->toBe(['2026-12-01', '2026-12-08', '2026-12-15']);
});

it('no permite eliminar un mantenimiento que ya tiene días realizados', function () {
    $mantenimiento = Mantenimiento::factory()->create();
    $horario = MantenimientoHorario::factory()->for($mantenimiento, 'mantenimiento')->create();
    MantenimientoDia::factory()->for($horario, 'horario')->create(['estado' => MantenimientoDia::REALIZADO]);

    $this->deleteJson(route('panel.vehiculos.mantenimientos.destroy', $mantenimiento))
        ->assertStatus(422)->assertJsonStructure(['message']);

    expect(Mantenimiento::count())->toBe(1);
});

it('elimina un mantenimiento sin trabajo realizado junto con sus horarios y días', function () {
    $mantenimiento = Mantenimiento::factory()->create();
    $this->postJson(route('panel.vehiculos.mantenimientos.horarios.store', $mantenimiento), datosDeHorario())->assertCreated();

    $this->deleteJson(route('panel.vehiculos.mantenimientos.destroy', $mantenimiento))->assertOk();

    expect(Mantenimiento::count())->toBe(0)
        ->and(MantenimientoHorario::count())->toBe(0)
        ->and(MantenimientoDia::count())->toBe(0);
});

it('muestra los horarios de un mantenimiento con vehículo, responsable, tipo y horas', function () {
    $mantenimiento = Mantenimiento::factory()->create();
    $vehiculo = Vehiculo::factory()->create(['estado' => true, 'placa' => 'ABC-123']);
    MantenimientoHorario::factory()->for($mantenimiento, 'mantenimiento')->create(['vehiculo_id' => $vehiculo->id, 'tipo' => 'limpieza', 'dia_semana' => 'Martes']);

    $this->get(route('panel.vehiculos.mantenimientos.horarios.index', $mantenimiento))->assertOk()->assertSee('tablaHorarios');

    $this->getJson(route('panel.vehiculos.mantenimientos.horarios.index', $mantenimiento))
        ->assertOk()
        ->assertJsonFragment(['dia_semana' => 'Martes', 'vehiculo' => 'ABC-123', 'tipo_texto' => 'Limpieza', 'hora_inicio' => '08:00', 'hora_fin' => '11:00']);
});

it('el formulario de horarios ofrece solo vehículos y personal activos', function () {
    $mantenimiento = Mantenimiento::factory()->create();
    Vehiculo::factory()->create(['estado' => true, 'placa' => 'ACT-111']);
    Vehiculo::factory()->create(['estado' => false, 'placa' => 'INA-222']);

    $this->get(route('panel.vehiculos.mantenimientos.horarios.index', $mantenimiento))
        ->assertSee('ACT-111')
        ->assertDontSee('INA-222');
});

it('genera automáticamente los días del horario: los martes de diciembre de 2026 son 1, 8, 15, 22 y 29', function () {
    $mantenimiento = Mantenimiento::factory()->create(['fecha_inicio' => '2026-12-01', 'fecha_fin' => '2026-12-31']);

    $this->postJson(route('panel.vehiculos.mantenimientos.horarios.store', $mantenimiento), datosDeHorario(['dia_semana' => 'Martes']))
        ->assertCreated();

    $horario = MantenimientoHorario::firstOrFail();

    expect($horario->dias()->orderBy('fecha')->pluck('fecha')->map->toDateString()->all())
        ->toBe(['2026-12-01', '2026-12-08', '2026-12-15', '2026-12-22', '2026-12-29'])
        ->and($horario->dias()->where('estado', MantenimientoDia::PENDIENTE)->count())->toBe(5);
});

it('genera los lunes de diciembre de 2025 como 1, 8, 15, 22 y 29 (el ejemplo del enunciado)', function () {
    expect(MantenimientoHorario::fechasDelDia('Lunes', '2025-12-01', '2025-12-31'))
        ->toBe(['2025-12-01', '2025-12-08', '2025-12-15', '2025-12-22', '2025-12-29']);
});

it('valida los datos del horario', function () {
    $mantenimiento = Mantenimiento::factory()->create();

    $this->postJson(route('panel.vehiculos.mantenimientos.horarios.store', $mantenimiento), [])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['vehiculo_id', 'tipo', 'dia_semana', 'hora_inicio', 'hora_fin', 'responsable_id']);

    $this->postJson(route('panel.vehiculos.mantenimientos.horarios.store', $mantenimiento), datosDeHorario(['tipo' => 'pintura', 'dia_semana' => 'Feriado']))
        ->assertStatus(422)->assertJsonValidationErrors(['tipo', 'dia_semana']);

    $this->postJson(route('panel.vehiculos.mantenimientos.horarios.store', $mantenimiento), datosDeHorario(['hora_inicio' => '11:00', 'hora_fin' => '08:00']))
        ->assertStatus(422)->assertJsonValidationErrors(['hora_fin']);
});

it('no permite un vehículo inactivo', function () {
    $mantenimiento = Mantenimiento::factory()->create();
    $inactivo = Vehiculo::factory()->create(['estado' => false]);

    $this->postJson(route('panel.vehiculos.mantenimientos.horarios.store', $mantenimiento), datosDeHorario(['vehiculo_id' => $inactivo->id]))
        ->assertStatus(422)->assertJsonValidationErrors(['vehiculo_id']);
});

it('no permite horarios que se solapen en día, hora y vehículo', function () {
    $mantenimiento = Mantenimiento::factory()->create();
    $vehiculoA = Vehiculo::factory()->create(['estado' => true]);
    $url = route('panel.vehiculos.mantenimientos.horarios.store', $mantenimiento);

    $this->postJson($url, datosDeHorario(['vehiculo_id' => $vehiculoA->id, 'hora_inicio' => '08:00', 'hora_fin' => '11:00']))->assertCreated();

    $this->postJson($url, datosDeHorario(['vehiculo_id' => $vehiculoA->id, 'hora_inicio' => '10:00', 'hora_fin' => '11:00']))
        ->assertStatus(422)->assertJsonValidationErrors(['hora_inicio']);

    $this->postJson($url, datosDeHorario(['vehiculo_id' => $vehiculoA->id, 'hora_inicio' => '07:00', 'hora_fin' => '12:00']))
        ->assertStatus(422)->assertJsonValidationErrors(['hora_inicio']);

    $this->postJson($url, datosDeHorario(['hora_inicio' => '08:00', 'hora_fin' => '11:00']))->assertCreated();
    $this->postJson($url, datosDeHorario(['vehiculo_id' => $vehiculoA->id, 'dia_semana' => 'Miércoles', 'hora_inicio' => '08:00', 'hora_fin' => '11:00']))->assertCreated();
    $this->postJson($url, datosDeHorario(['vehiculo_id' => $vehiculoA->id, 'hora_inicio' => '11:00', 'hora_fin' => '12:00']))->assertCreated();
});

it('no permite un día de la semana que no existe dentro de las fechas del mantenimiento', function () {

    $mantenimiento = Mantenimiento::factory()->create(['fecha_inicio' => '2026-12-01', 'fecha_fin' => '2026-12-02']);

    $this->postJson(route('panel.vehiculos.mantenimientos.horarios.store', $mantenimiento), datosDeHorario(['dia_semana' => 'Jueves']))
        ->assertStatus(422)->assertJsonValidationErrors(['dia_semana']);
});

it('al editar un horario sin cambiar el día se conservan sus días y lo anotado en ellos', function () {
    $mantenimiento = Mantenimiento::factory()->create();
    $datos = datosDeHorario();
    $this->postJson(route('panel.vehiculos.mantenimientos.horarios.store', $mantenimiento), $datos)->assertCreated();
    $horario = MantenimientoHorario::firstOrFail();
    $horario->dias()->orderBy('fecha')->first()->update(['observacion' => 'Todo conforme', 'estado' => MantenimientoDia::REALIZADO]);

    $this->putJson(route('panel.vehiculos.mantenimientos.horarios.update', $horario), [...$datos, 'hora_inicio' => '09:00', 'hora_fin' => '12:00'])->assertOk();

    expect(substr($horario->fresh()->hora_inicio, 0, 5))->toBe('09:00')
        ->and($horario->dias()->count())->toBe(5)
        ->and($horario->dias()->where('observacion', 'Todo conforme')->exists())->toBeTrue();
});

it('al cambiar el día de la semana de un horario se regeneran sus días', function () {
    $mantenimiento = Mantenimiento::factory()->create();
    $datos = datosDeHorario(['dia_semana' => 'Martes']);
    $this->postJson(route('panel.vehiculos.mantenimientos.horarios.store', $mantenimiento), $datos)->assertCreated();
    $horario = MantenimientoHorario::firstOrFail();

    $this->putJson(route('panel.vehiculos.mantenimientos.horarios.update', $horario), [...$datos, 'dia_semana' => 'Lunes'])->assertOk();

    expect($horario->dias()->orderBy('fecha')->pluck('fecha')->map->toDateString()->all())
        ->toBe(['2026-12-07', '2026-12-14', '2026-12-21', '2026-12-28']);
});

it('no deja cambiar el día de un horario que ya tiene días realizados', function () {
    $mantenimiento = Mantenimiento::factory()->create();
    $datos = datosDeHorario(['dia_semana' => 'Martes']);
    $this->postJson(route('panel.vehiculos.mantenimientos.horarios.store', $mantenimiento), $datos)->assertCreated();
    $horario = MantenimientoHorario::firstOrFail();
    $horario->dias()->first()->update(['estado' => MantenimientoDia::REALIZADO]);

    $this->putJson(route('panel.vehiculos.mantenimientos.horarios.update', $horario), [...$datos, 'dia_semana' => 'Lunes'])
        ->assertStatus(422)->assertJsonValidationErrors(['dia_semana']);
});

it('al eliminar un horario se eliminan también los días generados', function () {
    $mantenimiento = Mantenimiento::factory()->create();
    $this->postJson(route('panel.vehiculos.mantenimientos.horarios.store', $mantenimiento), datosDeHorario())->assertCreated();
    $horario = MantenimientoHorario::firstOrFail();

    $fila = $this->getJson(route('panel.vehiculos.mantenimientos.horarios.index', $mantenimiento))->json('data.0');
    expect($fila['nombre'])->toContain('5 días generados');

    $this->deleteJson(route('panel.vehiculos.mantenimientos.horarios.destroy', $horario))
        ->assertOk()->assertJsonFragment(['message' => 'Horario eliminado correctamente, junto con sus 5 días.']);

    expect(MantenimientoHorario::count())->toBe(0)->and(MantenimientoDia::count())->toBe(0);
});

it('no permite eliminar un horario que ya tiene días realizados', function () {
    $mantenimiento = Mantenimiento::factory()->create();
    $this->postJson(route('panel.vehiculos.mantenimientos.horarios.store', $mantenimiento), datosDeHorario())->assertCreated();
    $horario = MantenimientoHorario::firstOrFail();
    $horario->dias()->orderBy('fecha')->first()->update(['estado' => MantenimientoDia::REALIZADO]);

    $this->deleteJson(route('panel.vehiculos.mantenimientos.horarios.destroy', $horario))
        ->assertStatus(422)->assertJsonStructure(['message']);

    expect(MantenimientoHorario::count())->toBe(1)->and(MantenimientoDia::count())->toBe(5);
});

it('lista los días generados de un horario', function () {
    $mantenimiento = Mantenimiento::factory()->create();
    $this->postJson(route('panel.vehiculos.mantenimientos.horarios.store', $mantenimiento), datosDeHorario())->assertCreated();
    $horario = MantenimientoHorario::firstOrFail();

    $this->get(route('panel.vehiculos.mantenimientos.dias.index', $horario))->assertOk()->assertSee('tablaDias');

    $this->getJson(route('panel.vehiculos.mantenimientos.dias.index', $horario))
        ->assertOk()
        ->assertJsonCount(5, 'data')
        ->assertJsonPath('data.0.fecha_texto', '01/12/2026')
        ->assertJsonPath('data.0.estado_texto', 'Pendiente');
});

it('actualiza un día con observación, imagen y estado realizado', function () {
    Storage::fake('public');
    $dia = MantenimientoDia::factory()->create();

    $this->putJson(route('panel.vehiculos.mantenimientos.dias.update', $dia), [
        'observacion' => 'Todo conforme',
        'imagen' => UploadedFile::fake()->image('evidencia.jpg'),
        'realizado' => '1',
    ])->assertOk();

    $dia->refresh();
    expect($dia->observacion)->toBe('Todo conforme')
        ->and($dia->estado)->toBe(MantenimientoDia::REALIZADO)
        ->and($dia->imagen)->not->toBeNull();
    Storage::disk('public')->assertExists($dia->imagen);
});

it('si no se marca la casilla, el día queda como no realizado', function () {
    $dia = MantenimientoDia::factory()->create();

    $this->putJson(route('panel.vehiculos.mantenimientos.dias.update', $dia), ['observacion' => 'No se realizó'])->assertOk();

    expect($dia->fresh()->estado)->toBe(MantenimientoDia::NO_REALIZADO);
});

it('al subir otra imagen se borra la anterior y solo se aceptan imágenes', function () {
    Storage::fake('public');
    $dia = MantenimientoDia::factory()->create();
    $url = route('panel.vehiculos.mantenimientos.dias.update', $dia);

    $this->putJson($url, ['imagen' => UploadedFile::fake()->image('uno.jpg')])->assertOk();
    $primera = $dia->fresh()->imagen;

    $this->putJson($url, ['imagen' => UploadedFile::fake()->image('dos.png')])->assertOk();

    Storage::disk('public')->assertMissing($primera);
    Storage::disk('public')->assertExists($dia->fresh()->imagen);

    $this->putJson($url, ['imagen' => UploadedFile::fake()->create('virus.pdf', 100, 'application/pdf')])
        ->assertStatus(422)->assertJsonValidationErrors(['imagen']);
});

it('al eliminar un horario también se borran las imágenes de sus días', function () {
    Storage::fake('public');
    $mantenimiento = Mantenimiento::factory()->create();
    $this->postJson(route('panel.vehiculos.mantenimientos.horarios.store', $mantenimiento), datosDeHorario())->assertCreated();
    $horario = MantenimientoHorario::firstOrFail();
    $dia = $horario->dias()->first();
    $this->putJson(route('panel.vehiculos.mantenimientos.dias.update', $dia), ['imagen' => UploadedFile::fake()->image('uno.jpg')])->assertOk();
    $ruta = $dia->fresh()->imagen;

    $this->deleteJson(route('panel.vehiculos.mantenimientos.horarios.destroy', $horario))->assertOk();

    Storage::disk('public')->assertMissing($ruta);
});

it('exige iniciar sesión para entrar a Mantenimiento', function () {
    auth('personal')->logout();

    $this->get(route('panel.vehiculos.mantenimientos.index'))->assertRedirect(route('login'));
});

it('el responsable solo puede ser un conductor o un ayudante activo', function () {
    $mantenimiento = Mantenimiento::factory()->create();
    $url = route('panel.vehiculos.mantenimientos.horarios.store', $mantenimiento);

    $this->postJson($url, datosDeHorario(['responsable_id' => nuevoResponsable('Supervisor')->id]))
        ->assertStatus(422)->assertJsonValidationErrors(['responsable_id']);

    $this->postJson($url, datosDeHorario(['responsable_id' => nuevoResponsable('Ayudante')->id, 'dia_semana' => 'Martes']))->assertCreated();
    $this->postJson($url, datosDeHorario(['responsable_id' => nuevoResponsable('Conductor')->id, 'dia_semana' => 'Miércoles']))->assertCreated();
});

it('el formulario de horarios ofrece solo conductores y ayudantes con contrato vigente', function () {
    $mantenimiento = Mantenimiento::factory()->create(['fecha_inicio' => '2026-12-01', 'fecha_fin' => '2026-12-31']);
    nuevoResponsable('Conductor')->update(['nombres' => 'Conductor Vigente']);
    nuevoResponsable('Supervisor')->update(['nombres' => 'Supervisor Excluido']);
    nuevoResponsable('Ayudante', ['fecha_termino' => '2026-12-10'])->update(['nombres' => 'Ayudante Vencido']);
    Personal::factory()->create(['activo' => true, 'nombres' => 'Sin Contrato']);

    $this->get(route('panel.vehiculos.mantenimientos.horarios.index', $mantenimiento))
        ->assertSee('Conductor Vigente')
        ->assertSee('(Conductor)', false)
        ->assertDontSee('Supervisor Excluido')
        ->assertDontSee('Ayudante Vencido')
        ->assertDontSee('Sin Contrato');
});

it('el responsable necesita un contrato vigente durante todo el mantenimiento', function () {
    $mantenimiento = Mantenimiento::factory()->create(['fecha_inicio' => '2026-12-01', 'fecha_fin' => '2026-12-31']);
    $url = route('panel.vehiculos.mantenimientos.horarios.store', $mantenimiento);

    $sinContrato = Personal::factory()->create(['activo' => true, 'funcion_id' => Funcion::firstOrCreate(['nombre' => 'Conductor'], ['descripcion' => 'Conductor'])->id]);
    $this->postJson($url, datosDeHorario(['responsable_id' => $sinContrato->id]))->assertStatus(422)->assertJsonValidationErrors(['responsable_id']);

    $vencePronto = nuevoResponsable('Conductor', ['fecha_termino' => '2026-12-15']);
    $this->postJson($url, datosDeHorario(['responsable_id' => $vencePronto->id]))->assertStatus(422)->assertJsonValidationErrors(['responsable_id']);

    $contratoFuturo = nuevoResponsable('Conductor', ['fecha_inicio' => '2026-12-10']);
    $this->postJson($url, datosDeHorario(['responsable_id' => $contratoFuturo->id]))->assertStatus(422)->assertJsonValidationErrors(['responsable_id']);
});

it('el responsable no puede estar de vacaciones en los días que se generan', function () {
    $mantenimiento = Mantenimiento::factory()->create(['fecha_inicio' => '2026-12-01', 'fecha_fin' => '2026-12-31']);
    $url = route('panel.vehiculos.mantenimientos.horarios.store', $mantenimiento);
    $responsable = nuevoResponsable();
    Vacacion::factory()->create([
        'personal_id' => $responsable->id, 'estado' => Vacacion::ESTADO_APROBADO,
        'anio' => 2026, 'fecha_inicio' => '2026-12-14', 'fecha_fin' => '2026-12-14', 'dias_programados' => 1,
    ]);

    $this->postJson($url, datosDeHorario(['responsable_id' => $responsable->id, 'dia_semana' => 'Martes']))->assertCreated();

    $this->postJson($url, datosDeHorario(['responsable_id' => $responsable->id, 'dia_semana' => 'Lunes']))
        ->assertStatus(422)->assertJsonValidationErrors(['responsable_id']);
});

it('el mismo responsable no puede atender dos vehículos distintos a la misma hora', function () {
    $mantenimiento = Mantenimiento::factory()->create();
    $url = route('panel.vehiculos.mantenimientos.horarios.store', $mantenimiento);
    $responsable = nuevoResponsable();

    $this->postJson($url, datosDeHorario(['responsable_id' => $responsable->id, 'hora_inicio' => '08:00', 'hora_fin' => '11:00']))->assertCreated();

    $this->postJson($url, datosDeHorario(['responsable_id' => $responsable->id, 'hora_inicio' => '10:00', 'hora_fin' => '12:00']))
        ->assertStatus(422)->assertJsonValidationErrors(['responsable_id']);

    $this->postJson($url, datosDeHorario(['responsable_id' => $responsable->id, 'hora_inicio' => '11:00', 'hora_fin' => '12:00']))->assertCreated();
    $this->postJson($url, datosDeHorario(['responsable_id' => $responsable->id, 'dia_semana' => 'Miércoles', 'hora_inicio' => '08:00', 'hora_fin' => '11:00']))->assertCreated();
    $this->postJson($url, datosDeHorario(['hora_inicio' => '08:00', 'hora_fin' => '11:00']))->assertCreated();
});

it('al ampliar un mantenimiento se generan los días nuevos de cada horario', function () {
    $mantenimiento = Mantenimiento::factory()->create(['fecha_inicio' => '2026-12-01', 'fecha_fin' => '2026-12-31']);
    $this->postJson(route('panel.vehiculos.mantenimientos.horarios.store', $mantenimiento), datosDeHorario(['dia_semana' => 'Martes']))->assertCreated();
    expect(MantenimientoDia::count())->toBe(5);

    $this->putJson(route('panel.vehiculos.mantenimientos.update', $mantenimiento), [
        'nombre' => $mantenimiento->nombre, 'fecha_inicio' => '2026-12-01', 'fecha_fin' => '2027-01-31',
    ])->assertOk();

    expect(MantenimientoDia::orderBy('fecha')->pluck('fecha')->map->toDateString()->all())
        ->toBe(['2026-12-01', '2026-12-08', '2026-12-15', '2026-12-22', '2026-12-29', '2027-01-05', '2027-01-12', '2027-01-19', '2027-01-26']);
});

it('no se puede ampliar un mantenimiento si el contrato del responsable no cubre las fechas nuevas', function () {
    $mantenimiento = Mantenimiento::factory()->create(['fecha_inicio' => '2026-12-01', 'fecha_fin' => '2026-12-31']);
    $responsable = nuevoResponsable('Conductor', ['fecha_termino' => '2027-01-10']);
    $this->postJson(route('panel.vehiculos.mantenimientos.horarios.store', $mantenimiento), datosDeHorario(['responsable_id' => $responsable->id]))->assertCreated();

    $this->putJson(route('panel.vehiculos.mantenimientos.update', $mantenimiento), [
        'nombre' => $mantenimiento->nombre, 'fecha_inicio' => '2026-12-01', 'fecha_fin' => '2027-01-31',
    ])->assertStatus(422)->assertJsonValidationErrors(['fecha_fin']);

    expect($mantenimiento->fresh()->fecha_fin->toDateString())->toBe('2026-12-31');
});
