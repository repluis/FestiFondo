<?php

namespace Src\Campaigns\Domain\Repositories;

use Src\Campaigns\Domain\Entities\MemberRefund;

interface MemberRefundRepositoryInterface
{
    public function create(array $data): MemberRefund;

    /** Solo devoluciones activas (status = true). */
    public function findActiveByUuid(string $uuid): ?MemberRefund;

    public function cancel(int $oid, int $updatedByOid): void;

    /** Total pagado por el miembro en la campaña (pagos activos). */
    public function totalPaidByMember(int $campaignOid, int $memberOid): float;

    /** Total ya devuelto al miembro en la campaña (devoluciones activas). */
    public function totalRefundedToMember(int $campaignOid, int $memberOid): float;

    /**
     * Devoluciones activas de la campaña con el nombre del miembro, de la más reciente a la más antigua.
     * @return array<int, array{uuid:string, member_name:string, amount:float, refund_date:string, notes:?string}>
     */
    public function listByCampaignWithMember(int $campaignOid): array;
}
