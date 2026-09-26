<?php

namespace Database\Seeders;

use App\Models\Funcion;
use App\Models\Personal;
use App\Models\Rol;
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

        $rol = Rol::firstOrCreate(['nombre' => 'Administrador'], ['descripcion' => 'Acceso total al panel.']);

        $admin = User::updateOrCreate(['email' => 'admin@muni.gob'], [
            'name' => 'Administrador',
            'password' => 'Admin123!',
            'personal_id' => $personal->id,
            'activo' => true,
        ]);
        $admin->roles()->syncWithoutDetaching([$rol->id]);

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
