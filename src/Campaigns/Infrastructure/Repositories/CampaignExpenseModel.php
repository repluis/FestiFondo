<?php

namespace Src\Campaigns\Infrastructure\Repositories;

use Illuminate\Database\Eloquent\Model;
use Src\Campaigns\Domain\Entities\CampaignExpense;

class CampaignExpenseModel extends Model
{
    protected $table = 'campaign_expenses';

    protected $fillable = [
        'campaign_oid',
        'description',
        'amount',
        'expense_date',
        'notes',
        'status',
        'created_by_oid',
        'updated_by_oid',
    ];

    protected $casts = [
        'status'       => 'boolean',
        'amount'       => 'decimal:2',
        'expense_date' => 'date:Y-m-d',
    ];

    public function toEntity(): CampaignExpense
    {
        return new CampaignExpense(
            id:           $this->id,
            oid:          $this->oid,
            uuid:         $this->uuid,
            status:       (bool) $this->status,
            campaignOid:  (int) $this->campaign_oid,
            description:  (string) $this->description,
            amount:       (float) $this->amount,
            expenseDate:  $this->expense_date?->format('Y-m-d') ?? '',
            notes:        $this->notes,
            createdByOid: $this->created_by_oid,
            updatedByOid: $this->updated_by_oid,
            createdAt:    $this->created_at?->toISOString(),
            updatedAt:    $this->updated_at?->toISOString(),
        );
    }
}
