<?php

namespace Src\Campaigns\Application\UseCases;

use Src\Campaigns\Application\DTOs\DTOCampaignExpenseResponse;
use Src\Campaigns\Domain\Repositories\CampaignExpenseRepositoryInterface;

class ListCampaignExpensesUseCase
{
    public function __construct(
        private readonly CampaignExpenseRepositoryInterface $repository,
    ) {}

    /** @return DTOCampaignExpenseResponse[] */
    public function execute(int $campaignOid): array
    {
        return array_map(
            fn ($e) => DTOCampaignExpenseResponse::fromEntity($e),
            $this->repository->listByCampaign($campaignOid),
        );
    }
}
