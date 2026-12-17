<?php

namespace Src\Campaigns\Application\UseCases;

use Illuminate\Support\Facades\Log;
use Src\Campaigns\Application\DTOs\DTOCampaignBudgetResponse;
use Src\Campaigns\Domain\Entities\CampaignBudget;
use Src\Campaigns\Domain\Exceptions\CampaignBudgetNotFoundException;
use Src\Campaigns\Domain\Repositories\CampaignBudgetRepositoryInterface;

/** Al final no se compró: libera el dinero apartado. No se borra, queda como 'cancelled'. */
class CancelCampaignBudgetUseCase
{
    public function __construct(
        private readonly CampaignBudgetRepositoryInterface $repository,
    ) {}

    public function execute(int $campaignOid, string $budgetUuid, int $userOid): DTOCampaignBudgetResponse
    {
        Log::info('[CancelCampaignBudgetUseCase] Starting', ['uuid' => $budgetUuid]);

        $budget = $this->repository->findReservedByUuid($budgetUuid);
        if ($budget === null || $budget->campaignOid !== $campaignOid) {
            throw CampaignBudgetNotFoundException::withUuid($budgetUuid);
        }

        $this->repository->resolve($budget->oid, CampaignBudget::CANCELLED, null, $userOid);

        Log::info('[CancelCampaignBudgetUseCase] Completed', ['uuid' => $budgetUuid]);

        return DTOCampaignBudgetResponse::fromEntity($budget);
    }
}
