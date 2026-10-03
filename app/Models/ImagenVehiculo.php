<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ImagenVehiculo extends Model
{
    protected $table = 'imagen_vehicle';

    protected $fillable = ['imagen', 'es_perfil', 'vehiculo_id'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'es_perfil' => 'boolean',
        ];
    }

    public function vehiculo(): BelongsTo
    {
        return $this->belongsTo(Vehiculo::class);
    }
}
