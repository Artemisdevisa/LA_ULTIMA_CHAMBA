<?php

use App\Models\Asistencia;
use App\Models\Contrato;
use App\Models\Funcion;
use App\Models\GrupoPersonal;
use App\Models\Personal;
use App\Models\Programacion;
use App\Models\Recorrido;
use App\Models\Turno;
use App\Models\Vehiculo;
use App\Models\Zona;
use Database\Seeders\FuncionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(FuncionSeeder::class);
    $this->actingAs(Personal::factory()->conAccesoPanelWeb()->create(['nombres' => 'Admin de Prueba', 'apellido_paterno' => '', 'apellido_materno' => '']));
});

function personalParaHistorial(string $funcion): Personal
{
    $persona = Personal::factory()->create(['funcion_id' => Funcion::where('nombre', $funcion)->value('id'), 'activo' => true]);

    Contrato::factory()->create([
        'personal_id' => $persona->id,
        'tipo' => Contrato::TIPO_PERMANENTE,
        'fecha_inicio' => '2020-01-01',
        'fecha_termino' => null,
        'activo' => true,
    ]);

    return $persona;
}

/**
 * Datos válidos de una programación (lunes y martes del 21 al 31 de julio de 2031), sobreescribibles.
 *
 * @return array<string, mixed>
 */
function datosParaHistorial(array $sobrescribir = []): array
{
    return array_merge([
        'zona_id' => Zona::factory()->create(['estado' => true])->id,
        'vehiculo_id' => Vehiculo::factory()->create(['estado' => true, 'capacidad_ocupantes' => 3])->id,
        'conductor_id' => personalParaHistorial('Conductor')->id,
        'ayudantes' => [personalParaHistorial('Ayudante')->id],
        'turno_id' => Turno::firstOrCreate(['nombre' => 'Mañana'], ['hora_inicio' => '07:00', 'hora_fin' => '15:00'])->id,
        'dias_semana' => ['Lunes', 'Martes'],
        'fecha_inicio' => '2031-07-21',
        'fecha_termino' => '2031-07-31',
    ], $sobrescribir);
}

/**
 * Registra una programación por el flujo real y la devuelve junto con los datos usados.
 *
 * @return array{0: Programacion, 1: array<string, mixed>}
 */
function programacionRegistrada(array $sobrescribir = []): array
{
    $datos = datosParaHistorial($sobrescribir);
    test()->post(route('panel.programaciones.store'), $datos)->assertSessionHasNoErrors();

    return [Programacion::latest('id')->firstOrFail(), $datos];
}

// Historial ------------------------------------------------------------------

it('registra en el historial cómo nació la programación y quién la creó', function () {
    [$programacion] = programacionRegistrada();

    $registro = $programacion->historial()->firstOrFail();

    expect($registro->accion)->toBe('creada')
        ->and($registro->usuario_nombre)->toBe('Admin de Prueba')
        ->and($registro->detalle)->toBe('Creada de forma individual.')
        ->and($registro->cambios)->toHaveKeys(['Grupo', 'Zona', 'Turno', 'Vehículo', 'Conductor', 'Ayudantes', 'Días', 'Inicio', 'Término'])
        ->and($registro->cambios['Días']['despues'])->toBe('Lunes, Martes')
        ->and($registro->cambios['Inicio']['despues'])->toBe('21/07/2031');
});

it('menciona el grupo cuando la programación salió de uno', function () {
    $grupo = GrupoPersonal::factory()->create(['nombre' => 'Grupo Norte']);

    [$programacion] = programacionRegistrada(['grupo_personal_id' => $grupo->id, 'zona_id' => $grupo->zona_id]);

    expect($programacion->historial()->firstOrFail()->detalle)->toBe('Creada a partir del grupo «Grupo Norte».');
});

it('registra qué campos cambiaron al modificar la programación', function () {
    [$programacion, $datos] = programacionRegistrada();
    $nuevoVehiculo = Vehiculo::factory()->create(['estado' => true, 'placa' => 'NUE123', 'capacidad_ocupantes' => 3]);

    $this->put(route('panel.programaciones.update', $programacion), array_merge($datos, [
        'vehiculo_id' => $nuevoVehiculo->id,
        'dias_semana' => ['Lunes'],
    ]))->assertSessionHasNoErrors();

    $registro = $programacion->historial()->first();

    expect($programacion->historial()->count())->toBe(2)
        ->and($registro->accion)->toBe('modificada')
        ->and($registro->cambios)->toHaveKeys(['Vehículo', 'Días'])
        ->and($registro->cambios)->not->toHaveKey('Zona')
        ->and($registro->cambios['Vehículo']['despues'])->toBe('NUE123')
        ->and($registro->cambios['Días'])->toBe(['antes' => 'Lunes, Martes', 'despues' => 'Lunes']);
});

it('detecta el cambio de ayudantes en el historial', function () {
    [$programacion, $datos] = programacionRegistrada();
    $otro = personalParaHistorial('Ayudante');

    $this->put(route('panel.programaciones.update', $programacion), array_merge($datos, ['ayudantes' => [$otro->id]]))
        ->assertSessionHasNoErrors();

    expect($programacion->historial()->first()->cambios['Ayudantes']['despues'])->toBe($otro->nombre_completo);
});

it('no registra nada si se guarda sin cambios', function () {
    [$programacion, $datos] = programacionRegistrada();

    $this->put(route('panel.programaciones.update', $programacion), $datos)->assertSessionHasNoErrors();

    expect($programacion->historial()->count())->toBe(1);
});

it('registra la actualización masiva en cada programación', function () {
    [$programacion] = programacionRegistrada();
    $nuevoVehiculo = Vehiculo::factory()->create(['estado' => true, 'placa' => 'MAS123', 'capacidad_ocupantes' => 3]);

    $this->post(route('panel.programaciones.actualizacion-masiva'), [
        'programacion_ids' => [$programacion->id],
        'vehiculo_id' => $nuevoVehiculo->id,
    ])->assertSessionHasNoErrors();

    $registro = $programacion->historial()->first();

    expect($registro->accion)->toBe('modificada')
        ->and($registro->detalle)->toBe('Reprogramación masiva (días pendientes desde hoy).')
        ->and($registro->cambios['Vehículo']['despues'])->toBe('MAS123');
});

it('devuelve el historial del más reciente al más antiguo', function () {
    [$programacion, $datos] = programacionRegistrada();
    $this->put(route('panel.programaciones.update', $programacion), array_merge($datos, ['dias_semana' => ['Martes']]));

    $this->getJson(route('panel.programaciones.historial', $programacion))
        ->assertOk()
        ->assertJsonCount(2)
        ->assertJsonPath('0.accion', 'modificada')
        ->assertJsonPath('0.usuario', 'Admin de Prueba')
        ->assertJsonPath('0.cambios.0.campo', 'Días')
        ->assertJsonPath('0.cambios.0.antes', 'Lunes, Martes')
        ->assertJsonPath('1.accion', 'creada');
});

it('exige estar autenticado para ver el historial', function () {
    [$programacion] = programacionRegistrada();
    auth()->logout();

    $this->getJson(route('panel.programaciones.historial', $programacion))->assertUnauthorized();
});

it('el historial se elimina junto con la programación', function () {
    [$programacion] = programacionRegistrada();

    $this->delete(route('panel.programaciones.destroy', $programacion))->assertSessionHasNoErrors();

    $this->assertDatabaseEmpty('historial_programaciones');
});

// Finalizar ------------------------------------------------------------------

it('finaliza la programación y lo deja en el historial', function () {
    [$programacion] = programacionRegistrada();

    $this->patch(route('panel.programaciones.finalizar', $programacion))
        ->assertRedirect(route('panel.programaciones.index'))
        ->assertSessionHas('exito');

    expect($programacion->refresh()->estado)->toBe(Programacion::ESTADO_FINALIZADA)
        ->and($programacion->historial()->first()->accion)->toBe('finalizada');
});

it('no finaliza dos veces la misma programación', function () {
    [$programacion] = programacionRegistrada();
    $this->patch(route('panel.programaciones.finalizar', $programacion));

    $this->patch(route('panel.programaciones.finalizar', $programacion))->assertSessionHas('error');

    expect($programacion->historial()->where('accion', 'finalizada')->count())->toBe(1);
});

it('no finaliza una programación con un recorrido en curso', function () {
    [$programacion] = programacionRegistrada();
    Recorrido::create(['programacion_id' => $programacion->id, 'conductor_id' => $programacion->conductor_id, 'fecha_ejecucion' => now()->toDateString(), 'estado' => 'en_curso']);

    $this->patch(route('panel.programaciones.finalizar', $programacion))->assertSessionHas('error');

    expect($programacion->refresh()->estado)->not->toBe(Programacion::ESTADO_FINALIZADA);
});

it('sí finaliza si sus recorridos ya terminaron', function () {
    [$programacion] = programacionRegistrada();
    Recorrido::create(['programacion_id' => $programacion->id, 'conductor_id' => $programacion->conductor_id, 'fecha_ejecucion' => now()->toDateString(), 'estado' => 'completado']);

    $this->patch(route('panel.programaciones.finalizar', $programacion))->assertSessionHas('exito');
});

it('una programación finalizada no se modifica ni se elimina', function () {
    [$programacion, $datos] = programacionRegistrada();
    $this->patch(route('panel.programaciones.finalizar', $programacion));

    $this->put(route('panel.programaciones.update', $programacion), array_merge($datos, ['dias_semana' => ['Martes']]))
        ->assertSessionHas('error');
    $this->delete(route('panel.programaciones.destroy', $programacion))->assertSessionHas('error');

    expect($programacion->refresh()->dias_semana)->toBe(['Lunes', 'Martes'])
        ->and(Programacion::count())->toBe(1);
});

it('la actualización masiva rechaza programaciones finalizadas', function () {
    [$programacion] = programacionRegistrada();
    $this->patch(route('panel.programaciones.finalizar', $programacion));
    $otroVehiculo = Vehiculo::factory()->create(['estado' => true, 'capacidad_ocupantes' => 3]);

    $this->post(route('panel.programaciones.actualizacion-masiva'), ['programacion_ids' => [$programacion->id], 'vehiculo_id' => $otroVehiculo->id])
        ->assertSessionHasErrors('edicion_masiva');

    expect($programacion->refresh()->vehiculo_id)->not->toBe($otroVehiculo->id);
});

it('finalizar libera los recursos para programar de nuevo', function () {
    [$programacion, $datos] = programacionRegistrada();

    $this->post(route('panel.programaciones.store'), $datos)->assertSessionHasErrors('vehiculo_id');

    $this->patch(route('panel.programaciones.finalizar', $programacion));

    $this->post(route('panel.programaciones.store'), $datos)->assertSessionHasNoErrors();
    expect(Programacion::count())->toBe(2);
});

/**
 * Programación de hoy con su personal presente, lista para iniciar recorrido.
 */
function programacionDeHoyParaHistorial(): Programacion
{
    $hoy = now()->toDateString();
    $conductor = personalParaHistorial('Conductor');
    $ayudante = personalParaHistorial('Ayudante');

    $programacion = Programacion::create([
        'zona_id' => Zona::factory()->create()->id,
        'vehiculo_id' => Vehiculo::factory()->create(['estado' => true])->id,
        'conductor_id' => $conductor->id,
        'turno_id' => Turno::firstOrCreate(['nombre' => 'Mañana'], ['hora_inicio' => '07:00', 'hora_fin' => '15:00'])->id,
        'dias_semana' => [Programacion::DIAS_SEMANA[now()->dayOfWeekIso - 1]],
        'fecha_inicio' => $hoy,
        'fecha_termino' => $hoy,
    ]);
    $programacion->ayudantes()->sync([$ayudante->id]);

    foreach ([$conductor, $ayudante] as $persona) {
        Asistencia::factory()->create(['personal_id' => $persona->id, 'fecha' => $hoy, 'estado' => 'presente']);
    }

    return $programacion;
}

it('una programación finalizada no inicia recorridos ni aparece entre las rutas por iniciar', function () {
    $programacion = programacionDeHoyParaHistorial();
    $this->patch(route('panel.programaciones.finalizar', $programacion));

    $this->post(route('panel.recorridos.store'), ['programacion_id' => $programacion->id])
        ->assertSessionHasErrors('programacion_id');

    $this->get(route('panel.recorridos.index'))
        ->assertOk()
        ->assertViewHas('programacionesPendientes', fn ($pendientes) => $pendientes->isEmpty());
});

it('el primer recorrido deja constancia en el historial', function () {
    $programacion = programacionDeHoyParaHistorial();

    $this->post(route('panel.recorridos.store'), ['programacion_id' => $programacion->id])->assertSessionHasNoErrors();

    $registro = $programacion->historial()->where('accion', 'iniciada')->firstOrFail();

    expect($registro->detalle)->toBe('Primer recorrido iniciado el '.now()->format('d/m/Y').'.')
        ->and($programacion->refresh()->estado)->toBe(Programacion::ESTADO_INICIADO);
});

// Pantalla -------------------------------------------------------------------

it('muestra el estado y las acciones de cada programación', function () {
    [$pendiente] = programacionRegistrada();
    [$cerrada] = programacionRegistrada();
    $this->patch(route('panel.programaciones.finalizar', $cerrada));

    $respuesta = $this->get(route('panel.programaciones.index'))->assertOk();

    $respuesta->assertSee('Pendiente')
        ->assertSee('Finalizada')
        ->assertSee(route('panel.programaciones.historial', $pendiente))
        ->assertSee(route('panel.programaciones.historial', $cerrada))
        ->assertSee(route('panel.programaciones.finalizar', $pendiente))
        ->assertDontSee(route('panel.programaciones.finalizar', $cerrada));
});
