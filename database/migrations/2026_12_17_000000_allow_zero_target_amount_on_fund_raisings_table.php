<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * La meta de recaudación pasa a ser opcional: 0 = "sin meta".
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE fund_raisings DROP CONSTRAINT IF EXISTS chk_fr_target;');
        DB::statement('ALTER TABLE fund_raisings ADD CONSTRAINT chk_fr_target CHECK (target_amount >= 0);');
        DB::statement('ALTER TABLE fund_raisings ALTER COLUMN target_amount SET DEFAULT 0;');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE fund_raisings ALTER COLUMN target_amount DROP DEFAULT;');
        DB::statement('ALTER TABLE fund_raisings DROP CONSTRAINT IF EXISTS chk_fr_target;');
        DB::statement('ALTER TABLE fund_raisings ADD CONSTRAINT chk_fr_target CHECK (target_amount > 0) NOT VALID;');
    }
};
