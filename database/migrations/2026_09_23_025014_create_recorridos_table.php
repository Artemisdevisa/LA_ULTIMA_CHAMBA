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
        Schema::create('recorridos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('programacion_id')->constrained('programaciones');
            $table->date('fecha_ejecucion');
            $table->string('estado', 20)->default('pendiente');
            $table->timestamp('hora_inicio_real')->nullable();
            $table->timestamp('hora_fin_real')->nullable();
            $table->foreignId('conductor_id')->constrained('personal');
            $table->foreignId('ayudante_id')->nullable()->constrained('personal');
            $table->timestamp('creado_en')->useCurrent();
            $table->timestamp('actualizado_en')->useCurrent();

            $table->unique(['programacion_id', 'fecha_ejecucion']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('recorridos');
    }
};
