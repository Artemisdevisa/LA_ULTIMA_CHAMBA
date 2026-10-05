<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('asistencias')->where('estado', 'tardanza')->update(['estado' => 'presente']);
        DB::table('asistencias')->where('estado', 'falta')->update(['estado' => 'ausente', 'hora_marcado' => null]);

        Schema::table('asistencias', function (Blueprint $table) {
            $table->index('personal_id');
            $table->dropUnique(['personal_id', 'fecha']);
            $table->string('tipo', 10)->nullable()->after('hora_marcado');
            $table->foreignId('turno_id')->nullable()->after('tipo')->constrained('turnos')->nullOnDelete();
            $table->text('notas')->nullable()->after('estado');
        });

        DB::table('asistencias')->where('estado', 'presente')->update(['tipo' => 'entrada']);
    }

    public function down(): void
    {
        DB::table('asistencias')->where('estado', 'ausente')->update(['estado' => 'falta']);

        Schema::table('asistencias', function (Blueprint $table) {
            $table->dropConstrainedForeignId('turno_id');
            $table->dropColumn(['tipo', 'notas']);
            $table->unique(['personal_id', 'fecha']);
        });
    }
};
