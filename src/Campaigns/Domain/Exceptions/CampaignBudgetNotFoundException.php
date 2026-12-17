<?php

namespace Src\Campaigns\Domain\Exceptions;

/** No existe, no es de la campaña, o ya se compró / canceló. */
class CampaignBudgetNotFoundException extends CampaignBudgetException
{
    public static function withUuid(string $uuid): self
    {
        return new self("Campaign budget with UUID [{$uuid}] not found or no longer reserved.");
    }
}
