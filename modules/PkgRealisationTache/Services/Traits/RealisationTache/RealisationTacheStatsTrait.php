<?php

namespace Modules\PkgRealisationTache\Services\Traits\RealisationTache;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\PkgRealisationTache\App\Enums\WorkflowTacheEnum;

/**
 * Trait de requêtes agrégées `RealisationTache` consommées par `PkgStatistiques`.
 */
trait RealisationTacheStatsTrait
{
    /**
     * Synthèse des tâches d'un apprenant (en cours, besoin d'aide, révisions, Live Coding, présentations).
     *
     * @param  array<int, int>  $projetIds
     * @return array<string, int|bool>
     */
    public function getSyntheseApprenant(int $apprenantId, array $projetIds = []): array
    {
        $inProgress = 0;
        $regularInProgress = 0;
        $besoinAide = 0;
        $revision = 0;
        $validees = 0;
        $restantes = 0;
        $totalTaches = 0;
        $isPresenterN1 = false;
        $pendingLcN2 = 0;
        $pendingPres = 0;

        $rtQuery = DB::table('realisation_taches as rt')
            ->join('realisation_projets as rp', 'rp.id', '=', 'rt.realisation_projet_id')
            ->join('affectation_projets as ap', 'ap.id', '=', 'rp.affectation_projet_id')
            ->leftJoin('taches as t', 't.id', '=', 'rt.tache_id')
            ->leftJoin('phase_evaluations as pe', 'pe.id', '=', 't.phase_evaluation_id')
            ->leftJoin('phase_projets as pp', 'pp.id', '=', 't.phase_projet_id')
            ->leftJoin('etat_realisation_taches as ert', 'ert.id', '=', 'rt.etat_realisation_tache_id')
            ->leftJoin('workflow_taches as wt', 'wt.id', '=', 'ert.workflow_tache_id')
            ->where('rp.apprenant_id', $apprenantId);

        if (!empty($projetIds)) {
            $rtQuery->whereIn('ap.projet_id', $projetIds);
        }

        $hasParallelAllowed = \Illuminate\Support\Facades\Schema::hasColumn('realisation_taches', 'is_parallel_allowed');
        $rtRows = $rtQuery->select([
            'rt.is_live_coding',
            $hasParallelAllowed ? 'rt.is_parallel_allowed' : DB::raw('0 as is_parallel_allowed'),
            'wt.code as wf_code',
            'pe.code as pe_code',
            'pp.code as pp_code',
        ])->get();

        foreach ($rtRows as $row) {
            $totalTaches++;
            $code = (string) ($row->wf_code ?? WorkflowTacheEnum::TODO->value);
            if ($code === WorkflowTacheEnum::IN_PROGRESS->value) {
                $inProgress++;
                if (empty($row->is_parallel_allowed)) {
                    $regularInProgress++;
                }
            }
            if ($code === WorkflowTacheEnum::BESOIN_AIDE->value) {
                $besoinAide++;
            }
            if ($code === WorkflowTacheEnum::REVISION_NECESSAIRE->value) {
                $revision++;
            }
            if (in_array($code, WorkflowTacheEnum::validatedValues(), true)) {
                $validees++;
            } else {
                $restantes++;
            }
            if (in_array($code, WorkflowTacheEnum::liveCodingActiveValues(), true) || !empty($row->is_live_coding)) {
                if (($row->pe_code ?? '') === 'N2' || ($row->pp_code ?? '') === 'PROTOTYPE') {
                    $pendingLcN2++;
                } else {
                    $isPresenterN1 = true;
                }
            }
            if (($row->pp_code ?? '') === 'PRESENTATION' && in_array($code, WorkflowTacheEnum::presentationPendingValues(), true)) {
                $pendingPres++;
            }
        }

        return [
            'total_taches' => $totalTaches,
            'taches_en_cours_count' => $inProgress,
            'regular_in_progress_count' => $regularInProgress,
            'besoin_aide_count' => $besoinAide,
            'revision_count' => $revision,
            'taches_validees_count' => $validees,
            'taches_restantes_count' => $restantes,
            'is_presenter_n1' => $isPresenterN1,
            'pending_lc_n2_count' => $pendingLcN2,
            'pending_presentation_count' => $pendingPres,
        ];
    }

    /**
     * Agrégats SQL d'audit externe hors IA & synthèse validations formateurs par groupe (`W-17`).
     *
     * @param  array<int, int>  $filiereIds
     * @param  array<int, int>  $groupeIds
     * @return array{attente_lc_n2_minutes: ?int, taux_rattrapage_pct: ?float, taux_besoin_aide_pct: ?float, validations_formateurs_total: int, rows: array<int, array<string, mixed>>}
     */
    public function getAuditHorsIaParGroupe(array $filiereIds = [], array $groupeIds = []): array
    {
        if (!Schema::hasTable('realisation_taches')) {
            return [
                'attente_lc_n2_minutes' => null,
                'taux_rattrapage_pct' => null,
                'taux_besoin_aide_pct' => null,
                'validations_formateurs_total' => 0,
                'rows' => [],
            ];
        }

        $base = DB::table('realisation_taches as rt')
            ->join('realisation_projets as rp', 'rp.id', '=', 'rt.realisation_projet_id')
            ->join('apprenants as a', 'a.id', '=', 'rp.apprenant_id')
            ->join('affectation_projets as ap', 'ap.id', '=', 'rp.affectation_projet_id')
            ->join('groupes as g', 'g.id', '=', 'ap.groupe_id')
            ->leftJoin('etat_realisation_taches as ert', 'ert.id', '=', 'rt.etat_realisation_tache_id')
            ->leftJoin('workflow_taches as wt', 'wt.id', '=', 'ert.workflow_tache_id')
            ->where('a.actif', true);

        if (!empty($filiereIds)) {
            $base->whereIn('g.filiere_id', $filiereIds);
        }
        if (!empty($groupeIds)) {
            $base->whereIn('g.id', $groupeIds);
        }

        $hasCacheWait = Schema::hasColumn('realisation_taches', 'cache_delai_attente_minutes');
        $hasWorkflowCode = Schema::hasColumn('etat_realisation_taches', 'workflow_code');
        $hasIsRattrapage = Schema::hasColumn('realisation_taches', 'is_rattrapage');
        $codeExpr = $hasWorkflowCode ? 'COALESCE(ert.workflow_code, wt.code)' : 'wt.code';
        $waitSelect = $hasCacheWait
            ? 'AVG(CASE WHEN rt.cache_delai_attente_minutes IS NOT NULL THEN rt.cache_delai_attente_minutes END) as avg_wait'
            : 'NULL as avg_wait';

        $validatedSql = WorkflowTacheEnum::toSqlInList([
            WorkflowTacheEnum::APPROVED,
            WorkflowTacheEnum::VALIDE_INTERMEDIAIRE,
        ]);
        $rattrapageSql = WorkflowTacheEnum::toSqlInList([
            WorkflowTacheEnum::EN_RATTRAPAGE,
            WorkflowTacheEnum::NOT_VALIDATED,
            WorkflowTacheEnum::REVISION_NECESSAIRE,
        ]);
        $rattrapageCond = $hasIsRattrapage
            ? "({$codeExpr} IN ({$rattrapageSql}) OR rt.is_rattrapage = 1)"
            : "{$codeExpr} IN ({$rattrapageSql})";
        $besoinAideCode = WorkflowTacheEnum::BESOIN_AIDE->value;

        $grouped = $base->select([
            'g.id as groupe_id',
            'g.code as groupe_code',
            DB::raw('COUNT(rt.id) as total_rt'),
            DB::raw("SUM(CASE WHEN {$codeExpr} IN ({$validatedSql}) THEN 1 ELSE 0 END) as validated_cnt"),
            DB::raw("SUM(CASE WHEN {$rattrapageCond} THEN 1 ELSE 0 END) as rattrapage_cnt"),
            DB::raw("SUM(CASE WHEN {$codeExpr} = '{$besoinAideCode}' THEN 1 ELSE 0 END) as aide_cnt"),
            DB::raw($waitSelect),
        ])
            ->groupBy('g.id', 'g.code')
            ->orderBy('g.code')
            ->get();

        $totalRt = 0;
        $totalValidated = 0;
        $totalRattrapage = 0;
        $totalAide = 0;
        $waitSum = 0.0;
        $waitCnt = 0;
        $rows = [];

        foreach ($grouped as $r) {
            $tot = (int) ($r->total_rt ?? 0);
            $val = (int) ($r->validated_cnt ?? 0);
            $rat = (int) ($r->rattrapage_cnt ?? 0);
            $aid = (int) ($r->aide_cnt ?? 0);
            $wait = $r->avg_wait !== null ? (int) round((float) $r->avg_wait) : null;

            $totalRt += $tot;
            $totalValidated += $val;
            $totalRattrapage += $rat;
            $totalAide += $aid;
            if ($wait !== null) {
                $waitSum += $wait;
                $waitCnt++;
            }

            $rows[] = [
                'groupe_id' => (int) $r->groupe_id,
                'groupe_code' => (string) $r->groupe_code,
                'validations_count' => $val,
                'taux_rattrapage_pct' => $tot > 0 ? round(($rat / $tot) * 100, 1) : 0.0,
                'taux_besoin_aide_pct' => $tot > 0 ? round(($aid / $tot) * 100, 1) : 0.0,
                'avg_wait_minutes' => $wait,
            ];
        }

        return [
            'attente_lc_n2_minutes' => $waitCnt > 0 ? (int) round($waitSum / $waitCnt) : null,
            'taux_rattrapage_pct' => $totalRt > 0 ? round(($totalRattrapage / $totalRt) * 100, 1) : null,
            'taux_besoin_aide_pct' => $totalRt > 0 ? round(($totalAide / $totalRt) * 100, 1) : null,
            'validations_formateurs_total' => $totalValidated,
            'rows' => $rows,
        ];
    }
}
