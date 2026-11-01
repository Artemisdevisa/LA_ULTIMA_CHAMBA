<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $this->call([
            FuncionSeeder::class,
            CatalogoVehiculoSeeder::class,
            VehiculoSeeder::class,
            ZonaGeograficaSeeder::class,
            ZonaSeeder::class,
            TurnoSeeder::class,
            FeriadoSeeder::class,
            MotivoCambioSeeder::class,
            DatosDePruebaSeeder::class,
            GrupoPersonalSeeder::class,
            UsuariosDePruebaSeeder::class,
            PermisoSeeder::class,
        ]);
    }
}
