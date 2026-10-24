<?php

use App\Models\Contrato;
use App\Models\Feriado;
use App\Models\Funcion;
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

/**
 * Persona con la función indicada y un contrato permanente vigente (sobreescribible).
 *
 * @param  array<string, mixed>  $atributos
 */
function personalLibre(string $funcion, string $nombres, string $apellido, array $atributos = []): Personal
{
    $persona = Personal::factory()->create(array_merge([
        'funcion_id' => Funcion::where('nombre', $funcion)->value('id'),
        'nombres' => $nombres,
        'apellido_paterno' => $apellido,
        'apellido_materno' => 'Prueba',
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

function vacacionAprobada(Personal $persona, string $desde, string $hasta, string $estado = 'aprobado'): Vacacion
{
    return Vacacion::factory()->create([
        'personal_id' => $persona->id,
        'anio' => 2031,
        'fecha_inicio' => $desde,
        'fecha_fin' => $hasta,
        'estado' => $estado,
    ]);
}

/**
 * Datos de la programación de lunes a viernes del 21 al 31 de julio de 2031 (9 días de recolección).
 *
 * @param  array<string, mixed>  $sobrescribir
 * @return array<string, mixed>
 */
function solicitudDeProgramacion(Personal $conductor, array $ayudantes, array $sobrescribir = []): array
{
    return array_merge([
        'zona_id' => Zona::factory()->create(['estado' => true])->id,
        'vehiculo_id' => Vehiculo::factory()->create(['estado' => true, 'capacidad_ocupantes' => 4])->id,
        'conductor_id' => $conductor->id,
        'ayudantes' => array_map(fn (Personal $ayudante) => $ayudante->id, $ayudantes),
        'turno_id' => Turno::firstOrCreate(['nombre' => 'Mañana'], ['hora_inicio' => '07:00', 'hora_fin' => '15:00'])->id,
        'dias_semana' => ['Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes'],
        'fecha_inicio' => '2031-07-21',
        'fecha_termino' => '2031-07-31',
    ], $sobrescribir);
}

function validarDisponibilidad(array $datos)
{
    return test()->postJson(route('panel.programaciones.validar-disponibilidad'), $datos)->assertOk();
}

// Mensajes por persona y por fecha -------------------------------------------------

it('nombra a quien tiene vacaciones aprobadas y las fechas que afecta', function () {
    $conductor = personalLibre('Conductor', 'Segundo Manuel', 'Huamán');
    $ayudante = personalLibre('Ayudante', 'Rosa Elena', 'Flores');
    vacacionAprobada($conductor, '2031-07-22', '2031-07-24');

    $respuesta = validarDisponibilidad(solicitudDeProgramacion($conductor, [$ayudante]))->assertJson(['valido' => false]);

    expect($respuesta->json('errores'))->toBe([
        'Segundo Manuel Huamán Prueba: tiene vacaciones aprobadas en días de recolección (afecta 22/07/2031, 23/07/2031, 24/07/2031).',
    ]);
});

it('muestra las 3 primeras fechas y cuántas más quedan afectadas', function (string $hasta, string $texto) {
    $conductor = personalLibre('Conductor', 'Juan', 'Quispe');
    vacacionAprobada($conductor, '2031-07-21', $hasta);

    $errores = validarDisponibilidad(solicitudDeProgramacion($conductor, [personalLibre('Ayudante', 'Rosa', 'Flores')]))->json('errores');

    expect($errores[0])->toContain("(afecta {$texto}).");
})->with([
    '1 fecha' => ['2031-07-21', '21/07/2031'],
    '3 fechas' => ['2031-07-23', '21/07/2031, 22/07/2031, 23/07/2031'],
    '4 fechas (1 más)' => ['2031-07-24', '21/07/2031, 22/07/2031, 23/07/2031 y 1 día más'],
    'todas (6 más)' => ['2031-07-31', '21/07/2031, 22/07/2031, 23/07/2031 y 6 días más'],
]);

it('las vacaciones pendientes o rechazadas no cuentan', function (string $estado) {
    $conductor = personalLibre('Conductor', 'Juan', 'Quispe');
    vacacionAprobada($conductor, '2031-07-21', '2031-07-31', $estado);

    validarDisponibilidad(solicitudDeProgramacion($conductor, [personalLibre('Ayudante', 'Rosa', 'Flores')]))
        ->assertJson(['valido' => true]);
})->with(['pendiente', 'rechazado']);

it('las vacaciones que caen solo en un feriado no afectan', function () {
    Feriado::factory()->create(['fecha' => '2031-07-28']);
    $conductor = personalLibre('Conductor', 'Juan', 'Quispe');
    vacacionAprobada($conductor, '2031-07-28', '2031-07-28');

    validarDisponibilidad(solicitudDeProgramacion($conductor, [personalLibre('Ayudante', 'Rosa', 'Flores')]))
        ->assertJson(['valido' => true]);
});

it('las vacaciones en fin de semana no afectan una programación de lunes a viernes', function () {
    $conductor = personalLibre('Conductor', 'Juan', 'Quispe');
    vacacionAprobada($conductor, '2031-07-26', '2031-07-27'); // sábado y domingo

    validarDisponibilidad(solicitudDeProgramacion($conductor, [personalLibre('Ayudante', 'Rosa', 'Flores')]))
        ->assertJson(['valido' => true]);
});

it('nombra a quien no tiene contrato vigente en alguna de las fechas', function () {
    $conductor = personalLibre('Conductor', 'Juan', 'Quispe');
    $ayudante = personalLibre('Ayudante', 'Rosa Elena', 'Flores');
    $ayudante->contratos()->update(['fecha_termino' => '2031-07-23']); // cubre hasta el miércoles 23

    $errores = validarDisponibilidad(solicitudDeProgramacion($conductor, [$ayudante]))->assertJson(['valido' => false])->json('errores');

    expect($errores)->toBe([
        'Rosa Elena Flores Prueba: no tiene contrato vigente en días de recolección (afecta 24/07/2031, 25/07/2031, 28/07/2031 y 3 días más).',
    ]);
});

it('un contrato que termina después del último día de recolección no afecta', function () {
    $conductor = personalLibre('Conductor', 'Juan', 'Quispe');
    $conductor->contratos()->update(['fecha_termino' => '2031-07-31']);

    validarDisponibilidad(solicitudDeProgramacion($conductor, [personalLibre('Ayudante', 'Rosa', 'Flores')]))
        ->assertJson(['valido' => true]);
});

it('nombra a cada persona con problemas, no solo a la primera', function () {
    $conductor = personalLibre('Conductor', 'Juan', 'Quispe');
    $uno = personalLibre('Ayudante', 'Rosa', 'Flores');
    $dos = personalLibre('Ayudante', 'Carlos', 'Mendoza');
    vacacionAprobada($conductor, '2031-07-21', '2031-07-21');
    vacacionAprobada($uno, '2031-07-22', '2031-07-22');
    vacacionAprobada($dos, '2031-07-23', '2031-07-23');

    $errores = validarDisponibilidad(solicitudDeProgramacion($conductor, [$uno, $dos]))->json('errores');

    expect($errores)->toHaveCount(3)
        ->and($errores[0])->toContain('Juan Quispe Prueba')
        ->and($errores[1])->toContain('Rosa Flores Prueba')
        ->and($errores[2])->toContain('Carlos Mendoza Prueba');
});

it('nombra a quien ya está asignado en otra programación del mismo turno', function () {
    $conductor = personalLibre('Conductor', 'Juan', 'Quispe');
    $ayudante = personalLibre('Ayudante', 'Rosa Elena', 'Flores');
    $datos = solicitudDeProgramacion($conductor, [$ayudante]);
    test()->post(route('panel.programaciones.store'), $datos)->assertSessionHasNoErrors();

    // Otro vehículo, pero el mismo ayudante y las mismas fechas
    $otros = solicitudDeProgramacion(personalLibre('Conductor', 'Pedro', 'Ramos'), [$ayudante], ['turno_id' => $datos['turno_id']]);

    $errores = validarDisponibilidad($otros)->assertJson(['valido' => false])->json('errores');

    expect($errores)->toBe(['Rosa Elena Flores Prueba: ya está asignado a otra programación en el mismo turno con fechas superpuestas.']);
});

it('al guardar se usan los mismos mensajes con nombre y fechas', function () {
    $conductor = personalLibre('Conductor', 'Segundo Manuel', 'Huamán');
    vacacionAprobada($conductor, '2031-07-22', '2031-07-22');

    test()->post(route('panel.programaciones.store'), solicitudDeProgramacion($conductor, [personalLibre('Ayudante', 'Rosa', 'Flores')]))
        ->assertSessionHasErrors(['conductor_id' => 'Segundo Manuel Huamán Prueba: tiene vacaciones aprobadas en días de recolección (afecta 22/07/2031).']);

    expect(Programacion::count())->toBe(0);
});

// Sugerencias de reemplazo ---------------------------------------------------------

it('sugiere reemplazar al conductor con otro conductor libre en todas las fechas', function () {
    $conductor = personalLibre('Conductor', 'Segundo Manuel', 'Huamán');
    vacacionAprobada($conductor, '2031-07-22', '2031-07-22');
    $reemplazo = personalLibre('Conductor', 'Carlos', 'Guerrero');

    $respuesta = validarDisponibilidad(solicitudDeProgramacion($conductor, [personalLibre('Ayudante', 'Rosa', 'Flores')]));

    expect($respuesta->json('sugerencias'))->toBe([[
        'reemplazar_id' => $conductor->id,
        'por_id' => $reemplazo->id,
        'rol' => 'conductor',
        'texto' => 'Reemplazar a Segundo Manuel Huamán Prueba con Carlos Guerrero Prueba',
        'por_nombre' => 'Carlos Guerrero Prueba',
    ]]);
});

it('para un ayudante sugiere otro ayudante, no un conductor', function () {
    $conductor = personalLibre('Conductor', 'Juan', 'Quispe');
    $ayudante = personalLibre('Ayudante', 'Rosa', 'Flores');
    vacacionAprobada($ayudante, '2031-07-22', '2031-07-22');
    personalLibre('Conductor', 'Otro', 'Conductor');
    $reemplazo = personalLibre('Ayudante', 'Miguel', 'Gómez');

    $sugerencia = validarDisponibilidad(solicitudDeProgramacion($conductor, [$ayudante]))->json('sugerencias.0');

    expect($sugerencia['por_id'])->toBe($reemplazo->id)->and($sugerencia['rol'])->toBe('ayudante');
});

it('no sugiere a quien está de vacaciones, sin contrato, inactivo, ya elegido u ocupado en otra programación', function () {
    $conductor = personalLibre('Conductor', 'Juan', 'Quispe');
    $ayudante = personalLibre('Ayudante', 'Rosa', 'Flores');
    vacacionAprobada($ayudante, '2031-07-22', '2031-07-22');

    $deVacaciones = personalLibre('Ayudante', 'Ana', 'Uno');
    vacacionAprobada($deVacaciones, '2031-07-25', '2031-07-25');
    personalLibre('Ayudante', 'Beto', 'Dos')->contratos()->update(['fecha_termino' => '2031-07-23']);
    personalLibre('Ayudante', 'Cesar', 'Tres', ['activo' => false]);
    $ocupado = personalLibre('Ayudante', 'Diana', 'Cuatro');
    $turno = Turno::firstOrCreate(['nombre' => 'Mañana'], ['hora_inicio' => '07:00', 'hora_fin' => '15:00']);
    $otra = Programacion::create([
        'zona_id' => Zona::factory()->create()->id,
        'vehiculo_id' => Vehiculo::factory()->create(['estado' => true])->id,
        'conductor_id' => personalLibre('Conductor', 'Otro', 'Conductor')->id,
        'turno_id' => $turno->id,
        'dias_semana' => ['Lunes'],
        'fecha_inicio' => '2031-07-21',
        'fecha_termino' => '2031-07-31',
    ]);
    $otra->ayudantes()->sync([$ocupado->id]);
    $libre = personalLibre('Ayudante', 'Elena', 'Cinco');

    $sugerencia = validarDisponibilidad(solicitudDeProgramacion($conductor, [$ayudante], ['turno_id' => $turno->id]))->json('sugerencias.0');

    expect($sugerencia['por_id'])->toBe($libre->id);
});

it('avisa cuando no hay nadie libre para reemplazar', function () {
    $conductor = personalLibre('Conductor', 'Segundo Manuel', 'Huamán');
    vacacionAprobada($conductor, '2031-07-22', '2031-07-22');

    $sugerencia = validarDisponibilidad(solicitudDeProgramacion($conductor, [personalLibre('Ayudante', 'Rosa', 'Flores')]))->json('sugerencias.0');

    expect($sugerencia['por_id'])->toBeNull()
        ->and($sugerencia['texto'])->toBe('No hay conductores libres en todas esas fechas para reemplazar a Segundo Manuel Huamán Prueba');
});

it('no repite al mismo reemplazo para dos personas distintas', function () {
    $conductor = personalLibre('Conductor', 'Juan', 'Quispe');
    $uno = personalLibre('Ayudante', 'Rosa', 'Flores');
    $dos = personalLibre('Ayudante', 'Carlos', 'Mendoza');
    vacacionAprobada($uno, '2031-07-22', '2031-07-22');
    vacacionAprobada($dos, '2031-07-23', '2031-07-23');
    $primero = personalLibre('Ayudante', 'Ana', 'Ramos');
    $segundo = personalLibre('Ayudante', 'Beto', 'Soto');

    $sugerencias = validarDisponibilidad(solicitudDeProgramacion($conductor, [$uno, $dos]))->json('sugerencias');

    expect(array_column($sugerencias, 'por_id'))->toBe([$primero->id, $segundo->id]);
});

it('también sugiere reemplazo para quien ya está en otra programación', function () {
    $conductor = personalLibre('Conductor', 'Juan', 'Quispe');
    $ayudante = personalLibre('Ayudante', 'Rosa', 'Flores');
    $datos = solicitudDeProgramacion($conductor, [$ayudante]);
    test()->post(route('panel.programaciones.store'), $datos)->assertSessionHasNoErrors();
    $libre = personalLibre('Ayudante', 'Ana', 'Libre');

    $sugerencia = validarDisponibilidad(solicitudDeProgramacion(personalLibre('Conductor', 'Pedro', 'Ramos'), [$ayudante], ['turno_id' => $datos['turno_id']]))
        ->json('sugerencias.0');

    expect($sugerencia['reemplazar_id'])->toBe($ayudante->id)->and($sugerencia['por_id'])->toBe($libre->id);
});

it('no manda sugerencias cuando todo está bien ni cuando faltan datos básicos', function () {
    $conductor = personalLibre('Conductor', 'Juan', 'Quispe');
    $ayudante = personalLibre('Ayudante', 'Rosa', 'Flores');

    expect(validarDisponibilidad(solicitudDeProgramacion($conductor, [$ayudante]))->json())->not->toHaveKey('sugerencias');

    $sinFechas = validarDisponibilidad(solicitudDeProgramacion($conductor, [$ayudante], ['fecha_inicio' => '', 'fecha_termino' => '']))
        ->assertJson(['valido' => false]);

    expect($sinFechas->json())->not->toHaveKey('sugerencias');
});

// Pantalla -------------------------------------------------------------------------

it('la pantalla muestra las sugerencias y avisa cuando los datos cambian', function () {
    $this->get(route('panel.programaciones.index'))
        ->assertOk()
        ->assertSee('Hay errores que corregir:')
        ->assertSee('Sugerencias:')
        ->assertSee('Los datos han cambiado. Valida la disponibilidad nuevamente.');
});

it('la sugerencia sin reemplazo posible no trae nombre para aplicar', function () {
    $conductor = personalLibre('Conductor', 'Segundo Manuel', 'Huamán');
    vacacionAprobada($conductor, '2031-07-22', '2031-07-22');

    $sugerencia = validarDisponibilidad(solicitudDeProgramacion($conductor, [personalLibre('Ayudante', 'Rosa', 'Flores')]))->json('sugerencias.0');

    expect($sugerencia['por_id'])->toBeNull()->and($sugerencia['por_nombre'])->toBeNull();
});

it('la pantalla ofrece aplicar cada sugerencia y muestra el resumen del grupo', function () {
    $this->get(route('panel.programaciones.index'))
        ->assertOk()
        ->assertSee('Aplicar')
        ->assertSee('aplicarSugerencia', false)
        ->assertSee('id="resumenGrupo"', false)
        ->assertSee('data-resumen="vehiculo"', false);
});
