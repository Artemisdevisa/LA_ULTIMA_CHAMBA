<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Un grupo inactivo no se ofrece al programar ni ocupa a su personal.
     */
    public function up(): void
    {
        Schema::table('grupos_personal', function (Blueprint $table) {
            $table->boolean('activo')->default(true)->after('dias_semana');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('grupos_personal', function (Blueprint $table) {
            $table->dropColumn('activo');
        });
    }
};
