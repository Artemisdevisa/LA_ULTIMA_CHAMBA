<?php

use App\Models\Contrato;
use App\Models\Funcion;
use App\Models\Personal;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->actingAs(Personal::factory()->conAccesoPanelWeb()->create(), 'personal');
});

beforeEach(fn () => Storage::fake('public'));

/**
 * @return array<string, mixed>
 */
function datosDePersonal(array $cambios = []): array
{
    return array_merge([
        'nombres' => 'Juan Carlos',
        'apellido_paterno' => 'Pérez',
        'apellido_materno' => 'Soto',
        'dni' => '12345678',
        'email' => 'juan@example.com',
        'direccion' => 'Av. Principal 123, Ciudad',
        'fecha_nacimiento' => '1990-05-10',
        'funcion_id' => Funcion::factory()->create()->id,
        'activo' => '1',
        'password' => 'secret123',
        'imagen' => UploadedFile::fake()->image('foto.jpg'),
    ], $cambios);
}

it('registra personal con su foto', function () {
    Storage::fake('public');

    $this->post(route('panel.personal.listado.store'), datosDePersonal([
        'imagen' => UploadedFile::fake()->image('foto.jpg'),
    ]))->assertRedirect(route('panel.personal.listado.index'));

    $personal = Personal::where('dni', '12345678')->firstOrFail();
    Storage::disk('public')->assertExists($personal->imagen);
});

it('valida el DNI, el correo y la licencia', function (array $cambios, string $campo) {
    Personal::factory()->create(['dni' => '11111111', 'email' => 'repetido@example.com', 'licencia' => 'Q123']);

    $this->post(route('panel.personal.listado.store'), datosDePersonal($cambios))
        ->assertSessionHasErrors($campo);
})->with([
    'dni con letras' => [['dni' => '1234abcd'], 'dni'],
    'dni corto' => [['dni' => '1234'], 'dni'],
    'dni repetido' => [['dni' => '11111111'], 'dni'],
    'correo inválido' => [['email' => 'no-es-correo'], 'email'],
    'correo repetido' => [['email' => 'repetido@example.com'], 'email'],
    'licencia repetida' => [['licencia' => 'Q123'], 'licencia'],
    'nacimiento futuro' => [['fecha_nacimiento' => '2999-01-01'], 'fecha_nacimiento'],
    'menor de edad' => [['fecha_nacimiento' => '2020-01-01'], 'fecha_nacimiento'],
]);

it('rechaza archivos que no son imágenes', function () {
    Storage::fake('public');

    $this->post(route('panel.personal.listado.store'), datosDePersonal([
        'imagen' => UploadedFile::fake()->create('documento.pdf', 100, 'application/pdf'),
    ]))->assertSessionHasErrors('imagen');
});

it('permite actualizar conservando su propio DNI y reemplaza la foto anterior', function () {
    Storage::fake('public');
    $personal = Personal::factory()->create(['imagen' => 'personal/vieja.jpg']);
    Storage::disk('public')->put('personal/vieja.jpg', 'contenido');

    $this->put(route('panel.personal.listado.update', $personal), datosDePersonal([
        'dni' => $personal->dni,
        'email' => $personal->email,
        'funcion_id' => $personal->funcion_id,
        'imagen' => UploadedFile::fake()->image('nueva.png'),
    ]))->assertSessionHasNoErrors();

    Storage::disk('public')->assertMissing('personal/vieja.jpg');
    Storage::disk('public')->assertExists($personal->fresh()->imagen);
});

it('elimina al personal con borrado logico y conserva su foto', function () {
    Storage::fake('public');
    Storage::disk('public')->put('personal/foto.jpg', 'contenido');
    $personal = Personal::factory()->create(['imagen' => 'personal/foto.jpg']);

    $this->delete(route('panel.personal.listado.destroy', $personal))
        ->assertRedirect(route('panel.personal.listado.index'));

    $this->assertSoftDeleted($personal);
    Storage::disk('public')->assertExists('personal/foto.jpg');
});

it('al eliminar al personal se conservan sus contratos y ya no sale en el listado', function () {
    $personal = Personal::factory()->create(['nombres' => 'Zoila']);
    $contrato = Contrato::factory()->for($personal)->create();

    $this->delete(route('panel.personal.listado.destroy', $personal));

    $this->assertModelExists($contrato);
    $this->getJson(route('panel.personal.listado.index'))->assertOk()->assertJsonMissing(['nombres' => 'Zoila']);
    expect($contrato->fresh()->personal->nombres)->toBe('Zoila');
});

it('exige nombres y los dos apellidos', function (string $campo) {
    $this->post(route('panel.personal.listado.store'), datosDePersonal([$campo => '']))
        ->assertSessionHasErrors($campo);
})->with(['nombres', 'apellido_paterno', 'apellido_materno']);

it('exige número, clase y categoría de la licencia solo cuando la función es Conductor', function () {
    $conductor = Funcion::factory()->predefinida()->create(['nombre' => 'Conductor']);
    $ayudante = Funcion::factory()->predefinida()->create(['nombre' => 'Ayudante']);

    $this->post(route('panel.personal.listado.store'), datosDePersonal(['funcion_id' => $conductor->id]))
        ->assertSessionHasErrors(['licencia', 'licencia_clase', 'licencia_categoria']);

    $this->post(route('panel.personal.listado.store'), datosDePersonal([
        'funcion_id' => $conductor->id,
        'licencia' => 'Q12345678',
        'licencia_clase' => 'A',
        'licencia_categoria' => 'IIIc',
    ]))->assertSessionHasNoErrors();

    $this->post(route('panel.personal.listado.store'), datosDePersonal(['funcion_id' => $ayudante->id, 'dni' => '87654321', 'email' => 'otro@example.com']))
        ->assertSessionHasNoErrors();

    expect(Personal::where('id', '!=', auth('personal')->id())->count())->toBe(2)
        ->and(Personal::where('dni', '12345678')->first())
        ->licencia_clase->toBe('A')
        ->licencia_categoria->toBe('IIIc');
});

it('rechaza clases y categorías de licencia que no existen o que no van juntas', function (string $clase, string $categoria) {
    $conductor = Funcion::factory()->predefinida()->create(['nombre' => 'Conductor']);

    $this->post(route('panel.personal.listado.store'), datosDePersonal([
        'funcion_id' => $conductor->id,
        'licencia' => 'Q12345678',
        'licencia_clase' => $clase,
        'licencia_categoria' => $categoria,
    ]))->assertSessionHasErrors();

    expect(Personal::where('id', '!=', auth('personal')->id())->count())->toBe(0);
})->with([
    'clase inexistente' => ['Z', 'I'],
    'categoría inexistente' => ['A', 'IV'],
    'categoría de otra clase (IIc no existe en A)' => ['A', 'IIc'],
    'categoría de otra clase (IIIb no existe en B)' => ['B', 'IIIb'],
]);

it('acepta todas las combinaciones de clase y categoría que existen', function (string $clase, string $categoria) {
    $conductor = Funcion::factory()->predefinida()->create(['nombre' => 'Conductor']);

    $this->post(route('panel.personal.listado.store'), datosDePersonal([
        'funcion_id' => $conductor->id,
        'licencia' => 'Q12345678',
        'licencia_clase' => $clase,
        'licencia_categoria' => $categoria,
    ]))->assertSessionHasNoErrors();
})->with(function () {
    foreach (Personal::CATEGORIAS_DE_LICENCIA as $categoria => $clases) {
        foreach ($clases as $clase) {
            yield "{$clase}-{$categoria}" => [$clase, $categoria];
        }
    }
});

it('acepta la categoría IIc solo en la clase B', function () {
    $conductor = Funcion::factory()->predefinida()->create(['nombre' => 'Conductor']);

    $this->post(route('panel.personal.listado.store'), datosDePersonal([
        'funcion_id' => $conductor->id,
        'licencia' => 'Q12345678',
        'licencia_clase' => 'B',
        'licencia_categoria' => 'IIc',
    ]))->assertSessionHasNoErrors();
});

it('exige la licencia también al editar a alguien y pasarlo a Conductor', function () {
    $conductor = Funcion::factory()->predefinida()->create(['nombre' => 'Conductor']);
    $persona = Personal::factory()->create(['licencia' => null]);

    $this->put(route('panel.personal.listado.update', $persona), datosDePersonal([
        'dni' => $persona->dni,
        'email' => $persona->email,
        'funcion_id' => $conductor->id,
    ]))->assertSessionHasErrors(['licencia', 'licencia_clase', 'licencia_categoria']);
});

it('la tabla de personal pide sus filas en JSON, con el detalle y las URLs de cada acción', function () {
    $persona = Personal::factory()->create(['nombres' => 'Zoila']);
    Contrato::factory()->for($persona)->create();

    $this->get(route('panel.personal.listado.index'))->assertOk()->assertSee('tablaPersonal');

    $this->getJson(route('panel.personal.listado.index'))
        ->assertOk()
        ->assertJsonFragment(['dni' => $persona->dni, 'nombre' => $persona->nombre_completo])
        ->assertJsonStructure(['data' => [['id', 'estado', 'funcion_nombre', 'detalle' => ['nombre', 'contratos'], 'actualizar_url', 'eliminar_url', 'estado_url']]])
        ->assertJsonMissingPath('data.0.password');
});

it('cambia el estado y elimina por JSON devolviendo un mensaje', function () {
    $persona = Personal::factory()->create();

    $this->patchJson(route('panel.personal.listado.estado', $persona))->assertOk()->assertJson(['activo' => false])->assertJsonStructure(['message']);
    $this->deleteJson(route('panel.personal.listado.destroy', $persona))->assertOk()->assertJsonStructure(['message']);
    $this->assertSoftDeleted($persona);
});
