<?php

namespace App\Models;

use Database\Factories\PersonalFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Personal extends Model
{
    /** @use HasFactory<PersonalFactory> */
    use HasFactory;

    protected $table = 'personal';

    protected $fillable = [
        'nombre',
        'dni',
        'licencia',
        'email',
        'direccion',
        'fecha_nacimiento',
        'imagen',
        'funcion_id',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'fecha_nacimiento' => 'date:Y-m-d',
        ];
    }

    public function funcion(): BelongsTo
    {
        return $this->belongsTo(Funcion::class);
    }

    public function contratos(): HasMany
    {
        return $this->hasMany(Contrato::class);
    }

    public function vacaciones(): HasMany
    {
        return $this->hasMany(Vacacion::class);
    }

    public function asistencias(): HasMany
    {
        return $this->hasMany(Asistencia::class);
    }

    /**
     * Solo el personal nombrado o con contrato permanente tiene vacaciones.
     */
    public function scopeConDerechoAVacaciones(Builder $query): Builder
    {
        return $query->whereHas('contratos', function (Builder $contratos) {
            $contratos->whereIn('tipo', Contrato::TIPOS_CON_VACACIONES);
        });
    }

    public function urlImagen(): ?string
    {
        return $this->imagen ? Storage::disk('public')->url($this->imagen) : null;
    }
}
