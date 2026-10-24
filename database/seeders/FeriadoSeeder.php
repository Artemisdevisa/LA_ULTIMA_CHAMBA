<?php

namespace Database\Seeders;

use App\Models\Feriado;
use Illuminate\Database\Seeder;

class FeriadoSeeder extends Seeder
{
    /**
     * Feriados nacionales del año actual y del siguiente (para poder programar a fin de año).
     * Se puede correr varias veces: los que ya existen no se tocan.
     */
    public function run(): void
    {
        foreach ([now()->year, now()->year + 1] as $anio) {
            Feriado::cargarOficiales($anio);
        }
    }
}
