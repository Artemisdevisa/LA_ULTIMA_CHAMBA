<?php

namespace Database\Seeders;

use App\Models\ColorVehiculo;
use App\Models\Marca;
use App\Models\Modelo;
use App\Models\TipoVehiculo;
use Illuminate\Database\Seeder;

class CatalogoVehiculoSeeder extends Seeder
{
    /**
     * Catálogos mínimos para poder registrar vehículos.
     */
    public function run(): void
    {
        $tipos = [
            ['nombre' => 'Compactador', 'descripcion' => 'Unidad con caja compactadora de residuos.'],
            ['nombre' => 'Volquete', 'descripcion' => 'Unidad de tolva abierta para carga suelta.'],
            ['nombre' => 'Recolector lateral', 'descripcion' => 'Unidad con brazo de carga lateral.'],
        ];

        foreach ($tipos as $tipo) {
            TipoVehiculo::firstOrCreate(['nombre' => $tipo['nombre']], $tipo);
        }

        $colores = [
            ['nombre' => 'Blanco', 'color_rgb' => '#FFFFFF', 'descripcion' => 'Color base de la flota.'],
            ['nombre' => 'Naranja', 'color_rgb' => '#F97316', 'descripcion' => 'Color de alta visibilidad.'],
            ['nombre' => 'Verde', 'color_rgb' => '#16A34A', 'descripcion' => 'Color institucional.'],
        ];

        foreach ($colores as $color) {
            ColorVehiculo::firstOrCreate(['nombre' => $color['nombre']], $color);
        }

        $marcas = [
            'Volvo' => ['FMX 2022', 'FM 2022'],
            'Mercedes-Benz' => ['Actros 2021'],
            'Scania' => ['P-Series 2020'],
            'Hino' => ['500 2019'],
        ];

        foreach ($marcas as $nombreMarca => $nombresModelo) {
            $marca = Marca::firstOrCreate(
                ['nombre' => $nombreMarca],
                ['descripcion' => 'Marca de unidades de recolección.'],
            );

            foreach ($nombresModelo as $nombreModelo) {
                Modelo::firstOrCreate(
                    ['nombre' => $nombreModelo],
                    ['descripcion' => null, 'marca_id' => $marca->id],
                );
            }
        }
    }
}
