<?php

namespace Modules\PkgRealisationTache\Services\Traits\RealisationTache;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Modules\PkgRealisationProjets\Models\AffectationProjet;
use Modules\PkgTableauBord\Services\ParametrePedagogiqueService;

trait RealisationTacheWidgetRevisionTrait
{
    /**
     * Construit la requête d'affectations filtrée par le scope du tableau de bord.
     *
     * @param array<string, mixed> $scope
     */
    protected function buildWidgetTacheAffectationsQuery(array $scope, bool $sessionsOnly = true): Builder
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
     * Alignement cohérent de sessionsOnly entre KPI carte et vue détail.
     *
     * @param array<string, mixed> $scope
     */
    protected function shouldRestrictTacheScopeToSessions(array $scope): bool
    {
        if (!empty($scope['projet_id']) || !empty($scope['projet_ids'])) {
            return false;
        }

        return ($scope['filter_type'] ?? 'sessions') === 'sessions';
    }

    /**
     * Calcule le KPI IND-102 (Fréquence des révisions & réussite au 1er essai) sans fallback fictif.
     *
     * @param array<string, mixed> $scope
     * @return array<string, mixed>
     */
    public function getWidgetRevisionKpi(array $scope = []): array
    {
        $affIds = $this->buildWidgetTacheAffectationsQuery(
            $scope,
            $this->shouldRestrictTacheScopeToSessions($scope)
        )->pluck('id')->all();

        if (empty($affIds)) {
            return [
                'etat' => 'AUCUN_ENREGISTREMENT',
                'message_etat' => __('Aucune affectation trouvée sur ce périmètre.'),
                'data' => [],
            ];
        }

        $stats = DB::table('realisation_taches as rt')
            ->join('realisation_projets as rp', 'rp.id', '=', 'rt.realisation_projet_id')
            ->whereIn('rp.affectation_projet_id', $affIds)
            ->selectRaw('COUNT(*) as total_taches')
            ->selectRaw('COALESCE(SUM(COALESCE(rt.cache_nombre_revisions, 0)), 0) as total_revisions')
            ->selectRaw('SUM(CASE WHEN COALESCE(rt.cache_nombre_revisions, 0) = 0 THEN 1 ELSE 0 END) as premier_jet')
            ->first();

        $totalTaches = (int) ($stats->total_taches ?? 0);
        $totalRevisions = (int) ($stats->total_revisions ?? 0);
        $tachesPremierJet = (int) ($stats->premier_jet ?? 0);

        if ($totalTaches === 0) {
            return [
                'etat' => 'AUCUN_ENREGISTREMENT',
                'message_etat' => __('Aucune tâche réalisée enregistrée sur ce périmètre.'),
                'data' => [],
            ];
        }

        $frequence = round($totalRevisions / $totalTaches, 2);
        $tauxPremierJet = round(($tachesPremierJet / $totalTaches) * 100, 1);
        $param = app(ParametrePedagogiqueService::class);
        $seuilOptimal = $param->getSeuilRevisionOptimal($scope['projet_id'] ?? null);
        $seuilAlerte = $param->getSeuilRevisionAlerte($scope['projet_id'] ?? null);

        return [
            'etat' => 'DISPONIBLE',
            'message_etat' => '',
            'data' => [
                'frequence_globale' => $frequence,
                'frequence_globale_formatee' => "{$frequence} / tâche",
                'taux_premier_jet' => $tauxPremierJet,
                'taux_premier_jet_formate' => "{$tauxPremierJet}%",
                'total_taches' => $totalTaches,
                'total_revisions' => $totalRevisions,
                'seuil_optimal' => $seuilOptimal,
                'seuil_alerte' => $seuilAlerte,
                'sample_size' => $totalTaches,
            ],
        ];
    }

    /**
     * Analyse détaillée IND-102 (anonymisable pour le rôle chercheur).
     *
     * @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public function getWidgetRevisionDetail(array $filters = [], bool $isAnonymized = false): array
    {
        $param = app(ParametrePedagogiqueService::class);
        $seuilOptimal = $param->getSeuilRevisionOptimal($filters['projet_id'] ?? null);
        $seuilAlerte = $param->getSeuilRevisionAlerte($filters['projet_id'] ?? null);

        $affectations = $this->buildWidgetTacheAffectationsQuery($filters, $this->shouldRestrictTacheScopeToSessions($filters))
            ->with([
                'groupe.filiere',
                'projet.formateur',
                'realisationProjets.apprenant',
                'realisationProjets.realisationTaches.tache',
            ])
            ->latest('date_debut')
            ->get();

        $totalTaches = 0;
        $totalRevisions = 0;
        $tachesPremierJet = 0;
        $tranches = ['premier_jet' => 0, 'une_reprise' => 0, 'deux_trois' => 0, 'quatre_plus' => 0];
        $tachesPareto = [];
        $apprenants = [];
        $benchmarkSessions = [];
        $globalIndex = 0;

        foreach ($affectations as $aff) {
            $tachesSession = 0;
            $rejetsSession = 0;
            $premierJetSession = 0;

            foreach ($aff->realisationProjets as $rp) {
                $globalIndex++;
                $tachesAppr = 0;
                $rejetsAppr = 0;
                $premierJetAppr = 0;

                foreach ($rp->realisationTaches as $rt) {
                    $nb = (int) ($rt->cache_nombre_revisions ?? 0);
                    $totalTaches++;
                    $tachesSession++;
                    $tachesAppr++;
                    $totalRevisions += $nb;
                    $rejetsSession += $nb;
                    $rejetsAppr += $nb;

                    if ($nb === 0) {
                        $tachesPremierJet++;
                        $premierJetSession++;
                        $premierJetAppr++;
                        $tranches['premier_jet']++;
                    } elseif ($nb === 1) {
                        $tranches['une_reprise']++;
                    } elseif ($nb <= 3) {
                        $tranches['deux_trois']++;
                    } else {
                        $tranches['quatre_plus']++;
                    }

                    $tId = $rt->tache_id;
                    if (!isset($tachesPareto[$tId])) {
                        $tachesPareto[$tId] = [
                            'tache_id' => $tId,
                            'titre' => $rt->tache?->titre ?? __('Tâche #:num', ['num' => $tId]),
                            'total_rejets' => 0,
                            'total_evaluations' => 0,
                        ];
                    }
                    $tachesPareto[$tId]['total_rejets'] += $nb;
                    $tachesPareto[$tId]['total_evaluations']++;
                }

                $appr = $rp->apprenant;
                $freqAppr = $tachesAppr > 0 ? round($rejetsAppr / $tachesAppr, 2) : null;
                $apprenants[] = [
                    'nom_complet' => $isAnonymized
                        ? __('Apprenant #:num', ['num' => $globalIndex])
                        : trim(($appr?->prenom ?? '') . ' ' . ($appr?->nom ?? __('Apprenant'))),
                    'groupe_code' => $aff->groupe?->code ?? __('Groupe'),
                    'total_taches' => $tachesAppr,
                    'total_revisions' => $rejetsAppr,
                    'frequence' => $freqAppr,
                    'taux_premier_jet' => $tachesAppr > 0 ? round(($premierJetAppr / $tachesAppr) * 100, 1) : null,
                ];
            }

            $freqSession = $tachesSession > 0 ? round($rejetsSession / $tachesSession, 2) : null;
            $benchmarkSessions[] = [
                'affectation_id' => $aff->id,
                'groupe_code' => $aff->groupe?->code ?? __('Groupe'),
                'projet_titre' => $aff->projet?->titre ?? __('Projet'),
                'total_taches' => $tachesSession,
                'frequence' => $freqSession,
                'frequence_formatee' => $freqSession !== null ? "{$freqSession} / tâche" : '--',
                'taux_premier_jet' => $tachesSession > 0 ? round(($premierJetSession / $tachesSession) * 100, 1) : null,
            ];
        }

        usort($tachesPareto, static fn ($a, $b) => $b['total_rejets'] <=> $a['total_rejets']);
        $frequence = $totalTaches > 0 ? round($totalRevisions / $totalTaches, 2) : null;
        $tauxPremierJet = $totalTaches > 0 ? round(($tachesPremierJet / $totalTaches) * 100, 1) : null;

        return [
            'etat_donnee' => $totalTaches === 0 ? 'AUCUN_ENREGISTREMENT' : 'DISPONIBLE',
            'frequence_globale' => $frequence,
            'frequence_globale_formatee' => $frequence !== null ? "{$frequence} / tâche" : '--',
            'taux_premier_jet' => $tauxPremierJet,
            'taux_premier_jet_formate' => $tauxPremierJet !== null ? "{$tauxPremierJet}%" : '--',
            'total_taches' => $totalTaches,
            'total_revisions' => $totalRevisions,
            'seuil_optimal' => $seuilOptimal,
            'seuil_alerte' => $seuilAlerte,
            'tranches' => $tranches,
            'taches_pareto' => array_slice($tachesPareto, 0, 10),
            'benchmark_sessions' => $benchmarkSessions,
            'apprenants' => $apprenants,
        ];
    }
}
