<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * El personal (trabajadores) y los usuarios (ciudadanos) dejan de compartir tabla de login.
     * El personal inicia sesión con su propia contraseña, guardada en "personal"; "users" queda
     * solo para ciudadanos.
     */
    public function up(): void
    {
        Schema::table('personal', function (Blueprint $table) {
            $table->string('password')->nullable()->after('activo');
            $table->rememberToken()->after('password');
        });

        // Copia la contraseña de la cuenta ligada a cada personal, antes de borrar esa cuenta.
        DB::table('users')->whereNotNull('personal_id')->get()->each(function ($usuario) {
            DB::table('personal')->where('id', $usuario->personal_id)->update([
                'password' => $usuario->password,
                'remember_token' => $usuario->remember_token,
                'activo' => $usuario->activo,
            ]);
        });

        DB::table('users')->whereNotNull('personal_id')->delete();

        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('personal_id');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('personal_id')->nullable()->after('id')->constrained('personal')->nullOnDelete();
        });

        Schema::table('personal', function (Blueprint $table) {
            $table->dropColumn(['password', 'remember_token']);
        });
    }
};
