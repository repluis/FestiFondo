<?php

namespace Src\Campaigns\Domain\Repositories;

use Src\Campaigns\Domain\Entities\CampaignExpense;

interface CampaignExpenseRepositoryInterface
{
    public function create(array $data): CampaignExpense;

    /** Solo egresos activos (status = true). */
    public function findActiveByUuid(string $uuid): ?CampaignExpense;

    /** @return CampaignExpense[] egresos activos de la campaña, del más reciente al más antiguo */
    public function listByCampaign(int $campaignOid): array;

    public function cancel(int $oid, int $updatedByOid): void;
}
