<?php

namespace Modules\PkgApprentissage\Services\Traits\RealisationUa;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Trait de requêtes agrégées `RealisationUa` consommées par `PkgStatistiques` (`W-16`, qualité UA, compétences).
 */
trait RealisationUaStatsTrait
{
    /**
     * Retourne la couverture et la réalisation des UA existantes par module (`W-16` et KPI Coordinateur).
     *
     * @param  array<int, int>  $filiereIds
     * @return array{ua_total: int, ua_aligned: int, ua_non_alignees: int, ua_affectees_pct: ?float, ua_realisation_pct: ?float, rows: array<int, array<string, mixed>>}
     */
    public function getCouvertureEtRealisationCentre(array $filiereIds = []): array
    {
        if (!Schema::hasTable('unite_apprentissages')) {
            return [
                'ua_total' => 0,
                'ua_aligned' => 0,
                'ua_non_alignees' => 0,
                'ua_affectees_pct' => null,
                'ua_realisation_pct' => null,
                'rows' => [],
            ];
        }

        if (!Schema::hasTable('modules')) {
            $uaTotal = (int) DB::table('unite_apprentissages')->count();
            $uaAligned = Schema::hasTable('alignement_uas')
                ? (int) DB::table('alignement_uas')->distinct()->count('unite_apprentissage_id')
                : 0;

            return [
                'ua_total' => $uaTotal,
                'ua_aligned' => $uaAligned,
                'ua_non_alignees' => max(0, $uaTotal - $uaAligned),
                'ua_affectees_pct' => $uaTotal > 0 ? round(($uaAligned / $uaTotal) * 100, 1) : null,
                'ua_realisation_pct' => null,
                'rows' => [],
            ];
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
            'ua_aligned' => $totalAligned,
            'ua_non_alignees' => max(0, $totalUa - $totalAligned),
            'ua_affectees_pct' => $totalUa > 0 ? round(($totalAligned / $totalUa) * 100, 1) : null,
            'ua_realisation_pct' => $realWeight > 0 ? round($realWeightedSum / $realWeight, 1) : null,
            'rows' => $rows,
        ];
    }

    /**
     * Retourne le pourcentage moyen d'acquisition des compétences d'un apprenant.
     */
    public function getCompetencesPctApprenant(int $apprenantId): ?int
    {
        if (!Schema::hasTable('realisation_competences')) {
            return null;
        }

        $avg = DB::table('realisation_competences')
            ->where('apprenant_id', $apprenantId)
            ->avg('progression_cache');

        return $avg !== null ? (int) round((float) $avg) : null;
    }
}
