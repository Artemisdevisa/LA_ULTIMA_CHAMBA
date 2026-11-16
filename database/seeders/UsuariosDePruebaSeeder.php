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

    /**
     * Administradores extra: nombres, apellidos, DNI y correo.
     *
     * @var list<array{0: string, 1: string, 2: string, 3: string, 4: string}>
     */
    private const ADMINISTRADORES = [
        ['Lucía Fernanda', 'Alvarado', 'Pérez', '70000025', 'lucia.alvarado@example.com'],
        ['Martín Eduardo', 'Seclén', 'Bravo', '70000026', 'martin.seclen@example.com'],
    ];

    public function run(): void
    {
        $funcion = Funcion::firstOrCreate(
            ['nombre' => 'Administrador'],
            ['descripcion' => 'Administra el sistema y sus módulos.', 'es_predefinida' => true, 'requiere_cuenta' => true, 'acceso_panel' => true, 'acceso_app' => true],
        );

        Personal::updateOrCreate(['dni' => '00000000'], [
            'nombres' => 'Admin',
            'apellido_paterno' => 'Sistema',
            'apellido_materno' => 'Municipal',
            'email' => 'admin@muni.gob',
            'direccion' => 'Av. José Leonardo Ortiz 500, José Leonardo Ortiz',
            'fecha_nacimiento' => '1990-01-01',
            'funcion_id' => $funcion->id,
            'password' => 'admin123',
            'activo' => true,
        ]);

        foreach (self::ADMINISTRADORES as [$nombres, $paterno, $materno, $dni, $correo]) {
            Personal::updateOrCreate(['dni' => $dni], [
                'nombres' => $nombres,
                'apellido_paterno' => $paterno,
                'apellido_materno' => $materno,
                'email' => $correo,
                'direccion' => 'Av. José Leonardo Ortiz 500, José Leonardo Ortiz',
                'fecha_nacimiento' => '1988-01-01',
                'telefono' => '9'.$dni,
                'funcion_id' => $funcion->id,
                'password' => 'admin123',
                'activo' => true,
            ]);
        }

        // Todo el personal tiene contraseña: la usa para marcar su asistencia (y la app, si le corresponde).
        Personal::where('funcion_id', '!=', $funcion->id)
            ->get()
            ->each(fn (Personal $persona) => $persona->update(['password' => '123456']));

        foreach (self::CIUDADANOS as [$nombre, $correo]) {
            User::updateOrCreate(['email' => $correo], [
                'name' => $nombre,
                'password' => '123456',
                'activo' => true,
            ]);
        }
    }
}
