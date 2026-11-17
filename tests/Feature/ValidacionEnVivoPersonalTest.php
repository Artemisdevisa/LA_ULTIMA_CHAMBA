<?php

use App\Models\Funcion;
use App\Models\Personal;
use Database\Seeders\FuncionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(FuncionSeeder::class);
    $this->actingAs(Personal::factory()->conAccesoPanelWeb()->create());
});

/**
 * Valida un solo campo del formulario de personal, como lo hace la pantalla al salir del campo.
 *
 * @param  array<string, mixed>  $contexto
 */
function validarCampoDePersonal(string $campo, mixed $valor, ?int $id = null, array $contexto = [])
{
    return test()->postJson(route('panel.personal.listado.validar-campo'), [
        'campo' => $campo,
        'valor' => $valor,
        'id' => $id,
        'contexto' => $contexto,
    ]);
}

function idDeFuncion(string $nombre): int
{
    return Funcion::where('nombre', $nombre)->value('id');
}

// Datos personales ----------------------------------------------------------------

it('valida el DNI: formato y que no esté repetido, salvo en la propia persona', function () {
    $persona = Personal::factory()->create(['dni' => '12345678']);

    validarCampoDePersonal('dni', '87654321')->assertJson(['valido' => true, 'mensaje' => null]);
    validarCampoDePersonal('dni', '1234567')->assertJson(['valido' => false, 'mensaje' => 'El DNI debe tener 8 dígitos.']);
    validarCampoDePersonal('dni', '1234567a')->assertJson(['valido' => false]);
    validarCampoDePersonal('dni', '')->assertJson(['valido' => false, 'mensaje' => 'Escribe el DNI.']);
    validarCampoDePersonal('dni', '12345678')->assertJson(['valido' => false, 'mensaje' => 'Ya hay una persona registrada con este DNI.']);
    validarCampoDePersonal('dni', '12345678', $persona->id)->assertJson(['valido' => true]);
});

it('valida el correo: formato y que no esté repetido, salvo en la propia persona', function () {
    $persona = Personal::factory()->create(['email' => 'ana@correo.com']);

    validarCampoDePersonal('email', 'otra@correo.com')->assertJson(['valido' => true]);
    validarCampoDePersonal('email', 'sin-arroba')->assertJson(['valido' => false, 'mensaje' => 'Escribe un correo válido (ej. nombre@correo.com).']);
    validarCampoDePersonal('email', 'ana@correo.com')->assertJson(['valido' => false, 'mensaje' => 'Ya hay una persona registrada con este correo.']);
    validarCampoDePersonal('email', 'ana@correo.com', $persona->id)->assertJson(['valido' => true]);
});

it('valida el teléfono (opcional) y la dirección', function () {
    validarCampoDePersonal('telefono', '987654321')->assertJson(['valido' => true]);
    validarCampoDePersonal('telefono', '')->assertJson(['valido' => true]);
    validarCampoDePersonal('telefono', '98765')->assertJson(['valido' => false, 'mensaje' => 'El teléfono debe tener 9 dígitos.']);
    validarCampoDePersonal('direccion', 'Av. Siempre Viva 123')->assertJson(['valido' => true]);
    validarCampoDePersonal('direccion', 'Calle 1')->assertJson(['valido' => false, 'mensaje' => 'La dirección debe tener al menos 10 caracteres.']);
});

it('exige que la persona sea mayor de 18 años', function () {
    validarCampoDePersonal('fecha_nacimiento', now()->subYears(30)->toDateString())->assertJson(['valido' => true]);
    validarCampoDePersonal('fecha_nacimiento', now()->subYears(18)->toDateString())->assertJson(['valido' => true]);
    validarCampoDePersonal('fecha_nacimiento', now()->subYears(17)->toDateString())->assertJson(['valido' => false, 'mensaje' => 'La persona debe ser mayor de 18 años.']);
    validarCampoDePersonal('fecha_nacimiento', '')->assertJson(['valido' => false]);
});

it('valida los textos obligatorios y la función', function () {
    validarCampoDePersonal('nombres', 'Juan')->assertJson(['valido' => true]);
    validarCampoDePersonal('nombres', '')->assertJson(['valido' => false, 'mensaje' => 'Escribe los nombres.']);
    validarCampoDePersonal('apellido_paterno', '')->assertJson(['valido' => false]);
    validarCampoDePersonal('funcion_id', (string) idDeFuncion('Ayudante'))->assertJson(['valido' => true]);
    validarCampoDePersonal('funcion_id', '999')->assertJson(['valido' => false, 'mensaje' => 'Elige una función válida y activa.']);
    validarCampoDePersonal('funcion_id', '')->assertJson(['valido' => false, 'mensaje' => 'Elige la función.']);
});

// Contraseña ------------------------------------------------------------------------

it('la contraseña es obligatoria al registrar (si la función necesita cuenta) y opcional al editar a quien ya tiene una', function () {
    $persona = Personal::factory()->create(['password' => 'Secreta123']);
    $conCuenta = ['funcion_id' => Funcion::factory()->create(['requiere_cuenta' => true])->id];
    $sinCuenta = ['funcion_id' => Funcion::factory()->create(['requiere_cuenta' => false])->id];

    validarCampoDePersonal('password', '', contexto: $conCuenta)->assertJson(['valido' => false, 'mensaje' => 'Escribe una contraseña.']);
    validarCampoDePersonal('password', '', contexto: $sinCuenta)->assertJson(['valido' => true]);
    validarCampoDePersonal('password', '123')->assertJson(['valido' => false, 'mensaje' => 'La contraseña debe tener al menos 6 caracteres.']);
    validarCampoDePersonal('password', 'Clave123')->assertJson(['valido' => true]);

    validarCampoDePersonal('password', '', $persona->id, $conCuenta)->assertJson(['valido' => true]);
    validarCampoDePersonal('password', '123', $persona->id)->assertJson(['valido' => false]);
});

// Licencia (depende de la función y de la clase) -------------------------------------

it('pide la licencia solo a los conductores', function () {
    $conductor = ['funcion_id' => (string) idDeFuncion('Conductor')];
    $ayudante = ['funcion_id' => (string) idDeFuncion('Ayudante')];

    validarCampoDePersonal('licencia', '', contexto: $conductor)->assertJson(['valido' => false, 'mensaje' => 'Los conductores necesitan número de licencia.']);
    validarCampoDePersonal('licencia', '', contexto: $ayudante)->assertJson(['valido' => true]);
    validarCampoDePersonal('licencia_clase', '', contexto: $conductor)->assertJson(['valido' => false, 'mensaje' => 'Elige la clase de la licencia.']);
    validarCampoDePersonal('licencia_clase', '', contexto: $ayudante)->assertJson(['valido' => true]);
    validarCampoDePersonal('licencia_categoria', '', contexto: $conductor)->assertJson(['valido' => false]);
});

it('valida el formato de la licencia, la pasa a mayúsculas y comprueba que no esté repetida', function () {
    $conductor = ['funcion_id' => (string) idDeFuncion('Conductor')];
    $dueno = Personal::factory()->create(['funcion_id' => idDeFuncion('Conductor'), 'licencia' => 'Q12345678']);

    validarCampoDePersonal('licencia', 'Q87654321', contexto: $conductor)->assertJson(['valido' => true]);
    validarCampoDePersonal('licencia', 'q87654321', contexto: $conductor)->assertJson(['valido' => true]);
    validarCampoDePersonal('licencia', '12345678', contexto: $conductor)->assertJson(['valido' => false, 'mensaje' => 'Formato: una letra y 8 dígitos (ej. Q12345678).']);
    validarCampoDePersonal('licencia', 'Q12345678', contexto: $conductor)->assertJson(['valido' => false, 'mensaje' => 'Ya hay una persona registrada con este número de licencia.']);
    validarCampoDePersonal('licencia', 'q12345678', contexto: $conductor)->assertJson(['valido' => false]);
    validarCampoDePersonal('licencia', 'Q12345678', $dueno->id, $conductor)->assertJson(['valido' => true]);
});

it('comprueba que la categoría exista en la clase elegida', function () {
    $conductor = ['funcion_id' => (string) idDeFuncion('Conductor')];

    validarCampoDePersonal('licencia_categoria', 'IIc', contexto: $conductor + ['licencia_clase' => 'B'])->assertJson(['valido' => true]);
    validarCampoDePersonal('licencia_categoria', 'IIc', contexto: $conductor + ['licencia_clase' => 'A'])
        ->assertJson(['valido' => false, 'mensaje' => 'La categoría IIc no existe en la clase A.']);
    validarCampoDePersonal('licencia_categoria', 'IIIa', contexto: $conductor + ['licencia_clase' => 'A'])->assertJson(['valido' => true]);
    validarCampoDePersonal('licencia_categoria', 'ZZ', contexto: $conductor + ['licencia_clase' => 'A'])->assertJson(['valido' => false, 'mensaje' => 'Elige una categoría válida.']);
});

// Campos no válidos ------------------------------------------------------------------

it('rechaza un campo que no existe en el formulario', function () {
    validarCampoDePersonal('rol_secreto', 'x')->assertStatus(422);
});

// Guardado y pantalla ----------------------------------------------------------------

it('el guardado usa los mismos mensajes en español', function () {
    Personal::factory()->create(['dni' => '12345678']);

    $this->post(route('panel.personal.listado.store'), ['dni' => '12345678', 'funcion_id' => idDeFuncion('Ayudante')])
        ->assertSessionHasErrors(['dni' => 'Ya hay una persona registrada con este DNI.']);
});

it('el formulario valida en vivo con las reglas del servidor', function () {
    $this->get(route('panel.personal.listado.index'))
        ->assertOk()
        ->assertSee('validar-campo', false)
        ->assertSee('formularioPersonal', false);
});
