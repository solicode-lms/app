<?php

namespace Modules\PkgStatistiques\Services\Providers;

use Modules\PkgRealisationTache\Services\RealisationTacheService;
use Modules\PkgStatistiques\App\Enums\StatRegimeEnum;
use Modules\PkgStatistiques\Services\Contracts\StatMetricProviderInterface;
use Modules\PkgStatistiques\Services\DTO\StatScope;

/**
 * Fournisseur `stats.engagement.seance` (partagé entre `EngagementKpiWidget` et `ActiviteGroupeSeanceWidget`).
 */
class EngagementStatsProvider implements StatMetricProviderInterface
{
    public const KEY = 'stats.engagement.seance';

    public function key(): string
    {
        return self::KEY;
    }

    public function regime(): StatRegimeEnum
    {
        return StatRegimeEnum::CACHE_COURT;
    }

    public function ttlSeconds(): int
    {
        return 60;
    }

    public function domains(): array
    {
        return ['taches', 'presences'];
    }

    public function compute(StatScope $scope): array
    {
        $raw = app(RealisationTacheService::class)->getDebutSeanceTachesActives(
            $scope->formateurId,
            $scope->toScopeFilters()
        );

        $items = $raw['items'] ?? [];
        $enTravail = 0;
        $absents = 0;
        $horsCadre = 0;
        $totalNonAbsents = 0;

        foreach ($items as $item) {
            $isAbsent = !empty($item['est_absent_aujourdhui']);
            if ($isAbsent) {
                $absents++;
                continue;
            }
            $totalNonAbsents++;
            $anomalie = (string) ($item['anomalie_type'] ?? 'OK');
            if ($anomalie === 'OK') {
                $enTravail++;
            } elseif ($anomalie === 'MULTIPLE' || !empty($item['is_over_30min'])) {
                $horsCadre++;
            }
        }

        return [
            'summary' => [
                'en_travail_count' => $enTravail,
                'absents_count' => $absents,
                'hors_cadre_count' => $horsCadre,
                'total_non_absents' => $totalNonAbsents,
                'total_apprenants' => (int) ($raw['total_apprenants'] ?? count($items)),
                'over_30min_count' => (int) ($raw['over_30min_count'] ?? 0),
                'multi_count' => (int) ($raw['multi_count'] ?? 0),
            ],
            'raw' => $raw,
        ];
    }

    public function hasActionsToDo(array $payload): bool
    {
        $summary = $payload['summary'] ?? [];

        return ((int) ($summary['hors_cadre_count'] ?? 0)) > 0
            || ((int) ($summary['absents_count'] ?? 0)) > 0;
    }
}
