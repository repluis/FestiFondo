<?php

namespace Src\Campaigns\Domain\Exceptions;

class MemberRefundNotFoundException extends MemberRefundException
{
    public static function withUuid(string $uuid): self
    {
        return new self("Member refund with UUID [{$uuid}] not found.");
    }
}
