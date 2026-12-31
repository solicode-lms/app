<?php

namespace Modules\PkgStatistiques\Services\Providers;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\PkgRealisationTache\Services\SeanceService;
use Modules\PkgStatistiques\App\Enums\StatRegimeEnum;
use Modules\PkgStatistiques\Services\Contracts\StatMetricProviderInterface;
use Modules\PkgStatistiques\Services\DTO\StatScope;

/**
 * Fournisseur `stats.surveillant.assiduite` (Assiduité & Séances pour les 4 KPI Surveillant Général — zéro pédagogie).
 */
class AssiduiteStatsProvider implements StatMetricProviderInterface
{
    public const KEY = 'stats.surveillant.assiduite';

    public function key(): string
    {
        return self::KEY;
    }

    public function regime(): StatRegimeEnum
    {
        return StatRegimeEnum::CACHE_COURT;
    }

    public function ttlSeconds(): int
    {
        return 60;
    }

    public function domains(): array
    {
        return ['presences', 'seances'];
    }

    public function compute(StatScope $scope): array
    {
        $today = $scope->dateReference ?: Carbon::today()->toDateString();
        $groupeIds = $scope->groupeIds;

        $totalConvoques = 0;
        $presentsConfirmes = 0;
        $absentsConfirmes = 0;
        $aVerifier = 0;
        $enAttente = 0;

        if (Schema::hasTable('presences') && Schema::hasTable('seance_formations') && Schema::hasTable('seance_plannings')) {
            $q = DB::table('presences as pr')
                ->join('seance_formations as sf', 'sf.id', '=', 'pr.seance_formation_id')
                ->join('seance_plannings as sp', 'sp.id', '=', 'sf.seance_planning_id')
                ->whereDate('sf.date_seance', $today);

            if (!empty($groupeIds)) {
                $q->whereIn('sp.groupe_id', $groupeIds);
            }

            $rows = $q->select(['pr.est_present', 'pr.confirme_apprenant_at'])->get();
            foreach ($rows as $row) {
                $totalConvoques++;
                if ($row->est_present === 1 || $row->est_present === true) {
                    $presentsConfirmes++;
                } elseif ($row->est_present === 0 || $row->est_present === false) {
                    $absentsConfirmes++;
                } elseif (!empty($row->confirme_apprenant_at)) {
                    $aVerifier++;
                } else {
                    $enAttente++;
                }
            }
        }

        $seancesOuvertesJour = 0;
        $seancesRetard24h = 0;
        $seancesNonClotureesTotal = 0;

        if (Schema::hasTable('seance_formations') && Schema::hasTable('seance_plannings')) {
            $sq = DB::table('seance_formations as sf')
                ->join('seance_plannings as sp', 'sp.id', '=', 'sf.seance_planning_id')
                ->where('sf.est_cloturee', false)
                ->whereDate('sf.date_seance', '<=', $today);

            if (!empty($groupeIds)) {
                $sq->whereIn('sp.groupe_id', $groupeIds);
            }

            $yesterday = Carbon::parse($today)->subDay()->toDateString();
            $sRows = $sq->select(['sf.date_seance'])->get();
            foreach ($sRows as $sr) {
                $seancesNonClotureesTotal++;
                $d = substr((string) $sr->date_seance, 0, 10);
                if ($d === $today) {
                    $seancesOuvertesJour++;
                } elseif ($d <= $yesterday) {
                    $seancesRetard24h++;
                }
            }
        }

        $tauxAssiduite = $totalConvoques > 0
            ? round(($presentsConfirmes / $totalConvoques) * 100, 1)
            : null;

        $currentSeance = app(SeanceService::class)->getCurrentSeance();
        $creneauLabel = $currentSeance ? (string) ($currentSeance['id'] ?? $currentSeance['nom']) : __('Hors créneau');

        return [
            'summary' => [
                'absents_confirmes' => $absentsConfirmes,
                'presents_confirmes' => $presentsConfirmes,
                'total_convoques' => $totalConvoques,
                'a_verifier_count' => $aVerifier,
                'en_attente_count' => $enAttente,
                'non_valides_total' => $aVerifier + $enAttente,
                'seances_ouvertes_jour' => $seancesOuvertesJour,
                'seances_retard_24h' => $seancesRetard24h,
                'seances_non_cloturees_total' => $seancesNonClotureesTotal,
                'taux_assiduite_pct' => $tauxAssiduite,
                'creneau_actif_label' => $creneauLabel,
            ],
        ];
    }

    public function hasActionsToDo(array $payload): bool
    {
        $s = $payload['summary'] ?? [];

        return ((int) ($s['absents_confirmes'] ?? 0)) > 0
            || ((int) ($s['non_valides_total'] ?? 0)) > 0
            || ((int) ($s['seances_non_cloturees_total'] ?? 0)) > 0;
    }
}
