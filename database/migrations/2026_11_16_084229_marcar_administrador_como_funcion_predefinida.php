<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * El sistema reconoce al Administrador por su nombre (sus permisos no se pueden tocar). Si se le cambia
     * el nombre, se desactiva o se le quita el acceso al panel, nadie puede volver a entrar a arreglarlo:
     * por eso pasa a ser predefinida, igual que Conductor y Ayudante.
     */
    public function up(): void
    {
        DB::table('funciones')->where('nombre', 'Administrador')->update([
            'es_predefinida' => true,
            'requiere_cuenta' => true,
            'acceso_panel' => true,
            'activo' => true,
        ]);
    }

    public function down(): void
    {
        DB::table('funciones')->where('nombre', 'Administrador')->update(['es_predefinida' => false]);
    }
};
