<?php

use App\Models\Funcion;
use App\Models\GrupoPersonal;
use App\Models\Personal;
use App\Models\Turno;
use App\Models\User;
use App\Models\Vehiculo;
use App\Models\Zona;
use Database\Seeders\FuncionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(FuncionSeeder::class);
    $this->actingAs(User::factory()->create());
});

function personaDeGrupo(string $funcion, array $atributos = []): Personal
{
    return Personal::factory()->create(array_merge([
        'funcion_id' => Funcion::where('nombre', $funcion)->value('id'),
        'activo' => true,
    ], $atributos));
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

    $this->get(route('panel.grupos-personal.index'))
        ->assertOk()
        ->assertSee('Grupo Visible')
        ->assertSee($grupo->vehiculo->placa)
        ->assertSee($grupo->conductor->nombre_completo)
        ->assertSee($grupo->ayudantes->first()->nombre_completo);
});

it('muestra la pantalla aunque no haya grupos', function () {
    $this->get(route('panel.grupos-personal.index'))->assertOk()->assertSee('No hay grupos de personal registrados');
});

it('busca por nombre, zona, placa o conductor', function () {
    GrupoPersonal::factory()->create(['nombre' => 'Grupo Alfa']);
    GrupoPersonal::factory()->create(['nombre' => 'Grupo Beta']);

    $this->get(route('panel.grupos-personal.index', ['q' => 'Alfa']))
        ->assertSee('Grupo Alfa')->assertDontSee('Grupo Beta');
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
    ]))->assertSessionHasNoErrors();

    $grupo->refresh();

    expect($grupo->nombre)->toBe('Editado')
        ->and($grupo->dias_semana)->toBe(['Sábado'])
        ->and($grupo->ayudantes->pluck('id')->all())->toBe([$nuevoAyudante->id]);
});

it('permite editar un grupo conservando su propio nombre', function () {
    $grupo = GrupoPersonal::factory()->create(['nombre' => 'Mismo Nombre']);

    $this->put(route('panel.grupos-personal.update', $grupo), datosDeGrupo(['nombre' => 'Mismo Nombre']))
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
    ])->assertSessionHasNoErrors();

    expect($grupo->refresh()->nombre)->toBe('Sigue igual');
});

it('elimina un grupo junto con su lista de ayudantes', function () {
    $grupo = GrupoPersonal::factory()->create();

    $this->delete(route('panel.grupos-personal.destroy', $grupo))->assertSessionHasNoErrors();

    $this->assertModelMissing($grupo);
    $this->assertDatabaseEmpty('ayudante_grupo_personal');
});
