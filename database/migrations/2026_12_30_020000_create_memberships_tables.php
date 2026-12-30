<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('membership_plans', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('gym_id')->constrained()->restrictOnDelete();
            $table->string('name', 100);
            // En céntimos: los decimales flotantes pierden precisión.
            $table->unsignedInteger('price_cents');
            $table->unsignedSmallInteger('duration_count');
            $table->string('duration_unit', 10);
            // Vacío: sin límite.
            $table->unsignedSmallInteger('weekly_limit')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['gym_id', 'name']);
            $table->unique(['gym_id', 'id']);
        });

        Schema::create('memberships', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('gym_id')->constrained()->restrictOnDelete();
            $table->uuid('user_id');
            $table->uuid('membership_plan_id');
            // Fechas en el gimnasio, ambas inclusive.
            $table->date('starts_on');
            $table->date('ends_on');
            // Copiado del plan: cambiar el plan no altera lo que ya se pagó.
            $table->unsignedSmallInteger('weekly_limit')->nullable();
            $table->dateTime('cancelled_at')->nullable();
            $table->timestamps();

            $table->foreign(['gym_id', 'user_id'])->references(['gym_id', 'user_id'])->on('gym_members')->restrictOnDelete();
            $table->foreign(['gym_id', 'membership_plan_id'])->references(['gym_id', 'id'])->on('membership_plans')->restrictOnDelete();
            $table->unique(['gym_id', 'id']);
            $table->index(['gym_id', 'user_id', 'ends_on']);
            $table->index(['gym_id', 'ends_on']);
        });

        // Días en que la membresía no corre. Ya están sumados a su vencimiento.
        Schema::create('membership_freezes', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('gym_id')->constrained()->restrictOnDelete();
            $table->uuid('membership_id');
            $table->date('starts_on');
            $table->date('ends_on');
            $table->timestamps();

            $table->foreign(['gym_id', 'membership_id'])->references(['gym_id', 'id'])->on('memberships')->restrictOnDelete();
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('gym_id')->constrained()->restrictOnDelete();
            $table->uuid('membership_id');
            $table->unsignedInteger('amount_cents');
            $table->string('method', 20);
            $table->string('operation_number', 50)->nullable();
            // Quien lo registró en recepción.
            $table->foreignUuid('recorded_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->dateTime('voided_at')->nullable();
            $table->timestamps();

            $table->foreign(['gym_id', 'membership_id'])->references(['gym_id', 'id'])->on('memberships')->restrictOnDelete();
            // Una operación no paga dos membresías. Al anular el pago, su número se puede volver a usar.
            $table->string('active_operation', 50)->nullable()->virtualAs('if(voided_at is null, operation_number, null)');
            $table->unique(['gym_id', 'method', 'active_operation']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
        Schema::dropIfExists('membership_freezes');
        Schema::dropIfExists('memberships');
        Schema::dropIfExists('membership_plans');
    }
};
