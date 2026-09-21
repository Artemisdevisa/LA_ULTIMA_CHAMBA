<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ColorVehiculo extends Model
{
    protected $table = 'color_vehicle';

    protected $fillable = ['nombre', 'color_rgb', 'descripcion'];
}
