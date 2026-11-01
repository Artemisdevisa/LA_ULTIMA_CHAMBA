<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Cada fila es un permiso puntual: un módulo del panel más una acción sobre él
     * (ver, crear, editar, eliminar). Las Funciones se relacionan con los que tengan.
     */
    public function up(): void
    {
        Schema::create('permisos', function (Blueprint $table) {
            $table->id();
            $table->string('modulo', 40);
            $table->string('accion', 20);
            $table->timestamps();

            $table->unique(['modulo', 'accion']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('permisos');
    }
};
