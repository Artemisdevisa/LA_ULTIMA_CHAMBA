<?php

use App\Models\Asistencia;
use App\Models\Funcion;
use App\Models\Personal;
use App\Models\Programacion;
use App\Models\Recorrido;
use App\Models\Turno;
use App\Models\Vehiculo;
use App\Models\Zona;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;

uses(RefreshDatabase::class);

beforeEach(fn () => Carbon::setTestNow('2026-11-14 08:00:00'));
afterEach(fn () => Carbon::setTestNow());

/**
 * Recorrido de hoy con un conductor en un vehículo de 1 ocupante; si $asistio, el conductor
 * marcó su entrada y el recorrido queda completo.
 */
function recorridoDeHoyEnDashboard(bool $asistio): Recorrido
{
    $funcion = Funcion::firstOrCreate(['nombre' => 'Conductor'], ['descripcion' => 'Conduce', 'acceso_app' => true, 'requiere_cuenta' => true]);
    $conductor = Personal::factory()->create(['funcion_id' => $funcion->id, 'activo' => true]);

    $programacion = Programacion::create([
        'zona_id' => Zona::factory()->create()->id,
        'vehiculo_id' => Vehiculo::factory()->create(['estado' => true, 'capacidad_ocupantes' => 1])->id,
        'conductor_id' => $conductor->id,
        'turno_id' => Turno::create(['nombre' => 'Mañana '.$conductor->id, 'hora_inicio' => '07:00:00', 'hora_fin' => '15:00:00'])->id,
        'dias_semana' => ['Sábado'],
        'fecha_inicio' => '2026-11-14',
        'fecha_termino' => '2026-11-14',
        'estado' => Programacion::ESTADO_PENDIENTE,
    ]);

    if ($asistio) {
        Asistencia::create(['personal_id' => $conductor->id, 'fecha' => '2026-11-14', 'hora_marcado' => '06:50:00', 'tipo' => 'entrada', 'estado' => 'presente']);
    }

    return Recorrido::create([
        'programacion_id' => $programacion->id,
        'fecha_ejecucion' => '2026-11-14',
        'estado' => 'pendiente',
        'conductor_id' => $conductor->id,
    ]);
}

it('muestra por defecto todos los recorridos de hoy, tengan o no personal faltante', function () {
    $completo = recorridoDeHoyEnDashboard(asistio: true);
    $incompleto = recorridoDeHoyEnDashboard(asistio: false);

    $this->actingAs(Personal::factory()->conAccesoPanelWeb()->create(), 'personal')
        ->get(route('panel.dashboard'))
        ->assertOk()
        ->assertViewHas('diasAtencion', fn ($dias) => $dias->pluck('id')->sort()->values()->all() === collect([$completo->id, $incompleto->id])->sort()->values()->all());
});

it('filtra los recorridos de hoy que requieren atencion o que estan completos', function () {
    $completo = recorridoDeHoyEnDashboard(asistio: true);
    $incompleto = recorridoDeHoyEnDashboard(asistio: false);
    $administrador = Personal::factory()->conAccesoPanelWeb()->create();

    $this->actingAs($administrador, 'personal')
        ->get(route('panel.dashboard', ['estado' => 'atencion']))
        ->assertViewHas('diasAtencion', fn ($dias) => $dias->pluck('id')->all() === [$incompleto->id]);

    $this->actingAs($administrador, 'personal')
        ->get(route('panel.dashboard', ['estado' => 'completos']))
        ->assertViewHas('diasAtencion', fn ($dias) => $dias->pluck('id')->all() === [$completo->id]);
});
