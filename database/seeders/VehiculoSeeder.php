<?php

namespace Database\Seeders;

use App\Models\ColorVehiculo;
use App\Models\Modelo;
use App\Models\TipoVehiculo;
use App\Models\Vehiculo;
use Illuminate\Database\Seeder;

class VehiculoSeeder extends Seeder
{
    /**
     * Cinco unidades de la flota de recolección. Usa los catálogos de CatalogoVehiculoSeeder.
     * Se puede correr varias veces: cada vehículo se identifica por su placa.
     */
    public function run(): void
    {
        $this->call(CatalogoVehiculoSeeder::class);

        $vehiculos = [
            ['placa' => 'ABC-123', 'nombre' => 'Compactadora 01', 'codigo' => 'VEH-0001', 'anio' => 2022, 'modelo' => 'FMX 2022', 'color' => 'Blanco', 'tipo' => 'Compactador', 'ocupantes' => 3, 'carga' => 10.5, 'combustible' => 300, 'compactacion' => 15, 'estado' => true],
            ['placa' => 'B7K-482', 'nombre' => 'Compactadora 02', 'codigo' => 'VEH-0002', 'anio' => 2022, 'modelo' => 'FM 2022', 'color' => 'Naranja', 'tipo' => 'Compactador', 'ocupantes' => 3, 'carga' => 9.5, 'combustible' => 280, 'compactacion' => 14, 'estado' => true],
            ['placa' => 'C3M-715', 'nombre' => 'Compactadora 03', 'codigo' => 'VEH-0003', 'anio' => 2021, 'modelo' => 'Actros 2021', 'color' => 'Verde', 'tipo' => 'Compactador', 'ocupantes' => 3, 'carga' => 12, 'combustible' => 320, 'compactacion' => 16, 'estado' => true],
            ['placa' => 'D5R-209', 'nombre' => 'Volquete 01', 'codigo' => 'VEH-0004', 'anio' => 2020, 'modelo' => 'P-Series 2020', 'color' => 'Blanco', 'tipo' => 'Volquete', 'ocupantes' => 2, 'carga' => 15, 'combustible' => 350, 'compactacion' => 0, 'estado' => true],
            ['placa' => 'F9T-634', 'nombre' => 'Volquete 02', 'codigo' => 'VEH-0005', 'anio' => 2019, 'modelo' => '500 2019', 'color' => 'Naranja', 'tipo' => 'Volquete', 'ocupantes' => 2, 'carga' => 8, 'combustible' => 200, 'compactacion' => 0, 'estado' => false],
        ];

        foreach ($vehiculos as $vehiculo) {
            Vehiculo::updateOrCreate(['placa' => $vehiculo['placa']], [
                'nombre' => $vehiculo['nombre'],
                'codigo' => $vehiculo['codigo'],
                'anio' => $vehiculo['anio'],
                'capacidad_ocupantes' => $vehiculo['ocupantes'],
                'capacidad_carga' => $vehiculo['carga'],
                'capacidad_combustible' => $vehiculo['combustible'],
                'capacidad_compactacion' => $vehiculo['compactacion'],
                'descripcion' => $vehiculo['tipo'] === 'Compactador'
                    ? 'Unidad de recolección de residuos domiciliarios.'
                    : 'Unidad de traslado de desmonte y residuos voluminosos.',
                'estado' => $vehiculo['estado'],
                'modelo_id' => Modelo::where('nombre', $vehiculo['modelo'])->value('id'),
                'color_id' => ColorVehiculo::where('nombre', $vehiculo['color'])->value('id'),
                'tipo_vehiculo_id' => TipoVehiculo::where('nombre', $vehiculo['tipo'])->value('id'),
            ]);
        }
    }
}
