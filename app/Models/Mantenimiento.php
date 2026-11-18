<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class Mantenimiento extends Model
{
    use HasFactory;

    protected $table = 'mantenimientos';

    protected $fillable = [
        'nombre',
        'fecha_inicio',
        'fecha_fin',
    ];

    protected function casts(): array
    {
        return [
            'fecha_inicio' => 'date:Y-m-d',
            'fecha_fin' => 'date:Y-m-d',
        ];
    }

    public function horarios(): HasMany
    {
        return $this->hasMany(MantenimientoHorario::class, 'mantenimiento_id');
    }

    public function dias(): HasManyThrough
    {
        return $this->hasManyThrough(MantenimientoDia::class, MantenimientoHorario::class, 'mantenimiento_id', 'horario_id');
    }

    public function scopeQueSeSolapan(Builder $consulta, string $inicio, string $fin): Builder
    {
        return $consulta->whereDate('fecha_inicio', '<=', $fin)->whereDate('fecha_fin', '>=', $inicio);
    }
}
