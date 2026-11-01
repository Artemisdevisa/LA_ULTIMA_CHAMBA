<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('funcion_permiso', function (Blueprint $table) {
            $table->id();
            $table->foreignId('funcion_id')->constrained('funciones')->cascadeOnDelete();
            $table->foreignId('permiso_id')->constrained('permisos')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['funcion_id', 'permiso_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('funcion_permiso');
    }
};
