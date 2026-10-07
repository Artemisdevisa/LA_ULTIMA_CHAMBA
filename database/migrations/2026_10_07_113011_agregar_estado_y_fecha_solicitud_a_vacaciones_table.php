<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vacaciones', function (Blueprint $table) {
            $table->string('estado', 20)->default('pendiente')->after('personal_id');
            $table->date('fecha_solicitud')->nullable()->after('estado');
        });

        // Lo que ya existía se registró bajo el flujo anterior (sin aprobación): ya estaba concedido.
        DB::table('vacaciones')->update([
            'estado' => 'aprobado',
            'fecha_solicitud' => DB::raw('fecha_inicio'),
        ]);

        Schema::table('vacaciones', function (Blueprint $table) {
            $table->date('fecha_solicitud')->nullable(false)->change();
        });
    }

    public function down(): void
    {
        Schema::table('vacaciones', function (Blueprint $table) {
            $table->dropColumn(['estado', 'fecha_solicitud']);
        });
    }
};
