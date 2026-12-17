<?php

declare(strict_types=1);

namespace Tests\Feature\Campaigns;

use App\Models\User;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Apartados: dinero reservado para una compra futura.
 * Apartar no saca dinero de la caja; "Se compró" lo convierte en egreso;
 * "Cancelar" lo libera. Corre contra Postgres real en una transacción revertida.
 */
class CampaignBudgetTest extends TestCase
{
    private object $campaign;

    protected function setUp(): void
    {
        parent::setUp();

        config(['database.default' => 'pgsql']);
        DB::beginTransaction();
        $this->withoutMiddleware(PreventRequestForgery::class);
        $this->actingAs(User::first());

        DB::table('fund_raisings')->insert([
            'name' => 'test_budgets', 'target_amount' => 0, 'collected_amount' => 50,
            'start_date' => '2026-12-01', 'fund_raising_status' => 'active', 'status' => true,
            'monthly_fee_amount' => 1.00, 'daily_penalty_rate' => 0.05, 'due_day' => 15,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->campaign = DB::table('fund_raisings')->where('name', 'test_budgets')->first();
    }

    protected function tearDown(): void
    {
        DB::rollBack();
        parent::tearDown();
    }

    private function url(string $suffix = ''): string
    {
        return "/v1/financial/campaigns/{$this->campaign->uuid}/budgets{$suffix}";
    }

    private function reserve(float $amount, string $description = 'Parrillada'): string
    {
        return $this->postJson($this->url(), [
            'description' => $description, 'amount' => $amount, 'planned_date' => '2026-12-24',
        ])->assertStatus(201)->json('data.uuid');
    }

    private function page()
    {
        return $this->get("/v1/financial/campaigns/{$this->campaign->uuid}")->assertOk();
    }

    public function test_reserving_keeps_cash_but_reduces_free_money(): void
    {
        $this->reserve(12);

        // En caja $50 (no sale dinero) · Apartado $12 · Libre $38
        $this->page()
            ->assertSee('Parrillada')
            ->assertSeeInOrder(['En caja', '$50.00', 'Apartado', '$12.00', 'Libre', '$38.00']);
        $this->assertSame(0, DB::table('campaign_expenses')->where('campaign_oid', $this->campaign->oid)->count());
    }

    public function test_can_reserve_more_than_free_and_edit_amount(): void
    {
        $uuid = $this->reserve(80);
        $this->page()->assertSee('Falta dinero para todo lo apartado');

        $this->putJson($this->url("/{$uuid}"), [
            'description' => 'Parrillada grande', 'amount' => 20, 'planned_date' => null,
        ])->assertOk()->assertJson(['data' => ['amount' => 20.0, 'description' => 'Parrillada grande', 'planned_date' => null]]);

        $this->page()->assertSeeInOrder(['Libre', '$30.00']);
    }

    public function test_buying_creates_expense_with_real_amount_and_closes_budget(): void
    {
        $uuid = $this->reserve(12);

        $this->postJson($this->url("/{$uuid}/buy"), ['amount' => 10.5, 'expense_date' => '2026-12-24'])
            ->assertStatus(201)->assertJson(['data' => ['description' => 'Parrillada', 'amount' => 10.5]]);

        $budget = DB::table('campaign_budgets')->where('uuid', $uuid)->first();
        $this->assertSame('bought', $budget->budget_status);
        $this->assertNotNull($budget->expense_oid);

        // En caja $50 − $10.50 = $39.50; ya no hay apartado → Libre $39.50
        $this->page()->assertSeeInOrder(['Apartado', '$0.00', 'Libre', '$39.50']);

        // Un apartado cerrado ya no se puede comprar, editar ni cancelar
        $this->postJson($this->url("/{$uuid}/buy"), ['amount' => 1, 'expense_date' => '2026-12-24'])->assertStatus(404);
        $this->deleteJson($this->url("/{$uuid}"))->assertStatus(404);
    }

    public function test_cancelling_frees_the_money_without_expense(): void
    {
        $uuid = $this->reserve(12, 'Torta de cumpleaños');

        $this->deleteJson($this->url("/{$uuid}"))->assertOk();

        $this->assertSame('cancelled', DB::table('campaign_budgets')->where('uuid', $uuid)->value('budget_status'));
        $this->assertSame(0, DB::table('campaign_expenses')->where('campaign_oid', $this->campaign->oid)->count());
        $this->page()->assertDontSee('Torta de cumpleaños')->assertSeeInOrder(['Libre', '$50.00']);
    }

    public function test_validation_requires_description_and_positive_amount(): void
    {
        $this->postJson($this->url(), ['description' => '', 'amount' => 0])
            ->assertStatus(422)->assertJsonValidationErrors(['description', 'amount']);
    }
}
