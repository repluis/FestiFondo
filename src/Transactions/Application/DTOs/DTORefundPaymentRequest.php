<?php

namespace Src\Transactions\Application\DTOs;

use Src\Transactions\Infrastructure\Http\Requests\RefundPaymentRequest;

class DTORefundPaymentRequest
{
    public function __construct(
        public readonly int     $memberOid,
        public readonly int     $campaignOid,
        public readonly float   $amount,
        public readonly string  $transactionDate,
        public readonly ?string $notes,
        public readonly int     $createdByOid,
    ) {}

    public static function fromRequest(RefundPaymentRequest $request, int $createdByOid): self
    {
        return new self(
            memberOid:       (int) $request->member_oid,
            campaignOid:     (int) $request->campaign_oid,
            amount:          round((float) $request->amount, 2),
            transactionDate: $request->transaction_date,
            notes:           $request->notes ? trim($request->notes) : null,
            createdByOid:    $createdByOid,
        );
    }
}
