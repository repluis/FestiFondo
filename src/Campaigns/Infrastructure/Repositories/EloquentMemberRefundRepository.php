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

    public function listByCampaignWithMember(int $campaignOid): array
    {
        return DB::table('member_refunds AS r')
            ->join('members AS m', 'm.oid', '=', 'r.member_oid')
            ->where('r.campaign_oid', $campaignOid)
            ->where('r.status', true)
            ->orderByDesc('r.refund_date')
            ->orderByDesc('r.id')
            ->get(['r.uuid', 'm.first_name', 'm.last_name', 'r.amount', 'r.refund_date', 'r.notes'])
            ->map(fn ($r) => [
                'uuid'        => $r->uuid,
                'member_name' => trim("{$r->first_name} {$r->last_name}"),
                'amount'      => (float) $r->amount,
                'refund_date' => (string) $r->refund_date,
                'notes'       => $r->notes,
            ])
            ->all();
    }
}
