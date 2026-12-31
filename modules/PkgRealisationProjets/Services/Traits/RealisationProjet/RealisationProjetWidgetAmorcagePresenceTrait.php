<?php

namespace Modules\PkgRealisationProjets\Services\Traits\RealisationProjet;

use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\PkgAbsences\Models\Presence;
use Modules\PkgRealisationTache\App\Enums\WorkflowTacheEnum;
use Modules\PkgTableauBord\Services\ParametrePedagogiqueService;

trait RealisationProjetWidgetAmorcagePresenceTrait
{
    /**
     * Calcule la date/heure effective de lancement d'une affectation.
     * Si `cache_date_lancement` est nul et que `date_debut` est à `00:00:00`, cale sur `09:00:00`.
     */
    protected function resolveEffectiveLaunchTimestamp($affectation): Carbon
    {
        if (!empty($affectation->cache_date_lancement)) {
            return Carbon::parse($affectation->cache_date_lancement);
        }

        $base = !empty($affectation->date_debut)
            ? Carbon::parse($affectation->date_debut)
            : now();

        if ($base->format('H:i:s') === '00:00:00') {
            $base->setTime(9, 0, 0);
        }

        return $base;
    }

    /**
     * Précharge les statuts de présence réels `PkgAbsences` par `(groupe_id|Y-m-d|apprenant_id)`.
     *
     * @param Collection<int, mixed> $affectations
     * @return array{has_tables: bool, seance_keys: array<string, bool>, statuses: array<string, string>}
     */
    protected function preloadPkgAbsencesLaunchStatuses(Collection $affectations): array
    {
        if (!Schema::hasTable('presences') || !Schema::hasTable('seance_formations') || !Schema::hasTable('seance_plannings')) {
            return ['has_tables' => false, 'seance_keys' => [], 'statuses' => []];
        }

        $groupeIds = $affectations->pluck('groupe_id')->filter()->map(static fn ($id) => (int) $id)->unique()->values()->all();
        $dates = $affectations->map(fn ($aff) => $this->resolveEffectiveLaunchTimestamp($aff)->toDateString())
            ->unique()
            ->values()
            ->all();

        if (empty($groupeIds) || empty($dates)) {
            return ['has_tables' => true, 'seance_keys' => [], 'statuses' => []];
        }

        $rows = Presence::query()
            ->join('seance_formations as sf', 'sf.id', '=', 'presences.seance_formation_id')
            ->join('seance_plannings as sp', 'sp.id', '=', 'sf.seance_planning_id')
            ->whereIn('sp.groupe_id', $groupeIds)
            ->whereIn(DB::raw('DATE(sf.date_seance)'), $dates)
            ->select([
                'sp.groupe_id',
                DB::raw('DATE(sf.date_seance) as date_seance_day'),
                'presences.apprenant_id',
                'presences.est_present',
                'presences.confirme_apprenant_at',
            ])
            ->get();

        $seanceKeys = [];
        $statuses = [];

        foreach ($rows as $row) {
            $groupDateKey = ((int) $row->groupe_id) . '|' . (string) $row->date_seance_day;
            $seanceKeys[$groupDateKey] = true;

            $appKey = $groupDateKey . '|' . ((int) $row->apprenant_id);
            $isPresent = $row->est_present === true
                || (int) $row->est_present === 1
                || ($row->est_present === null && !empty($row->confirme_apprenant_at));
            $isAbsent = $row->est_present === false || $row->est_present === 0 || $row->est_present === '0';

            if ($isPresent) {
                $statuses[$appKey] = 'present';
            } elseif ($isAbsent && ($statuses[$appKey] ?? null) !== 'present') {
                $statuses[$appKey] = 'absent';
            }
        }

        return [
            'has_tables' => true,
            'seance_keys' => $seanceKeys,
            'statuses' => $statuses,
        ];
    }

    /**
     * Précharge la première date d'activité (`workflow != TODO`) par `realisation_projet_id` en 1 requête.
     *
     * @param array<int, int> $realisationProjetIds
     * @return array<int, Carbon>
     */
    protected function preloadFirstNonTodoActivityDates(array $realisationProjetIds): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $realisationProjetIds))));
        if (empty($ids) || !Schema::hasTable('realisation_taches')) {
            return [];
        }

        $rows = DB::table('realisation_taches as rt')
            ->join('etat_realisation_taches as ert', 'ert.id', '=', 'rt.etat_realisation_tache_id')
            ->join('workflow_taches as wt', 'wt.id', '=', 'ert.workflow_tache_id')
            ->whereIn('rt.realisation_projet_id', $ids)
            ->where('wt.code', '!=', WorkflowTacheEnum::TODO->value)
            ->selectRaw('rt.realisation_projet_id, MIN(rt.updated_at) as first_at')
            ->groupBy('rt.realisation_projet_id')
            ->get();

        $map = [];
        foreach ($rows as $row) {
            if (!empty($row->first_at)) {
                $map[(int) $row->realisation_projet_id] = Carbon::parse($row->first_at);
            }
        }

        return $map;
    }

    /**
     * Détermine si l'apprenant était présent ou absent au lancement via `PkgAbsences` en priorité,
     * avec repli horaire sur le créneau de lancement uniquement si aucune séance n'existe en base.
     *
     * @param array{has_tables: bool, seance_keys: array<string, bool>, statuses: array<string, string>} $presenceCache
     * @param array<int, Carbon> $firstActivityMap
     * @return array{is_absent: bool, is_present: bool, source: string}
     */
    protected function resolveLaunchAttendanceStatus(
        $affectation,
        $realisationProjet,
        Carbon $effectiveLaunch,
        Carbon $dateFinSeance,
        array $presenceCache,
        array $firstActivityMap
    ): array {
        $groupDateKey = ((int) ($affectation->groupe_id ?? 0)) . '|' . $effectiveLaunch->toDateString();
        $apprenantId = (int) ($realisationProjet->apprenant_id ?? 0);
        $appKey = $groupDateKey . '|' . $apprenantId;

        if (!empty($presenceCache['seance_keys'][$groupDateKey])) {
            $status = $presenceCache['statuses'][$appKey] ?? null;
            if ($status === 'present') {
                return ['is_absent' => false, 'is_present' => true, 'source' => 'pkg_absences'];
            }
            if ($status === 'absent') {
                return ['is_absent' => true, 'is_present' => false, 'source' => 'pkg_absences'];
            }
        }

        $dateEnCours = $firstActivityMap[(int) $realisationProjet->id]
            ?? (!empty($realisationProjet->cache_date_premiere_soumission)
                ? Carbon::parse($realisationProjet->cache_date_premiere_soumission)
                : null);

        if ($dateEnCours && $dateEnCours->lte($dateFinSeance)) {
            return ['is_absent' => false, 'is_present' => true, 'source' => 'fallback_horaire'];
        }

        if ($dateEnCours) {
            return ['is_absent' => true, 'is_present' => false, 'source' => 'fallback_horaire'];
        }

        return ['is_absent' => false, 'is_present' => false, 'source' => 'fallback_horaire'];
    }

    /**
     * Calcule le délai d'amorçage en minutes avec repli sur le lancement de l'affectation si le cache RP est nul.
     */
    protected function resolveAmorcageMinutes($realisationProjet, Carbon $effectiveLaunch): ?int
    {
        $minutes = $this->calculerTempsAmorcageMinutes($realisationProjet);
        if ($minutes !== null) {
            return $minutes;
        }

        if (empty($realisationProjet->cache_date_premiere_soumission)) {
            return null;
        }

        $soumission = Carbon::parse($realisationProjet->cache_date_premiere_soumission);

        return max(0, (int) $effectiveLaunch->diffInMinutes($soumission, false));
    }
}
