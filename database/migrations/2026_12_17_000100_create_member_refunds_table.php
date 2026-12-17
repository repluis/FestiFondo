<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Devoluciones: dinero de la caja de la campaña que se le regresa a un miembro.
 * No modifica sus pagos, cuotas ni moras.
 * oid, uuid y status se agregan en migraciones separadas (ver CLAUDE.md).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('member_refunds')) {
            Schema::create('member_refunds', function (Blueprint $table) {
                $table->id();
                $table->bigInteger('campaign_oid');
                $table->bigInteger('member_oid');
                $table->decimal('amount', 12, 2);
                $table->date('refund_date');
                $table->text('notes')->nullable();
                $table->bigInteger('created_by_oid')->nullable();
                $table->bigInteger('updated_by_oid')->nullable();
                $table->timestamps();

                $table->index(['campaign_oid', 'member_oid']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('member_refunds');
    }
};
