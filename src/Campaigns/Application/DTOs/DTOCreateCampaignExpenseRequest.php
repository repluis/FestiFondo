<?php

namespace Src\Campaigns\Application\DTOs;

class DTOCreateCampaignExpenseRequest
{
    public function __construct(
        public readonly int     $campaignOid,
        public readonly string  $description,
        public readonly float   $amount,
        public readonly string  $expenseDate,
        public readonly ?string $notes,
        public readonly int     $createdByOid,
    ) {}

    public static function fromArray(array $data, int $campaignOid, int $createdByOid): self
    {
        $notes = trim((string) ($data['notes'] ?? ''));

        return new self(
            campaignOid:  $campaignOid,
            description:  trim((string) $data['description']),
            amount:       round((float) $data['amount'], 2),
            expenseDate:  (string) $data['expense_date'],
            notes:        $notes === '' ? null : $notes,
            createdByOid: $createdByOid,
        );
    }
}
