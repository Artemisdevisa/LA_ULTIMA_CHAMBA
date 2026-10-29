<?php

namespace Database\Seeders;

use App\Models\MotivoCambio;
use Illuminate\Database\Seeder;

class MotivoCambioSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $motivos = [
            [
                'nombre' => 'Imprevistos',
                'descripcion' => 'Situaciones no planificadas en la jornada de recolección.',
            ],
            [
                'nombre' => 'Ajuste Operativo',
                'descripcion' => 'Optimización de rutas, turnos o redistribución de personal.',
            ],
            [
                'nombre' => 'Mantenimiento Mecánico',
                'descripcion' => 'Avería, falla técnica o servicio de mantenimiento preventivo de unidad.',
            ],
            [
                'nombre' => 'Descanso Médico',
                'descripcion' => 'Incapacidad médica temporal justificada del personal.',
            ],
            [
                'nombre' => 'Permiso Personal',
                'descripcion' => 'Licencia o permiso otorgado al trabajador.',
            ],
            [
                'nombre' => 'Emergencia Familiar',
                'descripcion' => 'Fuerza mayor o imprevisto familiar urgente.',
            ],
            [
                'nombre' => 'Reemplazo Temporal',
                'descripcion' => 'Cobertura temporal de plaza por ausencia planificada.',
            ],
        ];

        foreach ($motivos as $m) {
            MotivoCambio::firstOrCreate(
                ['nombre' => $m['nombre']],
                ['descripcion' => $m['descripcion'], 'activo' => true]
            );
        }
    }
}
