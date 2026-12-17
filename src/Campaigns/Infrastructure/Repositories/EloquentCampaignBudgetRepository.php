<?php

namespace Src\Campaigns\Infrastructure\Repositories;

use Src\Campaigns\Domain\Entities\CampaignBudget;
use Src\Campaigns\Domain\Repositories\CampaignBudgetRepositoryInterface;

class EloquentCampaignBudgetRepository implements CampaignBudgetRepositoryInterface
{
    public function create(array $data): CampaignBudget
    {
        $model = CampaignBudgetModel::create($data);

        // oid y uuid los genera PostgreSQL: se recarga para leerlos
        return $model->fresh()->toEntity();
    }

    public function findReservedByUuid(string $uuid): ?CampaignBudget
    {
        return CampaignBudgetModel::where('uuid', $uuid)
            ->where('status', true)
            ->where('budget_status', CampaignBudget::RESERVED)
            ->first()
            ?->toEntity();
    }

    public function listReservedByCampaign(int $campaignOid): array
    {
        return CampaignBudgetModel::where('campaign_oid', $campaignOid)
            ->where('status', true)
            ->where('budget_status', CampaignBudget::RESERVED)
            ->orderByRaw('planned_date IS NULL, planned_date')
            ->orderBy('id')
            ->get()
            ->map(fn (CampaignBudgetModel $m) => $m->toEntity())
            ->all();
    }

    public function update(int $oid, array $data): CampaignBudget
    {
        $model = CampaignBudgetModel::where('oid', $oid)->firstOrFail();
        $model->update($data);

        return $model->fresh()->toEntity();
    }

    public function resolve(int $oid, string $budgetStatus, ?int $expenseOid, int $updatedByOid): void
    {
        CampaignBudgetModel::where('oid', $oid)->update([
            'budget_status'  => $budgetStatus,
            'expense_oid'    => $expenseOid,
            'resolved_at'    => now(),
            'updated_by_oid' => $updatedByOid,
            'updated_at'     => now(),
        ]);
    }
}
