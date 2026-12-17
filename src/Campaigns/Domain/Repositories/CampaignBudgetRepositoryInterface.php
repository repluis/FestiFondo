<?php

namespace Src\Campaigns\Domain\Repositories;

use Src\Campaigns\Domain\Entities\CampaignBudget;

interface CampaignBudgetRepositoryInterface
{
    public function create(array $data): CampaignBudget;

    /** Apartado activo y todavía 'reserved'. */
    public function findReservedByUuid(string $uuid): ?CampaignBudget;

    /** @return CampaignBudget[] apartados 'reserved' de la campaña, por fecha planeada */
    public function listReservedByCampaign(int $campaignOid): array;

    public function update(int $oid, array $data): CampaignBudget;

    /** Cierra el apartado: 'bought' (con su egreso) o 'cancelled'. */
    public function resolve(int $oid, string $budgetStatus, ?int $expenseOid, int $updatedByOid): void;
}
