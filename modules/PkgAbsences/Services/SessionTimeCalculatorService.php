<?php

namespace Modules\PkgAbsences\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\PkgRealisationTache\Services\SeanceService;

/**
 * Calcule les durées écoulées strictement pendant les créneaux de séances du formateur/groupe.
 * Exclut systématiquement les nuits, les pauses déjeuner, les week-ends et les jours hors séance.
 */
class SessionTimeCalculatorService
{
    /** @var array<int, array<string, array<int, string>>> [groupe_id][Y-m-d] => ['S1', 'S2', ...] */
    protected array $materializedByGroupeDate = [];

    /** @var array<int, array<int, array{date_debut: ?string, date_fin: ?string, days: array<int, array<int, string>>}>> */
    protected array $planningsByGroupe = [];

    /** @var array<int, bool> */
    protected array $preloadedGroupes = [];

    /** @var array<int, array<int, string>> */
    protected array $planningsByFormateur = [];

    /** @var array<int, bool> */
    protected array $preloadedFormateurs = [];

    /**
     * Précharge en 2 requêtes groupées toutes les séances et emplois du temps des groupes ciblés (zéro N+1).
     *
     * @param  array<int, int>  $groupeIds
     */
    public function preloadSchedulesForGroupes(array $groupeIds, Carbon $minDate, Carbon $maxDate): void
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $groupeIds), static fn (int $id): bool => $id > 0)));
        $missing = array_values(array_diff($ids, array_keys($this->preloadedGroupes)));
        if (empty($missing)) {
            return;
        }

        foreach ($missing as $gid) {
            $this->preloadedGroupes[$gid] = true;
            $this->materializedByGroupeDate[$gid] ??= [];
            $this->planningsByGroupe[$gid] ??= [];
        }

        if (!Schema::hasTable('seance_plannings')) {
            return;
        }

        if (Schema::hasTable('seance_formations')) {
            $sfRows = DB::table('seance_formations as sf')
                ->join('seance_plannings as sp', 'sp.id', '=', 'sf.seance_planning_id')
                ->whereIn('sp.groupe_id', $missing)
                ->whereDate('sf.date_seance', '>=', $minDate->toDateString())
                ->whereDate('sf.date_seance', '<=', $maxDate->toDateString())
                ->select(['sp.groupe_id', 'sf.date_seance', 'sp.code_seance'])
                ->get();

            foreach ($sfRows as $row) {
                $gid = (int) $row->groupe_id;
                $dateKey = substr((string) $row->date_seance, 0, 10);
                $code = strtoupper(trim((string) $row->code_seance));
                if ($code !== '') {
                    $this->materializedByGroupeDate[$gid][$dateKey][] = $code;
                    $this->materializedByGroupeDate[$gid][$dateKey] = array_values(array_unique($this->materializedByGroupeDate[$gid][$dateKey]));
                }
            }
        }

        if (Schema::hasTable('emploi_temps')) {
            $etRows = DB::table('seance_plannings as sp')
                ->join('emploi_temps as et', 'et.id', '=', 'sp.emploi_temps_id')
                ->whereIn('sp.groupe_id', $missing)
                ->select(['sp.groupe_id', 'sp.jour_semaine', 'sp.code_seance', 'et.id as et_id', 'et.date_debut', 'et.date_fin', 'et.est_actif'])
                ->get();

            $grouped = [];
            foreach ($etRows as $row) {
                $gid = (int) $row->groupe_id;
                $etId = (int) $row->et_id;
                $grouped[$gid][$etId] ??= [
                    'date_debut' => $row->date_debut ? substr((string) $row->date_debut, 0, 10) : null,
                    'date_fin' => $row->date_fin ? substr((string) $row->date_fin, 0, 10) : null,
                    'est_actif' => (bool) ($row->est_actif ?? false),
                    'days' => [],
                ];
                $day = (int) $row->jour_semaine;
                $code = strtoupper(trim((string) $row->code_seance));
                if ($day >= 1 && $day <= 7 && $code !== '') {
                    $grouped[$gid][$etId]['days'][$day][] = $code;
                    $grouped[$gid][$etId]['days'][$day] = array_values(array_unique($grouped[$gid][$etId]['days'][$day]));
                }
            }

            foreach ($grouped as $gid => $ets) {
                $this->planningsByGroupe[$gid] = array_values($ets);
            }
        }
    }

    /**
     * Calcule le nombre de minutes strictement comprises dans les créneaux de séances entre `$from` et `$to`.
     */
    public function diffSessionMinutes(
        Carbon $from,
        Carbon $to,
        ?int $groupeId = null,
        ?int $formateurId = null
    ): int {
        if ($to->lte($from)) {
            return 0;
        }

        // Garde-fou : limiter le parcours à 90 jours glissants pour ne jamais ralentir sur une date ancienne
        $effectiveFrom = $from->copy();
        $minAllowed = $to->copy()->subDays(90);
        if ($effectiveFrom->lt($minAllowed)) {
            $effectiveFrom = $minAllowed;
        }

        if ($groupeId !== null && $groupeId > 0 && !isset($this->preloadedGroupes[$groupeId])) {
            $this->preloadSchedulesForGroupes([$groupeId], $effectiveFrom, $to);
        } elseif (($groupeId === null || $groupeId <= 0) && $formateurId !== null && $formateurId > 0 && !isset($this->preloadedFormateurs[$formateurId])) {
            $this->preloadScheduleForFormateur($formateurId);
        }

        $seanceService = app(SeanceService::class);
        $cursor = $effectiveFrom->copy()->startOfDay();
        $lastDay = $to->copy()->startOfDay();
        $totalSeconds = 0;

        while ($cursor->lte($lastDay)) {
            $dateStr = $cursor->toDateString();
            $dayOfWeek = (int) $cursor->dayOfWeekIso;
            $codes = $this->resolveSessionCodesForDay($dateStr, $dayOfWeek, $groupeId, $formateurId);

            if (!empty($codes)) {
                $windows = [];
                foreach ($codes as $code) {
                    $range = $seanceService->getSeanceTimeRange($code, $cursor);
                    if (isset($range[0], $range[1]) && $range[0] instanceof Carbon && $range[1] instanceof Carbon) {
                        $windows[] = [$range[0], $range[1]];
                    }
                }

                foreach ($this->mergeOverlappingWindows($windows) as [$wStart, $wEnd]) {
                    $overlapStart = $effectiveFrom->gt($wStart) ? $effectiveFrom : $wStart;
                    $overlapEnd = $to->lt($wEnd) ? $to : $wEnd;
                    if ($overlapEnd->gt($overlapStart)) {
                        $totalSeconds += $overlapStart->diffInSeconds($overlapEnd);
                    }
                }
            }

            $cursor->addDay();
        }

        return (int) floor($totalSeconds / 60);
    }

    /**
     * Vide les caches mémoire internes (utile entre tests).
     */
    public function flushCache(): void
    {
        $this->materializedByGroupeDate = [];
        $this->planningsByGroupe = [];
        $this->preloadedGroupes = [];
        $this->planningsByFormateur = [];
        $this->preloadedFormateurs = [];
    }

    /**
     * @return array<int, string>
     */
    protected function resolveSessionCodesForDay(string $dateStr, int $dayOfWeek, ?int $groupeId, ?int $formateurId): array
    {
        if ($groupeId !== null && $groupeId > 0) {
            if (!empty($this->materializedByGroupeDate[$groupeId][$dateStr])) {
                return $this->materializedByGroupeDate[$groupeId][$dateStr];
            }

            $plannings = $this->planningsByGroupe[$groupeId] ?? [];
            if (!empty($plannings)) {
                $codes = [];
                $matchedAnyRange = false;
                foreach ($plannings as $et) {
                    $inRange = ($et['date_debut'] === null || $dateStr >= $et['date_debut'])
                        && ($et['date_fin'] === null || $dateStr <= $et['date_fin']);
                    if ($inRange) {
                        $matchedAnyRange = true;
                        foreach ($et['days'][$dayOfWeek] ?? [] as $c) {
                            $codes[] = $c;
                        }
                    }
                }

                if ($matchedAnyRange) {
                    return array_values(array_unique($codes));
                }

                // Si aucun emploi du temps ne borne exactement la date, utiliser l'emploi actif déclaré
                foreach ($plannings as $et) {
                    if (!empty($et['est_actif'])) {
                        foreach ($et['days'][$dayOfWeek] ?? [] as $c) {
                            $codes[] = $c;
                        }
                    }
                }

                return array_values(array_unique($codes));
            }
        }

        if ($formateurId !== null && $formateurId > 0 && !empty($this->planningsByFormateur[$formateurId])) {
            return $this->planningsByFormateur[$formateurId][$dayOfWeek] ?? [];
        }

        // Repli ouvrable de sécurité uniquement si aucun emploi du temps n'est configuré (Lundi-Vendredi, hors nuit/pause)
        if ($dayOfWeek >= 1 && $dayOfWeek <= 5) {
            return ['S1', 'S2', 'S3'];
        }

        return [];
    }

    protected function preloadScheduleForFormateur(int $formateurId): void
    {
        $this->preloadedFormateurs[$formateurId] = true;
        $this->planningsByFormateur[$formateurId] = [];

        if (!Schema::hasTable('seance_plannings') || !Schema::hasTable('emploi_temps')) {
            return;
        }

        $rows = DB::table('seance_plannings as sp')
            ->join('emploi_temps as et', 'et.id', '=', 'sp.emploi_temps_id')
            ->where('et.formateur_id', $formateurId)
            ->where('et.est_actif', true)
            ->select(['sp.jour_semaine', 'sp.code_seance'])
            ->get();

        foreach ($rows as $row) {
            $day = (int) $row->jour_semaine;
            $code = strtoupper(trim((string) $row->code_seance));
            if ($day >= 1 && $day <= 7 && $code !== '') {
                $this->planningsByFormateur[$formateurId][$day][] = $code;
                $this->planningsByFormateur[$formateurId][$day] = array_values(array_unique($this->planningsByFormateur[$formateurId][$day]));
            }
        }
    }

    /**
     * Fusionne les plages contiguës ou chevauchantes (ex: S1 09:00-11:30 + S2 11:30-14:00).
     *
     * @param  array<int, array{0: Carbon, 1: Carbon}>  $windows
     * @return array<int, array{0: Carbon, 1: Carbon}>
     */
    protected function mergeOverlappingWindows(array $windows): array
    {
        if (count($windows) <= 1) {
            return $windows;
        }

        usort($windows, static fn (array $a, array $b): int => $a[0]->getTimestamp() <=> $b[0]->getTimestamp());
        $merged = [$windows[0]];

        for ($i = 1; $i < count($windows); $i++) {
            $lastIdx = count($merged) - 1;
            if ($windows[$i][0]->lte($merged[$lastIdx][1])) {
                if ($windows[$i][1]->gt($merged[$lastIdx][1])) {
                    $merged[$lastIdx][1] = $windows[$i][1];
                }
            } else {
                $merged[] = $windows[$i];
            }
        }

        return $merged;
    }
}
