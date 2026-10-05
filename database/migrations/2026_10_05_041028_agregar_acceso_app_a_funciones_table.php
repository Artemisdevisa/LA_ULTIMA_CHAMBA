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
            $table->boolean('acceso_app')->default(false)->after('es_predefinida');
        });

        DB::table('funciones')->whereIn('nombre', ['Conductor', 'Ayudante'])->update(['acceso_app' => true]);
    }

    public function down(): void
    {
        Schema::table('funciones', function (Blueprint $table) {
            $table->dropColumn('acceso_app');
        });
    }
};
