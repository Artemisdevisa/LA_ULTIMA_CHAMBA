<?php

use App\Models\Funcion;
use App\Models\Personal;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

/**
 * @return array<string, mixed>
 */
function datosDePersonal(array $cambios = []): array
{
    return array_merge([
        'nombre' => 'Juan Pérez',
        'dni' => '12345678',
        'email' => 'juan@example.com',
        'fecha_nacimiento' => '1990-05-10',
        'funcion_id' => Funcion::factory()->create()->id,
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

it('conserva la foto si al actualizar no se envía una nueva', function () {
    $personal = Personal::factory()->create(['imagen' => 'personal/foto.jpg']);

    $this->put(route('panel.personal.listado.update', $personal), datosDePersonal([
        'dni' => $personal->dni,
        'email' => $personal->email,
        'funcion_id' => $personal->funcion_id,
    ]))->assertSessionHasNoErrors();

    expect($personal->fresh()->imagen)->toBe('personal/foto.jpg');
});

it('elimina al personal junto con su foto', function () {
    Storage::fake('public');
    Storage::disk('public')->put('personal/foto.jpg', 'contenido');
    $personal = Personal::factory()->create(['imagen' => 'personal/foto.jpg']);

    $this->delete(route('panel.personal.listado.destroy', $personal))
        ->assertRedirect(route('panel.personal.listado.index'));

    $this->assertModelMissing($personal);
    Storage::disk('public')->assertMissing('personal/foto.jpg');
});

it('busca al personal por nombre o DNI', function () {
    Personal::factory()->create(['nombre' => 'Ana Torres', 'dni' => '22222222']);
    Personal::factory()->create(['nombre' => 'Luis Rojas', 'dni' => '33333333']);

    $this->get(route('panel.personal.listado.index', ['q' => 'Torres']))
        ->assertSee('Ana Torres')
        ->assertDontSee('Luis Rojas');

    $this->get(route('panel.personal.listado.index', ['q' => '3333']))
        ->assertSee('Luis Rojas')
        ->assertDontSee('Ana Torres');
});

it('carga todas las pantallas del personal', function () {
    $personal = Personal::factory()->create();

    $this->get(route('panel.personal.index'))->assertOk();
    $this->get(route('panel.personal.listado.create'))->assertOk();
    $this->get(route('panel.personal.listado.show', $personal))->assertOk()->assertSee($personal->nombre);
    $this->get(route('panel.personal.listado.edit', $personal))->assertOk()->assertSee($personal->dni);
});
