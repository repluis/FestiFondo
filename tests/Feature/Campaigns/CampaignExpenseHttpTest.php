<?php

declare(strict_types=1);

namespace Tests\Feature\Campaigns;

use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Mockery;
use Mockery\MockInterface;
use Src\Campaigns\Application\DTOs\DTOCampaignExpenseResponse;
use Src\Campaigns\Application\DTOs\DTOCreateCampaignExpenseRequest;
use Src\Campaigns\Application\Services\CampaignService;
use Src\Campaigns\Domain\Exceptions\CampaignExpenseNotFoundException;
use Tests\Campaigns\Concerns\MakesCampaign;
use Tests\TestCase;

class CampaignExpenseHttpTest extends TestCase
{
    use MakesCampaign;

    private const UUID         = 'a1b2c3d4-e5f6-7890-abcd-ef1234567890';
    private const EXPENSE_UUID = 'e1e2e3e4-e5f6-7890-abcd-ef1234567890';

    private MockInterface $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(PreventRequestForgery::class);
        $this->actingAs((new \App\Models\User())->forceFill(['id' => 1, 'oid' => 1, 'name' => 'Admin']));

        $this->service = Mockery::mock(CampaignService::class);
        $this->app->instance(CampaignService::class, $this->service);
    }

    private function makeExpenseDto(): DTOCampaignExpenseResponse
    {
        return new DTOCampaignExpenseResponse(
            oid:         5,
            uuid:        self::EXPENSE_UUID,
            campaignOid: 1,
            description: '5 latas para guirnaldas',
            amount:      12.50,
            expenseDate: '2026-12-13',
            notes:       null,
            createdAt:   '2026-12-13T00:00:00.000000Z',
        );
    }

    public function test_store_registers_expense_and_returns_201(): void
    {
        $this->service->shouldReceive('show')->once()->with(self::UUID)->andReturn($this->makeCampaignDto());
        $this->service->shouldReceive('createExpense')->once()
            ->with(Mockery::on(fn (DTOCreateCampaignExpenseRequest $dto) =>
                $dto->campaignOid === 1
                && $dto->description === '5 latas para guirnaldas'
                && $dto->amount === 12.5
                && $dto->expenseDate === '2026-12-13'
                && $dto->notes === null
                && $dto->createdByOid === 1))
            ->andReturn($this->makeExpenseDto());

        $response = $this->postJson('/v1/financial/campaigns/' . self::UUID . '/expenses', [
            'description'  => '  5 latas para guirnaldas ',
            'amount'       => '12.50',
            'expense_date' => '2026-12-13',
            'notes'        => '',
        ]);

        $response->assertStatus(201)
            ->assertJson(['status' => true, 'data' => ['uuid' => self::EXPENSE_UUID, 'amount' => 12.5]]);
    }

    public function test_store_rejects_invalid_payload_with_422(): void
    {
        $this->service->shouldNotReceive('createExpense');

        $response = $this->postJson('/v1/financial/campaigns/' . self::UUID . '/expenses', [
            'description'  => '',
            'amount'       => 0,
            'expense_date' => '13/12/2026',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['description', 'amount', 'expense_date']);
    }

    public function test_cancel_returns_200(): void
    {
        $this->service->shouldReceive('show')->once()->andReturn($this->makeCampaignDto());
        $this->service->shouldReceive('cancelExpense')->once()
            ->with(1, self::EXPENSE_UUID, 1)
            ->andReturn($this->makeExpenseDto());

        $response = $this->deleteJson('/v1/financial/campaigns/' . self::UUID . '/expenses/' . self::EXPENSE_UUID);

        $response->assertStatus(200)->assertJson(['status' => true]);
    }

    public function test_cancel_returns_404_when_expense_missing_or_already_cancelled(): void
    {
        $this->service->shouldReceive('show')->once()->andReturn($this->makeCampaignDto());
        $this->service->shouldReceive('cancelExpense')->once()
            ->andThrow(CampaignExpenseNotFoundException::withUuid(self::EXPENSE_UUID));

        $response = $this->deleteJson('/v1/financial/campaigns/' . self::UUID . '/expenses/' . self::EXPENSE_UUID);

        $response->assertStatus(404)->assertJson(['status' => false]);
    }
}
