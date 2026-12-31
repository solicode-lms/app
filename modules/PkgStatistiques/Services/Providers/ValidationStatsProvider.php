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

        $rows = [];
        foreach (($raw['items'] ?? []) as $item) {
            $rtId = (int) ($item['id'] ?? 0);
            if ($rtId <= 0) {
                continue;
            }
            $priorite = (int) ($item['priorite'] ?? 2);
            $pairsCount = (int) ($item['pairs_eligibles_count'] ?? 0);
            $over48h = !empty($item['is_over_48h']);

            $rows[] = [
                'id' => $rtId,
                'entity_type' => 'realisation_tache',
                'entity_id' => $rtId,
                'realisation_tache_id' => $rtId,
                'apprenant_id' => isset($item['apprenant_id']) ? (int) $item['apprenant_id'] : null,
                'apprenant_nom' => (string) ($item['apprenant_nom'] ?? 'Apprenant'),
                'tache_id' => isset($item['tache_id']) ? (int) $item['tache_id'] : null,
                'tache_ordre' => $item['tache_ordre'] ?? null,
                'tache_titre' => (string) ($item['tache_titre'] ?? ''),
                'projet_titre' => (string) ($item['projet_titre'] ?? ''),
                'groupe_id' => isset($item['groupe_id']) ? (int) $item['groupe_id'] : null,
                'groupe_code' => (string) ($item['groupe_code'] ?? ''),
                'affectation_projet_id' => isset($item['affectation_projet_id']) ? (int) $item['affectation_projet_id'] : null,
                'formateur_id' => isset($item['formateur_id']) ? (int) $item['formateur_id'] : null,
                'priorite' => $priorite,
                'has_live_coding' => !empty($item['has_live_coding']),
                'is_post_lc_collectif' => !empty($item['is_post_lc_collectif']),
                'statut_code' => (string) ($item['statut_code'] ?? 'TO_APPROVE'),
                'statut_nom' => (string) ($item['statut_nom'] ?? 'À valider'),
                'pairs_eligibles_count' => $pairsCount,
                'wait_minutes' => (int) ($item['wait_minutes'] ?? (($item['wait_hours'] ?? 0) * 60)),
                'is_over_48h' => $over48h,
                'livrables' => is_array($item['livrables'] ?? null) ? $item['livrables'] : [],
                'tuto_url' => $item['tuto_url'] ?? null,
                'priority_score' => ($priorite === 1 ? 1000 : 500) + ($over48h ? 200 : 0) + ($pairsCount * 10),
                'tone' => $over48h ? 'danger' : ($priorite === 1 ? 'brand' : 'info'),
                'is_urgent' => $over48h || $priorite === 1,
            ];
        }

        return [
            'summary' => [
                'total' => (int) ($raw['total'] ?? 0),
                'to_approve_count' => (int) ($raw['to_approve_count'] ?? 0),
                'en_evaluation_count' => (int) ($raw['en_evaluation_count'] ?? 0),
                'p1_count' => (int) ($raw['p1_count'] ?? 0),
                'p2_count' => (int) ($raw['p2_count'] ?? 0),
                'over_48h_count' => (int) ($raw['over_48h_count'] ?? 0),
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
