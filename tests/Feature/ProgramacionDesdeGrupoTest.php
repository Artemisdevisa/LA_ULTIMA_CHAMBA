<?php

use App\Models\Asistencia;
use App\Models\Contrato;
use App\Models\Feriado;
use App\Models\Funcion;
use App\Models\GrupoPersonal;
use App\Models\Personal;
use App\Models\Programacion;
use App\Models\Turno;
use App\Models\Vehiculo;
use App\Models\Zona;
use Database\Seeders\FuncionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(FuncionSeeder::class);
    $this->actingAs(Personal::factory()->conAccesoPanelWeb()->create());
});

function personalConContrato(string $funcion): Personal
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
 * Programación válida (lunes y martes del 21 al 31 de julio de 2031), sobreescribible.
 *
 * @return array<string, mixed>
 */
function datosParaProgramar(array $sobrescribir = []): array
{
    // Con grupo, la zona es la del grupo
    if (isset($sobrescribir['grupo_personal_id']) && ! isset($sobrescribir['zona_id'])) {
        $sobrescribir['zona_id'] = GrupoPersonal::find($sobrescribir['grupo_personal_id'])?->zona_id ?? Zona::factory()->create(['estado' => true])->id;
    }

    return array_merge([
        'zona_id' => Zona::factory()->create(['estado' => true])->id,
        'vehiculo_id' => Vehiculo::factory()->create(['estado' => true, 'capacidad_ocupantes' => 3])->id,
        'conductor_id' => personalConContrato('Conductor')->id,
        'ayudantes' => [personalConContrato('Ayudante')->id],
        'turno_id' => Turno::firstOrCreate(['nombre' => 'Mañana'], ['hora_inicio' => '07:00', 'hora_fin' => '15:00'])->id,
        'dias_semana' => ['Lunes', 'Martes'],
        'fecha_inicio' => '2031-07-21',
        'fecha_termino' => '2031-07-31',
    ], $sobrescribir);
}

// Fechas de recolección ------------------------------------------------------

it('calcula las fechas del rango que caen en los días elegidos', function () {
    expect(Programacion::fechasDeRecoleccion('2031-07-21', '2031-07-31', ['Lunes', 'Martes']))
        ->toBe(['2031-07-21', '2031-07-22', '2031-07-28', '2031-07-29'])
        ->and(Programacion::fechasDeRecoleccion('2031-07-21', '2031-07-21', ['Martes']))->toBe([])
        ->and(Programacion::fechasDeRecoleccion('2031-07-21', '2031-07-31', ['Nada']))->toBe([]);
});

// Validar disponibilidad -----------------------------------------------------

it('exige estar autenticado para validar la disponibilidad', function () {
    auth()->logout();

    $this->postJson(route('panel.programaciones.validar-disponibilidad'), datosParaProgramar())->assertUnauthorized();
});

it('confirma la disponibilidad sin guardar nada', function () {
    $this->postJson(route('panel.programaciones.validar-disponibilidad'), datosParaProgramar())
        ->assertOk()
        ->assertJson(['valido' => true, 'dias_de_recoleccion' => 4, 'feriados_excluidos' => []]);

    expect(Programacion::count())->toBe(0);
});

it('informa los feriados activos que caen en los días de recolección y los descuenta', function () {
    Feriado::factory()->create(['fecha' => '2031-07-28', 'descripcion' => 'Fiestas Patrias']);          // lunes elegido, activo
    Feriado::factory()->inactivo()->create(['fecha' => '2031-07-29', 'descripcion' => 'Inactivo']);     // martes elegido, inactivo
    Feriado::factory()->create(['fecha' => '2031-07-30', 'descripcion' => 'Miércoles no elegido']);     // día no elegido

    $this->postJson(route('panel.programaciones.validar-disponibilidad'), datosParaProgramar())
        ->assertOk()
        ->assertJson([
            'valido' => true,
            'dias_de_recoleccion' => 3,
            'feriados_excluidos' => [['fecha' => '2031-07-28', 'fecha_texto' => '28/07/2031', 'descripcion' => 'Fiestas Patrias']],
        ]);
});

it('rechaza un rango donde todos los días de recolección son feriado', function () {
    Feriado::factory()->create(['fecha' => '2031-07-28']);

    $this->postJson(route('panel.programaciones.validar-disponibilidad'), datosParaProgramar([
        'fecha_inicio' => '2031-07-28',
        'fecha_termino' => '2031-07-28',
        'dias_semana' => ['Lunes'],
    ]))->assertOk()->assertJson(['valido' => false])->assertJsonPath('errores.0', fn (string $error) => str_contains($error, 'ningún día de recolección'));
});

it('rechaza un rango donde ninguna fecha coincide con los días elegidos', function () {
    $this->postJson(route('panel.programaciones.validar-disponibilidad'), datosParaProgramar(['dias_semana' => ['Sábado'], 'fecha_inicio' => '2031-07-21', 'fecha_termino' => '2031-07-25']))
        ->assertOk()
        ->assertJson(['valido' => false]);
});

it('un feriado inactivo no impide programar', function () {
    Feriado::factory()->inactivo()->create(['fecha' => '2031-07-28']);

    $this->postJson(route('panel.programaciones.validar-disponibilidad'), datosParaProgramar([
        'fecha_inicio' => '2031-07-28',
        'fecha_termino' => '2031-07-28',
        'dias_semana' => ['Lunes'],
    ]))->assertOk()->assertJson(['valido' => true, 'dias_de_recoleccion' => 1, 'feriados_excluidos' => []]);
});

it('informa las inconsistencias con las mismas reglas del guardado', function () {
    $datos = datosParaProgramar(['vehiculo_id' => Vehiculo::factory()->create(['estado' => false])->id]);

    $respuesta = $this->postJson(route('panel.programaciones.validar-disponibilidad'), $datos)->assertOk()->assertJson(['valido' => false]);

    expect($respuesta->json('errores'))->toContain('El vehículo seleccionado está inactivo.')
        ->and($respuesta->json())->not->toHaveKey('dias_de_recoleccion');

    $this->post(route('panel.programaciones.store'), $datos)->assertSessionHasErrors('vehiculo_id');
});

it('informa choques con otra programación, pero no con la que se está editando', function () {
    $datos = datosParaProgramar();
    $this->post(route('panel.programaciones.store'), $datos)->assertSessionHasNoErrors();
    $existente = Programacion::firstOrFail();

    $this->postJson(route('panel.programaciones.validar-disponibilidad'), $datos)
        ->assertOk()->assertJson(['valido' => false]);

    $this->postJson(route('panel.programaciones.validar-disponibilidad'), $datos + ['programacion_id' => $existente->id])
        ->assertOk()->assertJson(['valido' => true]);
});

// Guardado con grupo ---------------------------------------------------------

it('guarda la programación con el grupo del que salió', function () {
    $grupo = GrupoPersonal::factory()->create();

    $this->post(route('panel.programaciones.store'), datosParaProgramar(['grupo_personal_id' => $grupo->id]))
        ->assertSessionHasNoErrors();

    expect(Programacion::firstOrFail()->grupo->is($grupo))->toBeTrue();
});

it('guarda una programación individual sin grupo', function () {
    $this->post(route('panel.programaciones.store'), datosParaProgramar())->assertSessionHasNoErrors();

    expect(Programacion::firstOrFail()->grupo_personal_id)->toBeNull();
});

it('rechaza un grupo que no existe', function () {
    $this->post(route('panel.programaciones.store'), datosParaProgramar(['grupo_personal_id' => 999]))
        ->assertSessionHasErrors('grupo_personal_id');
});

it('al guardar rechaza un rango sin días de recolección aunque no se haya validado antes', function () {
    Feriado::factory()->create(['fecha' => '2031-07-28']);

    $this->post(route('panel.programaciones.store'), datosParaProgramar(['fecha_inicio' => '2031-07-28', 'fecha_termino' => '2031-07-28', 'dias_semana' => ['Lunes']]))
        ->assertSessionHasErrors('dias_semana');

    expect(Programacion::count())->toBe(0);
});

it('eliminar el grupo no borra la programación que salió de él', function () {
    $grupo = GrupoPersonal::factory()->create();
    $this->post(route('panel.programaciones.store'), datosParaProgramar(['grupo_personal_id' => $grupo->id]));

    $grupo->delete();

    expect(Programacion::count())->toBe(1)->and(Programacion::firstOrFail()->grupo_personal_id)->toBeNull();
});

it('ofrece los grupos y el botón de validar en el formulario', function () {
    GrupoPersonal::factory()->create(['nombre' => 'Grupo Precargable']);

    $this->get(route('panel.programaciones.index'))
        ->assertOk()
        ->assertSee('Grupo Precargable')
        ->assertSee('Validar Disponibilidad')
        ->assertSee('validar-disponibilidad', false);
});

// Recorridos y feriados ------------------------------------------------------

/**
 * Programación de hoy con su personal presente, lista para iniciar recorrido.
 */
function programacionDeHoyLista(): Programacion
{
    $hoy = now()->toDateString();
    $conductor = personalConContrato('Conductor');
    $ayudante = personalConContrato('Ayudante');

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

it('no inicia recorridos en un feriado activo', function () {
    $programacion = programacionDeHoyLista();
    Feriado::factory()->create(['fecha' => now()->toDateString(), 'descripcion' => 'Día de prueba']);

    $this->post(route('panel.recorridos.store'), ['programacion_id' => $programacion->id])
        ->assertSessionHasErrors('fecha_ejecucion');

    expect($programacion->recorridos()->count())->toBe(0);
});

it('sí inicia el recorrido si el feriado está inactivo', function () {
    $programacion = programacionDeHoyLista();
    Feriado::factory()->inactivo()->create(['fecha' => now()->toDateString()]);

    $this->post(route('panel.recorridos.store'), ['programacion_id' => $programacion->id])
        ->assertSessionHasNoErrors();

    expect($programacion->recorridos()->count())->toBe(1);
});

it('en un feriado la pantalla de recorridos avisa y no ofrece rutas por iniciar', function () {
    $programacion = programacionDeHoyLista();
    Feriado::factory()->create(['fecha' => now()->toDateString(), 'descripcion' => 'Día de la Prueba']);

    $this->get(route('panel.recorridos.index'))
        ->assertOk()
        ->assertSee('es feriado (Día de la Prueba)')
        ->assertViewHas('programacionesPendientes', fn ($pendientes) => $pendientes->isEmpty());

    expect($programacion->id)->not->toBeNull();
});

it('fuera de feriado la pantalla de recorridos ofrece la ruta pendiente', function () {
    programacionDeHoyLista();

    $this->get(route('panel.recorridos.index'))
        ->assertOk()
        ->assertDontSee('es feriado')
        ->assertViewHas('programacionesPendientes', fn ($pendientes) => $pendientes->count() === 1);
});

it('el botón editar de la programación lleva el grupo del que salió', function () {
    $grupo = GrupoPersonal::factory()->create();
    $this->post(route('panel.programaciones.store'), datosParaProgramar(['grupo_personal_id' => $grupo->id]))->assertSessionHasNoErrors();

    $this->get(route('panel.programaciones.index'))
        ->assertOk()
        ->assertSee("grupo_personal_id&quot;:{$grupo->id}", false);
});

// Grupos inactivos ------------------------------------------------------------------------

it('la programación no ofrece los grupos inactivos', function () {
    GrupoPersonal::factory()->create(['nombre' => 'Grupo Activo']);
    GrupoPersonal::factory()->create(['nombre' => 'Grupo Apagado', 'activo' => false]);

    $this->get(route('panel.programaciones.index'))
        ->assertOk()
        ->assertSee('Grupo Activo')
        ->assertDontSee('Grupo Apagado');
});

it('no se puede programar con un grupo inactivo', function () {
    $inactivo = GrupoPersonal::factory()->create(['activo' => false]);

    $this->post(route('panel.programaciones.store'), datosParaProgramar(['grupo_personal_id' => $inactivo->id]))
        ->assertSessionHasErrors(['grupo_personal_id' => 'El grupo seleccionado está inactivo.']);

    expect(Programacion::count())->toBe(0);
});

it('una programación que ya venía de un grupo que luego se desactivó se puede seguir editando', function () {
    $grupo = GrupoPersonal::factory()->create();
    $datos = datosParaProgramar(['grupo_personal_id' => $grupo->id]);
    $this->post(route('panel.programaciones.store'), $datos)->assertSessionHasNoErrors();
    $programacion = Programacion::firstOrFail();

    $grupo->update(['activo' => false]);

    $this->put(route('panel.programaciones.update', $programacion), $datos)->assertSessionHasNoErrors();

    $this->get(route('panel.programaciones.index'))->assertOk()->assertSee($grupo->nombre);
});
