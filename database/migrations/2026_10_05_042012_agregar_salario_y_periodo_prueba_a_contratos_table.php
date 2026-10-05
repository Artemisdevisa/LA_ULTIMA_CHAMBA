<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('contratos', function (Blueprint $table) {
            $table->decimal('salario', 10, 2)->nullable()->after('fecha_termino');
            $table->unsignedSmallInteger('periodo_prueba_dias')->nullable()->after('salario');
        });
    }

    public function down(): void
    {
        Schema::table('contratos', function (Blueprint $table) {
            $table->dropColumn(['salario', 'periodo_prueba_dias']);
        });
    }
};
