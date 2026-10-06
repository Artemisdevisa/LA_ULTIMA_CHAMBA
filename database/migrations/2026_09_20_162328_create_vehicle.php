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
        Schema::create('vehicle', function (Blueprint $table) {
            $table->id();
            $table->string('codigo', 20)->unique();
            $table->string('nombre', 100)->unique();
            $table->string('placa', 7)->unique();
            $table->year('anio');
            $table->integer('capacidad_ocupantes');
            $table->integer('capacidad_carga');
            $table->text('descripcion');
            $table->boolean('estado')->default(true);
            //
            $table->foreignId('modelo_id')->constrained('modelos')->onDelete('cascade');
            $table->foreignId('color_id')->constrained('color_vehicle')->onDelete('cascade');
            $table->foreignId('tipo_vehiculo_id')->constrained('tipo_vehiculo')->onDelete('cascade');
            //
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('vehicle');
    }
};
