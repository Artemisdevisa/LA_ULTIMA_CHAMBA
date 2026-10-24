<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\DetalleVenta;

class Producto extends Model
{
    protected $table = 'producto';

    protected $fillable = [
        'codigo',
        'nombre',
        'precio',
        'stock',
        'descripcion',
        'categoria_id',
    ];

    public function categoria()
    {
        return $this->belongsTo(Categoria::class, 'categoria_id');
    }

    public function fotos()
    {
        return $this->hasMany(Photo::class, 'producto_id');
    }

    public function detallesVenta()
    {
        return $this->hasMany(DetalleVenta::class, 'producto_id');
    }

    
}