<?php

namespace Src\Campaigns\Application\DTOs;

use Src\Campaigns\Domain\Entities\MemberRefund;

class DTOMemberRefundResponse
{
    public function __construct(
        public readonly ?int    $oid,
        public readonly ?string $uuid,
        public readonly int     $campaignOid,
        public readonly int     $memberOid,
        public readonly float   $amount,
        public readonly string  $refundDate,
        public readonly ?string $notes,
        public readonly ?string $createdAt,
    ) {}

    public static function fromEntity(MemberRefund $r): self
    {
        return new self(
            oid:         $r->oid,
            uuid:        $r->uuid,
            campaignOid: $r->campaignOid,
            memberOid:   $r->memberOid,
            amount:      $r->amount,
            refundDate:  $r->refundDate,
            notes:       $r->notes,
            createdAt:   $r->createdAt,
        );
    }

    public function toArray(): array
    {
        return [
            'oid'          => $this->oid,
            'uuid'         => $this->uuid,
            'campaign_oid' => $this->campaignOid,
            'member_oid'   => $this->memberOid,
            'amount'       => $this->amount,
            'refund_date'  => $this->refundDate,
            'notes'        => $this->notes,
            'created_at'   => $this->createdAt,
        ];
    }
}
