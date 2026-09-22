<?php

use App\Models\Asistencia;
use App\Models\Contrato;
use App\Models\Funcion;
use App\Models\Personal;
use App\Models\Vacacion;
use Database\Seeders\DatosDePruebaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('crea una cuadrilla pequeña con sus contratos, vacaciones y asistencias', function () {
    $this->seed(DatosDePruebaSeeder::class);

    expect(Personal::count())->toBe(10)
        ->and(Contrato::count())->toBe(11)
        ->and(Vacacion::count())->toBe(7)
        ->and(Asistencia::count())->toBe(40)
        ->and(Funcion::pluck('nombre')->all())->toContain('Conductor', 'Ayudante', 'Supervisor', 'Barrendero');
});

it('se puede ejecutar varias veces sin duplicar registros', function () {
    $this->seed(DatosDePruebaSeeder::class);
    $this->seed(DatosDePruebaSeeder::class);

    expect(Personal::count())->toBe(10)
        ->and(Contrato::count())->toBe(11)
        ->and(Vacacion::count())->toBe(7)
        ->and(Asistencia::count())->toBe(40)
        ->and(Funcion::count())->toBe(4);
});

it('los conductores tienen una licencia válida para camión o moto carguera', function () {
    $this->seed(DatosDePruebaSeeder::class);

    $conductores = Personal::whereHas('funcion', fn ($funcion) => $funcion->where('nombre', 'Conductor'))->get();

    expect($conductores)->toHaveCount(4);

    foreach ($conductores as $conductor) {
        expect($conductor->licencia)->not->toBeNull()
            ->and(Personal::CLASES_DE_LICENCIA)->toContain($conductor->licencia_clase)
            ->and(Personal::CATEGORIAS_DE_LICENCIA[$conductor->licencia_categoria])->toContain($conductor->licencia_clase);
    }
});

it('quien no es conductor no lleva licencia', function () {
    $this->seed(DatosDePruebaSeeder::class);

    expect(Personal::whereHas('funcion', fn ($funcion) => $funcion->where('nombre', '!=', 'Conductor'))->whereNotNull('licencia')->count())->toBe(0);
});

it('las vacaciones son solo de personal nombrado o permanente y no pasan de 30 días al año', function () {
    $this->seed(DatosDePruebaSeeder::class);

    $conDerecho = Personal::conDerechoAVacaciones()->pluck('id');

    foreach (Vacacion::all() as $vacacion) {
        expect($conDerecho)->toContain($vacacion->personal_id)
            ->and($vacacion->dias_programados + $vacacion->dias_pendientes)->toBeLessThanOrEqual(Vacacion::MAXIMO_DIAS_POR_ANIO);
    }
});

it('los contratos eventuales tienen fecha de término y no terminan antes de empezar', function () {
    $this->seed(DatosDePruebaSeeder::class);

    $eventuales = Contrato::where('tipo', Contrato::TIPO_EVENTUAL)->get();

    expect($eventuales)->not->toBeEmpty();

    foreach ($eventuales as $contrato) {
        expect($contrato->fecha_termino)->not->toBeNull()
            ->and($contrato->fecha_termino->gte($contrato->fecha_inicio))->toBeTrue();
    }
});

it('cada asistencia cae dentro de un contrato vigente y solo las faltas no tienen hora', function () {
    $this->seed(DatosDePruebaSeeder::class);

    foreach (Asistencia::with('personal.contratos')->get() as $asistencia) {
        $vigente = $asistencia->personal->contratos->contains(
            fn (Contrato $contrato) => $contrato->fecha_inicio->lte($asistencia->fecha)
                && ($contrato->fecha_termino === null || $contrato->fecha_termino->gte($asistencia->fecha))
        );

        expect($vigente)->toBeTrue()
            ->and($asistencia->hora_marcado === null)->toBe($asistencia->estado === 'falta');
    }
});

it('hay una mezcla de presentes, tardanzas y faltas', function () {
    $this->seed(DatosDePruebaSeeder::class);

    $porEstado = Asistencia::pluck('estado')->countBy();

    expect($porEstado['presente'])->toBeGreaterThan(20)
        ->and($porEstado['tardanza'])->toBeGreaterThan(0)
        ->and($porEstado['falta'])->toBeGreaterThan(0);
});
