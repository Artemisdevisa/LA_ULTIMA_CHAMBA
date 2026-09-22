<?php

use App\Models\Contrato;
use App\Models\Funcion;
use App\Models\Personal;
use App\Models\Vacacion;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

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

it('busca al personal por nombres, apellidos o DNI', function (string $busqueda) {
    Personal::factory()->create(['nombres' => 'Ana María', 'apellido_paterno' => 'Torres', 'apellido_materno' => 'Vega', 'dni' => '22222222']);
    Personal::factory()->create(['nombres' => 'Luis', 'apellido_paterno' => 'Rojas', 'apellido_materno' => 'Díaz', 'dni' => '33333333']);

    $this->get(route('panel.personal.listado.index', ['q' => $busqueda]))
        ->assertSee('Torres Vega, Ana María')
        ->assertDontSee('Rojas Díaz, Luis');
})->with([
    'apellido paterno' => 'Torres',
    'apellido materno' => 'Vega',
    'nombres' => 'María',
    'nombre y apellido juntos' => 'Ana Torres',
    'dni' => '2222',
]);

it('arma el nombre completo como "Apellidos, Nombres"', function () {
    $persona = Personal::factory()->make(['nombres' => 'Ana María', 'apellido_paterno' => 'Torres', 'apellido_materno' => 'Vega']);
    $sinApellidos = Personal::factory()->make(['nombres' => 'Pedro', 'apellido_paterno' => '', 'apellido_materno' => '']);

    expect($persona->nombre_completo)->toBe('Torres Vega, Ana María')
        ->and($sinApellidos->nombre_completo)->toBe('Pedro');
});

it('ordena al personal por apellidos y luego por nombres', function () {
    Personal::factory()->create(['nombres' => 'Zoe', 'apellido_paterno' => 'Alva', 'apellido_materno' => 'Ríos']);
    Personal::factory()->create(['nombres' => 'Beto', 'apellido_paterno' => 'Alva', 'apellido_materno' => 'Ríos']);
    Personal::factory()->create(['nombres' => 'Carla', 'apellido_paterno' => 'Zapata', 'apellido_materno' => 'Luna']);

    expect(Personal::ordenado()->pluck('nombres')->all())->toBe(['Beto', 'Zoe', 'Carla']);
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

    expect(Personal::count())->toBe(2)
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

    expect(Personal::count())->toBe(0);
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

it('cada clase y categoría tiene su descripción, y no sobra ninguna', function () {
    $combinaciones = [];
    foreach (Personal::CATEGORIAS_DE_LICENCIA as $categoria => $clases) {
        foreach ($clases as $clase) {
            $combinaciones[] = "{$clase}-{$categoria}";
        }
    }

    expect(array_keys(Personal::DESCRIPCIONES_DE_LICENCIA))->toEqualCanonicalizing($combinaciones)
        ->and(collect(Personal::CATEGORIAS_DE_LICENCIA)->flatten()->unique()->sort()->values()->all())->toBe(Personal::CLASES_DE_LICENCIA);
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

it('marca solo la función Conductor para mostrar el campo de licencia en el modal', function () {
    Funcion::factory()->predefinida()->create(['nombre' => 'Conductor']);
    Funcion::factory()->predefinida()->create(['nombre' => 'Ayudante']);

    $html = $this->get(route('panel.personal.listado.index'))->assertOk()->getContent();

    expect(substr_count($html, 'data-conductor'))->toBe(1)
        ->and($html)->toContain('id="grupo_licencia"')
        ->toContain('id="persona_licencia"')
        ->toContain('id="persona_licencia_clase"')
        ->toContain('id="persona_licencia_categoria"')
        ->toContain('data-clases="A B"')
        ->toContain('data-clases="A"')
        ->toContain('data-clases="B"')
        ->toContain('id="descripcion_licencia"')
        ->toContain('Seleccione clase primero')
        ->toContain('carga pesada')
        ->toContain('Mototaxis y trimotos');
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

it('arma el resumen del detalle con la licencia completa, los contratos y las vacaciones', function () {
    $conductor = Personal::factory()->create([
        'nombres' => 'Luis',
        'apellido_paterno' => 'Chávez',
        'apellido_materno' => 'Rojas',
        'fecha_nacimiento' => '1979-11-02',
        'licencia' => 'Q12345678',
        'licencia_clase' => 'A',
        'licencia_categoria' => 'IIIb',
    ]);
    Contrato::factory()->for($conductor)->create(['tipo' => 'eventual', 'fecha_inicio' => '2026-01-01', 'fecha_termino' => '2026-01-31']);
    Contrato::factory()->for($conductor)->create(['tipo' => 'permanente', 'fecha_inicio' => '2026-02-01', 'fecha_termino' => null]);
    Vacacion::factory()->for($conductor)->create(['anio' => 2025, 'dias_programados' => 30, 'dias_pendientes' => 0]);
    Vacacion::factory()->for($conductor)->create(['anio' => 2026, 'dias_programados' => 10, 'dias_pendientes' => 20]);

    $resumen = $conductor->load(['funcion', 'contratos', 'vacaciones'])->resumenParaDetalle();

    expect($resumen)
        ->nombre->toBe('Chávez Rojas, Luis')
        ->licencia->toBe('Q12345678 — Clase A, categoría IIIb')
        ->nacimiento->toBe('02/11/1979')
        ->foto->toBeNull()
        ->and($resumen['contratos'])->toBe([
            ['tipo' => 'Permanente', 'inicio' => '01/02/2026', 'termino' => '—'],
            ['tipo' => 'Eventual', 'inicio' => '01/01/2026', 'termino' => '31/01/2026'],
        ])
        ->and($resumen['vacaciones'])->toBe([
            ['anio' => 2026, 'programados' => 10, 'pendientes' => 20],
            ['anio' => 2025, 'programados' => 30, 'pendientes' => 0],
        ]);
});

it('el resumen de quien no tiene licencia, dirección, contratos ni vacaciones no falla', function () {
    $persona = Personal::factory()->create(['direccion' => null, 'licencia' => null]);

    $resumen = $persona->load(['funcion', 'contratos', 'vacaciones'])->resumenParaDetalle();

    expect($resumen)
        ->licencia->toBe('—')
        ->direccion->toBe('—')
        ->contratos->toBe([])
        ->vacaciones->toBe([]);
});

it('muestra el listado con los modales de crear, editar y ver, y los botones de cada fila', function () {
    Personal::factory()->create(['nombres' => 'Ana', 'apellido_paterno' => 'Torres']);

    $this->get(route('panel.personal.listado.index'))
        ->assertOk()
        ->assertSee('id="modalPersonal"', false)
        ->assertSee('enctype="multipart/form-data"', false)
        ->assertSee('data-crear="modalPersonal"', false)
        ->assertSee('data-editar="modalPersonal"', false)
        ->assertSee('id="modalPersonalVer"', false)
        ->assertSee('data-ver="modalPersonalVer"', false)
        ->assertSee('data-lista="contratos"', false)
        ->assertSee('data-lista="vacaciones"', false)
        ->assertSee('data-eliminar', false);
});

it('el botón de editar lleva solo los datos de la persona, sin contratos ni vacaciones', function () {
    $persona = Personal::factory()->create(['nombres' => 'Ana']);
    Contrato::factory()->for($persona)->create(['tipo' => 'nombrado']);

    $html = $this->get(route('panel.personal.listado.index'))->assertOk()->getContent();

    preg_match('/data-editar="modalPersonal"\s+data-registro="([^"]*)"/', $html, $coincidencia);
    $registro = json_decode(html_entity_decode($coincidencia[1]), true);

    expect($registro)->toHaveKey('nombres', 'Ana')
        ->not->toHaveKeys(['contratos', 'vacaciones', 'funcion']);
});

it('el listado no consulta de más al cargar contratos y vacaciones de cada persona', function () {
    $consultas = function () {
        DB::flushQueryLog();
        DB::enableQueryLog();
        test()->get(route('panel.personal.listado.index'))->assertOk();

        return count(DB::getQueryLog());
    };

    Personal::factory()->count(2)->create();
    $conDos = $consultas();

    Personal::factory()->count(6)->create()->each(fn (Personal $persona) => Contrato::factory()->for($persona)->create());
    $conOcho = $consultas();

    expect($conOcho)->toBe($conDos);
});

it('ya no hay pantallas de crear, editar ni ver del personal: todo se hace en modales', function () {
    $this->get(route('panel.personal.index'))->assertOk();

    expect(Route::has('panel.personal.listado.create'))->toBeFalse()
        ->and(Route::has('panel.personal.listado.edit'))->toBeFalse()
        ->and(Route::has('panel.personal.listado.show'))->toBeFalse();
});

it('reabre el modal de personal con lo escrito cuando falla la validación', function () {
    Personal::factory()->create(['dni' => '11111111']);

    $this->followingRedirects()
        ->from(route('panel.personal.listado.index'))
        ->post(route('panel.personal.listado.store'), datosDePersonal([
            '_modal' => 'modalPersonal',
            'registro_id' => '',
            'dni' => '11111111',
            'nombres' => 'Nombre que no se debe perder',
        ]))
        ->assertSee('data-reabrir="1"', false)
        ->assertSee('Nombre que no se debe perder');
});
