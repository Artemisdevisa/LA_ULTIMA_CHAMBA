<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Funcion extends Model
{
    /** @use HasFactory<\Database\Factories\FuncionFactory> */
    use HasFactory;
    protected $table = 'funciones';
    protected $fillable = ['nombre', 'descripcion', 'es_predefinida'];
    protected function casts(): array{
        return [
            'es_predefinida' => 'boolean'
        ];
    }
}
