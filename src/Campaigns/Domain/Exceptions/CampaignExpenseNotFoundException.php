<?php

namespace Src\Campaigns\Domain\Exceptions;

class CampaignExpenseNotFoundException extends CampaignExpenseException
{
    public static function withUuid(string $uuid): self
    {
        return new self("Campaign expense with UUID [{$uuid}] not found.");
    }
}
