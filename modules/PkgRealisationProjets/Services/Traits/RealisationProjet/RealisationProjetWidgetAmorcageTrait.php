<?php

namespace Modules\PkgRealisationProjets\Services\Traits\RealisationProjet;

use Illuminate\Database\Eloquent\Builder;
use Modules\PkgRealisationProjets\Models\AffectationProjet;
use Modules\PkgTableauBord\Services\ParametrePedagogiqueService;

trait RealisationProjetWidgetAmorcageTrait
{
    /**
     * Construit la requête filtrée d'AffectationProjet pour les widgets de recherche.
     *
     * @param array<string, mixed> $scope
     */
    protected function buildWidgetAffectationsQuery(array $scope, bool $sessionsOnly = true): Builder
    {
        $query = AffectationProjet::query();

        if (!empty($scope['projet_id'])) {
            $query->where('projet_id', (int) $scope['projet_id']);
        } elseif (!empty($scope['projet_ids'])) {
            $query->whereIn('projet_id', array_map('intval', $scope['projet_ids']));
        } elseif ($sessionsOnly) {
            $query->whereHas('projet', fn (Builder $q) => $q->sessionsFormation());
        }

        if (!empty($scope['groupe_id'])) {
            $query->where('groupe_id', (int) $scope['groupe_id']);
        } elseif (!empty($scope['groupe_ids'])) {
            $query->whereIn('groupe_id', array_map('intval', $scope['groupe_ids']));
        } elseif (!empty($scope['filiere_id'])) {
            $filiereId = (int) $scope['filiere_id'];
            $query->whereHas('groupe', fn (Builder $q) => $q->where('filiere_id', $filiereId));
        }

        if (!empty($scope['formateur_id'])) {
            $formateurId = (int) $scope['formateur_id'];
            $query->whereHas('projet', fn (Builder $q) => $q->where('formateur_id', $formateurId));
        }

        return $query;
    }

    /**
     * Calcule le KPI IND-100 (Temps d'amorçage) sans aucun fallback fictif.
     *
     * @param array<string, mixed> $scope
     * @return array<string, mixed>
     */
    public function getWidgetAmorcageKpi(array $scope = []): array
    {
        $affectations = $this->buildWidgetAffectationsQuery($scope, empty($scope['projet_id']) && empty($scope['projet_ids']))
            ->select(['id', 'projet_id', 'date_debut', 'cache_date_lancement'])
            ->with(['realisationProjets:id,affectation_projet_id,cache_date_lancement,cache_date_premiere_soumission'])
            ->latest('date_debut')
            ->get();

        if ($affectations->isEmpty()) {
            return [
                'etat' => 'AUCUN_ENREGISTREMENT',
                'message_etat' => __('Aucune affectation de projet trouvée sur ce périmètre.'),
                'data' => [],
            ];
        }

        $param = app(ParametrePedagogiqueService::class);
        $seuilOptimal = $param->getSeuilAmorcageOptimalGroupeMinutes($scope['projet_id'] ?? null);
        $delaisPresents = [];
        $totalApprenants = 0;
        $nbAmorcesPresents = 0;
        $nbDemarrageAbsence = 0;

        foreach ($affectations as $aff) {
            $dateLancement = $aff->cache_date_lancement ?? $aff->date_debut;
            $dateFinSeance = $param->determinerFinSeanceLancement($dateLancement, $aff->projet_id ?? null);

            foreach ($aff->realisationProjets as $rp) {
                $totalApprenants++;
                $minutes = $this->calculerTempsAmorcageMinutes($rp);
                $dateEnCours = $this->resolveFirstInProgressDate($rp);

                if ($minutes === null) {
                    continue;
                }

                if ($dateEnCours && $dateEnCours->lte($dateFinSeance)) {
                    $delaisPresents[] = $minutes;
                    $nbAmorcesPresents++;
                } else {
                    $nbDemarrageAbsence++;
                }
            }
        }

        if ($totalApprenants === 0) {
            return [
                'etat' => 'AUCUN_ENREGISTREMENT',
                'message_etat' => __('Aucune réalisation apprenant enregistrée sur ce périmètre.'),
                'data' => [],
            ];
        }

        if (empty($delaisPresents)) {
            return [
                'etat' => 'NON_CALCULABLE',
                'message_etat' => __('Aucune première soumission en séance enregistrée pour calculer le délai moyen.'),
                'data' => [
                    'total_apprenants' => $totalApprenants,
                    'nb_amorces' => 0,
                ],
            ];
        }

        sort($delaisPresents);
        $countDelais = count($delaisPresents);
        $moyenne = (int) round(array_sum($delaisPresents) / $countDelais);
        $mediane = $countDelais % 2 === 1
            ? $delaisPresents[(int) floor($countDelais / 2)]
            : (int) round(($delaisPresents[$countDelais / 2 - 1] + $delaisPresents[$countDelais / 2]) / 2);

        $tauxAmorce = round((($nbAmorcesPresents + $nbDemarrageAbsence) / $totalApprenants) * 100, 1);

        return [
            'etat' => 'DISPONIBLE',
            'message_etat' => '',
            'data' => [
                'delai_moyen_minutes' => $moyenne,
                'delai_moyen_formate' => ParametrePedagogiqueService::formatDureeMinutes($moyenne),
                'delai_median_minutes' => $mediane,
                'delai_median_formate' => ParametrePedagogiqueService::formatDureeMinutes($mediane),
                'taux_amorce_pourcentage' => $tauxAmorce,
                'nb_amorces' => $nbAmorcesPresents,
                'nb_demarrage_avec_absence' => $nbDemarrageAbsence,
                'total_apprenants' => $totalApprenants,
                'seuil_optimal_minutes' => $seuilOptimal,
                'seuil_optimal_formate' => ParametrePedagogiqueService::formatDureeMinutes($seuilOptimal),
                'dans_sla' => $moyenne <= $seuilOptimal,
                'sample_size' => $totalApprenants,
            ],
        ];
    }

    /**
     * Analyse détaillée IND-100 (anonymisable pour le rôle chercheur).
     *
     * @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public function getWidgetAmorcageDetail(array $filters = [], bool $isAnonymized = false): array
    {
        $param = app(ParametrePedagogiqueService::class);
        $seuilOptimal = $param->getSeuilAmorcageOptimalGroupeMinutes($filters['projet_id'] ?? null);
        $affectations = $this->buildWidgetAffectationsQuery($filters, ($filters['filter_type'] ?? 'sessions') === 'sessions')
            ->with([
                'groupe.filiere',
                'projet.formateur',
                'realisationProjets.apprenant.user',
                'realisationProjets.realisationTaches.tache',
                'realisationProjets.realisationTaches.etatRealisationTache.workflowTache',
            ])
            ->latest('date_debut')
            ->get();

        $apprenants = [];
        $delaisPresents = [];
        $benchmarkSessions = [];
        $tranches = ['eclair' => 0, 'optimal' => 0, 'tardif' => 0, 'absence' => 0, 'critique' => 0];

        foreach ($affectations as $aff) {
            $delaisSession = [];
            $totalSession = 0;
            $nbPresentsSession = 0;
            $nbAbsenceSession = 0;
            $dateLancement = $aff->cache_date_lancement ?? $aff->date_debut;
            $dateFinSeance = $param->determinerFinSeanceLancement($dateLancement, $aff->projet_id ?? null);

            foreach ($aff->realisationProjets as $idx => $rp) {
                $apprenant = $rp->apprenant;
                if (!$apprenant) {
                    continue;
                }
                $totalSession++;
                $minutes = $this->calculerTempsAmorcageMinutes($rp);
                $dateEnCours = $this->resolveFirstInProgressDate($rp);

                if ($minutes !== null && $dateEnCours && $dateEnCours->lte($dateFinSeance)) {
                    $delaisPresents[] = $minutes;
                    $delaisSession[] = $minutes;
                    $nbPresentsSession++;
                    if ($minutes < 60) {
                        $tranches['eclair']++;
                        $statutLabel = 'Démarrage éclair';
                    } elseif ($minutes <= $seuilOptimal) {
                        $tranches['optimal']++;
                        $statutLabel = 'Dans les temps';
                    } else {
                        $tranches['tardif']++;
                        $statutLabel = 'Démarrage tardif';
                    }
                } elseif ($minutes !== null) {
                    $tranches['absence']++;
                    $nbAbsenceSession++;
                    $statutLabel = 'Démarrage avec absence';
                } else {
                    $tranches['critique']++;
                    $statutLabel = 'Non amorcé';
                }

                $apprenants[] = [
                    'id' => $apprenant->id,
                    'identifiant_anonyme' => 'Apprenant #' . ($idx + 1),
                    'nom_complet' => $isAnonymized ? ('Apprenant #' . ($idx + 1)) : trim(($apprenant->prenom ?? '') . ' ' . ($apprenant->nom ?? '')),
                    'matricule' => $isAnonymized ? null : ($apprenant->matricule ?? '-'),
                    'groupe_code' => $aff->groupe->code ?? 'Groupe',
                    'projet_titre' => $aff->projet->titre ?? 'Projet',
                    'delai_minutes' => $minutes,
                    'delai_formate' => $minutes !== null ? ParametrePedagogiqueService::formatDureeMinutes($minutes) : '--',
                    'statut_label' => $statutLabel,
                ];
            }

            $moySession = !empty($delaisSession) ? (int) round(array_sum($delaisSession) / count($delaisSession)) : null;
            $benchmarkSessions[] = [
                'affectation_id' => $aff->id,
                'groupe_code' => $aff->groupe->code ?? 'Groupe',
                'projet_titre' => $aff->projet->titre ?? 'Projet',
                'total_apprenants' => $totalSession,
                'nb_amorces' => $nbPresentsSession,
                'nb_absences' => $nbAbsenceSession,
                'taux_presence' => $totalSession > 0 ? round(($nbPresentsSession / $totalSession) * 100, 1) : 0.0,
                'delai_moyen_minutes' => $moySession,
                'delai_moyen_formate' => $moySession !== null ? ParametrePedagogiqueService::formatDureeMinutes($moySession) : '--',
            ];
        }

        $totalApprenants = count($apprenants);
        $moyenne = !empty($delaisPresents) ? (int) round(array_sum($delaisPresents) / count($delaisPresents)) : null;
        sort($delaisPresents);
        $countD = count($delaisPresents);
        $mediane = $countD > 0
            ? ($countD % 2 === 1 ? $delaisPresents[(int) floor($countD / 2)] : (int) round(($delaisPresents[$countD / 2 - 1] + $delaisPresents[$countD / 2]) / 2))
            : null;
        $nbAmorces = $tranches['eclair'] + $tranches['optimal'] + $tranches['tardif'];

        return [
            'etat_donnee' => $totalApprenants === 0 ? 'AUCUN_ENREGISTREMENT' : ($moyenne === null ? 'NON_CALCULABLE' : 'DISPONIBLE'),
            'delai_moyen_minutes' => $moyenne,
            'delai_moyen_formate' => $moyenne !== null ? ParametrePedagogiqueService::formatDureeMinutes($moyenne) : '--',
            'delai_median_formate' => $mediane !== null ? ParametrePedagogiqueService::formatDureeMinutes($mediane) : '--',
            'seuil_optimal_minutes' => $seuilOptimal,
            'seuil_optimal_formate' => ParametrePedagogiqueService::formatDureeMinutes($seuilOptimal),
            'total_apprenants' => $totalApprenants,
            'nb_amorces' => $nbAmorces,
            'taux_presence' => $totalApprenants > 0 ? round(($nbAmorces / $totalApprenants) * 100, 1) : 0.0,
            'tranches' => $tranches,
            'benchmark_sessions' => $benchmarkSessions,
            'apprenants' => $apprenants,
        ];
    }

    protected function resolveFirstInProgressDate($rp): ?\Carbon\Carbon
    {
        if (!empty($rp->cache_date_premiere_soumission)) {
            return \Carbon\Carbon::parse($rp->cache_date_premiere_soumission);
        }

        if ($rp->relationLoaded('realisationTaches')) {
            $first = $rp->realisationTaches
                ->filter(fn ($rt) => optional($rt->etatRealisationTache?->workflowTache)->code !== 'TODO')
                ->sortBy('updated_at')
                ->first();

            return $first?->updated_at ? \Carbon\Carbon::parse($first->updated_at) : null;
        }

        $firstDate = \Illuminate\Support\Facades\DB::table('realisation_taches as rt')
            ->join('etat_realisation_taches as ert', 'ert.id', '=', 'rt.etat_realisation_tache_id')
            ->join('workflow_taches as wt', 'wt.id', '=', 'ert.workflow_tache_id')
            ->where('rt.realisation_projet_id', $rp->id)
            ->where('wt.code', '!=', 'TODO')
            ->orderBy('rt.updated_at')
            ->value('rt.updated_at');

        return $firstDate ? \Carbon\Carbon::parse($firstDate) : null;
    }
}
