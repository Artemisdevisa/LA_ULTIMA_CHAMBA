<?php

namespace App\Models;

use Database\Factories\VehiculoFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Vehiculo extends Model
{
    /** @use HasFactory<VehiculoFactory> */
    use HasFactory;

    protected $table = 'vehicle';

    protected $fillable = [
        'placa',
        'nombre',
        'codigo',
        'anio',
        'capacidad_ocupantes',
        'capacidad_carga',
        'capacidad_combustible',
        'capacidad_compactacion',
        'descripcion',
        'estado',
        'modelo_id',
        'color_id',
        'tipo_vehiculo_id',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'estado' => 'boolean',
        ];
    }

    public function modelo(): BelongsTo
    {
        return $this->belongsTo(Modelo::class);
    }

    public function color(): BelongsTo
    {
        return $this->belongsTo(ColorVehiculo::class, 'color_id');
    }

    public function tipo(): BelongsTo
    {
        return $this->belongsTo(TipoVehiculo::class, 'tipo_vehiculo_id');
    }

    public function programaciones(): HasMany
    {
        return $this->hasMany(Programacion::class, 'vehiculo_id');
    }

    public function grupos(): HasMany
    {
        return $this->hasMany(GrupoPersonal::class, 'vehiculo_id');
    }

    public function imagenes(): HasMany
    {
        return $this->hasMany(ImagenVehiculo::class);
    }
}
