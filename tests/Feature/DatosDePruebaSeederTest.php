<?php

use App\Models\Asistencia;
use App\Models\Contrato;
use App\Models\Funcion;
use App\Models\Personal;
use App\Models\Vacacion;
use Database\Seeders\DatosDePruebaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;

uses(RefreshDatabase::class);

afterEach(fn () => Carbon::setTestNow());

it('se puede ejecutar varias veces sin duplicar registros', function () {
    $this->seed(DatosDePruebaSeeder::class);
    $conteos = [Personal::count(), Contrato::count(), Vacacion::count(), Asistencia::count(), Funcion::count()];

    $this->seed(DatosDePruebaSeeder::class);

    // La segunda corrida no agrega nada (los totales cambian cuando el equipo amplía los datos de prueba)
    expect([Personal::count(), Contrato::count(), Vacacion::count(), Asistencia::count(), Funcion::count()])->toBe($conteos)
        ->and($conteos[0])->toBeGreaterThan(0);
});

it('los conductores tienen una licencia válida para camión o moto carguera', function () {
    $this->seed(DatosDePruebaSeeder::class);

    $conductores = Personal::whereHas('funcion', fn ($funcion) => $funcion->where('nombre', 'Conductor'))->get();

    expect($conductores)->not->toBeEmpty();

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

it('cada asistencia cae dentro de un contrato vigente y solo las ausencias no tienen hora', function () {
    Carbon::setTestNow('2026-10-15 12:00:00');
    $this->seed(DatosDePruebaSeeder::class);

    foreach (Asistencia::with('personal.contratos')->get() as $asistencia) {
        $vigente = $asistencia->personal->contratos->contains(
            fn (Contrato $contrato) => $contrato->fecha_inicio->lte($asistencia->fecha)
                && ($contrato->fecha_termino === null || $contrato->fecha_termino->gte($asistencia->fecha))
        );

        expect($vigente)->toBeTrue()
            ->and($asistencia->hora_marcado === null)->toBe($asistencia->estado === 'ausente');
    }
});

it('cada vacacion tiene periodo, dias coherentes y cae dentro de un contrato nombrado o permanente', function () {
    $this->seed(DatosDePruebaSeeder::class);

    foreach (Vacacion::with('personal.contratos')->get() as $vacacion) {
        $dias = $vacacion->fecha_inicio->diffInDays($vacacion->fecha_fin) + 1;
        $cubierta = $vacacion->personal->contratos->contains(
            fn (Contrato $contrato) => in_array($contrato->tipo, Contrato::TIPOS_CON_VACACIONES)
                && $contrato->fecha_inicio->lte($vacacion->fecha_inicio)
                && ($contrato->fecha_termino === null || $contrato->fecha_termino->gte($vacacion->fecha_fin))
        );

        expect($vacacion->dias_programados)->toBe((int) $dias)
            ->and($vacacion->dias_programados + $vacacion->dias_pendientes)->toBe(Vacacion::MAXIMO_DIAS_POR_ANIO)
            ->and($vacacion->fecha_inicio->year)->toBe($vacacion->anio)
            ->and($cubierta)->toBeTrue();
    }
});

it('todo el personal sembrado cumple las validaciones de DNI, licencia, email y mayoria de edad', function () {
    $this->seed(DatosDePruebaSeeder::class);

    foreach (Personal::all() as $persona) {
        expect($persona->dni)->toMatch('/^\d{8}$/')
            ->and($persona->email)->toMatch('/^[^@\s]+@[^@\s]+\.[^@\s]+$/')
            ->and($persona->fecha_nacimiento->age)->toBeGreaterThanOrEqual(18);

        if ($persona->licencia !== null) {
            expect($persona->licencia)->toMatch('/^[A-Z]\d{8}$/');
        }
    }
});
