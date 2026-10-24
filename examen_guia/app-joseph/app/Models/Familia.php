<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Familia extends Model
{
    protected $table = 'familias';
    protected $fillable = [
        'nombre',
        'descripcion'
    ];

    public function categorias()
    {
        return $this->hasMany(Categoria::class, 'familia_id');
    }
    
}
