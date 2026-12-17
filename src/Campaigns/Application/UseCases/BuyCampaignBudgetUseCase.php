<?php

namespace Src\Campaigns\Application\UseCases;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Src\Campaigns\Application\DTOs\DTOBuyCampaignBudgetRequest;
use Src\Campaigns\Application\DTOs\DTOCampaignExpenseResponse;
use Src\Campaigns\Domain\Entities\CampaignBudget;
use Src\Campaigns\Domain\Exceptions\CampaignBudgetNotFoundException;
use Src\Campaigns\Domain\Repositories\CampaignBudgetRepositoryInterface;
use Src\Campaigns\Domain\Repositories\CampaignExpenseRepositoryInterface;

/**
 * "Se compró": convierte el apartado en un egreso con el monto real.
 * Si costó menos de lo apartado, la diferencia vuelve a quedar libre.
 */
class BuyCampaignBudgetUseCase
{
    public function __construct(
        private readonly CampaignBudgetRepositoryInterface  $budgets,
        private readonly CampaignExpenseRepositoryInterface $expenses,
    ) {}

    public function execute(DTOBuyCampaignBudgetRequest $dto): DTOCampaignExpenseResponse
    {
        Log::info('[BuyCampaignBudgetUseCase] Starting', ['uuid' => $dto->budgetUuid, 'amount' => $dto->amount]);

        return DB::transaction(function () use ($dto): DTOCampaignExpenseResponse {
            $budget = $this->budgets->findReservedByUuid($dto->budgetUuid);
            if ($budget === null || $budget->campaignOid !== $dto->campaignOid) {
                throw CampaignBudgetNotFoundException::withUuid($dto->budgetUuid);
            }

            $expense = $this->expenses->create([
                'campaign_oid'   => $dto->campaignOid,
                'description'    => $budget->description,
                'amount'         => $dto->amount,
                'expense_date'   => $dto->expenseDate,
                'notes'          => $dto->notes ?? $budget->notes,
                'created_by_oid' => $dto->userOid,
            ]);

            $this->budgets->resolve($budget->oid, CampaignBudget::BOUGHT, $expense->oid, $dto->userOid);

            Log::info('[BuyCampaignBudgetUseCase] Completed', ['budget_uuid' => $dto->budgetUuid, 'expense_uuid' => $expense->uuid]);

            return DTOCampaignExpenseResponse::fromEntity($expense);
        });
    }
}
