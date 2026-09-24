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
        Schema::create('programaciones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('zona_id');
            $table->foreignId('vehiculo_id')->constrained('vehicle');
            $table->foreignId('conductor_id')->constrained('personal');
            $table->foreignId('ayudante_id')->nullable()->constrained('personal');
            $table->foreignId('turno_id')->constrained('turnos');
            $table->string('dias_semana', 20);
            $table->date('fecha_inicio');
            $table->date('fecha_termino');
            $table->timestamp('creado_en')->useCurrent();
            $table->timestamp('actualizado_en')->useCurrent();

            $table->unique(
                ['turno_id', 'vehiculo_id', 'conductor_id', 'ayudante_id', 'fecha_inicio'],
                'prog_turno_veh_cond_ayud_inicio_uq'
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('programaciones');
    }
};
