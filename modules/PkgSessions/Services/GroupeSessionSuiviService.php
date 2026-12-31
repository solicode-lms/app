<?php

namespace Modules\PkgSessions\Services;

use Illuminate\Support\Collection;
use Modules\Core\App\Exceptions\BlException;
use Modules\Core\Services\ActiveAnneeFormationService;
use Modules\Core\Services\UserPackageParametreService;
use Modules\PkgApprenants\Models\Groupe;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgCreationProjet\Models\Projet;
use Modules\PkgFormation\Models\Formateur;
use Modules\PkgNotification\App\Enums\DiscussionStatutEnum;
use Modules\PkgNotification\Models\Discussion;
use Modules\PkgRealisationProjets\Models\AffectationProjet;
use Modules\PkgSessions\App\Enums\WorkflowValidationCibleEnum;
use Modules\PkgSessions\Models\ChapitreValidation;
use Modules\PkgSessions\Models\SessionFormation;
use Modules\PkgSessions\Models\SessionValidation;
use Modules\PkgSessions\Models\WorkflowValidationSession;
use Modules\PkgSessions\Services\Traits\SessionFormation\SessionTutorielsValidationTrait;

/**
 * Calcule le suivi opérationnel des Groupes (Projet en cours issu uniquement d'AffectationProjet
 * lié à une SessionFormation, Projet / Session suivante, statut de chaque étape dynamique et garde d'affectation).
 */
class GroupeSessionSuiviService
{
    use SessionTutorielsValidationTrait;

    public const PARAM_PACKAGE = 'PkgSessions';
    public const PARAM_SEUIL_KEY = 'etape_validation_requise';

    /**
     * Retourne le code d'étape de validation exigé par l'utilisateur (plancher obligatoire = V1).
     */
    public function getRequiredValidationStepCode(?User $user, ?Collection $activeSteps = null): string
    {
        $workflowService = app(WorkflowValidationSessionService::class);
        $steps = $activeSteps ?? $workflowService->getActiveSteps();
        $mandatory = $workflowService->getMandatoryStep($steps);
        $defaultCode = $mandatory?->code ?? 'V1';

        if (!$user) {
            return $defaultCode;
        }

        $configured = (string) app(UserPackageParametreService::class)->getParametre(
            (int) $user->id,
            self::PARAM_PACKAGE,
            self::PARAM_SEUIL_KEY,
            $defaultCode
        );

        $chosen = $steps->firstWhere('code', strtoupper(trim($configured)));
        if (!$chosen) {
            return $defaultCode;
        }

        if ($mandatory && (int) $chosen->ordre < (int) $mandatory->ordre) {
            return $defaultCode;
        }

        return $chosen->code;
    }

    /**
     * Enregistre le seuil de validation choisi par le formateur (ne peut jamais être inférieur à V1).
     *
     * @throws BlException
     */
    public function setRequiredValidationStepCode(User $user, string $stepCode): string
    {
        $workflowService = app(WorkflowValidationSessionService::class);
        $steps = $workflowService->getActiveSteps();
        $mandatory = $workflowService->getMandatoryStep($steps);
        $normalized = strtoupper(trim($stepCode));

        $chosen = $steps->firstWhere('code', $normalized);
        if (!$chosen) {
            throw new BlException(__('Étape de validation « :code » introuvable ou inactive.', ['code' => $normalized]));
        }

        if ($mandatory && (int) $chosen->ordre < (int) $mandatory->ordre) {
            throw new BlException(__('Le niveau minimal obligatoire pour affecter une session est :code.', ['code' => $mandatory->code]));
        }

        app(UserPackageParametreService::class)->setParametres(
            (int) $user->id,
            self::PARAM_PACKAGE,
            [self::PARAM_SEUIL_KEY => $chosen->code]
        );

        return $chosen->code;
    }

    /**
     * Vérifie qu'une SessionFormation peut être affectée (V1 obligatoire + seuil formateur respecté).
     *
     * @throws BlException
     */
    public function assertSessionCanBeAssigned(SessionFormation $session, ?User $user = null): void
    {
        $summary = $this->getSessionValidationSummary($session, null, $user);

        if (!$summary['peut_affecter_session']) {
            throw new BlException($summary['block_reason'] ?: __('La session n’a pas encore atteint le niveau de validation requis.'));
        }
    }

    /**
     * Résumé de validation d'une SessionFormation isolée.
     *
     * @return array<string, mixed>
     */
    public function getSessionValidationSummary(
        SessionFormation $session,
        ?Collection $activeSteps = null,
        ?User $user = null
    ): array {
        $workflowService = app(WorkflowValidationSessionService::class);
        $steps = $activeSteps ?? $workflowService->getActiveSteps();
        $batch = $this->buildSessionValidationSummaries(collect([$session]), $steps, $user);

        return $batch[$session->id];
    }

    /**
     * Calcule les résumés de validation en lot sans N+1 pour un ensemble de SessionFormation.
     *
     * @param  Collection<int, SessionFormation>  $sessions
     * @param  Collection<int, WorkflowValidationSession>  $activeSteps
     * @return array<int, array<string, mixed>>
     */
    public function buildSessionValidationSummaries(
        Collection $sessions,
        Collection $activeSteps,
        ?User $user = null
    ): array {
        if ($sessions->isEmpty()) {
            return [];
        }

        $workflowService = app(WorkflowValidationSessionService::class);
        $mandatoryStep = $workflowService->getMandatoryStep($activeSteps);
        $requiredCode = $this->getRequiredValidationStepCode($user, $activeSteps);
        $requiredStep = $activeSteps->firstWhere('code', $requiredCode) ?? $mandatoryStep;

        $eloquentSessions = $sessions instanceof \Illuminate\Database\Eloquent\Collection
            ? $sessions
            : new \Illuminate\Database\Eloquent\Collection($sessions->all());
        $eloquentSessions->loadMissing('alignementUas.uniteApprentissage.chapitres');

        $sessionIds = $sessions->pluck('id')->all();
        $chapitreIdsBySession = [];
        $allChapitreIds = [];

        foreach ($sessions as $session) {
            $ids = [];
            foreach ($session->alignementUas as $alignement) {
                foreach ($alignement->uniteApprentissage?->chapitres ?? [] as $chap) {
                    $ids[$chap->id] = $chap->id;
                    $allChapitreIds[$chap->id] = $chap->id;
                }
            }
            $chapitreIdsBySession[$session->id] = array_values($ids);
        }

        $sessionStepIds = $activeSteps->where('cible', WorkflowValidationCibleEnum::SESSION->value)->pluck('id')->all();
        $chapitreStepIds = $activeSteps->where('cible', WorkflowValidationCibleEnum::CHAPITRE->value)->pluck('id')->all();

        $sessionVals = empty($sessionStepIds)
            ? collect()
            : SessionValidation::query()
                ->with('user')
                ->whereIn('session_formation_id', $sessionIds)
                ->whereIn('workflow_validation_session_id', $sessionStepIds)
                ->get()
                ->groupBy(fn ($r) => $r->session_formation_id . ':' . $r->workflow_validation_session_id);

        $chapitreVals = (empty($chapitreStepIds) || empty($allChapitreIds))
            ? collect()
            : ChapitreValidation::query()
                ->with('user')
                ->whereIn('chapitre_id', array_values($allChapitreIds))
                ->whereIn('workflow_validation_session_id', $chapitreStepIds)
                ->get()
                ->groupBy('workflow_validation_session_id');

        $openDiscCounts = $this->countOpenDiscussionsBySessionIds($sessionIds);

        $result = [];
        foreach ($sessions as $session) {
            $sessionChapIds = $chapitreIdsBySession[$session->id] ?? [];
            $totalChapitres = count($sessionChapIds);
            $chapIdSet = array_flip($sessionChapIds);
            $stepsSummary = [];

            foreach ($activeSteps as $step) {
                if ($step->cible === WorkflowValidationCibleEnum::SESSION->value) {
                    $records = $sessionVals->get($session->id . ':' . $step->id, collect());
                    $stepsSummary[$step->code] = [
                        'step_id' => $step->id,
                        'code' => $step->code,
                        'titre' => $step->titre,
                        'ordre' => $step->ordre,
                        'cible' => $step->cible,
                        'is_obligatoire_affectation' => (bool) $step->is_obligatoire_affectation,
                        'is_validated' => $records->isNotEmpty(),
                        'validated_chapitres_count' => $records->isNotEmpty() ? 1 : 0,
                        'total_chapitres_count' => 1,
                        'remaining_chapitres_count' => $records->isNotEmpty() ? 0 : 1,
                        'can_execute' => $workflowService->userCanExecuteStep($user, $step),
                        'validators' => $records->map(fn ($r) => $r->user?->name)->filter()->unique()->values()->all(),
                    ];
                } else {
                    $stepRecords = ($chapitreVals->get($step->id, collect()))
                        ->filter(fn ($r) => isset($chapIdSet[$r->chapitre_id]));
                    $validatedChapIds = $stepRecords->pluck('chapitre_id')->unique()->all();
                    $validatedCount = count($validatedChapIds);
                    $remainingCount = max(0, $totalChapitres - $validatedCount);
                    $isValidated = $totalChapitres === 0 ? true : ($validatedCount >= $totalChapitres);

                    $stepsSummary[$step->code] = [
                        'step_id' => $step->id,
                        'code' => $step->code,
                        'titre' => $step->titre,
                        'ordre' => $step->ordre,
                        'cible' => $step->cible,
                        'is_obligatoire_affectation' => (bool) $step->is_obligatoire_affectation,
                        'is_validated' => $isValidated,
                        'validated_chapitres_count' => $validatedCount,
                        'total_chapitres_count' => $totalChapitres,
                        'remaining_chapitres_count' => $remainingCount,
                        'can_execute' => $workflowService->userCanExecuteStep($user, $step),
                        'validators' => $stepRecords->map(fn ($r) => $r->user?->name)->filter()->unique()->values()->all(),
                    ];
                }
            }

            $mandatoryCode = $mandatoryStep?->code ?? 'V1';
            $v1Validated = (bool) ($stepsSummary[$mandatoryCode]['is_validated'] ?? true);

            $missingForThreshold = [];
            if ($requiredStep) {
                foreach ($activeSteps as $step) {
                    if ((int) $step->ordre <= (int) $requiredStep->ordre && !($stepsSummary[$step->code]['is_validated'] ?? false)) {
                        $missingForThreshold[] = $step->code;
                    }
                }
            }

            $peutAffecter = $v1Validated && empty($missingForThreshold);
            $blockReason = null;
            if (!$v1Validated) {
                $blockReason = __('Impossible d’affecter cette session : la validation obligatoire :code (Admin-Formateur) est attendue.', [
                    'code' => $mandatoryCode,
                ]);
            } elseif (!empty($missingForThreshold)) {
                $blockReason = __('Votre seuil de validation requis (:seuil) n’est pas atteint (étapes manquantes : :missing).', [
                    'seuil' => $requiredCode,
                    'missing' => implode(', ', $missingForThreshold),
                ]);
            }

            $result[$session->id] = [
                'session_formation_id' => $session->id,
                'total_chapitres' => $totalChapitres,
                'steps' => $stepsSummary,
                'v1_validated' => $v1Validated,
                'required_step_code' => $requiredCode,
                'missing_steps' => $missingForThreshold,
                'peut_affecter_session' => $peutAffecter,
                'block_reason' => $blockReason,
                'discussions_open_count' => $openDiscCounts[$session->id] ?? 0,
            ];
        }

        return $result;
    }

    /**
     * Retourne la vue complète de suivi des groupes pour le widget et le pilotage.
     * IMPORTANT : Projet en cours = STRICTEMENT AffectationProjet lié à une SessionFormation (jamais GroupeDashboardConfig.projet_actif_id).
     *
     * @return array<string, mixed>
     */
    public function getGroupesSuiviData(?User $user, ?int $anneeFormationId = null): array
    {
        $anneeId = $anneeFormationId ?? ActiveAnneeFormationService::resolveActiveId();
        $workflowService = app(WorkflowValidationSessionService::class);
        $activeSteps = $workflowService->getActiveSteps();
        $isGlobalViewer = $workflowService->userCanManageWorkflow($user);

        $groupesQuery = Groupe::query()->with(['filiere', 'formateurs'])->orderBy('code');
        if ($anneeId !== null) {
            $groupesQuery->where('annee_formation_id', $anneeId);
        }

        if (!$isGlobalViewer && $user) {
            $formateur = Formateur::query()->where('user_id', $user->id)->first();
            $groupeIds = $formateur ? $formateur->groupes()->pluck('groupes.id')->all() : [];
            $groupesQuery->whereIn('id', empty($groupeIds) ? [-1] : $groupeIds);
        }

        $groupes = $groupesQuery->get();

        $sessionsQuery = SessionFormation::query()
            ->with('filiere')
            ->orderBy('ordre')
            ->orderBy('id');
        if ($anneeId !== null) {
            $sessionsQuery->where('annee_formation_id', $anneeId);
        }
        $sessions = $sessionsQuery->get();
        $sessionsByFiliere = $sessions->groupBy('filiere_id');

        $summariesBySessionId = $this->buildSessionValidationSummaries($sessions, $activeSteps, $user);

        $groupeIdsList = $groupes->pluck('id')->all();
        $affectationsByGroupe = empty($groupeIdsList)
            ? collect()
            : AffectationProjet::query()
                ->with(['projet.sessionFormation'])
                ->whereIn('groupe_id', $groupeIdsList)
                ->whereHas('projet', fn ($q) => $q->whereNotNull('session_formation_id'))
                ->orderByDesc('date_debut')
                ->orderByDesc('id')
                ->get()
                ->groupBy('groupe_id');

        $projetsBySession = $sessions->isEmpty()
            ? collect()
            : Projet::query()
                ->whereIn('session_formation_id', $sessions->pluck('id')->all())
                ->orderByDesc('id')
                ->get()
                ->groupBy('session_formation_id');

        $rows = [];
        foreach ($groupes as $groupe) {
            $latestAffectation = ($affectationsByGroupe->get($groupe->id, collect()))->first();
            $projetEnCours = $latestAffectation?->projet;
            $sessionEnCours = $projetEnCours?->sessionFormation;

            $filiereSessions = $sessionsByFiliere->get($groupe->filiere_id, collect())->values();
            $sessionSuivante = null;
            if ($sessionEnCours) {
                $sessionSuivante = $filiereSessions->first(
                    fn (SessionFormation $s) => (int) $s->ordre > (int) $sessionEnCours->ordre
                        || ((int) $s->ordre === (int) $sessionEnCours->ordre && (int) $s->id > (int) $sessionEnCours->id)
                );
            } else {
                $sessionSuivante = $filiereSessions->first();
            }

            $projetSuivant = null;
            if ($sessionSuivante) {
                $candidates = $projetsBySession->get($sessionSuivante->id, collect());
                $projetSuivant = $candidates->firstWhere('groupe_id', $groupe->id) ?? $candidates->first();
            }

            $rows[] = [
                'groupe' => [
                    'id' => $groupe->id,
                    'code' => $groupe->code,
                    'nom' => $groupe->nom,
                    'filiere_id' => $groupe->filiere_id,
                    'filiere_nom' => $groupe->filiere?->code ?? $groupe->filiere?->nom ?? '',
                ],
                'projet_en_cours' => $projetEnCours ? [
                    'id' => $projetEnCours->id,
                    'titre' => $projetEnCours->titre,
                    'affectation_id' => $latestAffectation?->id,
                    'date_debut' => $latestAffectation?->date_debut,
                ] : null,
                'session_en_cours' => $sessionEnCours ? [
                    'id' => $sessionEnCours->id,
                    'code' => $sessionEnCours->code,
                    'titre' => $sessionEnCours->titre,
                    'ordre' => $sessionEnCours->ordre,
                ] : null,
                'session_suivante' => $sessionSuivante ? [
                    'id' => $sessionSuivante->id,
                    'code' => $sessionSuivante->code,
                    'titre' => $sessionSuivante->titre,
                    'ordre' => $sessionSuivante->ordre,
                ] : null,
                'projet_suivant' => $projetSuivant ? [
                    'id' => $projetSuivant->id,
                    'titre' => $projetSuivant->titre,
                ] : null,
                'validation_summary' => $sessionSuivante ? ($summariesBySessionId[$sessionSuivante->id] ?? null) : null,
            ];
        }

        return [
            'is_global_viewer' => $isGlobalViewer,
            'required_step_code' => $this->getRequiredValidationStepCode($user, $activeSteps),
            'active_steps' => $activeSteps->map(fn ($s) => [
                'id' => $s->id,
                'code' => $s->code,
                'titre' => $s->titre,
                'ordre' => $s->ordre,
                'cible' => $s->cible,
                'is_obligatoire_affectation' => (bool) $s->is_obligatoire_affectation,
                'can_execute' => $workflowService->userCanExecuteStep($user, $s),
            ])->values()->all(),
            'pilotage' => $this->computeGlobalPilotageMetrics($sessions, $activeSteps, $summariesBySessionId, $user),
            'rows' => $rows,
        ];
    }

    /**
     * Compte les discussions ouvertes rattachées à chaque SessionFormation (directement ou en contexte).
     *
     * @param  array<int, int>  $sessionIds
     * @return array<int, int>
     */
    protected function countOpenDiscussionsBySessionIds(array $sessionIds): array
    {
        if (empty($sessionIds)) {
            return [];
        }

        $discussions = Discussion::query()
            ->where('statut', DiscussionStatutEnum::OUVERTE->value)
            ->where(function ($q) use ($sessionIds) {
                $q->where(function ($sub) use ($sessionIds) {
                    $sub->where('context_type', SessionFormation::class)
                        ->whereIn('context_id', $sessionIds);
                })->orWhere(function ($sub) use ($sessionIds) {
                    $sub->where('discussable_type', SessionFormation::class)
                        ->whereIn('discussable_id', $sessionIds);
                });
            })
            ->get(['id', 'context_type', 'context_id', 'discussable_type', 'discussable_id']);

        $counts = [];
        foreach ($discussions as $disc) {
            $sid = $disc->context_type === SessionFormation::class
                ? (int) $disc->context_id
                : (int) $disc->discussable_id;
            if ($sid > 0) {
                $counts[$sid] = ($counts[$sid] ?? 0) + 1;
            }
        }

        return $counts;
    }

    /**
     * Retourne les compteurs globaux de validation des sessions (V1), tutoriels (V2/V3) et propositions en attente.
     *
     * @return array{sessions_total: int, sessions_v1_validated: int, sessions_pending_v1: int, propositions_pending: int, tutos_v2_pending: int, tutos_v3_pending: int}
     */
    public function getStatsValidationSessionsEtTutos(): array
    {
        $sessionsTotal = SessionFormation::query()->count();
        $sessionsV1Validated = 0;
        $propositionsPending = 0;
        $tutosV2Pending = 0;
        $tutosV3Pending = 0;

        if (\Illuminate\Support\Facades\Schema::hasTable('workflow_validation_sessions')) {
            if (\Illuminate\Support\Facades\Schema::hasColumn('workflow_validation_sessions', 'statut_proposition')) {
                $propositionsPending = WorkflowValidationSession::query()
                    ->where('statut_proposition', 'en_attente')
                    ->count();
            }

            $v1Id = WorkflowValidationSession::query()->where('code', 'V1')->value('id');
            if ($v1Id) {
                $sessionsV1Validated = (int) SessionValidation::query()
                    ->where('workflow_validation_session_id', $v1Id)
                    ->where('is_validated', true)
                    ->distinct()
                    ->count('session_formation_id');
            }

            if (\Illuminate\Support\Facades\Schema::hasTable('chapitres')) {
                $totalChapitres = (int) \Illuminate\Support\Facades\DB::table('chapitres')->count();
                foreach (['V2' => &$tutosV2Pending, 'V3' => &$tutosV3Pending] as $code => &$targetCount) {
                    $stepId = WorkflowValidationSession::query()->where('code', $code)->value('id');
                    if ($stepId && $totalChapitres > 0) {
                        $done = (int) ChapitreValidation::query()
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

        return [
            'sessions_total' => $sessionsTotal,
            'sessions_v1_validated' => $sessionsV1Validated,
            'sessions_pending_v1' => max(0, $sessionsTotal - $sessionsV1Validated),
            'propositions_pending' => $propositionsPending,
            'tutos_v2_pending' => $tutosV2Pending,
            'tutos_v3_pending' => $tutosV3Pending,
        ];
    }
}
