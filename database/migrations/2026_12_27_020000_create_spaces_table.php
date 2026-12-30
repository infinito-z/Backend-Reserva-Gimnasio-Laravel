<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('spaces', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('gym_id')->constrained()->restrictOnDelete();
            $table->string('name', 100);
            $table->string('description', 500)->default('');
            $table->unsignedSmallInteger('capacity');
            $table->unsignedTinyInteger('type')->index();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();

            $table->unique(['gym_id', 'name']);
            // Permite que otras tablas exijan que el espacio sea de su mismo gimnasio.
            $table->unique(['gym_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('spaces');
    }
};
