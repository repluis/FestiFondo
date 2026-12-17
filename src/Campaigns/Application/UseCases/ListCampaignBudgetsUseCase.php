<?php

namespace Src\Campaigns\Application\UseCases;

use Src\Campaigns\Application\DTOs\DTOCampaignBudgetResponse;
use Src\Campaigns\Domain\Repositories\CampaignBudgetRepositoryInterface;

class ListCampaignBudgetsUseCase
{
    public function __construct(
        private readonly CampaignBudgetRepositoryInterface $repository,
    ) {}

    /** @return DTOCampaignBudgetResponse[] apartados vigentes (todavía no comprados ni cancelados) */
    public function execute(int $campaignOid): array
    {
        return array_map(
            fn ($b) => DTOCampaignBudgetResponse::fromEntity($b),
            $this->repository->listReservedByCampaign($campaignOid),
        );
    }
}
