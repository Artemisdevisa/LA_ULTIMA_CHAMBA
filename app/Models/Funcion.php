<?php

namespace App\Models;

use Database\Factories\FuncionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Funcion extends Model
{
    /** @use HasFactory<FuncionFactory> */
    use HasFactory, SoftDeletes;

    protected $table = 'funciones';

    protected $fillable = ['nombre', 'descripcion', 'es_predefinida', 'acceso_app', 'requiere_cuenta', 'activo'];

    protected function casts(): array
    {
        return [
            'es_predefinida' => 'boolean',
            'acceso_app' => 'boolean',
            'requiere_cuenta' => 'boolean',
            'activo' => 'boolean',
        ];
    }

    public function personal(): HasMany
    {
        return $this->hasMany(Personal::class);
    }
}
