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
        Schema::create('ayudante_grupo_personal', function (Blueprint $table) {
            $table->id();
            $table->foreignId('grupo_personal_id')->constrained('grupos_personal')->cascadeOnDelete();
            $table->foreignId('personal_id')->constrained('personal');
            $table->timestamps();

            $table->unique(['grupo_personal_id', 'personal_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ayudante_grupo_personal');
    }
};
