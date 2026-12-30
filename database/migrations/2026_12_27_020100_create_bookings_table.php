<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('gym_id')->constrained()->restrictOnDelete();
            $table->uuid('space_id');
            // Sin clave foránea hasta que exista la autenticación.
            $table->uuid('user_id');
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->string('status', 20);
            $table->string('notes', 500)->nullable();
            $table->timestamps();

            // Impide que una reserva apunte a un espacio de otro gimnasio.
            $table->foreign(['gym_id', 'space_id'])->references(['gym_id', 'id'])->on('spaces')->restrictOnDelete();
            $table->index(['space_id', 'starts_at', 'ends_at']);
            $table->index(['gym_id', 'user_id', 'starts_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bookings');
    }
};
