<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Categoria;

class CategoriaSeeder extends Seeder
{
    public function run(): void
    {
        Categoria::create(['nombre' => 'Yogurt',        'descripcion' => 'Yogurt natural',          'familia_id' => 2]);
        Categoria::create(['nombre' => 'Res',            'descripcion' => 'Carnes de res',           'familia_id' => 3]);
        Categoria::create(['nombre' => 'Gaseosas',       'descripcion' => 'Bebidas gaseosas',        'familia_id' => 4]);
        Categoria::create(['nombre' => 'Jugos',          'descripcion' => 'Jugos naturales',         'familia_id' => 4]);
        Categoria::create(['nombre' => 'Detergentes',    'descripcion' => 'Productos de limpieza',   'familia_id' => 2]);
        Categoria::create(['nombre' => 'Desinfectantes', 'descripcion' => 'Líquidos desinfectantes', 'familia_id' => 2]);
        Categoria::create(['nombre' => 'Panes',          'descripcion' => 'Panes y bollos',          'familia_id' => 2]);
        Categoria::create(['nombre' => 'Manzanas',       'descripcion' => 'Frutas frescas',          'familia_id' => 2]);
        Categoria::create(['nombre' => 'Tomates2',        'descripcion' => 'Verduras frescas',        'familia_id' => 2]);
        Categoria::create(['nombre' => 'Manzanas2',      'descripcion' => 'Frutas frescas',           'familia_id' => 2]);
        Categoria::create(['nombre' => 'Plátanos',      'descripcion' => 'Plátanos y bananas',       'familia_id' => 2]);
        Categoria::create(['nombre' => 'Naranjas',      'descripcion' => 'Cítricos frescos',         'familia_id' => 2]);
        Categoria::create(['nombre' => 'Tomates',       'descripcion' => 'Verduras frescas',         'familia_id' => 2]);
        Categoria::create(['nombre' => 'Zanahorias',    'descripcion' => 'Verduras de raíz',         'familia_id' => 2]);
        Categoria::create(['nombre' => 'Sal',           'descripcion' => 'Sal y condimentos',        'familia_id' => 2]);
        Categoria::create(['nombre' => 'Pimienta',      'descripcion' => 'Especias y pimienta',      'familia_id' => 2]);
        Categoria::create(['nombre' => 'Shampoo',       'descripcion' => 'Shampoo y acondicionador', 'familia_id' => 2]);
        Categoria::create(['nombre' => 'Jabón',         'descripcion' => 'Jabones de tocador',       'familia_id' => 2]);
        Categoria::create(['nombre' => 'Helados',       'descripcion' => 'Helados y postres fríos',  'familia_id' => 2]);
    }
}