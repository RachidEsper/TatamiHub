<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Reservas: relaciona un usuario con una clase.
 * El índice único impide reservas duplicadas también a nivel de base de datos.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('class_session_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['user_id', 'class_session_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bookings');
    }
};
