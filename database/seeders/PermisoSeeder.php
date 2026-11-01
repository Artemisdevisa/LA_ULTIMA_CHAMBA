<?php

namespace Database\Seeders;

use App\Models\Funcion;
use App\Models\Permiso;
use Illuminate\Database\Seeder;

class PermisoSeeder extends Seeder
{
    /**
     * Crea ver/crear/editar/eliminar para cada módulo del panel, y le da al Administrador todos
     * los permisos por defecto (si ya tiene algunos asignados, no se tocan). Las demás funciones
     * empiezan sin permisos: el administrador se los asigna desde Gestión de Usuarios.
     */
    public function run(): void
    {
        foreach (Permiso::MODULOS as $modulo => $etiqueta) {
            foreach (Permiso::ACCIONES as $accion) {
                Permiso::firstOrCreate(['modulo' => $modulo, 'accion' => $accion]);
            }
        }

        $administrador = Funcion::where('nombre', 'Administrador')->first();

        if ($administrador && $administrador->permisos()->count() === 0) {
            $administrador->permisos()->sync(Permiso::all());
        }
    }
}
