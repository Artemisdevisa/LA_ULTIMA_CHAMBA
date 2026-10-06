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
            ['descripcion' => 'Administra el sistema y sus módulos.', 'requiere_cuenta' => true],
        );

        Personal::updateOrCreate(['dni' => '00000000'], [
            'nombres' => 'Admin',
            'apellido_paterno' => 'Sistema',
            'apellido_materno' => 'Municipal',
            'email' => 'admin@muni.gob',
            'direccion' => 'Av. José Leonardo Ortiz 500, José Leonardo Ortiz',
            'fecha_nacimiento' => '1990-01-01',
            'funcion_id' => $funcion->id,
            'password' => 'Admin123!',
            'activo' => true,
        ]);

        // Conductores y ayudantes también tienen cuenta, para la app.
        Personal::whereHas('funcion', fn ($consulta) => $consulta->where('acceso_app', true))
            ->get()
            ->each(fn (Personal $persona) => $persona->update(['password' => 'Personal123!']));

        foreach (self::CIUDADANOS as [$nombre, $correo]) {
            User::updateOrCreate(['email' => $correo], [
                'name' => $nombre,
                'password' => 'Ciudadano123!',
                'activo' => true,
            ]);
        }
    }
}
