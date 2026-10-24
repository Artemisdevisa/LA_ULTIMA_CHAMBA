<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Antes, programaciones.zona_id guardaba el id de un distrito. Ahora guarda el id de una zona
     * (la del módulo de Zonas). Las programaciones que ya existían pasan a la primera zona de su
     * distrito; las que no tienen ninguna se dejan como estaban (se mostrarán como "Zona #id").
     */
    public function up(): void
    {
        DB::statement('
            UPDATE programaciones
            SET zona_id = (SELECT MIN(zonas.id) FROM zonas WHERE zonas.distrito_id = programaciones.zona_id)
            WHERE EXISTS (SELECT 1 FROM zonas WHERE zonas.distrito_id = programaciones.zona_id)
        ');
    }

    /**
     * No hay vuelta atrás: no se puede saber qué distrito tenía cada programación.
     */
    public function down(): void
    {
        //
    }
};
