<?php

namespace Modules\PkgStatistiques\Services\Providers;

use Modules\PkgRealisationTache\Services\RealisationTacheService;
use Modules\PkgStatistiques\App\Enums\StatRegimeEnum;
use Modules\PkgStatistiques\Services\Contracts\StatMetricProviderInterface;
use Modules\PkgStatistiques\Services\DTO\StatScope;

/**
 * Fournisseur `stats.blocage.ouverts` (partagé entre `BlocagePedagogiqueKpiWidget` et `RemediationBlocageWidget`).
 */
class BlocageStatsProvider implements StatMetricProviderInterface
{
    public const KEY = 'stats.blocage.ouverts';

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
        return ['taches', 'accompagnements'];
    }

    public function compute(StatScope $scope): array
    {
        $raw = app(RealisationTacheService::class)->getRemediationEtBlocages(
            $scope->formateurId,
            $scope->toScopeFilters()
        );

        $items = $raw['items'] ?? [];
        $apprenantIds = array_values(array_unique(array_filter(array_map(
            static fn (array $item): int => (int) ($item['apprenant_id'] ?? 0),
            $items
        ))));

        return [
            'summary' => [
                'total' => (int) ($raw['total'] ?? count($items)),
                'distinct_apprenants_count' => count($apprenantIds),
                'demande_count' => (int) ($raw['demande_count'] ?? 0),
                'auto_count' => (int) ($raw['auto_count'] ?? 0),
            ],
            'raw' => $raw,
        ];
    }

    public function hasActionsToDo(array $payload): bool
    {
        return ((int) ($payload['summary']['total'] ?? 0)) > 0;
    }
}
