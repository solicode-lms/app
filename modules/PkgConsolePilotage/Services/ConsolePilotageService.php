<?php

namespace Modules\PkgConsolePilotage\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\Route;
use Modules\PkgAbsences\Models\Presence;
use Modules\PkgApprenants\Models\Apprenant;
use Modules\PkgApprentissage\Models\RealisationCompetence;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgConsolePilotage\Services\ConsoleAbsentsJourService;
use Modules\PkgConsolePilotage\Services\ConsoleActiviteSeanceService;
use Modules\PkgConsolePilotage\Services\ConsoleBesoinAideService;
use Modules\PkgConsolePilotage\Services\ConsoleEncadrementTutoService;
use Modules\PkgConsolePilotage\Services\ConsoleValidationFileService;
use Modules\PkgCreationProjet\Models\MobilisationUa;
use Modules\PkgCreationTache\Models\Tache;
use Modules\PkgRealisationTache\App\Enums\WorkflowTacheEnum;
use Modules\PkgRealisationTache\Models\RealisationTache;
use Modules\PkgRealisationTache\Services\RealisationTacheService;
use Modules\PkgStatistiques\Services\DTO\StatScope;
use Modules\PkgStatistiques\Services\StatEngine;
use Modules\PkgWidgets\Services\WidgetActionAuthorizer;
use Modules\PkgWidgets\Widgets\WidgetFilterContext;

/**
 * Orchestrateur de la Console de Pilotage (`PkgConsolePilotage`).
 * Consomme exclusivement les `5` projections `storage_driver: stat` (`StatBase3Service`)
 * et filtre chaque action via `WidgetActionAuthorizer` (zéro requête SQL directe).
 */
class ConsolePilotageService
{
    public function __construct(
        protected ConsoleActiviteSeanceService $activiteService,
        protected ConsoleEncadrementTutoService $encadrementService,
        protected ConsoleValidationFileService $validationService,
        protected ConsoleBesoinAideService $besoinAideService,
        protected ConsoleAbsentsJourService $absentsJourService,
        protected WidgetActionAuthorizer $authorizer,
        protected StatEngine $statEngine,
    ) {
    }

    /**
     * Construit le `StatScope` partagé pour la requête courante.
     */
    public function buildScope(User $user, ?WidgetFilterContext $context = null, bool $forceRefresh = false): StatScope
    {
        $resolved = $this->authorizer->resolveDataScope($user);

        return StatScope::fromDashboardContext($user, $resolved, $context, $forceRefresh);
    }

    /**
     * Retourne le hash de version global (branché sur `StatVersionResolver`, zéro `COUNT(*)`).
     */
    public function getVersionHash(User $user, ?WidgetFilterContext $context = null): string
    {
        $scope = $this->buildScope($user, $context);
        $domains = ['taches', 'presences', 'seances', 'live_coding', 'accompagnements'];
        $token = $this->statEngine->versionResolver()->getVersionToken($domains, $scope->groupeIds);

        return sha1('console_pilotage|' . $scope->fingerprint() . '|' . $token);
    }

    /**
     * Assemble le snapshot complet (ou ciblé par onglet) pour la Console de Pilotage.
     *
     * @param  array<string, mixed>  $params
     * @return array<string, mixed>
     */
    public function buildSnapshot(User $user, ?WidgetFilterContext $context = null, array $params = []): array
    {
        $scope = $this->buildScope($user, $context);
        $activiteMetric = $this->activiteService->withScope($scope)->resolveMetric();
        $encadrementMetric = $this->encadrementService->withScope($scope)->resolveMetric();
        $validationMetric = $this->validationService->withScope($scope)->resolveMetric();
        $aideMetric = $this->besoinAideService->withScope($scope)->resolveMetric();
        $absentsMetric = $this->absentsJourService->withScope($scope)->resolveMetric();

        $activiteRows = $this->decorateActiviteRows($user, $activiteMetric->payload['rows'] ?? []);
        $encadrementRows = $this->decorateEncadrementRows($user, $encadrementMetric->payload['rows'] ?? []);
        $encadrementBanners = $this->decorateLiveCodingBanners($user, $encadrementMetric->payload['raw']['items'] ?? []);
        $validationRows = $this->decorateValidationRows($user, $validationMetric->payload['rows'] ?? []);
        $aideRows = $this->decorateAideRows($user, $aideMetric->payload['rows'] ?? []);
        $absentsRows = $this->decorateAbsentsRows($user, $absentsMetric->payload['rows'] ?? []);

        [$activiteRows, $encadrementRows, $validationRows, $aideRows, $studentTasks] = $this->enrichClassroomAvatars(
            $activiteRows,
            $encadrementRows,
            $validationRows,
            $aideRows,
            $absentsRows,
            $user
        );

        [
            $tutoratBanners,
            $tutoratRows,
            $prototypeBanners,
            $prototypeRows,
            $realisationBanners,
            $realisationRows,
        ] = $this->partitionPhaseTabs($user, $activiteRows, $encadrementRows, $encadrementBanners);

        $oldestAt = $this->statEngine->getOldestComputedAt() ?? Carbon::now();

        return [
            'version' => $this->getVersionHash($user, $context),
            'updated_at' => $oldestAt->format('d/m/Y à H:i'),
            'updated_time' => $oldestAt->format('H:i'),
            'badges' => [
                'activite' => $activiteMetric->payload['summary'] ?? [],
                'encadrement' => $encadrementMetric->payload['summary'] ?? [],
                'prototype' => ['count' => count($prototypeRows)],
                'realisation' => ['count' => count($realisationRows)],
                'validation' => $validationMetric->payload['summary'] ?? [],
                'aide' => $aideMetric->payload['summary'] ?? [],
                'absents' => $absentsMetric->payload['summary'] ?? [],
            ],
            'activite' => $activiteRows,
            'encadrement' => [
                'banners' => $tutoratBanners,
                'rows' => $tutoratRows,
            ],
            'prototype' => [
                'banners' => $prototypeBanners,
                'rows' => $prototypeRows,
            ],
            'realisation' => [
                'banners' => $realisationBanners,
                'rows' => $realisationRows,
            ],
            'validation' => $validationRows,
            'aide' => [
                'rows' => $aideRows,
                'historique_modal_url' => $this->safeRoute($user, 'suiviAccompagnements.index', ['embedded' => 1]),
                'historique_full_url' => $this->safeRoute($user, 'suiviAccompagnements.index'),
            ],
            'absents' => [
                'rows' => $absentsRows,
            ],
            'student_tasks' => $studentTasks,
        ];
    }

    /**
     * Charge le contexte d'édition pour le Tiroir droit `<x-ui.drawer>` (`RealisationTache`).
     *
     * @return array<string, mixed>|null
     */
    public function buildDrawerTaskPayload(User $user, int $realisationTacheId): ?array
    {
        $rt = app(RealisationTacheService::class)->find($realisationTacheId);
        if (!$rt instanceof RealisationTache) {
            return null;
        }

        $rt->loadMissing(['tache', 'realisationProjet.apprenant', 'realisationProjet.affectationProjet.projet', 'etatRealisationTache.workflowTache']);
        $ownerFormateurId = $rt->realisationProjet?->affectationProjet?->projet?->formateur_id;
        $authCtx = ['owner_formateur_id' => $ownerFormateurId ? (int) $ownerFormateurId : null];

        $canEdit = $this->authorizer->canCrud($user, 'edit', 'realisationTache');
        $updateUrl = $canEdit ? $this->safeRoute($user, 'realisationTaches.update', ['realisationTache' => $rt->id], $authCtx) : null;
        $validerUrl = $this->safeRoute($user, 'realisationTaches.validerDepuisWidget', ['id' => $rt->id], $authCtx);
        $marquerAccompagneUrl = $this->safeRoute($user, 'realisationTaches.marquerAccompagne', ['id' => $rt->id], $authCtx);
        $fullEditUrl = $this->safeRoute($user, 'realisationTaches.index', ['action' => 'edit', 'id' => $rt->id]);
        $apprenantId = $rt->realisationProjet?->apprenant_id;
        $tachesModalUrl = $apprenantId ? $this->safeRoute($user, 'realisationTaches.index', [
            'embedded' => 1,
            'filter.realisationTache.RealisationProjet.Apprenant_id' => $apprenantId,
        ]) : null;

        return [
            'id' => (int) $rt->id,
            'apprenant_id' => $apprenantId ? (int) $apprenantId : null,
            'affectation_projet_id' => $rt->realisationProjet?->affectation_projet_id ? (int) $rt->realisationProjet->affectation_projet_id : null,
            'tache_titre' => Tache::formatDisplayTitle($rt->tache?->titre) ?: ('Tâche #' . $rt->tache_id),
            'apprenant_nom' => (string) ($rt->realisationProjet?->apprenant?->__toString() ?? 'Apprenant'),
            'projet_titre' => (string) ($rt->realisationProjet?->affectationProjet?->projet?->titre ?? ''),
            'etat_code' => (string) ($rt->etatRealisationTache?->workflowTache?->code ?? ''),
            'etat_nom' => (string) ($rt->etatRealisationTache?->nom ?? ''),
            'note' => $rt->note,
            'remarque_formateur' => (string) ($rt->remarque_formateur ?? ''),
            'can_edit' => $canEdit,
            'update_url' => $updateUrl,
            'valider_url' => $validerUrl,
            'marquer_accompagne_url' => $marquerAccompagneUrl,
            'full_edit_url' => $fullEditUrl,
            'taches_modal_url' => $tachesModalUrl,
            'taches_scope' => array_filter([
                'RealisationProjet.Apprenant_id' => $apprenantId ? (int) $apprenantId : null,
            ], static fn ($v) => $v !== null),
            'discussion_context' => [
                'discussable_type' => RealisationTache::class,
                'discussable_id' => (int) $rt->id,
                'can_discuss' => $this->authorizer->canAccessRoute($user, 'discussions.workspace'),
            ],
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     * @return array<int, array<string, mixed>>
     */
    protected function decorateActiviteRows(User $user, array $rows): array
    {
        $canEditRt = $this->authorizer->canCrud($user, 'edit', 'realisationTache');
        $canDiscuss = $this->authorizer->canAccessRoute($user, 'discussions.workspace');

        return array_map(function (array $row) use ($user, $canEditRt, $canDiscuss): array {
            $tasks = is_array($row['in_progress_taches'] ?? null) ? $row['in_progress_taches'] : [];
            $firstTask = is_array($tasks[0] ?? null) ? $tasks[0] : null;
            $autoriserUrl = null;
            $decoratedTasks = [];

            $isMultiple = ($row['statut_code'] ?? '') === 'MULTIPLE';
            foreach ($tasks as $t) {
                if (!is_array($t)) {
                    continue;
                }
                $tid = (int) ($t['id'] ?? 0);
                $tAuthCtx = ['owner_formateur_id' => $t['formateur_id'] ?? null];
                $tIsInProgress = ($t['etat_code'] ?? '') === WorkflowTacheEnum::IN_PROGRESS->value;
                $tAutoriserUrl = null;
                $tPauseUrl = null;
                if ($isMultiple && $tIsInProgress && $tid > 0) {
                    $tPauseUrl = $this->safeRoute($user, 'realisationTaches.mettreEnPauseDepuisWidget', ['id' => $tid], $tAuthCtx);
                    if (empty($t['is_parallel_allowed'])) {
                        $tAutoriserUrl = $this->safeRoute($user, 'realisationTaches.autoriserParallele', ['id' => $tid], $tAuthCtx);
                        if ($autoriserUrl === null && $tAutoriserUrl !== null) {
                            $autoriserUrl = $tAutoriserUrl;
                        }
                    }
                }

                $decoratedTasks[] = [
                    'realisation_tache_id' => $tid > 0 ? $tid : null,
                    'tache_id' => $t['tache_id'] ?? null,
                    'tache_ordre' => isset($t['tache_ordre']) ? (int) $t['tache_ordre'] : null,
                    'formateur_id' => $t['formateur_id'] ?? null,
                    'tache_titre' => Tache::formatDisplayTitle($t['titre'] ?? $t['tache_titre'] ?? '') ?: ('Tâche #' . $tid),
                    'projet_titre' => (string) ($t['projet_titre'] ?? ($row['projet_titre'] ?? '')),
                    'parcours_code' => (string) ($t['parcours_code'] ?? ''),
                    'etat_code' => (string) ($t['etat_code'] ?? ''),
                    'etat_nom' => (string) ($t['etat_nom'] ?? 'En cours'),
                    'is_parallel_allowed' => !empty($t['is_parallel_allowed']),
                    'is_multiple' => $isMultiple,
                    'has_raised_hand' => false,
                    'aide_source' => null,
                    'actions' => [
                        'realisation_tache_id' => $tid > 0 ? $tid : null,
                        'can_edit' => $canEditRt && $tid > 0,
                        'can_discuss' => $canDiscuss && $tid > 0,
                        'discussable_type' => RealisationTache::class,
                        'valider_url' => null,
                        'pause_url' => $tPauseUrl,
                        'autoriser_parallele_url' => $tAutoriserUrl,
                        'marquer_traite_url' => null,
                        'en_cours_url' => null,
                    ],
                ];
            }

            $rtId = ($row['entity_type'] ?? '') === 'realisation_tache' && !empty($row['entity_id'])
                ? (int) $row['entity_id']
                : (!empty($firstTask['id']) ? (int) $firstTask['id'] : null);
            $row['formateur_id'] = $firstTask['formateur_id'] ?? ($row['formateur_id'] ?? null);

            $tachesScope = array_filter([
                'RealisationProjet.Affectation_projet_id' => $row['affectation_projet_id'] ?? null,
                'RealisationProjet.Apprenant_id' => $row['apprenant_id'] ?? null,
            ], static fn ($v) => $v !== null);

            $tachesParams = array_filter([
                'filter.realisationTache.RealisationProjet.Affectation_projet_id' => $row['affectation_projet_id'] ?? null,
                'filter.realisationTache.RealisationProjet.Apprenant_id' => $row['apprenant_id'] ?? null,
            ], static fn ($v) => $v !== null);

            $groupeTacheScope = !empty($row['tache_id'])
                ? array_filter([
                    'RealisationProjet.Affectation_projet_id' => $row['affectation_projet_id'] ?? null,
                    'tache_id' => (int) $row['tache_id'],
                ], static fn ($v) => $v !== null)
                : [];
            $groupeTacheParams = !empty($row['tache_id'])
                ? array_filter([
                    'filter.realisationTache.RealisationProjet.Affectation_projet_id' => $row['affectation_projet_id'] ?? null,
                    'filter.realisationTache.tache_id' => (int) $row['tache_id'],
                ], static fn ($v) => $v !== null)
                : [];

            $row['tache_titre'] = Tache::formatDisplayTitle($row['tache_titre'] ?? '');
            $row['decorated_in_progress_taches'] = $decoratedTasks;
            $row['actions'] = [
                'realisation_tache_id' => $rtId,
                'can_edit' => $canEditRt && $rtId !== null,
                'can_discuss' => $canDiscuss && $rtId !== null,
                'discussable_type' => RealisationTache::class,
                'valider_url' => null,
                'autoriser_parallele_url' => $isMultiple ? $autoriserUrl : null,
                'taches_scope' => $tachesScope,
                'taches_modal_url' => $this->safeRoute($user, 'realisationTaches.index', $tachesParams),
                'taches_full_url' => $this->safeRoute($user, 'realisationTaches.index', $tachesParams),
                'groupe_tache_scope' => $groupeTacheScope,
                'groupe_tache_modal_url' => !empty($groupeTacheParams) ? $this->safeRoute($user, 'realisationTaches.index', $groupeTacheParams) : null,
            ];

            return $row;
        }, $rows);
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     * @return array<int, array<string, mixed>>
     */
    protected function decorateLiveCodingBanners(User $user, array $items): array
    {
        return array_map(function (array $lc) use ($user): array {
            $taId = $lc['tache_affectation_id'] ?? null;
            $authCtx = ['owner_formateur_id' => $lc['formateur_id'] ?? null];
            $selectedRtId = $lc['selected_realisation_tache_id'] ?? null;
            $seuil = (int) ($lc['seuil'] ?? 50);
            $realiseesCount = (int) ($lc['realisees_count'] ?? 0);
            $activesCount = (int) ($lc['actives_count'] ?? 0);
            $manquantsAvantSeuil = isset($lc['manquants_pour_seuil'])
                ? (int) $lc['manquants_pour_seuil']
                : max(0, ($activesCount > 0 ? (int) ceil(($seuil / 100) * $activesCount) : 0) - $realiseesCount);

            return [
                'mode' => $lc['mode'] ?? 'live_coding_n1',
                'parcours_code' => $lc['parcours_code'] ?? 'N1',
                'tache_affectation_id' => $taId,
                'tache_id' => $lc['tache_id'] ?? null,
                'tache_ordre' => isset($lc['tache_ordre']) ? (int) $lc['tache_ordre'] : null,
                'tache_titre' => Tache::formatDisplayTitle($lc['tache_titre'] ?? ''),
                'projet_titre' => (string) ($lc['projet_titre'] ?? ''),
                'groupe_nom' => (string) ($lc['groupe_nom'] ?? ''),
                'progression' => (int) round((float) ($lc['progression'] ?? 0)),
                'progression_seuil_cible' => (int) floor((float) ($lc['progression'] ?? 0)),
                'seuil' => $seuil,
                'seuil_atteint' => !empty($lc['seuil_atteint']),
                'manquants_pour_seuil' => $manquantsAvantSeuil,
                'manquants_avant_seuil' => $manquantsAvantSeuil,
                'realisees_count' => $realiseesCount,
                'actives_count' => $activesCount,
                'is_live_coding_task' => !empty($lc['is_live_coding_task']),
                'is_running' => !empty($lc['is_running']),
                'selected_apprenant_nom' => $lc['selected_apprenant_nom'] ?? null,
                'selected_statut_code' => $lc['selected_statut_code'] ?? null,
                'date_live_coding_planifiee_hhmm' => $lc['date_live_coding_planifiee_hhmm'] ?? null,
                'tuto_url' => $lc['tuto_url'] ?? null,
                'seuil_update_url' => (!empty($taId) && empty($lc['is_running']))
                    ? $this->safeRoute($user, 'tacheAffectations.updateSeuilLiveCoding', ['id' => (int) $taId], $authCtx)
                    : null,
                'live_coding_action_url' => (!empty($taId) && !empty($lc['is_live_coding_task']))
                    ? $this->safeRoute($user, 'tacheAffectations.liveCodingAction', ['id' => (int) $taId], $authCtx)
                    : null,
                'valider_lc_url' => (!empty($lc['is_running']) && !empty($selectedRtId))
                    ? $this->safeRoute($user, 'realisationTaches.validerLiveCodingTutoriel', ['id' => (int) $selectedRtId], $authCtx)
                    : null,
                'consult_class_scope' => array_filter([
                    'RealisationProjet.Affectation_projet_id' => $lc['affectation_projet_id'] ?? null,
                    'tache_id' => $lc['tache_id'] ?? null,
                ], static fn ($v) => $v !== null),
                'consult_class_modal_url' => $this->safeRoute($user, 'realisationTaches.index', array_filter([
                    'filter.realisationTache.RealisationProjet.Affectation_projet_id' => $lc['affectation_projet_id'] ?? null,
                    'filter.realisationTache.tache_id' => $lc['tache_id'] ?? null,
                ], static fn ($v) => $v !== null)),
            ];
        }, $items);
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     * @return array<int, array<string, mixed>>
     */
    protected function decorateEncadrementRows(User $user, array $rows): array
    {
        $canEditRt = $this->authorizer->canCrud($user, 'edit', 'realisationTache');
        $canDiscuss = $this->authorizer->canAccessRoute($user, 'discussions.workspace');

        return array_map(function (array $row) use ($user, $canEditRt, $canDiscuss): array {
            $rtId = (int) ($row['realisation_tache_id'] ?? 0);
            $taId = $row['tache_affectation_id'] ?? null;
            $authCtx = ['owner_formateur_id' => $row['formateur_id'] ?? null];
            $etat = (string) ($row['etat_code'] ?? '');
            $isRunning = !empty($row['is_running']);
            $tachesScope = array_filter([
                'RealisationProjet.Affectation_projet_id' => $row['affectation_projet_id'] ?? null,
                'RealisationProjet.Apprenant_id' => $row['apprenant_id'] ?? null,
            ], static fn ($v) => $v !== null);
            $tachesParams = array_filter([
                'filter.realisationTache.RealisationProjet.Affectation_projet_id' => $row['affectation_projet_id'] ?? null,
                'filter.realisationTache.RealisationProjet.Apprenant_id' => $row['apprenant_id'] ?? null,
            ], static fn ($v) => $v !== null);

            $row['actions'] = [
                'realisation_tache_id' => $rtId > 0 ? $rtId : null,
                'can_edit' => $canEditRt && $rtId > 0,
                'can_discuss' => $canDiscuss && $rtId > 0,
                'discussable_type' => RealisationTache::class,
                'valider_url' => $rtId > 0 ? $this->safeRoute($user, 'realisationTaches.validerDepuisWidget', ['id' => $rtId], $authCtx) : null,
                'taches_scope' => $tachesScope,
                'taches_modal_url' => !empty($tachesParams) ? $this->safeRoute($user, 'realisationTaches.index', $tachesParams) : null,
                'taches_full_url' => !empty($tachesParams) ? $this->safeRoute($user, 'realisationTaches.index', $tachesParams) : null,
                'choisir_lc_url' => (!$isRunning && !empty($taId) && $etat !== WorkflowTacheEnum::PAUSED->value)
                    ? $this->safeRoute($user, 'tacheAffectations.liveCodingAction', ['id' => (int) $taId], $authCtx)
                    : null,
                'pause_url' => ($etat === WorkflowTacheEnum::IN_PROGRESS->value)
                    ? $this->safeRoute($user, 'realisationTaches.mettreEnPauseDepuisWidget', ['id' => $rtId], $authCtx)
                    : null,
                'valider_lc_url' => ($isRunning && !empty($row['is_presenter']))
                    ? $this->safeRoute($user, 'realisationTaches.validerLiveCodingTutoriel', ['id' => $rtId], $authCtx)
                    : null,
                'non_valide_url' => ($isRunning && empty($row['is_presenter']) && ($row['mode'] ?? 'live_coding_n1') === 'live_coding_n1' && !in_array($etat, [WorkflowTacheEnum::APPROVED->value, WorkflowTacheEnum::VALIDE_INTERMEDIAIRE->value, WorkflowTacheEnum::NOT_VALIDATED->value, WorkflowTacheEnum::ABSENT->value], true))
                    ? $this->safeRoute($user, 'realisationTaches.mettreEnNonValideDepuisWidget', ['id' => $rtId], $authCtx)
                    : null,
            ];

            return $row;
        }, $rows);
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     * @return array<int, array<string, mixed>>
     */
    protected function decorateValidationRows(User $user, array $rows): array
    {
        $canEditRt = $this->authorizer->canCrud($user, 'edit', 'realisationTache');
        $canDiscuss = $this->authorizer->canAccessRoute($user, 'discussions.workspace');

        return array_map(function (array $row) use ($user, $canEditRt, $canDiscuss): array {
            $rtId = (int) ($row['realisation_tache_id'] ?? 0);
            $authCtx = ['owner_formateur_id' => $row['formateur_id'] ?? null];
            $tachesScope = array_filter([
                'RealisationProjet.Affectation_projet_id' => $row['affectation_projet_id'] ?? null,
                'RealisationProjet.Apprenant_id' => $row['apprenant_id'] ?? null,
            ], static fn ($v) => $v !== null);
            $tachesParams = array_filter([
                'filter.realisationTache.RealisationProjet.Affectation_projet_id' => $row['affectation_projet_id'] ?? null,
                'filter.realisationTache.RealisationProjet.Apprenant_id' => $row['apprenant_id'] ?? null,
            ], static fn ($v) => $v !== null);

            $row['actions'] = [
                'realisation_tache_id' => $rtId > 0 ? $rtId : null,
                'can_edit' => $canEditRt && $rtId > 0,
                'can_discuss' => $canDiscuss && $rtId > 0,
                'discussable_type' => RealisationTache::class,
                'valider_url' => $this->safeRoute($user, 'realisationTaches.validerDepuisWidget', ['id' => $rtId], $authCtx),
                'taches_scope' => $tachesScope,
                'taches_modal_url' => !empty($tachesParams) ? $this->safeRoute($user, 'realisationTaches.index', $tachesParams) : null,
                'taches_full_url' => !empty($tachesParams) ? $this->safeRoute($user, 'realisationTaches.index', $tachesParams) : null,
                'group_scope' => array_filter([
                    'RealisationProjet.Affectation_projet_id' => $row['affectation_projet_id'] ?? null,
                    'tache_id' => $row['tache_id'] ?? null,
                ], static fn ($v) => $v !== null),
                'group_modal_url' => $this->safeRoute($user, 'realisationTaches.index', array_filter([
                    'filter.realisationTache.RealisationProjet.Affectation_projet_id' => $row['affectation_projet_id'] ?? null,
                    'filter.realisationTache.tache_id' => $row['tache_id'] ?? null,
                ], static fn ($v) => $v !== null)),
            ];

            return $row;
        }, $rows);
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     * @return array<int, array<string, mixed>>
     */
    protected function decorateAideRows(User $user, array $rows): array
    {
        $canEditRt = $this->authorizer->canCrud($user, 'edit', 'realisationTache');
        $canDiscuss = $this->authorizer->canAccessRoute($user, 'discussions.workspace');

        return array_map(function (array $row) use ($user, $canEditRt, $canDiscuss): array {
            $rtId = (int) ($row['realisation_tache_id'] ?? 0);
            $authCtx = ['owner_formateur_id' => $row['formateur_id'] ?? null];
            $etat = (string) ($row['etat_code'] ?? '');
            $tachesScope = array_filter([
                'RealisationProjet.Affectation_projet_id' => $row['affectation_projet_id'] ?? null,
                'RealisationProjet.Apprenant_id' => $row['apprenant_id'] ?? null,
            ], static fn ($v) => $v !== null);
            $tachesParams = array_filter([
                'filter.realisationTache.RealisationProjet.Affectation_projet_id' => $row['affectation_projet_id'] ?? null,
                'filter.realisationTache.RealisationProjet.Apprenant_id' => $row['apprenant_id'] ?? null,
            ], static fn ($v) => $v !== null);

            $suivisParams = $rtId > 0
                ? ['filter.suiviAccompagnement.realisation_tache_id' => $rtId]
                : [];

            $row['actions'] = [
                'realisation_tache_id' => $rtId > 0 ? $rtId : null,
                'can_edit' => $canEditRt && $rtId > 0,
                'can_discuss' => $canDiscuss && $rtId > 0,
                'discussable_type' => RealisationTache::class,
                'valider_url' => null,
                'taches_scope' => $tachesScope,
                'taches_modal_url' => !empty($tachesParams) ? $this->safeRoute($user, 'realisationTaches.index', $tachesParams) : null,
                'taches_full_url' => !empty($tachesParams) ? $this->safeRoute($user, 'realisationTaches.index', $tachesParams) : null,
                'suivis_scope' => $rtId > 0 ? ['realisation_tache_id' => $rtId] : [],
                'suivis_full_url' => $this->safeRoute($user, 'suiviAccompagnements.index', $suivisParams),
                'marquer_traite_url' => $this->safeRoute($user, 'realisationTaches.marquerAccompagne', ['id' => $rtId], $authCtx),
                'en_cours_url' => !in_array($etat, [
                    WorkflowTacheEnum::IN_PROGRESS->value,
                    WorkflowTacheEnum::APPROVED->value,
                    WorkflowTacheEnum::VALIDE_INTERMEDIAIRE->value,
                ], true)
                    ? $this->safeRoute($user, 'realisationTaches.mettreEnCoursDepuisWidget', ['id' => $rtId], $authCtx)
                    : null,
            ];

            return $row;
        }, $rows);
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     * @return array<int, array<string, mixed>>
     */
    protected function decorateAbsentsRows(User $user, array $rows): array
    {
        return array_map(function (array $row) use ($user): array {
            $seanceId = (int) ($row['seance_formation_id'] ?? 0);
            $estCloturee = !empty($row['est_cloturee']);
            $authCtx = ['owner_formateur_id' => $row['formateur_id'] ?? null];

            $row['actions'] = [
                'appel_modal_url' => $this->safeRoute($user, 'seanceFormations.show', ['seanceFormation' => $seanceId, 'embedded' => 1], $authCtx),
                'appel_full_url' => $this->safeRoute($user, 'seanceFormations.show', ['seanceFormation' => $seanceId], $authCtx),
                'valider_confirmes_url' => (!$estCloturee && ((int) ($row['a_verifier_count'] ?? 0)) > 0)
                    ? $this->safeRoute($user, 'seanceFormations.validerConfirmes', ['id' => $seanceId], $authCtx)
                    : null,
                'cloturer_url' => !$estCloturee
                    ? $this->safeRoute($user, 'seanceFormations.cloturer', ['id' => $seanceId], $authCtx)
                    : null,
            ];

            return $row;
        }, $rows);
    }

    /**
     * Enrichit en mémoire chaque poste d'apprenant avec son double signal cumulatif
     * (`statut_code` d'activité préservé + `has_raised_hand` / `is_live_coding_presenter` + `avatar_initials` + `avatar_url`),
     * les présences ouvertes du jour, `display_tasks` unifié pour tous les onglets,
     * et construit `student_tasks` (indexé par `apprenant_id`) pour le panneau droit split unifié.
     *
     * @param  array<int, array<string, mixed>>  $activiteRows
     * @param  array<int, array<string, mixed>>  $encadrementRows
     * @param  array<int, array<string, mixed>>  $validationRows
     * @param  array<int, array<string, mixed>>  $aideRows
     * @param  array<int, array<string, mixed>>  $absentsRows
     * @return array{0: array<int, array<string, mixed>>, 1: array<int, array<string, mixed>>, 2: array<int, array<string, mixed>>, 3: array<int, array<string, mixed>>, 4: array<string, array<string, mixed>>}
     */
    protected function enrichClassroomAvatars(
        array $activiteRows,
        array $encadrementRows,
        array $validationRows,
        array $aideRows,
        array $absentsRows = [],
        ?User $user = null
    ): array {
        $aideListByApprenant = [];
        $aideByRtId = [];
        foreach ($aideRows as &$aide) {
            $aide['avatar_initials'] = $this->extractInitials((string) ($aide['apprenant_nom'] ?? ''));
            $aide['has_raised_hand'] = true;
            $aid = (int) ($aide['apprenant_id'] ?? 0);
            $rtId = (int) ($aide['realisation_tache_id'] ?? 0);
            if ($aid > 0) {
                $aideListByApprenant[$aid][] = $aide;
            }
            if ($rtId > 0 && !isset($aideByRtId[$rtId])) {
                $aideByRtId[$rtId] = $aide;
            }
        }
        unset($aide);

        foreach ($aideRows as &$aide) {
            $aide['tache_titre'] = Tache::formatDisplayTitle($aide['tache_titre'] ?? '');
            $aid = (int) ($aide['apprenant_id'] ?? 0);
            $aide['aide_count'] = $aid > 0 ? count($aideListByApprenant[$aid] ?? []) : 1;
        }
        unset($aide);

        $presenterByApprenant = [];
        $encByApprenant = [];
        foreach ($encadrementRows as &$enc) {
            $enc['tache_titre'] = Tache::formatDisplayTitle($enc['tache_titre'] ?? '');
            $enc['avatar_initials'] = $this->extractInitials((string) ($enc['apprenant_nom'] ?? ''));
            $eid = (int) ($enc['apprenant_id'] ?? 0);
            $enc['has_raised_hand'] = $eid > 0 && !empty($aideListByApprenant[$eid]);
            if ($eid > 0) {
                $encByApprenant[$eid][] = $enc;
                if (!empty($enc['is_presenter']) && !empty($enc['is_running'])) {
                    $presenterByApprenant[$eid] = true;
                }
            }
        }
        unset($enc);

        $valByApprenant = [];
        foreach ($validationRows as &$val) {
            $val['tache_titre'] = Tache::formatDisplayTitle($val['tache_titre'] ?? '');
            $val['avatar_initials'] = $this->extractInitials((string) ($val['apprenant_nom'] ?? ''));
            $vid = (int) ($val['apprenant_id'] ?? 0);
            $val['has_raised_hand'] = $vid > 0 && !empty($aideListByApprenant[$vid]);
            if ($vid > 0) {
                $valByApprenant[$vid][] = $val;
            }
        }
        unset($val);

        $activiteByApprenant = [];
        foreach ($activiteRows as &$row) {
            $aid = (int) ($row['apprenant_id'] ?? 0);
            $aideList = $aid > 0 ? ($aideListByApprenant[$aid] ?? []) : [];
            $aideCount = count($aideList);
            $aideMatch = $aideList[0] ?? null;
            $hasRaisedHand = $aideCount > 0;
            $isPresenter = $aid > 0 && !empty($presenterByApprenant[$aid]);

            $row['avatar_initials'] = $this->extractInitials((string) ($row['apprenant_nom'] ?? ''));
            $row['has_raised_hand'] = $hasRaisedHand;
            $row['aide_count'] = $aideCount;
            $row['aide_source'] = $hasRaisedHand ? (string) ($aideMatch['source'] ?? "Besoin d'aide") : null;
            $row['aide_tache_titre'] = $hasRaisedHand ? (string) ($aideMatch['tache_titre'] ?? '') : null;
            $row['aide_realisation_tache_id'] = $hasRaisedHand ? (int) ($aideMatch['realisation_tache_id'] ?? 0) : null;
            $row['is_live_coding_presenter'] = $isPresenter;
            $row['is_urgent'] = !empty($row['is_urgent']) || $hasRaisedHand;

            // Enrichir chaque tâche en cours avec son propre état de besoin d'aide exact (zéro bouton Traité illogique)
            $decoratedInProgress = is_array($row['decorated_in_progress_taches'] ?? null)
                ? $row['decorated_in_progress_taches']
                : [];
            foreach ($decoratedInProgress as &$dTask) {
                $dRtId = (int) ($dTask['realisation_tache_id'] ?? 0);
                if ($dRtId > 0 && isset($aideByRtId[$dRtId])) {
                    $matchedAide = $aideByRtId[$dRtId];
                    $dTask['has_raised_hand'] = true;
                    $dTask['aide_source'] = (string) ($matchedAide['source'] ?? "Besoin d'aide");
                    $dTask['actions']['marquer_traite_url'] = $matchedAide['actions']['marquer_traite_url'] ?? null;
                    $dTask['actions']['en_cours_url'] = $matchedAide['actions']['en_cours_url'] ?? null;
                }
            }
            unset($dTask);
            $row['decorated_in_progress_taches'] = $decoratedInProgress;

            $basePriority = (int) ($row['priority'] ?? 30);
            if ($hasRaisedHand) {
                $row['priority'] = max($basePriority, 120);
            } elseif ($isPresenter) {
                $row['priority'] = max($basePriority, 110);
            }

            // Bouton `Traité` sur la carte Ma Classe UNIQUEMENT si 1 seule demande d'aide correspondant à la tâche de la carte
            $existingActions = $row['actions'] ?? [];
            $activeRtId = isset($existingActions['realisation_tache_id']) ? (int) $existingActions['realisation_tache_id'] : null;
            $aideRtId = $aideMatch ? (int) ($aideMatch['realisation_tache_id'] ?? 0) : 0;
            $cardCanDirectTreat = $aideCount === 1
                && $aideMatch !== null
                && ($activeRtId === null || $activeRtId === 0 || $activeRtId === $aideRtId);

            if ($hasRaisedHand && $aideMatch !== null) {
                $aideActions = $aideMatch['actions'] ?? [];
                $resolvedRtId = $existingActions['realisation_tache_id'] ?? ($aideActions['realisation_tache_id'] ?? null);

                $row['actions'] = array_merge($existingActions, [
                    'realisation_tache_id' => $resolvedRtId,
                    'can_edit' => !empty($existingActions['can_edit']) || !empty($aideActions['can_edit']),
                    'can_discuss' => !empty($existingActions['can_discuss']) || !empty($aideActions['can_discuss']),
                    'valider_url' => ($existingActions['valider_url'] ?? null) ?: ($aideActions['valider_url'] ?? null),
                    'marquer_traite_url' => $cardCanDirectTreat ? ($aideActions['marquer_traite_url'] ?? null) : null,
                    'en_cours_url' => $cardCanDirectTreat ? ($aideActions['en_cours_url'] ?? null) : null,
                ]);
            }

            if ($aid > 0) {
                $activiteByApprenant[$aid] = $row;
            }
        }
        unset($row);

        // Compléter `aideRows` avec le statut d'activité de l'apprenant pour afficher le même avatar cumulatif
        foreach ($aideRows as &$aide) {
            $aid = (int) ($aide['apprenant_id'] ?? 0);
            $act = $aid > 0 ? ($activiteByApprenant[$aid] ?? null) : null;
            $aide['statut_code'] = (string) ($act['statut_code'] ?? 'OK');
            $aide['parcours_code'] = (string) ($act['parcours_code'] ?? '');
            $aide['is_live_coding_presenter'] = (bool) ($act['is_live_coding_presenter'] ?? false);
        }
        unset($aide);

        usort($activiteRows, static function (array $a, array $b): int {
            $cmp = ((int) ($b['priority'] ?? 0)) <=> ((int) ($a['priority'] ?? 0));
            if ($cmp !== 0) {
                return $cmp;
            }

            return strcasecmp((string) ($a['apprenant_nom'] ?? ''), (string) ($b['apprenant_nom'] ?? ''));
        });

        // Index contextuel multi-tâches par apprenant pour le panneau droit split unifié
        $allStudentIds = array_values(array_unique(array_filter(array_map(
            static fn ($id): int => (int) $id,
            array_merge(
                array_keys($activiteByApprenant),
                array_keys($aideListByApprenant),
                array_keys($encByApprenant),
                array_keys($valByApprenant)
            )
        ), static fn (int $id): bool => $id > 0)));

        $avatarUrlsByStudent = $this->resolveStudentAvatarUrls($allStudentIds);
        $presenceByStudent = $this->resolveOpenSeancePresenceByStudent($allStudentIds, $absentsRows, $user);

        $studentTasks = [];
        $cardTasksByStudent = [];
        $countsByStudent = [];

        foreach ($allStudentIds as $sid) {
            $sid = (int) $sid;
            if ($sid <= 0) {
                continue;
            }

            $act = $activiteByApprenant[$sid] ?? null;
            $sAide = $aideListByApprenant[$sid] ?? [];
            $sEnc = $encByApprenant[$sid] ?? [];
            $sVal = $valByApprenant[$sid] ?? [];
            $sample = $act ?? ($sAide[0] ?? ($sEnc[0] ?? ($sVal[0] ?? null)));
            if ($sample === null) {
                continue;
            }

            // Déduplication stricte par `realisation_tache_id` : une même tâche (ex. En cours + Encadrement,
            // ou Encadrement + À valider) n'apparaît qu'une seule fois avec tous ses badges et actions fusionnés.
            $unifiedByKey = [];
            $upsertTask = function (string $key, array $incoming) use (&$unifiedByKey): void {
                if (!isset($unifiedByKey[$key])) {
                    $unifiedByKey[$key] = array_merge([
                        'key' => $key,
                        'realisation_tache_id' => null,
                        'tache_ordre' => null,
                        'tache_titre' => 'Tâche',
                        'projet_titre' => '',
                        'parcours_code' => '',
                        'etat_nom' => '',
                        'aide_source' => '',
                        'is_problem' => false,
                        'is_aide' => false,
                        'has_raised_hand' => false,
                        'is_multiple' => false,
                        'is_en_cours' => false,
                        'is_encadrement' => false,
                        'is_presenter' => false,
                        'is_validation' => false,
                        'has_live_coding' => false,
                        'priorite' => 2,
                        'pairs_eligibles_count' => 0,
                        'is_over_48h' => false,
                        'actions' => [],
                    ], $incoming);

                    return;
                }

                $cur = $unifiedByKey[$key];
                $cur['realisation_tache_id'] = $cur['realisation_tache_id'] ?: ($incoming['realisation_tache_id'] ?? null);
                if ($cur['tache_ordre'] === null && isset($incoming['tache_ordre'])) {
                    $cur['tache_ordre'] = $incoming['tache_ordre'];
                }
                if (($cur['tache_titre'] === '' || $cur['tache_titre'] === 'Tâche' || $cur['tache_titre'] === 'Tâche en cours') && !empty($incoming['tache_titre'])) {
                    $cur['tache_titre'] = $incoming['tache_titre'];
                }
                if (($cur['projet_titre'] === '' || $cur['projet_titre'] === '-') && !empty($incoming['projet_titre']) && $incoming['projet_titre'] !== '-') {
                    $cur['projet_titre'] = $incoming['projet_titre'];
                }
                if ($cur['parcours_code'] === '' && !empty($incoming['parcours_code'])) {
                    $cur['parcours_code'] = $incoming['parcours_code'];
                }
                if ($cur['etat_nom'] === '' && !empty($incoming['etat_nom'])) {
                    $cur['etat_nom'] = $incoming['etat_nom'];
                }
                if ($cur['aide_source'] === '' && !empty($incoming['aide_source'])) {
                    $cur['aide_source'] = $incoming['aide_source'];
                }
                foreach (['is_problem', 'is_aide', 'has_raised_hand', 'is_multiple', 'is_en_cours', 'is_encadrement', 'is_presenter', 'is_validation', 'has_live_coding', 'is_over_48h'] as $flag) {
                    $cur[$flag] = !empty($cur[$flag]) || !empty($incoming[$flag]);
                }
                if (isset($incoming['priorite'])) {
                    $cur['priorite'] = min((int) $cur['priorite'], (int) $incoming['priorite']);
                }
                if (isset($incoming['pairs_eligibles_count'])) {
                    $cur['pairs_eligibles_count'] = max((int) $cur['pairs_eligibles_count'], (int) $incoming['pairs_eligibles_count']);
                }
                $cur['actions'] = $this->mergeTaskActions($cur['actions'] ?? [], $incoming['actions'] ?? []);
                $unifiedByKey[$key] = $cur;
            };

            // 1. Tâches en problème / Besoin d'aide
            foreach ($sAide as $aRow) {
                $aRtId = (int) ($aRow['realisation_tache_id'] ?? 0);
                $key = $aRtId > 0 ? ('rt-' . $aRtId) : ('aide-' . ($aRow['id'] ?? md5((string) ($aRow['tache_titre'] ?? ''))));
                $upsertTask($key, [
                    'realisation_tache_id' => $aRtId > 0 ? $aRtId : null,
                    'tache_ordre' => isset($aRow['tache_ordre']) ? (int) $aRow['tache_ordre'] : null,
                    'tache_titre' => (string) ($aRow['tache_titre'] ?? 'Tâche'),
                    'projet_titre' => (string) ($aRow['projet_titre'] ?? ''),
                    'parcours_code' => (string) ($aRow['parcours_code'] ?? ''),
                    'etat_nom' => (string) ($aRow['source'] ?? "Besoin d'aide"),
                    'aide_source' => (string) ($aRow['source'] ?? "Besoin d'aide"),
                    'is_problem' => true,
                    'is_aide' => true,
                    'has_raised_hand' => true,
                    'actions' => $aRow['actions'] ?? [],
                ]);
            }

            // 2. Tâches en cours (IN_PROGRESS — y compris doublons MULTIPLE marqués en problème)
            foreach (($act['decorated_in_progress_taches'] ?? []) as $ipTask) {
                $ipRtId = (int) ($ipTask['realisation_tache_id'] ?? 0);
                $key = $ipRtId > 0 ? ('rt-' . $ipRtId) : ('ip-' . md5((string) ($ipTask['tache_titre'] ?? '')));
                $isMult = !empty($ipTask['is_multiple']);
                $upsertTask($key, [
                    'realisation_tache_id' => $ipRtId > 0 ? $ipRtId : null,
                    'tache_ordre' => isset($ipTask['tache_ordre']) ? (int) $ipTask['tache_ordre'] : null,
                    'tache_titre' => (string) ($ipTask['tache_titre'] ?? 'Tâche en cours'),
                    'projet_titre' => (string) ($ipTask['projet_titre'] ?? ($act['projet_titre'] ?? '')),
                    'parcours_code' => (string) ($ipTask['parcours_code'] ?? ''),
                    'etat_nom' => (string) ($ipTask['etat_nom'] ?? 'En cours'),
                    'is_en_cours' => true,
                    'is_multiple' => $isMult,
                    'is_problem' => $isMult,
                    'actions' => $ipTask['actions'] ?? [],
                ]);
            }

            // 3. Tâches en tutorat actif uniquement (En cours, Révision nécessaire ou Présentateur Live Coding)
            foreach ($sEnc as $eRow) {
                $encEtatCode = strtoupper((string) ($eRow['etat_code'] ?? ''));
                $isPresenter = !empty($eRow['is_presenter']);
                $isActiveSuivi = $isPresenter || in_array($encEtatCode, [
                    WorkflowTacheEnum::IN_PROGRESS->value,
                    WorkflowTacheEnum::REVISION_NECESSAIRE->value,
                    WorkflowTacheEnum::IN_LIVE_CODING->value,
                    WorkflowTacheEnum::A_VALIDER_LIVE_CODING->value,
                ], true);
                if (!$isActiveSuivi) {
                    continue;
                }

                $eRtId = (int) ($eRow['realisation_tache_id'] ?? 0);
                $key = $eRtId > 0 ? ('rt-' . $eRtId) : ('enc-' . ($eRow['id'] ?? md5((string) ($eRow['tache_titre'] ?? ''))));
                $upsertTask($key, [
                    'realisation_tache_id' => $eRtId > 0 ? $eRtId : null,
                    'tache_ordre' => isset($eRow['tache_ordre']) ? (int) $eRow['tache_ordre'] : null,
                    'tache_titre' => (string) ($eRow['tache_titre'] ?? 'Tâche'),
                    'projet_titre' => (string) ($eRow['projet_titre'] ?? ''),
                    'parcours_code' => (string) ($eRow['parcours_code'] ?? ''),
                    'etat_nom' => (string) ($eRow['etat_nom'] ?? 'En tutorat'),
                    'is_encadrement' => true,
                    'is_presenter' => $isPresenter,
                    'has_raised_hand' => !empty($eRow['has_raised_hand']),
                    'actions' => $eRow['actions'] ?? [],
                ]);
            }

            // 4. Tâches à valider (fusionnée si même realisation_tache_id qu'une tâche d'encadrement)
            foreach ($sVal as $vRow) {
                $vRtId = (int) ($vRow['realisation_tache_id'] ?? 0);
                $key = $vRtId > 0 ? ('rt-' . $vRtId) : ('val-' . ($vRow['id'] ?? md5((string) ($vRow['tache_titre'] ?? ''))));
                $upsertTask($key, [
                    'realisation_tache_id' => $vRtId > 0 ? $vRtId : null,
                    'tache_ordre' => isset($vRow['tache_ordre']) ? (int) $vRow['tache_ordre'] : null,
                    'tache_titre' => (string) ($vRow['tache_titre'] ?? 'Tâche'),
                    'projet_titre' => (string) ($vRow['projet_titre'] ?? ''),
                    'parcours_code' => (string) ($vRow['parcours_code'] ?? ''),
                    'etat_nom' => (string) ($vRow['statut_nom'] ?? 'À valider'),
                    'is_validation' => true,
                    'has_live_coding' => !empty($vRow['has_live_coding']),
                    'priorite' => (int) ($vRow['priorite'] ?? 2),
                    'pairs_eligibles_count' => (int) ($vRow['pairs_eligibles_count'] ?? 0),
                    'is_over_48h' => !empty($vRow['is_over_48h']),
                    'has_raised_hand' => !empty($vRow['has_raised_hand']),
                    'actions' => $vRow['actions'] ?? [],
                ]);
            }

            // Trier la liste unifiée par priorité métier : Problème/Aide -> En cours -> Encadrement -> À valider
            $allTaskItems = array_values($unifiedByKey);
            foreach ($allTaskItems as &$tItem) {
                $tItem['kind'] = !empty($tItem['is_aide'])
                    ? 'aide'
                    : (!empty($tItem['is_en_cours'])
                        ? 'en_cours'
                        : (!empty($tItem['is_encadrement']) ? 'encadrement' : 'validation'));
            }
            unset($tItem);

            usort($allTaskItems, static function (array $a, array $b): int {
                $rank = static function (array $t): int {
                    if (!empty($t['is_aide'])) return 10;
                    if (!empty($t['is_multiple'])) return 15;
                    if (!empty($t['is_presenter'])) return 20;
                    if (!empty($t['is_en_cours'])) return 30;
                    if (!empty($t['is_encadrement'])) return 40;
                    if (!empty($t['is_over_48h'])) return 45;
                    return 50;
                };
                $cmp = $rank($a) <=> $rank($b);
                if ($cmp !== 0) {
                    return $cmp;
                }

                return ((int) ($a['tache_ordre'] ?? 9999)) <=> ((int) ($b['tache_ordre'] ?? 9999));
            });

            $aideTaskItems = array_values(array_filter($allTaskItems, static fn (array $t): bool => !empty($t['is_problem'])));
            $enCoursTaskItems = array_values(array_filter($allTaskItems, static fn (array $t): bool => !empty($t['is_en_cours'])));
            $encTaskItems = array_values(array_filter($allTaskItems, static fn (array $t): bool => !empty($t['is_encadrement'])));
            $valTaskItems = array_values(array_filter($allTaskItems, static fn (array $t): bool => !empty($t['is_validation'])));

            $counts = [
                'all' => count($allTaskItems),
                'aide' => count($aideTaskItems),
                'en_cours' => count($enCoursTaskItems),
                'encadrement' => count($encTaskItems),
                'validation' => count($valTaskItems),
            ];
            $countsByStudent[$sid] = $counts;

            $cardTasksByStudent[$sid] = array_map(static fn (array $t): array => [
                'key' => $t['key'],
                'realisation_tache_id' => $t['realisation_tache_id'],
                'tache_ordre' => $t['tache_ordre'],
                'tache_titre' => $t['tache_titre'],
                'projet_titre' => (string) ($t['projet_titre'] ?? ''),
                'etat_nom' => $t['etat_nom'],
                'is_problem' => !empty($t['is_problem']),
                'is_aide' => !empty($t['is_aide']),
                'is_multiple' => !empty($t['is_multiple']),
                'is_en_cours' => !empty($t['is_en_cours']),
                'is_encadrement' => !empty($t['is_encadrement']),
                'is_presenter' => !empty($t['is_presenter']),
                'is_validation' => !empty($t['is_validation']),
                'is_over_48h' => !empty($t['is_over_48h']),
            ], $allTaskItems);

            $presenceInfo = $presenceByStudent[$sid] ?? null;

            $studentTasks[(string) $sid] = [
                'apprenant_id' => $sid,
                'apprenant_nom' => (string) ($sample['apprenant_nom'] ?? 'Apprenant'),
                'avatar_initials' => (string) ($sample['avatar_initials'] ?? $this->extractInitials((string) ($sample['apprenant_nom'] ?? ''))),
                'avatar_url' => $avatarUrlsByStudent[$sid] ?? null,
                'parcours_code' => (string) ($act['parcours_code'] ?? ($sample['parcours_code'] ?? '')),
                'statut_code' => (string) ($act['statut_code'] ?? 'OK'),
                'groupe_nom' => (string) ($act['groupe_nom'] ?? ($sample['groupe_nom'] ?? '')),
                'has_raised_hand' => !empty($sAide),
                'is_live_coding_presenter' => !empty($presenterByApprenant[$sid]),
                'presence_id' => $presenceInfo['presence_id'] ?? null,
                'presence_is_present' => $presenceInfo['is_present'] ?? (($act['statut_code'] ?? '') !== 'ABSENT'),
                'presence_toggle_url' => $presenceInfo['toggle_url'] ?? null,
                'taches_scope' => $sample['actions']['taches_scope'] ?? ['RealisationProjet.Apprenant_id' => $sid],
                'taches_full_url' => $sample['actions']['taches_full_url'] ?? ($sample['actions']['taches_modal_url'] ?? null),
                'counts' => $counts,
                'tasks' => [
                    'all' => $allTaskItems,
                    'aide' => $aideTaskItems,
                    'en_cours' => $enCoursTaskItems,
                    'encadrement' => $encTaskItems,
                    'validation' => $valTaskItems,
                ],
            ];
        }

        // Indexer les tâches unifiées par [apprenant_id][realisation_tache_id] pour réutilisation stricte dans tous les onglets
        $cardTasksByStudentAndRt = [];
        foreach ($cardTasksByStudent as $sid => $cTasks) {
            foreach ($cTasks as $ct) {
                $ctRtId = (int) ($ct['realisation_tache_id'] ?? 0);
                if ($ctRtId > 0) {
                    $cardTasksByStudentAndRt[$sid][$ctRtId] = $ct;
                }
            }
        }

        // Enrichir uniformément toutes les lignes des 4 onglets (Avatars + Cadres strictement unifiés)
        foreach ($activiteRows as &$row) {
            $aid = (int) ($row['apprenant_id'] ?? 0);
            $c = $countsByStudent[$aid] ?? ['all' => 0, 'aide' => 0, 'en_cours' => 0, 'encadrement' => 0, 'validation' => 0];
            $cardTasks = $cardTasksByStudent[$aid] ?? [];
            $row['avatar_url'] = $avatarUrlsByStudent[$aid] ?? null;
            $row['card_tasks'] = $cardTasks;
            $row['display_tasks'] = $cardTasks;
            $row['validation_count'] = $c['validation'];
            $row['encadrement_count'] = $c['encadrement'];
            $row['all_tasks_count'] = $c['all'];
        }
        unset($row);

        $syncStudentCardMeta = static function (array &$row, int $aid, ?array $act, array $c, array $avatarUrlsByStudent, array $presenterByApprenant): void {
            $row['avatar_url'] = $avatarUrlsByStudent[$aid] ?? null;
            $row['statut_code'] = (string) ($act['statut_code'] ?? ($row['statut_code'] ?? 'OK'));
            $row['tone'] = (string) ($act['tone'] ?? ($row['tone'] ?? 'success'));
            $row['aide_count'] = (int) ($act['aide_count'] ?? ($row['aide_count'] ?? (!empty($row['has_raised_hand']) ? 1 : 0)));
            $row['in_progress_count'] = (int) ($act['in_progress_count'] ?? ($row['in_progress_count'] ?? 1));
            $row['parcours_code'] = (string) (($row['parcours_code'] ?? '') !== '' ? $row['parcours_code'] : ($act['parcours_code'] ?? ''));
            $row['is_live_coding_presenter'] = !empty($row['is_presenter']) || !empty($presenterByApprenant[$aid]);
            $row['validation_count'] = $c['validation'];
            $row['encadrement_count'] = $c['encadrement'];
            $row['all_tasks_count'] = $c['all'];
        };

        foreach ($aideRows as &$row) {
            $aid = (int) ($row['apprenant_id'] ?? 0);
            $act = $aid > 0 ? ($activiteByApprenant[$aid] ?? null) : null;
            $c = $countsByStudent[$aid] ?? ['all' => 0, 'aide' => 0, 'en_cours' => 0, 'encadrement' => 0, 'validation' => 0];
            $rtId = (int) ($row['realisation_tache_id'] ?? ($row['id'] ?? 0));
            $syncStudentCardMeta($row, $aid, $act, $c, $avatarUrlsByStudent, $presenterByApprenant);
            $matched = $cardTasksByStudentAndRt[$aid][$rtId] ?? null;
            $row['display_tasks'] = [$matched ?? [
                'key' => 'aide-self-' . ($row['id'] ?? $aid),
                'tache_ordre' => isset($row['tache_ordre']) ? (int) $row['tache_ordre'] : null,
                'tache_titre' => (string) ($row['tache_titre'] ?? 'Tâche'),
                'projet_titre' => (string) ($row['projet_titre'] ?? ''),
                'is_aide' => true,
                'is_multiple' => false,
                'is_en_cours' => false,
                'is_encadrement' => false,
                'is_presenter' => false,
                'is_validation' => false,
                'is_over_48h' => false,
            ]];
        }
        unset($row);

        foreach ($encadrementRows as &$row) {
            $aid = (int) ($row['apprenant_id'] ?? 0);
            $act = $aid > 0 ? ($activiteByApprenant[$aid] ?? null) : null;
            $c = $countsByStudent[$aid] ?? ['all' => 0, 'aide' => 0, 'en_cours' => 0, 'encadrement' => 0, 'validation' => 0];
            $rtId = (int) ($row['realisation_tache_id'] ?? ($row['id'] ?? 0));
            $syncStudentCardMeta($row, $aid, $act, $c, $avatarUrlsByStudent, $presenterByApprenant);
            $matched = $cardTasksByStudentAndRt[$aid][$rtId] ?? null;
            $row['display_tasks'] = [$matched ?? [
                'key' => 'enc-self-' . ($row['id'] ?? $aid),
                'tache_ordre' => isset($row['tache_ordre']) ? (int) $row['tache_ordre'] : null,
                'tache_titre' => (string) ($row['tache_titre'] ?? 'Tâche'),
                'projet_titre' => (string) ($row['projet_titre'] ?? ''),
                'is_aide' => !empty($row['has_raised_hand']),
                'is_multiple' => false,
                'is_en_cours' => strtoupper((string) ($row['etat_code'] ?? '')) === WorkflowTacheEnum::IN_PROGRESS->value,
                'is_encadrement' => true,
                'is_presenter' => !empty($row['is_presenter']),
                'is_validation' => false,
                'is_over_48h' => false,
            ]];
        }
        unset($row);

        foreach ($validationRows as &$row) {
            $aid = (int) ($row['apprenant_id'] ?? 0);
            $act = $aid > 0 ? ($activiteByApprenant[$aid] ?? null) : null;
            $c = $countsByStudent[$aid] ?? ['all' => 0, 'aide' => 0, 'en_cours' => 0, 'encadrement' => 0, 'validation' => 0];
            $rtId = (int) ($row['realisation_tache_id'] ?? ($row['id'] ?? 0));
            $syncStudentCardMeta($row, $aid, $act, $c, $avatarUrlsByStudent, $presenterByApprenant);
            $row['validation_count'] = max(1, (int) ($c['validation'] ?? 1));
            $matched = $cardTasksByStudentAndRt[$aid][$rtId] ?? null;
            $row['display_tasks'] = [$matched ?? [
                'key' => 'val-self-' . ($row['id'] ?? $aid),
                'tache_ordre' => isset($row['tache_ordre']) ? (int) $row['tache_ordre'] : null,
                'tache_titre' => (string) ($row['tache_titre'] ?? 'Tâche'),
                'projet_titre' => (string) ($row['projet_titre'] ?? ''),
                'is_aide' => false,
                'is_multiple' => false,
                'is_en_cours' => false,
                'is_encadrement' => false,
                'is_presenter' => false,
                'is_validation' => true,
                'is_over_48h' => !empty($row['is_over_48h']),
            ]];
        }
        unset($row);

        return [$activiteRows, $encadrementRows, $validationRows, $aideRows, $studentTasks];
    }

    /**
     * Sépare les tâches actives par palier pédagogique pour les 3 onglets :
     * - `encadrement` (« En tutorat », N1 / non-N2/N3)
     * - `prototype` (« Prototype », N2)
     * - `realisation` (« Réalisation », N3)
     * En complétant `N2` / `N3` avec les tâches `IN_PROGRESS` visibles dans `activite` (dédupliquées par `realisation_tache_id`).
     *
     * @param  array<int, array<string, mixed>>  $activiteRows
     * @param  array<int, array<string, mixed>>  $encadrementRows
     * @param  array<int, array<string, mixed>>  $encadrementBanners
     * @return array{0: array<int, array<string, mixed>>, 1: array<int, array<string, mixed>>, 2: array<int, array<string, mixed>>, 3: array<int, array<string, mixed>>, 4: array<int, array<string, mixed>>, 5: array<int, array<string, mixed>>}
     */
    protected function partitionPhaseTabs(
        User $user,
        array $activiteRows,
        array $encadrementRows,
        array $encadrementBanners
    ): array {
        $tutoratBanners = [];
        $prototypeBanners = [];
        $realisationBanners = [];

        foreach ($encadrementBanners as $banner) {
            $code = strtoupper(trim((string) ($banner['parcours_code'] ?? '')));
            if ($code === 'N2') {
                $prototypeBanners[] = $banner;
            } elseif ($code === 'N3') {
                $realisationBanners[] = $banner;
            } else {
                $tutoratBanners[] = $banner;
            }
        }

        $tutoratRows = [];
        $prototypeRows = [];
        $realisationRows = [];
        $seenPrototypeRt = [];
        $seenRealisationRt = [];

        foreach ($encadrementRows as $row) {
            $code = strtoupper(trim((string) ($row['parcours_code'] ?? '')));
            $rtId = (int) ($row['realisation_tache_id'] ?? ($row['id'] ?? 0));
            if ($code === 'N2') {
                if ($rtId > 0) {
                    $seenPrototypeRt[$rtId] = true;
                }
                $prototypeRows[] = $row;
            } elseif ($code === 'N3') {
                if ($rtId > 0) {
                    $seenRealisationRt[$rtId] = true;
                }
                $realisationRows[] = $row;
            } else {
                $tutoratRows[] = $row;
            }
        }

        foreach ($activiteRows as $act) {
            if (($act['statut_code'] ?? '') === 'ABSENT') {
                continue;
            }
            $tasks = is_array($act['decorated_in_progress_taches'] ?? null) ? $act['decorated_in_progress_taches'] : [];
            foreach ($tasks as $t) {
                if (!is_array($t)) {
                    continue;
                }
                $code = strtoupper(trim((string) ($t['parcours_code'] ?? '')));
                if (!in_array($code, ['N2', 'N3'], true)) {
                    continue;
                }
                $rtId = (int) ($t['realisation_tache_id'] ?? 0);
                if ($rtId <= 0) {
                    continue;
                }
                if ($code === 'N2' && isset($seenPrototypeRt[$rtId])) {
                    continue;
                }
                if ($code === 'N3' && isset($seenRealisationRt[$rtId])) {
                    continue;
                }

                $actions = is_array($t['actions'] ?? null) ? $t['actions'] : [];
                $etatCode = (string) ($t['etat_code'] ?? WorkflowTacheEnum::IN_PROGRESS->value);
                if (empty($actions['pause_url']) && strtoupper($etatCode) === WorkflowTacheEnum::IN_PROGRESS->value) {
                    $authCtx = ['owner_formateur_id' => $t['formateur_id'] ?? ($act['formateur_id'] ?? null)];
                    $actions['pause_url'] = $this->safeRoute($user, 'realisationTaches.mettreEnPauseDepuisWidget', ['id' => $rtId], $authCtx);
                }

                $promoted = [
                    'id' => $rtId,
                    'entity_type' => 'realisation_tache',
                    'entity_id' => $rtId,
                    'realisation_tache_id' => $rtId,
                    'tache_affectation_id' => null,
                    'affectation_projet_id' => $act['affectation_projet_id'] ?? null,
                    'tache_id' => $t['tache_id'] ?? null,
                    'tache_ordre' => $t['tache_ordre'] ?? null,
                    'tache_titre' => (string) ($t['tache_titre'] ?? 'Tâche'),
                    'projet_titre' => (string) ($t['projet_titre'] ?? ($act['projet_titre'] ?? '')),
                    'parcours_code' => $code,
                    'apprenant_id' => $act['apprenant_id'] ?? null,
                    'apprenant_nom' => (string) ($act['apprenant_nom'] ?? 'Apprenant'),
                    'groupe_id' => $act['groupe_id'] ?? null,
                    'groupe_nom' => (string) ($act['groupe_nom'] ?? ''),
                    'avatar_initials' => (string) ($act['avatar_initials'] ?? 'AP'),
                    'avatar_url' => $act['avatar_url'] ?? null,
                    'presence_id' => $act['presence_id'] ?? null,
                    'presence_is_present' => $act['presence_is_present'] ?? null,
                    'presence_toggle_url' => $act['presence_toggle_url'] ?? null,
                    'formateur_id' => $t['formateur_id'] ?? ($act['formateur_id'] ?? null),
                    'etat_code' => $etatCode,
                    'etat_nom' => (string) ($t['etat_nom'] ?? 'En cours'),
                    'statut_code' => (string) ($act['statut_code'] ?? 'OK'),
                    'has_raised_hand' => !empty($t['has_raised_hand']) || !empty($act['has_raised_hand']),
                    'aide_count' => (int) ($act['aide_count'] ?? (!empty($act['has_raised_hand']) ? 1 : 0)),
                    'in_progress_count' => (int) ($act['in_progress_count'] ?? 1),
                    'is_presenter' => !empty($t['is_presenter']),
                    'is_live_coding_presenter' => !empty($act['is_live_coding_presenter']),
                    'is_running' => false,
                    'validation_count' => (int) ($act['validation_count'] ?? 0),
                    'tone' => (string) ($act['tone'] ?? (!empty($act['has_raised_hand']) ? 'danger' : 'success')),
                    'is_urgent' => !empty($act['is_urgent']) || !empty($act['has_raised_hand']),
                    'actions' => $actions,
                    'display_tasks' => [[
                        'key' => strtolower($code) . '-self-' . $rtId,
                        'tache_ordre' => $t['tache_ordre'] ?? null,
                        'tache_titre' => (string) ($t['tache_titre'] ?? 'Tâche'),
                        'projet_titre' => (string) ($t['projet_titre'] ?? ($act['projet_titre'] ?? '')),
                        'is_aide' => !empty($t['has_raised_hand']) || !empty($act['has_raised_hand']),
                        'is_multiple' => !empty($t['is_multiple']),
                        'is_en_cours' => strtoupper($etatCode) === WorkflowTacheEnum::IN_PROGRESS->value,
                        'is_encadrement' => !empty($t['is_encadrement']),
                        'is_presenter' => !empty($t['is_presenter']),
                        'is_validation' => false,
                        'is_over_48h' => false,
                    ]],
                ];

                if ($code === 'N2') {
                    $seenPrototypeRt[$rtId] = true;
                    $prototypeRows[] = $promoted;
                } else {
                    $seenRealisationRt[$rtId] = true;
                    $realisationRows[] = $promoted;
                }
            }
        }

        return [
            $tutoratBanners,
            $tutoratRows,
            $prototypeBanners,
            $prototypeRows,
            $realisationBanners,
            $realisationRows,
        ];
    }

    /**
     * Charge les URLs de photos de profil (`profile_image`) en 1 seule requête groupée.
     *
     * @param  array<int, int>  $studentIds
     * @return array<int, string|null>
     */
    protected function resolveStudentAvatarUrls(array $studentIds): array
    {
        if (empty($studentIds)) {
            return [];
        }

        try {
            $images = Apprenant::withoutGlobalScopes()
                ->whereIn('id', $studentIds)
                ->pluck('profile_image', 'id');

            $out = [];
            foreach ($images as $id => $raw) {
                $clean = trim((string) ($raw ?? ''));
                if ($clean === '') {
                    $out[(int) $id] = null;
                    continue;
                }
                if (str_starts_with($clean, 'http://') || str_starts_with($clean, 'https://') || str_starts_with($clean, '/')) {
                    $out[(int) $id] = $clean;
                } else {
                    $out[(int) $id] = asset('storage/' . ltrim($clean, '/'));
                }
            }

            return $out;
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * Résout pour chaque apprenant sa présence sur une séance ouverte du jour (bascule 1 clic dans le détail).
     *
     * @param  array<int, int>  $studentIds
     * @param  array<int, array<string, mixed>>  $absentsRows
     * @return array<int, array{presence_id: int, is_present: bool, toggle_url: ?string}>
     */
    protected function resolveOpenSeancePresenceByStudent(array $studentIds, array $absentsRows, ?User $user): array
    {
        if (empty($studentIds) || empty($absentsRows) || !$user || !Route::has('presences.changerStatut')) {
            return [];
        }

        $openSeanceIds = [];
        $ownerBySeance = [];
        foreach ($absentsRows as $seanceRow) {
            $sid = (int) ($seanceRow['seance_formation_id'] ?? 0);
            if ($sid > 0 && empty($seanceRow['est_cloturee'])) {
                $openSeanceIds[] = $sid;
                $ownerBySeance[$sid] = $seanceRow['formateur_id'] ?? null;
            }
        }
        if (empty($openSeanceIds)) {
            return [];
        }

        try {
            $presences = Presence::query()
                ->whereIn('seance_formation_id', $openSeanceIds)
                ->whereIn('apprenant_id', $studentIds)
                ->orderByDesc('seance_formation_id')
                ->get(['id', 'seance_formation_id', 'apprenant_id', 'est_present']);

            $out = [];
            foreach ($presences as $presence) {
                $aid = (int) $presence->apprenant_id;
                if ($aid <= 0 || isset($out[$aid])) {
                    continue;
                }
                $authCtx = ['owner_formateur_id' => $ownerBySeance[(int) $presence->seance_formation_id] ?? null];
                $toggleUrl = $this->safeRoute($user, 'presences.changerStatut', ['id' => (int) $presence->id], $authCtx);
                if (!$toggleUrl) {
                    continue;
                }
                $out[$aid] = [
                    'presence_id' => (int) $presence->id,
                    'is_present' => (bool) $presence->est_present,
                    'toggle_url' => $toggleUrl,
                ];
            }

            return $out;
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * Retourne la progression APC réelle d'un apprenant (`RealisationCompetence` + `RealisationMicroCompetence`),
     * chargée paresseusement au clic sur l'onglet « Compétences » du panneau droit.
     *
     * @return array<string, mixed>
     */
    public function buildStudentCompetencesPayload(User $user, int $apprenantId, ?int $projetId = null): array
    {
        $activeCompIds = [];
        $activeMicroIds = [];

        if ($projetId !== null && $projetId > 0) {
            try {
                $mobilisations = MobilisationUa::query()
                    ->with('uniteApprentissage.microCompetence:id,competence_id')
                    ->where('projet_id', $projetId)
                    ->get();

                foreach ($mobilisations as $mob) {
                    $mc = $mob->uniteApprentissage?->microCompetence;
                    if ($mc) {
                        $activeMicroIds[(int) $mc->id] = true;
                        if ($mc->competence_id) {
                            $activeCompIds[(int) $mc->competence_id] = true;
                        }
                    }
                }
            } catch (\Throwable) {
                $activeCompIds = [];
                $activeMicroIds = [];
            }
        }

        $records = RealisationCompetence::query()
            ->with([
                'competence:id,code,mini_code,nom,module_id',
                'competence.module:id,nom',
                'etatRealisationCompetence:id,nom,code,sys_color_id',
                'etatRealisationCompetence.sysColor:id,hex',
                'realisationMicroCompetences' => static fn ($q) => $q->with([
                    'microCompetence:id,ordre,code,titre,sous_titre,competence_id',
                    'etatRealisationMicroCompetence:id,nom,code,sys_color_id',
                    'etatRealisationMicroCompetence.sysColor:id,hex',
                ]),
            ])
            ->where('apprenant_id', $apprenantId)
            ->get();

        $competences = [];
        $sumProg = 0.0;
        $valideesCount = 0;
        $enCoursCount = 0;

        foreach ($records as $rc) {
            $comp = $rc->competence;
            $compId = (int) $rc->competence_id;
            $isActiveProject = isset($activeCompIds[$compId]);
            $progression = $rc->progression_cache !== null ? round((float) $rc->progression_cache, 1) : 0.0;
            $etatCode = strtoupper((string) ($rc->etatRealisationCompetence?->code ?? ''));
            $etatNom = (string) ($rc->etatRealisationCompetence?->nom ?? '—');

            $sumProg += $progression;
            if (in_array($etatCode, ['VALIDE', 'VALIDEE', 'APPROVED', 'ACQUISE'], true) || $progression >= 100.0) {
                $valideesCount++;
            } elseif ($progression > 0.0 || in_array($etatCode, ['EN_COURS', 'IN_PROGRESS'], true)) {
                $enCoursCount++;
            }

            $micros = [];
            foreach ($rc->realisationMicroCompetences as $rmc) {
                $mc = $rmc->microCompetence;
                $mcId = (int) $rmc->micro_competence_id;
                $micros[] = [
                    'id' => (int) $rmc->id,
                    'micro_competence_id' => $mcId,
                    'ordre' => (int) ($mc?->ordre ?? 999),
                    'code' => (string) ($mc?->code ?? ''),
                    'titre' => (string) ($mc?->titre ?? 'Micro-compétence'),
                    'progression_pct' => $rmc->progression_cache !== null ? round((float) $rmc->progression_cache, 1) : 0.0,
                    'taux_rythme_pct' => $rmc->taux_rythme_cache !== null ? round((float) $rmc->taux_rythme_cache, 1) : null,
                    'etat_nom' => (string) ($rmc->etatRealisationMicroCompetence?->nom ?? '—'),
                    'etat_color' => (string) ($rmc->etatRealisationMicroCompetence?->sysColor?->hex ?? '#64748b'),
                    'is_active_project' => isset($activeMicroIds[$mcId]),
                ];
            }

            usort($micros, static function (array $a, array $b): int {
                $actCmp = ((int) $b['is_active_project']) <=> ((int) $a['is_active_project']);
                if ($actCmp !== 0) {
                    return $actCmp;
                }

                return $a['ordre'] <=> $b['ordre'];
            });

            $competences[] = [
                'id' => (int) $rc->id,
                'competence_id' => $compId,
                'code' => (string) ($comp?->mini_code ?: ($comp?->code ?? '')),
                'nom' => (string) ($comp?->nom ?? ('Compétence #' . $compId)),
                'module_nom' => (string) ($comp?->module?->nom ?? ''),
                'progression_pct' => $progression,
                'progression_ideal_pct' => $rc->progression_ideal_cache !== null ? round((float) $rc->progression_ideal_cache, 1) : null,
                'taux_rythme_pct' => $rc->taux_rythme_cache !== null ? round((float) $rc->taux_rythme_cache, 1) : null,
                'has_rythme_data' => $rc->taux_rythme_cache !== null,
                'note' => $rc->note_cache !== null ? (float) $rc->note_cache : null,
                'bareme' => $rc->bareme_cache !== null ? (float) $rc->bareme_cache : null,
                'etat_nom' => $etatNom,
                'etat_code' => $etatCode,
                'etat_color' => (string) ($rc->etatRealisationCompetence?->sysColor?->hex ?? '#64748b'),
                'lecture_pedagogique' => $rc->lecture_pedagogique,
                'is_active_project' => $isActiveProject,
                'micro_competences' => $micros,
            ];
        }

        usort($competences, static function (array $a, array $b): int {
            $actCmp = ((int) $b['is_active_project']) <=> ((int) $a['is_active_project']);
            if ($actCmp !== 0) {
                return $actCmp;
            }

            return strcasecmp($a['code'] . ' ' . $a['nom'], $b['code'] . ' ' . $b['nom']);
        });

        $total = count($competences);

        return [
            'apprenant_id' => $apprenantId,
            'summary' => [
                'total' => $total,
                'avg_progression' => $total > 0 ? round($sumProg / $total, 1) : null,
                'validees' => $valideesCount,
                'en_cours' => $enCoursCount,
                'full_url' => $this->safeRoute($user, 'realisationCompetences.index', ['apprenant_id' => $apprenantId]),
            ],
            'competences' => $competences,
        ];
    }

    /**
     * Fusionne deux cartes d'actions rapides sans écraser une URL déjà résolue par `null`.
     *
     * @param  array<string, mixed>  $base
     * @param  array<string, mixed>  $extra
     * @return array<string, mixed>
     */
    protected function mergeTaskActions(array $base, array $extra): array
    {
        $merged = $base;
        foreach ($extra as $key => $value) {
            $hasValue = $value !== null && $value !== '' && $value !== [];
            $curEmpty = !isset($merged[$key]) || $merged[$key] === null || $merged[$key] === '' || $merged[$key] === false || $merged[$key] === [];
            if ($hasValue && $curEmpty) {
                $merged[$key] = $value;
            }
        }

        return $merged;
    }

    protected function extractInitials(string $fullName): string
    {
        $parts = preg_split('/\s+/u', trim($fullName)) ?: [];
        $parts = array_values(array_filter($parts, static fn (string $p): bool => $p !== ''));
        if (empty($parts)) {
            return 'AP';
        }
        if (count($parts) === 1) {
            return mb_strtoupper(mb_substr($parts[0], 0, 2));
        }

        return mb_strtoupper(mb_substr($parts[0], 0, 1) . mb_substr($parts[count($parts) - 1], 0, 1));
    }

    /**
     * @param  array<string, mixed>  $params
     * @param  array<string, mixed>  $authCtx
     */
    protected function safeRoute(User $user, string $routeName, array $params = [], array $authCtx = []): ?string
    {
        if (!Route::has($routeName)) {
            return null;
        }
        if (!$this->authorizer->canAccessRoute($user, $routeName, $authCtx)) {
            return null;
        }

        try {
            return route($routeName, $params);
        } catch (\Throwable) {
            return null;
        }
    }
}
