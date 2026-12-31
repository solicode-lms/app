<?php

namespace Modules\PkgRealisationProjets\Services\Traits\RealisationProjet;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Modules\PkgTableauBord\Services\ParametrePedagogiqueService;

trait RealisationProjetWidgetGatingTrait
{
    /**
     * Alias rétrocompatible vers `getWidgetGatingStats()`.
     *
     * @param array<string, mixed> $scope
     * @return array<string, mixed>
     */
    public function getWidgetGatingKpi(array $scope = []): array
    {
        return $this->getWidgetGatingStats($scope);
    }

    /**
     * Calcule la synthèse statistique `IND-101` (`GatingRechercheStatsProvider` / `CACHE_LONG_ASYNC`).
     * Lecture déterministe SQL sur `realisation_taches` (`N2`) + `apprenants.actif = 1`.
     *
     * @param array<string, mixed> $scope
     * @return array<string, mixed>
     */
    public function getWidgetGatingStats(array $scope = []): array
    {
        $affIds = $this->buildWidgetAffectationsQuery($scope, $this->shouldRestrictGatingToSessions($scope))
            ->pluck('id')
            ->all();

        if (empty($affIds)) {
            return ['etat' => 'AUCUN_ENREGISTREMENT', 'message_etat' => __('Aucune affectation de session trouvée sur ce périmètre.'), 'data' => []];
        }

        $realisations = DB::table('realisation_projets as rp')
            ->join('apprenants as a', 'a.id', '=', 'rp.apprenant_id')
            ->whereIn('rp.affectation_projet_id', $affIds)
            ->where('a.actif', true)
            ->get(['rp.id', 'rp.cache_est_valide_prototype_premier_essai', 'rp.cache_date_validation_prototype', 'rp.cache_nombre_tentatives_prototype']);

        if ($realisations->isEmpty()) {
            return ['etat' => 'AUCUN_ENREGISTREMENT', 'message_etat' => __('Aucune réalisation de projet trouvée sur ce périmètre.'), 'data' => []];
        }

        [$protoByRpId, $fallbackByRpId, $suiviByRpId] = $this->preloadGatingBatchMaps($realisations);
        $counts = $this->initGatingCounts();

        foreach ($realisations as $rp) {
            $rpId = (int) $rp->id;
            $resolved = $this->resolveGatingRowStatus($rp, $protoByRpId[$rpId] ?? null, $fallbackByRpId);
            $suivi = $suiviByRpId[$rpId] ?? ['status' => 'aucun'];
            $this->accumulateGatingCounts($counts, $resolved, $suivi['status']);
        }

        if ($counts['total_evalues'] === 0) {
            return ['etat' => 'NON_CALCULABLE', 'message_etat' => __('Aucune évaluation de prototype enregistrée sur ce périmètre.'), 'data' => ['total_realisations' => $counts['total_apprenants']]];
        }

        $taux = round(($counts['valides_1er'] / $counts['total_evalues']) * 100, 1);
        $tauxFinal = round((($counts['valides_1er'] + $counts['valides_rattrapage']) / $counts['total_evalues']) * 100, 1);
        $tauxCouverture = $counts['total_apprenants'] > 0 ? round(($counts['total_evalues'] / $counts['total_apprenants']) * 100, 1) : 0.0;
        $param = app(ParametrePedagogiqueService::class);
        $projetId = $scope['projet_id'] ?? null;

        return [
            'etat' => 'DISPONIBLE',
            'message_etat' => '',
            'data' => array_merge($counts, [
                'valides_premier_essai' => $counts['valides_1er'],
                'taux_gating_global' => $taux,
                'taux_gating_global_formate' => "{$taux}%",
                'taux_succes_final' => $tauxFinal,
                'taux_succes_final_formate' => "{$tauxFinal}%",
                'taux_couverture_evaluation' => $tauxCouverture,
                'seuil_excellence' => $param->getSeuilGatingExcellencePourcentage($projetId),
                'seuil_vigilance' => $param->getSeuilGatingVigilancePourcentage($projetId),
                'sample_size' => $counts['total_evalues'],
            ]),
        ];
    }

    /**
     * Analyse détaillée de validation du Prototype (SQL léger < 300 ms, anonymisable pour `chercheur`).
     *
     * @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public function getWidgetGatingDetail(array $filters = [], bool $isAnonymized = false): array
    {
        $param = app(ParametrePedagogiqueService::class);
        $projetId = $filters['projet_id'] ?? null;
        $seuilExcellence = $param->getSeuilGatingExcellencePourcentage($projetId);
        $seuilVigilance = $param->getSeuilGatingVigilancePourcentage($projetId);

        $affectations = $this->buildWidgetAffectationsQuery($filters, $this->shouldRestrictGatingToSessions($filters))
            ->setEagerLoads([])
            ->with(['groupe:id,code,nom,filiere_id', 'projet:id,titre'])
            ->latest('date_debut')
            ->get(['id', 'projet_id', 'groupe_id', 'date_debut']);

        $affIds = $affectations->pluck('id')->map(static fn ($id): int => (int) $id)->all();
        $rpRows = empty($affIds)
            ? collect()
            : DB::table('realisation_projets as rp')
                ->join('apprenants as a', 'a.id', '=', 'rp.apprenant_id')
                ->whereIn('rp.affectation_projet_id', $affIds)
                ->where('a.actif', true)
                ->orderBy('rp.id', 'asc')
                ->get([
                    'rp.id', 'rp.affectation_projet_id', 'rp.apprenant_id',
                    'rp.cache_est_valide_prototype_premier_essai', 'rp.cache_date_validation_prototype', 'rp.cache_nombre_tentatives_prototype',
                    'a.nom as apprenant_nom', 'a.prenom as apprenant_prenom', 'a.matricule as apprenant_matricule',
                ]);

        $rpByAffId = $rpRows->groupBy('affectation_projet_id');
        [$protoByRpId, $fallbackByRpId, $suiviByRpId] = $this->preloadGatingBatchMaps($rpRows);

        $apprenants = [];
        $benchmarkSessions = [];
        $counts = $this->initGatingCounts();
        $globalIndex = 0;

        foreach ($affectations as $aff) {
            $sessionCounts = $this->initGatingCounts();
            foreach (($rpByAffId->get($aff->id) ?? collect()) as $rp) {
                $globalIndex++;
                $rpId = (int) $rp->id;
                $protoRow = $protoByRpId[$rpId] ?? null;
                $resolved = $this->resolveGatingRowStatus($rp, $protoRow, $fallbackByRpId);
                $suivi = $suiviByRpId[$rpId] ?? ['status' => 'aucun', 'label' => '—', 'tone' => 'neutral'];

                $this->accumulateGatingCounts($counts, $resolved, $suivi['status']);
                $this->accumulateGatingCounts($sessionCounts, $resolved, $suivi['status']);

                $row = [
                    'identifiant_anonyme' => __('Apprenant #:num', ['num' => $globalIndex]),
                    'nom_complet' => $isAnonymized
                        ? __('Apprenant #:num', ['num' => $globalIndex])
                        : trim(($rp->apprenant_prenom ?? '') . ' ' . ($rp->apprenant_nom ?? __('Stagiaire'))),
                    'groupe_code' => $aff->groupe?->code ?? __('Groupe'),
                    'projet_titre' => $aff->projet?->titre ?? __('Projet'),
                    'prototype_titre' => $protoRow['prototype_titre'] ?? __('Prototype Live Coding'),
                    'bucket' => $resolved['bucket'],
                    'is_rattrapage' => (bool) ($resolved['is_rattrapage'] ?? false),
                    'note_en_attente' => (bool) ($resolved['note_en_attente'] ?? false),
                    'tentatives' => $resolved['tentatives'],
                    'statut_label' => $resolved['statut_label'],
                    'statut_tone' => $resolved['statut_tone'],
                    'acces_projet' => $resolved['acces_projet'],
                    'acces_tone' => $resolved['acces_tone'],
                    'suivi_status' => $suivi['status'],
                    'suivi_label' => $suivi['label'],
                    'suivi_tone' => $suivi['tone'],
                    'date_validation' => $resolved['date_validation'] ? Carbon::parse($resolved['date_validation'])->format('d/m/Y H:i') : '--',
                ];
                if (!$isAnonymized) {
                    $row['id'] = (int) $rp->apprenant_id;
                    $row['matricule'] = $rp->apprenant_matricule ?? '-';
                }
                $apprenants[] = $row;
            }

            $tauxSession = $sessionCounts['total_evalues'] > 0
                ? round(($sessionCounts['valides_1er'] / $sessionCounts['total_evalues']) * 100, 1)
                : null;
            $benchmarkSessions[] = [
                'affectation_id' => $aff->id,
                'groupe_code' => $aff->groupe?->code ?? __('Groupe'),
                'projet_titre' => $aff->projet?->titre ?? __('Projet'),
                'total_apprenants' => $sessionCounts['total_apprenants'],
                'total_evalues' => $sessionCounts['total_evalues'],
                'valides_1er' => $sessionCounts['valides_1er'],
                'alertes_rattrapage' => $sessionCounts['en_rattrapage'] + $sessionCounts['non_valides'],
                'taux_gating' => $tauxSession,
                'taux_gating_formate' => $tauxSession !== null ? "{$tauxSession}%" : '--',
            ];
        }

        usort($benchmarkSessions, static fn (array $a, array $b): int => ($a['taux_gating'] ?? 999) <=> ($b['taux_gating'] ?? 999));

        $tauxGlobal = $counts['total_evalues'] > 0 ? round(($counts['valides_1er'] / $counts['total_evalues']) * 100, 1) : null;
        $tauxFinal = $counts['total_evalues'] > 0 ? round((($counts['valides_1er'] + $counts['valides_rattrapage']) / $counts['total_evalues']) * 100, 1) : null;
        $tauxCouverture = $counts['total_apprenants'] > 0 ? round(($counts['total_evalues'] / $counts['total_apprenants']) * 100, 1) : 0.0;

        return [
            'etat_donnee' => $counts['total_apprenants'] === 0 ? 'AUCUN_ENREGISTREMENT' : ($tauxGlobal === null ? 'NON_CALCULABLE' : 'DISPONIBLE'),
            'taux_gating' => $tauxGlobal,
            'taux_gating_formate' => $tauxGlobal !== null ? "{$tauxGlobal}%" : '--',
            'taux_succes_final' => $tauxFinal,
            'taux_succes_final_formate' => $tauxFinal !== null ? "{$tauxFinal}%" : '--',
            'taux_couverture_evaluation' => $tauxCouverture,
            'seuil_excellence' => $seuilExcellence,
            'seuil_vigilance' => $seuilVigilance,
            'counts' => $counts,
            'benchmark_sessions' => $benchmarkSessions,
            'apprenants' => $apprenants,
        ];
    }

    /**
     * @param \Illuminate\Support\Collection<int, object> $rpRows
     * @return array{0: array<int, array<string, mixed>>, 1: array<int, array<string, mixed>>, 2: array<int, array<string, string>>}
     */
    protected function preloadGatingBatchMaps($rpRows): array
    {
        $rpIds = $rpRows->pluck('id')->map(static fn ($id): int => (int) $id)->all();
        $protoByRpId = $this->preloadPrototypeRowsByRpIds($rpIds);
        $unsettledRpIds = $rpRows
            ->filter(static fn ($rp) => empty($protoByRpId[(int) $rp->id]['wf_code']) && $rp->cache_est_valide_prototype_premier_essai === null)
            ->pluck('id')
            ->map(static fn ($id): int => (int) $id)
            ->all();

        return [
            $protoByRpId,
            $this->preloadGatingFallbackFromLiveCodings($unsettledRpIds),
            $this->preloadPrototypeSuiviAccompagnementByRpIds($rpIds),
        ];
    }

    /**
     * @return array<string, int>
     */
    protected function initGatingCounts(): array
    {
        return [
            'total_apprenants' => 0,
            'total_evalues' => 0,
            'valides_1er' => 0,
            'valides_rattrapage' => 0,
            'en_rattrapage' => 0,
            'non_valides' => 0,
            'non_evalues' => 0,
            'notes_en_attente' => 0,
            'suivis_a_accompagner' => 0,
            'suivis_accompagnes' => 0,
        ];
    }

    /**
     * @param array<string, int> $counts
     * @param array<string, mixed> $resolved
     */
    protected function accumulateGatingCounts(array &$counts, array $resolved, string $suiviStatus): void
    {
        $counts['total_apprenants']++;
        if (!empty($resolved['note_en_attente'])) {
            $counts['notes_en_attente']++;
        }
        if ($suiviStatus === 'a_accompagner') {
            $counts['suivis_a_accompagner']++;
        } elseif ($suiviStatus === 'accompagne') {
            $counts['suivis_accompagnes']++;
        }

        match ($resolved['bucket']) {
            'valide_1er' => [$counts['valides_1er']++, $counts['total_evalues']++],
            'valide_rattrapage' => [$counts['valides_rattrapage']++, $counts['total_evalues']++],
            'en_rattrapage' => [$counts['en_rattrapage']++, $counts['total_evalues']++],
            'non_valide' => [$counts['non_valides']++, $counts['total_evalues']++],
            default => $counts['non_evalues']++,
        };
    }
}
