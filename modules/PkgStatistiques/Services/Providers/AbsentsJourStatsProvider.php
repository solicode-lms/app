<?php

namespace Modules\PkgStatistiques\Services\Providers;

use Modules\PkgAbsences\Services\PresenceService;
use Modules\PkgStatistiques\App\Enums\StatRegimeEnum;
use Modules\PkgStatistiques\Services\Contracts\StatMetricProviderInterface;
use Modules\PkgStatistiques\Services\DTO\StatScope;

/**
 * Fournisseur `stats.assiduite.jour` (orchestrateur pur délégant à `PresenceService`).
 * Alimente `ConsoleAbsentsJour` (`PkgConsolePilotage`) et les vues d'assiduité du jour.
 */
class AbsentsJourStatsProvider implements StatMetricProviderInterface
{
    public const KEY = 'stats.assiduite.jour';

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
        return ['presences', 'seances'];
    }

    public function compute(StatScope $scope): array
    {
        $groupeIds = !empty($scope->groupeIds) ? $scope->groupeIds : null;
        $raw = app(PresenceService::class)->getAbsentsDuJourParGroupeEtSeance(
            $scope->formateurId,
            null,
            $groupeIds
        );

        $rows = [];
        foreach (($raw['items'] ?? []) as $item) {
            $seanceId = (int) ($item['seance_formation_id'] ?? 0);
            if ($seanceId <= 0) {
                continue;
            }
            $estCloturee = !empty($item['est_cloturee']);
            $nonValidesCount = (int) ($item['non_valides_count'] ?? 0);
            $absentsCount = (int) ($item['absents_count'] ?? 0);
            $aVerifierCount = (int) ($item['a_verifier_count'] ?? 0);
            $isUrgent = (!$estCloturee && $nonValidesCount > 0) || $absentsCount > 0;
            $tone = (!$estCloturee && $nonValidesCount > 0)
                ? 'amber'
                : ($absentsCount > 0 ? 'danger' : 'success');

            $rows[] = [
                'id' => $seanceId,
                'entity_type' => 'seance_formation',
                'entity_id' => $seanceId,
                'seance_formation_id' => $seanceId,
                'code_seance' => (string) ($item['code_seance'] ?? ''),
                'groupe_nom' => (string) ($item['groupe_nom'] ?? ''),
                'formateur_id' => isset($item['formateur_id']) ? (int) $item['formateur_id'] : null,
                'est_cloturee' => $estCloturee,
                'valides_count' => (int) ($item['valides_count'] ?? 0),
                'total_apprenants' => (int) ($item['total_apprenants'] ?? 0),
                'a_verifier_count' => $aVerifierCount,
                'non_valides_count' => $nonValidesCount,
                'absents_count' => $absentsCount,
                'non_valides_labels' => $item['non_valides_nouveaux_labels'] ?? ($item['non_valides_labels'] ?? []),
                'absents_labels' => $item['absents_labels'] ?? [],
                'priority_score' => (!$estCloturee ? 100 : 0) + ($nonValidesCount * 10) + $absentsCount,
                'tone' => $tone,
                'is_urgent' => $isUrgent,
            ];
        }

        return [
            'summary' => [
                'total_seances' => (int) ($raw['total_seances'] ?? count($rows)),
                'open_seances_count' => (int) ($raw['open_seances_count'] ?? 0),
                'total_absents' => (int) ($raw['total_absents'] ?? 0),
                'total_non_valides' => (int) ($raw['total_non_valides'] ?? 0),
            ],
            'rows' => $rows,
            'raw' => $raw,
        ];
    }

    public function hasActionsToDo(array $payload): bool
    {
        $summary = $payload['summary'] ?? [];

        return ((int) ($summary['open_seances_count'] ?? 0)) > 0
            || ((int) ($summary['total_absents'] ?? 0)) > 0
            || ((int) ($summary['total_non_valides'] ?? 0)) > 0;
    }
}
