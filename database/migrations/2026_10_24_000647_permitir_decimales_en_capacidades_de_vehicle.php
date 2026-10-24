<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * La carga y la compactación se miden en toneladas, y un camión puede cargar 7.5 Tn: no caben en un entero.
     */
    public function up(): void
    {
        Schema::table('vehicle', function (Blueprint $table) {
            $table->decimal('capacidad_carga', 8, 2)->change();
            $table->decimal('capacidad_compactacion', 8, 2)->default(0)->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('vehicle', function (Blueprint $table) {
            $table->integer('capacidad_carga')->change();
            $table->integer('capacidad_compactacion')->default(0)->change();
        });
    }
};
