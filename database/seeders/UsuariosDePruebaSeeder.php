<?php

namespace Database\Seeders;

use App\Models\Funcion;
use App\Models\Personal;
use App\Models\User;
use Illuminate\Database\Seeder;

class UsuariosDePruebaSeeder extends Seeder
{
    private const CIUDADANOS = [
        ['Ana Torres Villanueva', 'ana.torres@example.com'],
        ['Jorge Vásquez Díaz', 'jorge.vasquez@example.com'],
    ];

    public function run(): void
    {
        $funcion = Funcion::firstOrCreate(
            ['nombre' => 'Administrador'],
            ['descripcion' => 'Administra el sistema y sus módulos.'],
        );

        $personal = Personal::updateOrCreate(['dni' => '00000000'], [
            'nombres' => 'Admin',
            'apellido_paterno' => 'Sistema',
            'apellido_materno' => '',
            'email' => 'admin@muni.gob',
            'fecha_nacimiento' => '1990-01-01',
            'funcion_id' => $funcion->id,
        ]);

        $admin = User::updateOrCreate(['email' => 'admin@muni.gob'], [
            'name' => 'Administrador',
            'password' => 'Admin123!',
            'personal_id' => $personal->id,
            'activo' => true,
        ]);

        Personal::whereHas('funcion', fn ($consulta) => $consulta->where('acceso_app', true))
            ->get()
            ->each(function (Personal $persona) {
                User::updateOrCreate(['email' => $persona->email], [
                    'name' => trim($persona->nombres.' '.$persona->apellido_paterno),
                    'password' => 'Personal123!',
                    'personal_id' => $persona->id,
                    'activo' => true,
                ]);
            });

        foreach (self::CIUDADANOS as [$nombre, $correo]) {
            User::updateOrCreate(['email' => $correo], [
                'name' => $nombre,
                'password' => 'Ciudadano123!',
                'personal_id' => null,
                'activo' => true,
            ]);
        }
    }
}
