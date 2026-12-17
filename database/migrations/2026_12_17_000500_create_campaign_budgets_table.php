<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Apartados (presupuestos): dinero de la campaña reservado para una compra futura.
 * budget_status: reserved (apartado) | bought (se compró → egreso) | cancelled (se liberó).
 * oid, uuid y status se agregan en migraciones separadas (ver CLAUDE.md).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('campaign_budgets')) {
            Schema::create('campaign_budgets', function (Blueprint $table) {
                $table->id();
                $table->bigInteger('campaign_oid');
                $table->string('description', 255);
                $table->decimal('amount', 12, 2);
                $table->date('planned_date')->nullable();
                $table->text('notes')->nullable();
                $table->string('budget_status', 20)->default('reserved');
                $table->bigInteger('expense_oid')->nullable();   // egreso creado al comprar
                $table->timestamp('resolved_at')->nullable();     // cuándo se compró o canceló
                $table->bigInteger('created_by_oid')->nullable();
                $table->bigInteger('updated_by_oid')->nullable();
                $table->timestamps();

                $table->index(['campaign_oid', 'budget_status']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('campaign_budgets');
    }
};
