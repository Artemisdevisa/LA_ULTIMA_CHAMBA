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
            $table->boolean('acceso_panel')->default(false)->after('acceso_app');
        });

        DB::table('funciones')->where('requiere_cuenta', true)->where('acceso_app', false)->update(['acceso_panel' => true]);
    }

    public function down(): void
    {
        Schema::table('funciones', function (Blueprint $table) {
            $table->dropColumn('acceso_panel');
        });
    }
};
