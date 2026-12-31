<?php

namespace Modules\PkgRealisationTache\Services\Traits\TacheAffectation;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\Core\App\Exceptions\BlException;
use Modules\PkgApprentissage\Models\RealisationCompetence;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgNotification\Enums\NotificationType;
use Modules\PkgNotification\Services\NotificationService;
use Modules\PkgRealisationProjets\Models\AffectationProjet;
use Modules\PkgRealisationTache\App\Enums\WorkflowTacheEnum;
use Modules\PkgRealisationTache\Models\HistoriqueRealisationTache;
use Modules\PkgRealisationTache\Models\RealisationTache;
use Modules\PkgRealisationTache\Services\RealisationTacheService;

/**
 * Trait dédié au repli d'encadrement actif (N2 Prototype / Live Coding, N3 Réalisation, ou post-LC)
 * lorsque aucune tâche pré-Live Coding N1 n'est sélectionnée sur l'affectation.
 */
trait TacheAffectationEncadrementWidgetTrait
{
    /**
     * Retourne les tâches en cours d'encadrement :
     * - Priorité 1 : tâches pré-Live Coding N1 (`getLiveCodingTutorielActif`).
     * - Priorité 2 : pour chaque affectation active non couverte, tâches ayant des apprenants actifs
     *   (`IN_LIVE_CODING`, `READY_FOR_LIVE_CODING`, `IN_PROGRESS`, `PAUSED`).
     *
     * @param array<string, mixed> $scopeFilters
     * @return array<string, mixed>
     */
    /**
     * Charge en une requête SQL légère les lignes utiles de `realisation_taches` par `tache_affectation_id`,
     * sans déclencher le chargement Eloquent global `$with` de `RealisationTache`.
     *
     * @param array<int, int> $tacheAffectationIds
     * @return array<int, array<int, \stdClass>>
     */
    protected function loadRealisationTacheSummariesByTaIds(array $tacheAffectationIds): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $tacheAffectationIds))));
        if (empty($ids)) {
            return [];
        }

        $rows = DB::table('realisation_taches as rt')
            ->join('realisation_projets as rp', 'rp.id', '=', 'rt.realisation_projet_id')
            ->join('apprenants as a', 'a.id', '=', 'rp.apprenant_id')
            ->leftJoin('etat_realisation_taches as ert', 'ert.id', '=', 'rt.etat_realisation_tache_id')
            ->leftJoin('workflow_taches as wt', 'wt.id', '=', 'ert.workflow_tache_id')
            ->whereIn('rt.tache_affectation_id', $ids)
            ->where('a.actif', true)
            ->select([
                'rt.id',
                'rt.tache_affectation_id',
                'rt.realisation_projet_id',
                'rt.is_live_coding',
                'rt.dateDebut',
                'rt.created_at',
                'a.id as apprenant_id',
                'a.user_id as apprenant_user_id',
                'a.nom as apprenant_nom',
                'a.prenom as apprenant_prenom',
                'ert.nom as etat_nom',
                'wt.code as etat_code',
            ])
            ->get();

        $grouped = [];
        foreach ($rows as $row) {
            $taId = (int) $row->tache_affectation_id;
            $grouped[$taId][] = $row;
        }

        return $grouped;
    }

    /**
     * Agrège en SQL le nombre total et validé de tâches par `realisation_projet_id`.
     *
     * @param array<int, int> $realisationProjetIds
     * @return array<int, array{total: int, valides: int}>
     */
    protected function loadProjetTacheCountsByRpIds(array $realisationProjetIds): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $realisationProjetIds))));
        if (empty($ids)) {
            return [];
        }

        $validatedSql = WorkflowTacheEnum::toSqlInList([
            WorkflowTacheEnum::APPROVED,
            WorkflowTacheEnum::VALIDE_INTERMEDIAIRE,
        ]);

        $rows = DB::table('realisation_taches as rt')
            ->leftJoin('etat_realisation_taches as ert', 'ert.id', '=', 'rt.etat_realisation_tache_id')
            ->leftJoin('workflow_taches as wt', 'wt.id', '=', 'ert.workflow_tache_id')
            ->whereIn('rt.realisation_projet_id', $ids)
            ->groupBy('rt.realisation_projet_id')
            ->selectRaw("rt.realisation_projet_id as rp_id, COUNT(*) as total_cnt, SUM(CASE WHEN wt.code IN ({$validatedSql}) THEN 1 ELSE 0 END) as valides_cnt")
            ->get();

        $map = [];
        foreach ($rows as $row) {
            $map[(int) $row->rp_id] = [
                'total' => (int) ($row->total_cnt ?? 0),
                'valides' => (int) ($row->valides_cnt ?? 0),
            ];
        }

        return $map;
    }

    /**
     * Agrège en SQL le premier horodatage de modification par `realisation_tache_id`.
     *
     * @param array<int, int> $rtIds
     * @return array<int, string>
     */
    protected function loadFirstHistoriqueDatesByRtIds(array $rtIds): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $rtIds))));
        if (empty($ids)) {
            return [];
        }

        return HistoriqueRealisationTache::query()
            ->whereIn('realisation_tache_id', $ids)
            ->whereNotNull('dateModification')
            ->groupBy('realisation_tache_id')
            ->selectRaw('realisation_tache_id, MIN(dateModification) as first_date')
            ->pluck('first_date', 'realisation_tache_id')
            ->all();
    }

    /**
     * @param array<int, int> $apprenantIds
     * @return array<int, float>
     */
    protected function loadCompetencesPctByApprenantIds(array $apprenantIds): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $apprenantIds))));
        if (empty($ids)) {
            return [];
        }

        return RealisationCompetence::query()
            ->whereIn('apprenant_id', $ids)
            ->selectRaw('apprenant_id, AVG(COALESCE(progression_cache, 0)) as avg_pct')
            ->groupBy('apprenant_id')
            ->pluck('avg_pct', 'apprenant_id')
            ->all();
    }

    public function getEncadrementTachesActives(?int $formateurId = null, array $scopeFilters = []): array
    {
        $memoKey = self::currentRequestMemoKey('enc_actives', [$formateurId, $scopeFilters]);
        if (array_key_exists($memoKey, self::$widgetRequestMemo)) {
            return self::$widgetRequestMemo[$memoKey];
        }

        $this->traiterPlanificationEtAlertesLiveCodingFormateur(null, $formateurId);

        $lcStats = $this->getLiveCodingTutorielActif($formateurId, null, $scopeFilters, true);
        $items = array_map(static function (array $item): array {
            $realisations = $item['realisations_tache'] ?? [];
            $item['mode'] = 'live_coding_n1';
            $item['parcours_code'] = 'N1';
            $item['in_live_coding_count'] = count(array_filter(
                $realisations,
                static fn (array $r): bool => in_array($r['etat_code'] ?? '', WorkflowTacheEnum::liveCodingValues(), true)
            ));
            $item['in_progress_count'] = count(array_filter(
                $realisations,
                static fn (array $r): bool => ($r['etat_code'] ?? '') === WorkflowTacheEnum::IN_PROGRESS->value
            ));
            $item['paused_count'] = count(array_filter(
                $realisations,
                static fn (array $r): bool => ($r['etat_code'] ?? '') === WorkflowTacheEnum::PAUSED->value
            ));

            return $item;
        }, $lcStats['items'] ?? []);

        $coveredAffIds = array_values(array_unique(array_filter(array_column($items, 'affectation_projet_id'))));

        $activeAffQuery = AffectationProjet::query()
            ->whereHas('realisationProjets', function ($q) {
                $q->where(function ($sub) {
                    $sub->whereNull('etats_realisation_projet_id')
                        ->orWhereHas('etatsRealisationProjet', fn ($eq) => $eq->where('code', '!=', 'DONE'));
                });
            });

        if ($formateurId !== null) {
            $activeAffQuery->whereHas('projet', fn ($q) => $q->where('formateur_id', $formateurId));
        }
        if (!empty($scopeFilters['groupe_ids'])) {
            $activeAffQuery->whereIn('groupe_id', $scopeFilters['groupe_ids']);
        }
        if (!empty($scopeFilters['projet_ids'])) {
            $activeAffQuery->whereIn('projet_id', $scopeFilters['projet_ids']);
        }
        if (!empty($coveredAffIds)) {
            $activeAffQuery->whereNotIn('id', $coveredAffIds);
        }

        $uncoveredAffIds = $activeAffQuery->pluck('id')->all();
        if (empty($uncoveredAffIds)) {
            return self::$widgetRequestMemo[$memoKey] = [
                'has_live_coding_tasks' => !empty($items),
                'active_count' => $lcStats['active_count'] ?? 0,
                'seuil_atteint_count' => $lcStats['seuil_atteint_count'] ?? 0,
                'items' => $items,
            ];
        }

        $activeCodes = WorkflowTacheEnum::encadrementActiveValues();
        $candidateTas = $this->model->newQuery()
            ->with([
                'tache:id,ordre,titre,chapitre_id,phase_evaluation_id,phase_projet_id,seuil_live_coding,is_live_coding_task',
                'tache.chapitre:id,code,reference,nom,lien',
                'tache.phaseEvaluation:id,code',
                'tache.phaseProjet:id,code',
                'affectationProjet:id,projet_id,groupe_id,seuil_live_coding',
                'affectationProjet.projet:id,titre',
                'affectationProjet.groupe:id,code,nom',
            ])
            ->whereIn('affectation_projet_id', $uncoveredAffIds)
            ->whereHas('realisationTaches.etatRealisationTache.workflowTache', fn ($q) => $q->whereIn('code', $activeCodes))
            ->get();

        if ($candidateTas->isEmpty()) {
            return self::$widgetRequestMemo[$memoKey] = [
                'has_live_coding_tasks' => !empty($items),
                'active_count' => $lcStats['active_count'] ?? 0,
                'seuil_atteint_count' => $lcStats['seuil_atteint_count'] ?? 0,
                'items' => $items,
            ];
        }

        $rtsByTaId = $this->loadRealisationTacheSummariesByTaIds($candidateTas->pluck('id')->all());
        $hasProjetFilter = !empty($scopeFilters['projet_ids']);

        $selectedEntriesList = [];
        $groupedCandidates = $candidateTas->groupBy('affectation_projet_id');
        foreach ($groupedCandidates as $affTas) {
            $scored = $affTas->map(function ($ta) use ($rtsByTaId) {
                $rtRows = $rtsByTaId[(int) $ta->id] ?? [];
                $lcCount = 0;
                $ipCount = 0;
                $pausedCount = 0;
                foreach ($rtRows as $r) {
                    $c = $r->etat_code ?? '';
                    if (in_array($c, WorkflowTacheEnum::liveCodingValues(), true)) {
                        $lcCount++;
                    } elseif ($c === WorkflowTacheEnum::IN_PROGRESS->value) {
                        $ipCount++;
                    } elseif ($c === WorkflowTacheEnum::PAUSED->value) {
                        $pausedCount++;
                    }
                }

                return [
                    'ta' => $ta,
                    'rtRows' => $rtRows,
                    'lc_count' => $lcCount,
                    'ip_count' => $ipCount,
                    'paused_count' => $pausedCount,
                    'score' => [$lcCount + $ipCount, $lcCount, $pausedCount, -((int) ($ta->tache?->ordre ?? 9999))],
                ];
            })->sort(fn ($a, $b) => $b['score'] <=> $a['score'])->values();

            $picked = $hasProjetFilter
                ? $scored->filter(fn ($entry) => ($entry['lc_count'] + $entry['ip_count']) > 0)->take(3)
                : $scored->take(1);

            if ($picked->isEmpty()) {
                $picked = $scored->take(1);
            }

            foreach ($picked as $entry) {
                $selectedEntriesList[] = $entry;
            }
        }

        $selectedRtIds = [];
        $selectedRpIds = [];
        $selectedApprenantIds = [];
        foreach ($selectedEntriesList as $entry) {
            foreach ($entry['rtRows'] as $rtRow) {
                $selectedRtIds[] = (int) $rtRow->id;
                if (!empty($rtRow->realisation_projet_id)) {
                    $selectedRpIds[] = (int) $rtRow->realisation_projet_id;
                }
                if (!empty($rtRow->apprenant_id)) {
                    $selectedApprenantIds[] = (int) $rtRow->apprenant_id;
                }
            }
        }

        $competencesPctByApprenant = $this->loadCompetencesPctByApprenantIds($selectedApprenantIds);
        $firstInProgressHist = $this->loadFirstHistoriqueDatesByRtIds($selectedRtIds);
        $projetTacheCounts = $this->loadProjetTacheCountsByRpIds($selectedRpIds);

        $realisationTacheService = app(RealisationTacheService::class);
        $etatsExclus = WorkflowTacheEnum::excludedFromProgressionValues();
        $etatsRealises = WorkflowTacheEnum::completedForProgressionValues();

        foreach ($selectedEntriesList as $entry) {
            $ta = $entry['ta'];
            $rtRows = $entry['rtRows'];
            $activesCount = 0;
            $realiseesCount = 0;

            foreach ($rtRows as $rt) {
                $code = $rt->etat_code ?? WorkflowTacheEnum::TODO->value;
                if (!in_array($code, $etatsExclus, true)) {
                    $activesCount++;
                    if (in_array($code, $etatsRealises, true)) {
                        $realiseesCount++;
                    }
                }
            }

            $progression = $activesCount > 0 ? round(($realiseesCount / $activesCount) * 100, 1) : 0.0;
            $parcours = $realisationTacheService->resolveParcoursNiveau($ta->tache);

            $realisationsTache = [];
            foreach ($rtRows as $rt) {
                $code = $rt->etat_code ?? WorkflowTacheEnum::TODO->value;
                $etatNom = $rt->etat_nom ?? $code;
                $aid = $rt->apprenant_id ? (int) $rt->apprenant_id : null;
                $rtId = (int) $rt->id;
                $rpId = (int) ($rt->realisation_projet_id ?? 0);
                $debutRaw = $rt->dateDebut ?? ($firstInProgressHist[$rtId] ?? $rt->created_at);
                $debutCarbon = $debutRaw ? Carbon::parse($debutRaw) : null;

                $counts = $projetTacheCounts[$rpId] ?? ['total' => 0, 'valides' => 0];
                $totalProjetTaches = $counts['total'];
                $validesProjetTaches = $counts['valides'];

                $compPct = ($aid && isset($competencesPctByApprenant[$aid]))
                    ? (int) round((float) $competencesPctByApprenant[$aid])
                    : null;

                $etatOrder = match ($code) {
                    WorkflowTacheEnum::IN_LIVE_CODING->value, WorkflowTacheEnum::READY_FOR_LIVE_CODING->value, WorkflowTacheEnum::A_VALIDER_LIVE_CODING->value => 0,
                    WorkflowTacheEnum::IN_PROGRESS->value => 1,
                    WorkflowTacheEnum::TO_APPROVE->value, WorkflowTacheEnum::EN_EVALUATION->value => 2,
                    WorkflowTacheEnum::PAUSED->value, WorkflowTacheEnum::BESOIN_AIDE->value, WorkflowTacheEnum::REVISION_NECESSAIRE->value => 3,
                    WorkflowTacheEnum::TODO->value, WorkflowTacheEnum::ABSENT->value => 4,
                    default => 5,
                };

                $realisationsTache[] = [
                    'realisation_tache_id' => $rtId,
                    'apprenant_id' => $aid,
                    'apprenant_user_id' => $rt->apprenant_user_id ? (int) $rt->apprenant_user_id : null,
                    'apprenant_nom' => trim(($rt->apprenant_nom ?? '') . ' ' . ($rt->apprenant_prenom ?? '')) ?: 'Apprenant',
                    'etat_code' => $code,
                    'etat_nom' => $etatNom,
                    'etat_order' => $etatOrder,
                    'is_presenter' => (bool) $rt->is_live_coding || in_array($code, WorkflowTacheEnum::liveCodingValues(), true),
                    'date_debut_ts' => $debutCarbon?->timestamp ?? PHP_INT_MAX,
                    'date_debut_label' => $debutCarbon ? $debutCarbon->format('d/m H:i') : '—',
                    'taches_validees_projet' => $validesProjetTaches . ' / ' . $totalProjetTaches,
                    'progression_competence_pct' => $compPct,
                ];
            }

            usort($realisationsTache, static function (array $a, array $b): int {
                if ($a['etat_order'] !== $b['etat_order']) {
                    return $a['etat_order'] <=> $b['etat_order'];
                }

                return $a['date_debut_ts'] <=> $b['date_debut_ts'];
            });

            $items[] = [
                'mode' => 'encadrement_actif',
                'parcours_code' => $parcours['parcours_code'],
                'tache_affectation_id' => $ta->id,
                'affectation_projet_id' => $ta->affectation_projet_id,
                'tache_id' => $ta->tache_id,
                'tache_ordre' => $ta->tache?->ordre !== null ? (int) $ta->tache->ordre : null,
                'tuto_slug' => $this->resolveTutoSlug($ta->tache),
                'tache_titre' => $ta->tache?->titre ?? 'Tâche en cours',
                'tuto_url' => $ta->tache?->chapitre?->lien ?: null,
                'projet_id' => $ta->affectationProjet?->projet_id,
                'projet_titre' => $ta->affectationProjet?->projet?->titre ?? '-',
                'groupe_id' => $ta->affectationProjet?->groupe_id,
                'groupe_nom' => $ta->affectationProjet?->groupe?->code ?? ($ta->affectationProjet?->groupe?->nom ?? '-'),
                'actives_count' => $activesCount,
                'realisees_count' => $realiseesCount,
                'progression' => $progression,
                'seuil' => $ta->getSeuilLiveCoding(),
                'seuil_atteint' => false,
                'manquants_pour_seuil' => 0,
                'is_live_coding_task' => (bool) ($ta->tache?->is_live_coding_task ?? false),
                'date_live_coding_planifiee_hhmm' => $this->getDatePlanifieeHhmm($ta),
                'is_running' => $entry['lc_count'] > 0,
                'is_collectif_valide' => false,
                'selected_realisation_tache_id' => null,
                'selected_apprenant_nom' => null,
                'selected_statut_code' => null,
                'in_live_coding_count' => $entry['lc_count'],
                'in_progress_count' => $entry['ip_count'],
                'paused_count' => $entry['paused_count'],
                'apprenants_en_cours' => $realisationsTache,
                'realisations_tache' => $realisationsTache,
            ];
        }

        return self::$widgetRequestMemo[$memoKey] = [
            'has_live_coding_tasks' => !empty($items),
            'active_count' => ($lcStats['active_count'] ?? 0) + count(array_filter($items, fn ($i) => ($i['mode'] ?? '') === 'encadrement_actif')),
            'seuil_atteint_count' => $lcStats['seuil_atteint_count'] ?? 0,
            'items' => $items,
        ];
    }

    /**
     * Met à jour le seuil Live Coding d'une TacheAffectation depuis le widget d'encadrement
     * puis recalcule la progression et lance le Live Coding si le seuil est atteint.
     *
     * @return array<string, mixed>
     */
    public function updateSeuilLiveCodingDepuisWidget(int $tacheAffectationId, int $seuil, $user): array
    {
        if (!$user) {
            throw new AuthorizationException(__('Authentification requise.'));
        }

        if ($seuil < 0 || $seuil > 100) {
            throw new BlException(__('Le seuil Live Coding doit être compris entre 0 et 100 %.'));
        }

        $ta = $this->model->newQuery()
            ->with(['tache', 'affectationProjet.projet', 'realisationTaches.etatRealisationTache.workflowTache'])
            ->find($tacheAffectationId);

        if (!$ta) {
            throw new BlException(__('Affectation de tâche introuvable.'));
        }

        if (!$user->hasRole('root')) {
            if (!$user->can('edit-tacheAffectation')) {
                throw new AuthorizationException(__("Vous n'êtes pas autorisé à modifier le seuil Live Coding de cette tâche."));
            }

            $scope = app(\Modules\PkgWidgets\Services\WidgetActionAuthorizer::class)->resolveDataScope($user);
            if ($scope['mode'] === 'apprenant') {
                throw new AuthorizationException(__("Vous n'êtes pas autorisé à modifier le seuil Live Coding de cette tâche."));
            }

            if ($scope['mode'] === 'formateur') {
                $ownerFormateurId = $ta->affectationProjet?->projet?->formateur_id;
                if (!$scope['formateur_id'] || ($ownerFormateurId && (int) $scope['formateur_id'] !== (int) $ownerFormateurId)) {
                    throw new AuthorizationException(__("Vous n'êtes pas autorisé à modifier le seuil Live Coding de cette tâche."));
                }
            }
        }

        if (!$ta->tache?->is_live_coding_task) {
            throw new BlException(__("Cette tâche n'est pas configurée pour le Live Coding."));
        }

        $ta->update(['seuil_live_coding' => $seuil]);
        $ta->load(['tache', 'affectationProjet.projet', 'realisationTaches.etatRealisationTache.workflowTache']);

        $this->mettreAjourTacheProgression($ta);
        $ta->load(['tache', 'affectationProjet.projet', 'realisationTaches.etatRealisationTache.workflowTache']);
        $this->lancerLiveCodingSiEligible($ta);
        $ta->refresh();
        self::flushWidgetMemoCache();

        $isLaunched = $ta->realisationTaches()->where('is_live_coding', true)->exists();
        $selectedApprenant = is_array($ta->apprenant_live_coding_cache)
            ? ($ta->apprenant_live_coding_cache['apprenant'] ?? null)
            : null;

        return [
            'tache_affectation' => $ta,
            'seuil' => $ta->getSeuilLiveCoding(),
            'progression' => (float) ($ta->pourcentage_realisation_cache ?? 0),
            'live_coding_lance' => $isLaunched,
            'selected_apprenant' => $selectedApprenant,
        ];
    }

    /**
     * Planifie l'heure/minute du passage en Live Coding, lance immédiatement la sélection
     * ou désigne explicitement un apprenant depuis le widget d'encadrement.
     *
     * @return array<string, mixed>
     */
    public function planifierOuLancerLiveCodingDepuisWidget(
        int $tacheAffectationId,
        ?string $heureMinute,
        bool $clearSchedule,
        bool $lancerMaintenant,
        ?int $selectedRealisationTacheId,
        $user
    ): array {
        if (!$user) {
            throw new AuthorizationException(__('Authentification requise.'));
        }

        $ta = $this->model->newQuery()
            ->with(['tache', 'affectationProjet.projet', 'realisationTaches.etatRealisationTache.workflowTache'])
            ->find($tacheAffectationId);

        if (!$ta) {
            throw new BlException(__('Affectation de tâche introuvable.'));
        }

        if (!$user->hasRole('root')) {
            if (!$user->can('edit-tacheAffectation')) {
                throw new AuthorizationException(__("Vous n'êtes pas autorisé à piloter le Live Coding de cette tâche."));
            }

            $scope = app(\Modules\PkgWidgets\Services\WidgetActionAuthorizer::class)->resolveDataScope($user);
            if ($scope['mode'] === 'apprenant') {
                throw new AuthorizationException(__("Vous n'êtes pas autorisé à piloter le Live Coding de cette tâche."));
            }

            if ($scope['mode'] === 'formateur') {
                $ownerFormateurId = $ta->affectationProjet?->projet?->formateur_id;
                if (!$scope['formateur_id'] || ($ownerFormateurId && (int) $scope['formateur_id'] !== (int) $ownerFormateurId)) {
                    throw new AuthorizationException(__("Vous n'êtes pas autorisé à piloter le Live Coding de cette tâche."));
                }
            }
        }

        $hasPlanCol = Schema::hasColumn('tache_affectations', 'date_live_coding_planifiee');
        if ($hasPlanCol) {
            if ($clearSchedule) {
                $ta->update(['date_live_coding_planifiee' => null]);
            } elseif ($heureMinute !== null && trim($heureMinute) !== '') {
                $scheduledAt = Carbon::today()->setTimeFromTimeString(trim($heureMinute));
                $ta->update(['date_live_coding_planifiee' => $scheduledAt]);
            }
        }

        if ($selectedRealisationTacheId !== null) {
            $targetRt = RealisationTache::with(['etatRealisationTache.workflowTache', 'realisationProjet.apprenant'])
                ->where('tache_affectation_id', $ta->id)
                ->find($selectedRealisationTacheId);

            if (!$targetRt) {
                throw new BlException(__('Réalisation de tâche introuvable pour cette affectation.'));
            }
            $this->assignLiveCodingPresenter($ta, $targetRt);
        } elseif ($lancerMaintenant || ($hasPlanCol && !empty($ta->date_live_coding_planifiee) && Carbon::parse($ta->date_live_coding_planifiee)->lte(now()))) {
            $this->mettreAjourTacheProgression($ta);
            $ta->load(['tache', 'affectationProjet.projet', 'realisationTaches.etatRealisationTache.workflowTache']);
            $this->lancerLiveCodingSiEligible($ta, true);
        }

        $ta->refresh();
        self::flushWidgetMemoCache();
        $isLaunched = $ta->realisationTaches()
            ->where(function ($q) {
                $q->where('is_live_coding', true)
                    ->orWhereHas('etatRealisationTache.workflowTache', fn ($wf) => $wf->whereIn('code', WorkflowTacheEnum::liveCodingValues()));
            })
            ->exists();
        $selectedApprenant = is_array($ta->apprenant_live_coding_cache)
            ? ($ta->apprenant_live_coding_cache['apprenant'] ?? null)
            : null;
        $hhmm = $this->getDatePlanifieeHhmm($ta);

        if ($selectedApprenant && $isLaunched) {
            $message = __('Live Coding lancé pour :nom.', ['nom' => $selectedApprenant]);
        } elseif ($lancerMaintenant || $selectedRealisationTacheId !== null) {
            $message = __('Aucun apprenant éligible disponible pour lancer le Live Coding.');
        } elseif ($clearSchedule) {
            $message = __('Planification Live Coding supprimée.');
        } elseif ($hhmm) {
            $message = __('Passage en Live Coding planifié à :heure.', ['heure' => $hhmm]);
        } else {
            $message = __('Paramètre Live Coding enregistré.');
        }

        return [
            'tache_affectation' => $ta,
            'date_live_coding_planifiee_hhmm' => $hhmm,
            'live_coding_lance' => $isLaunched,
            'selected_apprenant' => $selectedApprenant,
            'message' => $message,
        ];
    }

    /**
     * Traite les passages en Live Coding dont l'heure planifiée est échue et envoie
     * une alerte sonore unique au formateur après 5 min d'attente sans démarrage (`IN_LIVE_CODING`).
     */
    public function traiterPlanificationEtAlertesLiveCodingFormateur(?User $user = null, ?int $explicitFormateurId = null): void
    {
        $formateurId = $explicitFormateurId ?? $user?->formateur?->id;
        $memoKey = self::currentRequestMemoKey('lc_scheduler', [$formateurId]);
        if (array_key_exists($memoKey, self::$widgetRequestMemo)) {
            return;
        }
        self::$widgetRequestMemo[$memoKey] = true;

        $hasPlanCol = Schema::hasColumn('tache_affectations', 'date_live_coding_planifiee');
        $didMutate = false;

        if ($hasPlanCol) {
            $dueQuery = $this->model->newQuery()
                ->whereNull('date_fin_live_coding_collectif')
                ->whereNotNull('date_live_coding_planifiee')
                ->where('date_live_coding_planifiee', '<=', now());

            if ($formateurId !== null) {
                $dueQuery->whereHas('affectationProjet.projet', fn ($q) => $q->where('formateur_id', $formateurId));
            }

            $dueIds = $dueQuery->pluck('id');
            if ($dueIds->isNotEmpty()) {
                $dueTas = $this->model->newQuery()
                    ->with(['tache', 'affectationProjet.projet', 'realisationTaches.etatRealisationTache.workflowTache'])
                    ->whereIn('id', $dueIds)
                    ->get();

                foreach ($dueTas as $dueTa) {
                    $this->mettreAjourTacheProgression($dueTa);
                    $dueTa->load(['tache', 'affectationProjet.projet', 'realisationTaches.etatRealisationTache.workflowTache']);
                    $this->lancerLiveCodingSiEligible($dueTa, true);
                    $didMutate = true;
                }
            }
        }

        $waitingQuery = $this->model->newQuery()
            ->with(['tache:id,titre', 'affectationProjet:id,projet_id', 'affectationProjet.projet:id,formateur_id', 'affectationProjet.projet.formateur:id,user_id'])
            ->select(['id', 'tache_id', 'affectation_projet_id', 'apprenant_live_coding_cache'])
            ->whereNull('date_fin_live_coding_collectif')
            ->whereNotNull('apprenant_live_coding_cache');

        if ($formateurId !== null) {
            $waitingQuery->whereHas('affectationProjet.projet', fn ($q) => $q->where('formateur_id', $formateurId));
        }

        $cutoff = now()->subMinutes(5);
        $notifService = app(NotificationService::class);

        foreach ($waitingQuery->get() as $ta) {
            $cache = is_array($ta->apprenant_live_coding_cache) ? $ta->apprenant_live_coding_cache : [];
            $selectedRtId = (int) ($cache['realisation_tache_id'] ?? 0);
            $selectedAtRaw = $cache['date'] ?? null;

            if ($selectedRtId <= 0 || empty($selectedAtRaw) || !empty($cache['trainer_delay_alert_sent_at'])) {
                continue;
            }

            $selectedAt = Carbon::parse($selectedAtRaw);
            if ($selectedAt->gt($cutoff)) {
                continue;
            }

            $rtRow = DB::table('realisation_taches as rt')
                ->join('realisation_projets as rp', 'rp.id', '=', 'rt.realisation_projet_id')
                ->join('apprenants as a', 'a.id', '=', 'rp.apprenant_id')
                ->leftJoin('etat_realisation_taches as ert', 'ert.id', '=', 'rt.etat_realisation_tache_id')
                ->leftJoin('workflow_taches as wt', 'wt.id', '=', 'ert.workflow_tache_id')
                ->where('rt.id', $selectedRtId)
                ->where('a.actif', true)
                ->select(['rt.id', 'wt.code as wf_code', 'a.nom as app_nom', 'a.prenom as app_prenom'])
                ->first();

            if (!$rtRow || ($rtRow->wf_code ?? null) !== WorkflowTacheEnum::READY_FOR_LIVE_CODING->value) {
                continue;
            }

            $trainerUserId = $ta->affectationProjet?->projet?->formateur?->user_id ?? $user?->id;
            if (!$trainerUserId) {
                continue;
            }

            $apprenantNom = $cache['apprenant']
                ?? (trim(($rtRow->app_nom ?? '') . ' ' . ($rtRow->app_prenom ?? '')) ?: __('L’apprenant'));
            $tacheTitre = (string) ($ta->tache?->titre ?? __('Tâche Live Coding'));

            $notifService->sendNotification(
                (int) $trainerUserId,
                __('Live Coding en attente (> 5 min) : :titre', ['titre' => $tacheTitre]),
                __(':apprenant n’a pas encore démarré son Live Coding depuis plus de 5 minutes.', ['apprenant' => $apprenantNom]),
                [
                    'lien' => NotificationService::realisationTacheLink($selectedRtId),
                    'realisationTache' => $selectedRtId,
                    'tacheAffectation' => (int) $ta->id,
                ],
                NotificationType::LIVE_CODING->value,
                NotificationService::PRIORITY_HIGH,
                true
            );

            $cache['trainer_delay_alert_sent_at'] = now()->toDateTimeString();
            $ta->update(['apprenant_live_coding_cache' => $cache]);
            $didMutate = true;
        }

        if ($didMutate) {
            self::flushWidgetMemoCache();
            self::$widgetRequestMemo[$memoKey] = true;
        }
    }

    /**
     * Résout un slug court lisible pour le tutoriel d'une tâche (segment URL `chapitre.lien`, sinon nom/titre).
     */
    protected function resolveTutoSlug($tache): ?string
    {
        if (!$tache) {
            return null;
        }

        return self::extractReadableTutoSlug(
            $tache->chapitre?->lien ?? null,
            $tache->chapitre?->nom ?? null,
            $tache->titre ?? null
        );
    }

    /**
     * Extrait le slug lisible du tutoriel depuis `chapitres.lien` (dernier segment URL), sinon `nom` ou `titre`.
     */
    public static function extractReadableTutoSlug(?string $lien, ?string $chapitreNom, ?string $tacheTitre): ?string
    {
        if (is_string($lien) && trim($lien) !== '') {
            $path = (string) parse_url(trim($lien), PHP_URL_PATH);
            $trimmedPath = trim($path, '/');
            if ($trimmedPath !== '') {
                $lastSegment = urldecode((string) basename($trimmedPath));
                $lastSegment = preg_replace('/\.(html|htm|md|php)$/i', '', $lastSegment) ?? $lastSegment;
                $lastSegment = trim($lastSegment, '/ ');
                if ($lastSegment !== '' && !in_array(strtolower($lastSegment), ['index', 'tutos', 'tutoriels'], true)) {
                    return $lastSegment;
                }
            }
        }

        $fallbackText = trim((string) ($chapitreNom ?: $tacheTitre));
        if ($fallbackText === '') {
            return null;
        }
        $fallbackText = preg_replace('/^(tutoriel|tuto)\s*[:\-–]\s*/iu', '', $fallbackText) ?? $fallbackText;
        $slug = \Illuminate\Support\Str::slug($fallbackText);

        return $slug !== '' ? $slug : $fallbackText;
    }

    /**
     * Compléments KPI Encadrement : infos du tutoriel actif + compteurs Live Coding N2 et Présentations en attente.
     *
     * @param  array<string, array<int, int>>  $scopeFilters
     * @param  array<string, mixed>|null  $primaryItem
     * @return array{tuto_ordre: ?int, tuto_slug: ?string, pending_live_coding_n2_count: int, pending_presentation_count: int}
     */
    public function getEncadrementKpiComplements(?int $formateurId, array $scopeFilters = [], ?array $primaryItem = null): array
    {
        $tutoOrdre = is_array($primaryItem) ? ($primaryItem['tache_ordre'] ?? null) : null;
        $tutoSlug = is_array($primaryItem) ? ($primaryItem['tuto_slug'] ?? null) : null;

        if (is_array($primaryItem) && !empty($primaryItem['tache_id']) && (!$tutoSlug || preg_match('/^t\d+$/i', (string) $tutoSlug))) {
            $tRow = DB::table('taches as t')
                ->leftJoin('chapitres as ch', 'ch.id', '=', 't.chapitre_id')
                ->where('t.id', (int) $primaryItem['tache_id'])
                ->select(['t.ordre', 't.titre', 'ch.nom as ch_nom', 'ch.lien as ch_lien'])
                ->first();
            if ($tRow) {
                $tutoOrdre ??= $tRow->ordre !== null ? (int) $tRow->ordre : null;
                $tutoSlug = self::extractReadableTutoSlug($tRow->ch_lien ?? null, $tRow->ch_nom ?? null, $tRow->titre ?? null);
            }
        }

        $applyScope = static function ($query) use ($formateurId, $scopeFilters): void {
            if ($formateurId !== null) {
                $query->where('p.formateur_id', $formateurId);
            }
            if (!empty($scopeFilters['groupe_ids'])) {
                $query->whereIn('ap.groupe_id', $scopeFilters['groupe_ids']);
            }
            if (!empty($scopeFilters['projet_ids'])) {
                $query->whereIn('ap.projet_id', $scopeFilters['projet_ids']);
            }
        };

        $pendingLcN2 = 0;
        if (\Illuminate\Support\Facades\Schema::hasTable('realisation_taches')) {
            $qN2 = DB::table('realisation_taches as rt')
                ->join('taches as t', 't.id', '=', 'rt.tache_id')
                ->join('realisation_projets as rp', 'rp.id', '=', 'rt.realisation_projet_id')
                ->join('apprenants as a', 'a.id', '=', 'rp.apprenant_id')
                ->join('affectation_projets as ap', 'ap.id', '=', 'rp.affectation_projet_id')
                ->join('projets as p', 'p.id', '=', 'ap.projet_id')
                ->join('etat_realisation_taches as ert', 'ert.id', '=', 'rt.etat_realisation_tache_id')
                ->join('workflow_taches as wt', 'wt.id', '=', 'ert.workflow_tache_id')
                ->leftJoin('phase_evaluations as pe', 'pe.id', '=', 't.phase_evaluation_id')
                ->leftJoin('phase_projets as pp', 'pp.id', '=', 't.phase_projet_id')
                ->where('a.actif', true)
                ->whereIn('wt.code', WorkflowTacheEnum::liveCodingN2PendingValues())
                ->where(function ($q) {
                    $q->where('pe.code', 'N2')->orWhere('pp.code', 'PROTOTYPE');
                });
            $applyScope($qN2);
            $pendingLcN2 = (int) $qN2->distinct()->count('rt.id');
        }

        $pendingPres = 0;
        if (\Illuminate\Support\Facades\Schema::hasTable('realisation_taches') && \Illuminate\Support\Facades\Schema::hasTable('phase_projets')) {
            $qP = DB::table('realisation_taches as rt')
                ->join('taches as t', 't.id', '=', 'rt.tache_id')
                ->join('phase_projets as pp', 'pp.id', '=', 't.phase_projet_id')
                ->join('realisation_projets as rp', 'rp.id', '=', 'rt.realisation_projet_id')
                ->join('apprenants as a', 'a.id', '=', 'rp.apprenant_id')
                ->join('affectation_projets as ap', 'ap.id', '=', 'rp.affectation_projet_id')
                ->join('projets as p', 'p.id', '=', 'ap.projet_id')
                ->join('etat_realisation_taches as ert', 'ert.id', '=', 'rt.etat_realisation_tache_id')
                ->join('workflow_taches as wt', 'wt.id', '=', 'ert.workflow_tache_id')
                ->where('a.actif', true)
                ->where('pp.code', 'PRESENTATION')
                ->whereIn('wt.code', WorkflowTacheEnum::presentationPendingValues());
            $applyScope($qP);
            $pendingPres += (int) $qP->distinct()->count('rt.id');
        }

        if (\Illuminate\Support\Facades\Schema::hasTable('evaluation_realisation_projets') && \Illuminate\Support\Facades\Schema::hasTable('etat_evaluation_projets')) {
            $qE = DB::table('evaluation_realisation_projets as erp')
                ->join('etat_evaluation_projets as eep', 'eep.id', '=', 'erp.etat_evaluation_projet_id')
                ->join('realisation_projets as rp', 'rp.id', '=', 'erp.realisation_projet_id')
                ->join('apprenants as a', 'a.id', '=', 'rp.apprenant_id')
                ->join('affectation_projets as ap', 'ap.id', '=', 'rp.affectation_projet_id')
                ->join('projets as p', 'p.id', '=', 'ap.projet_id')
                ->where('a.actif', true)
                ->where('eep.code', 'EN_VALIDATION');
            $applyScope($qE);
            $pendingPres += (int) $qE->distinct()->count('erp.id');
        }

        return [
            'tuto_ordre' => $tutoOrdre !== null ? (int) $tutoOrdre : null,
            'tuto_slug' => $tutoSlug ? (string) $tutoSlug : null,
            'pending_live_coding_n2_count' => $pendingLcN2,
            'pending_presentation_count' => $pendingPres,
        ];
    }
}
