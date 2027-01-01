<?php

namespace Src\Dashboard\Application\Services;

use Src\Dashboard\Application\UseCases\GetCampaignsProgressUseCase;
use Src\Dashboard\Application\UseCases\GetCampaignTransparencyUseCase;
use Src\Dashboard\Application\UseCases\GetCollectionStatsUseCase;
use Src\Dashboard\Application\UseCases\GetMemberStandingsUseCase;
use Src\Dashboard\Application\UseCases\GetRecentPaymentsUseCase;
use Src\Dashboard\Domain\Entities\MemberStanding;
use Src\Dashboard\Domain\Repositories\DashboardRepositoryInterface;

/**
 * Datos para las vistas de Inicio y Dashboard:
 *   - Inicio (con sesión): resumen rápido (campañas, indicadores, top 5, últimos pagos)
 *   - Dashboard (público en / o /campana/{slug}, y privado en /dashboard): análisis completo
 */
class DashboardService
{
    public function __construct(
        private GetMemberStandingsUseCase      $standings,
        private GetCollectionStatsUseCase      $collection,
        private GetCampaignsProgressUseCase    $campaigns,
        private GetRecentPaymentsUseCase       $recentPayments,
        private GetCampaignTransparencyUseCase $transparency,
        private DashboardRepositoryInterface   $repository,
    ) {}

    public function transparency(string $campaignUuid): ?array
    {
        return $this->transparency->execute($campaignUuid);
    }

    public function home(): array
    {
        $standings  = $this->standings->execute();
        $collection = $this->collection->execute();

        $campaigns = $this->campaigns->execute();

        // Datos de transparencia por campaña, para el botón "Copiar texto" (WhatsApp)
        $transparency = [];
        foreach ($campaigns as $c) {
            $transparency[$c->uuid] = $this->transparency->execute($c->uuid);
        }

        return [
            'kpis'            => $this->kpis($standings, $collection),
            'campaigns'       => $campaigns,
            'transparency'    => $transparency,
            'topPayers'       => array_slice($standings['top_payers'], 0, 5),
            'topDebtors'      => array_slice($standings['top_debtors'], 0, 5),
            'recentPayments'  => $this->recentPayments->execute(8),
        ];
    }

    public function dashboard(?string $campaignSlug = null): ?array
    {
        $selectedCampaign = null;
        $campaignOid      = null;

        if ($campaignSlug !== null && $campaignSlug !== '') {
            $selectedCampaign = $this->repository->findCampaignBySlug($campaignSlug);
            if ($selectedCampaign === null) {
                return null;
            }
            $campaignOid = $selectedCampaign['oid'];
        }

        $standings  = $this->standings->execute($campaignOid);
        $collection = $this->collection->execute(12, $campaignOid);

        return [
            'kpis'             => $this->kpis($standings, $collection),
            'collection'       => $collection,
            'standings'        => $standings,
            'campaigns'        => $this->campaigns->execute(),
            'selectedCampaign' => $selectedCampaign,
        ];
    }

    private function kpis(array $standings, array $collection): array
    {
        $all = $standings['all'];

        return [
            'collected'       => $collection['total'],
            'payments_count'  => $collection['payments_count'],
            'average_payment' => $collection['average_payment'],
            'members'         => count($all),
            'up_to_date'      => count($standings['up_to_date']),
            'with_debt'       => count($standings['with_debt']),
            'fees_due'        => round(array_sum(array_map(fn (MemberStanding $m) => $m->feesDue, $all)), 2),
            'penalties_due'   => round(array_sum(array_map(fn (MemberStanding $m) => $m->penaltiesDue, $all)), 2),
            'total_due'       => round(array_sum(array_map(fn (MemberStanding $m) => $m->totalDue(), $all)), 2),
            'months_due'      => array_sum(array_map(fn (MemberStanding $m) => $m->monthsDue, $all)),
        ];
    }
}
