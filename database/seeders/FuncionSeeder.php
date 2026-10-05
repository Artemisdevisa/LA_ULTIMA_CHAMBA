<?php

namespace Database\Seeders;

use App\Models\Funcion;
use Illuminate\Database\Seeder;

class FuncionSeeder extends Seeder
{
    /**
     * Funciones predefinidas del sistema: no se pueden eliminar.
     */
    public function run(): void
    {
        $predefinidas = [
            'Conductor' => ['Conduce la unidad recolectora.', true],
            'Ayudante' => ['Acompaña al conductor en el recorrido.', true],
        ];

        foreach ($predefinidas as $nombre => [$descripcion, $accesoApp]) {
            Funcion::updateOrCreate(
                ['nombre' => $nombre],
                ['descripcion' => $descripcion, 'es_predefinida' => true, 'acceso_app' => $accesoApp],
            );
        }
    }
}
