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

        $rows = [];
        foreach ($items as $item) {
            $isAbsent = !empty($item['est_absent_aujourdhui']);
            $anomalie = (string) ($item['anomalie_type'] ?? 'OK');
            $isOver30 = !empty($item['is_over_30min']);
            $apprenantId = (int) ($item['apprenant_id'] ?? 0);

            if ($isAbsent) {
                $absents++;
            } else {
                $totalNonAbsents++;
                if ($anomalie === 'OK') {
                    $enTravail++;
                } elseif ($anomalie === 'MULTIPLE' || $isOver30) {
                    $horsCadre++;
                }
            }

            if ($apprenantId > 0) {
                $inProgressTasks = is_array($item['in_progress_taches'] ?? null) ? $item['in_progress_taches'] : [];
                $firstTask = is_array($inProgressTasks[0] ?? null) ? $inProgressTasks[0] : null;
                $inProgressCount = (int) ($item['in_progress_count'] ?? count($inProgressTasks));
                $isTransition = !$isAbsent && $inProgressCount === 0 && !$isOver30;
                $parcours = $firstTask ? (string) ($firstTask['parcours_code'] ?? 'AUTRE') : '';
                $parcoursLabel = $firstTask ? (string) ($firstTask['parcours_label'] ?? '') : '';
                $isUrgent = !$isAbsent && ($anomalie === 'MULTIPLE' || $isOver30);
                $statutCode = $isAbsent
                    ? 'ABSENT'
                    : ($anomalie === 'MULTIPLE'
                        ? 'MULTIPLE'
                        : ($isOver30 ? 'SANS_TACHE_30' : ($isTransition ? 'TRANSITION' : 'OK')));
                $tone = $isAbsent
                    ? 'neutral'
                    : ($anomalie === 'MULTIPLE'
                        ? 'danger'
                        : ($isOver30 ? 'amber' : ($isTransition ? 'info' : 'success')));
                $priority = $isAbsent
                    ? 10
                    : ($anomalie === 'MULTIPLE'
                        ? 100
                        : ($isOver30 ? 80 : ($isTransition ? 25 : 30)));

                $rows[] = [
                    'id' => $apprenantId,
                    'entity_type' => $firstTask && !empty($firstTask['id']) ? 'realisation_tache' : 'apprenant',
                    'entity_id' => $firstTask && !empty($firstTask['id']) ? (int) $firstTask['id'] : $apprenantId,
                    'apprenant_id' => $apprenantId,
                    'apprenant_nom' => (string) ($item['apprenant_nom'] ?? 'Apprenant'),
                    'groupe_id' => isset($item['groupe_id']) ? (int) $item['groupe_id'] : null,
                    'groupe_nom' => (string) ($item['groupe_nom'] ?? ''),
                    'projet_id' => isset($item['projet_id']) ? (int) $item['projet_id'] : (isset($firstTask['projet_id']) ? (int) $firstTask['projet_id'] : null),
                    'projet_titre' => (string) ($item['projet_titre'] ?? ($firstTask['projet_titre'] ?? '')),
                    'affectation_projet_id' => isset($item['affectation_projet_id']) ? (int) $item['affectation_projet_id'] : null,
                    'tache_id' => isset($firstTask['tache_id']) ? (int) $firstTask['tache_id'] : null,
                    'tache_ordre' => isset($firstTask['tache_ordre']) ? (int) $firstTask['tache_ordre'] : null,
                    'tache_titre' => (string) ($firstTask['tache_titre'] ?? ($firstTask['titre'] ?? '')),
                    'tuto_url' => !empty($firstTask['tuto_url']) ? (string) $firstTask['tuto_url'] : null,
                    'parcours_code' => $parcours,
                    'parcours_label' => $parcoursLabel,
                    'anomalie_type' => $anomalie,
                    'statut_code' => $statutCode,
                    'in_progress_count' => $inProgressCount,
                    'sans_tache_minutes' => isset($item['sans_tache_minutes']) ? (int) $item['sans_tache_minutes'] : null,
                    'sans_tache_label' => isset($item['sans_tache_label']) ? (string) $item['sans_tache_label'] : null,
                    'is_over_60min' => !empty($item['is_over_60min']),
                    'in_progress_taches' => $inProgressTasks,
                    'est_absent_aujourdhui' => $isAbsent,
                    'priority_score' => $priority,
                    'tone' => $tone,
                    'is_urgent' => $isUrgent,
                ];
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
            'rows' => $rows,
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
