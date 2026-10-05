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
            'Conductor' => 'Conduce la unidad recolectora.',
            'Ayudante' => 'Acompaña al conductor en el recorrido.',
        ];

        foreach ($predefinidas as $nombre => $descripcion) {
            Funcion::updateOrCreate(
                ['nombre' => $nombre],
                ['descripcion' => $descripcion, 'es_predefinida' => true, 'acceso_app' => true, 'requiere_cuenta' => true],
            );
        }
    }
}
