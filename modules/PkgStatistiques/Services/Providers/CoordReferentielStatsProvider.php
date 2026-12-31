<?php

namespace Modules\PkgStatistiques\Services\Providers;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\PkgCompetences\Models\Chapitre;
use Modules\PkgCompetences\Models\UniteApprentissage;
use Modules\PkgNotification\App\Enums\DiscussionStatutEnum;
use Modules\PkgSessions\Models\SessionFormation;
use Modules\PkgStatistiques\App\Enums\StatRegimeEnum;
use Modules\PkgStatistiques\Services\Contracts\StatMetricProviderInterface;
use Modules\PkgStatistiques\Services\DTO\StatScope;

/**
 * Fournisseur `stats.coordinateur.referentiel` (Coordinateur Pédagogique : Sessions V1, Tutos V2/V3,
 * Remarques/Discussions Session/UA/Tuto, et Qualité Référentiel UA — zéro suivi apprenant).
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
        $sessionsTotal = Schema::hasTable('session_formations') ? (int) DB::table('session_formations')->count() : 0;
        $sessionsV1Validated = 0;
        $propositionsPending = 0;
        $tutosV2Pending = 0;
        $tutosV3Pending = 0;

        if (Schema::hasTable('workflow_validation_sessions')) {
            if (Schema::hasColumn('workflow_validation_sessions', 'statut_proposition')) {
                $propositionsPending = (int) DB::table('workflow_validation_sessions')
                    ->where('statut_proposition', 'en_attente')
                    ->count();
            }

            $v1Id = DB::table('workflow_validation_sessions')->where('code', 'V1')->value('id');
            if ($v1Id && Schema::hasTable('session_validations')) {
                $sessionsV1Validated = (int) DB::table('session_validations')
                    ->where('workflow_validation_session_id', $v1Id)
                    ->where('is_validated', true)
                    ->distinct()
                    ->count('session_formation_id');
            }

            if (Schema::hasTable('chapitre_validations') && Schema::hasTable('chapitres')) {
                $totalChapitres = (int) DB::table('chapitres')->count();
                foreach (['V2' => &$tutosV2Pending, 'V3' => &$tutosV3Pending] as $code => &$targetCount) {
                    $stepId = DB::table('workflow_validation_sessions')->where('code', $code)->value('id');
                    if ($stepId && $totalChapitres > 0) {
                        $done = (int) DB::table('chapitre_validations')
                            ->where('workflow_validation_session_id', $stepId)
                            ->where('is_validated', true)
                            ->distinct()
                            ->count('chapitre_id');
                        $targetCount = max(0, $totalChapitres - $done);
                    }
                }
                unset($targetCount);
            }
        }

        $sessionsPendingV1 = max(0, $sessionsTotal - $sessionsV1Validated);

        // Discussions / Remarques ouvertes sur SessionFormation, UniteApprentissage et Chapitre (Tutoriel)
        $discussionsItems = [];
        $discByTarget = ['session' => 0, 'ua' => 0, 'tuto' => 0];
        $reunionsCount = 0;

        if (Schema::hasTable('discussions')) {
            $openStatuts = [
                DiscussionStatutEnum::OUVERTE->value ?? 'ouverte',
                DiscussionStatutEnum::EN_COURS->value ?? 'en_cours',
                'nouvelle',
                'en_discussion',
            ];
            $targetClasses = [
                SessionFormation::class,
                UniteApprentissage::class,
                Chapitre::class,
            ];

            $rows = DB::table('discussions as d')
                ->leftJoin('users as u', 'u.id', '=', 'd.user_id')
                ->whereIn('d.discussable_type', $targetClasses)
                ->where(function ($q) use ($openStatuts) {
                    $q->whereNull('d.statut')
                        ->orWhereIn('d.statut', $openStatuts);
                })
                ->orderByDesc('d.updated_at')
                ->orderByDesc('d.id')
                ->limit(100)
                ->select([
                    'd.id',
                    'd.titre',
                    'd.aspect',
                    'd.statut',
                    'd.discussable_type',
                    'd.discussable_id',
                    'd.context_type',
                    'd.context_id',
                    'd.reunion_demandee_at',
                    'd.updated_at',
                    'u.name as auteur_nom',
                ])
                ->get();

            foreach ($rows as $row) {
                $typeKey = match ($row->discussable_type) {
                    SessionFormation::class => 'session',
                    UniteApprentissage::class => 'ua',
                    Chapitre::class => 'tuto',
                    default => 'autre',
                };
                if (isset($discByTarget[$typeKey])) {
                    $discByTarget[$typeKey]++;
                }
                if (!empty($row->reunion_demandee_at) || ($row->aspect ?? '') === 'reunion') {
                    $reunionsCount++;
                }

                $discussionsItems[] = [
                    'id' => (int) $row->id,
                    'titre' => (string) ($row->titre ?: __('Remarque #:id', ['id' => $row->id])),
                    'aspect' => (string) ($row->aspect ?? ''),
                    'statut' => (string) ($row->statut ?? 'ouverte'),
                    'target_key' => $typeKey,
                    'discussable_type' => (string) $row->discussable_type,
                    'discussable_id' => (int) $row->discussable_id,
                    'context_type' => (string) ($row->context_type ?: $row->discussable_type),
                    'context_id' => (int) ($row->context_id ?: $row->discussable_id),
                    'auteur_nom' => (string) ($row->auteur_nom ?? __('Formateur')),
                    'reunion_demandee' => !empty($row->reunion_demandee_at) || ($row->aspect ?? '') === 'reunion',
                    'updated_at' => $row->updated_at ? (string) $row->updated_at : null,
                ];
            }
        }

        // Qualité Référentiel UA (UA non alignées & couverture)
        $uaTotal = Schema::hasTable('unite_apprentissages') ? (int) DB::table('unite_apprentissages')->count() : 0;
        $uaAligned = (Schema::hasTable('alignement_uas') && $uaTotal > 0)
            ? (int) DB::table('alignement_uas')->distinct()->count('unite_apprentissage_id')
            : 0;
        $uaNonAlignees = max(0, $uaTotal - $uaAligned);
        $uaCouverturePct = $uaTotal > 0 ? round(($uaAligned / $uaTotal) * 100, 1) : 0.0;

        $discussionsOpenTotal = count($discussionsItems);

        return [
            'summary' => [
                'sessions_total' => $sessionsTotal,
                'sessions_v1_validated' => $sessionsV1Validated,
                'sessions_pending_v1' => $sessionsPendingV1,
                'propositions_pending' => $propositionsPending,
                'tutos_v2_pending' => $tutosV2Pending,
                'tutos_v3_pending' => $tutosV3Pending,
                'discussions_open_total' => $discussionsOpenTotal,
                'discussions_session_count' => $discByTarget['session'],
                'discussions_ua_count' => $discByTarget['ua'],
                'discussions_tuto_count' => $discByTarget['tuto'],
                'reunions_demandees_count' => $reunionsCount,
                'ua_total' => $uaTotal,
                'ua_aligned' => $uaAligned,
                'ua_non_alignees' => $uaNonAlignees,
                'ua_couverture_pct' => $uaCouverturePct,
            ],
            'discussions' => $discussionsItems,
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
