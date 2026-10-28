<?php

use App\Models\Contrato;
use App\Models\Feriado;
use App\Models\Funcion;
use App\Models\GrupoPersonal;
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
        'nombres' => 'Supervisor',
        'apellido_paterno' => 'Prueba',
        'apellido_materno' => 'Test',
    ]);
    $this->actingAs($this->user);
});

function crearPersonalAvance05(string $funcion, array $atributos = []): Personal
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

function crearGrupoParaAvance05(string $nombre = 'Grupo Alpha', array $dias = ['Lunes', 'Miércoles']): GrupoPersonal
{
    $conductor = crearPersonalAvance05('Conductor');
    $ayudante = crearPersonalAvance05('Ayudante');
    $zona = Zona::factory()->create(['estado' => true]);
    $vehiculo = Vehiculo::factory()->create(['estado' => true, 'capacidad_ocupantes' => 3]);
    $turno = Turno::firstOrCreate(['nombre' => 'Mañana'], ['hora_inicio' => '07:00', 'hora_fin' => '15:00']);

    $grupo = GrupoPersonal::create([
        'nombre' => $nombre,
        'turno_id' => $turno->id,
        'zona_id' => $zona->id,
        'vehiculo_id' => $vehiculo->id,
        'conductor_id' => $conductor->id,
        'dias_semana' => $dias,
        'activo' => true,
    ]);

    $grupo->ayudantes()->sync([$ayudante->id]);

    return $grupo;
}

// =========================================================================
// FASE 1: Feriados en rango y Generación Masiva con Inline Edit
// =========================================================================

it('obtiene los feriados activos en un rango de fechas con su resumen', function () {
    Feriado::create([
        'fecha' => '2031-12-08',
        'descripcion' => 'Inmaculada Concepción',
        'activo' => true,
    ]);
    Feriado::create([
        'fecha' => '2031-12-25',
        'descripcion' => 'Navidad',
        'activo' => true,
    ]);
    Feriado::create([
        'fecha' => '2031-11-01',
        'descripcion' => 'Todos los Santos (Fuera de rango)',
        'activo' => true,
    ]);
    Feriado::create([
        'fecha' => '2031-12-15',
        'descripcion' => 'Feriado Inactivo',
        'activo' => false,
    ]);

    $response = $this->getJson(route('panel.programaciones.feriados-rango', [
        'fecha_inicio' => '2031-12-01',
        'fecha_termino' => '2031-12-31',
    ]));

    $response->assertOk()
        ->assertJsonCount(2, 'feriados')
        ->assertJsonFragment(['descripcion' => 'Inmaculada Concepción'])
        ->assertJsonFragment(['descripcion' => 'Navidad'])
        ->assertJsonMissing(['descripcion' => 'Todos los Santos (Fuera de rango)'])
        ->assertJsonMissing(['descripcion' => 'Feriado Inactivo']);

    expect($response->json('resumen'))->toContain('Inmaculada Concepción')
        ->and($response->json('resumen'))->toContain('Navidad');
});

it('valida disponibilidad masiva respetando la edicion en linea de conductor y ayudantes', function () {
    $grupo = crearGrupoParaAvance05('Grupo Beta', ['Lunes']);
    $nuevoConductor = crearPersonalAvance05('Conductor');
    $nuevoAyudante1 = crearPersonalAvance05('Ayudante');
    $nuevoAyudante2 = crearPersonalAvance05('Ayudante');

    $response = $this->postJson(route('panel.programaciones.validar-masiva'), [
        'fecha_inicio' => '2031-09-01',
        'fecha_termino' => '2031-09-30',
        'grupo_ids' => [$grupo->id],
        'grupos' => [
            $grupo->id => [
                'conductor_id' => $nuevoConductor->id,
                'ayudante_1_id' => $nuevoAyudante1->id,
                'ayudante_2_id' => $nuevoAyudante2->id,
            ],
        ],
    ]);

    $response->assertOk()
        ->assertJson([
            'valido' => true,
            'total_grupos' => 1,
            'conflictos' => [],
        ]);
});

it('detecta conflictos y sugiere reemplazos para el personal editado en linea', function () {
    $grupo = crearGrupoParaAvance05('Grupo Conflicto', ['Lunes']);
    $conductorConVacaciones = crearPersonalAvance05('Conductor');

    // 01/09/2031 es lunes
    Vacacion::factory()->create([
        'personal_id' => $conductorConVacaciones->id,
        'anio' => 2031,
        'fecha_inicio' => '2031-09-01',
        'fecha_fin' => '2031-09-01',
        'estado' => Vacacion::ESTADO_APROBADO,
    ]);

    // Crear otro conductor disponible para que aparezca como candidato de reemplazo
    crearPersonalAvance05('Conductor');

    $response = $this->postJson(route('panel.programaciones.validar-masiva'), [
        'fecha_inicio' => '2031-09-01',
        'fecha_termino' => '2031-09-30',
        'grupos' => [
            $grupo->id => [
                'conductor_id' => $conductorConVacaciones->id,
            ],
        ],
    ]);

    $response->assertOk()
        ->assertJson(['valido' => false]);

    $errores = $response->json('errores');
    expect($errores)->not->toBeEmpty();
    expect(collect($errores)->some(fn ($e) => str_contains($e, 'vacaciones')))->toBeTrue();

    $sugerencias = $response->json('sugerencias');
    expect($sugerencias)->not->toBeEmpty()
        ->and($sugerencias[0]['rol'])->toBe('conductor')
        ->and($sugerencias[0]['por_id'])->not->toBeNull();
});

it('crea programaciones masivas con el personal editado en linea', function () {
    $grupo = crearGrupoParaAvance05('Grupo Generar', ['Lunes']);
    $conductorReemplazo = crearPersonalAvance05('Conductor');
    $ayudanteReemplazo = crearPersonalAvance05('Ayudante');

    $response = $this->postJson(route('panel.programaciones.generacion-masiva'), [
        'fecha_inicio' => '2031-10-01',
        'fecha_termino' => '2031-10-31',
        'grupos' => [
            $grupo->id => [
                'conductor_id' => $conductorReemplazo->id,
                'ayudante_1_id' => $ayudanteReemplazo->id,
            ],
        ],
    ]);

    $response->assertOk()
        ->assertJson([
            'success' => true,
            'total_creadas' => 1,
        ]);

    $programacion = Programacion::where('grupo_personal_id', $grupo->id)
        ->where('fecha_inicio', '2031-10-01')
        ->first();

    expect($programacion)->not->toBeNull()
        ->and($programacion->conductor_id)->toBe($conductorReemplazo->id)
        ->and($programacion->ayudantes->pluck('id')->all())->toBe([$ayudanteReemplazo->id]);
});

// =========================================================================
// FASE 2: Cesta de Cambios (Modificar Programación)
// =========================================================================

it('aplica cesta de cambios registrando motivo y cambiando estado a reprogramado', function () {
    $grupo = crearGrupoParaAvance05('Grupo Original', ['Lunes']);
    $programacion = Programacion::create([
        'grupo_personal_id' => $grupo->id,
        'zona_id' => $grupo->zona_id,
        'turno_id' => $grupo->turno_id,
        'vehiculo_id' => $grupo->vehiculo_id,
        'conductor_id' => $grupo->conductor_id,
        'dias_semana' => ['Lunes'],
        'fecha_inicio' => '2031-11-01',
        'fecha_termino' => '2031-11-30',
        'estado' => Programacion::ESTADO_PENDIENTE,
    ]);
    $programacion->ayudantes()->sync($grupo->ayudantes->pluck('id'));

    $nuevoTurno = Turno::firstOrCreate(['nombre' => 'Noche'], ['hora_inicio' => '23:00', 'hora_fin' => '07:00']);
    $nuevoVehiculo = Vehiculo::factory()->create(['estado' => true, 'capacidad_ocupantes' => 3]);
    $nuevoConductor = crearPersonalAvance05('Conductor');

    $cambios = [
        [
            'tipo' => 'turno',
            'id' => $nuevoTurno->id,
            'motivo_predefinido' => 'Ajuste Operativo',
            'motivo_texto' => 'Cambio de horario por mantenimiento nocturno',
        ],
        [
            'tipo' => 'vehiculo',
            'id' => $nuevoVehiculo->id,
            'motivo_predefinido' => 'Mantenimiento Mecánico',
            'motivo_texto' => 'Vehículo anterior en taller',
        ],
        [
            'tipo' => 'conductor',
            'id' => $nuevoConductor->id,
            'motivo_predefinido' => 'Descanso Médico',
            'motivo_texto' => 'Licencia médica del conductor titular',
        ],
    ];

    $response = $this->postJson(route('panel.programaciones.modificar-cesta', $programacion), [
        'cambios' => $cambios,
    ]);

    $response->assertOk()
        ->assertJson([
            'success' => true,
            'estado' => Programacion::ESTADO_REPROGRAMADO,
        ]);

    $programacion->refresh();
    expect($programacion->turno_id)->toBe($nuevoTurno->id)
        ->and($programacion->vehiculo_id)->toBe($nuevoVehiculo->id)
        ->and($programacion->conductor_id)->toBe($nuevoConductor->id)
        ->and($programacion->estado)->toBe(Programacion::ESTADO_REPROGRAMADO);

    // Verificar que se guardó en historial_programaciones
    $historial = $programacion->historial()->latest('id')->first();
    expect($historial)->not->toBeNull()
        ->and($historial->accion)->toBe('modificada')
        ->and($historial->cambios)->toHaveKey('Turno')
        ->and($historial->cambios)->toHaveKey('Vehículo')
        ->and($historial->cambios)->toHaveKey('Conductor')
        ->and($historial->cambios['Turno']['motivo'])->toContain('Ajuste Operativo')
        ->and($historial->cambios['Vehículo']['motivo'])->toContain('Mantenimiento Mecánico')
        ->and($historial->cambios['Conductor']['motivo'])->toContain('Descanso Médico');
});

// =========================================================================
// FASE 3: Detalle con Personal Asignado e Historial de Cambios
// =========================================================================

it('retorna JSON con personal asignado e historial formateado para el modal de detalle', function () {
    $grupo = crearGrupoParaAvance05('Grupo Detalle', ['Lunes']);
    $programacion = Programacion::create([
        'grupo_personal_id' => $grupo->id,
        'zona_id' => $grupo->zona_id,
        'turno_id' => $grupo->turno_id,
        'vehiculo_id' => $grupo->vehiculo_id,
        'conductor_id' => $grupo->conductor_id,
        'dias_semana' => ['Lunes'],
        'fecha_inicio' => '2031-11-01',
        'fecha_termino' => '2031-11-30',
        'estado' => Programacion::ESTADO_PENDIENTE,
    ]);
    $programacion->ayudantes()->sync($grupo->ayudantes->pluck('id'));

    // Realizar un cambio con la cesta para tener historial
    $nuevoVehiculo = Vehiculo::factory()->create(['estado' => true, 'capacidad_ocupantes' => 3]);
    $this->postJson(route('panel.programaciones.modificar-cesta', $programacion), [
        'cambios' => [
            [
                'tipo' => 'vehiculo',
                'id' => $nuevoVehiculo->id,
                'motivo_predefinido' => 'Mantenimiento Mecánico',
                'motivo_texto' => 'Falla en frenos',
            ],
        ],
    ])->assertOk();

    // Consultar el detalle en formato JSON
    $response = $this->getJson(route('panel.programaciones.show', $programacion));

    $response->assertOk()
        ->assertJsonStructure([
            'programacion' => ['id', 'estado'],
            'personal' => [
                'conductor' => ['id', 'nombre_completo', 'dni'],
                'ayudantes' => [
                    '*' => ['id', 'nombre_completo', 'dni'],
                ],
            ],
            'historial' => [
                '*' => ['fecha', 'tipo', 'anterior', 'nuevo', 'motivo', 'usuario'],
            ],
        ]);

    $historial = $response->json('historial');
    expect($historial)->not->toBeEmpty();
    $cambioVehiculo = collect($historial)->firstWhere('tipo', 'Vehículo');
    expect($cambioVehiculo)->not->toBeNull()
        ->and($cambioVehiculo['motivo'])->toContain('Mantenimiento Mecánico');
});
