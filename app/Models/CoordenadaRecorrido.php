<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CoordenadaRecorrido extends Model
{
    use HasFactory;

    protected $table = 'coordenadas_recorrido';

    public const CREATED_AT = 'registrado_en';

    public const UPDATED_AT = null;

    protected $fillable = [
        'recorrido_id',
        'latitud',
        'longitud',
        'registrado_en',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'latitud' => 'float',
            'longitud' => 'float',
            'registrado_en' => 'datetime',
        ];
    }

    public function recorrido(): BelongsTo
    {
        return $this->belongsTo(Recorrido::class, 'recorrido_id');
    }
}
