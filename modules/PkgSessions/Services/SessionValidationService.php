<?php

namespace Modules\PkgSessions\Services;

use Illuminate\Support\Facades\Auth;
use Modules\Core\App\Exceptions\BlException;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgSessions\App\Enums\WorkflowValidationCibleEnum;
use Modules\PkgSessions\App\Enums\WorkflowValidationStatutPropositionEnum;
use Modules\PkgSessions\Models\SessionFormation;
use Modules\PkgSessions\Models\SessionValidation;
use Modules\PkgSessions\Models\WorkflowValidationSession;
use Modules\PkgSessions\Services\Base\BaseSessionValidationService;

/**
 * Service métier SessionValidation — validations globales d'une SessionFormation (`cible = session`, ex. V1).
 *
 * @gapp-version V3
 */
class SessionValidationService extends BaseSessionValidationService
{
    /**
     * Valide ou révoque une étape globale (`cible = session`) pour une session donnée.
     *
     * @return array<string, mixed>
     * @throws BlException
     */
    public function toggleForSession(
        SessionFormation $session,
        WorkflowValidationSession $step,
        User $user,
        bool $validated = true,
        ?string $remarques = null
    ): array {
        $workflowService = app(WorkflowValidationSessionService::class);
        $this->assertStepAllowsSessionExecution($step, $user, $workflowService);

        if (!$validated) {
            $query = SessionValidation::query()
                ->where('session_formation_id', $session->id)
                ->where('workflow_validation_session_id', $step->id);

            if (!$workflowService->userCanManageWorkflow($user)) {
                $query->where('user_id', $user->id);
            }

            $query->delete();

            return [
                'validated' => false,
                'step_code' => $step->code,
                'session_formation_id' => $session->id,
            ];
        }

        $record = SessionValidation::updateOrCreate(
            [
                'session_formation_id' => $session->id,
                'workflow_validation_session_id' => $step->id,
                'user_id' => $user->id,
            ],
            [
                'validated_at' => now(),
                'remarques' => $remarques !== null ? trim($remarques) : null,
                'reference' => sprintf('SV-%d-%s-U%d', $session->id, $step->code, $user->id),
            ]
        );

        return [
            'validated' => true,
            'id' => $record->id,
            'step_code' => $step->code,
            'session_formation_id' => $session->id,
            'validated_at' => $record->validated_at?->toIso8601String(),
        ];
    }

    /**
     * Règles métier avant création via CRUD standard.
     *
     * @throws BlException
     */
    public function beforeCreateRules(array &$data)
    {
        $stepId = (int) ($data['workflow_validation_session_id'] ?? 0);
        $step = $stepId > 0 ? WorkflowValidationSession::find($stepId) : null;
        $user = Auth::user();

        if (!$step) {
            throw new BlException(__('Étape de validation introuvable.'));
        }

        if ($user) {
            $this->assertStepAllowsSessionExecution($step, $user, app(WorkflowValidationSessionService::class));
            $data['user_id'] = $data['user_id'] ?? $user->id;
        }

        $data['validated_at'] = $data['validated_at'] ?? now();
        if (empty($data['reference'])) {
            $data['reference'] = sprintf(
                'SV-%d-%s-U%d',
                (int) ($data['session_formation_id'] ?? 0),
                $step->code,
                (int) ($data['user_id'] ?? 0)
            );
        }
    }

    /**
     * Règles métier avant mise à jour via CRUD standard.
     *
     * @throws BlException
     */
    public function beforeUpdateRules(array &$data, $id = null)
    {
        if (!empty($data['workflow_validation_session_id'])) {
            $step = WorkflowValidationSession::find((int) $data['workflow_validation_session_id']);
            $user = Auth::user();
            if ($step && $user) {
                $this->assertStepAllowsSessionExecution($step, $user, app(WorkflowValidationSessionService::class));
            }
        }
    }

    /**
     * @throws BlException
     */
    protected function assertStepAllowsSessionExecution(
        WorkflowValidationSession $step,
        User $user,
        WorkflowValidationSessionService $workflowService
    ): void {
        if (!$step->is_active || $step->statut_proposition !== WorkflowValidationStatutPropositionEnum::ACTIVE->value) {
            throw new BlException(__('Cette étape de validation n’est pas active.'));
        }

        if ($step->cible !== WorkflowValidationCibleEnum::SESSION->value) {
            throw new BlException(__('L’étape « :titre » se valide tutoriel par tutoriel (Chapitre) et non globalement sur la session.', [
                'titre' => $step->titre,
            ]));
        }

        if (!$workflowService->userCanExecuteStep($user, $step)) {
            throw new BlException(__('Votre rôle n’est pas autorisé à valider l’étape « :code ».', [
                'code' => $step->code,
            ]));
        }
    }
}
