<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Mantenimiento extends Model
{
    protected $fillable = ['nombre', 'fecha_inicio', 'fecha_fin'];

    protected function casts(): array
    {
        return [
            'fecha_inicio' => 'date',
            'fecha_fin' => 'date',
        ];
    }

    public function horarios(): HasMany
    {
        return $this->hasMany(HorarioMantenimiento::class);
    }

    /**
     * Cantidad de días del mantenimiento con imagen o realizados.
     */
    public function diasConTrabajo(): int
    {
        return DiaMantenimiento::conTrabajo()
            ->whereHas('horario', fn ($horario) => $horario->where('mantenimiento_id', $this->id))
            ->count();
    }

    /**
     * Fechas del mantenimiento que caen en el día de la semana indicado (1 = lunes, 7 = domingo),
     * sin los feriados activos.
     *
     * @return list<string>
     */
    public function fechasDelDia(int $diaSemana): array
    {
        $feriados = Feriado::activosEntre($this->fecha_inicio->toDateString(), $this->fecha_fin->toDateString())
            ->map(fn (Feriado $feriado) => $feriado->fecha->toDateString())
            ->all();

        $fechas = [];
        $fecha = $this->fecha_inicio->copy();

        while ($fecha->lte($this->fecha_fin)) {
            if ($fecha->dayOfWeekIso === $diaSemana && ! in_array($fecha->toDateString(), $feriados, true)) {
                $fechas[] = $fecha->toDateString();
            }
            $fecha->addDay();
        }

        return $fechas;
    }
    # retorna todos los dias validos para fechas validas que son no feriados
}
