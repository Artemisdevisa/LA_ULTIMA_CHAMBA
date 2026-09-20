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
        Schema::create('imagen_vehicle', function (Blueprint $table) {
            $table->id();
            $table->string('imagen', 255); 
            $table->boolean('es_perfil')->default(false);
            $table->foreignId('vehiculo_id')->constrained('vehicle')->onDelete('cascade');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('imagen_vehicle');
    }
};
