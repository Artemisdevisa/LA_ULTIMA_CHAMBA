<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('funciones', function (Blueprint $table) {
            $table->boolean('requiere_cuenta')->default(false)->after('acceso_app');
        });

        DB::table('funciones')->whereIn('nombre', ['Administrador', 'Conductor', 'Ayudante'])->update(['requiere_cuenta' => true]);
    }

    public function down(): void
    {
        Schema::table('funciones', function (Blueprint $table) {
            $table->dropColumn('requiere_cuenta');
        });
    }
};
