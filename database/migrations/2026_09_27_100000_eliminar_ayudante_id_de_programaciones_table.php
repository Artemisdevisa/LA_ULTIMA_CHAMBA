<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            DB::statement('PRAGMA foreign_keys=OFF;');

            Schema::create('programaciones_temp', function (Blueprint $table) {
                $table->id();
                $table->foreignId('zona_id');
                $table->foreignId('vehiculo_id')->constrained('vehicle');
                $table->foreignId('conductor_id')->constrained('personal');
                $table->foreignId('turno_id')->constrained('turnos');
                $table->text('dias_semana');
                $table->date('fecha_inicio');
                $table->date('fecha_termino');
                $table->timestamp('creado_en')->useCurrent();
                $table->timestamp('actualizado_en')->useCurrent();
            });

            DB::statement('INSERT INTO programaciones_temp (id, zona_id, vehiculo_id, conductor_id, turno_id, dias_semana, fecha_inicio, fecha_termino, creado_en, actualizado_en) SELECT id, zona_id, vehiculo_id, conductor_id, turno_id, dias_semana, fecha_inicio, fecha_termino, creado_en, actualizado_en FROM programaciones;');

            Schema::drop('programaciones');
            Schema::rename('programaciones_temp', 'programaciones');

            DB::statement('PRAGMA foreign_keys=ON;');
        } else {
            Schema::table('programaciones', function (Blueprint $table) {
                $table->dropForeign(['ayudante_id']);
                $table->index('turno_id');
                $table->dropUnique('prog_turno_veh_cond_ayud_inicio_uq');
                $table->dropColumn('ayudante_id');
                $table->text('dias_semana')->change();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('programaciones', function (Blueprint $table) {
            $table->foreignId('ayudante_id')->nullable()->constrained('personal');
        });
    }
};
