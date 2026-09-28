<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Antes de borrar la columna, cada ayudante_id que ya exista pasa a la tabla pivote.
        DB::table('recorridos')->whereNotNull('ayudante_id')->get(['id', 'ayudante_id'])->each(function ($recorrido) {
            DB::table('ayudante_recorrido')->insertOrIgnore([
                'recorrido_id' => $recorrido->id,
                'personal_id' => $recorrido->ayudante_id,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });

        if (DB::getDriverName() === 'sqlite') {
            DB::statement('PRAGMA foreign_keys=OFF;');

            Schema::create('recorridos_temp', function (Blueprint $table) {
                $table->id();
                $table->foreignId('programacion_id')->constrained('programaciones');
                $table->date('fecha_ejecucion');
                $table->string('estado', 20)->default('pendiente');
                $table->timestamp('hora_inicio_real')->nullable();
                $table->timestamp('hora_fin_real')->nullable();
                $table->foreignId('conductor_id')->constrained('personal');
                $table->timestamp('creado_en')->useCurrent();
                $table->timestamp('actualizado_en')->useCurrent();

                $table->unique(['programacion_id', 'fecha_ejecucion']);
            });

            DB::statement('INSERT INTO recorridos_temp (id, programacion_id, fecha_ejecucion, estado, hora_inicio_real, hora_fin_real, conductor_id, creado_en, actualizado_en) SELECT id, programacion_id, fecha_ejecucion, estado, hora_inicio_real, hora_fin_real, conductor_id, creado_en, actualizado_en FROM recorridos;');

            Schema::drop('recorridos');
            Schema::rename('recorridos_temp', 'recorridos');

            DB::statement('PRAGMA foreign_keys=ON;');
        } else {
            Schema::table('recorridos', function (Blueprint $table) {
                $table->dropForeign(['ayudante_id']);
                $table->dropColumn('ayudante_id');
            });
        }
    }

    public function down(): void
    {
        Schema::table('recorridos', function (Blueprint $table) {
            $table->foreignId('ayudante_id')->nullable()->constrained('personal');
        });
    }
};
