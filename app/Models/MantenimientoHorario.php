<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class MantenimientoHorario extends Model
{
    use HasFactory;

    protected $table = 'mantenimiento_horarios';

    public const TIPOS = [
        'preventivo' => 'Preventivo',
        'limpieza' => 'Limpieza',
        'reparacion' => 'Reparación',
    ];

    protected $fillable = [
        'mantenimiento_id',
        'vehiculo_id',
        'responsable_id',
        'tipo',
        'dia_semana',
        'hora_inicio',
        'hora_fin',
    ];

    public function mantenimiento(): BelongsTo
    {
        return $this->belongsTo(Mantenimiento::class, 'mantenimiento_id');
    }

    public function vehiculo(): BelongsTo
    {
        return $this->belongsTo(Vehiculo::class, 'vehiculo_id');
    }

    public function responsable(): BelongsTo
    {
        return $this->belongsTo(Personal::class, 'responsable_id')->withTrashed();
    }

    public function dias(): HasMany
    {
        return $this->hasMany(MantenimientoDia::class, 'horario_id');
    }

    public const FUNCIONES_RESPONSABLE = ['Conductor', 'Ayudante'];

    public static function responsablesDisponibles(Mantenimiento $mantenimiento): Collection
    {
        return Personal::where('activo', true)
            ->whereHas('funcion', fn ($consulta) => $consulta->whereIn('nombre', self::FUNCIONES_RESPONSABLE))
            ->conContratoVigente($mantenimiento->fecha_inicio->toDateString(), $mantenimiento->fecha_fin->toDateString())
            ->with('funcion')
            ->ordenado()
            ->get();
    }

    public static function errorDeResponsable(int $responsableId, string $diaSemana, Mantenimiento $mantenimiento): ?string
    {
        $inicio = $mantenimiento->fecha_inicio->toDateString();
        $fin = $mantenimiento->fecha_fin->toDateString();
        $persona = Personal::withTrashed()->findOrFail($responsableId);

        if (! Personal::whereKey($responsableId)->conContratoVigente($inicio, $fin)->exists()) {
            return "{$persona->nombre_completo} no tiene un contrato vigente durante todo el mantenimiento (del {$mantenimiento->fecha_inicio->format('d/m/Y')} al {$mantenimiento->fecha_fin->format('d/m/Y')}).";
        }

        $dias = self::fechasDelDia($diaSemana, $inicio, $fin);

        if ($dias === []) {
            return null;
        }

        $enVacaciones = Vacacion::where('personal_id', $responsableId)
            ->aprobadas()
            ->whereDate('fecha_inicio', '<=', end($dias))
            ->whereDate('fecha_fin', '>=', $dias[0])
            ->get()
            ->flatMap(fn (Vacacion $vacacion) => array_filter(
                $dias,
                fn (string $dia) => $dia >= Carbon::parse($vacacion->fecha_inicio)->toDateString() && $dia <= Carbon::parse($vacacion->fecha_fin)->toDateString(),
            ))
            ->unique()
            ->values();

        if ($enVacaciones->isNotEmpty()) {
            $fechas = $enVacaciones->map(fn (string $dia) => Carbon::parse($dia)->format('d/m/Y'))->implode(', ');

            return "{$persona->nombre_completo} tiene vacaciones aprobadas en: {$fechas}.";
        }

        return null;
    }

    public static function seSolapan(string $inicioA, string $finA, string $inicioB, string $finB): bool
    {
        [$inicioA, $finA, $inicioB, $finB] = array_map(fn (string $hora): string => substr($hora, 0, 5), [$inicioA, $finA, $inicioB, $finB]);

        return $inicioA < $finB && $finA > $inicioB;
    }

    public static function fechasDelDia(string $diaSemana, string $inicio, string $fin): array
    {
        $fechas = [];

        for ($fecha = Carbon::parse($inicio); $fecha->lte(Carbon::parse($fin)); $fecha->addDay()) {

            if (Programacion::DIAS_SEMANA[$fecha->dayOfWeekIso - 1] === $diaSemana) {
                $fechas[] = $fecha->toDateString();
            }
        }

        return $fechas;
    }

    public function sincronizarDias(): void
    {
        $mantenimiento = $this->mantenimiento;
        $deberian = self::fechasDelDia($this->dia_semana, $mantenimiento->fecha_inicio->toDateString(), $mantenimiento->fecha_fin->toDateString());

        $this->dias()->whereNotIn('fecha', $deberian)->get()->each->eliminarConImagen();

        $existentes = $this->dias()->pluck('fecha')->map(fn ($fecha) => $fecha->toDateString())->all();

        foreach (array_diff($deberian, $existentes) as $fecha) {
            $this->dias()->create(['fecha' => $fecha]);
        }
    }
}
