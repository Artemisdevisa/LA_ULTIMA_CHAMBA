<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Rol extends Model
{
    use HasFactory;

    /**
     * "Rol" se pluraliza mal ("rols"), así que se fija el nombre real de la tabla.
     */
    protected $table = 'roles';

    protected $fillable = ['nombre', 'descripcion'];

    public function usuarios(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'usuario_roles', 'rol_id', 'usuario_id');
    }
}
