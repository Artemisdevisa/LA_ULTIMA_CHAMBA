<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Observación que el conductor escribe en la app móvil al finalizar el recorrido.
     */
    public function up(): void
    {
        Schema::table('recorridos', function (Blueprint $table) {
            $table->string('observacion', 500)->nullable()->after('hora_fin_real');
        });
    }

    public function down(): void
    {
        Schema::table('recorridos', function (Blueprint $table) {
            $table->dropColumn('observacion');
        });
    }
};
