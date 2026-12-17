<?php

namespace Src\Campaigns\Application\UseCases;

use Src\Campaigns\Domain\Repositories\MemberRefundRepositoryInterface;

class GetCampaignRefundedTotalUseCase
{
    public function __construct(
        private readonly MemberRefundRepositoryInterface $repository,
    ) {}

    /** Total devuelto a miembros en la campaña (incluye miembros ya retirados). */
    public function execute(int $campaignOid): float
    {
        return $this->repository->totalRefundedInCampaign($campaignOid);
    }
}
