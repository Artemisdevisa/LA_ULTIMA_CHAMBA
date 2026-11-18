<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mantenimiento_dias', function (Blueprint $table) {
            $table->id();
            $table->foreignId('horario_id')->constrained('mantenimiento_horarios')->cascadeOnDelete();
            $table->date('fecha');
            $table->text('observacion')->nullable();
            $table->string('imagen')->nullable();
            $table->string('estado', 20)->default('pendiente');
            $table->timestamps();

            $table->unique(['horario_id', 'fecha']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mantenimiento_dias');
    }
};
