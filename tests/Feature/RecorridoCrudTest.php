<?php

use App\Models\Asistencia;
use App\Models\CoordenadaRecorrido;
use App\Models\Funcion;
use App\Models\Personal;
use App\Models\Programacion;
use App\Models\Recorrido;
use App\Models\Turno;
use App\Models\Vehiculo;
use App\Models\Zona;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function setupOperacionBase(): array
{
    $funcionConductor = Funcion::firstOrCreate(['nombre' => 'Conductor'], ['descripcion' => 'Conduce']);
    $funcionAyudante = Funcion::firstOrCreate(['nombre' => 'Ayudante'], ['descripcion' => 'Ayuda']);

    $conductor = Personal::factory()->create(['funcion_id' => $funcionConductor->id, 'nombres' => 'Carlos Conductor']);
    $ayudante = Personal::factory()->create(['funcion_id' => $funcionAyudante->id, 'nombres' => 'Mario Ayudante']);
    $vehiculo = Vehiculo::factory()->create(['estado' => true, 'placa' => 'EAA-123']);
    $turno = Turno::create(['nombre' => 'Turno Mañana', 'hora_inicio' => '07:00:00', 'hora_fin' => '15:00:00']);
    $zona = Zona::factory()->create(['nombre' => 'Zona Centro']);

    $hoy = now()->toDateString();

    $programacion = Programacion::create([
        'zona_id' => $zona->id,
        'vehiculo_id' => $vehiculo->id,
        'conductor_id' => $conductor->id,
        'ayudante_id' => $ayudante->id,
        'turno_id' => $turno->id,
        'dias_semana' => [Programacion::DIAS_SEMANA[now()->dayOfWeekIso - 1]],
        'fecha_inicio' => $hoy,
        'fecha_termino' => $hoy,
    ]);

    return compact('conductor', 'ayudante', 'vehiculo', 'turno', 'zona', 'programacion', 'funcionConductor', 'funcionAyudante');
}

it('redirecciona a login si el usuario no esta autenticado', function () {
    $this->get(route('panel.recorridos.index'))
        ->assertRedirect(route('login'));
});

it('muestra rutas pendientes de hoy y recorridos en curso para usuario autenticado', function () {
    $user = Personal::factory()->conAccesoPanelWeb()->create();
    $base = setupOperacionBase();

    $this->actingAs($user)
        ->get(route('panel.recorridos.index'))
        ->assertOk()
        ->assertSee('Rutas de Hoy')
        ->assertSee('Rutas Pendientes de Hoy')
        ->assertSee('Recorridos en Curso (Hoy)');

    // Las filas de las tablas llegan por AJAX
    $this->actingAs($user)
        ->getJson(route('panel.recorridos.index'))
        ->assertOk()
        ->assertJsonStructure(['pendientes', 'recorridos', 'retenes' => ['conductores', 'ayudantes']])
        ->assertJsonCount(1, 'pendientes')
        ->assertJsonFragment(['turno' => $base['turno']->nombre, 'placa' => $base['vehiculo']->placa, 'conductor' => $base['conductor']->nombre_completo]);
});

it('detecta correctamente si el personal programado asistio hoy o falto', function () {
    $user = Personal::factory()->conAccesoPanelWeb()->create();
    $base = setupOperacionBase();

    // El conductor asistió hoy, pero el ayudante no
    Asistencia::factory()->create([
        'personal_id' => $base['conductor']->id,
        'fecha' => now()->toDateString(),
        'estado' => 'presente',
    ]);

    $respuesta = $this->actingAs($user)->get(route('panel.recorridos.index'));
    $respuesta->assertOk();

    $pendientes = $respuesta->viewData('programacionesPendientes');
    expect($pendientes)->toHaveCount(1)
        ->and($pendientes->first()->conductor_asistio)->toBeTrue()
        ->and($pendientes->first()->ayudante_asistio)->toBeFalse()
        ->and($pendientes->first()->requiere_reten)->toBeTrue();
});

it('permite iniciar un recorrido directamente cuando conductor y ayudante asistieron', function () {
    $user = Personal::factory()->conAccesoPanelWeb()->create();
    $base = setupOperacionBase();

    // Ambos asistieron
    Asistencia::factory()->create([
        'personal_id' => $base['conductor']->id,
        'fecha' => now()->toDateString(),
        'estado' => 'presente',
    ]);
    Asistencia::factory()->create([
        'personal_id' => $base['ayudante']->id,
        'fecha' => now()->toDateString(),
        'estado' => 'presente',
    ]);

    $this->actingAs($user)
        ->post(route('panel.recorridos.store'), [
            'programacion_id' => $base['programacion']->id,
        ])
        ->assertRedirect(route('panel.recorridos.index'))
        ->assertSessionHas('exito');

    $this->assertDatabaseHas('recorridos', [
        'programacion_id' => $base['programacion']->id,
        'conductor_id' => $base['conductor']->id,
        'estado' => 'en_curso',
    ]);
    $recorrido = Recorrido::where('programacion_id', $base['programacion']->id)->firstOrFail();
    expect($recorrido->ayudantes->pluck('id')->all())->toBe([$base['ayudante']->id]);
});

it('bloquea el inicio de recorrido si el conductor titular no asistio y no se asigna reten', function () {
    $user = Personal::factory()->conAccesoPanelWeb()->create();
    $base = setupOperacionBase();

    // Ayudante asistió, pero el conductor no
    Asistencia::factory()->create([
        'personal_id' => $base['ayudante']->id,
        'fecha' => now()->toDateString(),
        'estado' => 'presente',
    ]);

    $this->actingAs($user)
        ->post(route('panel.recorridos.store'), [
            'programacion_id' => $base['programacion']->id,
        ])
        ->assertSessionHasErrors(['conductor_sustituto_id']);

    $this->assertDatabaseEmpty('recorridos');
});

it('permite iniciar recorrido asignando un conductor de reten si el titular falto', function () {
    $user = Personal::factory()->conAccesoPanelWeb()->create();
    $base = setupOperacionBase();

    // Ayudante titular asistió
    Asistencia::factory()->create([
        'personal_id' => $base['ayudante']->id,
        'fecha' => now()->toDateString(),
        'estado' => 'presente',
    ]);

    // Crear un conductor de retén con función Conductor
    $retenConductor = Personal::factory()->create([
        'funcion_id' => $base['funcionConductor']->id,
        'nombres' => 'Roberto Reten Conductor',
    ]);
    Asistencia::factory()->create([
        'personal_id' => $retenConductor->id,
        'fecha' => now()->toDateString(),
        'estado' => 'presente',
    ]);

    $this->actingAs($user)
        ->post(route('panel.recorridos.store'), [
            'programacion_id' => $base['programacion']->id,
            'conductor_sustituto_id' => $retenConductor->id,
        ])
        ->assertRedirect(route('panel.recorridos.index'))
        ->assertSessionHas('exito');

    $this->assertDatabaseHas('recorridos', [
        'programacion_id' => $base['programacion']->id,
        'conductor_id' => $retenConductor->id,
        'estado' => 'en_curso',
    ]);
    $recorrido = Recorrido::where('programacion_id', $base['programacion']->id)->firstOrFail();
    expect($recorrido->ayudantes->pluck('id')->all())->toBe([$base['ayudante']->id]);
});

it('bloquea el inicio si el conductor reten tampoco marco asistencia', function () {
    $user = Personal::factory()->conAccesoPanelWeb()->create();
    $base = setupOperacionBase();

    Asistencia::factory()->create(['personal_id' => $base['ayudante']->id, 'fecha' => now()->toDateString(), 'estado' => 'presente']);
    $reten = Personal::factory()->create(['funcion_id' => $base['funcionConductor']->id]);

    $this->actingAs($user)
        ->post(route('panel.recorridos.store'), [
            'programacion_id' => $base['programacion']->id,
            'conductor_sustituto_id' => $reten->id,
        ])
        ->assertSessionHasErrors('conductor_sustituto_id');

    $this->assertDatabaseCount('recorridos', 0);
});

it('bloquea el inicio si un segundo ayudante de la programacion no asistio', function () {
    $user = Personal::factory()->conAccesoPanelWeb()->create();
    $base = setupOperacionBase();
    $segundoAyudante = Personal::factory()->create(['funcion_id' => $base['funcionAyudante']->id, 'nombres' => 'Luis Segundo Ayudante']);
    $base['programacion']->ayudantes()->attach($segundoAyudante->id);

    Asistencia::factory()->create(['personal_id' => $base['conductor']->id, 'fecha' => now()->toDateString(), 'estado' => 'presente']);
    Asistencia::factory()->create(['personal_id' => $base['ayudante']->id, 'fecha' => now()->toDateString(), 'estado' => 'presente']);

    $this->actingAs($user)
        ->post(route('panel.recorridos.store'), ['programacion_id' => $base['programacion']->id])
        ->assertSessionHasErrors("ayudantes_retenes.{$segundoAyudante->id}");

    $this->assertDatabaseCount('recorridos', 0);
});

it('permite iniciar cuando todos los ayudantes de la programacion asistieron', function () {
    $user = Personal::factory()->conAccesoPanelWeb()->create();
    $base = setupOperacionBase();
    $segundoAyudante = Personal::factory()->create(['funcion_id' => $base['funcionAyudante']->id, 'nombres' => 'Luis Segundo Ayudante']);
    $base['programacion']->ayudantes()->attach($segundoAyudante->id);

    Asistencia::factory()->create(['personal_id' => $base['conductor']->id, 'fecha' => now()->toDateString(), 'estado' => 'presente']);
    Asistencia::factory()->create(['personal_id' => $base['ayudante']->id, 'fecha' => now()->toDateString(), 'estado' => 'presente']);
    Asistencia::factory()->create(['personal_id' => $segundoAyudante->id, 'fecha' => now()->toDateString(), 'estado' => 'presente']);

    $this->actingAs($user)
        ->post(route('panel.recorridos.store'), ['programacion_id' => $base['programacion']->id])
        ->assertRedirect(route('panel.recorridos.index'))
        ->assertSessionHas('exito');
});

it('bloquea el inicio si el ayudante reten tampoco marco asistencia', function () {
    $user = Personal::factory()->conAccesoPanelWeb()->create();
    $base = setupOperacionBase();

    Asistencia::factory()->create(['personal_id' => $base['conductor']->id, 'fecha' => now()->toDateString(), 'estado' => 'presente']);
    $reten = Personal::factory()->create(['funcion_id' => $base['funcionAyudante']->id]);

    $this->actingAs($user)
        ->post(route('panel.recorridos.store'), [
            'programacion_id' => $base['programacion']->id,
            'ayudantes_retenes' => [$base['ayudante']->id => $reten->id],
        ])
        ->assertSessionHasErrors("ayudantes_retenes.{$base['ayudante']->id}");

    $this->assertDatabaseCount('recorridos', 0);
});

it('bloquea el inicio si el ayudante titular falto y no se asigna reten', function () {
    $user = Personal::factory()->conAccesoPanelWeb()->create();
    $base = setupOperacionBase();

    // Conductor asistió, pero el ayudante faltó
    Asistencia::factory()->create([
        'personal_id' => $base['conductor']->id,
        'fecha' => now()->toDateString(),
        'estado' => 'presente',
    ]);

    $this->actingAs($user)
        ->post(route('panel.recorridos.store'), [
            'programacion_id' => $base['programacion']->id,
        ])
        ->assertSessionHasErrors(["ayudantes_retenes.{$base['ayudante']->id}"]);

    $this->assertDatabaseEmpty('recorridos');
});

it('rechaza que el conductor y el ayudante sean la misma persona', function () {
    $user = Personal::factory()->conAccesoPanelWeb()->create();
    $base = setupOperacionBase();

    Asistencia::factory()->create([
        'personal_id' => $base['conductor']->id,
        'fecha' => now()->toDateString(),
        'estado' => 'presente',
    ]);

    // Intenta poner al conductor (función Conductor, no Ayudante) como retén de ayudante
    $this->actingAs($user)
        ->post(route('panel.recorridos.store'), [
            'programacion_id' => $base['programacion']->id,
            'ayudantes_retenes' => [$base['ayudante']->id => $base['conductor']->id],
        ])
        ->assertSessionHasErrors(["ayudantes_retenes.{$base['ayudante']->id}"]);

    $this->assertDatabaseCount('recorridos', 0);
});

it('rechaza iniciar un recorrido duplicado para la misma programacion hoy', function () {
    $user = Personal::factory()->conAccesoPanelWeb()->create();
    $base = setupOperacionBase();

    Recorrido::create([
        'programacion_id' => $base['programacion']->id,
        'fecha_ejecucion' => now()->toDateString(),
        'estado' => 'en_curso',
        'conductor_id' => $base['conductor']->id,
        'ayudantes_finales' => [$base['ayudante']->id],
    ]);

    $this->actingAs($user)
        ->post(route('panel.recorridos.store'), [
            'programacion_id' => $base['programacion']->id,
            'conductor_id' => $base['conductor']->id,
        ])
        ->assertSessionHasErrors(['programacion_id']);
});

it('permite actualizar el estado de un recorrido a completado', function () {
    $user = Personal::factory()->conAccesoPanelWeb()->create();
    $base = setupOperacionBase();

    $recorrido = Recorrido::create([
        'programacion_id' => $base['programacion']->id,
        'fecha_ejecucion' => now()->toDateString(),
        'estado' => 'en_curso',
        'conductor_id' => $base['conductor']->id,
        'ayudantes_finales' => [$base['ayudante']->id],
    ]);

    $this->actingAs($user)
        ->put(route('panel.recorridos.update', $recorrido), [
            'estado' => 'completado',
        ])
        ->assertRedirect(route('panel.recorridos.index'))
        ->assertSessionHas('exito');

    expect($recorrido->fresh()->estado)->toBe('completado')
        ->and($recorrido->fresh()->hora_fin_real)->not->toBeNull();
});

it('elimina un recorrido sin coordenadas vinculadas', function () {
    $user = Personal::factory()->conAccesoPanelWeb()->create();
    $base = setupOperacionBase();

    $recorrido = Recorrido::create([
        'programacion_id' => $base['programacion']->id,
        'fecha_ejecucion' => now()->toDateString(),
        'estado' => 'en_curso',
        'conductor_id' => $base['conductor']->id,
        'ayudantes_finales' => [$base['ayudante']->id],
    ]);

    $this->actingAs($user)
        ->delete(route('panel.recorridos.destroy', $recorrido))
        ->assertRedirect(route('panel.recorridos.index'))
        ->assertSessionHas('exito');

    $this->assertDatabaseMissing('recorridos', ['id' => $recorrido->id]);
});

it('bloquea eliminar un recorrido si contiene coordenadas vinculadas', function () {
    $user = Personal::factory()->conAccesoPanelWeb()->create();
    $base = setupOperacionBase();

    $recorrido = Recorrido::create([
        'programacion_id' => $base['programacion']->id,
        'fecha_ejecucion' => now()->toDateString(),
        'estado' => 'en_curso',
        'conductor_id' => $base['conductor']->id,
        'ayudantes_finales' => [$base['ayudante']->id],
    ]);

    CoordenadaRecorrido::create([
        'recorrido_id' => $recorrido->id,
        'latitud' => -12.046374,
        'longitud' => -77.042793,
        'orden' => 1,
        'registrado_en' => now(),
    ]);

    $this->actingAs($user)
        ->delete(route('panel.recorridos.destroy', $recorrido))
        ->assertSessionHasErrors(['error']);

    $this->assertDatabaseHas('recorridos', ['id' => $recorrido->id]);
});

it('renderiza el listado sin errores cuando hay varios ayudantes, titulares y retenes', function () {
    $user = Personal::factory()->conAccesoPanelWeb()->create();
    $base = setupOperacionBase();
    $segundoAyudante = Personal::factory()->create(['funcion_id' => $base['funcionAyudante']->id, 'nombres' => 'Segundo Titular']);
    $base['programacion']->ayudantes()->attach($segundoAyudante->id);
    $retenAyudante = Personal::factory()->create(['funcion_id' => $base['funcionAyudante']->id, 'nombres' => 'Reten Del Dia']);

    Recorrido::create([
        'programacion_id' => $base['programacion']->id,
        'fecha_ejecucion' => now()->toDateString(),
        'estado' => 'en_curso',
        'conductor_id' => $base['conductor']->id,
        'ayudantes_finales' => [$base['ayudante']->id, $retenAyudante->id],
    ]);

    $otraProgramacion = Programacion::create([
        'zona_id' => $base['zona']->id,
        'vehiculo_id' => $base['vehiculo']->id,
        'conductor_id' => $base['conductor']->id,
        'ayudante_id' => $segundoAyudante->id,
        'turno_id' => $base['turno']->id,
        'dias_semana' => [Programacion::DIAS_SEMANA[now()->dayOfWeekIso - 1]],
        'fecha_inicio' => now()->toDateString(),
        'fecha_termino' => now()->toDateString(),
    ]);
    $otraProgramacion->ayudantes()->attach($base['ayudante']->id);

    $this->actingAs($user)
        ->getJson(route('panel.recorridos.index'))
        ->assertOk()
        ->assertSee('Segundo Titular')
        ->assertSee('Reten Del Dia');
});

it('retorna datos de verificacion de asistencia en formato json en el metodo create', function () {
    $user = Personal::factory()->conAccesoPanelWeb()->create();
    $base = setupOperacionBase();

    $this->actingAs($user)
        ->getJson(route('panel.recorridos.create', ['programacion_id' => $base['programacion']->id]))
        ->assertOk()
        ->assertJsonStructure([
            'programacion',
            'conductor_asistio',
            'ayudante_asistio',
            'retenes_conductores',
            'retenes_ayudantes',
        ]);
});

it('lista los recorridos realizados con filtros y sin los pendientes', function () {
    $user = Personal::factory()->conAccesoPanelWeb()->create();
    $base = setupOperacionBase();

    $completado = Recorrido::create([
        'programacion_id' => $base['programacion']->id,
        'fecha_ejecucion' => now()->subDays(3)->toDateString(),
        'estado' => 'completado',
        'hora_inicio_real' => now()->subDays(3)->setTime(7, 0),
        'hora_fin_real' => now()->subDays(3)->setTime(9, 30),
        'conductor_id' => $base['conductor']->id,
    ]);
    $pendiente = Recorrido::create([
        'programacion_id' => $base['programacion']->id,
        'fecha_ejecucion' => now()->toDateString(),
        'estado' => 'pendiente',
        'conductor_id' => $base['conductor']->id,
    ]);
    $antiguo = Recorrido::create([
        'programacion_id' => $base['programacion']->id,
        'fecha_ejecucion' => now()->subDays(60)->toDateString(),
        'estado' => 'completado',
        'hora_inicio_real' => now()->subDays(60),
        'hora_fin_real' => now()->subDays(60),
        'conductor_id' => $base['conductor']->id,
    ]);

    $codigo = fn (Recorrido $r) => '#REC-'.str_pad($r->id, 4, '0', STR_PAD_LEFT);

    $this->actingAs($user)->get(route('panel.recorridos.historial'))->assertOk()->assertSee('Recorridos realizados');

    $this->actingAs($user)
        ->getJson(route('panel.recorridos.historial'))
        ->assertOk()
        ->assertJsonPath('conteos.total', 1)
        ->assertSee($codigo($completado))
        ->assertDontSee($codigo($pendiente))
        ->assertDontSee($codigo($antiguo));

    $this->actingAs($user)
        ->getJson(route('panel.recorridos.historial', ['desde' => now()->subDays(90)->toDateString(), 'estado' => 'completado']))
        ->assertOk()
        ->assertSee($codigo($antiguo))
        ->assertSee($codigo($completado));

    $this->actingAs($user)
        ->getJson(route('panel.recorridos.historial', ['estado' => 'cancelado']))
        ->assertOk()
        ->assertDontSee($codigo($completado));
});

it('muestra el detalle del recorrido con su trayecto y la observacion', function () {
    $user = Personal::factory()->conAccesoPanelWeb()->create();
    $base = setupOperacionBase();

    $recorrido = Recorrido::create([
        'programacion_id' => $base['programacion']->id,
        'fecha_ejecucion' => now()->toDateString(),
        'estado' => 'completado',
        'hora_inicio_real' => now()->subHours(2),
        'hora_fin_real' => now(),
        'conductor_id' => $base['conductor']->id,
        'observacion' => 'Calle cerrada por obras en la Av. Sáenz Peña.',
    ]);
    CoordenadaRecorrido::create(['recorrido_id' => $recorrido->id, 'latitud' => -6.7601, 'longitud' => -79.8361, 'registrado_en' => now()->subHours(2)]);
    CoordenadaRecorrido::create(['recorrido_id' => $recorrido->id, 'latitud' => -6.7612, 'longitud' => -79.8375, 'registrado_en' => now()->subHour()]);

    $this->actingAs($user)
        ->get(route('panel.recorridos.show', $recorrido))
        ->assertOk()
        ->assertSee('Trayecto del recorrido')
        ->assertSee('Calle cerrada por obras en la Av. Sáenz Peña.')
        ->assertSee('2 h 0 min')
        ->assertSee('-6.7612', false)
        ->assertSee($base['conductor']->nombre_completo);

    $this->actingAs($user)
        ->getJson(route('panel.recorridos.show', $recorrido))
        ->assertOk()
        ->assertJsonCount(2, 'coordenadas');
});

it('inicia, finaliza y elimina por JSON y devuelve los errores como JSON', function () {
    $user = Personal::factory()->conAccesoPanelWeb()->create();
    $base = setupOperacionBase();

    // Sin asistencia del titular y sin retén: error 422 con el campo
    $this->actingAs($user)
        ->postJson(route('panel.recorridos.store'), ['programacion_id' => $base['programacion']->id])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['conductor_sustituto_id']);

    foreach ([$base['conductor'], $base['ayudante']] as $persona) {
        Asistencia::factory()->create(['personal_id' => $persona->id, 'fecha' => now()->toDateString(), 'estado' => 'presente']);
    }

    $this->actingAs($user)
        ->postJson(route('panel.recorridos.store'), ['programacion_id' => $base['programacion']->id])
        ->assertCreated()
        ->assertJsonStructure(['message']);

    $recorrido = Recorrido::where('programacion_id', $base['programacion']->id)->firstOrFail();

    $fila = $this->actingAs($user)->getJson(route('panel.recorridos.index'))->json('recorridos.0');
    expect($fila['puede_finalizar'])->toBeTrue()
        ->and($fila['actualizar_url'])->toBe(route('panel.recorridos.update', $recorrido))
        ->and($fila['eliminar_url'])->toBe(route('panel.recorridos.destroy', $recorrido));

    $this->actingAs($user)
        ->putJson(route('panel.recorridos.update', $recorrido), ['estado' => 'completado'])
        ->assertOk()
        ->assertJsonStructure(['message']);

    // Ya completado: no puede cambiar de estado
    $this->actingAs($user)
        ->putJson(route('panel.recorridos.update', $recorrido), ['estado' => 'cancelado'])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['estado']);

    $this->actingAs($user)
        ->deleteJson(route('panel.recorridos.destroy', $recorrido))
        ->assertOk()
        ->assertJsonStructure(['message']);

    expect(Recorrido::find($recorrido->id))->toBeNull();
});

it('no elimina por JSON un recorrido con coordenadas y lo explica', function () {
    $user = Personal::factory()->conAccesoPanelWeb()->create();
    $base = setupOperacionBase();
    $recorrido = Recorrido::create([
        'programacion_id' => $base['programacion']->id,
        'fecha_ejecucion' => now()->toDateString(),
        'estado' => 'en_curso',
        'conductor_id' => $base['conductor']->id,
    ]);
    CoordenadaRecorrido::create(['recorrido_id' => $recorrido->id, 'latitud' => -6.77, 'longitud' => -79.84, 'registrado_en' => now()]);

    $this->actingAs($user)
        ->deleteJson(route('panel.recorridos.destroy', $recorrido))
        ->assertStatus(422)
        ->assertJsonValidationErrors(['error']);
});
