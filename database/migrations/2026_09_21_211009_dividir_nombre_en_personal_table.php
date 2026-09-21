<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * El nombre completo pasa a nombres + apellido paterno + apellido materno. Los registros que ya
     * existían conservan su texto en "nombres" y quedan con los apellidos vacíos hasta que se editen.
     */
    public function up(): void
    {
        Schema::table('personal', function (Blueprint $table) {
            $table->renameColumn('nombre', 'nombres');
        });

        Schema::table('personal', function (Blueprint $table) {
            $table->string('apellido_paterno', 100)->default('')->after('nombres');
            $table->string('apellido_materno', 100)->default('')->after('apellido_paterno');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('personal', function (Blueprint $table) {
            $table->dropColumn(['apellido_paterno', 'apellido_materno']);
        });

        Schema::table('personal', function (Blueprint $table) {
            $table->renameColumn('nombres', 'nombre');
        });
    }
};
