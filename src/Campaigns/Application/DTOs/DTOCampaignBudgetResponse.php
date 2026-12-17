<?php

namespace Src\Campaigns\Application\DTOs;

use Src\Campaigns\Domain\Entities\CampaignBudget;

class DTOCampaignBudgetResponse
{
    public function __construct(
        public readonly ?int    $oid,
        public readonly ?string $uuid,
        public readonly int     $campaignOid,
        public readonly string  $description,
        public readonly float   $amount,
        public readonly ?string $plannedDate,
        public readonly ?string $notes,
        public readonly string  $budgetStatus,
        public readonly ?int    $expenseOid,
    ) {}

    public static function fromEntity(CampaignBudget $b): self
    {
        return new self(
            oid:          $b->oid,
            uuid:         $b->uuid,
            campaignOid:  $b->campaignOid,
            description:  $b->description,
            amount:       $b->amount,
            plannedDate:  $b->plannedDate,
            notes:        $b->notes,
            budgetStatus: $b->budgetStatus,
            expenseOid:   $b->expenseOid,
        );
    }

    public function toArray(): array
    {
        return [
            'oid'           => $this->oid,
            'uuid'          => $this->uuid,
            'campaign_oid'  => $this->campaignOid,
            'description'   => $this->description,
            'amount'        => $this->amount,
            'planned_date'  => $this->plannedDate,
            'notes'         => $this->notes,
            'budget_status' => $this->budgetStatus,
            'expense_oid'   => $this->expenseOid,
        ];
    }
}
