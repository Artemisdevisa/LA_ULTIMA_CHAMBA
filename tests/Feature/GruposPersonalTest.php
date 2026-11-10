<?php

use App\Models\Contrato;
use App\Models\Funcion;
use App\Models\GrupoPersonal;
use App\Models\Personal;
use App\Models\Turno;
use App\Models\Vehiculo;
use App\Models\Zona;
use Database\Seeders\FuncionSeeder;
use Database\Seeders\MotivoCambioSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(FuncionSeeder::class);
    $this->seed(MotivoCambioSeeder::class);
    $this->actingAs(Personal::factory()->conAccesoPanelWeb()->create());
});

function personaDeGrupo(string $funcion, array $atributos = [], bool $conContrato = true): Personal
{
    $persona = Personal::factory()->create(array_merge([
        'funcion_id' => Funcion::where('nombre', $funcion)->value('id'),
        'activo' => true,
    ], $atributos));

    if ($conContrato) {
        Contrato::factory()->create([
            'personal_id' => $persona->id,
            'tipo' => Contrato::TIPO_PERMANENTE,
            'fecha_inicio' => '2020-01-01',
            'fecha_termino' => null,
            'activo' => true,
        ]);
    }

    return $persona;
}

/**
 * Datos válidos para registrar un grupo, sobreescribibles.
 *
 * @return array<string, mixed>
 */
function datosDeGrupo(array $sobrescribir = []): array
{
    return array_merge([
        'nombre' => 'Grupo Norte - Mañana',
        'turno_id' => Turno::firstOrCreate(['nombre' => 'Mañana'], ['hora_inicio' => '07:00', 'hora_fin' => '15:00'])->id,
        'zona_id' => Zona::factory()->create(['estado' => true])->id,
        'vehiculo_id' => Vehiculo::factory()->create(['estado' => true, 'capacidad_ocupantes' => 3])->id,
        'conductor_id' => personaDeGrupo('Conductor')->id,
        'ayudantes' => [personaDeGrupo('Ayudante')->id],
        'dias_semana' => ['Lunes', 'Miércoles'],
    ], $sobrescribir);
}

it('muestra el listado de grupos con sus datos', function () {
    $grupo = GrupoPersonal::factory()->create(['nombre' => 'Grupo Visible']);

    $this->get(route('panel.grupos-personal.index'))->assertOk()->assertSee('tablaGrupos');

    $this->getJson(route('panel.grupos-personal.index'))
        ->assertOk()
        ->assertJsonPath('data.0.nombre', 'Grupo Visible')
        ->assertJsonPath('data.0.vehiculo', $grupo->vehiculo->placa)
        ->assertJsonPath('data.0.conductor', $grupo->conductor->nombre_legible)
        ->assertJsonPath('data.0.ayudantes_nombres.0', $grupo->ayudantes->first()->nombre_legible)
        ->assertJsonStructure(['data' => [['actualizar_url', 'eliminar_url', 'estado_url', 'historial_url', 'creado' => ['mostrar', 'ordenar']]]]);
});

it('muestra la pantalla aunque no haya grupos', function () {
    $this->get(route('panel.grupos-personal.index'))->assertOk()->assertSee('tablaGrupos');
    $this->getJson(route('panel.grupos-personal.index'))->assertOk()->assertJsonCount(0, 'data');
});

it('la tabla trae todos los grupos (la búsqueda por nombre, zona, placa o conductor se hace en el navegador)', function () {
    GrupoPersonal::factory()->create(['nombre' => 'Grupo Alfa']);
    GrupoPersonal::factory()->create(['nombre' => 'Grupo Beta']);

    $respuesta = $this->getJson(route('panel.grupos-personal.index'))->assertOk()->assertJsonCount(2, 'data');

    expect(collect($respuesta->json('data'))->pluck('nombre')->all())->toContain('Grupo Alfa', 'Grupo Beta')
        ->and($respuesta->json('data.0'))->toHaveKeys(['zona', 'vehiculo', 'conductor']);
});

it('ofrece el acceso a grupos desde la pantalla de programación', function () {
    $this->get(route('panel.programaciones.index'))
        ->assertOk()
        ->assertSee('Grupos de Personal')
        ->assertSee(route('panel.grupos-personal.index'));
});

it('registra un grupo con sus ayudantes y días', function () {
    $datos = datosDeGrupo(['ayudantes' => [personaDeGrupo('Ayudante')->id, personaDeGrupo('Ayudante')->id]]);

    $this->post(route('panel.grupos-personal.store'), $datos)
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('panel.grupos-personal.index'));

    $grupo = GrupoPersonal::firstOrFail();

    expect($grupo->nombre)->toBe('Grupo Norte - Mañana')
        ->and($grupo->dias_semana)->toBe(['Lunes', 'Miércoles'])
        ->and($grupo->ayudantes)->toHaveCount(2)
        ->and($grupo->conductor_id)->toBe($datos['conductor_id']);
});

it('valida los campos obligatorios', function (string $campo) {
    $datos = datosDeGrupo();
    unset($datos[$campo]);

    $this->post(route('panel.grupos-personal.store'), $datos)->assertSessionHasErrors($campo);

    expect(GrupoPersonal::count())->toBe(0);
})->with(['nombre', 'turno_id', 'zona_id', 'vehiculo_id', 'conductor_id', 'ayudantes', 'dias_semana']);

it('rechaza un nombre repetido', function () {
    GrupoPersonal::factory()->create(['nombre' => 'Grupo Norte - Mañana']);

    $this->post(route('panel.grupos-personal.store'), datosDeGrupo())->assertSessionHasErrors('nombre');
});

it('rechaza días inválidos o repetidos', function (array $dias) {
    $this->post(route('panel.grupos-personal.store'), datosDeGrupo(['dias_semana' => $dias]))
        ->assertSessionHasErrors('dias_semana.0');
})->with(['texto libre' => [['xyz']], 'repetido' => [['Lunes', 'Lunes']], 'sin tilde' => [['Miercoles']]]);

it('rechaza ayudantes repetidos', function () {
    $ayudante = personaDeGrupo('Ayudante');

    $this->post(route('panel.grupos-personal.store'), datosDeGrupo(['ayudantes' => [$ayudante->id, $ayudante->id]]))
        ->assertSessionHasErrors('ayudantes.0');
});

it('exige que el conductor tenga la función Conductor', function () {
    $this->post(route('panel.grupos-personal.store'), datosDeGrupo(['conductor_id' => personaDeGrupo('Ayudante')->id]))
        ->assertSessionHasErrors('conductor_id');
});

it('exige que los ayudantes tengan la función Ayudante', function () {
    $this->post(route('panel.grupos-personal.store'), datosDeGrupo(['ayudantes' => [personaDeGrupo('Conductor')->id]]))
        ->assertSessionHasErrors('ayudantes');
});

it('rechaza al conductor como ayudante de su propio grupo', function () {
    $conductor = personaDeGrupo('Conductor');

    $this->post(route('panel.grupos-personal.store'), datosDeGrupo(['conductor_id' => $conductor->id, 'ayudantes' => [$conductor->id]]))
        ->assertSessionHasErrors('ayudantes');
});

it('rechaza personal inactivo', function () {
    $this->post(route('panel.grupos-personal.store'), datosDeGrupo(['conductor_id' => personaDeGrupo('Conductor', ['activo' => false])->id]))
        ->assertSessionHasErrors('conductor_id');

    $this->post(route('panel.grupos-personal.store'), datosDeGrupo(['ayudantes' => [personaDeGrupo('Ayudante', ['activo' => false])->id]]))
        ->assertSessionHasErrors('ayudantes');
});

it('rechaza un vehículo inactivo y una zona inactiva', function () {
    $this->post(route('panel.grupos-personal.store'), datosDeGrupo(['vehiculo_id' => Vehiculo::factory()->create(['estado' => false])->id]))
        ->assertSessionHasErrors('vehiculo_id');

    $this->post(route('panel.grupos-personal.store'), datosDeGrupo(['zona_id' => Zona::factory()->create(['estado' => false])->id]))
        ->assertSessionHasErrors('zona_id');
});

it('rechaza más personas que la capacidad del vehículo', function () {
    $pequeno = Vehiculo::factory()->create(['estado' => true, 'capacidad_ocupantes' => 2]);

    $this->post(route('panel.grupos-personal.store'), datosDeGrupo([
        'vehiculo_id' => $pequeno->id,
        'ayudantes' => [personaDeGrupo('Ayudante')->id, personaDeGrupo('Ayudante')->id],
    ]))->assertSessionHasErrors('ayudantes');
});

it('acepta personal justo en la capacidad del vehículo', function () {
    $pequeno = Vehiculo::factory()->create(['estado' => true, 'capacidad_ocupantes' => 2]);

    $this->post(route('panel.grupos-personal.store'), datosDeGrupo(['vehiculo_id' => $pequeno->id]))
        ->assertSessionHasNoErrors();
});

it('actualiza un grupo y reemplaza sus ayudantes', function () {
    $grupo = GrupoPersonal::factory()->create(['nombre' => 'Original']);
    $nuevoAyudante = personaDeGrupo('Ayudante');

    $this->put(route('panel.grupos-personal.update', $grupo), datosDeGrupo([
        'nombre' => 'Editado',
        'ayudantes' => [$nuevoAyudante->id],
        'dias_semana' => ['Sábado'],
        'motivo' => 'Ajuste Operativo',
    ]))->assertSessionHasNoErrors();

    $grupo->refresh();

    expect($grupo->nombre)->toBe('Editado')
        ->and($grupo->dias_semana)->toBe(['Sábado'])
        ->and($grupo->ayudantes->pluck('id')->all())->toBe([$nuevoAyudante->id]);
});

it('permite editar un grupo conservando su propio nombre', function () {
    $grupo = GrupoPersonal::factory()->create(['nombre' => 'Mismo Nombre']);

    $this->put(route('panel.grupos-personal.update', $grupo), datosDeGrupo(['nombre' => 'Mismo Nombre', 'motivo' => 'Ajuste Operativo']))
        ->assertSessionHasNoErrors();
});

it('al editar tolera los recursos del grupo que se desactivaron después', function () {
    $grupo = GrupoPersonal::factory()->create();
    $grupo->vehiculo->update(['estado' => false]);
    $grupo->conductor->update(['activo' => false]);
    $grupo->zona->update(['estado' => false]);

    $this->put(route('panel.grupos-personal.update', $grupo), [
        'nombre' => 'Sigue igual',
        'turno_id' => $grupo->turno_id,
        'zona_id' => $grupo->zona_id,
        'vehiculo_id' => $grupo->vehiculo_id,
        'conductor_id' => $grupo->conductor_id,
        'ayudantes' => $grupo->ayudantes->pluck('id')->all(),
        'dias_semana' => ['Lunes'],
        'motivo' => 'Ajuste Operativo',
    ])->assertSessionHasNoErrors();

    expect($grupo->refresh()->nombre)->toBe('Sigue igual');
});

it('elimina un grupo junto con su lista de ayudantes', function () {
    $grupo = GrupoPersonal::factory()->create();

    $this->delete(route('panel.grupos-personal.destroy', $grupo))->assertSessionHasNoErrors();

    $this->assertModelMissing($grupo);
    $this->assertDatabaseEmpty('ayudante_grupo_personal');
});

it('manda al conductor y a cada ayudante por separado, con su cantidad y sin la coma de "Apellidos, Nombres"', function () {
    $grupo = GrupoPersonal::factory()->create();
    $grupo->ayudantes()->attach(personaDeGrupo('Ayudante', ['nombres' => 'Rosa Elena', 'apellido_paterno' => 'Flores', 'apellido_materno' => 'Ramírez'])->id);
    $grupo->conductor->update(['nombres' => 'Segundo Manuel', 'apellido_paterno' => 'Huamán', 'apellido_materno' => 'Fernández']);

    $fila = $this->getJson(route('panel.grupos-personal.index'))->assertOk()->json('data.0');

    expect($fila['ayudantes_nombres'])->toHaveCount(2)->toContain('Rosa Elena Flores Ramírez')
        ->and($fila['conductor'])->toBe('Segundo Manuel Huamán Fernández');
});

it('la pantalla usa el singular cuando el grupo tiene un solo ayudante', function () {
    GrupoPersonal::factory()->create();

    $this->getJson(route('panel.grupos-personal.index'))->assertOk()->assertJsonCount(1, 'data.0.ayudantes_nombres');
    $this->get(route('panel.grupos-personal.index'))->assertOk()->assertSee("'ayudante' : 'ayudantes'", false);
});

it('arma el nombre legible sin coma y aguanta apellidos vacíos', function () {
    $completo = new Personal(['nombres' => 'Rosa Elena', 'apellido_paterno' => 'Flores', 'apellido_materno' => 'Ramírez']);
    $sinMaterno = new Personal(['nombres' => 'Juan', 'apellido_paterno' => 'Quispe', 'apellido_materno' => '']);

    expect($completo->nombre_legible)->toBe('Rosa Elena Flores Ramírez')
        ->and($sinMaterno->nombre_legible)->toBe('Juan Quispe');
});

// Disponibilidad según turno y días -------------------------------------------------

/**
 * Pide al servidor el personal disponible para un turno y unos días, como lo hace el formulario.
 *
 * @param  array<int, string>  $dias
 */
function consultarDisponibles(int $turnoId, array $dias, ?int $grupoId = null)
{
    return test()->getJson(route('panel.grupos-personal.disponibles', array_filter([
        'turno_id' => $turnoId,
        'dias' => $dias,
        'grupo_id' => $grupoId,
    ])));
}

/**
 * @return array<int, int> ids de personal de una de las listas de la respuesta
 */
function idsDe($respuesta, string $lista): array
{
    return collect($respuesta->json($lista))->pluck('id')->all();
}

it('ofrece solo conductores y ayudantes activos con contrato vigente', function () {
    $turno = Turno::firstOrCreate(['nombre' => 'Mañana'], ['hora_inicio' => '07:00', 'hora_fin' => '15:00']);
    $conductor = personaDeGrupo('Conductor');
    $ayudante = personaDeGrupo('Ayudante');
    personaDeGrupo('Conductor', conContrato: false);
    personaDeGrupo('Ayudante', ['activo' => false]);

    $respuesta = consultarDisponibles($turno->id, ['Lunes'])->assertOk();

    expect(idsDe($respuesta, 'conductores'))->toBe([$conductor->id])
        ->and(idsDe($respuesta, 'ayudantes'))->toBe([$ayudante->id]);
});

it('no ofrece como conductor a un ayudante ni al revés', function () {
    $turno = Turno::firstOrCreate(['nombre' => 'Mañana'], ['hora_inicio' => '07:00', 'hora_fin' => '15:00']);
    $ayudante = personaDeGrupo('Ayudante');
    $conductor = personaDeGrupo('Conductor');

    $respuesta = consultarDisponibles($turno->id, ['Lunes']);

    expect(idsDe($respuesta, 'conductores'))->not->toContain($ayudante->id)
        ->and(idsDe($respuesta, 'ayudantes'))->not->toContain($conductor->id);
});

it('oculta al personal que ya está en otro grupo del mismo turno con algún día en común', function () {
    $grupo = GrupoPersonal::factory()->create(['nombre' => 'Grupo Ocupado', 'dias_semana' => ['Lunes', 'Martes']]);
    $libre = personaDeGrupo('Conductor');

    foreach ([['Martes'], ['Lunes', 'Miércoles']] as $dias) {
        $respuesta = consultarDisponibles($grupo->turno_id, $dias);

        expect(idsDe($respuesta, 'conductores'))->toBe([$libre->id])
            ->and(idsDe($respuesta, 'ayudantes'))->not->toContain($grupo->ayudantes->first()->id);
    }
});

it('el personal de otro grupo sí está disponible si el turno o los días no coinciden', function () {
    $grupo = GrupoPersonal::factory()->create(['dias_semana' => ['Lunes', 'Martes']]);
    $otroTurno = Turno::create(['nombre' => 'Tarde', 'hora_inicio' => '15:00', 'hora_fin' => '23:00']);

    expect(idsDe(consultarDisponibles($grupo->turno_id, ['Jueves', 'Viernes']), 'conductores'))->toContain($grupo->conductor_id)
        ->and(idsDe(consultarDisponibles($otroTurno->id, ['Lunes']), 'conductores'))->toContain($grupo->conductor_id);
});

it('al editar un grupo, su propio personal sigue disponible y no choca consigo mismo', function () {
    $grupo = GrupoPersonal::factory()->create(['dias_semana' => ['Lunes']]);
    $ayudante = $grupo->ayudantes->first();

    $respuesta = consultarDisponibles($grupo->turno_id, ['Lunes'], $grupo->id);

    expect(idsDe($respuesta, 'conductores'))->toContain($grupo->conductor_id)
        ->and(idsDe($respuesta, 'ayudantes'))->toContain($ayudante->id);

    // y al crear otro grupo no aparecen
    expect(idsDe(consultarDisponibles($grupo->turno_id, ['Lunes']), 'conductores'))->not->toContain($grupo->conductor_id);
});

it('al editar mantiene a quien ya era del grupo aunque haya perdido el contrato', function () {
    $grupo = GrupoPersonal::factory()->create(['dias_semana' => ['Lunes']]);
    $grupo->conductor->contratos()->update(['activo' => false]);

    expect(idsDe(consultarDisponibles($grupo->turno_id, ['Lunes'], $grupo->id), 'conductores'))->toContain($grupo->conductor_id);
});

it('exige turno y al menos un día válido para consultar la disponibilidad', function () {
    $turno = Turno::firstOrCreate(['nombre' => 'Mañana'], ['hora_inicio' => '07:00', 'hora_fin' => '15:00']);

    $this->getJson(route('panel.grupos-personal.disponibles'))->assertStatus(422);
    $this->getJson(route('panel.grupos-personal.disponibles', ['turno_id' => $turno->id]))->assertStatus(422);
    $this->getJson(route('panel.grupos-personal.disponibles', ['turno_id' => $turno->id, 'dias' => ['Nada']]))->assertStatus(422);
    $this->getJson(route('panel.grupos-personal.disponibles', ['turno_id' => 999, 'dias' => ['Lunes']]))->assertStatus(422);
});

it('al guardar rechaza personal que ya está en otro grupo del mismo turno y días en común', function () {
    $otro = GrupoPersonal::factory()->create(['nombre' => 'Grupo Norte', 'dias_semana' => ['Lunes', 'Martes']]);

    $this->post(route('panel.grupos-personal.store'), datosDeGrupo([
        'turno_id' => $otro->turno_id,
        'dias_semana' => ['Martes', 'Jueves'],
        'conductor_id' => $otro->conductor_id,
    ]))->assertSessionHasErrors('conductor_id');

    expect(session('errors')->first('conductor_id'))->toContain('ya está en el grupo «Grupo Norte»');

    $this->post(route('panel.grupos-personal.store'), datosDeGrupo([
        'nombre' => 'Otro Grupo',
        'turno_id' => $otro->turno_id,
        'dias_semana' => ['Lunes'],
        'ayudantes' => [$otro->ayudantes->first()->id],
    ]))->assertSessionHasErrors('ayudantes');
});

it('al guardar permite al mismo personal en grupos de otros días u otro turno', function () {
    $otro = GrupoPersonal::factory()->create(['dias_semana' => ['Lunes', 'Martes']]);

    $this->post(route('panel.grupos-personal.store'), datosDeGrupo([
        'nombre' => 'Otros días',
        'turno_id' => $otro->turno_id,
        'dias_semana' => ['Jueves', 'Viernes'],
        'conductor_id' => $otro->conductor_id,
    ]))->assertSessionHasNoErrors();
});

it('al guardar rechaza personal sin contrato vigente', function () {
    $this->post(route('panel.grupos-personal.store'), datosDeGrupo(['conductor_id' => personaDeGrupo('Conductor', conContrato: false)->id]))
        ->assertSessionHasErrors('conductor_id');

    expect(session('errors')->first('conductor_id'))->toContain('no tiene contrato vigente');
});

it('al editar no se vuelve a exigir contrato a quien ya era del grupo', function () {
    $grupo = GrupoPersonal::factory()->create(['dias_semana' => ['Lunes']]);
    $grupo->conductor->contratos()->update(['activo' => false]);

    $this->put(route('panel.grupos-personal.update', $grupo), [
        'nombre' => 'Sigue igual',
        'turno_id' => $grupo->turno_id,
        'zona_id' => $grupo->zona_id,
        'vehiculo_id' => $grupo->vehiculo_id,
        'conductor_id' => $grupo->conductor_id,
        'ayudantes' => $grupo->ayudantes->pluck('id')->all(),
        'dias_semana' => ['Lunes'],
        'motivo' => 'Ajuste Operativo',
    ])->assertSessionHasNoErrors();
});

// Formulario ----------------------------------------------------------------------

it('el formulario pide primero los días y después el personal, y muestra la capacidad del vehículo', function () {
    Vehiculo::factory()->create(['estado' => true, 'capacidad_ocupantes' => 3]);

    $this->get(route('panel.grupos-personal.index'))
        ->assertOk()
        ->assertSeeInOrder(['id="vehiculo_id"', 'capacidadVehiculo', 'Días de trabajo', 'avisoPersonal', 'zonaConductor', 'zonaAyudantes'], false)
        ->assertSee('(Capacidad: ', false)
        ->assertSee('grupos-personal\\/disponibles', false)
        ->assertSee('Elige el turno y al menos un día para ver el personal disponible.');
});

// Estado del grupo y fecha de creación -----------------------------------------------

it('un grupo nuevo nace activo y la lista muestra su estado y su fecha de creación', function () {
    $this->post(route('panel.grupos-personal.store'), datosDeGrupo())->assertSessionHasNoErrors();

    $grupo = GrupoPersonal::firstOrFail();

    expect($grupo->activo)->toBeTrue();

    $this->get(route('panel.grupos-personal.index'))->assertOk()->assertSee('Estado')->assertSee('Creado');

    $this->getJson(route('panel.grupos-personal.index'))
        ->assertOk()
        ->assertJsonPath('data.0.estado', true)
        ->assertJsonPath('data.0.creado.mostrar', $grupo->created_at->format('d/m/Y').' '.$grupo->created_at->format('H:i'));
});

it('guarda, actualiza, cambia el estado y elimina grupos por JSON, y devuelve los errores como JSON', function () {
    $this->postJson(route('panel.grupos-personal.store'), datosDeGrupo())->assertCreated()->assertJsonStructure(['message']);
    $this->postJson(route('panel.grupos-personal.store'), ['nombre' => 'x'])->assertUnprocessable()->assertJsonValidationErrors(['turno_id', 'conductor_id']);

    $grupo = GrupoPersonal::firstOrFail();

    $this->putJson(route('panel.grupos-personal.update', $grupo), datosDeGrupo(['nombre' => 'Renombrado']))
        ->assertUnprocessable()->assertJsonValidationErrors('motivo');
    $this->putJson(route('panel.grupos-personal.update', $grupo), datosDeGrupo(['nombre' => 'Renombrado', 'motivo' => 'Ajuste Operativo']))->assertOk();

    $this->patchJson(route('panel.grupos-personal.estado', $grupo))->assertOk()->assertJson(['activo' => false])->assertJsonStructure(['message']);
    $this->deleteJson(route('panel.grupos-personal.destroy', $grupo))->assertOk()->assertJsonStructure(['message']);
    $this->assertModelMissing($grupo);
});

it('alterna el estado del grupo', function () {
    $grupo = GrupoPersonal::factory()->create();

    $this->patchJson(route('panel.grupos-personal.estado', $grupo))->assertOk()->assertJson(['activo' => false]);
    $this->patchJson(route('panel.grupos-personal.estado', $grupo))->assertOk()->assertJson(['activo' => true]);
});

it('un grupo inactivo no ocupa a su personal: otro grupo puede usarlo en el mismo turno y días', function () {
    $inactivo = GrupoPersonal::factory()->create(['dias_semana' => ['Lunes', 'Martes'], 'activo' => false]);

    expect(idsDe(consultarDisponibles($inactivo->turno_id, ['Lunes']), 'conductores'))->toContain($inactivo->conductor_id);

    $this->post(route('panel.grupos-personal.store'), datosDeGrupo([
        'turno_id' => $inactivo->turno_id,
        'dias_semana' => ['Lunes'],
        'conductor_id' => $inactivo->conductor_id,
    ]))->assertSessionHasNoErrors();
});

it('no deja activar un grupo cuyo personal ya está en otro grupo activo con días en común', function () {
    $inactivo = GrupoPersonal::factory()->create(['nombre' => 'Grupo Viejo', 'dias_semana' => ['Lunes'], 'activo' => false]);

    $this->post(route('panel.grupos-personal.store'), datosDeGrupo([
        'nombre' => 'Grupo Nuevo',
        'turno_id' => $inactivo->turno_id,
        'dias_semana' => ['Lunes'],
        'conductor_id' => $inactivo->conductor_id,
    ]))->assertSessionHasNoErrors();

    $this->patchJson(route('panel.grupos-personal.estado', $inactivo))
        ->assertStatus(422)
        ->assertJsonPath('message', fn (string $mensaje) => str_contains($mensaje, 'No se puede activar') && str_contains($mensaje, 'Grupo Nuevo'));

    expect($inactivo->refresh()->activo)->toBeFalse();
});

it('deja activar un grupo cuyo personal sigue libre', function () {
    $inactivo = GrupoPersonal::factory()->create(['activo' => false]);

    $this->patchJson(route('panel.grupos-personal.estado', $inactivo))->assertOk()->assertJson(['activo' => true]);
});

it('sin json, el cambio de estado vuelve con mensaje', function () {
    $grupo = GrupoPersonal::factory()->create();

    $this->patch(route('panel.grupos-personal.estado', $grupo))->assertSessionHas('exito', 'Grupo desactivado correctamente.');
});
