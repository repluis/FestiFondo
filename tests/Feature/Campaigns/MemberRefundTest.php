<?php

declare(strict_types=1);

namespace Tests\Feature\Campaigns;

use App\Models\User;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Support\Facades\DB;
use Src\Campaigns\Domain\Repositories\CampaignMemberRepositoryInterface;
use Tests\TestCase;

/**
 * "Devolver": dinero que sale de la caja de la campaña hacia el miembro.
 * No toca pagos, cuotas ni moras. Corre contra Postgres real dentro de una
 * transacción que se revierte al final.
 */
class MemberRefundTest extends TestCase
{
    private object $campaign;
    private int    $memberOid;
    private int    $feeId;

    protected function setUp(): void
    {
        parent::setUp();

        config(['database.default' => 'pgsql']);
        DB::beginTransaction();
        $this->withoutMiddleware(PreventRequestForgery::class);
        $this->actingAs(User::first());

        DB::table('fund_raisings')->insert([
            'name' => 'test_member_refund', 'target_amount' => 0, 'collected_amount' => 0,
            'start_date' => '2026-12-01', 'fund_raising_status' => 'active', 'status' => true,
            'monthly_fee_amount' => 1.00, 'daily_penalty_rate' => 0.05, 'due_day' => 15,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->campaign = DB::table('fund_raisings')->where('name', 'test_member_refund')->first();

        DB::table('members')->insert([
            'identification' => 'TMR-1', 'first_name' => 'Prueba', 'last_name' => 'Devolver',
            'joined_at' => '2026-12-01', 'status' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->memberOid = (int) DB::table('members')->where('identification', 'TMR-1')->value('oid');

        DB::table('campaign_members')->insert([
            'campaign_oid' => $this->campaign->oid, 'member_oid' => $this->memberOid,
            'enrolled_at' => '2026-12-01', 'status' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->feeId = DB::table('monthly_fees')->insertGetId([
            'member_oid' => $this->memberOid, 'campaign_oid' => $this->campaign->oid,
            'period_year' => 2026, 'period_month' => 12, 'due_date' => '2026-12-15',
            'amount' => 10.00, 'amount_paid' => 0, 'balance' => 10.00, 'fee_status' => 'pending',
            'status' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);

        // Paga la cuota completa: $10
        $this->postJson('/v1/financial/transactions/apply-payment', [
            'member_oid' => $this->memberOid, 'campaign_oid' => $this->campaign->oid,
            'amount' => 10, 'transaction_date' => '2026-12-15',
        ])->assertOk();
    }

    protected function tearDown(): void
    {
        DB::rollBack();
        parent::tearDown();
    }

    private function refund(float $amount)
    {
        return $this->postJson("/v1/financial/campaigns/{$this->campaign->uuid}/members/{$this->memberOid}/refunds", [
            'amount' => $amount, 'refund_date' => '2026-12-20', 'notes' => 'fin de campaña',
        ]);
    }

    private function memberRow(): array
    {
        return collect(app(CampaignMemberRepositoryInterface::class)->listMembersWithBalance($this->campaign->oid))
            ->firstWhere('member_oid', $this->memberOid);
    }

    public function test_refund_does_not_touch_payments_fees_or_collected(): void
    {
        $this->refund(4)->assertStatus(201)->assertJson(['status' => true, 'data' => ['amount' => 4.0]]);

        $fee = DB::table('monthly_fees')->find($this->feeId);
        $this->assertSame('paid', $fee->fee_status);
        $this->assertEqualsWithDelta(10.0, (float) DB::table('fund_raisings')->where('oid', $this->campaign->oid)->value('collected_amount'), 0.001);

        $row = $this->memberRow();
        $this->assertEqualsWithDelta(10.0, (float) $row['total_paid_in_campaign'], 0.001);
        $this->assertEqualsWithDelta(4.0, (float) $row['refunded_in_campaign'], 0.001);
        $this->assertEqualsWithDelta(0.0, (float) $row['total_balance'], 0.001);
    }

    public function test_cannot_refund_more_than_paid_minus_already_refunded(): void
    {
        $this->refund(7)->assertStatus(201);
        $this->refund(3.01)->assertStatus(422)->assertJson(['status' => false]);
        $this->refund(3)->assertStatus(201);
    }

    public function test_cancel_refund_frees_it_again_and_history_lists_refunds(): void
    {
        $uuid = $this->refund(10)->json('data.uuid');

        $history = $this->getJson("/v1/financial/campaigns/{$this->campaign->uuid}/members/{$this->memberOid}/transactions")->json('data');
        $this->assertSame(['refund', 'payment'], array_column($history, 'kind'));

        $this->deleteJson("/v1/financial/campaigns/{$this->campaign->uuid}/refunds/{$uuid}")->assertOk();
        $this->deleteJson("/v1/financial/campaigns/{$this->campaign->uuid}/refunds/{$uuid}")->assertStatus(404);

        $this->assertEqualsWithDelta(0.0, (float) $this->memberRow()['refunded_in_campaign'], 0.001);
        $this->refund(10)->assertStatus(201);
    }

    public function test_campaign_page_shows_refund_in_cash_summary(): void
    {
        $this->refund(4)->assertStatus(201);

        // Recaudado $10 − Gastado $0 − Devuelto $4 = Disponible $6
        $this->get("/v1/financial/campaigns/{$this->campaign->uuid}")
            ->assertOk()
            ->assertSeeInOrder(['Devuelto', '$4.00'])
            ->assertSeeInOrder(['Disponible', '$6.00']);
    }
}
