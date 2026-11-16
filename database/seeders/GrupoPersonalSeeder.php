<?php

namespace Database\Seeders;

use App\Models\GrupoPersonal;
use App\Models\Personal;
use App\Models\Turno;
use App\Models\Vehiculo;
use App\Models\Zona;
use Illuminate\Database\Seeder;

class GrupoPersonalSeeder extends Seeder
{
    /**
     * Grupos de personal por defecto. Se buscan turno, zona, vehículo y personal por sus datos
     * únicos (nombre, placa, DNI) para no depender de los ids.
     */
    public function run(): void
    {
        $grupos = [
            [
                'nombre' => 'Grupo Prueba 1',
                'turno' => 'Tarde',
                'zona' => 'Zona Prueba 2',
                'placa' => 'B7K-482',
                'conductor' => '70000003',
                'ayudantes' => ['70000007', '70000008'],
                'dias_semana' => ['Lunes', 'Martes', 'Miércoles', 'Jueves'],
            ],
            [
                'nombre' => 'Grupo Prueba 2',
                'turno' => 'Tarde',
                // Otra zona: cada zona la atiende un solo grupo por turno en un mismo día
                'zona' => 'Zona Prueba 1',
                'placa' => 'ABC-123',
                'conductor' => '70000002',
                'ayudantes' => ['70000005', '70000006'],
                'dias_semana' => ['Lunes', 'Martes', 'Miércoles', 'Jueves'],
            ],
        ];

        foreach ($grupos as $datos) {
            $grupo = GrupoPersonal::firstOrCreate(
                ['nombre' => $datos['nombre']],
                [
                    'turno_id' => Turno::where('nombre', $datos['turno'])->value('id'),
                    'zona_id' => Zona::where('nombre', $datos['zona'])->value('id'),
                    'vehiculo_id' => Vehiculo::where('placa', $datos['placa'])->value('id'),
                    'conductor_id' => Personal::where('dni', $datos['conductor'])->value('id'),
                    'dias_semana' => $datos['dias_semana'],
                    'activo' => true,
                ]
            );

            if ($grupo->wasRecentlyCreated) {
                $grupo->ayudantes()->sync(Personal::whereIn('dni', $datos['ayudantes'])->pluck('id'));
            }
        }
    }
}
