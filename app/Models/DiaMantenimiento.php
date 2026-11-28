<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class DiaMantenimiento extends Model
{
    protected $table = 'dias_mantenimiento';

    protected $fillable = ['fecha', 'observacion', 'imagen', 'estado'];

    /** @var array<string, string> */
    public const ESTADOS = [
        'pendiente' => 'Pendiente',
        'realizado' => 'Realizado',
        'no_realizado' => 'No realizado',
    ];

    protected function casts(): array
    {
        return [
            'fecha' => 'date',
        ];
    }

    protected static function booted(): void
    {
        static::deleted(function (DiaMantenimiento $dia) {
            if ($dia->imagen) {
                Storage::disk('public')->delete($dia->imagen);
            }
        });
    }

    /**
     * Días con imagen o ya marcados (realizado o no realizado).
     */
    public function scopeConTrabajo(Builder $consulta): Builder
    {
        return $consulta->where(fn (Builder $dia) => $dia->whereNotNull('imagen')->orWhere('estado', '!=', 'pendiente'));
    }

    public function horario(): BelongsTo
    {
        return $this->belongsTo(HorarioMantenimiento::class, 'horario_mantenimiento_id');
    }
}
