<?php

use App\Models\Contrato;
use App\Models\Funcion;
use App\Models\HistorialProgramacion;
use App\Models\MotivoCambio;
use App\Models\Personal;
use App\Models\Programacion;
use App\Models\Turno;
use App\Models\Vacacion;
use App\Models\Vehiculo;
use App\Models\Zona;
use Database\Seeders\FuncionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(FuncionSeeder::class);
    $this->user = Personal::factory()->conAccesoPanelWeb()->create([
        'nombres' => 'Admin',
        'apellido_paterno' => 'Panel',
        'apellido_materno' => 'Test',
    ]);
    $this->actingAs($this->user);
});

function crearTrabajadorAvance06(string $funcion, array $atributos = []): Personal
{
    $persona = Personal::factory()->create(array_merge([
        'funcion_id' => Funcion::where('nombre', $funcion)->value('id'),
        'activo' => true,
    ], $atributos));

    Contrato::factory()->create([
        'personal_id' => $persona->id,
        'tipo' => Contrato::TIPO_PERMANENTE,
        'fecha_inicio' => '2020-01-01',
        'fecha_termino' => null,
        'activo' => true,
    ]);

    return $persona;
}

// -------------------------------------------------------------
// FASE 1: DASHBOARD DE PROGRAMACIONES
// -------------------------------------------------------------

it('muestra el dashboard con sus 4 tarjetas de metricas y listado de atencion', function () {
    $turno = Turno::firstOrCreate(['nombre' => 'Mañana'], ['hora_inicio' => '07:00:00', 'hora_fin' => '15:00:00']);
    $zona = Zona::factory()->create(['estado' => true]);
    $vehiculo = Vehiculo::factory()->create(['estado' => true, 'capacidad_ocupantes' => 3]);
    $conductor = crearTrabajadorAvance06('Conductor');

    // 1. Programacion completada
    Programacion::create([
        'zona_id' => $zona->id,
        'turno_id' => $turno->id,
        'vehiculo_id' => $vehiculo->id,
        'conductor_id' => $conductor->id,
        'dias_semana' => ['Lunes'],
        'fecha_inicio' => '2026-11-01',
        'fecha_termino' => '2026-11-30',
        'estado' => Programacion::ESTADO_FINALIZADA,
    ]);

    // 2. Programacion incompleta y con personal faltante (sin conductor ni ayudantes)
    Programacion::create([
        'zona_id' => $zona->id,
        'turno_id' => $turno->id,
        'vehiculo_id' => $vehiculo->id,
        'conductor_id' => null,
        'dias_semana' => ['Martes'],
        'fecha_inicio' => '2026-11-01',
        'fecha_termino' => '2026-11-30',
        'estado' => Programacion::ESTADO_PENDIENTE,
    ]);

    $response = $this->get(route('panel.dashboard'));

    $response->assertOk();
    $response->assertViewIs('panel.dashboard.Index');
    $response->assertSee('Dashboard de Programaciones');
    $response->assertSee('Total Programaciones');
    $response->assertSee('Completadas');
    $response->assertSee('Incompletas');
    $response->assertSee('Personal Faltante');
    $response->assertSee('Sin Conductor');
});

it('permite consultar el personal disponible para asignar a una programacion incompleta', function () {
    $turno = Turno::firstOrCreate(['nombre' => 'Tarde'], ['hora_inicio' => '15:00:00', 'hora_fin' => '23:00:00']);
    $zona = Zona::factory()->create(['estado' => true]);
    $vehiculo = Vehiculo::factory()->create(['estado' => true, 'capacidad_ocupantes' => 3]);

    $conductorDisponible = crearTrabajadorAvance06('Conductor', ['nombres' => 'Carlos']);
    $ayudanteDisponible = crearTrabajadorAvance06('Ayudante', ['nombres' => 'Pedro']);

    // Conductor de vacaciones aprobadas en esas fechas (no debe salir disponible)
    $conductorConVacaciones = crearTrabajadorAvance06('Conductor', ['nombres' => 'Roberto']);
    Vacacion::factory()->create([
        'personal_id' => $conductorConVacaciones->id,
        'anio' => 2026,
        'fecha_inicio' => '2026-11-01',
        'fecha_fin' => '2026-11-15',
        'dias_programados' => 15,
        'estado' => Vacacion::ESTADO_APROBADO,
    ]);

    $prog = Programacion::create([
        'zona_id' => $zona->id,
        'turno_id' => $turno->id,
        'vehiculo_id' => $vehiculo->id,
        'conductor_id' => null,
        'dias_semana' => ['Lunes'],
        'fecha_inicio' => '2026-11-02',
        'fecha_termino' => '2026-11-09',
        'estado' => Programacion::ESTADO_PENDIENTE,
    ]);

    $response = $this->getJson(route('panel.dashboard.personal-disponible', $prog));

    $response->assertOk();
    $data = $response->json();

    expect($data['programacion']['id'])->toBe($prog->id);
    expect($data['programacion']['falta_conductor'])->toBeTrue();

    $idsConductores = array_column($data['conductores_disponibles'], 'id');
    expect($idsConductores)->toContain($conductorDisponible->id);
    expect($idsConductores)->not->toContain($conductorConVacaciones->id);

    $idsAyudantes = array_column($data['ayudantes_disponibles'], 'id');
    expect($idsAyudantes)->toContain($ayudanteDisponible->id);
});

it('permite asignar personal faltante a una programacion desde el dashboard y genera historial', function () {
    $turno = Turno::firstOrCreate(['nombre' => 'Mañana'], ['hora_inicio' => '07:00:00', 'hora_fin' => '15:00:00']);
    $zona = Zona::factory()->create(['estado' => true]);
    $vehiculo = Vehiculo::factory()->create(['estado' => true, 'capacidad_ocupantes' => 3]);

    $conductor = crearTrabajadorAvance06('Conductor');
    $ayudante1 = crearTrabajadorAvance06('Ayudante');
    $ayudante2 = crearTrabajadorAvance06('Ayudante');

    $prog = Programacion::create([
        'zona_id' => $zona->id,
        'turno_id' => $turno->id,
        'vehiculo_id' => $vehiculo->id,
        'conductor_id' => null,
        'dias_semana' => ['Lunes', 'Miércoles'],
        'fecha_inicio' => '2026-11-02',
        'fecha_termino' => '2026-11-09',
        'estado' => Programacion::ESTADO_PENDIENTE,
    ]);

    $response = $this->postJson(route('panel.dashboard.asignar-personal', $prog), [
        'conductor_id' => $conductor->id,
        'ayudantes' => [$ayudante1->id, $ayudante2->id],
    ]);

    $response->assertOk();
    $response->assertJson(['success' => true]);

    $prog->refresh();
    expect($prog->conductor_id)->toBe($conductor->id);
    expect($prog->ayudantes->pluck('id')->all())->toEqualCanonicalizing([$ayudante1->id, $ayudante2->id]);

    // Verificar que se registró en historial_programaciones
    $historial = HistorialProgramacion::where('programacion_id', $prog->id)->latest('id')->first();
    expect($historial)->not->toBeNull();
    expect($historial->accion)->toBe('modificada');
    expect($historial->cambios)->toHaveKey('Conductor');
});

// -------------------------------------------------------------
// FASE 2: GESTIÓN DE CAMBIOS - MOTIVOS DE CAMBIO
// -------------------------------------------------------------

it('permite listar motivos de cambio via AJAX y HTML', function () {
    MotivoCambio::create(['nombre' => 'Falla mecánica grave', 'descripcion' => 'Avería de motor', 'activo' => true]);
    MotivoCambio::create(['nombre' => 'Descanso médico prolongado', 'descripcion' => 'Reposo certificado', 'activo' => false]);

    // HTML
    $this->get(route('panel.cambios.motivos.index'))
        ->assertOk()
        ->assertSee('Catálogo de Motivos de Cambio')
        ->assertSee('Falla mecánica grave');

    // AJAX
    $responseAjax = $this->getJson(route('panel.cambios.motivos.index'));
    $responseAjax->assertOk();
    $responseAjax->assertJsonFragment(['nombre' => 'Falla mecánica grave']);
});

it('permite registrar, actualizar, alternar estado y eliminar un motivo de cambio', function () {
    // 1. Crear
    $resCrear = $this->postJson(route('panel.cambios.motivos.store'), [
        'nombre' => 'Emergencia Sanitaria',
        'descripcion' => 'Casos de fuerza mayor',
        'activo' => true,
    ]);
    $resCrear->assertCreated();
    $motivoId = $resCrear->json('motivo.id');

    expect(MotivoCambio::where('id', $motivoId)->exists())->toBeTrue();

    // 2. Actualizar
    $resUpdate = $this->putJson(route('panel.cambios.motivos.update', $motivoId), [
        'nombre' => 'Emergencia Sanitaria y Ambiental',
        'descripcion' => 'Actualizado con detalle',
        'activo' => true,
    ]);
    $resUpdate->assertOk();
    expect(MotivoCambio::find($motivoId)->nombre)->toBe('Emergencia Sanitaria y Ambiental');

    // 3. Alternar Estado
    $resToggle = $this->patchJson(route('panel.cambios.motivos.estado', $motivoId));
    $resToggle->assertOk();
    expect(MotivoCambio::find($motivoId)->activo)->toBeFalse();

    // 4. Eliminar
    $resDelete = $this->deleteJson(route('panel.cambios.motivos.destroy', $motivoId));
    $resDelete->assertOk();
    expect(MotivoCambio::where('id', $motivoId)->exists())->toBeFalse();
});

// -------------------------------------------------------------
// FASE 3: HISTORIAL Y CAMBIO MASIVO
// -------------------------------------------------------------

it('permite listar el historial de cambios con filtros y ver su detalle visual', function () {
    $turno = Turno::firstOrCreate(['nombre' => 'Mañana'], ['hora_inicio' => '07:00:00', 'hora_fin' => '15:00:00']);
    $zona = Zona::factory()->create(['estado' => true]);
    $vehiculo = Vehiculo::factory()->create(['estado' => true]);
    $conductor = crearTrabajadorAvance06('Conductor');

    $prog = Programacion::create([
        'zona_id' => $zona->id,
        'turno_id' => $turno->id,
        'vehiculo_id' => $vehiculo->id,
        'conductor_id' => $conductor->id,
        'dias_semana' => ['Lunes'],
        'fecha_inicio' => '2026-11-01',
        'fecha_termino' => '2026-11-30',
        'estado' => Programacion::ESTADO_REPROGRAMADO,
    ]);

    $historial = HistorialProgramacion::create([
        'programacion_id' => $prog->id,
        'usuario_nombre' => 'Supervisor Juan',
        'accion' => 'reprogramada',
        'detalle' => 'Cambio de turno por imprevistos climáticos',
        'cambios' => [
            'Turno' => ['antes' => 'Mañana', 'despues' => 'Tarde'],
        ],
    ]);

    // Listado HTML
    $this->get(route('panel.cambios.historial.index'))
        ->assertOk()
        ->assertSee('Historial de Modificaciones')
        ->assertSee('Cambio de turno por imprevistos climáticos');

    // Detalle AJAX para el modal #modalDetallesCambio
    $resDetalle = $this->getJson(route('panel.cambios.historial.show', $historial));
    $resDetalle->assertOk();
    $data = $resDetalle->json('historial');

    expect($data['usuario'])->toBe('Supervisor Juan');
    expect($data['cambios'][0]['campo'])->toBe('Turno');
    expect($data['cambios'][0]['antes'])->toBe('Mañana');
    expect($data['cambios'][0]['despues'])->toBe('Tarde');
});

it('permite previsualizar y ejecutar un cambio masivo dentro de una transaccion DB', function () {
    $turnoManana = Turno::firstOrCreate(['nombre' => 'Mañana'], ['hora_inicio' => '07:00:00', 'hora_fin' => '15:00:00']);
    $turnoNoche = Turno::firstOrCreate(['nombre' => 'Noche'], ['hora_inicio' => '23:00:00', 'hora_fin' => '07:00:00']);
    $zona = Zona::factory()->create(['estado' => true]);
    $vehiculo = Vehiculo::factory()->create(['estado' => true]);
    $conductor = crearTrabajadorAvance06('Conductor');

    // Crear 2 programaciones en el turno de la mañana
    $prog1 = Programacion::create([
        'zona_id' => $zona->id,
        'turno_id' => $turnoManana->id,
        'vehiculo_id' => $vehiculo->id,
        'conductor_id' => $conductor->id,
        'dias_semana' => ['Lunes'],
        'fecha_inicio' => '2026-11-01',
        'fecha_termino' => '2026-11-15',
        'estado' => Programacion::ESTADO_PENDIENTE,
    ]);

    $prog2 = Programacion::create([
        'zona_id' => $zona->id,
        'turno_id' => $turnoManana->id,
        'vehiculo_id' => $vehiculo->id,
        'conductor_id' => $conductor->id,
        'dias_semana' => ['Miércoles'],
        'fecha_inicio' => '2026-11-05',
        'fecha_termino' => '2026-11-20',
        'estado' => Programacion::ESTADO_PENDIENTE,
    ]);

    MotivoCambio::create(['nombre' => 'Ajuste Operativo', 'activo' => true]);

    $payload = [
        'fecha_inicio' => '2026-11-01',
        'fecha_fin' => '2026-11-18',
        'zona_id' => $zona->id,
        'tipo_cambio' => 'turno',
        'recurso_origen_id' => $turnoManana->id,
        'recurso_destino_id' => $turnoNoche->id,
        'motivo' => 'Ajuste Operativo',
        'descripcion' => 'Reestructuración general de rutas nocturnas',
    ];

    // 1. Previsualizar masivo (para el modal de resumen)
    $resPrev = $this->postJson(route('panel.cambios.previsualizar-masivo'), $payload);
    $resPrev->assertOk();
    $resPrev->assertJson([
        'success' => true,
        'total_afectadas' => 2,
    ]);

    // 2. Confirmar y ejecutar cambio masivo
    $resMasivo = $this->postJson(route('panel.cambios.masivo'), $payload);
    $resMasivo->assertOk();
    $resMasivo->assertJson([
        'success' => true,
        'afectadas' => 2,
    ]);

    // Verificar en BD que ambas programaciones se actualizaron al turno noche y quedaron reprogramadas
    $prog1->refresh();
    $prog2->refresh();
    expect($prog1->turno_id)->toBe($turnoNoche->id);
    expect($prog1->estado)->toBe(Programacion::ESTADO_REPROGRAMADO);
    expect($prog2->turno_id)->toBe($turnoNoche->id);
    expect($prog2->estado)->toBe(Programacion::ESTADO_REPROGRAMADO);

    // Verificar que se generó historial para ambas con la acción cambio_masivo
    expect(HistorialProgramacion::where('programacion_id', $prog1->id)->where('accion', 'cambio_masivo')->exists())->toBeTrue();
    expect(HistorialProgramacion::where('programacion_id', $prog2->id)->where('accion', 'cambio_masivo')->exists())->toBeTrue();
});
