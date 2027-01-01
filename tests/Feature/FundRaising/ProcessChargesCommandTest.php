<?php

declare(strict_types=1);

namespace Tests\Feature\FundRaising;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ProcessChargesCommandTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['database.default' => 'pgsql']);
        DB::beginTransaction();
    }

    protected function tearDown(): void
    {
        DB::rollBack();
        parent::tearDown();
    }

    public function test_command_processes_active_campaigns(): void
    {
        $activeCampaign = DB::table('fund_raisings')
            ->where('status', true)
            ->where('fund_raising_status', 'active')
            ->first(['uuid', 'name']);

        $this->assertNotNull($activeCampaign, 'Se requiere al menos una campaña activa en la base local.');

        $this->artisan('festifondo:process-charges', ['--campaign' => $activeCampaign->uuid])
            ->expectsOutputToContain('[' . $activeCampaign->name . '] OK')
            ->assertExitCode(0);
    }

    public function test_command_reports_when_no_matching_active_campaign_exists(): void
    {
        $this->artisan('festifondo:process-charges', [
            '--campaign' => '00000000-0000-0000-0000-000000000000',
        ])
            ->expectsOutputToContain('No hay campañas activas para procesar.')
            ->assertExitCode(0);
    }
}
