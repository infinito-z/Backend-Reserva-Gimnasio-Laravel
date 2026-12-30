<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('activities', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('gym_id')->constrained()->restrictOnDelete();
            // Vacío cuando lo hizo un comando y no una persona.
            $table->foreignUuid('user_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('event', 20);
            $table->string('subject_type', 40);
            $table->uuid('subject_id');
            $table->string('subject_label');
            $table->json('changed_values')->nullable();
            $table->dateTime('created_at');

            $table->index(['gym_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activities');
    }
};
