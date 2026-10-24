<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Familia;

class FamiliaSeeder extends Seeder
{
    public function run(): void
    {
        Familia::create(['nombre' => 'Alimentos',    'descripcion' => 'Productos alimenticios básicos']);
        Familia::create(['nombre' => 'Lácteos',      'descripcion' => 'Productos derivados de la leche']);
        Familia::create(['nombre' => 'Carnes',       'descripcion' => 'Carnes y embutidos']);
        Familia::create(['nombre' => 'Bebidas',      'descripcion' => 'Bebidas y refrescos']);
        Familia::create(['nombre' => 'Limpieza',     'descripcion' => 'Productos de limpieza del hogar']);
        Familia::create(['nombre' => 'Panadería',    'descripcion' => 'Panes y productos de panadería']);
        Familia::create(['nombre' => 'Frutas',       'descripcion' => 'Frutas frescas y naturales']);
        Familia::create(['nombre' => 'Verduras',     'descripcion' => 'Verduras y hortalizas frescas']);
        Familia::create(['nombre' => 'Condimentos',  'descripcion' => 'Especias y condimentos']);
        Familia::create(['nombre' => 'Higiene',      'descripcion' => 'Productos de higiene personal']);
        Familia::create(['nombre' => 'Congelados',   'descripcion' => 'Productos congelados']);
        Familia::create(['nombre' => 'Snacks',       'descripcion' => 'Bocadillos y golosinas']);
        Familia::create(['nombre' => 'Cereales',     'descripcion' => 'Cereales y granos']);
        Familia::create(['nombre' => 'Aceites',      'descripcion' => 'Aceites y grasas comestibles']);
        Familia::create(['nombre' => 'Mascotas',     'descripcion' => 'Alimentos y accesorios para mascotas']);
    }
}