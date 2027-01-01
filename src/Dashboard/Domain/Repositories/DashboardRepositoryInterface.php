<?php

namespace Src\Dashboard\Domain\Repositories;

use Src\Dashboard\Domain\Entities\CampaignProgress;
use Src\Dashboard\Domain\Entities\MemberStanding;

interface DashboardRepositoryInterface
{
    /** @return MemberStanding[] Miembros activos con lo pagado y lo adeudado (opcionalmente filtrado por campaña) */
    public function getMemberStandings(?int $campaignOid = null): array;

    /** @return CampaignProgress[] Campañas activas (status = true) */
    public function getCampaignsProgress(): array;

    /**
     * Pagos válidos (ingresos no anulados) para estadísticas (opcionalmente filtrado por campaña).
     *
     * @return array<int, array{date: string, amount: float, to_fees: float, to_penalties: float}>
     */
    public function getValidPayments(?int $campaignOid = null): array;

    /**
     * Busca una campaña activa por slug, nombre o UUID.
     *
     * @return array{oid: int, uuid: string, name: string, slug: string}|null
     */
    public function findCampaignBySlug(string $identifier): ?array;

    /**
     * Últimos pagos registrados.
     *
     * @return array<int, array{date: string, member: string, amount: float, to_fees: float, to_penalties: float, campaign: ?string}>
     */
    public function getRecentPayments(int $limit): array;

    /**
     * Transparencia de una campaña: cada integrante con lo que pagó SIN contar la mora.
     *
     * @return array{campaign: string, members: array<int, array{name: string, total: float}>}|null
     */
    public function getCampaignTransparency(string $campaignUuid): ?array;
}
