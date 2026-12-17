<?php

namespace Src\Campaigns\Application\UseCases;

use Illuminate\Support\Facades\Log;
use Src\Campaigns\Application\DTOs\DTOCampaignBudgetResponse;
use Src\Campaigns\Application\DTOs\DTOSaveCampaignBudgetRequest;
use Src\Campaigns\Domain\Exceptions\CampaignBudgetNotFoundException;
use Src\Campaigns\Domain\Repositories\CampaignBudgetRepositoryInterface;

/** Edita descripción, monto, fecha o notas de un apartado vigente. */
class UpdateCampaignBudgetUseCase
{
    public function __construct(
        private readonly CampaignBudgetRepositoryInterface $repository,
    ) {}

    public function execute(string $budgetUuid, DTOSaveCampaignBudgetRequest $dto): DTOCampaignBudgetResponse
    {
        Log::info('[UpdateCampaignBudgetUseCase] Starting', ['uuid' => $budgetUuid]);

        $budget = $this->repository->findReservedByUuid($budgetUuid);
        if ($budget === null || $budget->campaignOid !== $dto->campaignOid) {
            throw CampaignBudgetNotFoundException::withUuid($budgetUuid);
        }

        $updated = $this->repository->update($budget->oid, [
            'description'    => $dto->description,
            'amount'         => $dto->amount,
            'planned_date'   => $dto->plannedDate,
            'notes'          => $dto->notes,
            'updated_by_oid' => $dto->userOid,
        ]);

        Log::info('[UpdateCampaignBudgetUseCase] Completed', ['uuid' => $budgetUuid]);

        return DTOCampaignBudgetResponse::fromEntity($updated);
    }
}
