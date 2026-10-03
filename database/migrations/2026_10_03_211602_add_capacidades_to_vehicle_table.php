<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('vehicle', function (Blueprint $table) {
            $table->integer('capacidad_combustible')->default(0)->after('capacidad_carga');
            $table->integer('capacidad_compactacion')->default(0)->after('capacidad_combustible');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('vehicle', function (Blueprint $table) {
            $table->dropColumn(['capacidad_combustible', 'capacidad_compactacion']);
        });
    }
};
