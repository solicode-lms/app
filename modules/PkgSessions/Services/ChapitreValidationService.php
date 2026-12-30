<?php

namespace Modules\PkgSessions\Services;

use Illuminate\Support\Facades\Auth;
use Modules\Core\App\Exceptions\BlException;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgCompetences\Models\Chapitre;
use Modules\PkgFormation\Models\Formateur;
use Modules\PkgSessions\App\Enums\WorkflowValidationCibleEnum;
use Modules\PkgSessions\App\Enums\WorkflowValidationStatutPropositionEnum;
use Modules\PkgSessions\Models\ChapitreValidation;
use Modules\PkgSessions\Models\WorkflowValidationSession;
use Modules\PkgSessions\Services\Base\BaseChapitreValidationService;

/**
 * Service métier ChapitreValidation — validations tuto par tuto, multi-formateurs (`cible = chapitre`, ex. V2, V3).
 *
 * @gapp-version V3
 */
class ChapitreValidationService extends BaseChapitreValidationService
{
    /**
     * Valide ou révoque une étape tuto-par-tuto (`cible = chapitre`) pour un chapitre et l'utilisateur courant.
     * Plusieurs formateurs peuvent valider indépendamment le même tutoriel.
     *
     * @return array<string, mixed>
     * @throws BlException
     */
    public function toggleForChapitre(
        Chapitre $chapitre,
        WorkflowValidationSession $step,
        User $user,
        bool $validated = true,
        ?string $remarques = null
    ): array {
        $workflowService = app(WorkflowValidationSessionService::class);
        $this->assertStepAllowsChapitreExecution($step, $user, $workflowService);

        if (!$validated) {
            ChapitreValidation::query()
                ->where('chapitre_id', $chapitre->id)
                ->where('workflow_validation_session_id', $step->id)
                ->where('user_id', $user->id)
                ->delete();

            return [
                'validated' => false,
                'chapitre_id' => $chapitre->id,
                'step_code' => $step->code,
            ];
        }

        $formateurId = Formateur::query()->where('user_id', $user->id)->value('id');

        $record = ChapitreValidation::updateOrCreate(
            [
                'chapitre_id' => $chapitre->id,
                'workflow_validation_session_id' => $step->id,
                'user_id' => $user->id,
            ],
            [
                'formateur_id' => $formateurId,
                'validated_at' => now(),
                'remarques' => $remarques !== null ? trim($remarques) : null,
                'reference' => sprintf('CV-%d-%s-U%d', $chapitre->id, $step->code, $user->id),
            ]
        );

        return [
            'validated' => true,
            'id' => $record->id,
            'chapitre_id' => $chapitre->id,
            'step_code' => $step->code,
            'user_id' => $user->id,
            'formateur_id' => $formateurId,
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
            $this->assertStepAllowsChapitreExecution($step, $user, app(WorkflowValidationSessionService::class));
            $data['user_id'] = $data['user_id'] ?? $user->id;
        }

        if (empty($data['formateur_id']) && !empty($data['user_id'])) {
            $data['formateur_id'] = Formateur::query()->where('user_id', (int) $data['user_id'])->value('id');
        }

        $data['validated_at'] = $data['validated_at'] ?? now();
        if (empty($data['reference'])) {
            $data['reference'] = sprintf(
                'CV-%d-%s-U%d',
                (int) ($data['chapitre_id'] ?? 0),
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
                $this->assertStepAllowsChapitreExecution($step, $user, app(WorkflowValidationSessionService::class));
            }
        }
    }

    /**
     * @throws BlException
     */
    protected function assertStepAllowsChapitreExecution(
        WorkflowValidationSession $step,
        User $user,
        WorkflowValidationSessionService $workflowService
    ): void {
        if (!$step->is_active || $step->statut_proposition !== WorkflowValidationStatutPropositionEnum::ACTIVE->value) {
            throw new BlException(__('Cette étape de validation n’est pas active.'));
        }

        if ($step->cible !== WorkflowValidationCibleEnum::CHAPITRE->value) {
            throw new BlException(__('L’étape « :titre » est une validation globale de session et ne s’applique pas à un chapitre isolé.', [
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
