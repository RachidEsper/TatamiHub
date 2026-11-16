<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Agrega el motivo de la consulta y un teléfono opcional.
 * Los mensajes que ya existían quedan con motivo "consulta" y sin teléfono.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('contact_messages', function (Blueprint $table) {
            $table->string('reason', 30)->default('consulta');
            $table->string('phone', 30)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('contact_messages', function (Blueprint $table) {
            $table->dropColumn(['reason', 'phone']);
        });
    }
};
