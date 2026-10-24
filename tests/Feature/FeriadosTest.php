<?php

use App\Models\Feriado;
use App\Models\User;
use Database\Seeders\FeriadoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->actingAs(User::factory()->create());
});

it('muestra la pantalla aunque todavía no haya feriados', function () {
    $this->get(route('panel.feriados.index'))
        ->assertOk()
        ->assertSee('No hay feriados registrados')
        ->assertViewHas('anios', fn ($anios) => $anios->all() === [now()->year]);
});

it('muestra por defecto los feriados del año actual', function () {
    Feriado::factory()->create(['fecha' => now()->year.'-03-10', 'descripcion' => 'Feriado de este año']);
    Feriado::factory()->create(['fecha' => (now()->year + 1).'-03-10', 'descripcion' => 'Feriado del próximo año']);

    $this->get(route('panel.feriados.index'))
        ->assertOk()
        ->assertSee('Feriado de este año')
        ->assertDontSee('Feriado del próximo año');
});

it('filtra por año, incluido todos los años, y busca por descripción', function () {
    Feriado::factory()->create(['fecha' => '2031-03-10', 'descripcion' => 'Día del Vecino']);
    Feriado::factory()->create(['fecha' => '2032-03-10', 'descripcion' => 'Día del Reciclaje']);

    $this->get(route('panel.feriados.index', ['anio' => 2031]))
        ->assertSee('Día del Vecino')->assertDontSee('Día del Reciclaje');

    $this->get(route('panel.feriados.index', ['anio' => 0]))
        ->assertSee('Día del Vecino')->assertSee('Día del Reciclaje');

    $this->get(route('panel.feriados.index', ['anio' => 0, 'q' => 'Reciclaje']))
        ->assertSee('Día del Reciclaje')->assertDontSee('Día del Vecino');
});

it('registra un feriado activo', function () {
    $this->post(route('panel.feriados.store'), ['fecha' => '2031-05-15', 'descripcion' => 'Día de la Comunidad', 'activo' => 1])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('panel.feriados.index', ['anio' => '2031']));

    $this->assertDatabaseHas('feriados', ['fecha' => '2031-05-15', 'descripcion' => 'Día de la Comunidad', 'activo' => true]);
});

it('registra el feriado como inactivo si no se marca el estado', function () {
    $this->post(route('panel.feriados.store'), ['fecha' => '2031-05-15', 'descripcion' => 'Día de la Comunidad']);

    expect(Feriado::firstOrFail()->activo)->toBeFalse();
});

it('valida los datos del feriado', function (array $datos, string $campo) {
    $this->post(route('panel.feriados.store'), $datos)->assertSessionHasErrors($campo);

    expect(Feriado::count())->toBe(0);
})->with([
    'sin fecha' => [['descripcion' => 'Algo'], 'fecha'],
    'fecha inválida' => [['fecha' => '2031-02-31', 'descripcion' => 'Algo'], 'fecha'],
    'fecha con otro formato' => [['fecha' => '15/05/2031', 'descripcion' => 'Algo'], 'fecha'],
    'año absurdo' => [['fecha' => '1850-01-01', 'descripcion' => 'Algo'], 'fecha'],
    'sin descripción' => [['fecha' => '2031-05-15'], 'descripcion'],
    'descripción muy corta' => [['fecha' => '2031-05-15', 'descripcion' => 'ab'], 'descripcion'],
    'descripción muy larga' => [['fecha' => '2031-05-15', 'descripcion' => str_repeat('a', 151)], 'descripcion'],
]);

it('no permite dos feriados en la misma fecha', function () {
    Feriado::factory()->create(['fecha' => '2031-05-15']);

    $this->post(route('panel.feriados.store'), ['fecha' => '2031-05-15', 'descripcion' => 'Repetido'])
        ->assertSessionHasErrors('fecha');
});

it('actualiza un feriado conservando su propia fecha', function () {
    $feriado = Feriado::factory()->create(['fecha' => '2031-05-15', 'descripcion' => 'Original']);

    $this->put(route('panel.feriados.update', $feriado), ['fecha' => '2031-05-15', 'descripcion' => 'Editado', 'activo' => 1])
        ->assertSessionHasNoErrors();

    expect($feriado->refresh()->descripcion)->toBe('Editado');
});

it('no permite mover un feriado a una fecha que ya tiene otro', function () {
    Feriado::factory()->create(['fecha' => '2031-05-16']);
    $feriado = Feriado::factory()->create(['fecha' => '2031-05-15']);

    $this->put(route('panel.feriados.update', $feriado), ['fecha' => '2031-05-16', 'descripcion' => 'Choca'])
        ->assertSessionHasErrors('fecha');
});

it('elimina un feriado', function () {
    $feriado = Feriado::factory()->create();

    $this->delete(route('panel.feriados.destroy', $feriado))->assertSessionHasNoErrors();

    $this->assertModelMissing($feriado);
});

it('alterna el estado del feriado', function () {
    $feriado = Feriado::factory()->create(['activo' => true]);

    $this->patchJson(route('panel.feriados.estado', $feriado))->assertOk()->assertJson(['activo' => false]);
    $this->patchJson(route('panel.feriados.estado', $feriado))->assertOk()->assertJson(['activo' => true]);
});

// Cargar feriados ----------------------------------------------------------

it('carga los feriados nacionales del año actual', function () {
    $this->post(route('panel.feriados.cargar'))->assertRedirect(route('panel.feriados.index', ['anio' => now()->year]));

    $esperados = Feriado::oficialesDelAnio(now()->year);

    expect(Feriado::count())->toBe(16)
        ->and(Feriado::whereYear('fecha', now()->year)->count())->toBe(16)
        ->and(Feriado::where('activo', false)->count())->toBe(0)
        ->and(Feriado::whereDate('fecha', now()->year.'-07-28')->value('descripcion'))->toBe('Fiestas Patrias')
        ->and($esperados)->toHaveCount(16);
});

it('no duplica ni reactiva feriados al cargar de nuevo', function () {
    $anio = now()->year;
    Feriado::factory()->inactivo()->create(['fecha' => "{$anio}-12-25", 'descripcion' => 'Navidad (desactivada a propósito)']);

    $this->post(route('panel.feriados.cargar'));
    $this->post(route('panel.feriados.cargar'))->assertSessionHas('exito', "Los feriados del {$anio} ya estaban cargados.");

    expect(Feriado::count())->toBe(16);

    $navidad = Feriado::whereDate('fecha', "{$anio}-12-25")->firstOrFail();
    expect($navidad->activo)->toBeFalse()->and($navidad->descripcion)->toBe('Navidad (desactivada a propósito)');
});

it('calcula Jueves y Viernes Santo con la Pascua de cada año', function (int $anio, string $jueves, string $viernes) {
    $feriados = Feriado::oficialesDelAnio($anio);

    expect($feriados[$jueves])->toBe('Jueves Santo')
        ->and($feriados[$viernes])->toBe('Viernes Santo');
})->with([
    '2024' => [2024, '2024-03-28', '2024-03-29'],
    '2025' => [2025, '2025-04-17', '2025-04-18'],
    '2026' => [2026, '2026-04-02', '2026-04-03'],
    '2027' => [2027, '2027-03-25', '2027-03-26'],
]);

// Reglas para la programación ---------------------------------------------

it('solo considera los feriados activos', function () {
    Feriado::factory()->create(['fecha' => '2031-05-15']);
    Feriado::factory()->inactivo()->create(['fecha' => '2031-05-16']);

    expect(Feriado::esFeriado('2031-05-15'))->toBeTrue()
        ->and(Feriado::esFeriado('2031-05-16'))->toBeFalse()
        ->and(Feriado::esFeriado('2031-05-17'))->toBeFalse()
        ->and(Feriado::activosEntre('2031-05-01', '2031-05-31')->pluck('fecha')->map->toDateString()->all())->toBe(['2031-05-15']);
});

it('muestra la pantalla de feriados en el menú del panel', function () {
    $this->get(route('panel.dashboard'))->assertOk()->assertSee(route('panel.feriados.index'));
});

it('el seeder carga los feriados del año actual y del siguiente sin duplicarlos', function () {
    $this->seed(FeriadoSeeder::class);
    $this->seed(FeriadoSeeder::class);

    expect(Feriado::count())->toBe(32)
        ->and(Feriado::whereYear('fecha', now()->year)->count())->toBe(16)
        ->and(Feriado::whereYear('fecha', now()->year + 1)->count())->toBe(16);
});

it('el seeder general también carga los feriados', function () {
    $this->seed();

    expect(Feriado::count())->toBe(32);
});

// Cargar feriados de cualquier año ---------------------------------------------

it('carga los feriados del año que se elija', function () {
    $this->post(route('panel.feriados.cargar'), ['anio' => 2028])
        ->assertRedirect(route('panel.feriados.index', ['anio' => 2028]))
        ->assertSessionHas('exito', 'Se cargaron 16 feriados del 2028.');

    expect(Feriado::whereYear('fecha', 2028)->count())->toBe(16)
        ->and(Feriado::whereYear('fecha', now()->year)->count())->toBe(0)
        ->and(Feriado::whereDate('fecha', '2028-07-28')->value('descripcion'))->toBe('Fiestas Patrias');
});

it('puede cargar varios años seguidos sin mezclar ni duplicar', function () {
    foreach ([2027, 2028, 2029, 2027] as $anio) {
        $this->post(route('panel.feriados.cargar'), ['anio' => $anio]);
    }

    expect(Feriado::count())->toBe(48)
        ->and(Feriado::whereYear('fecha', 2027)->count())->toBe(16)
        ->and(Feriado::whereYear('fecha', 2029)->count())->toBe(16);
});

it('avisa cuando el año elegido ya estaba cargado', function () {
    $this->post(route('panel.feriados.cargar'), ['anio' => 2030]);

    $this->post(route('panel.feriados.cargar'), ['anio' => 2030])
        ->assertSessionHas('exito', 'Los feriados del 2030 ya estaban cargados.');
});

it('carga el año actual si no se indica ninguno', function () {
    $this->post(route('panel.feriados.cargar'))->assertRedirect(route('panel.feriados.index', ['anio' => now()->year]));

    expect(Feriado::whereYear('fecha', now()->year)->count())->toBe(16);
});

it('rechaza un año fuera de rango o que no es un año', function (mixed $anio) {
    $this->post(route('panel.feriados.cargar'), ['anio' => $anio])->assertSessionHasErrors('anio');

    expect(Feriado::count())->toBe(0);
})->with(['muy antiguo' => [1999], 'muy lejano' => [2101], 'texto' => ['abc'], 'decimal' => ['2028.5']]);

it('el botón de cargar permite elegir el año', function () {
    $this->get(route('panel.feriados.index'))
        ->assertOk()
        ->assertSee("input: 'select'", false)
        ->assertSee('name="anio" id="anioParaCargar"', false);
});
