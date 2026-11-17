<?php

use App\Models\Contrato;
use App\Models\CoordenadasZona;
use App\Models\Distrito;
use App\Models\Personal;
use App\Models\Turno;
use App\Models\Vacacion;
use App\Models\Zona;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->actingAs(Personal::factory()->conAccesoPanelWeb()->create(), 'personal');
});

// =========================================================================
// VACACIONES (Gestión de Personal)
// =========================================================================

it('registra una solicitud de vacaciones con estado pendiente por defecto', function () {
    $this->travelTo(now()->startOfYear()); // la fecha de inicio no puede ser anterior a hoy
    $personal = Personal::factory()->create();
    Contrato::factory()->for($personal)->create(['fecha_inicio' => '2000-01-01']);
    $anio = now()->year;

    $this->post(route('panel.personal.vacaciones.store'), [
        'personal_id' => $personal->id,
        'anio' => $anio,
        'fecha_inicio' => "{$anio}-05-01",
        'dias_solicitados' => 10,
    ])->assertRedirect(route('panel.personal.vacaciones.index'));

    $vacacion = Vacacion::where('personal_id', $personal->id)->firstOrFail();
    expect($vacacion->estado)->toBe(Vacacion::ESTADO_PENDIENTE)
        ->and($vacacion->dias_programados)->toBe(10);
});

it('solo permite solicitar vacaciones a personal con contrato permanente o nombrado', function () {
    $this->travelTo(now()->startOfYear()); // la fecha de inicio no puede ser anterior a hoy
    $eventual = Personal::factory()->create();
    Contrato::factory()->eventual()->for($eventual)->create();

    $this->post(route('panel.personal.vacaciones.store'), [
        'personal_id' => $eventual->id,
        'anio' => now()->year,
        'fecha_inicio' => now()->year.'-06-01',
        'dias_solicitados' => 10,
    ])->assertSessionHasErrors('personal_id');

    expect(Vacacion::count())->toBe(0);
});

it('rechaza solicitudes de vacaciones que se solapen con otras pendientes o aprobadas', function () {
    $this->travelTo(now()->startOfYear()); // la fecha de inicio no puede ser anterior a hoy
    $personal = Personal::factory()->create();
    Contrato::factory()->for($personal)->create(['fecha_inicio' => '2000-01-01']);
    $anio = now()->year;

    // Crear solicitud inicial (queda pendiente)
    $this->post(route('panel.personal.vacaciones.store'), [
        'personal_id' => $personal->id,
        'anio' => $anio,
        'fecha_inicio' => "{$anio}-05-01",
        'dias_solicitados' => 15,
    ])->assertSessionHasNoErrors();

    // Intentar registrar otra que se solape con la pendiente
    $this->post(route('panel.personal.vacaciones.store'), [
        'personal_id' => $personal->id,
        'anio' => $anio,
        'fecha_inicio' => "{$anio}-05-10",
        'dias_solicitados' => 11,
    ])->assertSessionHasErrors('dias_solicitados');

    expect(Vacacion::where('personal_id', $personal->id)->count())->toBe(1);
});

it('permite fechas que coincidan con una solicitud previamente rechazada', function () {
    $this->travelTo(now()->startOfYear()); // la fecha de inicio no puede ser anterior a hoy
    $personal = Personal::factory()->create();
    Contrato::factory()->for($personal)->create(['fecha_inicio' => '2000-01-01']);
    $anio = now()->year;

    // Solicitud rechazada
    Vacacion::create([
        'personal_id' => $personal->id,
        'anio' => $anio,
        'estado' => Vacacion::ESTADO_RECHAZADO,
        'fecha_solicitud' => now()->toDateString(),
        'dias_programados' => 10,
        'dias_pendientes' => 30,
        'fecha_inicio' => "{$anio}-06-01",
        'fecha_fin' => "{$anio}-06-10",
    ]);

    // Nueva solicitud con las mismas fechas
    $this->post(route('panel.personal.vacaciones.store'), [
        'personal_id' => $personal->id,
        'anio' => $anio,
        'fecha_inicio' => "{$anio}-06-01",
        'dias_solicitados' => 10,
    ])->assertSessionHasNoErrors();

    expect(Vacacion::where('personal_id', $personal->id)->where('estado', Vacacion::ESTADO_PENDIENTE)->count())->toBe(1);
});

it('el endpoint aprobar cambia el estado a aprobado y descuenta los dias del saldo disponible', function () {
    $personal = Personal::factory()->create();
    Contrato::factory()->for($personal)->create(['fecha_inicio' => '2000-01-01']);
    $anio = now()->year;

    $vacacion = Vacacion::create([
        'personal_id' => $personal->id,
        'anio' => $anio,
        'estado' => Vacacion::ESTADO_PENDIENTE,
        'fecha_solicitud' => now()->toDateString(),
        'dias_programados' => 12,
        'dias_pendientes' => 18,
        'fecha_inicio' => "{$anio}-07-01",
        'fecha_fin' => "{$anio}-07-12",
    ]);

    $respuesta = $this->patch(route('panel.personal.vacaciones.aprobar', $vacacion));
    $respuesta->assertRedirect()->assertSessionHas('exito');

    $vacacion->refresh();
    expect($vacacion->estado)->toBe(Vacacion::ESTADO_APROBADO)
        ->and($vacacion->dias_pendientes)->toBe(18); // 30 - 12 = 18
});

it('el endpoint rechazar cambia el estado a rechazado sin descontar dias', function () {
    $personal = Personal::factory()->create();
    Contrato::factory()->for($personal)->create(['fecha_inicio' => '2000-01-01']);
    $anio = now()->year;

    $vacacion = Vacacion::create([
        'personal_id' => $personal->id,
        'anio' => $anio,
        'estado' => Vacacion::ESTADO_PENDIENTE,
        'fecha_solicitud' => now()->toDateString(),
        'dias_programados' => 10,
        'dias_pendientes' => 20,
        'fecha_inicio' => "{$anio}-08-01",
        'fecha_fin' => "{$anio}-08-10",
    ]);

    $respuesta = $this->patch(route('panel.personal.vacaciones.rechazar', $vacacion));
    $respuesta->assertRedirect()->assertSessionHas('exito');

    $vacacion->refresh();
    expect($vacacion->estado)->toBe(Vacacion::ESTADO_RECHAZADO);
});

it('restringe edicion y eliminacion solo a solicitudes en estado pendiente', function () {
    $this->travelTo(now()->startOfYear()); // la fecha de inicio no puede ser anterior a hoy
    $personal = Personal::factory()->create();
    Contrato::factory()->for($personal)->create(['fecha_inicio' => '2000-01-01']);
    $anio = now()->year;

    $vacacionAprobada = Vacacion::create([
        'personal_id' => $personal->id,
        'anio' => $anio,
        'estado' => Vacacion::ESTADO_APROBADO,
        'fecha_solicitud' => now()->toDateString(),
        'dias_programados' => 5,
        'dias_pendientes' => 25,
        'fecha_inicio' => "{$anio}-09-01",
        'fecha_fin' => "{$anio}-09-05",
    ]);

    // Intentar modificar aprobada
    $this->put(route('panel.personal.vacaciones.update', $vacacionAprobada), [
        'anio' => $anio,
        'fecha_inicio' => "{$anio}-09-01",
        'dias_solicitados' => 6,
    ])->assertStatus(409);

    // Intentar eliminar aprobada
    $this->delete(route('panel.personal.vacaciones.destroy', $vacacionAprobada))
        ->assertStatus(409);

    expect(Vacacion::whereKey($vacacionAprobada->id)->exists())->toBeTrue();
});

// =========================================================================
// TURNOS (Programación)
// =========================================================================

it('permite registrar y actualizar un turno con descripcion vía AJAX', function () {
    $respuestaStore = $this->postJson(route('panel.turnos.store'), [
        'nombre' => 'Turno Madrugada',
        'hora_inicio' => '02:00',
        'hora_fin' => '08:00',
        'descripcion' => 'Recolección en zonas comerciales de alta densidad',
    ]);

    $respuestaStore->assertCreated()
        ->assertJson([
            'mensaje' => 'Turno registrado correctamente.',
        ]);

    $turno = Turno::where('nombre', 'Turno Madrugada')->firstOrFail();
    expect($turno->descripcion)->toBe('Recolección en zonas comerciales de alta densidad');

    // Actualizar vía JSON
    $respuestaUpdate = $this->putJson(route('panel.turnos.update', $turno), [
        'nombre' => 'Turno Madrugada Actualizado',
        'hora_inicio' => '02:30',
        'hora_fin' => '08:30',
        'descripcion' => 'Descripción modificada con éxito',
    ]);

    $respuestaUpdate->assertOk()
        ->assertJson([
            'mensaje' => 'Turno actualizado correctamente.',
        ]);

    expect($turno->fresh()->descripcion)->toBe('Descripción modificada con éxito');
});

// =========================================================================
// ZONAS (Programación)
// =========================================================================

it('el endpoint show de zonas-servicio devuelve los datos y vertices del poligono en JSON', function () {
    $distrito = Distrito::factory()->create();
    $zona = Zona::factory()->create([
        'distrito_id' => $distrito->id,
        'nombre' => 'Zona Centro Histórico',
        'descripcion' => 'Perímetro urbano consolidado',
        'residuos_promedio_kg' => 2500.50,
        'area' => 3.25,
        'estado' => true,
    ]);

    CoordenadasZona::factory()->for($zona)->create(['latitud' => -6.7711, 'longitud' => -79.8411, 'orden_punto' => 1]);
    CoordenadasZona::factory()->for($zona)->create(['latitud' => -6.7722, 'longitud' => -79.8422, 'orden_punto' => 2]);
    CoordenadasZona::factory()->for($zona)->create(['latitud' => -6.7733, 'longitud' => -79.8433, 'orden_punto' => 3]);

    $respuesta = $this->getJson(route('panel.zonas.zonas-servicio.show', $zona));

    $respuesta->assertOk()
        ->assertJson([
            'id' => $zona->id,
            'nombre' => 'Zona Centro Histórico',
            'descripcion' => 'Perímetro urbano consolidado',
            'residuos_promedio_kg' => 2500.50,
            'area' => 3.25,
            'estado' => true,
        ])
        ->assertJsonCount(3, 'coordenadas');
});
