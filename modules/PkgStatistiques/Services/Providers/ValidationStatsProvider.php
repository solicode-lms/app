<?php

namespace Modules\PkgStatistiques\Services\Providers;

use Modules\PkgRealisationTache\Services\RealisationTacheService;
use Modules\PkgStatistiques\App\Enums\StatRegimeEnum;
use Modules\PkgStatistiques\Services\Contracts\StatMetricProviderInterface;
use Modules\PkgStatistiques\Services\DTO\StatScope;

/**
 * Fournisseur `stats.validation.file` (partagé entre `ValidationKpiWidget` et `TachesAEvaluerWidget`).
 */
class ValidationStatsProvider implements StatMetricProviderInterface
{
    public const KEY = 'stats.validation.file';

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
        return ['taches', 'live_coding'];
    }

    public function compute(StatScope $scope): array
    {
        $raw = app(RealisationTacheService::class)->getTachesAEvaluer(
            $scope->formateurId,
            $scope->toScopeFilters()
        );

        return [
            'summary' => [
                'total' => (int) ($raw['total'] ?? 0),
                'to_approve_count' => (int) ($raw['to_approve_count'] ?? 0),
                'en_evaluation_count' => (int) ($raw['en_evaluation_count'] ?? 0),
                'p1_count' => (int) ($raw['p1_count'] ?? 0),
                'p2_count' => (int) ($raw['p2_count'] ?? 0),
                'over_48h_count' => (int) ($raw['over_48h_count'] ?? 0),
            ],
            'raw' => $raw,
        ];
    }

    public function hasActionsToDo(array $payload): bool
    {
        return ((int) ($payload['summary']['total'] ?? 0)) > 0;
    }
}
