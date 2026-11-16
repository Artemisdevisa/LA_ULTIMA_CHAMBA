<?php

namespace App\Models;

use Database\Factories\VacacionFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;

class Vacacion extends Model
{
    /** @use HasFactory<VacacionFactory> */
    use HasFactory;

    public const MAXIMO_DIAS_POR_ANIO = 30;

    public const ESTADO_PENDIENTE = 'pendiente';

    public const ESTADO_APROBADO = 'aprobado';

    public const ESTADO_RECHAZADO = 'rechazado';

    /** Una aprobada que al final no se tomó (retornó el primer día o antes): devuelve los días y libera el periodo. */
    public const ESTADO_ANULADO = 'anulado';

    /** @var list<string> */
    public const ESTADOS = [self::ESTADO_PENDIENTE, self::ESTADO_APROBADO, self::ESTADO_RECHAZADO, self::ESTADO_ANULADO];

    protected $table = 'vacaciones';

    protected $fillable = [
        'personal_id', 'estado', 'fecha_solicitud', 'anio',
        'dias_programados', 'dias_pendientes', 'fecha_inicio', 'fecha_fin', 'notas',
    ];

    protected function casts(): array
    {
        return [
            'fecha_solicitud' => 'date:Y-m-d',
            'fecha_inicio' => 'date:Y-m-d',
            'fecha_fin' => 'date:Y-m-d',
        ];
    }

    public function scopeAprobadas(Builder $consulta): Builder
    {
        return $consulta->where('estado', self::ESTADO_APROBADO);
    }

    /**
     * Aviso para las listas de personal: "De vacaciones hasta el 19/11/2026" o
     * "Vacaciones aprobadas del 07/12/2026 al 11/12/2026".
     */
    public function textoAviso(): string
    {
        return $this->fecha_inicio->lte(today())
            ? 'De vacaciones hasta el '.$this->fecha_fin->format('d/m/Y')
            : 'Vacaciones aprobadas del '.$this->fecha_inicio->format('d/m/Y').' al '.$this->fecha_fin->format('d/m/Y');
    }

    /**
     * El aviso de las primeras vacaciones aprobadas de cada persona que tocan el rango (sin $hasta: las que
     * aún no terminan): id de persona => texto.
     *
     * @return Collection<int, string>
     */
    public static function avisosPorPersona(string $desde, ?string $hasta = null): Collection
    {
        return self::aprobadas()
            ->where('fecha_fin', '>=', $desde)
            ->when($hasta, fn (Builder $consulta) => $consulta->where('fecha_inicio', '<=', $hasta))
            ->orderBy('fecha_inicio')
            ->get()
            ->groupBy('personal_id')
            ->map(fn (Collection $deLaPersona) => $deLaPersona->first()->textoAviso());
    }

    public function personal(): BelongsTo
    {
        return $this->belongsTo(Personal::class)->withTrashed();
    }
}
