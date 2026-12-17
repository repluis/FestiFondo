<?php

namespace Src\Transactions\Domain\Exceptions;

class InvalidTransactionAmountException extends TransactionException
{
    public static function mustBePositive(): self
    {
        return new self('Transaction amount must be greater than zero.');
    }

    public static function exceedsRefundable(float $refundable): self
    {
        return new self(sprintf(
            'No se puede devolver más de lo que el miembro pagó en esta campaña ($%s).',
            number_format($refundable, 2),
        ));
    }
}
