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
        Schema::create('personal', function (Blueprint $table) {
            $table->id();
            $table->string('nombres', 150);
            $table->string('apellido_paterno', 100);
            $table->string('apellido_materno', 100);
            $table->string('dni', 8)->unique();
            $table->string('licencia', 20)->nullable()->unique();
            $table->string('licencia_clase', 1)->nullable();
            $table->string('licencia_categoria', 5)->nullable();
            $table->string('email', 150)->unique();
            $table->string('direccion', 255)->nullable();
            $table->date('fecha_nacimiento');
            $table->string('imagen', 255)->nullable();
            $table->foreignId('funcion_id')->constrained('funciones');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('personal');
    }
};
