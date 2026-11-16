<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * El Administrador entra al panel web y también a la app móvil. Como es predefinida, sus accesos
     * no se pueden cambiar desde la pantalla de Funciones.
     */
    public function up(): void
    {
        DB::table('funciones')->where('nombre', 'Administrador')->update(['acceso_app' => true]);
    }

    public function down(): void
    {
        DB::table('funciones')->where('nombre', 'Administrador')->update(['acceso_app' => false]);
    }
};
