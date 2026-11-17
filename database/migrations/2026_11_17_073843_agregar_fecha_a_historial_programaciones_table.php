<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * El día al que se refiere un registro del historial (un cambio individual afecta a un solo día).
     * Queda vacío en los registros de toda la programación, como crearla o finalizarla.
     */
    public function up(): void
    {
        Schema::table('historial_programaciones', function (Blueprint $table) {
            $table->date('fecha')->nullable()->after('programacion_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('historial_programaciones', function (Blueprint $table) {
            $table->dropColumn('fecha');
        });
    }
};
