<?php

namespace Src\Campaigns\Application\UseCases;

use Illuminate\Support\Facades\Log;
use Src\Campaigns\Application\DTOs\DTOCampaignBudgetResponse;
use Src\Campaigns\Application\DTOs\DTOSaveCampaignBudgetRequest;
use Src\Campaigns\Domain\Entities\CampaignBudget;
use Src\Campaigns\Domain\Repositories\CampaignBudgetRepositoryInterface;

/** Aparta dinero para una compra futura. No saca dinero de la caja. */
class CreateCampaignBudgetUseCase
{
    public function __construct(
        private readonly CampaignBudgetRepositoryInterface $repository,
    ) {}

    public function execute(DTOSaveCampaignBudgetRequest $dto): DTOCampaignBudgetResponse
    {
        Log::info('[CreateCampaignBudgetUseCase] Starting', ['campaign_oid' => $dto->campaignOid, 'amount' => $dto->amount]);

        $budget = $this->repository->create([
            'campaign_oid'   => $dto->campaignOid,
            'description'    => $dto->description,
            'amount'         => $dto->amount,
            'planned_date'   => $dto->plannedDate,
            'notes'          => $dto->notes,
            'budget_status'  => CampaignBudget::RESERVED,
            'created_by_oid' => $dto->userOid,
        ]);

        Log::info('[CreateCampaignBudgetUseCase] Completed', ['uuid' => $budget->uuid]);

        return DTOCampaignBudgetResponse::fromEntity($budget);
    }
}
