<?php

use App\Models\Feriado;
use App\Models\Personal;
use Database\Seeders\FeriadoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->actingAs(Personal::factory()->conAccesoPanelWeb()->create());
});

it('muestra la pantalla aunque todavía no haya feriados', function () {
    $this->get(route('panel.feriados.index'))
        ->assertOk()
        ->assertSee('tablaFeriados')
        ->assertViewHas('anios', fn ($anios) => $anios->all() === [now()->year]);

    $this->getJson(route('panel.feriados.index'))->assertOk()->assertJsonCount(0, 'data');
});

it('muestra por defecto los feriados del año actual', function () {
    Feriado::factory()->create(['fecha' => now()->year.'-03-10', 'descripcion' => 'Feriado de este año']);
    Feriado::factory()->create(['fecha' => (now()->year + 1).'-03-10', 'descripcion' => 'Feriado del próximo año']);

    $enLista = collect($this->getJson(route('panel.feriados.index'))->assertOk()->json('data'))->pluck('descripcion')->all();

    expect($enLista)->toBe(['Feriado de este año']);
});

it('filtra por año, incluido todos los años, y busca por descripción', function () {
    Feriado::factory()->create(['fecha' => '2031-03-10', 'descripcion' => 'Día del Vecino']);
    Feriado::factory()->create(['fecha' => '2032-03-10', 'descripcion' => 'Día del Reciclaje']);

    expect(feriadosEnLista(['anio' => 2031]))->toBe(['Día del Vecino'])
        ->and(feriadosEnLista(['anio' => 0]))->toBe(['Día del Vecino', 'Día del Reciclaje'])
        ->and(feriadosEnLista(['anio' => 0, 'q' => 'Reciclaje']))->toBe(['Día del Reciclaje']);
});

it('registra un feriado activo', function () {
    $this->post(route('panel.feriados.store'), ['fecha' => '2031-05-15', 'descripcion' => 'Día de la Comunidad', 'activo' => 1])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('panel.feriados.index', ['anio' => '2031']));

    $this->assertDatabaseHas('feriados', ['fecha' => '2031-05-15', 'descripcion' => 'Día de la Comunidad', 'activo' => true]);
});

it('registra el feriado como activo: el estado se cambia desde la fila, no en el formulario', function () {
    $this->post(route('panel.feriados.store'), ['fecha' => '2031-05-15', 'descripcion' => 'Día de la Comunidad']);

    expect(Feriado::firstOrFail()->activo)->toBeTrue();
});

it('editar un feriado no le cambia el estado', function () {
    $feriado = Feriado::factory()->create(['fecha' => '2031-05-15', 'activo' => false]);

    $this->put(route('panel.feriados.update', $feriado), ['fecha' => '2031-05-15', 'descripcion' => 'Nuevo nombre']);

    expect($feriado->fresh())
        ->descripcion->toBe('Nuevo nombre')
        ->activo->toBeFalse();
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

// Tarjetas de resumen -----------------------------------------------------------------

/**
 * Lee el número de una tarjeta de la pantalla de feriados.
 */
function numeroDeTarjeta(string $html, string $tarjeta): string
{
    preg_match('/data-tarjeta="'.$tarjeta.'">\s*(\d+)\s*</', $html, $coincidencia);

    return $coincidencia[1] ?? 'no encontrada';
}

it('las tarjetas cuentan el total, los activos, los próximos y los del año actual', function () {
    Feriado::factory()->create(['fecha' => now()->addDays(5)->toDateString()]);                 // próximo, activo
    Feriado::factory()->create(['fecha' => now()->addDays(60)->toDateString()]);                // próximo, activo
    Feriado::factory()->create(['fecha' => now()->addDays(200)->toDateString()]);               // activo pero lejano
    Feriado::factory()->inactivo()->create(['fecha' => now()->addDays(10)->toDateString()]);    // inactivo: no cuenta como próximo
    Feriado::factory()->create(['fecha' => now()->subDays(10)->toDateString()]);                // ya pasó

    $html = $this->get(route('panel.feriados.index'))->assertOk()->getContent();

    expect(numeroDeTarjeta($html, 'total'))->toBe('5')
        ->and(numeroDeTarjeta($html, 'activos'))->toBe('4')
        ->and(numeroDeTarjeta($html, 'proximos'))->toBe('2')
        ->and(numeroDeTarjeta($html, 'anio'))->toBe((string) now()->year);
});

it('el límite de los próximos es de 90 días, contando el día 90 y sin contar el pasado', function () {
    Feriado::factory()->create(['fecha' => now()->toDateString()]);
    Feriado::factory()->create(['fecha' => now()->addDays(90)->toDateString()]);
    Feriado::factory()->create(['fecha' => now()->addDays(91)->toDateString()]);
    Feriado::factory()->create(['fecha' => now()->subDay()->toDateString()]);

    expect(numeroDeTarjeta($this->get(route('panel.feriados.index'))->getContent(), 'proximos'))->toBe('2');
});

it('la tarjeta de próximos dice cuál es el siguiente feriado activo', function () {
    Feriado::factory()->inactivo()->create(['fecha' => now()->addDays(2)->toDateString(), 'descripcion' => 'Feriado apagado']);
    Feriado::factory()->create(['fecha' => now()->addDays(20)->toDateString(), 'descripcion' => 'Feriado Lejano']);
    Feriado::factory()->create(['fecha' => now()->addDays(7)->toDateString(), 'descripcion' => 'Feriado Cercano']);

    $this->get(route('panel.feriados.index'))
        ->assertOk()
        ->assertSee('Siguiente: '.now()->addDays(7)->format('d/m/Y').' · Feriado Cercano')
        ->assertDontSee('Siguiente: '.now()->addDays(2)->format('d/m/Y'));
});

it('sin feriados por venir la tarjeta lo dice y todo vale cero', function () {
    $html = $this->get(route('panel.feriados.index'))->assertOk()->assertSee('No hay feriados activos por venir')->getContent();

    expect(numeroDeTarjeta($html, 'total'))->toBe('0')
        ->and(numeroDeTarjeta($html, 'activos'))->toBe('0')
        ->and(numeroDeTarjeta($html, 'proximos'))->toBe('0');
});

it('las tarjetas no cambian con el filtro de año de la lista', function () {
    Feriado::factory()->create(['fecha' => '2031-05-15']);
    Feriado::factory()->create(['fecha' => '2032-05-15']);

    foreach ([2031, 2032, 0] as $anio) {
        $html = $this->get(route('panel.feriados.index', ['anio' => $anio]))->getContent();

        expect(numeroDeTarjeta($html, 'total'))->toBe('2');
    }
});

it('muestra el rótulo de cada tarjeta y cuenta los feriados cargados del año actual', function () {
    Feriado::factory()->create(['fecha' => now()->year.'-03-03']);
    Feriado::factory()->create(['fecha' => now()->year.'-04-04']);

    $this->get(route('panel.feriados.index'))
        ->assertOk()
        ->assertSeeInOrder(['Total Feriados', 'Feriados Activos', 'Próximos Feriados', 'Año Actual'])
        ->assertSee('2 feriados cargados');
});

// Filtros por fechas y estado, y columna de creación ---------------------------------

/**
 * Descripciones de los feriados que muestra la lista con esos filtros.
 *
 * @param  array<string, mixed>  $filtros
 * @return array<int, string>
 */
function feriadosEnLista(array $parametros): array
{
    return collect(test()->getJson(route('panel.feriados.index', $parametros + ['anio' => 0]))->assertOk()->json('data'))->pluck('descripcion')->all();
}

it('filtra por rango de fechas, con los extremos incluidos', function () {
    foreach (['2031-01-10' => 'Enero', '2031-02-10' => 'Febrero', '2031-03-10' => 'Marzo', '2031-04-10' => 'Abril'] as $fecha => $descripcion) {
        Feriado::factory()->create(['fecha' => $fecha, 'descripcion' => $descripcion]);
    }

    expect(feriadosEnLista(['desde' => '2031-02-10', 'hasta' => '2031-03-10']))->toBe(['Febrero', 'Marzo'])
        ->and(feriadosEnLista(['desde' => '2031-03-11']))->toBe(['Abril'])
        ->and(feriadosEnLista(['hasta' => '2031-01-31']))->toBe(['Enero'])
        ->and(feriadosEnLista([]))->toBe(['Enero', 'Febrero', 'Marzo', 'Abril']);
});

it('con un rango de fechas el filtro por año no aplica', function () {
    Feriado::factory()->create(['fecha' => '2031-06-01', 'descripcion' => 'De 2031']);
    Feriado::factory()->create(['fecha' => '2032-06-01', 'descripcion' => 'De 2032']);

    $respuesta = $this->getJson(route('panel.feriados.index', ['anio' => 2031, 'desde' => '2032-01-01', 'hasta' => '2032-12-31']))->assertOk();

    expect(collect($respuesta->json('data'))->pluck('descripcion')->all())->toBe(['De 2032'])
        ->and($respuesta->json('anio'))->toBe(0);
});

it('filtra por estado', function () {
    Feriado::factory()->create(['fecha' => '2031-01-10', 'descripcion' => 'Prendido']);
    Feriado::factory()->inactivo()->create(['fecha' => '2031-02-10', 'descripcion' => 'Apagado']);

    expect(feriadosEnLista(['estado' => 'activo']))->toBe(['Prendido'])
        ->and(feriadosEnLista(['estado' => 'inactivo']))->toBe(['Apagado'])
        ->and(feriadosEnLista(['estado' => '']))->toBe(['Prendido', 'Apagado']);
});

it('combina los filtros entre sí y con la búsqueda por descripción', function () {
    Feriado::factory()->create(['fecha' => '2031-01-10', 'descripcion' => 'Día del Vecino']);
    Feriado::factory()->inactivo()->create(['fecha' => '2031-01-20', 'descripcion' => 'Día del Vecino inactivo']);
    Feriado::factory()->create(['fecha' => '2031-05-10', 'descripcion' => 'Día del Reciclaje']);

    expect(feriadosEnLista(['desde' => '2031-01-01', 'hasta' => '2031-01-31', 'estado' => 'activo', 'q' => 'Vecino']))->toBe(['Día del Vecino'])
        ->and(feriadosEnLista(['q' => 'Vecino', 'estado' => 'inactivo']))->toBe(['Día del Vecino inactivo']);
});

it('un rango al revés o una fecha mal escrita se ignora y se avisa', function () {
    Feriado::factory()->create(['fecha' => '2031-01-10', 'descripcion' => 'Uno']);
    Feriado::factory()->create(['fecha' => '2031-12-10', 'descripcion' => 'Dos']);

    $respuesta = $this->getJson(route('panel.feriados.index', ['anio' => 0, 'desde' => '2031-06-01', 'hasta' => '2031-01-01']))
        ->assertOk()
        ->assertJsonPath('erroresDeFiltro.0', 'La fecha «hasta» debe ser igual o posterior a «desde».');

    // la fecha «desde» válida sí aplica; la «hasta» inválida se descarta
    expect(collect($respuesta->json('data'))->pluck('descripcion')->all())->toBe(['Dos']);

    $invalidos = $this->getJson(route('panel.feriados.index', ['anio' => 0, 'desde' => 'no-es-fecha', 'estado' => 'raro']))
        ->assertOk()
        ->assertJsonCount(2, 'data');

    expect($invalidos->json('erroresDeFiltro'))->toContain('La fecha «desde» no es válida.', 'El estado debe ser Activo o Inactivo.');
});

it('los filtros se conservan en el formulario y se puede quitarlos', function () {
    Feriado::factory()->create(['fecha' => '2031-01-10']);

    $this->get(route('panel.feriados.index', ['anio' => 0, 'desde' => '2031-01-01', 'hasta' => '2031-01-31', 'estado' => 'activo']))
        ->assertOk()
        ->assertSee('value="2031-01-01"', false)
        ->assertSee('value="2031-01-31"', false)
        ->assertSee('<option value="activo" selected>Activo</option>', false)
        ->assertSee('title="Quitar filtros"', false);
});

it('la tabla trae todos los feriados que cumplen los filtros, sin paginar', function () {
    foreach (range(1, 25) as $dia) {
        Feriado::factory()->create(['fecha' => now()->setDate(2031, 5, 1)->addDays($dia)->toDateString()]);
    }

    expect(feriadosEnLista(['anio' => 0, 'estado' => 'activo', 'desde' => '2031-05-01']))->toHaveCount(25);
});

it('la lista muestra cuándo se creó cada feriado', function () {
    $feriado = Feriado::factory()->create(['fecha' => now()->year.'-03-03']);

    $this->get(route('panel.feriados.index'))->assertOk()->assertSee('Creación');

    $this->getJson(route('panel.feriados.index'))
        ->assertOk()
        ->assertJsonPath('data.0.creacion.mostrar', $feriado->created_at->format('d/m/Y').' '.$feriado->created_at->format('H:i'));
});

it('guarda, actualiza, cambia el estado y elimina por JSON, y las tarjetas se repintan con el resumen', function () {
    $this->postJson(route('panel.feriados.store'), ['fecha' => '2031-05-01', 'descripcion' => 'Día del Trabajo', 'activo' => '1'])
        ->assertCreated()->assertJsonStructure(['message']);
    $this->postJson(route('panel.feriados.store'), ['fecha' => '2031-05-01', 'descripcion' => 'Repetido'])
        ->assertUnprocessable()->assertJsonValidationErrors('fecha');

    $feriado = Feriado::firstOrFail();
    $this->putJson(route('panel.feriados.update', $feriado), ['fecha' => '2031-05-01', 'descripcion' => 'Día del Trabajo 2', 'activo' => '1'])->assertOk();
    expect($feriado->fresh()->descripcion)->toBe('Día del Trabajo 2');

    $this->patchJson(route('panel.feriados.estado', $feriado))->assertOk()->assertJson(['activo' => false]);
    $this->getJson(route('panel.feriados.index', ['anio' => 0]))->assertOk()
        ->assertJsonPath('resumen.total', 1)
        ->assertJsonPath('resumen.activos', 0);

    $this->deleteJson(route('panel.feriados.destroy', $feriado))->assertOk()->assertJsonStructure(['message']);
    $this->assertModelMissing($feriado);
});
