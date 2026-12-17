<?php

namespace Src\Campaigns\Infrastructure\Repositories;

use Illuminate\Support\Facades\DB;
use Src\Campaigns\Domain\Entities\MemberRefund;
use Src\Campaigns\Domain\Repositories\MemberRefundRepositoryInterface;

class EloquentMemberRefundRepository implements MemberRefundRepositoryInterface
{
    public function create(array $data): MemberRefund
    {
        $model = MemberRefundModel::create($data);

        // oid y uuid los genera PostgreSQL: se recarga para leerlos
        return $model->fresh()->toEntity();
    }

    public function findActiveByUuid(string $uuid): ?MemberRefund
    {
        return MemberRefundModel::where('uuid', $uuid)
            ->where('status', true)
            ->first()
            ?->toEntity();
    }

    public function cancel(int $oid, int $updatedByOid): void
    {
        MemberRefundModel::where('oid', $oid)->update([
            'status'         => false,
            'updated_by_oid' => $updatedByOid,
            'updated_at'     => now(),
        ]);
    }

    public function totalPaidByMember(int $campaignOid, int $memberOid): float
    {
        return round((float) DB::table('transactions')
            ->where('campaign_oid', $campaignOid)
            ->where('member_oid', $memberOid)
            ->where('transaction_type', 'income')
            ->where('status', true)
            ->sum('amount'), 2);
    }

    public function totalRefundedToMember(int $campaignOid, int $memberOid): float
    {
        return round((float) MemberRefundModel::where('campaign_oid', $campaignOid)
            ->where('member_oid', $memberOid)
            ->where('status', true)
            ->sum('amount'), 2);
    }

    public function totalRefundedInCampaign(int $campaignOid): float
    {
        return round((float) MemberRefundModel::where('campaign_oid', $campaignOid)
            ->where('status', true)
            ->sum('amount'), 2);
    }
}
