<?php

namespace Modules\PkgSessions\Services\Traits\SessionFormation;

use Illuminate\Support\Collection;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgCompetences\Models\Chapitre;
use Modules\PkgCompetences\Models\UniteApprentissage;
use Modules\PkgNotification\App\Enums\DiscussionStatutEnum;
use Modules\PkgNotification\Models\Discussion;
use Modules\PkgSessions\App\Enums\WorkflowValidationCibleEnum;
use Modules\PkgSessions\App\Enums\WorkflowValidationStatutPropositionEnum;
use Modules\PkgSessions\Models\ChapitreValidation;
use Modules\PkgSessions\Models\SessionFormation;
use Modules\PkgSessions\Models\SessionValidation;
use Modules\PkgSessions\Models\WorkflowValidationSession;
use Modules\PkgSessions\Services\WorkflowValidationSessionService;

/**
 * Construit l'arbre de validation tuto-par-tuto (modale ActiveUI) et les compteurs globaux
 * « Validations restantes » pour Admin-Formateur et Formateur.
 */
trait SessionTutorielsValidationTrait
{
    /**
     * Retourne toutes les données de la modale de validation tuto-par-tuto d'une SessionFormation.
     *
     * @return array<string, mixed>
     */
    public function getSessionTutorielsValidationData(SessionFormation $session, ?User $user): array
    {
        $workflowService = app(WorkflowValidationSessionService::class);
        $activeSteps = $workflowService->getActiveSteps();

        $session->loadMissing([
            'filiere',
            'alignementUas' => fn ($q) => $q->orderBy('ordre')->orderBy('id'),
            'alignementUas.uniteApprentissage.chapitres' => fn ($q) => $q->orderBy('etape')->orderBy('ordre')->orderBy('id'),
        ]);

        $sessionSteps = $activeSteps
            ->where('cible', WorkflowValidationCibleEnum::SESSION->value)
            ->values();
        $chapitreSteps = $activeSteps
            ->where('cible', WorkflowValidationCibleEnum::CHAPITRE->value)
            ->values();

        $sessionValidations = SessionValidation::query()
            ->with('user')
            ->where('session_formation_id', $session->id)
            ->whereIn('workflow_validation_session_id', $sessionSteps->pluck('id'))
            ->get()
            ->groupBy('workflow_validation_session_id');

        $allChapitreIds = [];
        $allUaIds = [];
        foreach ($session->alignementUas as $alignement) {
            $ua = $alignement->uniteApprentissage;
            if (!$ua) {
                continue;
            }
            $allUaIds[] = $ua->id;
            foreach ($ua->chapitres as $chapitre) {
                $allChapitreIds[] = $chapitre->id;
            }
        }
        $allChapitreIds = array_values(array_unique($allChapitreIds));
        $allUaIds = array_values(array_unique($allUaIds));

        $chapitreValidations = empty($allChapitreIds)
            ? collect()
            : ChapitreValidation::query()
                ->with(['user', 'formateur'])
                ->whereIn('chapitre_id', $allChapitreIds)
                ->whereIn('workflow_validation_session_id', $chapitreSteps->pluck('id'))
                ->get();

        $chapitreValidationsMap = [];
        foreach ($chapitreValidations as $cv) {
            $chapitreValidationsMap[$cv->chapitre_id][$cv->workflow_validation_session_id][] = $cv;
        }

        // Compteurs discussions ouvertes sur Session / UA / Chapitres
        $openDiscussions = Discussion::query()
            ->where('statut', DiscussionStatutEnum::OUVERTE->value)
            ->where(function ($q) use ($session, $allUaIds, $allChapitreIds) {
                $q->where(function ($s) use ($session) {
                    $s->where('context_type', SessionFormation::class)
                        ->where('context_id', $session->id);
                })->orWhere(function ($s) use ($session) {
                    $s->where('discussable_type', SessionFormation::class)
                        ->where('discussable_id', $session->id);
                });
                if (!empty($allUaIds)) {
                    $q->orWhere(function ($s) use ($allUaIds) {
                        $s->where('discussable_type', UniteApprentissage::class)
                            ->whereIn('discussable_id', $allUaIds);
                    });
                }
                if (!empty($allChapitreIds)) {
                    $q->orWhere(function ($s) use ($allChapitreIds) {
                        $s->where('discussable_type', Chapitre::class)
                            ->whereIn('discussable_id', $allChapitreIds);
                    });
                }
            })
            ->get(['id', 'discussable_type', 'discussable_id']);

        $uaDiscussionCounts = [];
        $chapitreDiscussionCounts = [];
        foreach ($openDiscussions as $disc) {
            if ($disc->discussable_type === UniteApprentissage::class) {
                $uaDiscussionCounts[$disc->discussable_id] = ($uaDiscussionCounts[$disc->discussable_id] ?? 0) + 1;
            } elseif ($disc->discussable_type === Chapitre::class) {
                $chapitreDiscussionCounts[$disc->discussable_id] = ($chapitreDiscussionCounts[$disc->discussable_id] ?? 0) + 1;
            }
        }

        $serializedSessionSteps = $sessionSteps->map(function (WorkflowValidationSession $step) use ($sessionValidations, $user, $workflowService) {
            $records = $sessionValidations->get($step->id, collect());

            return [
                'id' => $step->id,
                'code' => $step->code,
                'titre' => $step->titre,
                'ordre' => $step->ordre,
                'is_obligatoire_affectation' => (bool) $step->is_obligatoire_affectation,
                'is_validated' => $records->isNotEmpty(),
                'current_user_validated' => $user ? $records->contains('user_id', $user->id) : false,
                'can_execute' => $workflowService->userCanExecuteStep($user, $step),
                'validators' => $records->map(fn ($r) => [
                    'user_id' => $r->user_id,
                    'name' => $r->user?->name ?? 'Utilisateur',
                    'validated_at' => $r->validated_at?->format('d/m/Y H:i'),
                ])->values()->all(),
            ];
        })->values()->all();

        $serializedChapitreSteps = $chapitreSteps->map(fn (WorkflowValidationSession $step) => [
            'id' => $step->id,
            'code' => $step->code,
            'titre' => $step->titre,
            'ordre' => $step->ordre,
            'can_execute' => $workflowService->userCanExecuteStep($user, $step),
        ])->values()->all();

        $uasTree = [];
        foreach ($session->alignementUas as $alignement) {
            $ua = $alignement->uniteApprentissage;
            if (!$ua) {
                continue;
            }

            $chapitresData = [];
            foreach ($ua->chapitres as $chapitre) {
                $stepStates = [];
                foreach ($chapitreSteps as $step) {
                    $records = collect($chapitreValidationsMap[$chapitre->id][$step->id] ?? []);
                    $stepStates[$step->code] = [
                        'step_id' => $step->id,
                        'step_code' => $step->code,
                        'is_validated' => $records->isNotEmpty(),
                        'current_user_validated' => $user ? $records->contains('user_id', $user->id) : false,
                        'can_execute' => $workflowService->userCanExecuteStep($user, $step),
                        'validators_count' => $records->count(),
                        'validators' => $records->map(fn ($r) => [
                            'user_id' => $r->user_id,
                            'name' => $r->user?->name ?? 'Formateur',
                            'validated_at' => $r->validated_at?->format('d/m/Y H:i'),
                        ])->values()->all(),
                    ];
                }

                $chapitresData[] = [
                    'id' => $chapitre->id,
                    'code' => $chapitre->code,
                    'nom' => $chapitre->nom,
                    'lien' => $chapitre->lien,
                    'etape' => $chapitre->etape,
                    'discussions_open_count' => $chapitreDiscussionCounts[$chapitre->id] ?? 0,
                    'steps' => $stepStates,
                ];
            }

            $uasTree[] = [
                'id' => $ua->id,
                'code' => $ua->code,
                'nom' => $ua->nom,
                'discussions_open_count' => $uaDiscussionCounts[$ua->id] ?? 0,
                'chapitres' => $chapitresData,
            ];
        }

        return [
            'session' => [
                'id' => $session->id,
                'code' => $session->code,
                'titre' => $session->titre,
                'filiere_nom' => $session->filiere?->nom ?? $session->filiere?->code ?? '',
                'discussions_open_count' => $openDiscussions->count(),
            ],
            'session_steps' => $serializedSessionSteps,
            'chapitre_steps' => $serializedChapitreSteps,
            'total_chapitres' => count($allChapitreIds),
            'uas' => $uasTree,
        ];
    }

    /**
     * Calcule les pilules de synthèse globales (validations restantes par étape, propositions en attente, discussions).
     *
     * @param  Collection<int, SessionFormation>  $sessions
     * @param  Collection<int, WorkflowValidationSession>  $activeSteps
     * @param  array<int, array<string, mixed>>  $summariesBySessionId
     * @return array<string, mixed>
     */
    protected function computeGlobalPilotageMetrics(
        Collection $sessions,
        Collection $activeSteps,
        array $summariesBySessionId,
        ?User $user
    ): array {
        $workflowService = app(WorkflowValidationSessionService::class);
        $remainingByStep = [];

        foreach ($activeSteps as $step) {
            $sessionsRemaining = 0;
            $chapitresRemaining = 0;

            foreach ($sessions as $session) {
                $summary = $summariesBySessionId[$session->id] ?? null;
                if (!$summary) {
                    continue;
                }
                $stepData = $summary['steps'][$step->code] ?? null;
                if (!$stepData) {
                    continue;
                }
                if (!$stepData['is_validated']) {
                    $sessionsRemaining++;
                    if ($step->cible === WorkflowValidationCibleEnum::CHAPITRE->value) {
                        $chapitresRemaining += (int) ($stepData['remaining_chapitres_count'] ?? 0);
                    }
                }
            }

            $remainingByStep[] = [
                'step_id' => $step->id,
                'code' => $step->code,
                'titre' => $step->titre,
                'cible' => $step->cible,
                'can_execute' => $workflowService->userCanExecuteStep($user, $step),
                'sessions_remaining' => $sessionsRemaining,
                'chapitres_remaining' => $chapitresRemaining,
                'total_sessions' => $sessions->count(),
            ];
        }

        $propositionsCount = WorkflowValidationSession::query()
            ->where('statut_proposition', WorkflowValidationStatutPropositionEnum::PROPOSEE->value)
            ->count();

        $discussionsOpenTotal = array_sum(array_map(
            static fn ($s) => (int) ($s['discussions_open_count'] ?? 0),
            $summariesBySessionId
        ));

        return [
            'remaining_by_step' => $remainingByStep,
            'propositions_en_attente_count' => $propositionsCount,
            'discussions_ouvertes_total' => $discussionsOpenTotal,
        ];
    }
}
