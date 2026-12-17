<?php

namespace Src\Campaigns\Domain\Entities;

/**
 * Apartado: dinero de la campaña reservado para una compra que quizá se haga.
 * Mientras está 'reserved' sigue en caja pero no cuenta como dinero libre.
 */
class CampaignBudget
{
    public const RESERVED  = 'reserved';
    public const BOUGHT    = 'bought';
    public const CANCELLED = 'cancelled';

    public function __construct(
        public readonly ?int    $id,
        public readonly ?int    $oid,
        public readonly ?string $uuid,
        public readonly bool    $status,
        public readonly int     $campaignOid,
        public readonly string  $description,
        public readonly float   $amount,
        public readonly ?string $plannedDate,
        public readonly ?string $notes,
        public readonly string  $budgetStatus,
        public readonly ?int    $expenseOid,
        public readonly ?string $resolvedAt,
        public readonly ?int    $createdByOid,
        public readonly ?int    $updatedByOid,
        public readonly ?string $createdAt,
        public readonly ?string $updatedAt,
    ) {}

    public function isReserved(): bool
    {
        return $this->budgetStatus === self::RESERVED;
    }
}
