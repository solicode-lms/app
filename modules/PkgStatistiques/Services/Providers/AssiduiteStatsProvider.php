<?php

namespace Modules\PkgStatistiques\Services\Providers;

use Carbon\Carbon;
use Modules\PkgAbsences\Services\PresenceService;
use Modules\PkgAbsences\Services\SeanceFormationService;
use Modules\PkgRealisationTache\Services\SeanceService;
use Modules\PkgStatistiques\App\Enums\StatRegimeEnum;
use Modules\PkgStatistiques\Services\Contracts\StatMetricProviderInterface;
use Modules\PkgStatistiques\Services\DTO\StatScope;

/**
 * Fournisseur `stats.surveillant.assiduite` (orchestrateur pur via `PresenceService`, `SeanceFormationService`, `SeanceService`).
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

        $presenceStats = app(PresenceService::class)->getSyntheseAssiduiteJour($today, $scope->groupeIds);
        $seanceStats = app(SeanceFormationService::class)->getStatsSeancesNonCloturees($today, $scope->groupeIds);

        $currentSeance = app(SeanceService::class)->getCurrentSeance();
        $creneauLabel = $currentSeance ? (string) ($currentSeance['id'] ?? $currentSeance['nom']) : __('Hors créneau');

        return [
            'summary' => array_merge($presenceStats, $seanceStats, [
                'creneau_actif_label' => $creneauLabel,
            ]),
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
