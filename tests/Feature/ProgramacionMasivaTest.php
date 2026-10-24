<?php

use App\Models\Contrato;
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
    $this->actingAs(Personal::factory()->conAccesoPanelWeb()->create());
});

function crearPersonaConContrato(string $funcion): Personal
{
    $persona = Personal::factory()->create([
        'funcion_id' => Funcion::where('nombre', $funcion)->value('id'),
        'activo' => true,
    ]);

    Contrato::factory()->create([
        'personal_id' => $persona->id,
        'tipo' => Contrato::TIPO_PERMANENTE,
        'fecha_inicio' => '2020-01-01',
        'fecha_termino' => null,
        'activo' => true,
    ]);

    return $persona;
}

function crearGrupoActivo(string $nombre = 'Grupo A', array $dias = ['Lunes', 'Miércoles']): GrupoPersonal
{
    $conductor = crearPersonaConContrato('Conductor');
    $ayudante = crearPersonaConContrato('Ayudante');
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

it('valida disponibilidad masiva exitosamente para grupos activos sin conflictos', function () {
    $grupo1 = crearGrupoActivo('Grupo Norte', ['Lunes']);
    $grupo2 = crearGrupoActivo('Grupo Sur', ['Martes']);

    $respuesta = $this->postJson(route('panel.programaciones.validar-masiva'), [
        'fecha_inicio' => '2031-08-01',
        'fecha_termino' => '2031-08-31',
        'grupo_ids' => [$grupo1->id, $grupo2->id],
    ]);

    $respuesta->assertOk()
        ->assertJson([
            'valido' => true,
            'total_grupos' => 2,
        ]);
});

it('detecta conflictos de vacaciones aprobadas en la validacion masiva', function () {
    $grupo = crearGrupoActivo('Grupo Vacaciones', ['Lunes']);

    // Asignar vacaciones aprobadas al conductor un lunes de agosto 2031 (ej: 04/08/2031 es lunes)
    Vacacion::factory()->create([
        'personal_id' => $grupo->conductor_id,
        'anio' => 2031,
        'fecha_inicio' => '2031-08-04',
        'fecha_fin' => '2031-08-04',
        'estado' => Vacacion::ESTADO_APROBADO,
    ]);

    $respuesta = $this->postJson(route('panel.programaciones.validar-masiva'), [
        'fecha_inicio' => '2031-08-01',
        'fecha_termino' => '2031-08-31',
        'grupo_ids' => [$grupo->id],
    ]);

    $respuesta->assertOk()
        ->assertJson(['valido' => false]);

    expect($respuesta->json('errores.0'))->toContain('vacaciones aprobadas');
});

it('detecta colisiones entre los grupos seleccionados en la validacion masiva', function () {
    $grupo1 = crearGrupoActivo('Grupo Alfa', ['Lunes']);
    $conductorComun = $grupo1->conductor;

    // Crear grupo 2 en el mismo turno y día compartiendo el mismo conductor
    $ayudante2 = crearPersonaConContrato('Ayudante');
    $zona2 = Zona::factory()->create(['estado' => true]);
    $vehiculo2 = Vehiculo::factory()->create(['estado' => true, 'capacidad_ocupantes' => 3]);

    $grupo2 = GrupoPersonal::create([
        'nombre' => 'Grupo Beta',
        'turno_id' => $grupo1->turno_id,
        'zona_id' => $zona2->id,
        'vehiculo_id' => $vehiculo2->id,
        'conductor_id' => $conductorComun->id, // mismo conductor!
        'dias_semana' => ['Lunes'],
        'activo' => true,
    ]);
    $grupo2->ayudantes()->sync([$ayudante2->id]);

    $respuesta = $this->postJson(route('panel.programaciones.validar-masiva'), [
        'fecha_inicio' => '2031-08-01',
        'fecha_termino' => '2031-08-31',
        'grupo_ids' => [$grupo1->id, $grupo2->id],
    ]);

    $respuesta->assertOk()->assertJson(['valido' => false]);
    expect($respuesta->json('errores'))->toContain(
        "Conflicto entre «Grupo Alfa» y «Grupo Beta»: Comparten el mismo conductor ({$conductorComun->nombre_legible}) en el mismo turno."
    );
});

it('crea programaciones masivamente dentro de una transaccion', function () {
    $grupo1 = crearGrupoActivo('Grupo G1', ['Lunes']);
    $grupo2 = crearGrupoActivo('Grupo G2', ['Martes']);

    $respuesta = $this->post(route('panel.programaciones.generacion-masiva'), [
        'fecha_inicio' => '2031-08-01',
        'fecha_termino' => '2031-08-31',
        'grupo_ids' => [$grupo1->id, $grupo2->id],
    ]);

    $respuesta->assertRedirect(route('panel.programaciones.index'))
        ->assertSessionHas('exito');

    expect(Programacion::count())->toBe(2);

    $prog1 = Programacion::where('grupo_personal_id', $grupo1->id)->firstOrFail();
    expect($prog1->zona_id)->toBe($grupo1->zona_id)
        ->and($prog1->conductor_id)->toBe($grupo1->conductor_id)
        ->and($prog1->ayudantes->pluck('id')->all())->toBe($grupo1->ayudantes->pluck('id')->all());

    $prog2 = Programacion::where('grupo_personal_id', $grupo2->id)->firstOrFail();
    expect($prog2->zona_id)->toBe($grupo2->zona_id)
        ->and($prog2->conductor_id)->toBe($grupo2->conductor_id);
});
