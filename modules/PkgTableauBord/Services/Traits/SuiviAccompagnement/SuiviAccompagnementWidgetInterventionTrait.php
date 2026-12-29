<?php

namespace Modules\PkgTableauBord\Services\Traits\SuiviAccompagnement;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\PkgRealisationProjets\Models\AffectationProjet;
use Modules\PkgRealisationProjets\Models\RealisationProjet;
use Modules\PkgRealisationTache\Models\RealisationTache;
use Modules\PkgTableauBord\Services\ParametrePedagogiqueService;

trait SuiviAccompagnementWidgetInterventionTrait
{
    /**
     * Calcule le KPI IND-105 (Autonomie initiale et résolution des remédiations) sans fallback fictif.
     *
     * @param array<string, mixed> $scope
     * @return array<string, mixed>
     */
    public function getWidgetInterventionKpi(array $scope = []): array
    {
        $detail = $this->getWidgetInterventionDetail($scope, true);
        if (($detail['etat_donnee'] ?? '') !== 'DISPONIBLE') {
            return [
                'etat' => $detail['etat_donnee'] ?? 'AUCUN_ENREGISTREMENT',
                'message_etat' => $detail['message_etat'] ?? __('Aucune donnée d\'accompagnement sur ce périmètre.'),
                'data' => [],
            ];
        }

        return [
            'etat' => 'DISPONIBLE',
            'message_etat' => '',
            'data' => [
                'taux_intervention_global' => $detail['taux_autonomie'],
                'taux_intervention_formate' => $detail['taux_autonomie_formate'],
                'taux_resolution' => $detail['taux_resolution'],
                'taux_resolution_formate' => $detail['taux_resolution_formate'],
                'seuil_excellence' => $detail['seuil_excellence'],
                'total_bloques' => $detail['total_bloques'],
                'total_remedies' => $detail['total_remedies'],
                'total_resolus' => $detail['total_resolus'],
                'total_apprenants' => $detail['total_apprenants'],
                'sample_size' => $detail['total_apprenants'],
            ],
        ];
    }

    /**
     * Analyse détaillée IND-105 (préchargée sans N+1, identifiants anonymes stables par apprenant).
     *
     * @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public function getWidgetInterventionDetail(array $filters = [], bool $isAnonymized = false): array
    {
        $query = AffectationProjet::query()->with(['groupe', 'projet']);

        if (!empty($filters['formateur_id'])) {
            $formateurId = (int) $filters['formateur_id'];
            $query->whereHas('projet', fn (Builder $q) => $q->where('formateur_id', $formateurId));
        }
        if (!empty($filters['affectation_id'])) {
            $query->where('id', (int) $filters['affectation_id']);
        }
        if (!empty($filters['projet_id'])) {
            $query->where('projet_id', (int) $filters['projet_id']);
        } elseif (!empty($filters['projet_ids'])) {
            $query->whereIn('projet_id', array_map('intval', $filters['projet_ids']));
        }
        if (!empty($filters['groupe_id'])) {
            $query->where('groupe_id', (int) $filters['groupe_id']);
        } elseif (!empty($filters['groupe_ids'])) {
            $query->whereIn('groupe_id', array_map('intval', $filters['groupe_ids']));
        } elseif (!empty($filters['filiere_id'])) {
            $fid = (int) $filters['filiere_id'];
            $query->whereHas('groupe', fn (Builder $q) => $q->where('filiere_id', $fid));
        }

        $affectations = $query->latest('date_debut')->get();
        if ($affectations->isEmpty()) {
            return [
                'etat_donnee' => 'AUCUN_ENREGISTREMENT',
                'message_etat' => __('Aucune affectation trouvée sur ce périmètre.'),
                'benchmark' => [],
                'remediations_list' => [],
            ];
        }

        $affIds = $affectations->pluck('id')->all();
        $rpCountByAff = RealisationProjet::query()
            ->whereIn('affectation_projet_id', $affIds)
            ->selectRaw('affectation_projet_id, COUNT(*) as nb')
            ->groupBy('affectation_projet_id')
            ->pluck('nb', 'affectation_projet_id')
            ->all();

        $totalApprenants = (int) array_sum($rpCountByAff);
        if ($totalApprenants === 0) {
            return [
                'etat_donnee' => 'AUCUN_ENREGISTREMENT',
                'message_etat' => __('Aucune réalisation d\'apprenant trouvée sur ce périmètre.'),
                'benchmark' => [],
                'remediations_list' => [],
            ];
        }

        $suiviTable = Schema::hasTable('suivi_accompagnements')
            ? 'suivi_accompagnements'
            : (Schema::hasTable('remediations') ? 'remediations' : null);

        $totalBloques = RealisationTache::query()
            ->whereHas('realisationProjet', fn ($q) => $q->whereIn('affectation_projet_id', $affIds))
            ->whereHas('etatRealisationTache.workflowTache', fn ($q) => $q->whereIn('code', ['BESOIN_AIDE', 'EN_REMEDIATION']))
            ->count();

        $hasEstTraite = $suiviTable && Schema::hasColumn($suiviTable, 'est_traite');
        $hasTraiteLe = $suiviTable && Schema::hasColumn($suiviTable, 'traite_le');
        $hasConstat = $suiviTable && Schema::hasColumn($suiviTable, 'constat_accompagnement');

        $remediations = $suiviTable
            ? DB::table($suiviTable . ' as rem')
                ->join('realisation_taches as rt', 'rt.id', '=', 'rem.realisation_tache_id')
                ->join('realisation_projets as rp', 'rp.id', '=', 'rt.realisation_projet_id')
                ->join('apprenants as a', 'a.id', '=', 'rp.apprenant_id')
                ->join('taches as t', 't.id', '=', 'rt.tache_id')
                ->whereIn('rp.affectation_projet_id', $affIds)
                ->select([
                    'rem.id',
                    'rem.type_remediation',
                    'rem.diagnostic',
                    $hasConstat ? 'rem.constat_accompagnement' : DB::raw('NULL as constat_accompagnement'),
                    $hasEstTraite ? 'rem.est_traite as est_traite_flag' : 'rem.est_resolu as est_traite_flag',
                    $hasTraiteLe ? 'rem.traite_le' : DB::raw('NULL as traite_le'),
                    'rem.created_at',
                    'rp.apprenant_id',
                    'rp.affectation_projet_id',
                    'a.nom',
                    'a.prenom',
                    't.titre as tache_titre',
                ])
                ->orderByDesc('rem.created_at')
                ->get()
            : collect();

        $apprenantsRemediesIds = $remediations->pluck('apprenant_id')->unique()->all();
        $totalRemedies = count($apprenantsRemediesIds);
        $totalAutonomes = max(0, $totalApprenants - $totalRemedies);
        $totalResolus = $remediations->where('est_traite_flag', 1)->pluck('apprenant_id')->unique()->count();

        $tauxAutonomie = round(($totalAutonomes / $totalApprenants) * 100, 1);
        $tauxResolution = $totalRemedies > 0 ? round(($totalResolus / $totalRemedies) * 100, 1) : null;

        $anonIndexByApprId = [];
        $nextAnonIndex = 0;
        $remediationsList = $remediations->values()->map(static function ($rem) use ($isAnonymized, &$anonIndexByApprId, &$nextAnonIndex): array {
            $apprId = (int) $rem->apprenant_id;
            if (!isset($anonIndexByApprId[$apprId])) {
                $nextAnonIndex++;
                $anonIndexByApprId[$apprId] = $nextAnonIndex;
            }

            $item = [
                'apprenant_nom' => $isAnonymized
                    ? __('Apprenant #:num', ['num' => $anonIndexByApprId[$apprId]])
                    : trim(($rem->prenom ?? '') . ' ' . ($rem->nom ?? __('Apprenant'))),
                'tache_titre' => $rem->tache_titre,
                'type_remediation' => $rem->type_remediation,
                'diagnostic' => $rem->constat_accompagnement ?: $rem->diagnostic,
                'est_resolu' => (bool) $rem->est_traite_flag,
                'est_traite' => (bool) $rem->est_traite_flag,
                'traite_le' => $rem->traite_le,
                'traite_le_label' => $rem->traite_le ? Carbon::parse($rem->traite_le)->format('d/m H:i') : null,
            ];

            if (!$isAnonymized) {
                $item['id'] = $rem->id;
            }

            return $item;
        })->all();

        $remediationsByAff = $remediations->groupBy('affectation_projet_id');
        $benchmark = [];
        foreach ($affectations as $aff) {
            $rpCount = (int) ($rpCountByAff[$aff->id] ?? 0);
            if ($rpCount === 0) {
                continue;
            }
            $remCount = $remediationsByAff->get($aff->id, collect())->pluck('apprenant_id')->unique()->count();
            $autonomeAff = max(0, $rpCount - $remCount);
            $txAff = round(($autonomeAff / $rpCount) * 100, 1);

            $benchmark[] = [
                'affectation_id' => $aff->id,
                'groupe_code' => $aff->groupe?->code ?? __('Groupe'),
                'projet_titre' => $aff->projet?->titre ?? __('Session'),
                'total_apprenants' => $rpCount,
                'total_remedies' => $remCount,
                'taux_autonomie' => $txAff,
                'taux_autonomie_formate' => "{$txAff}%",
            ];
        }

        $param = app(ParametrePedagogiqueService::class);
        $projetId = $filters['projet_id'] ?? null;

        return [
            'etat_donnee' => 'DISPONIBLE',
            'seuil_minutes' => $param->getSeuilBlocagePostLiveCodingMinutes($projetId),
            'seuil_excellence' => (float) $param->get('remediation_seuil_prise_en_charge_excellence', 85.0, $projetId),
            'taux_autonomie' => $tauxAutonomie,
            'taux_autonomie_formate' => "{$tauxAutonomie}%",
            'taux_resolution' => $tauxResolution,
            'taux_resolution_formate' => $tauxResolution !== null ? "{$tauxResolution}%" : '--',
            'total_apprenants' => $totalApprenants,
            'total_autonomes' => $totalAutonomes,
            'total_bloques' => $totalBloques,
            'total_remedies' => $totalRemedies,
            'total_resolus' => $totalResolus,
            'remediations_list' => $remediationsList,
            'benchmark' => $benchmark,
        ];
    }
}
