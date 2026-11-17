<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Cada día (recorrido) guarda su propio turno y vehículo, igual que ya guarda su conductor y ayudantes:
     * así un cambio individual puede modificar un solo día sin tocar el resto de la programación.
     * Los días existentes toman el turno y el vehículo de su programación.
     */
    public function up(): void
    {
        Schema::table('recorridos', function (Blueprint $table) {
            $table->foreignId('turno_id')->nullable()->after('programacion_id')->constrained('turnos')->restrictOnDelete();
            $table->foreignId('vehiculo_id')->nullable()->after('turno_id')->constrained('vehicle')->restrictOnDelete();
        });

        DB::statement('update recorridos set turno_id = (select turno_id from programaciones where programaciones.id = recorridos.programacion_id)');
        DB::statement('update recorridos set vehiculo_id = (select vehiculo_id from programaciones where programaciones.id = recorridos.programacion_id)');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('recorridos', function (Blueprint $table) {
            $table->dropConstrainedForeignId('vehiculo_id');
            $table->dropConstrainedForeignId('turno_id');
        });
    }
};
