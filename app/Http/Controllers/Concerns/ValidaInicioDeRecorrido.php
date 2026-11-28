<?php

namespace App\Http\Controllers\Concerns;

use App\Models\Asistencia;
use App\Models\Feriado;
use App\Models\Programacion;
use App\Models\Recorrido;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * Reglas compartidas para iniciar un recorrido, usadas por el panel web y por la API de la app móvil.
 */
trait ValidaInicioDeRecorrido
{
    /**
     * Devuelve el error (campo => mensaje) si la programación no puede correr en esa fecha, o [] si puede.
     *
     * @return array<string, string>
     */
    protected function errorDeProgramacion(Programacion $programacion, string $fecha): array
    {
        $dia = Carbon::parse($fecha);

        if ($dia->toDateString() < $programacion->fecha_inicio->toDateString()
            || $dia->toDateString() > $programacion->fecha_termino->toDateString()) {
            return ['fecha_ejecucion' => 'La fecha está fuera del rango de la programación ('
                .$programacion->fecha_inicio->format('d/m/Y').' al '.$programacion->fecha_termino->format('d/m/Y').').'];
        }

        $diasProgramados = array_map(fn (string $d) => Str::ascii(mb_strtolower($d)), (array) $programacion->dias_semana);
        $diaDeLaSemana = Str::ascii(mb_strtolower($dia->locale('es')->dayName));

        if (! in_array($diaDeLaSemana, $diasProgramados, true)) {
            return ['programacion_id' => 'Esta programación no corre los '.$dia->locale('es')->dayName.'.'];
        }

        if (! $this->tieneEseDia($programacion, $fecha)) {
            return ['programacion_id' => "El día {$dia->format('d/m/Y')} se eliminó de esta programación: no se inicia recorrido."];
        }

        if ($programacion->estado === Programacion::ESTADO_FINALIZADA) {
            return ['programacion_id' => 'Esta programación está finalizada: ya no admite recorridos.'];
        }

        if ($feriado = Feriado::activos()->whereDate('fecha', $fecha)->first()) {
            return ['fecha_ejecucion' => "El {$dia->format('d/m/Y')} es feriado ({$feriado->descripcion}): no se inician recorridos."];
        }

        if (! $programacion->vehiculo?->estado) {
            return ['programacion_id' => 'El vehículo de esta programación no está disponible (inactivo).'];
        }

        if ($dia->isToday() && $programacion->turno && ! $programacion->turno->contieneHora(now()->format('H:i:s'))) {
            $desde = substr($programacion->turno->hora_inicio, 0, 5);
            $hasta = substr($programacion->turno->hora_fin, 0, 5);

            return ['programacion_id' => "Todavía no es la hora del turno \"{$programacion->turno->nombre}\" ({$desde} a {$hasta})."];
        }

        return [];
    }

    /**
     * Si la programación trabaja esa fecha según sus días guardados. Un día eliminado desde Programación ya no
     * tiene su registro, así que no cuenta. Una programación antigua sin días guardados se rige solo por su
     * rango y sus días de la semana.
     */
    protected function tieneEseDia(Programacion $programacion, string $fecha): bool
    {
        return ! $programacion->recorridos()->exists()
            || $programacion->recorridos()->whereDate('fecha_ejecucion', $fecha)->exists();
    }

    /**
     * Si ese día ya tiene su registro en detalle (recorrido pendiente), su personal, turno y vehículo mandan
     * sobre los de la programación general: así se respeta un intercambio hecho desde el Dashboard o un cambio
     * individual de ese día. Solo cambia lo que se lee en memoria; la programación general no se guarda distinta.
     */
    protected function usarPersonalDelDia(Programacion $programacion, string $fecha): void
    {
        $dia = Recorrido::with(['conductor', 'ayudantes', 'turno', 'vehiculo.modelo'])
            ->where('programacion_id', $programacion->id)
            ->whereDate('fecha_ejecucion', $fecha)
            ->where('estado', 'pendiente')
            ->first();

        if (! $dia) {
            return;
        }

        $programacion->conductor_id = $dia->conductor_id;
        $programacion->syncOriginalAttribute('conductor_id');
        $programacion->setRelation('conductor', $dia->conductor);
        $programacion->setRelation('ayudantes', $dia->ayudantes);

        if ($dia->turno_id) {
            $programacion->turno_id = $dia->turno_id;
            $programacion->syncOriginalAttribute('turno_id');
            $programacion->setRelation('turno', $dia->turno);
        }

        if ($dia->vehiculo_id) {
            $programacion->vehiculo_id = $dia->vehiculo_id;
            $programacion->syncOriginalAttribute('vehiculo_id');
            $programacion->setRelation('vehiculo', $dia->vehiculo);
        }
    }

    /**
     * Verifica si un personal marcó entrada presente (o tardanza) en una fecha dada.
     */
    protected function asistioHoy(int $personalId, string $fecha): bool
    {
        return Asistencia::where('personal_id', $personalId)
            ->whereDate('fecha', $fecha)
            ->entradasPresentes()
            ->exists();
    }
}
