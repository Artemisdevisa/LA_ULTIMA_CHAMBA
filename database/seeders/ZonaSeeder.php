<?php

namespace Database\Seeders;

use App\Models\Distrito;
use App\Models\Zona;
use Illuminate\Database\Seeder;

class ZonaSeeder extends Seeder
{
    /**
     * Zonas de servicio por defecto (José Leonardo Ortiz) con su polígono.
     */
    public function run(): void
    {
        $distritoId = Distrito::where('codigo', '140105')->value('id');

        $zonas = [
            [
                'nombre' => 'Zona Prueba 1',
                'area' => 0.34,
                'coordenadas' => [
                    [-6.7553199, -79.8407647],
                    [-6.7557457, -79.8368182],
                    [-6.7626004, -79.8374617],
                    [-6.7623024, -79.8413652],
                ],
            ],
            [
                'nombre' => 'Zona Prueba 2',
                'area' => 0.24,
                'coordenadas' => [
                    [-6.7558048, -79.8367601],
                    [-6.7561454, -79.8337574],
                    [-6.7629575, -79.8346153],
                    [-6.7626169, -79.8373178],
                ],
            ],
        ];

        foreach ($zonas as $datos) {
            $zona = Zona::firstOrCreate(
                ['nombre' => $datos['nombre']],
                [
                    'distrito_id' => $distritoId,
                    'area' => $datos['area'],
                    'descripcion' => $datos['nombre'],
                    'residuos_promedio_kg' => 1000,
                    'estado' => true,
                ]
            );

            if ($zona->coordenadas()->doesntExist()) {
                foreach ($datos['coordenadas'] as $indice => [$latitud, $longitud]) {
                    $zona->coordenadas()->create([
                        'latitud' => $latitud,
                        'longitud' => $longitud,
                        'orden_punto' => $indice + 1,
                    ]);
                }
            }
        }
    }
}
