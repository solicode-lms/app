<?php

namespace Modules\PkgRealisationTache\Services\Traits\RealisationTache;

use Carbon\Carbon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Modules\Core\App\Exceptions\BlException;
use Modules\PkgNotification\Enums\NotificationType;
use Modules\PkgNotification\Services\NotificationService;
use Modules\PkgRealisationTache\App\Enums\WorkflowTacheEnum;
use Modules\PkgRealisationTache\Models\HistoriqueRealisationTache;
use Modules\PkgRealisationTache\Models\RealisationTache;
use Modules\PkgStatistiques\Services\StatVersionResolver;

/**
 * Trait dédié aux actions rapides d'accompagnement Formateur sur W-06
 * (`Traité`, `Réouvrir`, `En cours` et lecture des suivis déjà traités).
 */
trait RealisationTacheWidgetAccompagnementTrait
{
    public const HISTORIQUE_TAG_ACCOMPAGNEMENT_TRAITE = '[Accompagnement Traité]';
    public const HISTORIQUE_TAG_ACCOMPAGNEMENT_REOUVERT = '[Accompagnement Réouvert]';
    public const HISTORIQUE_TAG_ACTION_EN_COURS = '[Action Formateur Widget]';

    /**
     * Clôture explicitement le suivi d'accompagnement par le Formateur (`est_traite = true`, `traite_le = now()`),
     * repasse automatiquement une tâche `BESOIN_AIDE` à `IN_PROGRESS` (« En cours »),
     * et invalide immédiatement le cache `PkgStatistiques` (`accompagnements`, `taches`).
     *
     * @throws AuthorizationException|BlException
     */
    public function marquerAccompagnementTraite(int $realisationTacheId, $user): array
    {
        $rt = $this->loadRealisationTacheForAction($realisationTacheId);
        $this->assertUserCanActOnTask($rt, $user, true, ['edit-suiviAccompagnement']);

        $now = now();
        $table = $this->getSuiviAccompagnementTable();

        if ($table) {
            $hasEstTraite = Schema::hasColumn($table, 'est_traite');
            $hasTraiteLe = Schema::hasColumn($table, 'traite_le');

            $update = ['est_resolu' => 1, 'updated_at' => $now];
            if ($hasEstTraite) {
                $update['est_traite'] = 1;
            }
            if ($hasTraiteLe) {
                $update['traite_le'] = $now;
            }
            if (DB::table($table)->where('realisation_tache_id', $rt->id)->exists()) {
                DB::table($table)->where('realisation_tache_id', $rt->id)->update($update);
            } else {
                $formateurId = $rt->realisationProjet?->affectationProjet?->projet?->formateur_id
                    ?? $rt->etatRealisationTache?->formateur_id ?? $user?->formateur?->id ?? 1;
                DB::table($table)->insert(array_merge($update, [
                    'realisation_tache_id' => $rt->id,
                    'formateur_id' => $formateurId,
                    'type_remediation' => 'INDIVIDUELLE',
                    'diagnostic' => 'Accompagnement traité par le formateur',
                    'reference' => 'SUIVI_' . $rt->id . '_' . date('Ymd') . '_' . uniqid(),
                    'created_at' => $now,
                ]));
            }
        }

        // Retour logique automatique à « En cours » (`IN_PROGRESS`) si la tâche était encore en `BESOIN_AIDE`
        $currentCode = optional($rt->etatRealisationTache?->workflowTache)->code;
        if ($currentCode === WorkflowTacheEnum::BESOIN_AIDE->value) {
            $etatInProgress = $this->resolveEtatByWorkflowCode($rt, WorkflowTacheEnum::IN_PROGRESS->value);
            $payload = ['etat_realisation_tache_id' => $etatInProgress->id];
            if (is_null($rt->dateDebut)) {
                $payload['dateDebut'] = $now;
            }
            $this->update($rt->id, $payload);
        }

        HistoriqueRealisationTache::create([
            'realisation_tache_id' => $rt->id,
            'dateModification' => $now,
            'changement' => self::HISTORIQUE_TAG_ACCOMPAGNEMENT_TRAITE . ' Accompagnement marqué comme traité par le formateur.',
            'user_id' => $user?->id,
            'isFeedback' => false,
        ]);

        // Invalidation immédiate obligatoire car `suivi_accompagnements` est mis à jour via `DB::table(...)`
        $this->invalidateAccompagnementStats($rt);

        $apprenantUserId = $rt->realisationProjet?->apprenant?->user_id;
        if ($apprenantUserId) {
            $tacheTitre = \Modules\PkgCreationTache\Models\Tache::formatDisplayTitle($rt->tache?->titre) ?: (string) __('Tâche');
            app(NotificationService::class)->notifyLearnerSafe(
                (int) $apprenantUserId,
                __('Accompagnement traité : :titre', ['titre' => $tacheTitre]),
                __('Votre demande d’aide sur la tâche « :titre » a été traitée par votre formateur.', ['titre' => $tacheTitre]),
                ['lien' => NotificationService::realisationTacheLink((int) $rt->id), 'realisationTache' => (int) $rt->id],
                NotificationType::ACCOMPAGNEMENT_TRAITE->value,
                NotificationService::PRIORITY_HIGH,
                true,
                "accompagnement_traite:{$rt->id}"
            );
        }

        return [
            'realisation_tache' => $rt->fresh(['etatRealisationTache.workflowTache']),
            'est_traite' => true,
            'traite_le' => $now->toDateTimeString(),
        ];
    }

    /**
     * Réouvre un suivi précédemment marqué Traité (`est_traite = false`, `traite_le = null`).
     *
     * @throws AuthorizationException|BlException
     */
    public function reouvrirAccompagnement(int $realisationTacheId, $user): array
    {
        $rt = $this->loadRealisationTacheForAction($realisationTacheId);
        $this->assertUserCanActOnTask($rt, $user, true, ['edit-suiviAccompagnement']);

        $now = now();
        $table = $this->getSuiviAccompagnementTable();

        if ($table) {
            $hasEstTraite = Schema::hasColumn($table, 'est_traite');
            $hasTraiteLe = Schema::hasColumn($table, 'traite_le');

            $update = ['est_resolu' => 0, 'updated_at' => $now];
            if ($hasEstTraite) {
                $update['est_traite'] = 0;
            }
            if ($hasTraiteLe) {
                $update['traite_le'] = null;
            }
            DB::table($table)->where('realisation_tache_id', $rt->id)->update($update);
        }

        HistoriqueRealisationTache::create([
            'realisation_tache_id' => $rt->id,
            'dateModification' => $now,
            'changement' => self::HISTORIQUE_TAG_ACCOMPAGNEMENT_REOUVERT . ' Accompagnement réouvert par le formateur.',
            'user_id' => $user?->id,
            'isFeedback' => false,
        ]);

        $this->invalidateAccompagnementStats($rt);

        return [
            'realisation_tache' => $rt->fresh(['etatRealisationTache.workflowTache']),
            'est_traite' => false,
        ];
    }

    /**
     * Invalide les compteurs `StatVersionResolver` impactés par une mutation SQL directe sur `suivi_accompagnements`.
     */
    protected function invalidateAccompagnementStats(RealisationTache $rt): void
    {
        $resolver = app(StatVersionResolver::class);
        $groupeId = $rt->realisationProjet?->affectationProjet?->groupe_id;
        $groupeId = $groupeId ? (int) $groupeId : null;

        foreach (['accompagnements', 'taches'] as $domain) {
            $resolver->bump($domain, null);
            $resolver->bump($domain . ':force', null);
            if ($groupeId !== null) {
                $resolver->bump($domain, $groupeId);
            }
        }
        app(\Modules\PkgStatistiques\Services\StatEngine::class)->resetRequestMemo();
    }

    /**
     * Permet au Formateur de passer directement une tâche en cours (`IN_PROGRESS`) depuis le widget `W-06`
     * sans clôturer un suivi d'accompagnement éventuellement ouvert.
     *
     * @throws AuthorizationException|BlException
     */
    public function mettreEnCoursDepuisWidget(int $realisationTacheId, $user): RealisationTache
    {
        $rt = $this->loadRealisationTacheForAction($realisationTacheId);
        $this->assertUserCanActOnTask($rt, $user, true, ['edit-realisationTache', 'edit-suiviAccompagnement']);

        $currentCode = optional($rt->etatRealisationTache?->workflowTache)->code;
        if (in_array($currentCode, WorkflowTacheEnum::validatedValues(), true)) {
            throw new BlException(__('Impossible de repasser en cours une tâche déjà validée.'));
        }
        if ($currentCode === WorkflowTacheEnum::IN_PROGRESS->value) {
            return $rt;
        }

        $etatInProgress = $this->resolveEtatByWorkflowCode($rt, WorkflowTacheEnum::IN_PROGRESS->value);
        $payload = ['etat_realisation_tache_id' => $etatInProgress->id];
        if (is_null($rt->dateDebut)) {
            $payload['dateDebut'] = now();
        }

        $this->update($rt->id, $payload);

        HistoriqueRealisationTache::create([
            'realisation_tache_id' => $rt->id,
            'dateModification' => now(),
            'changement' => self::HISTORIQUE_TAG_ACTION_EN_COURS . ' Passage à En cours depuis le widget Besoin d\'aide & Blocages.',
            'user_id' => $user?->id,
            'isFeedback' => false,
        ]);

        $this->invalidateAccompagnementStats($rt);

        $apprenantUserId = $rt->realisationProjet?->apprenant?->user_id;
        if ($apprenantUserId) {
            $tacheTitre = \Modules\PkgCreationTache\Models\Tache::formatDisplayTitle($rt->tache?->titre) ?: (string) __('Tâche');
            app(NotificationService::class)->notifyLearnerSafe(
                (int) $apprenantUserId,
                __('Tâche remise en cours : :titre', ['titre' => $tacheTitre]),
                __('Votre formateur a remis votre tâche « :titre » à l’état En cours.', ['titre' => $tacheTitre]),
                ['lien' => NotificationService::realisationTacheLink((int) $rt->id), 'realisationTache' => (int) $rt->id],
                NotificationType::ACCOMPAGNEMENT_TRAITE->value,
                NotificationService::PRIORITY_HIGH,
                true,
                "accompagnement_encours:{$rt->id}"
            );
        }

        return $rt->fresh(['etatRealisationTache.workflowTache']);
    }

    /**
     * Retourne la liste récente des accompagnements marqués Traités sur le périmètre actif.
     *
     * @param array<string, mixed> $scopeFilters
     * @return array{count: int, total_count: int, items: array<int, array<string, mixed>>}
     */
    public function getSuivisAccompagnementsTraites(?int $formateurId = null, array $scopeFilters = [], int $limit = 20): array
    {
        $suiviTable = $this->getSuiviAccompagnementTable();
        if (!$suiviTable) {
            return ['count' => 0, 'total_count' => 0, 'items' => []];
        }

        $flagCol = Schema::hasColumn($suiviTable, 'est_traite') ? 'est_traite' : 'est_resolu';
        $hasTraiteLe = Schema::hasColumn($suiviTable, 'traite_le');

        $baseQuery = DB::table("{$suiviTable} as sa")
            ->join('realisation_taches as rt', 'rt.id', '=', 'sa.realisation_tache_id')
            ->join('realisation_projets as rp', 'rp.id', '=', 'rt.realisation_projet_id')
            ->join('affectation_projets as ap', 'ap.id', '=', 'rp.affectation_projet_id')
            ->join('projets as p', 'p.id', '=', 'ap.projet_id')
            ->join('apprenants as a', 'a.id', '=', 'rp.apprenant_id')
            ->join('taches as t', 't.id', '=', 'rt.tache_id')
            ->leftJoin('etat_realisation_taches as ert', 'ert.id', '=', 'rt.etat_realisation_tache_id')
            ->leftJoin('workflow_taches as wt', 'wt.id', '=', 'ert.workflow_tache_id')
            ->where("sa.{$flagCol}", 1)
            ->where('a.actif', 1);

        if ($formateurId !== null) {
            $baseQuery->where('p.formateur_id', $formateurId);
        }
        if (!empty($scopeFilters['groupe_ids'])) {
            $baseQuery->whereIn('ap.groupe_id', array_map('intval', $scopeFilters['groupe_ids']));
        }
        if (!empty($scopeFilters['projet_ids'])) {
            $baseQuery->whereIn('ap.projet_id', array_map('intval', $scopeFilters['projet_ids']));
        }

        $totalCount = (clone $baseQuery)->distinct('sa.realisation_tache_id')->count('sa.realisation_tache_id');
        if ($totalCount === 0) {
            return ['count' => 0, 'total_count' => 0, 'items' => []];
        }

        $orderExpr = $hasTraiteLe ? 'COALESCE(sa.traite_le, sa.updated_at, sa.created_at)' : 'COALESCE(sa.updated_at, sa.created_at)';

        $rows = $baseQuery
            ->select([
                'sa.id as suivi_id',
                'sa.realisation_tache_id',
                $hasTraiteLe ? 'sa.traite_le' : 'sa.updated_at as traite_le',
                'sa.updated_at as suivi_updated_at',
                'rt.tache_id',
                'rp.affectation_projet_id',
                'rp.apprenant_id',
                'a.nom as apprenant_nom',
                'a.prenom as apprenant_prenom',
                't.ordre as tache_ordre',
                't.titre as tache_titre',
                'p.titre as projet_titre',
                'wt.code as wf_code',
                'ert.nom as etat_nom',
            ])
            ->orderByRaw("{$orderExpr} DESC")
            ->orderByDesc('sa.id')
            ->limit($limit * 2)
            ->get();

        $rtIds = $rows->pluck('realisation_tache_id')->unique()->values()->all();
        $historiesByRt = !empty($rtIds)
            ? HistoriqueRealisationTache::query()
                ->whereIn('realisation_tache_id', $rtIds)
                ->latest('dateModification')
                ->latest('id')
                ->get()
                ->groupBy('realisation_tache_id')
            : collect();

        $items = [];
        $seenRtIds = [];
        foreach ($rows as $row) {
            $rtId = (int) $row->realisation_tache_id;
            if (isset($seenRtIds[$rtId])) {
                continue;
            }
            $seenRtIds[$rtId] = true;

            $historiesText = ($historiesByRt->get($rtId) ?? collect())
                ->take(5)
                ->pluck('changement')
                ->implode(' ');

            if (Str::contains($historiesText, self::HISTORIQUE_TAG_AUTO_POST_LC)) {
                $source = 'Auto post-Validation Live Coding';
            } elseif (Str::contains($historiesText, self::HISTORIQUE_TAG_DEMANDE_APPRENANT)) {
                $source = 'Demande Apprenant';
            } else {
                $source = 'Accompagnement Formateur';
            }

            $traiteRaw = $row->traite_le ?: $row->suivi_updated_at;
            $traiteCarbon = $traiteRaw ? Carbon::parse($traiteRaw) : null;
            $nom = trim(($row->apprenant_nom ?? '') . ' ' . ($row->apprenant_prenom ?? '')) ?: 'Apprenant';

            $items[] = [
                'realisation_tache_id' => $rtId,
                'tache_id' => (int) $row->tache_id,
                'affectation_projet_id' => (int) $row->affectation_projet_id,
                'apprenant_id' => (int) $row->apprenant_id,
                'apprenant_nom' => $nom,
                'tache_ordre' => $row->tache_ordre !== null ? (int) $row->tache_ordre : null,
                'tache_titre' => \Modules\PkgCreationTache\Models\Tache::formatDisplayTitle($row->tache_titre ?? 'Tâche') ?: 'Tâche',
                'projet_titre' => $row->projet_titre ?? '-',
                'etat_code' => $row->wf_code,
                'etat_nom' => $row->etat_nom ?? $row->wf_code,
                'source' => $source,
                'traite_le' => $traiteCarbon?->toDateTimeString(),
                'traite_le_label' => $traiteCarbon ? $traiteCarbon->format('d/m H:i') : '—',
            ];

            if (count($items) >= $limit) {
                break;
            }
        }

        return [
            'count' => count($items),
            'total_count' => $totalCount,
            'items' => $items,
        ];
    }
}
