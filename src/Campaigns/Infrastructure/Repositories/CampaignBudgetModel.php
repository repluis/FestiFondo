<?php

namespace Src\Campaigns\Infrastructure\Repositories;

use Illuminate\Database\Eloquent\Model;
use Src\Campaigns\Domain\Entities\CampaignBudget;

class CampaignBudgetModel extends Model
{
    protected $table = 'campaign_budgets';

    protected $fillable = [
        'campaign_oid',
        'description',
        'amount',
        'planned_date',
        'notes',
        'budget_status',
        'expense_oid',
        'resolved_at',
        'status',
        'created_by_oid',
        'updated_by_oid',
    ];

    protected $casts = [
        'status'       => 'boolean',
        'amount'       => 'decimal:2',
        'planned_date' => 'date:Y-m-d',
        'resolved_at'  => 'datetime',
    ];

    public function toEntity(): CampaignBudget
    {
        return new CampaignBudget(
            id:           $this->id,
            oid:          $this->oid,
            uuid:         $this->uuid,
            status:       (bool) $this->status,
            campaignOid:  (int) $this->campaign_oid,
            description:  (string) $this->description,
            amount:       (float) $this->amount,
            plannedDate:  $this->planned_date?->format('Y-m-d'),
            notes:        $this->notes,
            budgetStatus: (string) $this->budget_status,
            expenseOid:   $this->expense_oid,
            resolvedAt:   $this->resolved_at?->toISOString(),
            createdByOid: $this->created_by_oid,
            updatedByOid: $this->updated_by_oid,
            createdAt:    $this->created_at?->toISOString(),
            updatedAt:    $this->updated_at?->toISOString(),
        );
    }
}
