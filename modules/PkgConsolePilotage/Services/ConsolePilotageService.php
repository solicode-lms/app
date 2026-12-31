<?php

namespace Modules\PkgConsolePilotage\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\Route;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgConsolePilotage\Services\ConsoleAbsentsJourService;
use Modules\PkgConsolePilotage\Services\ConsoleActiviteSeanceService;
use Modules\PkgConsolePilotage\Services\ConsoleBesoinAideService;
use Modules\PkgConsolePilotage\Services\ConsoleEncadrementTutoService;
use Modules\PkgConsolePilotage\Services\ConsoleValidationFileService;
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

        [$activiteRows, $encadrementRows, $validationRows, $aideRows] = $this->enrichClassroomAvatars(
            $activiteRows,
            $encadrementRows,
            $validationRows,
            $aideRows
        );

        $oldestAt = $this->statEngine->getOldestComputedAt() ?? Carbon::now();

        return [
            'version' => $this->getVersionHash($user, $context),
            'updated_at' => $oldestAt->format('d/m/Y à H:i'),
            'updated_time' => $oldestAt->format('H:i'),
            'badges' => [
                'activite' => $activiteMetric->payload['summary'] ?? [],
                'encadrement' => $encadrementMetric->payload['summary'] ?? [],
                'validation' => $validationMetric->payload['summary'] ?? [],
                'aide' => $aideMetric->payload['summary'] ?? [],
                'absents' => $absentsMetric->payload['summary'] ?? [],
            ],
            'activite' => $activiteRows,
            'encadrement' => [
                'banners' => $encadrementBanners,
                'rows' => $encadrementRows,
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
            'tache_titre' => (string) ($rt->tache?->titre ?? ('Tâche #' . $rt->tache_id)),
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
        return array_map(function (array $row) use ($user): array {
            $tasks = is_array($row['in_progress_taches'] ?? null) ? $row['in_progress_taches'] : [];
            $autoriserUrl = null;
            foreach ($tasks as $t) {
                if (($t['etat_code'] ?? '') === WorkflowTacheEnum::IN_PROGRESS->value && empty($t['is_parallel_allowed']) && !empty($t['id'])) {
                    $autoriserUrl = $this->safeRoute($user, 'realisationTaches.autoriserParallele', ['id' => (int) $t['id']], ['owner_formateur_id' => $t['formateur_id'] ?? null]);
                    if ($autoriserUrl) {
                        break;
                    }
                }
            }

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

            $row['actions'] = [
                'autoriser_parallele_url' => $row['statut_code'] === 'MULTIPLE' ? $autoriserUrl : null,
                'taches_scope' => $tachesScope,
                'taches_modal_url' => $this->safeRoute($user, 'realisationTaches.index', $tachesParams),
                'taches_full_url' => $this->safeRoute($user, 'realisationTaches.index', $tachesParams),
                'groupe_tache_scope' => $groupeTacheScope,
                'groupe_tache_modal_url' => !empty($groupeTacheParams) ? $this->safeRoute($user, 'realisationTaches.index', $groupeTacheParams) : null,
                'drawer_url' => ($row['entity_type'] ?? '') === 'realisation_tache' && !empty($row['entity_id'])
                    ? route('consolePilotage.drawer.task', ['id' => (int) $row['entity_id']])
                    : null,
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

            return [
                'mode' => $lc['mode'] ?? 'live_coding_n1',
                'parcours_code' => $lc['parcours_code'] ?? 'N1',
                'tache_affectation_id' => $taId,
                'tache_id' => $lc['tache_id'] ?? null,
                'tache_titre' => (string) ($lc['tache_titre'] ?? ''),
                'projet_titre' => (string) ($lc['projet_titre'] ?? ''),
                'groupe_nom' => (string) ($lc['groupe_nom'] ?? ''),
                'progression' => (int) round((float) ($lc['progression'] ?? 0)),
                'progression_seuil_cible' => (int) floor((float) ($lc['progression'] ?? 0)),
                'seuil' => (int) ($lc['seuil'] ?? 50),
                'seuil_atteint' => !empty($lc['seuil_atteint']),
                'manquants_pour_seuil' => (int) ($lc['manquants_pour_seuil'] ?? 0),
                'realisees_count' => (int) ($lc['realisees_count'] ?? 0),
                'actives_count' => (int) ($lc['actives_count'] ?? 0),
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
        return array_map(function (array $row) use ($user): array {
            $rtId = (int) ($row['realisation_tache_id'] ?? 0);
            $taId = $row['tache_affectation_id'] ?? null;
            $authCtx = ['owner_formateur_id' => $row['formateur_id'] ?? null];
            $etat = (string) ($row['etat_code'] ?? '');
            $isRunning = !empty($row['is_running']);

            $row['actions'] = [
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
                'drawer_url' => $rtId > 0 ? route('consolePilotage.drawer.task', ['id' => $rtId]) : null,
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
        return array_map(function (array $row) use ($user): array {
            $rtId = (int) ($row['realisation_tache_id'] ?? 0);
            $authCtx = ['owner_formateur_id' => $row['formateur_id'] ?? null];

            $row['actions'] = [
                'valider_url' => $this->safeRoute($user, 'realisationTaches.validerDepuisWidget', ['id' => $rtId], $authCtx),
                'drawer_url' => $rtId > 0 ? route('consolePilotage.drawer.task', ['id' => $rtId]) : null,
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
        return array_map(function (array $row) use ($user): array {
            $rtId = (int) ($row['realisation_tache_id'] ?? 0);
            $authCtx = ['owner_formateur_id' => $row['formateur_id'] ?? null];
            $etat = (string) ($row['etat_code'] ?? '');

            $row['actions'] = [
                'marquer_traite_url' => $this->safeRoute($user, 'realisationTaches.marquerAccompagne', ['id' => $rtId], $authCtx),
                'en_cours_url' => !in_array($etat, [WorkflowTacheEnum::IN_PROGRESS->value, WorkflowTacheEnum::APPROVED->value, WorkflowTacheEnum::VALIDE_INTERMEDIAIRE->value], true)
                    ? $this->safeRoute($user, 'realisationTaches.mettreEnCoursDepuisWidget', ['id' => $rtId], $authCtx)
                    : null,
                'drawer_url' => $rtId > 0 ? route('consolePilotage.drawer.task', ['id' => $rtId]) : null,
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
     * (`statut_code` d'activité préservé + `has_raised_hand` / `is_live_coding_presenter` + `avatar_initials`).
     *
     * @param  array<int, array<string, mixed>>  $activiteRows
     * @param  array<int, array<string, mixed>>  $encadrementRows
     * @param  array<int, array<string, mixed>>  $validationRows
     * @param  array<int, array<string, mixed>>  $aideRows
     * @return array{0: array<int, array<string, mixed>>, 1: array<int, array<string, mixed>>, 2: array<int, array<string, mixed>>, 3: array<int, array<string, mixed>>}
     */
    protected function enrichClassroomAvatars(
        array $activiteRows,
        array $encadrementRows,
        array $validationRows,
        array $aideRows
    ): array {
        $aideByApprenant = [];
        foreach ($aideRows as &$aide) {
            $aide['avatar_initials'] = $this->extractInitials((string) ($aide['apprenant_nom'] ?? ''));
            $aide['has_raised_hand'] = true;
            $aid = (int) ($aide['apprenant_id'] ?? 0);
            if ($aid > 0 && !isset($aideByApprenant[$aid])) {
                $aideByApprenant[$aid] = $aide;
            }
        }
        unset($aide);

        $presenterByApprenant = [];
        foreach ($encadrementRows as &$enc) {
            $enc['avatar_initials'] = $this->extractInitials((string) ($enc['apprenant_nom'] ?? ''));
            $eid = (int) ($enc['apprenant_id'] ?? 0);
            $enc['has_raised_hand'] = $eid > 0 && isset($aideByApprenant[$eid]);
            if ($eid > 0 && !empty($enc['is_presenter']) && !empty($enc['is_running'])) {
                $presenterByApprenant[$eid] = true;
            }
        }
        unset($enc);

        foreach ($validationRows as &$val) {
            $val['avatar_initials'] = $this->extractInitials((string) ($val['apprenant_nom'] ?? ''));
            $vid = (int) ($val['apprenant_id'] ?? 0);
            $val['has_raised_hand'] = $vid > 0 && isset($aideByApprenant[$vid]);
        }
        unset($val);

        $activiteByApprenant = [];
        foreach ($activiteRows as &$row) {
            $aid = (int) ($row['apprenant_id'] ?? 0);
            $aideMatch = $aid > 0 ? ($aideByApprenant[$aid] ?? null) : null;
            $hasRaisedHand = $aideMatch !== null;
            $isPresenter = $aid > 0 && !empty($presenterByApprenant[$aid]);

            $row['avatar_initials'] = $this->extractInitials((string) ($row['apprenant_nom'] ?? ''));
            $row['has_raised_hand'] = $hasRaisedHand;
            $row['aide_source'] = $hasRaisedHand ? (string) ($aideMatch['source'] ?? "Besoin d'aide") : null;
            $row['aide_tache_titre'] = $hasRaisedHand ? (string) ($aideMatch['tache_titre'] ?? '') : null;
            $row['aide_realisation_tache_id'] = $hasRaisedHand ? (int) ($aideMatch['realisation_tache_id'] ?? 0) : null;
            $row['is_live_coding_presenter'] = $isPresenter;
            $row['is_urgent'] = !empty($row['is_urgent']) || $hasRaisedHand;

            $basePriority = (int) ($row['priority'] ?? 30);
            if ($hasRaisedHand) {
                $row['priority'] = max($basePriority, 120);
            } elseif ($isPresenter) {
                $row['priority'] = max($basePriority, 110);
            }

            if ($hasRaisedHand) {
                $row['actions'] = array_merge($row['actions'] ?? [], [
                    'marquer_traite_url' => $aideMatch['actions']['marquer_traite_url'] ?? null,
                    'en_cours_url' => $aideMatch['actions']['en_cours_url'] ?? null,
                    'drawer_url' => ($row['actions']['drawer_url'] ?? null) ?: ($aideMatch['actions']['drawer_url'] ?? null),
                ]);
            }

            if ($aid > 0) {
                $activiteByApprenant[$aid] = [
                    'statut_code' => (string) ($row['statut_code'] ?? 'OK'),
                    'parcours_code' => (string) ($row['parcours_code'] ?? 'N1'),
                    'is_live_coding_presenter' => $isPresenter,
                ];
            }
        }
        unset($row);

        // Compléter `aideRows` avec le statut d'activité de l'apprenant pour afficher le même avatar cumulatif dans l'onglet Mains levées
        foreach ($aideRows as &$aide) {
            $aid = (int) ($aide['apprenant_id'] ?? 0);
            $act = $aid > 0 ? ($activiteByApprenant[$aid] ?? null) : null;
            $aide['statut_code'] = $act['statut_code'] ?? 'OK';
            $aide['parcours_code'] = $act['parcours_code'] ?? 'N1';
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

        return [$activiteRows, $encadrementRows, $validationRows, $aideRows];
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
