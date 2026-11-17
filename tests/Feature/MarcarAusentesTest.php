<?php

use App\Models\Asistencia;
use App\Models\Contrato;
use App\Models\Personal;
use App\Models\Programacion;
use App\Models\TipoVehiculo;
use App\Models\Turno;
use App\Models\Vacacion;
use App\Models\Vehiculo;
use App\Models\Zona;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;

uses(RefreshDatabase::class);

beforeEach(function () {
    // Lunes 5 de octubre de 2026: termina el turno de la tarde (15:00).
    Carbon::setTestNow('2026-10-05 15:00:00');

    $this->turnoTarde = Turno::create(['nombre' => 'Tarde', 'hora_inicio' => '07:00', 'hora_fin' => '15:00']);
    $this->conductor = Personal::factory()->create();
    Contrato::factory()->for($this->conductor)->create(['fecha_inicio' => '2026-01-01']);

    Programacion::create([
        'zona_id' => Zona::factory()->create()->id,
        'vehiculo_id' => Vehiculo::factory()->create(['tipo_vehiculo_id' => TipoVehiculo::create(['nombre' => 'Camión', 'descripcion' => 'Prueba', 'estado' => true])->id])->id,
        'conductor_id' => $this->conductor->id,
        'turno_id' => $this->turnoTarde->id,
        'dias_semana' => ['Lunes'],
        'fecha_inicio' => '2026-01-01',
        'fecha_termino' => '2026-12-31',
    ]);
});

afterEach(fn () => Carbon::setTestNow());

it('marca ausente al personal programado que no marcó en el turno que acaba de terminar', function () {
    $this->artisan('asistencias:marcar-ausentes')->assertSuccessful();

    $this->assertDatabaseHas('asistencias', [
        'personal_id' => $this->conductor->id,
        'fecha' => '2026-10-05',
        'estado' => 'ausente',
        'turno_id' => $this->turnoTarde->id,
        'hora_marcado' => null,
        'tipo' => null,
    ]);
});

it('no vuelve a marcar ausente si el comando se ejecuta de nuevo', function () {
    $this->artisan('asistencias:marcar-ausentes');
    $this->artisan('asistencias:marcar-ausentes');

    expect(Asistencia::where('personal_id', $this->conductor->id)->count())->toBe(1);
});

it('no marca ausente a quien ya registró entrada en ese turno', function () {
    Asistencia::factory()->for($this->conductor)->create([
        'fecha' => '2026-10-05',
        'hora_marcado' => '07:05',
        'tipo' => Asistencia::TIPO_ENTRADA,
        'turno_id' => $this->turnoTarde->id,
    ]);

    $this->artisan('asistencias:marcar-ausentes');

    expect(Asistencia::where('estado', 'ausente')->count())->toBe(0);
});

it('no marca ausente a quien está de vacaciones ese día', function () {
    Vacacion::factory()->for($this->conductor)->create([
        'fecha_inicio' => '2026-10-01',
        'fecha_fin' => '2026-10-10',
    ]);

    $this->artisan('asistencias:marcar-ausentes');

    expect(Asistencia::count())->toBe(0);
});

it('no marca ausente a quien no tiene contrato vigente', function () {
    Contrato::query()->update(['activo' => false]);

    $this->artisan('asistencias:marcar-ausentes');

    expect(Asistencia::count())->toBe(0);
});

it('no marca ausente a quien no está programado para ese día', function () {
    Programacion::query()->update(['dias_semana' => ['Martes']]);

    $this->artisan('asistencias:marcar-ausentes');

    expect(Asistencia::count())->toBe(0);
});
