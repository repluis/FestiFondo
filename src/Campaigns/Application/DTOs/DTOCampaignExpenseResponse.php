<?php

namespace Src\Campaigns\Application\DTOs;

use Src\Campaigns\Domain\Entities\CampaignExpense;

class DTOCampaignExpenseResponse
{
    public function __construct(
        public readonly ?int    $oid,
        public readonly ?string $uuid,
        public readonly int     $campaignOid,
        public readonly string  $description,
        public readonly float   $amount,
        public readonly string  $expenseDate,
        public readonly ?string $notes,
        public readonly ?string $createdAt,
    ) {}

    public static function fromEntity(CampaignExpense $e): self
    {
        return new self(
            oid:         $e->oid,
            uuid:        $e->uuid,
            campaignOid: $e->campaignOid,
            description: $e->description,
            amount:      $e->amount,
            expenseDate: $e->expenseDate,
            notes:       $e->notes,
            createdAt:   $e->createdAt,
        );
    }

    public function toArray(): array
    {
        return [
            'oid'          => $this->oid,
            'uuid'         => $this->uuid,
            'campaign_oid' => $this->campaignOid,
            'description'  => $this->description,
            'amount'       => $this->amount,
            'expense_date' => $this->expenseDate,
            'notes'        => $this->notes,
            'created_at'   => $this->createdAt,
        ];
    }
}
