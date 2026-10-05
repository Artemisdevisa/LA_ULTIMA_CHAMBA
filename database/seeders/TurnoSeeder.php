<?php

namespace Database\Seeders;

use App\Models\Turno;
use Illuminate\Database\Seeder;

class TurnoSeeder extends Seeder
{
    /**
     * Los tres turnos cubren el día completo sin huecos. El de noche cruza la medianoche.
     */
    public function run(): void
    {
        $turnos = [
            'Mañana' => ['07:00:00', '15:00:00'],
            'Tarde' => ['15:00:00', '23:00:00'],
            'Noche' => ['23:00:00', '07:00:00'],
        ];

        foreach ($turnos as $nombre => [$inicio, $fin]) {
            Turno::updateOrCreate(['nombre' => $nombre], ['hora_inicio' => $inicio, 'hora_fin' => $fin]);
        }
    }
}
