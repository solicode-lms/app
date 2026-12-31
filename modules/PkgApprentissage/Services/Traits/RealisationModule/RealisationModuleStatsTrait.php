<?php

namespace Modules\PkgApprentissage\Services\Traits\RealisationModule;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Trait de requêtes agrégées `RealisationModule` consommées par `PkgStatistiques` (`W-18` PV d'EFM).
 */
trait RealisationModuleStatsTrait
{
    /**
     * Calcule la complétude des notes / PV d'EFM par couple `Module × Groupe`.
     *
     * @param  array<int, int>  $filiereIds
     * @param  array<int, int>  $groupeIds
     * @return array{complet_count: int, incomplet_count: int, rows: array<int, array<string, mixed>>}
     */
    public function getCompletudePvEfmCentre(array $filiereIds = [], array $groupeIds = []): array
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
