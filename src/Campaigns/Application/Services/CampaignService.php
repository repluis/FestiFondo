<?php

namespace Src\Campaigns\Application\Services;

use Src\Campaigns\Application\DTOs\DTOCampaignExpenseResponse;
use Src\Campaigns\Application\DTOs\DTOCampaignMemberResponse;
use Src\Campaigns\Application\DTOs\DTOCreateCampaignExpenseRequest;
use Src\Campaigns\Application\UseCases\CancelCampaignExpenseUseCase;
use Src\Campaigns\Application\UseCases\CreateCampaignExpenseUseCase;
use Src\Campaigns\Application\UseCases\ListCampaignExpensesUseCase;
use Src\Campaigns\Application\DTOs\DTOCampaignResponse;
use Src\Campaigns\Application\DTOs\DTOCreateCampaignRequest;
use Src\Campaigns\Application\DTOs\DTOEnrollMembersRequest;
use Src\Campaigns\Application\DTOs\DTOUpdateCampaignRequest;
use Src\Campaigns\Application\UseCases\CancelCampaignUseCase;
use Src\Campaigns\Application\UseCases\CreateCampaignUseCase;
use Src\Campaigns\Application\UseCases\EnrollMembersUseCase;
use Src\Campaigns\Application\UseCases\GetAvailableMembersUseCase;
use Src\Campaigns\Application\UseCases\GetLastProcessExecutionUseCase;
use Src\Campaigns\Application\UseCases\GetMemberTransactionsUseCase;
use Src\Campaigns\Application\UseCases\CreateMemberRefundUseCase;
use Src\Campaigns\Application\UseCases\CancelMemberRefundUseCase;
use Src\Campaigns\Application\DTOs\DTOCreateMemberRefundRequest;
use Src\Campaigns\Application\DTOs\DTOMemberRefundResponse;
use Src\Campaigns\Application\DTOs\DTOBuyCampaignBudgetRequest;
use Src\Campaigns\Application\DTOs\DTOCampaignBudgetResponse;
use Src\Campaigns\Application\DTOs\DTOSaveCampaignBudgetRequest;
use Src\Campaigns\Application\UseCases\BuyCampaignBudgetUseCase;
use Src\Campaigns\Application\UseCases\CancelCampaignBudgetUseCase;
use Src\Campaigns\Application\UseCases\CreateCampaignBudgetUseCase;
use Src\Campaigns\Application\UseCases\ListCampaignBudgetsUseCase;
use Src\Campaigns\Application\UseCases\UpdateCampaignBudgetUseCase;
use Src\Campaigns\Application\UseCases\ListCampaignRefundsUseCase;
use Src\Campaigns\Application\UseCases\ListCampaignMembersUseCase;
use Src\Campaigns\Application\UseCases\ListCampaignsUseCase;
use Src\Campaigns\Application\UseCases\RemoveCampaignMemberUseCase;
use Src\Campaigns\Application\UseCases\ShowCampaignUseCase;
use Src\Campaigns\Application\UseCases\UpdateCampaignUseCase;

class CampaignService
{
    public function __construct(
        private readonly CreateCampaignUseCase          $createUseCase,
        private readonly ListCampaignsUseCase           $listUseCase,
        private readonly ShowCampaignUseCase            $showUseCase,
        private readonly UpdateCampaignUseCase          $updateUseCase,
        private readonly CancelCampaignUseCase          $cancelUseCase,
        private readonly EnrollMembersUseCase           $enrollMembersUseCase,
        private readonly RemoveCampaignMemberUseCase    $removeMemberUseCase,
        private readonly ListCampaignMembersUseCase     $listMembersUseCase,
        private readonly GetAvailableMembersUseCase     $getAvailableMembersUseCase,
        private readonly GetMemberTransactionsUseCase   $getMemberTransactionsUseCase,
        private readonly GetLastProcessExecutionUseCase $getLastProcessExecutionUseCase,
        private readonly CreateCampaignExpenseUseCase   $createExpenseUseCase,
        private readonly ListCampaignExpensesUseCase    $listExpensesUseCase,
        private readonly CancelCampaignExpenseUseCase   $cancelExpenseUseCase,
        private readonly CreateMemberRefundUseCase      $createRefundUseCase,
        private readonly CancelMemberRefundUseCase      $cancelRefundUseCase,
        private readonly CreateCampaignBudgetUseCase    $createBudgetUseCase,
        private readonly ListCampaignBudgetsUseCase     $listBudgetsUseCase,
        private readonly UpdateCampaignBudgetUseCase    $updateBudgetUseCase,
        private readonly BuyCampaignBudgetUseCase       $buyBudgetUseCase,
        private readonly CancelCampaignBudgetUseCase    $cancelBudgetUseCase,
        private readonly ListCampaignRefundsUseCase     $listRefundsUseCase,
    ) {}

    /** Devoluciones de la campaña con el nombre del miembro. */
    public function listRefunds(int $campaignOid): array
    {
        return $this->listRefundsUseCase->execute($campaignOid);
    }

    // ── Apartados ────────────────────────────────────────────────────────────

    public function createBudget(DTOSaveCampaignBudgetRequest $dto): DTOCampaignBudgetResponse
    {
        return $this->createBudgetUseCase->execute($dto);
    }

    /** @return DTOCampaignBudgetResponse[] */
    public function listBudgets(int $campaignOid): array
    {
        return $this->listBudgetsUseCase->execute($campaignOid);
    }

    public function updateBudget(string $budgetUuid, DTOSaveCampaignBudgetRequest $dto): DTOCampaignBudgetResponse
    {
        return $this->updateBudgetUseCase->execute($budgetUuid, $dto);
    }

    public function buyBudget(DTOBuyCampaignBudgetRequest $dto): DTOCampaignExpenseResponse
    {
        return $this->buyBudgetUseCase->execute($dto);
    }

    public function cancelBudget(int $campaignOid, string $budgetUuid, int $userOid): DTOCampaignBudgetResponse
    {
        return $this->cancelBudgetUseCase->execute($campaignOid, $budgetUuid, $userOid);
    }

    public function createRefund(DTOCreateMemberRefundRequest $dto): DTOMemberRefundResponse
    {
        return $this->createRefundUseCase->execute($dto);
    }

    public function cancelRefund(int $campaignOid, string $refundUuid, int $updatedByOid): DTOMemberRefundResponse
    {
        return $this->cancelRefundUseCase->execute($campaignOid, $refundUuid, $updatedByOid);
    }

    public function createExpense(DTOCreateCampaignExpenseRequest $dto): DTOCampaignExpenseResponse
    {
        return $this->createExpenseUseCase->execute($dto);
    }

    /** @return DTOCampaignExpenseResponse[] */
    public function listExpenses(int $campaignOid): array
    {
        return $this->listExpensesUseCase->execute($campaignOid);
    }

    public function cancelExpense(int $campaignOid, string $expenseUuid, int $updatedByOid): DTOCampaignExpenseResponse
    {
        return $this->cancelExpenseUseCase->execute($campaignOid, $expenseUuid, $updatedByOid);
    }

    public function create(DTOCreateCampaignRequest $dto): DTOCampaignResponse
    {
        return $this->createUseCase->execute($dto);
    }

    /** @return DTOCampaignResponse[] */
    public function list(array $filters = []): array
    {
        return $this->listUseCase->execute($filters);
    }

    public function show(string $uuid): DTOCampaignResponse
    {
        return $this->showUseCase->execute($uuid);
    }

    public function update(DTOUpdateCampaignRequest $dto): DTOCampaignResponse
    {
        return $this->updateUseCase->execute($dto);
    }

    public function cancel(string $uuid, int $cancelledByOid): void
    {
        $this->cancelUseCase->execute($uuid, $cancelledByOid);
    }

    /** @return DTOCampaignMemberResponse[] */
    public function enrollMembers(DTOEnrollMembersRequest $dto): array
    {
        return $this->enrollMembersUseCase->execute($dto);
    }

    public function removeMember(string $memberUuid, int $updatedByOid): void
    {
        $this->removeMemberUseCase->execute($memberUuid, $updatedByOid);
    }

    public function listCampaignMembers(int $campaignOid): array
    {
        return $this->listMembersUseCase->execute($campaignOid);
    }

    public function availableMembers(int $campaignOid): array
    {
        return $this->getAvailableMembersUseCase->execute($campaignOid);
    }

    public function memberTransactions(int $campaignOid, int $memberOid): array
    {
        return $this->getMemberTransactionsUseCase->execute($campaignOid, $memberOid);
    }

    public function getLastProcessExecution(?string $campaignUuid = null): ?\stdClass
    {
        return $this->getLastProcessExecutionUseCase->execute($campaignUuid);
    }
}
