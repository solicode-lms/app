<?php

namespace Modules\PkgTableauBord\Services\Traits\LogActiviteFormateur;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\PkgCreationProjet\Models\MobilisationUa;
use Modules\PkgCreationProjet\Models\Projet;
use Modules\PkgCreationTache\Models\Tache;
use Modules\PkgFormation\Models\Formateur;
use Modules\PkgRealisationProjets\Models\AffectationProjet;
use Modules\PkgRealisationTache\Models\RealisationTache;
use Modules\PkgRealisationTache\Models\RevisionTache;
use Modules\PkgTableauBord\Services\ParametrePedagogiqueService;

trait LogActiviteFormateurWidgetChargeTrait
{
    /**
     * Calcule le KPI IND-103 (Charge Logistique Hebdomadaire) sans fallback fictif.
     *
     * @param array<string, mixed> $scope
     * @return array<string, mixed>
     */
    public function getWidgetChargeLogistiqueKpi(array $scope = []): array
    {
        $detail = $this->getWidgetChargeLogistiqueDetail($scope, true);
        if (($detail['etat_donnee'] ?? '') === 'AUCUN_ENREGISTREMENT') {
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
     * Analyse détaillée IND-103 (actes par session + benchmark formateurs, anonymisable).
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

        $projetsScoped = $projetsQuery->get(['id', 'formateur_id', 'titre']);
        if ($projetsScoped->isEmpty()) {
            return [
                'etat_donnee' => 'AUCUN_ENREGISTREMENT',
                'message_etat' => __('Aucun projet trouvé pour mesurer la charge logistique sur ce périmètre.'),
                'benchmark' => [],
                'nombre_formateurs' => 0,
            ];
        }

        $formateurIds = $projetsScoped->pluck('formateur_id')->filter()->unique()->values()->all();
        if (!empty($filters['formateur_id'])) {
            $formateurIds = [(int) $filters['formateur_id']];
        }

        $formateurs = !empty($formateurIds)
            ? Formateur::query()->whereIn('id', $formateurIds)->orderBy('nom')->get()
            : Formateur::query()->orderBy('nom')->get();

        if ($formateurs->isEmpty()) {
            return [
                'etat_donnee' => 'AUCUN_ENREGISTREMENT',
                'message_etat' => __('Aucun formateur associé sur ce périmètre.'),
                'benchmark' => [],
                'nombre_formateurs' => 0,
            ];
        }

        $param = app(ParametrePedagogiqueService::class);
        $benchmark = [];
        $totalHeures = 0.0;

        foreach ($formateurs as $idx => $formateur) {
            $pIds = $projetsScoped->where('formateur_id', $formateur->id)->pluck('id')->values()->all();
            if (empty($pIds)) {
                continue;
            }
            $kpi = $this->computeChargeForProjets($pIds, $formateur, $idx + 1, $isAnonymized);
            $totalHeures += $kpi['total_heures'];
            $benchmark[] = $kpi;
        }

        if (empty($benchmark)) {
            return [
                'etat_donnee' => 'AUCUN_ENREGISTREMENT',
                'message_etat' => __('Aucune activité logistique formateur mesurée sur ce périmètre.'),
                'benchmark' => [],
                'nombre_formateurs' => 0,
            ];
        }

        usort($benchmark, fn ($a, $b) => $b['total_heures'] <=> $a['total_heures']);
        $nbFormateurs = count($benchmark);
        $moyHeures = round($totalHeures / $nbFormateurs, 1);
        $moyMinutes = ($totalHeures * 60.0) / $nbFormateurs;
        $nbSemaines = $this->resolveSessionWeeks($projetsScoped->pluck('id')->all());

        return [
            'etat_donnee' => 'DISPONIBLE',
            'nombre_formateurs' => $nbFormateurs,
            'charge_moyenne_heures' => $moyHeures,
            'charge_moyenne_formatee' => ParametrePedagogiqueService::formatDureeMinutes($moyMinutes),
            'plafond_cible' => round($nbSemaines * $param->getPlafondChargeLogistiqueHeures(), 1),
            'seuil_optimal' => round($nbSemaines * $param->getSeuilChargeOptimalHeures(), 1),
            'seuil_alerte' => round($nbSemaines * $param->getSeuilChargeAlerteHeures(), 1),
            'nb_semaines' => $nbSemaines,
            'benchmark' => $benchmark,
        ];
    }

    /**
     * @param array<int, int> $projetIds
     * @return array<string, mixed>
     */
    protected function computeChargeForProjets(array $projetIds, Formateur $formateur, int $rang, bool $isAnonymized): array
    {
        $param = app(ParametrePedagogiqueService::class);
        $nbSessions = count($projetIds);
        $nbMob = MobilisationUa::whereIn('projet_id', $projetIds)->count();
        $nbTaches = Tache::whereIn('projet_id', $projetIds)->count();
        $affIds = AffectationProjet::whereIn('projet_id', $projetIds)->pluck('id');
        $nbAff = $affIds->count();

        $minConception = ($nbSessions * $param->getTempsCreationProjetMinutes())
            + ($nbMob * $param->getTempsMobilisationUaMinutes())
            + ($nbTaches * $param->getTempsCreationTacheMinutes())
            + ($nbAff * $param->getTempsAffectationGroupeMinutes());

        $minSuivi = $nbTaches * $param->getTempsSuiviTacheMinutes();
        $nbValidations = DB::table('realisation_taches as rt')
            ->join('realisation_projets as rp', 'rp.id', '=', 'rt.realisation_projet_id')
            ->join('etat_realisation_taches as ert', 'ert.id', '=', 'rt.etat_realisation_tache_id')
            ->join('workflow_taches as wt', 'wt.id', '=', 'ert.workflow_tache_id')
            ->whereIn('rp.affectation_projet_id', $affIds)
            ->where('wt.code', 'APPROVED')
            ->distinct('rt.tache_id')
            ->count('rt.tache_id');
        $minValidation = $nbValidations * $param->getTempsValidationTacheMinutes();

        $nbFeedbacks = DB::table('revision_taches as rev')
            ->join('realisation_taches as rt', 'rt.id', '=', 'rev.realisation_tache_id')
            ->join('realisation_projets as rp', 'rp.id', '=', 'rt.realisation_projet_id')
            ->whereIn('rp.affectation_projet_id', $affIds)
            ->whereNotNull('rev.message_formateur')
            ->where('rev.message_formateur', '!=', '')
            ->distinct('rev.realisation_tache_id')
            ->count('rev.realisation_tache_id');
        $minFeedback = $nbFeedbacks * $param->getTempsFeedbackTacheMinutes();

        $moyMin = ($minConception + $minSuivi + $minValidation + $minFeedback) / max(1, $nbSessions);
        $heures = round($moyMin / 60.0, 1);

        $logsCount = Schema::hasTable('log_activite_formateurs')
            ? DB::table('log_activite_formateurs')->where('formateur_id', $formateur->id)->count()
            : 0;

        return [
            'formateur_id' => $formateur->id,
            'formateur_nom' => $isAnonymized
                ? ('Formateur #' . $rang)
                : trim(($formateur->prenom ?? '') . ' ' . ($formateur->nom ?? '')),
            'nb_sessions' => $nbSessions,
            'total_heures' => $heures,
            'total_heures_formate' => ParametrePedagogiqueService::formatDureeMinutes($moyMin),
            'conception_min' => round($minConception / max(1, $nbSessions), 1),
            'suivi_min' => round($minSuivi / max(1, $nbSessions), 1),
            'validation_min' => round($minValidation / max(1, $nbSessions), 1),
            'feedback_min' => round($minFeedback / max(1, $nbSessions), 1),
            'logs_telemetrie' => $logsCount,
        ];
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
            ->map(fn ($a) => max(1, (int) round(max(1, Carbon::parse($a->date_debut)->diffInDays(Carbon::parse($a->date_fin))) / 7.0)))
            ->all();

        return !empty($durees) ? (int) max($durees) : $defaut;
    }
}
