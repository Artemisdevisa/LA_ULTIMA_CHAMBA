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
        Schema::create('grupos_personal', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 100)->unique();
            $table->foreignId('turno_id')->constrained('turnos');
            $table->foreignId('zona_id')->constrained('zonas');
            $table->foreignId('vehiculo_id')->constrained('vehicle');
            $table->foreignId('conductor_id')->constrained('personal');
            $table->json('dias_semana');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('grupos_personal');
    }
};
