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

        $rows = [];
        foreach ($items as $item) {
            $rtId = (int) ($item['realisation_tache_id'] ?? 0);
            if ($rtId <= 0) {
                continue;
            }
            $source = (string) ($item['source'] ?? 'Demande Apprenant');
            $isAuto = $source === 'Auto post-Validation Live Coding';

            $rows[] = [
                'id' => $rtId,
                'entity_type' => 'realisation_tache',
                'entity_id' => $rtId,
                'realisation_tache_id' => $rtId,
                'apprenant_id' => isset($item['apprenant_id']) ? (int) $item['apprenant_id'] : null,
                'apprenant_nom' => (string) ($item['apprenant_nom'] ?? 'Apprenant'),
                'tache_id' => isset($item['tache_id']) ? (int) $item['tache_id'] : null,
                'tache_ordre' => isset($item['tache_ordre']) ? (int) $item['tache_ordre'] : null,
                'tache_titre' => (string) ($item['tache_titre'] ?? ''),
                'projet_titre' => (string) ($item['projet_titre'] ?? ''),
                'affectation_projet_id' => isset($item['affectation_projet_id']) ? (int) $item['affectation_projet_id'] : null,
                'formateur_id' => isset($item['formateur_id']) ? (int) $item['formateur_id'] : null,
                'source' => $source,
                'etat_code' => (string) ($item['etat_code'] ?? 'BESOIN_AIDE'),
                'etat_nom' => (string) ($item['etat_nom'] ?? "Besoin d'aide"),
                'cause' => (string) ($item['cause'] ?? ''),
                'priority_score' => $isAuto ? 100 : 80,
                'tone' => $isAuto ? 'danger' : 'amber',
                'is_urgent' => true,
            ];
        }

        return [
            'summary' => [
                'total' => (int) ($raw['total'] ?? count($items)),
                'distinct_apprenants_count' => count($apprenantIds),
                'demande_count' => (int) ($raw['demande_count'] ?? 0),
                'auto_count' => (int) ($raw['auto_count'] ?? 0),
            ],
            'rows' => $rows,
            'raw' => $raw,
        ];
    }

    public function hasActionsToDo(array $payload): bool
    {
        return ((int) ($payload['summary']['total'] ?? 0)) > 0;
    }
}
