<?php

namespace Src\Campaigns\Domain\Entities;

/**
 * Devolución: dinero de la caja de la campaña que se le regresa a un miembro.
 * No modifica sus pagos, cuotas ni moras.
 */
class MemberRefund
{
    public function __construct(
        public readonly ?int    $id,
        public readonly ?int    $oid,
        public readonly ?string $uuid,
        public readonly bool    $status,
        public readonly int     $campaignOid,
        public readonly int     $memberOid,
        public readonly float   $amount,
        public readonly string  $refundDate,
        public readonly ?string $notes,
        public readonly ?int    $createdByOid,
        public readonly ?int    $updatedByOid,
        public readonly ?string $createdAt,
        public readonly ?string $updatedAt,
    ) {}
}
