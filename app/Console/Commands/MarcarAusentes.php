<?php

namespace App\Console\Commands;

use App\Models\Asistencia;
use App\Models\Personal;
use App\Models\Programacion;
use App\Models\Turno;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class MarcarAusentes extends Command
{
    /** @var string */
    protected $signature = 'asistencias:marcar-ausentes';

    /** @var string */
    protected $description = 'Marca como ausente al personal programado que no marcó en un turno que acaba de terminar';

    /** @var list<string> */
    private const DIAS = ['Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado', 'Domingo'];

    public function handle(): int
    {
        $ahora = now();

        Turno::where('hora_fin', $ahora->format('H:i'))->get()
            ->each(fn (Turno $turno) => $this->marcarTurno($turno, $ahora));

        return self::SUCCESS;
    }

    /**
     * Un turno que cruza la medianoche empezó el día anterior: su fecha es la del inicio.
     */
    private function marcarTurno(Turno $turno, Carbon $ahora): void
    {
        $cruzaMedianoche = $turno->hora_inicio > $turno->hora_fin;
        $fecha = ($cruzaMedianoche ? $ahora->copy()->subDay() : $ahora)->toDateString();

        $this->personalProgramado($turno, $fecha)
            ->reject(fn (Personal $persona) => $this->yaTieneRegistro($persona, $turno, $fecha))
            ->each(fn (Personal $persona) => Asistencia::create([
                'personal_id' => $persona->id,
                'fecha' => $fecha,
                'estado' => 'ausente',
                'turno_id' => $turno->id,
            ]));
    }

    /**
     * Personal programado ese día en el turno, activo, con contrato vigente y sin vacaciones.
     *
     * @return Collection<int, Personal>
     */
    private function personalProgramado(Turno $turno, string $fecha): Collection
    {
        $dia = self::DIAS[Carbon::parse($fecha)->dayOfWeekIso - 1];

        $idsProgramados = Programacion::with('ayudantes')
            ->where('turno_id', $turno->id)
            ->where('fecha_inicio', '<=', $fecha)
            ->where(fn ($consulta) => $consulta->whereNull('fecha_termino')->orWhere('fecha_termino', '>=', $fecha))
            // Si la programación ya tiene sus días guardados y ese día se eliminó, no se trabaja: su personal no falta
            ->where(fn ($consulta) => $consulta->doesntHave('recorridos')
                ->orWhereHas('recorridos', fn ($dias) => $dias->whereDate('fecha_ejecucion', $fecha)))
            ->get()
            ->filter(fn (Programacion $programacion) => in_array($dia, $programacion->dias_semana ?? [], true))
            ->flatMap(fn (Programacion $programacion) => [
                $programacion->conductor_id,
                ...$programacion->ayudantes->pluck('id')->all(),
            ])
            ->filter()
            ->unique()
            ->values();

        return Personal::whereIn('id', $idsProgramados)
            ->where('activo', true)
            ->conContratoVigente($fecha)
            ->whereDoesntHave('vacaciones', fn ($consulta) => $consulta
                ->aprobadas()
                ->where('fecha_inicio', '<=', $fecha)
                ->where('fecha_fin', '>=', $fecha))
            ->get();
    }

    private function yaTieneRegistro(Personal $persona, Turno $turno, string $fecha): bool
    {
        return Asistencia::where('personal_id', $persona->id)
            ->whereDate('fecha', $fecha)
            ->where('turno_id', $turno->id)
            ->exists();
    }
}
