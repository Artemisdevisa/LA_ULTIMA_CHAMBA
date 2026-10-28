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
        Schema::create('historial_grupos_personal', function (Blueprint $table) {
            $table->id();
            $table->foreignId('grupo_personal_id')->constrained('grupos_personal')->cascadeOnDelete();
            $table->string('usuario_nombre', 150)->nullable();
            $table->string('accion', 30);
            $table->string('detalle', 255)->nullable();
            $table->json('cambios')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('historial_grupos_personal');
    }
};
