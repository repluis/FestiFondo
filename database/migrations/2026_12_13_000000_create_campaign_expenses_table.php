<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Egresos (gastos) de una campaña: en qué se gastó el dinero recaudado.
 * oid, uuid y status se agregan en migraciones separadas (ver CLAUDE.md).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('campaign_expenses')) {
            Schema::create('campaign_expenses', function (Blueprint $table) {
                $table->id();
                $table->bigInteger('campaign_oid');
                $table->string('description', 255);
                $table->decimal('amount', 12, 2);
                $table->date('expense_date');
                $table->text('notes')->nullable();
                $table->bigInteger('created_by_oid')->nullable();
                $table->bigInteger('updated_by_oid')->nullable();
                $table->timestamps();

                $table->index('campaign_oid');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('campaign_expenses');
    }
};
