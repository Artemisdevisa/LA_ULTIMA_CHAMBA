<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Distrito extends Model
{
    use HasFactory;

    protected $fillable = ['nombre', 'codigo', 'departamento_id', 'provincia_id'];

    public function provincia(): BelongsTo
    {
        return $this->belongsTo(Provincia::class);
    }

    public function departamento(): BelongsTo
    {
        return $this->belongsTo(Departamento::class);
    }

    public function zonas(): HasMany
    {
        return $this->hasMany(Zona::class);
    }

    /**
     * Limita el listado a los distritos de la provincia de Chiclayo,
     * que es el único ámbito de servicio de la aplicación.
     */
    public function scopeDeChiclayo(Builder $query): void
    {
        $query->whereHas('provincia', fn ($q) => $q->where('nombre', 'Chiclayo'));
    }
}
