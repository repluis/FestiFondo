<?php

namespace Src\Campaigns\Application\UseCases;

use Illuminate\Support\Facades\Log;
use Src\Campaigns\Application\DTOs\DTOCampaignExpenseResponse;
use Src\Campaigns\Application\DTOs\DTOCreateCampaignExpenseRequest;
use Src\Campaigns\Domain\Repositories\CampaignExpenseRepositoryInterface;

class CreateCampaignExpenseUseCase
{
    public function __construct(
        private readonly CampaignExpenseRepositoryInterface $repository,
    ) {}

    public function execute(DTOCreateCampaignExpenseRequest $dto): DTOCampaignExpenseResponse
    {
        Log::info('[CreateCampaignExpenseUseCase] Starting', [
            'campaign_oid' => $dto->campaignOid,
            'amount'       => $dto->amount,
        ]);

        $expense = $this->repository->create([
            'campaign_oid'   => $dto->campaignOid,
            'description'    => $dto->description,
            'amount'         => $dto->amount,
            'expense_date'   => $dto->expenseDate,
            'notes'          => $dto->notes,
            'created_by_oid' => $dto->createdByOid,
        ]);

        Log::info('[CreateCampaignExpenseUseCase] Completed', ['uuid' => $expense->uuid]);

        return DTOCampaignExpenseResponse::fromEntity($expense);
    }
}
