<?php

namespace Modules\PkgNotification\Services\Traits\Discussion;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\PkgCompetences\Models\Chapitre;
use Modules\PkgCompetences\Models\UniteApprentissage;
use Modules\PkgNotification\App\Enums\DiscussionStatutEnum;
use Modules\PkgSessions\Models\SessionFormation;

/**
 * Trait de requêtes agrégées `Discussion` consommées par `PkgStatistiques`.
 */
trait DiscussionStatsTrait
{
    /**
     * Retourne les remarques et discussions ouvertes sur `SessionFormation`, `UniteApprentissage` et `Chapitre`.
     *
     * @return array{open_total: int, by_target: array{session: int, ua: int, tuto: int}, reunions_demandees_count: int, items: array<int, array<string, mixed>>}
     */
    public function getRemarquesOuvertesReferentiel(int $limit = 100): array
    {
        $items = [];
        $byTarget = ['session' => 0, 'ua' => 0, 'tuto' => 0];
        $reunionsCount = 0;

        if (!Schema::hasTable('discussions')) {
            return [
                'open_total' => 0,
                'by_target' => $byTarget,
                'reunions_demandees_count' => 0,
                'items' => [],
            ];
        }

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
            ->limit($limit)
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
            if (isset($byTarget[$typeKey])) {
                $byTarget[$typeKey]++;
            }
            $isReunion = !empty($row->reunion_demandee_at) || ($row->aspect ?? '') === 'reunion';
            if ($isReunion) {
                $reunionsCount++;
            }

            $items[] = [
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
                'reunion_demandee' => $isReunion,
                'updated_at' => $row->updated_at ? (string) $row->updated_at : null,
            ];
        }

        return [
            'open_total' => count($items),
            'by_target' => $byTarget,
            'reunions_demandees_count' => $reunionsCount,
            'items' => $items,
        ];
    }
}
