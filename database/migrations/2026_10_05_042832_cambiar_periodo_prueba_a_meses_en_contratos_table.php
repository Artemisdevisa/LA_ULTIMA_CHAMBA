<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('contratos', function (Blueprint $table) {
            $table->dropColumn('periodo_prueba_dias');
            $table->unsignedTinyInteger('periodo_prueba_meses')->nullable()->after('salario');
        });
    }

    public function down(): void
    {
        Schema::table('contratos', function (Blueprint $table) {
            $table->dropColumn('periodo_prueba_meses');
            $table->unsignedSmallInteger('periodo_prueba_dias')->nullable()->after('salario');
        });
    }
};
