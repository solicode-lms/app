<?php

namespace Modules\PkgAbsences\Services\Traits\SeanceFormation;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Trait de requêtes agrégées `SeanceFormation` consommées par `PkgStatistiques`.
 */
trait SeanceFormationStatsTrait
{
    /**
     * Retourne les compteurs de séances non clôturées (aujourd'hui vs retard > 24h).
     *
     * @param  array<int, int>  $groupeIds
     * @return array{seances_ouvertes_jour: int, seances_retard_24h: int, seances_non_cloturees_total: int}
     */
    public function getStatsSeancesNonCloturees(string $date, array $groupeIds = []): array
    {
        if (!Schema::hasTable('seance_formations') || !Schema::hasTable('seance_plannings')) {
            return [
                'seances_ouvertes_jour' => 0,
                'seances_retard_24h' => 0,
                'seances_non_cloturees_total' => 0,
            ];
        }

        $query = DB::table('seance_formations as sf')
            ->join('seance_plannings as sp', 'sp.id', '=', 'sf.seance_planning_id')
            ->where('sf.est_cloturee', false)
            ->whereDate('sf.date_seance', '<=', $date);

        if (!empty($groupeIds)) {
            $query->whereIn('sp.groupe_id', $groupeIds);
        }

        $yesterday = Carbon::parse($date)->subDay()->toDateString();
        $ouvertesJour = 0;
        $retard24h = 0;
        $total = 0;

        foreach ($query->select(['sf.date_seance'])->get() as $sr) {
            $total++;
            $d = substr((string) $sr->date_seance, 0, 10);
            if ($d === $date) {
                $ouvertesJour++;
            } elseif ($d <= $yesterday) {
                $retard24h++;
            }
        }

        return [
            'seances_ouvertes_jour' => $ouvertesJour,
            'seances_retard_24h' => $retard24h,
            'seances_non_cloturees_total' => $total,
        ];
    }
}
