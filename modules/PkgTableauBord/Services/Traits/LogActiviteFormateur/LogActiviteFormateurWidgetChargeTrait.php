<?php

namespace Modules\PkgTableauBord\Services\Traits\LogActiviteFormateur;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\PkgCreationProjet\Models\Projet;
use Modules\PkgFormation\Models\Formateur;
use Modules\PkgRealisationProjets\Models\AffectationProjet;
use Modules\PkgTableauBord\Services\ParametrePedagogiqueService;

trait LogActiviteFormateurWidgetChargeTrait
{
    /**
     * Calcule le KPI IND-103 (Charge de préparation et suivi par session) sans fallback fictif.
     *
     * @param array<string, mixed> $scope
     * @return array<string, mixed>
     */
    public function getWidgetChargeLogistiqueKpi(array $scope = []): array
    {
        $detail = $this->getWidgetChargeLogistiqueDetail($scope, true);
        if (($detail['etat_donnee'] ?? '') !== 'DISPONIBLE') {
            return [
                'etat' => 'AUCUN_ENREGISTREMENT',
                'message_etat' => $detail['message_etat'] ?? __('Aucune session ou activité formateur sur ce périmètre.'),
                'data' => [],
            ];
        }

        return [
            'etat' => 'DISPONIBLE',
            'message_etat' => '',
            'data' => [
                'charge_moyenne_heures' => $detail['charge_moyenne_heures'],
                'charge_moyenne_formatee' => $detail['charge_moyenne_formatee'],
                'nombre_formateurs' => $detail['nombre_formateurs'],
                'plafond_cible' => $detail['plafond_cible'],
                'seuil_optimal' => $detail['seuil_optimal'],
                'seuil_alerte' => $detail['seuil_alerte'],
                'sample_size' => $detail['nombre_formateurs'],
            ],
        ];
    }

    /**
     * Analyse détaillée IND-103 (préchargée sans N+1, anonymisable pour le chercheur).
     *
     * @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public function getWidgetChargeLogistiqueDetail(array $filters = [], bool $isAnonymized = false): array
    {
        $projetsQuery = Projet::query();
        if (!empty($filters['projet_id'])) {
            $projetsQuery->where('id', (int) $filters['projet_id']);
        } elseif (!empty($filters['projet_ids'])) {
            $projetsQuery->whereIn('id', array_map('intval', $filters['projet_ids']));
        }
        if (!empty($filters['groupe_id'])) {
            $gid = (int) $filters['groupe_id'];
            $projetsQuery->whereHas('affectationProjets', fn ($q) => $q->where('groupe_id', $gid));
        } elseif (!empty($filters['groupe_ids'])) {
            $gids = array_map('intval', $filters['groupe_ids']);
            $projetsQuery->whereHas('affectationProjets', fn ($q) => $q->whereIn('groupe_id', $gids));
        } elseif (!empty($filters['filiere_id'])) {
            $fid = (int) $filters['filiere_id'];
            $projetsQuery->where(function ($q) use ($fid) {
                $q->where('filiere_id', $fid)
                    ->orWhereHas('affectationProjets.groupe', fn ($sub) => $sub->where('filiere_id', $fid));
            });
        }
        if (!empty($filters['formateur_id'])) {
            $projetsQuery->where('formateur_id', (int) $filters['formateur_id']);
        }

        $projetsScoped = $projetsQuery->whereNotNull('formateur_id')->get(['id', 'formateur_id', 'titre']);
        if ($projetsScoped->isEmpty()) {
            return [
                'etat_donnee' => 'AUCUN_ENREGISTREMENT',
                'message_etat' => __('Aucun projet rattaché à un formateur sur ce périmètre.'),
                'benchmark' => [],
                'nombre_formateurs' => 0,
            ];
        }

        $formateurIds = !empty($filters['formateur_id'])
            ? [(int) $filters['formateur_id']]
            : $projetsScoped->pluck('formateur_id')->filter()->unique()->values()->all();

        $formateurs = !empty($formateurIds)
            ? Formateur::query()->whereIn('id', $formateurIds)->orderBy('nom')->get()
            : collect();

        if ($formateurs->isEmpty()) {
            return [
                'etat_donnee' => 'AUCUN_ENREGISTREMENT',
                'message_etat' => __('Aucun formateur associé sur ce périmètre.'),
                'benchmark' => [],
                'nombre_formateurs' => 0,
            ];
        }

        $projetIds = $projetsScoped->pluck('id')->all();
        $counts = $this->preloadChargeCountsByProjet($projetIds);
        $logsByFormateur = !$isAnonymized && Schema::hasTable('log_activite_formateurs')
            ? DB::table('log_activite_formateurs')
                ->whereIn('formateur_id', $formateurs->pluck('id')->all())
                ->selectRaw('formateur_id, COUNT(*) as nb')
                ->groupBy('formateur_id')
                ->pluck('nb', 'formateur_id')
                ->all()
            : [];

        $param = app(ParametrePedagogiqueService::class);
        $benchmark = [];
        $totalHeures = 0.0;
        $rang = 0;

        foreach ($formateurs as $formateur) {
            $pIds = $projetsScoped->where('formateur_id', $formateur->id)->pluck('id')->values()->all();
            if (empty($pIds)) {
                continue;
            }
            $rang++;
            $kpi = $this->aggregateChargeForFormateur($pIds, $formateur, $rang, $isAnonymized, $counts, $logsByFormateur, $param);
            $totalHeures += $kpi['total_heures'];
            $benchmark[] = $kpi;
        }

        if (empty($benchmark)) {
            return [
                'etat_donnee' => 'AUCUN_ENREGISTREMENT',
                'message_etat' => __('Aucune activité de préparation mesurée sur ce périmètre.'),
                'benchmark' => [],
                'nombre_formateurs' => 0,
            ];
        }

        usort($benchmark, static fn ($a, $b) => $b['total_heures'] <=> $a['total_heures']);
        $nbFormateurs = count($benchmark);
        $moyHeures = round($totalHeures / $nbFormateurs, 2);
        $moyMinutes = ($totalHeures * 60.0) / $nbFormateurs;
        $nbSemaines = $this->resolveSessionWeeks($projetIds);

        return [
            'etat_donnee' => 'DISPONIBLE',
            'nombre_formateurs' => $nbFormateurs,
            'charge_moyenne_heures' => $moyHeures,
            'charge_moyenne_formatee' => ParametrePedagogiqueService::formatDureeMinutes($moyMinutes),
            'plafond_cible' => round($param->getPlafondChargeLogistiqueHeures(), 1),
            'seuil_optimal' => round($param->getSeuilChargeOptimalHeures(), 1),
            'seuil_alerte' => round($param->getSeuilChargeAlerteHeures(), 1),
            'nb_semaines' => $nbSemaines,
            'benchmark' => $benchmark,
        ];
    }

    /**
     * @param array<int, int> $projetIds
     * @return array<string, array<int, int>>
     */
    protected function preloadChargeCountsByProjet(array $projetIds): array
    {
        $mob = DB::table('mobilisation_uas')->whereIn('projet_id', $projetIds)->selectRaw('projet_id, COUNT(*) as nb')->groupBy('projet_id')->pluck('nb', 'projet_id')->all();
        $taches = DB::table('taches')->whereIn('projet_id', $projetIds)->selectRaw('projet_id, COUNT(*) as nb')->groupBy('projet_id')->pluck('nb', 'projet_id')->all();
        $affs = DB::table('affectation_projets')->whereIn('projet_id', $projetIds)->selectRaw('projet_id, COUNT(*) as nb')->groupBy('projet_id')->pluck('nb', 'projet_id')->all();

        $validations = DB::table('realisation_taches as rt')
            ->join('realisation_projets as rp', 'rp.id', '=', 'rt.realisation_projet_id')
            ->join('affectation_projets as ap', 'ap.id', '=', 'rp.affectation_projet_id')
            ->join('etat_realisation_taches as ert', 'ert.id', '=', 'rt.etat_realisation_tache_id')
            ->join('workflow_taches as wt', 'wt.id', '=', 'ert.workflow_tache_id')
            ->whereIn('ap.projet_id', $projetIds)
            ->where('wt.code', 'APPROVED')
            ->selectRaw('ap.projet_id, COUNT(DISTINCT rt.tache_id) as nb')
            ->groupBy('ap.projet_id')
            ->pluck('nb', 'ap.projet_id')
            ->all();

        $feedbacks = DB::table('revision_taches as rev')
            ->join('realisation_taches as rt', 'rt.id', '=', 'rev.realisation_tache_id')
            ->join('realisation_projets as rp', 'rp.id', '=', 'rt.realisation_projet_id')
            ->join('affectation_projets as ap', 'ap.id', '=', 'rp.affectation_projet_id')
            ->whereIn('ap.projet_id', $projetIds)
            ->whereNotNull('rev.message_formateur')
            ->where('rev.message_formateur', '!=', '')
            ->selectRaw('ap.projet_id, COUNT(DISTINCT rev.realisation_tache_id) as nb')
            ->groupBy('ap.projet_id')
            ->pluck('nb', 'ap.projet_id')
            ->all();

        return compact('mob', 'taches', 'affs', 'validations', 'feedbacks');
    }

    /**
     * @param array<int, int> $projetIds
     * @param array<string, array<int, int>> $counts
     * @param array<int, int> $logsByFormateur
     * @return array<string, mixed>
     */
    protected function aggregateChargeForFormateur(
        array $projetIds,
        Formateur $formateur,
        int $rang,
        bool $isAnonymized,
        array $counts,
        array $logsByFormateur,
        ParametrePedagogiqueService $param
    ): array {
        $nbSessions = count($projetIds);
        $nbMob = 0;
        $nbTaches = 0;
        $nbAff = 0;
        $nbValidations = 0;
        $nbFeedbacks = 0;

        foreach ($projetIds as $pid) {
            $nbMob += (int) ($counts['mob'][$pid] ?? 0);
            $nbTaches += (int) ($counts['taches'][$pid] ?? 0);
            $nbAff += (int) ($counts['affs'][$pid] ?? 0);
            $nbValidations += (int) ($counts['validations'][$pid] ?? 0);
            $nbFeedbacks += (int) ($counts['feedbacks'][$pid] ?? 0);
        }

        $minConception = ($nbSessions * $param->getTempsCreationProjetMinutes())
            + ($nbMob * $param->getTempsMobilisationUaMinutes())
            + ($nbTaches * $param->getTempsCreationTacheMinutes())
            + ($nbAff * $param->getTempsAffectationGroupeMinutes());
        $minSuivi = $nbTaches * $param->getTempsSuiviTacheMinutes();
        $minValidation = $nbValidations * $param->getTempsValidationTacheMinutes();
        $minFeedback = $nbFeedbacks * $param->getTempsFeedbackTacheMinutes();

        $moyMin = ($minConception + $minSuivi + $minValidation + $minFeedback) / max(1, $nbSessions);
        $heures = round($moyMin / 60.0, 2);

        $row = [
            'formateur_nom' => $isAnonymized
                ? __('Formateur #:num', ['num' => $rang])
                : trim(($formateur->prenom ?? '') . ' ' . ($formateur->nom ?? '')),
            'nb_sessions' => $nbSessions,
            'total_heures' => $heures,
            'total_heures_formate' => ParametrePedagogiqueService::formatDureeMinutes($moyMin),
            'conception_min' => round($minConception / max(1, $nbSessions), 1),
            'suivi_min' => round($minSuivi / max(1, $nbSessions), 1),
            'validation_min' => round($minValidation / max(1, $nbSessions), 1),
            'feedback_min' => round($minFeedback / max(1, $nbSessions), 1),
        ];

        if (!$isAnonymized) {
            $row['formateur_id'] = $formateur->id;
            $row['logs_telemetrie'] = (int) ($logsByFormateur[$formateur->id] ?? 0);
        }

        return $row;
    }

    /**
     * @param array<int, int> $projetIds
     */
    protected function resolveSessionWeeks(array $projetIds): int
    {
        $defaut = app(ParametrePedagogiqueService::class)->getDureeDefautSessionSemaines();
        if (empty($projetIds)) {
            return $defaut;
        }

        $durees = AffectationProjet::whereIn('projet_id', $projetIds)
            ->whereNotNull('date_debut')
            ->whereNotNull('date_fin')
            ->get(['date_debut', 'date_fin'])
            ->map(static fn ($a) => max(1, (int) round(max(1, Carbon::parse($a->date_debut)->diffInDays(Carbon::parse($a->date_fin))) / 7.0)))
            ->all();

        return !empty($durees) ? (int) max($durees) : $defaut;
    }
}
