<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('campaign_expenses', 'oid')) {
            Schema::table('campaign_expenses', function (Blueprint $table) {
                $table->bigInteger('oid')->nullable()->after('id');
            });
        }
        // PostgreSQL requiere NOT NULL antes de agregar IDENTITY
        DB::statement('ALTER TABLE public.campaign_expenses ALTER COLUMN oid SET NOT NULL;');
        DB::statement('ALTER TABLE public.campaign_expenses ALTER COLUMN oid ADD GENERATED ALWAYS AS IDENTITY;');
        DB::statement("SELECT setval('campaign_expenses_oid_seq', (SELECT COALESCE(MAX(oid), 1) FROM public.campaign_expenses));");
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE public.campaign_expenses ALTER COLUMN oid DROP IDENTITY IF EXISTS;');
        if (Schema::hasColumn('campaign_expenses', 'oid')) {
            Schema::table('campaign_expenses', function (Blueprint $table) {
                $table->dropColumn('oid');
            });
        }
    }
};
