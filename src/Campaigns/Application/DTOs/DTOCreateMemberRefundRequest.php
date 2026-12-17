<?php

namespace Src\Campaigns\Application\DTOs;

class DTOCreateMemberRefundRequest
{
    public function __construct(
        public readonly int     $campaignOid,
        public readonly int     $memberOid,
        public readonly float   $amount,
        public readonly string  $refundDate,
        public readonly ?string $notes,
        public readonly int     $createdByOid,
    ) {}

    public static function fromArray(array $data, int $campaignOid, int $memberOid, int $createdByOid): self
    {
        $notes = trim((string) ($data['notes'] ?? ''));

        return new self(
            campaignOid:  $campaignOid,
            memberOid:    $memberOid,
            amount:       round((float) $data['amount'], 2),
            refundDate:   (string) $data['refund_date'],
            notes:        $notes === '' ? null : $notes,
            createdByOid: $createdByOid,
        );
    }
}
