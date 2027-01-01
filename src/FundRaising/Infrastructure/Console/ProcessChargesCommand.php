<?php

declare(strict_types=1);

namespace Src\FundRaising\Infrastructure\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Src\FundRaising\Application\UseCases\ApplyChargesAndPenaltiesUseCase;

/**
 * Ejecuta el proceso de cobros y moras para cada campaña activa usando sus
 * propias tarifas (cuota mensual, mora diaria y día de vencimiento).
 *
 * Diseñado para correr desde una tarea programada (cron) diaria.
 */
class ProcessChargesCommand extends Command
{
    protected $signature = 'festifondo:process-charges
                            {--campaign= : UUID opcional para procesar solo una campaña}';

    protected $description = 'Genera cuotas mensuales y moras diarias para las campañas activas';

    public function handle(ApplyChargesAndPenaltiesUseCase $applyChargesUseCase): int
    {
        $campaignOption = $this->option('campaign');

        $query = DB::table('fund_raisings')
            ->where('status', true)
            ->where('fund_raising_status', 'active')
            ->orderBy('oid');

        if ($campaignOption !== null && $campaignOption !== '') {
            $query->where('uuid', $campaignOption);
        }

        $campaigns = $query->get(['uuid', 'name']);

        if ($campaigns->isEmpty()) {
            $this->info('No hay campañas activas para procesar.');
            return self::SUCCESS;
        }

        $hasFailures = false;

        foreach ($campaigns as $campaign) {
            try {
                // triggeredByOid = 0 indica ejecución automática del sistema (cron)
                $result = $applyChargesUseCase->execute(0, (string) $campaign->uuid);

                $this->info(sprintf(
                    '[%s] OK — miembros: %d, cuotas: %d ($%.2f), moras: %d ($%.2f)',
                    $campaign->name,
                    $result['members_processed'],
                    $result['fees_generated'],
                    $result['fees_amount'],
                    $result['penalties_generated'],
                    $result['penalties_amount'],
                ));
            } catch (\Throwable $e) {
                $hasFailures = true;
                Log::error('[festifondo:process-charges] Error procesando campaña', [
                    'campaign_uuid' => $campaign->uuid,
                    'campaign_name' => $campaign->name,
                    'error'         => $e->getMessage(),
                ]);
                $this->error(sprintf('[%s] ERROR — %s', $campaign->name, $e->getMessage()));
            }
        }

        return $hasFailures ? self::FAILURE : self::SUCCESS;
    }
}
