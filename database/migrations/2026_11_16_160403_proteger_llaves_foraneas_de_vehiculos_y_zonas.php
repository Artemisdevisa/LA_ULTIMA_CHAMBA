<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Borrar un color, tipo, modelo, marca o distrito ya no arrastra en cascada a sus vehículos,
     * modelos o zonas: la base lo impide. Además programaciones.zona_id pasa a tener llave foránea.
     */
    public function up(): void
    {
        Schema::table('vehicle', function (Blueprint $table) {
            $table->dropForeign(['color_id']);
            $table->dropForeign(['modelo_id']);
            $table->dropForeign(['tipo_vehiculo_id']);

            $table->foreign('color_id')->references('id')->on('color_vehicle')->restrictOnDelete();
            $table->foreign('modelo_id')->references('id')->on('modelos')->restrictOnDelete();
            $table->foreign('tipo_vehiculo_id')->references('id')->on('tipo_vehiculo')->restrictOnDelete();
        });

        Schema::table('modelos', function (Blueprint $table) {
            $table->dropForeign(['marca_id']);
            $table->foreign('marca_id')->references('id')->on('marcas')->restrictOnDelete();
        });

        Schema::table('zonas', function (Blueprint $table) {
            $table->dropForeign(['distrito_id']);
            $table->foreign('distrito_id')->references('id')->on('distritos')->restrictOnDelete();
        });

        Schema::table('programaciones', function (Blueprint $table) {
            $table->foreign('zona_id')->references('id')->on('zonas')->restrictOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('programaciones', function (Blueprint $table) {
            $table->dropForeign(['zona_id']);
        });

        Schema::table('zonas', function (Blueprint $table) {
            $table->dropForeign(['distrito_id']);
            $table->foreign('distrito_id')->references('id')->on('distritos')->cascadeOnDelete();
        });

        Schema::table('modelos', function (Blueprint $table) {
            $table->dropForeign(['marca_id']);
            $table->foreign('marca_id')->references('id')->on('marcas')->cascadeOnDelete();
        });

        Schema::table('vehicle', function (Blueprint $table) {
            $table->dropForeign(['color_id']);
            $table->dropForeign(['modelo_id']);
            $table->dropForeign(['tipo_vehiculo_id']);

            $table->foreign('color_id')->references('id')->on('color_vehicle')->cascadeOnDelete();
            $table->foreign('modelo_id')->references('id')->on('modelos')->cascadeOnDelete();
            $table->foreign('tipo_vehiculo_id')->references('id')->on('tipo_vehiculo')->cascadeOnDelete();
        });
    }
};
