<?php

namespace Src\Transactions\Application\UseCases;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Src\Transactions\Application\DTOs\DTORefundPaymentRequest;
use Src\Transactions\Domain\Exceptions\InvalidTransactionAmountException;
use Src\Transactions\Domain\Repositories\TransactionRepositoryInterface;

/**
 * Devuelve al miembro todo o parte de lo que pagó en una campaña.
 *
 * - Se registra como transacción 'income' con monto NEGATIVO, así todos los
 *   totales existentes (pagado en campaña, recaudado, dashboard) quedan netos.
 * - Revierte lo pagado en cuotas y moras en orden inverso al pago
 *   (LIFO: primero las cuotas más recientes, luego las moras), por lo que
 *   la deuda devuelta vuelve a quedar pendiente.
 */
class RefundPaymentUseCase
{
    public function __construct(
        private readonly TransactionRepositoryInterface $repository,
    ) {}

    public function execute(DTORefundPaymentRequest $dto): array
    {
        Log::info('[RefundPaymentUseCase] Starting', [
            'member_oid'   => $dto->memberOid,
            'campaign_oid' => $dto->campaignOid,
            'amount'       => $dto->amount,
        ]);

        return DB::transaction(function () use ($dto): array {

            if ($dto->amount <= 0) {
                throw InvalidTransactionAmountException::mustBePositive();
            }

            $refundable = $this->repository->getNetPaidByMemberInCampaign($dto->memberOid, $dto->campaignOid);
            if ($dto->amount > $refundable) {
                throw InvalidTransactionAmountException::exceedsRefundable($refundable);
            }

            $prevPenaltiesBalance = $this->repository->getPendingPenaltiesBalance($dto->memberOid);
            $prevFeesBalance      = $this->repository->getPendingFeesBalance($dto->memberOid);
            $prevTotalPaid        = $this->repository->getTotalPaidByMember($dto->memberOid);

            $transaction = $this->repository->create([
                'transaction_type' => 'income',
                'member_oid'       => $dto->memberOid,
                'campaign_oid'     => $dto->campaignOid,
                'amount'           => -$dto->amount,
                'description'      => 'Member refund',
                'reference'        => 'refund',
                'transaction_date' => $dto->transactionDate,
                'notes'            => $dto->notes,
                'status'           => true,
                'created_by_oid'   => $dto->createdByOid,
                'updated_by_oid'   => $dto->createdByOid,
            ]);

            $remaining         = $dto->amount;
            $revertedFees      = 0.0;
            $revertedPenalties = 0.0;
            $details           = [];
            $order             = 1;

            // 1) Cuotas: lo último que se pagó
            foreach ($this->repository->getPaidFeesByMemberInCampaign($dto->memberOid, $dto->campaignOid) as $fee) {
                if ($remaining <= 0) break;
                $take = min($remaining, (float) $fee->amount_paid);
                $this->repository->revertPaymentOnFee(
                    $fee->id,
                    round((float) $fee->amount_paid - $take, 2),
                    round((float) $fee->balance + $take, 2),
                );
                $details[]    = $this->detail($transaction->oid, $dto->memberOid, 'fee_refund', 'monthly_fees', $fee->id, $take, $order++);
                $remaining    = round($remaining - $take, 2);
                $revertedFees = round($revertedFees + $take, 2);
            }

            // 2) Moras
            foreach ($this->repository->getPaidPenaltiesByMemberInCampaign($dto->memberOid, $dto->campaignOid) as $penalty) {
                if ($remaining <= 0) break;
                $take = min($remaining, (float) $penalty->amount_paid);
                $this->repository->revertPaymentOnPenalty(
                    $penalty->id,
                    round((float) $penalty->amount_paid - $take, 2),
                    round((float) $penalty->balance + $take, 2),
                );
                $details[]         = $this->detail($transaction->oid, $dto->memberOid, 'penalty_refund', 'penalties', $penalty->id, $take, $order++);
                $remaining         = round($remaining - $take, 2);
                $revertedPenalties = round($revertedPenalties + $take, 2);
            }
            // Si queda $remaining > 0 era saldo a favor (sobrepago) sin aplicar: solo sale de caja.

            $this->repository->incrementCampaignCollected($dto->campaignOid, -$dto->amount);

            $newTotalPaid = round($prevTotalPaid - $dto->amount, 2);
            $this->repository->updateTransactionAuditSnapshot($transaction->uuid, [
                'previous_penalties_balance' => $prevPenaltiesBalance,
                'new_penalties_balance'      => $this->repository->getPendingPenaltiesBalance($dto->memberOid),
                'previous_fees_balance'      => $prevFeesBalance,
                'new_fees_balance'           => $this->repository->getPendingFeesBalance($dto->memberOid),
                'applied_to_penalties'       => -$revertedPenalties,
                'applied_to_fees'            => -$revertedFees,
                'previous_total_paid'        => $prevTotalPaid,
                'new_total_paid'             => $newTotalPaid,
            ]);

            foreach ($details as $detail) {
                $this->repository->createTransactionDetail($detail);
            }

            $result = [
                'transaction_uuid'      => $transaction->uuid,
                'amount_refunded'       => $dto->amount,
                'reverted_from_fees'    => $revertedFees,
                'reverted_from_penalties' => $revertedPenalties,
                'from_credit'           => $remaining,
                'remaining_refundable'  => round($refundable - $dto->amount, 2),
            ];

            Log::info('[RefundPaymentUseCase] Completed', $result);

            return $result;
        });
    }

    private function detail(int $txOid, int $memberOid, string $type, string $refType, int $refId, float $amount, int $order): array
    {
        return [
            'payment_receipt_oid' => $txOid,
            'member_oid'          => $memberOid,
            'detail_type'         => $type,
            'reference_type'      => $refType,
            'reference_oid'       => $refId,
            'amount_applied'      => $amount,
            'applied_order'       => $order,
            'created_at'          => now(),
            'updated_at'          => now(),
        ];
    }
}
