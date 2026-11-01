<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * El distrito dice a qué zona de servicio pertenece el ciudadano (para calificar la recolección
     * de su zona). Nullable porque los ciudadanos sembrados antes de esto no lo tienen.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('distrito_id')->nullable()->after('email')->constrained('distritos')->nullOnDelete();
            $table->string('telefono', 9)->nullable()->after('distrito_id');
            $table->string('direccion', 255)->nullable()->after('telefono');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('distrito_id');
            $table->dropColumn(['telefono', 'direccion']);
        });
    }
};
