<?php

namespace Modules\PkgStatistiques\Services\Providers;

use Modules\PkgRealisationProjets\Services\RealisationProjetService;
use Modules\PkgStatistiques\App\Enums\StatRegimeEnum;
use Modules\PkgStatistiques\Services\Contracts\StatMetricProviderInterface;
use Modules\PkgStatistiques\Services\DTO\StatScope;

/**
 * Fournisseur `stats.recherche.gating` (Régime 4 `CACHE_LONG_ASYNC` — orchestrateur pur via `RealisationProjetService`).
 */
class GatingRechercheStatsProvider implements StatMetricProviderInterface
{
    public const KEY = 'stats.recherche.gating';

    public function key(): string
    {
        return self::KEY;
    }

    public function regime(): StatRegimeEnum
    {
        return StatRegimeEnum::CACHE_LONG_ASYNC;
    }

    public function ttlSeconds(): int
    {
        return 600;
    }

    public function domains(): array
    {
        return ['live_coding', 'taches', 'accompagnements', 'centre'];
    }

    public function compute(StatScope $scope): array
    {
        $filters = [];
        if (count($scope->filiereIds) === 1) {
            $filters['filiere_id'] = $scope->filiereIds[0];
        } elseif (!empty($scope->filiereIds)) {
            $filters['filiere_ids'] = $scope->filiereIds;
        }

        if (count($scope->groupeIds) === 1) {
            $filters['groupe_id'] = $scope->groupeIds[0];
        } elseif (!empty($scope->groupeIds)) {
            $filters['groupe_ids'] = $scope->groupeIds;
        }

        if (count($scope->projetIds) === 1) {
            $filters['projet_id'] = $scope->projetIds[0];
        } elseif (!empty($scope->projetIds)) {
            $filters['projet_ids'] = $scope->projetIds;
        }

        if (!empty($scope->extra['filter_type'])) {
            $filters['filter_type'] = (string) $scope->extra['filter_type'];
        }
        if (!empty($scope->extra['formateur_id'])) {
            $filters['formateur_id'] = (int) $scope->extra['formateur_id'];
        }

        return app(RealisationProjetService::class)->getWidgetGatingStats($filters);
    }

    public function hasActionsToDo(array $payload): bool
    {
        $data = is_array($payload['data'] ?? null) ? $payload['data'] : [];

        return ((int) ($data['en_rattrapage'] ?? 0) + (int) ($data['non_valides'] ?? 0)) > 0;
    }
}
