<?php

declare(strict_types=1);

namespace Tests\Feature\Transactions;

use App\Models\User;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * "Devolver": devuelve todo o parte de lo pagado por un miembro en una campaña.
 * Corre contra Postgres real dentro de una transacción que se revierte al final.
 */
class RefundPaymentTest extends TestCase
{
    private object $campaign;
    private int    $memberOid;
    private int    $feeId;
    private int    $penaltyId;

    protected function setUp(): void
    {
        parent::setUp();

        config(['database.default' => 'pgsql']);
        DB::beginTransaction();
        $this->withoutMiddleware(PreventRequestForgery::class);
        $this->actingAs(User::first());

        DB::table('fund_raisings')->insert([
            'name' => 'test_refund', 'target_amount' => 100, 'collected_amount' => 0,
            'start_date' => '2026-12-01', 'fund_raising_status' => 'active', 'status' => true,
            'monthly_fee_amount' => 1.00, 'daily_penalty_rate' => 0.05, 'due_day' => 15,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->campaign = DB::table('fund_raisings')->where('name', 'test_refund')->first();

        DB::table('members')->insert([
            'identification' => 'TRF-1', 'first_name' => 'Prueba', 'last_name' => 'Devolver',
            'joined_at' => '2026-12-01', 'status' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->memberOid = (int) DB::table('members')->where('identification', 'TRF-1')->value('oid');

        DB::table('campaign_members')->insert([
            'campaign_oid' => $this->campaign->oid, 'member_oid' => $this->memberOid,
            'enrolled_at' => '2026-12-01', 'status' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->feeId = DB::table('monthly_fees')->insertGetId([
            'member_oid' => $this->memberOid, 'campaign_oid' => $this->campaign->oid,
            'period_year' => 2026, 'period_month' => 12, 'due_date' => '2026-12-15',
            'amount' => 1.00, 'amount_paid' => 0, 'balance' => 1.00, 'fee_status' => 'pending',
            'status' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->penaltyId = DB::table('penalties')->insertGetId([
            'member_oid' => $this->memberOid, 'campaign_oid' => $this->campaign->oid,
            'period_year' => 2026, 'period_month' => 12, 'penalty_date' => '2026-12-16',
            'days_overdue' => 1, 'daily_rate_snapshot' => 0.05, 'amount' => 0.05,
            'amount_paid' => 0, 'balance' => 0.05, 'penalty_status' => 'pending',
            'status' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);

        // Paga todo: $0.05 mora + $1.00 cuota
        $this->postJson('/v1/financial/transactions/apply-payment', [
            'member_oid' => $this->memberOid, 'campaign_oid' => $this->campaign->oid,
            'amount' => 1.05, 'transaction_date' => '2026-12-17',
        ])->assertOk();
    }

    protected function tearDown(): void
    {
        DB::rollBack();
        parent::tearDown();
    }

    private function refund(float $amount)
    {
        return $this->postJson('/v1/financial/transactions/refund', [
            'member_oid' => $this->memberOid, 'campaign_oid' => $this->campaign->oid,
            'amount' => $amount, 'transaction_date' => '2026-12-18', 'notes' => 'se retira',
        ]);
    }

    private function collected(): float
    {
        return (float) DB::table('fund_raisings')->where('oid', $this->campaign->oid)->value('collected_amount');
    }

    public function test_partial_refund_reopens_latest_fee_first(): void
    {
        $this->refund(0.50)->assertOk()->assertJson(['status' => true, 'data' => [
            'reverted_from_fees' => 0.5, 'reverted_from_penalties' => 0, 'remaining_refundable' => 0.55,
        ]]);

        $fee = DB::table('monthly_fees')->find($this->feeId);
        $this->assertSame('partial', $fee->fee_status);
        $this->assertEqualsWithDelta(0.50, (float) $fee->balance, 0.001);
        $this->assertSame('paid', DB::table('penalties')->find($this->penaltyId)->penalty_status);
        $this->assertEqualsWithDelta(0.55, $this->collected(), 0.001);
    }

    public function test_full_refund_reverts_everything_and_shows_in_member_list(): void
    {
        $this->refund(1.05)->assertOk();

        $this->assertSame('pending', DB::table('monthly_fees')->find($this->feeId)->fee_status);
        $this->assertSame('pending', DB::table('penalties')->find($this->penaltyId)->penalty_status);
        $this->assertEqualsWithDelta(0.0, $this->collected(), 0.001);

        $row = collect(app(\Src\Campaigns\Domain\Repositories\CampaignMemberRepositoryInterface::class)
            ->listMembersWithBalance($this->campaign->oid))
            ->firstWhere('member_oid', $this->memberOid);
        $this->assertEqualsWithDelta(0.0, (float) $row['total_paid_in_campaign'], 0.001);
        $this->assertEqualsWithDelta(1.05, (float) $row['total_balance'], 0.001);
        $this->assertSame('2026-12-17', (string) $row['last_payment_date']);

        $this->assertEqualsWithDelta(1.05, app(\Src\Campaigns\Domain\Repositories\CampaignMemberRepositoryInterface::class)
            ->totalRefunded($this->campaign->oid), 0.001);
    }

    public function test_cannot_refund_more_than_paid(): void
    {
        $this->refund(2.00)->assertStatus(422)->assertJson(['status' => false]);
        $this->assertEqualsWithDelta(1.05, $this->collected(), 0.001);
    }
}
