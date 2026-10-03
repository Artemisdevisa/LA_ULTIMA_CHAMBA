<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ColorVehiculo extends Model
{
    protected $table = 'color_vehicle';

    protected $fillable = ['nombre', 'color_rgb', 'descripcion'];

    public function vehiculos(): HasMany
    {
        return $this->hasMany(Vehiculo::class, 'color_id');
    }
}
