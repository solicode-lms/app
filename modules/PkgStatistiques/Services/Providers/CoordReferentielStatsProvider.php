<?php

namespace Modules\PkgStatistiques\Services\Providers;

use Modules\PkgApprentissage\Services\RealisationUaService;
use Modules\PkgNotification\Services\DiscussionService;
use Modules\PkgSessions\Services\GroupeSessionSuiviService;
use Modules\PkgStatistiques\App\Enums\StatRegimeEnum;
use Modules\PkgStatistiques\Services\Contracts\StatMetricProviderInterface;
use Modules\PkgStatistiques\Services\DTO\StatScope;

/**
 * Fournisseur `stats.coordinateur.referentiel` (orchestrateur pur via Services propriétaires).
 */
class CoordReferentielStatsProvider implements StatMetricProviderInterface
{
    public const KEY = 'stats.coordinateur.referentiel';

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
        return 90;
    }

    public function domains(): array
    {
        return ['sessions', 'discussions', 'referentiel'];
    }

    public function compute(StatScope $scope): array
    {
        $sessionStats = app(GroupeSessionSuiviService::class)->getStatsValidationSessionsEtTutos();
        $discStats = app(DiscussionService::class)->getRemarquesOuvertesReferentiel(100);
        $uaStats = app(RealisationUaService::class)->getCouvertureEtRealisationCentre($scope->filiereIds);

        return [
            'summary' => [
                'sessions_total' => $sessionStats['sessions_total'],
                'sessions_v1_validated' => $sessionStats['sessions_v1_validated'],
                'sessions_pending_v1' => $sessionStats['sessions_pending_v1'],
                'propositions_pending' => $sessionStats['propositions_pending'],
                'tutos_v2_pending' => $sessionStats['tutos_v2_pending'],
                'tutos_v3_pending' => $sessionStats['tutos_v3_pending'],
                'discussions_open_total' => $discStats['open_total'],
                'discussions_session_count' => $discStats['by_target']['session'],
                'discussions_ua_count' => $discStats['by_target']['ua'],
                'discussions_tuto_count' => $discStats['by_target']['tuto'],
                'reunions_demandees_count' => $discStats['reunions_demandees_count'],
                'ua_total' => $uaStats['ua_total'],
                'ua_aligned' => $uaStats['ua_aligned'],
                'ua_non_alignees' => $uaStats['ua_non_alignees'],
                'ua_couverture_pct' => (float) ($uaStats['ua_affectees_pct'] ?? 0.0),
            ],
            'discussions' => $discStats['items'],
        ];
    }

    public function hasActionsToDo(array $payload): bool
    {
        $s = $payload['summary'] ?? [];

        return ((int) ($s['discussions_open_total'] ?? 0)) > 0
            || ((int) ($s['sessions_pending_v1'] ?? 0)) > 0
            || ((int) ($s['propositions_pending'] ?? 0)) > 0
            || ((int) ($s['ua_non_alignees'] ?? 0)) > 0;
    }
}
