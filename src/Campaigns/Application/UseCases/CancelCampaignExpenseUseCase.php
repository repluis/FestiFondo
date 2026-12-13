<?php

namespace Src\Campaigns\Application\UseCases;

use Illuminate\Support\Facades\Log;
use Src\Campaigns\Application\DTOs\DTOCampaignExpenseResponse;
use Src\Campaigns\Domain\Exceptions\CampaignExpenseNotFoundException;
use Src\Campaigns\Domain\Repositories\CampaignExpenseRepositoryInterface;

/** Anula un egreso (status = false). No se borra para conservar el historial. */
class CancelCampaignExpenseUseCase
{
    public function __construct(
        private readonly CampaignExpenseRepositoryInterface $repository,
    ) {}

    public function execute(int $campaignOid, string $expenseUuid, int $updatedByOid): DTOCampaignExpenseResponse
    {
        Log::info('[CancelCampaignExpenseUseCase] Starting', ['uuid' => $expenseUuid]);

        $expense = $this->repository->findActiveByUuid($expenseUuid);

        // Debe existir, estar activo y pertenecer a esta campaña
        if ($expense === null || $expense->campaignOid !== $campaignOid) {
            throw CampaignExpenseNotFoundException::withUuid($expenseUuid);
        }

        $this->repository->cancel($expense->oid, $updatedByOid);

        Log::info('[CancelCampaignExpenseUseCase] Completed', ['uuid' => $expenseUuid]);

        return DTOCampaignExpenseResponse::fromEntity($expense);
    }
}
