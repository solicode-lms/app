<?php

namespace Modules\PkgRealisationProjets\Services\Traits\RealisationProjet;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Modules\PkgTableauBord\Services\ParametrePedagogiqueService;

trait RealisationProjetWidgetGatingTrait
{
    /**
     * Calcule le KPI IND-101 (Validation Prototype au 1er essai) sans fallback fictif.
     *
     * @param array<string, mixed> $scope
     * @return array<string, mixed>
     */
    public function getWidgetGatingKpi(array $scope = []): array
    {
        $sessionsOnly = $this->shouldRestrictGatingToSessions($scope);
        $affIds = $this->buildWidgetAffectationsQuery($scope, $sessionsOnly)
            ->pluck('id')
            ->all();

        if (empty($affIds)) {
            return [
                'etat' => 'AUCUN_ENREGISTREMENT',
                'message_etat' => __('Aucune affectation de session trouvée sur ce périmètre.'),
                'data' => [],
            ];
        }

        $realisations = DB::table('realisation_projets')
            ->whereIn('affectation_projet_id', $affIds)
            ->get([
                'id',
                'cache_est_valide_prototype_premier_essai',
                'cache_date_validation_prototype',
                'cache_nombre_tentatives_prototype',
            ]);

        if ($realisations->isEmpty()) {
            return [
                'etat' => 'AUCUN_ENREGISTREMENT',
                'message_etat' => __('Aucune réalisation de projet trouvée sur ce périmètre.'),
                'data' => [],
            ];
        }

        $unsettledRpIds = $realisations
            ->filter(static fn ($rp) => $rp->cache_est_valide_prototype_premier_essai === null)
            ->pluck('id')
            ->map(static fn ($id): int => (int) $id)
            ->all();
        $fallbackByRpId = $this->preloadGatingFallbackFromLiveCodings($unsettledRpIds);

        $totalEvalues = 0;
        $valides1er = 0;
        $validesRemediation = 0;
        $enRemediation = 0;
        $nonEvalues = 0;

        foreach ($realisations as $rp) {
            $resolved = $this->resolveGatingRowStatus($rp, $fallbackByRpId);
            if ($resolved['bucket'] === 'valide_1er') {
                $valides1er++;
                $totalEvalues++;
            } elseif ($resolved['bucket'] === 'valide_remediation') {
                $validesRemediation++;
                $totalEvalues++;
            } elseif ($resolved['bucket'] === 'en_remediation') {
                $enRemediation++;
                $totalEvalues++;
            } else {
                $nonEvalues++;
            }
        }

        if ($totalEvalues === 0) {
            return [
                'etat' => 'NON_CALCULABLE',
                'message_etat' => __('Aucune évaluation de prototype enregistrée sur ce périmètre.'),
                'data' => ['total_realisations' => $realisations->count()],
            ];
        }

        $taux = round(($valides1er / $totalEvalues) * 100, 1);
        $param = app(ParametrePedagogiqueService::class);
        $projetId = $scope['projet_id'] ?? null;

        return [
            'etat' => 'DISPONIBLE',
            'message_etat' => '',
            'data' => [
                'taux_gating_global' => $taux,
                'taux_gating_global_formate' => "{$taux}%",
                'valides_premier_essai' => $valides1er,
                'valides_remediation' => $validesRemediation,
                'en_remediation' => $enRemediation,
                'non_evalues' => $nonEvalues,
                'total_evalues' => $totalEvalues,
                'total_apprenants' => $realisations->count(),
                'seuil_excellence' => $param->getSeuilGatingExcellencePourcentage($projetId),
                'seuil_vigilance' => $param->getSeuilGatingVigilancePourcentage($projetId),
                'sample_size' => $totalEvalues,
            ],
        ];
    }

    /**
     * Analyse détaillée de validation du Prototype (anonymisable pour le rôle chercheur).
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
            ->with([
                'groupe.filiere',
                'projet.formateur',
                'realisationProjets.apprenant.user',
                'realisationProjets.realisationTaches.tache.phaseEvaluation',
            ])
            ->latest('date_debut')
            ->get();

        $unsettledRpIds = $affectations
            ->flatMap(static fn ($aff) => $aff->realisationProjets)
            ->filter(static fn ($rp) => $rp->cache_est_valide_prototype_premier_essai === null)
            ->pluck('id')
            ->map(static fn ($id): int => (int) $id)
            ->all();
        $fallbackByRpId = $this->preloadGatingFallbackFromLiveCodings($unsettledRpIds);

        $apprenants = [];
        $benchmarkSessions = [];
        $counts = [
            'total_apprenants' => 0,
            'total_evalues' => 0,
            'valides_1er' => 0,
            'valides_remediation' => 0,
            'en_remediation' => 0,
            'non_evalues' => 0,
        ];
        $globalIndex = 0;

        foreach ($affectations as $aff) {
            $sessionEvalues = 0;
            $sessionValides1er = 0;
            $sessionTotal = 0;

            foreach ($aff->realisationProjets as $rp) {
                $globalIndex++;
                $counts['total_apprenants']++;
                $sessionTotal++;

                $resolved = $this->resolveGatingRowStatus($rp, $fallbackByRpId);
                if ($resolved['bucket'] === 'valide_1er') {
                    $counts['valides_1er']++;
                    $counts['total_evalues']++;
                    $sessionValides1er++;
                    $sessionEvalues++;
                } elseif ($resolved['bucket'] === 'valide_remediation') {
                    $counts['valides_remediation']++;
                    $counts['total_evalues']++;
                    $sessionEvalues++;
                } elseif ($resolved['bucket'] === 'en_remediation') {
                    $counts['en_remediation']++;
                    $counts['total_evalues']++;
                    $sessionEvalues++;
                } else {
                    $counts['non_evalues']++;
                }

                $apprenant = $rp->apprenant;
                $prototypeTache = $rp->realisationTaches->first(
                    static fn ($rt) => optional($rt->tache?->phaseEvaluation)->code === 'N2'
                );

                $row = [
                    'identifiant_anonyme' => __('Apprenant #:num', ['num' => $globalIndex]),
                    'nom_complet' => $isAnonymized
                        ? __('Apprenant #:num', ['num' => $globalIndex])
                        : trim(($apprenant?->prenom ?? '') . ' ' . ($apprenant?->nom ?? __('Stagiaire'))),
                    'groupe_code' => $aff->groupe?->code ?? __('Groupe'),
                    'projet_titre' => $aff->projet?->titre ?? __('Projet'),
                    'prototype_titre' => $prototypeTache?->tache?->titre ?? __('Prototype Live Coding'),
                    'tentatives' => $resolved['tentatives'],
                    'statut_label' => $resolved['statut_label'],
                    'statut_tone' => $resolved['statut_tone'],
                    'acces_projet' => $resolved['acces_projet'],
                    'acces_tone' => $resolved['acces_tone'],
                    'date_validation' => $resolved['date_validation']
                        ? Carbon::parse($resolved['date_validation'])->format('d/m/Y H:i')
                        : '--',
                ];

                if (!$isAnonymized) {
                    $row['id'] = $apprenant?->id;
                    $row['matricule'] = $apprenant?->matricule ?? '-';
                }

                $apprenants[] = $row;
            }

            $tauxSession = $sessionEvalues > 0 ? round(($sessionValides1er / $sessionEvalues) * 100, 1) : null;
            $benchmarkSessions[] = [
                'affectation_id' => $aff->id,
                'groupe_code' => $aff->groupe?->code ?? __('Groupe'),
                'projet_titre' => $aff->projet?->titre ?? __('Projet'),
                'total_apprenants' => $sessionTotal,
                'total_evalues' => $sessionEvalues,
                'valides_1er' => $sessionValides1er,
                'taux_gating' => $tauxSession,
                'taux_gating_formate' => $tauxSession !== null ? "{$tauxSession}%" : '--',
            ];
        }

        $tauxGlobal = $counts['total_evalues'] > 0
            ? round(($counts['valides_1er'] / $counts['total_evalues']) * 100, 1)
            : null;

        return [
            'etat_donnee' => $counts['total_apprenants'] === 0 ? 'AUCUN_ENREGISTREMENT' : ($tauxGlobal === null ? 'NON_CALCULABLE' : 'DISPONIBLE'),
            'taux_gating' => $tauxGlobal,
            'taux_gating_formate' => $tauxGlobal !== null ? "{$tauxGlobal}%" : '--',
            'seuil_excellence' => $seuilExcellence,
            'seuil_vigilance' => $seuilVigilance,
            'counts' => $counts,
            'benchmark_sessions' => $benchmarkSessions,
            'apprenants' => $apprenants,
        ];
    }
}
