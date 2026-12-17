<?php

namespace Src\Campaigns\Application\UseCases;

use Src\Campaigns\Domain\Repositories\MemberRefundRepositoryInterface;

class ListCampaignRefundsUseCase
{
    public function __construct(
        private readonly MemberRefundRepositoryInterface $repository,
    ) {}

    /** Devoluciones activas de la campaña con el nombre del miembro. */
    public function execute(int $campaignOid): array
    {
        return $this->repository->listByCampaignWithMember($campaignOid);
    }
}
