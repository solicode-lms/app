<?php

namespace Modules\PkgRealisationProjets\Services\Traits\RealisationProjet;

use Modules\PkgTableauBord\Services\ParametrePedagogiqueService;

trait RealisationProjetWidgetGatingTrait
{
    /**
     * Calcule le KPI IND-101 (Validation Prototype N2 au 1er essai) sans fallback fictif.
     *
     * @param array<string, mixed> $scope
     * @return array<string, mixed>
     */
    public function getWidgetGatingKpi(array $scope = []): array
    {
        $affIds = $this->buildWidgetAffectationsQuery($scope, empty($scope['projet_id']) && empty($scope['projet_ids']))
            ->pluck('id')
            ->all();

        if (empty($affIds)) {
            return [
                'etat' => 'AUCUN_ENREGISTREMENT',
                'message_etat' => __('Aucune affectation de session trouvée sur ce périmètre.'),
                'data' => [],
            ];
        }

        $stats = \Illuminate\Support\Facades\DB::table('realisation_projets')
            ->whereIn('affectation_projet_id', $affIds)
            ->selectRaw('COUNT(*) as total_realisations')
            ->selectRaw('SUM(CASE WHEN cache_est_valide_prototype_premier_essai IS NOT NULL THEN 1 ELSE 0 END) as total_evalues')
            ->selectRaw('SUM(CASE WHEN cache_est_valide_prototype_premier_essai = 1 THEN 1 ELSE 0 END) as valides_1er')
            ->selectRaw('SUM(CASE WHEN cache_est_valide_prototype_premier_essai = 0 AND cache_date_validation_prototype IS NULL THEN 1 ELSE 0 END) as en_remediation')
            ->first();

        $totalRealisations = (int) ($stats->total_realisations ?? 0);
        $totalEvalues = (int) ($stats->total_evalues ?? 0);
        $valides1er = (int) ($stats->valides_1er ?? 0);
        $enRemediation = (int) ($stats->en_remediation ?? 0);

        if ($totalRealisations === 0) {
            return [
                'etat' => 'AUCUN_ENREGISTREMENT',
                'message_etat' => __('Aucune réalisation de projet trouvée sur ce périmètre.'),
                'data' => [],
            ];
        }

        if ($totalEvalues === 0) {
            return [
                'etat' => 'NON_CALCULABLE',
                'message_etat' => __('Aucune évaluation de prototype (Gating N2) enregistrée sur ce périmètre.'),
                'data' => ['total_realisations' => $totalRealisations],
            ];
        }

        $taux = round(($valides1er / $totalEvalues) * 100, 1);
        $param = app(ParametrePedagogiqueService::class);
        $seuilExcellence = $param->getSeuilGatingExcellencePourcentage($scope['projet_id'] ?? null);

        return [
            'etat' => 'DISPONIBLE',
            'message_etat' => '',
            'data' => [
                'taux_gating_global' => $taux,
                'taux_gating_global_formate' => "{$taux}%",
                'valides_premier_essai' => $valides1er,
                'total_evalues' => $totalEvalues,
                'en_remediation' => $enRemediation,
                'seuil_excellence' => $seuilExcellence,
                'sample_size' => $totalEvalues,
            ],
        ];
    }

    /**
     * Analyse détaillée IND-101 (anonymisable pour le rôle chercheur).
     *
     * @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public function getWidgetGatingDetail(array $filters = [], bool $isAnonymized = false): array
    {
        $param = app(ParametrePedagogiqueService::class);
        $seuilExcellence = $param->getSeuilGatingExcellencePourcentage($filters['projet_id'] ?? null);
        $seuilVigilance = $param->getSeuilGatingVigilancePourcentage($filters['projet_id'] ?? null);

        $affectations = $this->buildWidgetAffectationsQuery($filters, ($filters['filter_type'] ?? 'sessions') === 'sessions')
            ->with([
                'groupe.filiere',
                'projet.formateur',
                'realisationProjets.apprenant.user',
                'realisationProjets.realisationTaches.tache.phaseEvaluation',
                'realisationProjets.realisationTaches.liveCodings',
            ])
            ->latest('date_debut')
            ->get();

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

        foreach ($affectations as $aff) {
            $sessionEvalues = 0;
            $sessionValides1er = 0;
            $sessionTotal = 0;

            foreach ($aff->realisationProjets as $idx => $rp) {
                $counts['total_apprenants']++;
                $sessionTotal++;
                $premierEssai = $rp->cache_est_valide_prototype_premier_essai === null
                    ? null
                    : (bool) $rp->cache_est_valide_prototype_premier_essai;
                $dateValidation = $rp->cache_date_validation_prototype;

                if ($premierEssai === true) {
                    $counts['valides_1er']++;
                    $counts['total_evalues']++;
                    $sessionValides1er++;
                    $sessionEvalues++;
                    $statutLabel = 'Validé (1er essai)';
                    $accesProjet = 'Débloqué (Niveau 3)';
                } elseif ($premierEssai === false && $dateValidation !== null) {
                    $counts['valides_remediation']++;
                    $counts['total_evalues']++;
                    $sessionEvalues++;
                    $statutLabel = 'Validé (2e essai)';
                    $accesProjet = 'Débloqué (Rattrapage)';
                } elseif ($premierEssai === false) {
                    $counts['en_remediation']++;
                    $counts['total_evalues']++;
                    $sessionEvalues++;
                    $statutLabel = 'En remédiation';
                    $accesProjet = 'Verrouillé';
                } else {
                    $counts['non_evalues']++;
                    $statutLabel = 'Non évalué';
                    $accesProjet = 'En attente soutenance';
                }

                $apprenant = $rp->apprenant;
                $prototypeTache = $rp->realisationTaches->first(fn ($rt) => optional($rt->tache?->phaseEvaluation)->code === 'N2');

                $apprenants[] = [
                    'id' => $apprenant?->id,
                    'nom_complet' => $isAnonymized
                        ? ('Apprenant #' . ($idx + 1))
                        : trim(($apprenant?->prenom ?? '') . ' ' . ($apprenant?->nom ?? 'Stagiaire')),
                    'matricule' => $isAnonymized ? null : ($apprenant?->matricule ?? '-'),
                    'groupe_code' => $aff->groupe?->code ?? 'Promo',
                    'prototype_titre' => $prototypeTache?->tache?->titre ?? 'Prototype Live Coding N2',
                    'tentatives' => (int) ($rp->cache_nombre_tentatives_prototype ?? 0),
                    'statut_label' => $statutLabel,
                    'acces_projet' => $accesProjet,
                    'date_validation' => $dateValidation ? \Carbon\Carbon::parse($dateValidation)->format('d/m/Y H:i') : '--',
                ];
            }

            $tauxSession = $sessionEvalues > 0 ? round(($sessionValides1er / $sessionEvalues) * 100, 1) : null;
            $benchmarkSessions[] = [
                'affectation_id' => $aff->id,
                'groupe_code' => $aff->groupe?->code ?? 'Groupe',
                'projet_titre' => $aff->projet?->titre ?? 'Projet',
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
