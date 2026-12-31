<?php

namespace Modules\PkgStatistiques\Services\Providers;

use Modules\PkgApprentissage\Services\RealisationModuleService;
use Modules\PkgApprentissage\Services\RealisationUaService;
use Modules\PkgRealisationTache\Services\RealisationTacheService;
use Modules\PkgStatistiques\App\Enums\StatRegimeEnum;
use Modules\PkgStatistiques\Services\Contracts\StatMetricProviderInterface;
use Modules\PkgStatistiques\Services\DTO\StatScope;
use Modules\PkgStatistiques\Services\StatEngine;

/**
 * Fournisseur `stats.centre.pilotage` (Régime 4 `CACHE_LONG_ASYNC` — orchestrateur pur via Services propriétaires).
 */
class CentrePilotageStatsProvider implements StatMetricProviderInterface
{
    public const KEY = 'stats.centre.pilotage';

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
        return ['centre', 'evaluations', 'taches', 'seances', 'referentiel'];
    }

    public function compute(StatScope $scope): array
    {
        $couverture = app(RealisationUaService::class)->getCouvertureEtRealisationCentre($scope->filiereIds);

        $engScope = new StatScope(
            role: $scope->role,
            userId: $scope->userId,
            formateurId: null,
            apprenantId: null,
            filiereIds: $scope->filiereIds,
            groupeIds: $scope->groupeIds,
            projetIds: $scope->projetIds,
            dateReference: $scope->dateReference,
            forceRefresh: $scope->forceRefresh,
        );
        $engSummary = app(StatEngine::class)->resolve(EngagementStatsProvider::KEY, $engScope)->payload['summary'] ?? [];
        $totalNonAbsents = (int) ($engSummary['total_non_absents'] ?? 0);
        $enTravail = (int) ($engSummary['en_travail_count'] ?? 0);
        $horsCadre = (int) ($engSummary['hors_cadre_count'] ?? 0);
        $tauxActiviteCentre = $totalNonAbsents > 0 ? round(($enTravail / $totalNonAbsents) * 100, 1) : null;

        $audit = app(RealisationTacheService::class)->getAuditHorsIaParGroupe($scope->filiereIds, $scope->groupeIds);
        $pvEfm = app(RealisationModuleService::class)->getCompletudePvEfmCentre($scope->filiereIds, $scope->groupeIds);

        return [
            'summary' => [
                'ua_total' => $couverture['ua_total'],
                'ua_affectees_pct' => $couverture['ua_affectees_pct'],
                'ua_realisation_pct' => $couverture['ua_realisation_pct'],
                'taux_activite_centre_pct' => $tauxActiviteCentre,
                'apprenants_en_travail' => $enTravail,
                'apprenants_hors_cadre' => $horsCadre,
                'apprenants_absents' => (int) ($engSummary['absents_count'] ?? 0),
                'attente_lc_n2_minutes' => $audit['attente_lc_n2_minutes'],
                'taux_rattrapage_pct' => $audit['taux_rattrapage_pct'],
                'taux_besoin_aide_pct' => $audit['taux_besoin_aide_pct'],
                'validations_formateurs_total' => $audit['validations_formateurs_total'],
                'pv_complet_count' => $pvEfm['complet_count'],
                'pv_incomplet_count' => $pvEfm['incomplet_count'],
            ],
            'couverture_modules' => $couverture['rows'],
            'audit_groupes' => $audit['rows'],
            'pv_modules' => $pvEfm['rows'],
        ];
    }

    public function hasActionsToDo(array $payload): bool
    {
        $s = $payload['summary'] ?? [];

        return ((int) ($s['pv_incomplet_count'] ?? 0)) > 0
            || ((int) ($s['apprenants_hors_cadre'] ?? 0)) > 0;
    }
}
