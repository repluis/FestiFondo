<?php

namespace Src\Campaigns\Application\DTOs;

/** "Se compró": monto real y fecha del egreso que se va a crear. */
class DTOBuyCampaignBudgetRequest
{
    public function __construct(
        public readonly int     $campaignOid,
        public readonly string  $budgetUuid,
        public readonly float   $amount,
        public readonly string  $expenseDate,
        public readonly ?string $notes,
        public readonly int     $userOid,
    ) {}

    public static function fromArray(array $data, int $campaignOid, string $budgetUuid, int $userOid): self
    {
        $notes = trim((string) ($data['notes'] ?? ''));

        return new self(
            campaignOid: $campaignOid,
            budgetUuid:  $budgetUuid,
            amount:      round((float) $data['amount'], 2),
            expenseDate: (string) $data['expense_date'],
            notes:       $notes === '' ? null : $notes,
            userOid:     $userOid,
        );
    }
}
