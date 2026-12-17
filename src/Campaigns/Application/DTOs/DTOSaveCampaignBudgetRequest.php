<?php

namespace Src\Campaigns\Application\DTOs;

/** Datos para crear o editar un apartado. */
class DTOSaveCampaignBudgetRequest
{
    public function __construct(
        public readonly int     $campaignOid,
        public readonly string  $description,
        public readonly float   $amount,
        public readonly ?string $plannedDate,
        public readonly ?string $notes,
        public readonly int     $userOid,
    ) {}

    public static function fromArray(array $data, int $campaignOid, int $userOid): self
    {
        $notes = trim((string) ($data['notes'] ?? ''));
        $date  = trim((string) ($data['planned_date'] ?? ''));

        return new self(
            campaignOid: $campaignOid,
            description: trim((string) $data['description']),
            amount:      round((float) $data['amount'], 2),
            plannedDate: $date === '' ? null : $date,
            notes:       $notes === '' ? null : $notes,
            userOid:     $userOid,
        );
    }
}
