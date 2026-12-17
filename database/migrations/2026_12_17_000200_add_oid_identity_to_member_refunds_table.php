<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('member_refunds', 'oid')) {
            Schema::table('member_refunds', function (Blueprint $table) {
                $table->bigInteger('oid')->nullable()->after('id');
            });
        }
        // PostgreSQL requiere NOT NULL antes de agregar IDENTITY
        DB::statement('ALTER TABLE public.member_refunds ALTER COLUMN oid SET NOT NULL;');
        DB::statement('ALTER TABLE public.member_refunds ALTER COLUMN oid ADD GENERATED ALWAYS AS IDENTITY;');
        DB::statement("SELECT setval('member_refunds_oid_seq', (SELECT COALESCE(MAX(oid), 1) FROM public.member_refunds));");
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE public.member_refunds ALTER COLUMN oid DROP IDENTITY IF EXISTS;');
        if (Schema::hasColumn('member_refunds', 'oid')) {
            Schema::table('member_refunds', function (Blueprint $table) {
                $table->dropColumn('oid');
            });
        }
    }
};
