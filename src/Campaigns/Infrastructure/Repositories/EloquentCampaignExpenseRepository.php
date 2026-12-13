<?php

namespace Src\Campaigns\Infrastructure\Repositories;

use Src\Campaigns\Domain\Entities\CampaignExpense;
use Src\Campaigns\Domain\Repositories\CampaignExpenseRepositoryInterface;

class EloquentCampaignExpenseRepository implements CampaignExpenseRepositoryInterface
{
    public function create(array $data): CampaignExpense
    {
        $model = CampaignExpenseModel::create($data);

        // oid y uuid los genera PostgreSQL: se recarga para leerlos
        return $model->fresh()->toEntity();
    }

    public function findActiveByUuid(string $uuid): ?CampaignExpense
    {
        return CampaignExpenseModel::where('uuid', $uuid)
            ->where('status', true)
            ->first()
            ?->toEntity();
    }

    public function listByCampaign(int $campaignOid): array
    {
        return CampaignExpenseModel::where('campaign_oid', $campaignOid)
            ->where('status', true)
            ->orderByDesc('expense_date')
            ->orderByDesc('id')
            ->get()
            ->map(fn (CampaignExpenseModel $m) => $m->toEntity())
            ->all();
    }

    public function cancel(int $oid, int $updatedByOid): void
    {
        CampaignExpenseModel::where('oid', $oid)->update([
            'status'         => false,
            'updated_by_oid' => $updatedByOid,
            'updated_at'     => now(),
        ]);
    }
}
