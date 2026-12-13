<?php

namespace Src\Campaigns\Domain\Entities;

/** Egreso (gasto) pagado con el dinero recaudado de una campaña. */
class CampaignExpense
{
    public function __construct(
        public readonly ?int    $id,
        public readonly ?int    $oid,
        public readonly ?string $uuid,
        public readonly bool    $status,
        public readonly int     $campaignOid,
        public readonly string  $description,
        public readonly float   $amount,
        public readonly string  $expenseDate,
        public readonly ?string $notes,
        public readonly ?int    $createdByOid,
        public readonly ?int    $updatedByOid,
        public readonly ?string $createdAt,
        public readonly ?string $updatedAt,
    ) {}
}
