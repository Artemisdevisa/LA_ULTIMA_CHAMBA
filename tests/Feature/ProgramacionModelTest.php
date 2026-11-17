<?php

use App\Models\CoordenadaRecorrido;
use App\Models\Personal;
use App\Models\Programacion;
use App\Models\Recorrido;
use App\Models\Turno;
use App\Models\Vehiculo;
use App\Models\Zona;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('crea un turno con timestamps en espanol', function () {
    $turno = Turno::create([
        'nombre' => 'Mañana',
        'hora_inicio' => '06:00:00',
        'hora_fin' => '14:00:00',
    ]);

    expect($turno->getTable())->toBe('turnos')
        ->and($turno->id)->not->toBeNull()
        ->and($turno->nombre)->toBe('Mañana')
        ->and($turno->creado_en)->not->toBeNull()
        ->and($turno->actualizado_en)->not->toBeNull();
});

it('crea una programacion y relaciona correctamente con turno, vehiculo y personal', function () {
    $turno = Turno::create([
        'nombre' => 'Tarde',
        'hora_inicio' => '14:00:00',
        'hora_fin' => '22:00:00',
    ]);

    $vehiculo = Vehiculo::factory()->create();
    $conductor = Personal::factory()->create();
    $ayudante = Personal::factory()->create();

    $programacion = Programacion::create([
        'zona_id' => Zona::factory()->create()->id,
        'vehiculo_id' => $vehiculo->id,
        'conductor_id' => $conductor->id,
        'ayudante_id' => $ayudante->id,
        'turno_id' => $turno->id,
        'dias_semana' => 'L-M-V',
        'fecha_inicio' => '2026-10-01',
        'fecha_termino' => '2026-12-31',
    ]);

    expect($programacion->getTable())->toBe('programaciones')
        ->and($programacion->turno->id)->toBe($turno->id)
        ->and($programacion->vehiculo->id)->toBe($vehiculo->id)
        ->and($programacion->vehiculo->getTable())->toBe('vehicle')
        ->and($programacion->conductor->id)->toBe($conductor->id)
        ->and($programacion->conductor->getTable())->toBe('personal')
        ->and($programacion->ayudante->id)->toBe($ayudante->id)
        ->and($programacion->ayudante->getTable())->toBe('personal');
});

it('crea un recorrido y sus coordenadas asociadas', function () {
    $turno = Turno::create([
        'nombre' => 'Noche',
        'hora_inicio' => '22:00:00',
        'hora_fin' => '06:00:00',
    ]);

    $vehiculo = Vehiculo::factory()->create();
    $conductor = Personal::factory()->create();

    $programacion = Programacion::create([
        'zona_id' => Zona::factory()->create()->id,
        'vehiculo_id' => $vehiculo->id,
        'conductor_id' => $conductor->id,
        'ayudante_id' => null,
        'turno_id' => $turno->id,
        'dias_semana' => 'L-M-M-J-V',
        'fecha_inicio' => '2026-10-01',
        'fecha_termino' => '2026-10-31',
    ]);

    $recorrido = Recorrido::create([
        'programacion_id' => $programacion->id,
        'fecha_ejecucion' => '2026-10-02',
        'estado' => 'en_proceso',
        'hora_inicio_real' => now(),
        'hora_fin_real' => null,
        'conductor_id' => $conductor->id,
        'ayudante_id' => null,
    ]);

    $coordenada = CoordenadaRecorrido::create([
        'recorrido_id' => $recorrido->id,
        'latitud' => -12.0463740,
        'longitud' => -77.0427930,
        'registrado_en' => now(),
    ]);

    expect($recorrido->getTable())->toBe('recorridos')
        ->and($recorrido->programacion->id)->toBe($programacion->id)
        ->and($recorrido->conductor->id)->toBe($conductor->id)
        ->and($coordenada->getTable())->toBe('coordenadas_recorrido')
        ->and($coordenada->recorrido->id)->toBe($recorrido->id)
        ->and($recorrido->coordenadas)->toHaveCount(1);
});

it('aplica el constraint unique en recorridos', function () {
    $turno = Turno::create([
        'nombre' => 'Madrugada',
        'hora_inicio' => '04:00:00',
        'hora_fin' => '12:00:00',
    ]);

    $vehiculo = Vehiculo::factory()->create();
    $conductor = Personal::factory()->create();

    $programacion = Programacion::create([
        'zona_id' => Zona::factory()->create()->id,
        'vehiculo_id' => $vehiculo->id,
        'conductor_id' => $conductor->id,
        'ayudante_id' => null,
        'turno_id' => $turno->id,
        'dias_semana' => 'S-D',
        'fecha_inicio' => '2026-10-01',
        'fecha_termino' => '2026-10-31',
    ]);

    Recorrido::create([
        'programacion_id' => $programacion->id,
        'fecha_ejecucion' => '2026-10-05',
        'conductor_id' => $conductor->id,
    ]);

    expect(fn () => Recorrido::create([
        'programacion_id' => $programacion->id,
        'fecha_ejecucion' => '2026-10-05',
        'conductor_id' => $conductor->id,
    ]))->toThrow(QueryException::class);
});
