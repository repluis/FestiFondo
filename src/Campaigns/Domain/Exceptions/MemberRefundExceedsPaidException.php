<?php

namespace Src\Campaigns\Domain\Exceptions;

class MemberRefundExceedsPaidException extends MemberRefundException
{
    public static function withAvailable(float $available): self
    {
        return new self(sprintf(
            'No se puede devolver más de lo que el miembro tiene disponible para devolver ($%s).',
            number_format($available, 2),
        ));
    }
}
