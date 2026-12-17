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

    /** Total devuelto en la campaña, incluye miembros ya retirados. */
    public function totalRefundedInCampaign(int $campaignOid): float;
}
