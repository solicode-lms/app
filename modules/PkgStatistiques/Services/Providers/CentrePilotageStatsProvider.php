<?php

namespace Modules\PkgStatistiques\Services\Providers;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\PkgStatistiques\App\Enums\StatRegimeEnum;
use Modules\PkgStatistiques\Services\Contracts\StatMetricProviderInterface;
use Modules\PkgStatistiques\Services\DTO\StatScope;
use Modules\PkgStatistiques\Services\StatEngine;

/**
 * Fournisseur `stats.centre.pilotage` (Régime 4 `CACHE_LONG_ASYNC` — Responsable de Formation, Vue Centre).
 * Requêtes SQL agrégées pures (zéro `->get()` Eloquent complet) pour W-16, Santé Centre, W-17 et W-18.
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
        $filiereIds = $scope->filiereIds;
        $groupeIds = $scope->groupeIds;

        // 1. W-16 — Couverture & Réalisation des UA existantes par Module
        $couverture = $this->computeCouvertureUa($filiereIds);

        // 2. Santé & Activité Globale du Centre (réutilise EngagementStatsProvider via StatEngine)
        $engScope = new StatScope(
            role: $scope->role,
            userId: $scope->userId,
            formateurId: null,
            apprenantId: null,
            filiereIds: $filiereIds,
            groupeIds: $groupeIds,
            projetIds: $scope->projetIds,
            dateReference: $scope->dateReference,
            forceRefresh: $scope->forceRefresh,
        );
        $engSummary = app(StatEngine::class)->resolve(EngagementStatsProvider::KEY, $engScope)->payload['summary'] ?? [];
        $totalNonAbsents = (int) ($engSummary['total_non_absents'] ?? 0);
        $enTravail = (int) ($engSummary['en_travail_count'] ?? 0);
        $horsCadre = (int) ($engSummary['hors_cadre_count'] ?? 0);
        $tauxActiviteCentre = $totalNonAbsents > 0 ? round(($enTravail / $totalNonAbsents) * 100, 1) : null;

        // 3. W-17 — Audit Externe Hors IA & Synthèse Formateurs (SQL agrégé pur)
        $audit = $this->computeAuditHorsIa($filiereIds, $groupeIds);

        // 4. W-18 — Contrôle de Complétude PV d'EFM & Notes
        $pvEfm = $this->computeCompletudePvEfm($filiereIds, $groupeIds);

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

    /**
     * @param  array<int, int>  $filiereIds
     * @return array{ua_total: int, ua_affectees_pct: ?float, ua_realisation_pct: ?float, rows: array<int, array<string, mixed>>}
     */
    protected function computeCouvertureUa(array $filiereIds): array
    {
        if (!Schema::hasTable('modules') || !Schema::hasTable('unite_apprentissages')) {
            return ['ua_total' => 0, 'ua_affectees_pct' => null, 'ua_realisation_pct' => null, 'rows' => []];
        }

        $q = DB::table('modules as m')
            ->leftJoin('filieres as f', 'f.id', '=', 'm.filiere_id')
            ->leftJoin('competences as c', 'c.module_id', '=', 'm.id')
            ->leftJoin('micro_competences as mc', 'mc.competence_id', '=', 'c.id')
            ->leftJoin('unite_apprentissages as ua', 'ua.micro_competence_id', '=', 'mc.id')
            ->select([
                'm.id as module_id',
                'm.nom as module_nom',
                'm.masse_horaire',
                'f.code as filiere_code',
                DB::raw('COUNT(DISTINCT ua.id) as ua_total'),
            ])
            ->groupBy('m.id', 'm.nom', 'm.masse_horaire', 'f.code')
            ->orderBy('f.code')
            ->orderBy('m.nom');

        if (!empty($filiereIds)) {
            $q->whereIn('m.filiere_id', $filiereIds);
        }

        $moduleRows = $q->get();
        $alignedByModule = [];
        if (Schema::hasTable('alignement_uas')) {
            $alignedByModule = DB::table('alignement_uas as au')
                ->join('unite_apprentissages as ua', 'ua.id', '=', 'au.unite_apprentissage_id')
                ->join('micro_competences as mc', 'mc.id', '=', 'ua.micro_competence_id')
                ->join('competences as c', 'c.id', '=', 'mc.competence_id')
                ->groupBy('c.module_id')
                ->selectRaw('c.module_id, COUNT(DISTINCT au.unite_apprentissage_id) as cnt')
                ->pluck('cnt', 'module_id')
                ->all();
        }

        $realByModule = [];
        if (Schema::hasTable('realisation_uas') && Schema::hasColumn('realisation_uas', 'progression_cache')) {
            $realByModule = DB::table('realisation_uas as ru')
                ->join('unite_apprentissages as ua', 'ua.id', '=', 'ru.unite_apprentissage_id')
                ->join('micro_competences as mc', 'mc.id', '=', 'ua.micro_competence_id')
                ->join('competences as c', 'c.id', '=', 'mc.competence_id')
                ->groupBy('c.module_id')
                ->selectRaw('c.module_id, AVG(ru.progression_cache) as avg_pct')
                ->pluck('avg_pct', 'module_id')
                ->all();
        }

        $totalUa = 0;
        $totalAligned = 0;
        $realWeightedSum = 0.0;
        $realWeight = 0;
        $rows = [];

        foreach ($moduleRows as $mr) {
            $uaCount = (int) ($mr->ua_total ?? 0);
            if ($uaCount === 0) {
                continue;
            }
            $aligned = min($uaCount, (int) ($alignedByModule[$mr->module_id] ?? 0));
            $affPct = round(($aligned / $uaCount) * 100, 1);
            $realPct = isset($realByModule[$mr->module_id]) ? round((float) $realByModule[$mr->module_id], 1) : null;

            $totalUa += $uaCount;
            $totalAligned += $aligned;
            if ($realPct !== null) {
                $realWeightedSum += $realPct * $uaCount;
                $realWeight += $uaCount;
            }

            $rows[] = [
                'module_id' => (int) $mr->module_id,
                'module_nom' => (string) $mr->module_nom,
                'filiere_code' => (string) ($mr->filiere_code ?? '—'),
                'masse_horaire' => $mr->masse_horaire,
                'ua_total' => $uaCount,
                'ua_affectees' => $aligned,
                'ua_affectees_pct' => $affPct,
                'ua_realisation_pct' => $realPct,
            ];
        }

        return [
            'ua_total' => $totalUa,
            'ua_affectees_pct' => $totalUa > 0 ? round(($totalAligned / $totalUa) * 100, 1) : null,
            'ua_realisation_pct' => $realWeight > 0 ? round($realWeightedSum / $realWeight, 1) : null,
            'rows' => $rows,
        ];
    }

    /**
     * @param  array<int, int>  $filiereIds
     * @param  array<int, int>  $groupeIds
     * @return array{attente_lc_n2_minutes: ?int, taux_rattrapage_pct: ?float, taux_besoin_aide_pct: ?float, validations_formateurs_total: int, rows: array<int, array<string, mixed>>}
     */
    protected function computeAuditHorsIa(array $filiereIds, array $groupeIds): array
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
            ->join('affectation_projets as ap', 'ap.id', '=', 'rp.affectation_projet_id')
            ->join('groupes as g', 'g.id', '=', 'ap.groupe_id')
            ->leftJoin('etat_realisation_taches as ert', 'ert.id', '=', 'rt.etat_realisation_tache_id')
            ->leftJoin('workflow_taches as wt', 'wt.id', '=', 'ert.workflow_tache_id');

        if (!empty($filiereIds)) {
            $base->whereIn('g.filiere_id', $filiereIds);
        }
        if (!empty($groupeIds)) {
            $base->whereIn('g.id', $groupeIds);
        }

        $hasCacheWait = Schema::hasColumn('realisation_taches', 'cache_delai_attente_minutes');
        $waitSelect = $hasCacheWait
            ? 'AVG(CASE WHEN rt.cache_delai_attente_minutes IS NOT NULL THEN rt.cache_delai_attente_minutes END) as avg_wait'
            : 'NULL as avg_wait';

        $grouped = (clone $base)
            ->select([
                'g.id as groupe_id',
                'g.code as groupe_code',
                DB::raw('COUNT(rt.id) as total_rt'),
                DB::raw("SUM(CASE WHEN wt.code IN ('APPROVED', 'VALIDE_INTERMEDIAIRE') THEN 1 ELSE 0 END) as validated_cnt"),
                DB::raw("SUM(CASE WHEN wt.code IN ('NOT_VALIDATED', 'REVISION_NECESSAIRE') THEN 1 ELSE 0 END) as rattrapage_cnt"),
                DB::raw("SUM(CASE WHEN wt.code = 'BESOIN_AIDE' THEN 1 ELSE 0 END) as aide_cnt"),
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

    /**
     * @param  array<int, int>  $filiereIds
     * @param  array<int, int>  $groupeIds
     * @return array{complet_count: int, incomplet_count: int, rows: array<int, array<string, mixed>>}
     */
    protected function computeCompletudePvEfm(array $filiereIds, array $groupeIds): array
    {
        if (!Schema::hasTable('realisation_modules') || !Schema::hasTable('modules')) {
            return ['complet_count' => 0, 'incomplet_count' => 0, 'rows' => []];
        }

        $q = DB::table('realisation_modules as rm')
            ->join('modules as m', 'm.id', '=', 'rm.module_id')
            ->join('apprenants as a', 'a.id', '=', 'rm.apprenant_id')
            ->leftJoin('apprenant_groupe as ag', 'ag.apprenant_id', '=', 'a.id')
            ->leftJoin('groupes as g', 'g.id', '=', 'ag.groupe_id')
            ->where('a.actif', true);

        if (!empty($filiereIds)) {
            $q->whereIn('m.filiere_id', $filiereIds);
        }
        if (!empty($groupeIds)) {
            $q->whereIn('g.id', $groupeIds);
        }

        $hasNote = Schema::hasColumn('realisation_modules', 'note_cache');
        $missingExpr = $hasNote
            ? 'SUM(CASE WHEN rm.note_cache IS NULL THEN 1 ELSE 0 END) as missing_notes'
            : '0 as missing_notes';

        $pairs = $q->select([
            'm.id as module_id',
            'm.nom as module_nom',
            'g.id as groupe_id',
            'g.code as groupe_code',
            DB::raw('COUNT(DISTINCT rm.apprenant_id) as total_apprenants'),
            DB::raw($missingExpr),
        ])
            ->groupBy('m.id', 'm.nom', 'g.id', 'g.code')
            ->orderBy('g.code')
            ->orderBy('m.nom')
            ->limit(100)
            ->get();

        $complet = 0;
        $incomplet = 0;
        $rows = [];

        foreach ($pairs as $p) {
            $missing = (int) ($p->missing_notes ?? 0);
            $isComplete = $missing === 0 && ((int) ($p->total_apprenants ?? 0)) > 0;
            if ($isComplete) {
                $complet++;
            } else {
                $incomplet++;
            }

            $rows[] = [
                'module_id' => (int) $p->module_id,
                'module_nom' => (string) $p->module_nom,
                'groupe_id' => $p->groupe_id ? (int) $p->groupe_id : null,
                'groupe_code' => (string) ($p->groupe_code ?? '—'),
                'total_apprenants' => (int) ($p->total_apprenants ?? 0),
                'missing_notes' => $missing,
                'is_complete' => $isComplete,
            ];
        }

        return [
            'complet_count' => $complet,
            'incomplet_count' => $incomplet,
            'rows' => $rows,
        ];
    }
}
