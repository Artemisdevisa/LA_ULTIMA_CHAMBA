<?php

use App\Models\Funcion;
use App\Models\Personal;
use App\Models\Programacion;
use App\Models\Recorrido;
use App\Models\Turno;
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
 * @param  array<string, mixed>  $atributos
 */
function programacionParaFiltros(array $atributos = []): Programacion
{
    $conductor = Personal::factory()->create(['funcion_id' => Funcion::where('nombre', 'Conductor')->value('id')]);

    $programacion = Programacion::create(array_merge([
        'estado' => 'pendiente',
        'zona_id' => Zona::factory()->create()->id,
        'vehiculo_id' => Vehiculo::factory()->create()->id,
        'conductor_id' => $conductor->id,
        'turno_id' => Turno::firstOrCreate(['nombre' => 'Mañana'], ['hora_inicio' => '07:00', 'hora_fin' => '15:00'])->id,
        'dias_semana' => ['Lunes'],
        'fecha_inicio' => '2031-07-01',
        'fecha_termino' => '2031-07-31',
    ], $atributos));

    // La lista muestra una línea por día de recolección (recorrido): sin ellas la programación no aparece
    foreach ([$programacion->fecha_inicio, $programacion->fecha_termino] as $fecha) {
        Recorrido::create([
            'programacion_id' => $programacion->id,
            'conductor_id' => $programacion->conductor_id,
            'fecha_ejecucion' => $fecha->toDateString(),
            'estado' => 'pendiente',
        ]);
    }

    return $programacion;
}

/**
 * @param  array<string, mixed>  $parametros
 * @return list<int>
 */
function idsEnLista(array $parametros): array
{
    return test()->get(route('panel.programaciones.index', $parametros))->assertOk()
        ->viewData('filas')->pluck('programacion_id')->unique()->sort()->values()->all();
}

/**
 * Programación con su primer día ya completado (el estado que se filtra es el del día).
 */
function programacionConDiaCompletado(): Programacion
{
    $programacion = programacionParaFiltros();
    $programacion->recorridos()->orderBy('fecha_ejecucion')->first()->update(['estado' => 'completado']);

    return $programacion;
}

it('filtra por zona, turno y estado', function () {
    $zona = Zona::factory()->create();
    $tarde = Turno::create(['nombre' => 'Tarde', 'hora_inicio' => '15:00', 'hora_fin' => '22:00']);
    $a = programacionParaFiltros(['zona_id' => $zona->id]);
    $b = programacionParaFiltros(['turno_id' => $tarde->id]);
    $c = programacionConDiaCompletado();

    expect(idsEnLista(['zona_id' => $zona->id]))->toBe([$a->id])
        ->and(idsEnLista(['turno_id' => $tarde->id]))->toBe([$b->id])
        ->and(idsEnLista(['estado' => 'completado']))->toBe([$c->id])
        ->and(idsEnLista([]))->toHaveCount(3);
});

it('filtra por fechas mostrando las programaciones cuyo período toca el rango', function () {
    $julio = programacionParaFiltros();
    $agosto = programacionParaFiltros(['fecha_inicio' => '2031-08-01', 'fecha_termino' => '2031-08-31']);

    expect(idsEnLista(['desde' => '2031-08-15']))->toBe([$agosto->id])
        ->and(idsEnLista(['hasta' => '2031-07-15']))->toBe([$julio->id])
        ->and(idsEnLista(['desde' => '2031-07-31', 'hasta' => '2031-08-01']))->toBe([$julio->id, $agosto->id]);
});

it('la búsqueda por texto se combina con los demás filtros', function () {
    $zona = Zona::factory()->create();
    $a = programacionParaFiltros(['zona_id' => $zona->id, 'vehiculo_id' => Vehiculo::factory()->create(['placa' => 'ABC-123'])->id]);
    programacionParaFiltros(['vehiculo_id' => Vehiculo::factory()->create(['placa' => 'ABC-999'])->id]);

    expect(idsEnLista(['q' => 'ABC', 'zona_id' => $zona->id]))->toBe([$a->id]);
});

it('un filtro inválido se ignora y se avisa', function () {
    programacionParaFiltros();

    $this->get(route('panel.programaciones.index', ['estado' => 'inventado', 'desde' => '2031-07-10', 'hasta' => '2031-07-01']))
        ->assertOk()
        ->assertSee('Se ignoró un filtro:')
        ->assertSee('El estado elegido no es válido.')
        ->assertViewHas('programaciones', fn ($p) => $p->count() === 1);
});

it('exporta a CSV solo lo filtrado, sin paginar', function () {
    foreach (range(1, 12) as $i) {
        programacionParaFiltros();
    }
    programacionConDiaCompletado();

    $todo = $this->get(route('panel.programaciones.exportar'))->assertOk();
    $filtrado = $this->get(route('panel.programaciones.exportar', ['estado' => 'completado']))->assertOk();

    expect($todo->headers->get('content-disposition'))->toContain('.csv')
        ->and(substr_count($todo->streamedContent(), "\n"))->toBe(14)
        ->and(substr_count($filtrado->streamedContent(), "\n"))->toBe(2);
});

it('la vista de impresión muestra las programaciones filtradas', function () {
    programacionConDiaCompletado();
    programacionParaFiltros();

    $this->get(route('panel.programaciones.imprimir', ['estado' => 'completado']))
        ->assertOk()
        ->assertSee('1 registro');
});
