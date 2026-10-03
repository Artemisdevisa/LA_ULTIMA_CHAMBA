<?php

namespace App\Models;

use Database\Factories\VehiculoFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Http\UploadedFile;

class Vehiculo extends Model
{
    /** @use HasFactory<VehiculoFactory> */
    use HasFactory;

    protected $table = 'vehicle';

    protected $fillable = [
        'placa',
        'anio',
        'capacidad_ocupantes',
        'capacidad_carga',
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

    public function imagenes(): HasMany
    {
        return $this->hasMany(ImagenVehiculo::class);
    }

    public function imagenPrincipal(): HasOne
    {
        return $this->hasOne(ImagenVehiculo::class)->where('es_perfil', true);
    }

    /**
     * Guarda las imágenes subidas; si el vehículo aún no tiene principal, la primera lo será.
     *
     * @param  array<int, UploadedFile>  $archivos
     */
    public function agregarImagenes(array $archivos): void
    {
        foreach ($archivos as $archivo) {
            $this->imagenes()->create([
                'imagen' => $archivo->store('vehiculos', 'public'),
                'es_perfil' => ! $this->imagenes()->where('es_perfil', true)->exists(),
            ]);
        }
    }
}
