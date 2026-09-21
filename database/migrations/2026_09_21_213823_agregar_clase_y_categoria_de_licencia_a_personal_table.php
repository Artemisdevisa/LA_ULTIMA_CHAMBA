<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Solo los conductores tienen licencia: además del número, se registra su clase y su categoría.
     */
    public function up(): void
    {
        Schema::table('personal', function (Blueprint $table) {
            $table->string('licencia_clase', 1)->nullable()->after('licencia');
            $table->string('licencia_categoria', 5)->nullable()->after('licencia_clase');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('personal', function (Blueprint $table) {
            $table->dropColumn(['licencia_clase', 'licencia_categoria']);
        });
    }
};
