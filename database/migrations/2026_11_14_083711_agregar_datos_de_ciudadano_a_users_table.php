<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Datos que el ciudadano registra desde la app móvil: su DNI y la zona donde vive (para ver las
     * programaciones y el recorrido del camión de su zona). Además, cada ciudadano califica un
     * recorrido una sola vez.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('dni', 8)->nullable()->unique()->after('name');
            $table->foreignId('zona_id')->nullable()->after('distrito_id')->constrained('zonas')->nullOnDelete();
        });

        Schema::table('resenas', function (Blueprint $table) {
            $table->unique(['usuario_id', 'recorrido_id']);
        });
    }

    public function down(): void
    {
        Schema::table('resenas', function (Blueprint $table) {
            // La llave foránea de usuario_id usa este índice: se le da uno propio antes de quitar el único
            $table->index('usuario_id');
            $table->dropUnique(['usuario_id', 'recorrido_id']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('zona_id');
            $table->dropUnique(['dni']);
            $table->dropColumn('dni');
        });
    }
};
