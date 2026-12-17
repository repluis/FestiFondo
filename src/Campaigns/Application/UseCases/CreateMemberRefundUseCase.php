<?php

namespace Src\Campaigns\Application\UseCases;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Src\Campaigns\Application\DTOs\DTOCreateMemberRefundRequest;
use Src\Campaigns\Application\DTOs\DTOMemberRefundResponse;
use Src\Campaigns\Domain\Exceptions\MemberRefundExceedsPaidException;
use Src\Campaigns\Domain\Repositories\MemberRefundRepositoryInterface;

/**
 * Registra una devolución: dinero que sale de la caja de la campaña hacia el miembro.
 * No toca pagos, cuotas ni moras; solo limita a lo pagado menos lo ya devuelto.
 */
class CreateMemberRefundUseCase
{
    public function __construct(
        private readonly MemberRefundRepositoryInterface $repository,
    ) {}

    public function execute(DTOCreateMemberRefundRequest $dto): DTOMemberRefundResponse
    {
        Log::info('[CreateMemberRefundUseCase] Starting', [
            'campaign_oid' => $dto->campaignOid,
            'member_oid'   => $dto->memberOid,
            'amount'       => $dto->amount,
        ]);

        return DB::transaction(function () use ($dto): DTOMemberRefundResponse {
            $available = round(
                $this->repository->totalPaidByMember($dto->campaignOid, $dto->memberOid)
                - $this->repository->totalRefundedToMember($dto->campaignOid, $dto->memberOid),
                2,
            );

            if ($dto->amount > $available) {
                throw MemberRefundExceedsPaidException::withAvailable(max(0, $available));
            }

            $refund = $this->repository->create([
                'campaign_oid'   => $dto->campaignOid,
                'member_oid'     => $dto->memberOid,
                'amount'         => $dto->amount,
                'refund_date'    => $dto->refundDate,
                'notes'          => $dto->notes,
                'created_by_oid' => $dto->createdByOid,
            ]);

            Log::info('[CreateMemberRefundUseCase] Completed', ['uuid' => $refund->uuid]);

            return DTOMemberRefundResponse::fromEntity($refund);
        });
    }
}
