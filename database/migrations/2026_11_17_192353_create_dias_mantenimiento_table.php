<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dias_mantenimiento', function (Blueprint $table) {
            $table->id();
            $table->foreignId('horario_mantenimiento_id')->constrained('horarios_mantenimiento')->cascadeOnDelete();
            $table->date('fecha');
            $table->text('observacion')->nullable();
            $table->string('imagen')->nullable();
            $table->string('estado', 20)->default('pendiente');
            $table->timestamps();

            $table->unique(['horario_mantenimiento_id', 'fecha']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dias_mantenimiento');
    }
};
