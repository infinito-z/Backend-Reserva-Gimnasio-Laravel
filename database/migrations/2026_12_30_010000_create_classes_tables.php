<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('class_types', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('gym_id')->constrained()->restrictOnDelete();
            $table->string('name', 100);
            $table->string('description', 500)->default('');
            $table->unsignedSmallInteger('duration_minutes');
            $table->string('difficulty', 20);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['gym_id', 'name']);
            // Permite que otras tablas exijan que el tipo sea de su mismo gimnasio.
            $table->unique(['gym_id', 'id']);
        });

        // Horario que se repite cada semana.
        Schema::create('class_schedules', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('gym_id')->constrained()->restrictOnDelete();
            $table->uuid('class_type_id');
            $table->uuid('space_id');
            $table->uuid('instructor_id');
            // De 1 (lunes) a 7 (domingo) y HH:MM, en la hora del gimnasio.
            $table->unsignedTinyInteger('weekday');
            $table->string('start_time', 5);
            // Copiada del tipo: cambiar el tipo no altera un horario que ya se revisó sin cruces.
            $table->unsignedSmallInteger('duration_minutes');
            $table->unsignedSmallInteger('capacity');
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->foreign(['gym_id', 'class_type_id'])->references(['gym_id', 'id'])->on('class_types')->restrictOnDelete();
            $table->foreign(['gym_id', 'space_id'])->references(['gym_id', 'id'])->on('spaces')->restrictOnDelete();
            $table->foreign(['gym_id', 'instructor_id'])->references(['gym_id', 'user_id'])->on('gym_members')->restrictOnDelete();
            $table->unique(['gym_id', 'id']);
        });

        // Cada fecha concreta de un horario.
        Schema::create('class_sessions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('gym_id')->constrained()->restrictOnDelete();
            $table->uuid('class_schedule_id');
            $table->uuid('class_type_id');
            $table->uuid('space_id');
            $table->uuid('instructor_id');
            // Fecha en el gimnasio. Junto al horario, evita generar dos veces la misma sesión.
            $table->date('local_date');
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->unsignedSmallInteger('capacity');
            $table->string('status', 20);
            $table->timestamps();

            $table->foreign(['gym_id', 'class_schedule_id'])->references(['gym_id', 'id'])->on('class_schedules')->restrictOnDelete();
            $table->foreign(['gym_id', 'class_type_id'])->references(['gym_id', 'id'])->on('class_types')->restrictOnDelete();
            $table->foreign(['gym_id', 'space_id'])->references(['gym_id', 'id'])->on('spaces')->restrictOnDelete();
            $table->foreign(['gym_id', 'instructor_id'])->references(['gym_id', 'user_id'])->on('gym_members')->restrictOnDelete();
            $table->unique(['class_schedule_id', 'local_date']);
            $table->unique(['gym_id', 'id']);
            $table->index(['gym_id', 'starts_at']);
            $table->index(['space_id', 'starts_at', 'ends_at']);
        });

        Schema::create('enrollments', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('gym_id')->constrained()->restrictOnDelete();
            $table->uuid('class_session_id');
            $table->uuid('user_id');
            $table->string('status', 20);
            // Orden de llegada a la lista de espera. No es el puesto: tiene huecos cuando alguien se retira.
            $table->unsignedInteger('waitlist_order')->nullable();
            $table->timestamps();

            $table->foreign(['gym_id', 'class_session_id'])->references(['gym_id', 'id'])->on('class_sessions')->restrictOnDelete();
            $table->foreign(['gym_id', 'user_id'])->references(['gym_id', 'user_id'])->on('gym_members')->restrictOnDelete();
            // Quien cancela y vuelve a inscribirse reutiliza su registro.
            $table->unique(['class_session_id', 'user_id']);
            $table->index(['gym_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('enrollments');
        Schema::dropIfExists('class_sessions');
        Schema::dropIfExists('class_schedules');
        Schema::dropIfExists('class_types');
    }
};
