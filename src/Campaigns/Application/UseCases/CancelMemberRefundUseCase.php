<?php

namespace Src\Campaigns\Application\UseCases;

use Illuminate\Support\Facades\Log;
use Src\Campaigns\Application\DTOs\DTOMemberRefundResponse;
use Src\Campaigns\Domain\Exceptions\MemberRefundNotFoundException;
use Src\Campaigns\Domain\Repositories\MemberRefundRepositoryInterface;

/** Anula una devolución (status = false). No se borra para conservar el historial. */
class CancelMemberRefundUseCase
{
    public function __construct(
        private readonly MemberRefundRepositoryInterface $repository,
    ) {}

    public function execute(int $campaignOid, string $refundUuid, int $updatedByOid): DTOMemberRefundResponse
    {
        Log::info('[CancelMemberRefundUseCase] Starting', ['uuid' => $refundUuid]);

        $refund = $this->repository->findActiveByUuid($refundUuid);

        // Debe existir, estar activa y pertenecer a esta campaña
        if ($refund === null || $refund->campaignOid !== $campaignOid) {
            throw MemberRefundNotFoundException::withUuid($refundUuid);
        }

        $this->repository->cancel($refund->oid, $updatedByOid);

        Log::info('[CancelMemberRefundUseCase] Completed', ['uuid' => $refundUuid]);

        return DTOMemberRefundResponse::fromEntity($refund);
    }
}
