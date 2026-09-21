<?php

use App\Models\Funcion;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\ViewErrorBag;

uses(RefreshDatabase::class);

/**
 * Renderiza una plantilla Blade suelta, compartiendo la bolsa de errores como lo hace una petición web.
 */
function renderizar(string $plantilla): string
{
    view()->share('errors', new ViewErrorBag);

    return (string) test()->blade($plantilla);
}

// ---------------------------------------------------------------- modal-crear-editar

it('renderiza el modal con sus datos y los campos del formulario', function () {
    Funcion::factory()->create();

    $this->get(route('panel.personal.funciones.index'))
        ->assertOk()
        ->assertSee('id="modalFuncion"', false)
        ->assertSee('data-base="'.route('panel.personal.funciones.index').'"', false)
        ->assertSee('data-titulo-editar="Editar función"', false)
        ->assertSee('name="_modal" value="modalFuncion"', false)
        ->assertSee('name="registro_id" value=""', false)
        ->assertSee('data-reabrir="0"', false);
});

it('agrega enctype multipart solo cuando el modal sube archivos', function () {
    $conArchivos = renderizar('<x-modal-crear-editar id="m" titulo="T" accion="/a" base="/b" archivos>x</x-modal-crear-editar>');
    $sinArchivos = renderizar('<x-modal-crear-editar id="m" titulo="T" accion="/a" base="/b">x</x-modal-crear-editar>');

    expect($conArchivos)->toContain('enctype="multipart/form-data"')
        ->and($sinArchivos)->not->toContain('enctype');
});

it('reabre el modal en modo crear con lo escrito cuando falla la validación', function () {
    Funcion::factory()->create(['nombre' => 'Supervisor']);

    $this->followingRedirects()
        ->from(route('panel.personal.funciones.index'))
        ->post(route('panel.personal.funciones.store'), [
            '_modal' => 'modalFuncion',
            'registro_id' => '',
            'nombre' => 'Supervisor',
            'descripcion' => 'Texto que no se debe perder',
        ])
        ->assertSee('data-reabrir="1"', false)
        ->assertSee('is-invalid', false)
        ->assertSee('Texto que no se debe perder')
        ->assertSee('name="registro_id" value=""', false)
        ->assertSee('name="_method" value="POST"', false);
});

it('reabre el modal en modo editar, con su id y método, cuando falla la validación', function () {
    Funcion::factory()->create(['nombre' => 'Supervisor']);
    $funcion = Funcion::factory()->create(['nombre' => 'Barrendero']);

    $this->followingRedirects()
        ->from(route('panel.personal.funciones.index'))
        ->put(route('panel.personal.funciones.update', $funcion), [
            '_modal' => 'modalFuncion',
            'registro_id' => (string) $funcion->id,
            'nombre' => 'Supervisor',
        ])
        ->assertSee('data-reabrir="1"', false)
        ->assertSee('name="registro_id" value="'.$funcion->id.'"', false)
        ->assertSee('name="_method" value="PUT"', false)
        ->assertSee('>Editar función</h5>', false);
});

it('no reabre un modal cuando el error viene de otro formulario', function () {
    $this->followingRedirects()
        ->from(route('panel.personal.funciones.index'))
        ->post(route('panel.personal.funciones.store'), ['_modal' => 'otroModal', 'nombre' => ''])
        ->assertSee('data-reabrir="0"', false);
});

// ---------------------------------------------------------------- botones y avisos

it('el botón de eliminar envía DELETE a la ruta indicada', function () {
    $html = renderizar('<x-boton-eliminar ruta="/panel/x/5" nombre="Conductor" />');

    expect($html)->toContain('action="/panel/x/5"')
        ->toContain('name="_method" value="DELETE"')
        ->toContain('data-nombre="Conductor"');
});

it('la página de funciones lleva los datos de cada fila en los botones', function () {
    Funcion::factory()->create(['nombre' => 'Conductor']);

    $this->get(route('panel.personal.funciones.index'))
        ->assertSee('data-editar="modalFuncion"', false)
        ->assertSee('data-ver="modalFuncionVer"', false)
        ->assertSee('data-eliminar', false)
        ->assertSee('&quot;nombre&quot;:&quot;Conductor&quot;', false);
});

it('muestra los avisos de éxito y de error de la sesión', function () {
    $this->withSession(['exito' => 'Guardado bien'])
        ->get(route('panel.personal.funciones.index'))
        ->assertSee('alert-success', false)
        ->assertSee('Guardado bien');

    $this->withSession(['error' => 'No se pudo'])
        ->get(route('panel.personal.funciones.index'))
        ->assertSee('alert-danger', false)
        ->assertSee('No se pudo');
});

it('carga SweetAlert una sola vez aunque haya un botón de eliminar por fila', function () {
    Funcion::factory()->count(3)->create();

    $html = $this->get(route('panel.personal.funciones.index'))->getContent();

    expect(substr_count($html, 'sweetalert2.all.min.js'))->toBe(1)
        ->and(substr_count($html, 'sweetalert2.min.css'))->toBe(1);
});
