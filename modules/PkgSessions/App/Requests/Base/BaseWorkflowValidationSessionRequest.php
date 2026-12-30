<?php
// Gapp v3



namespace Modules\PkgSessions\App\Requests\Base;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Modules\PkgSessions\Models\WorkflowValidationSession;

class BaseWorkflowValidationSessionRequest extends FormRequest
{
    /**
     * Détermine si l'utilisateur est autorisé à effectuer cette requête.
     *
     * @return bool
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Retourne les règles de validation appliquées aux champs de la requête.
     *
     * @return array
     */
    public function rules(): array
    {
        return [
            'ordre' => 'required|integer',
            'code' => 'required|string|max:255',
            'titre' => 'required|string|max:255',
            'cible' => 'required|string|max:255',
            'roles_autorises' => 'required|string|max:255',
            'is_obligatoire_affectation' => 'nullable|boolean',
            'statut_proposition' => 'nullable|string|max:255',
            'is_active' => 'nullable|boolean',
            'propose_par_user_id' => 'nullable',
            'description' => 'nullable|string'
        ];
    }

    /**
     * Retourne les messages de validation associés aux règles.
     *
     * @return array
     */
    public function messages(): array
    {
        return [
            'ordre.required' => __('validation.required', ['attribute' => __('PkgSessions::workflowValidationSession.ordre')]),
            'code.required' => __('validation.required', ['attribute' => __('PkgSessions::workflowValidationSession.code')]),
            'code.max' => __('validation.codeMax'),
            'titre.required' => __('validation.required', ['attribute' => __('PkgSessions::workflowValidationSession.titre')]),
            'titre.max' => __('validation.titreMax'),
            'cible.required' => __('validation.required', ['attribute' => __('PkgSessions::workflowValidationSession.cible')]),
            'cible.max' => __('validation.cibleMax'),
            'roles_autorises.required' => __('validation.required', ['attribute' => __('PkgSessions::workflowValidationSession.roles_autorises')]),
            'roles_autorises.max' => __('validation.roles_autorisesMax'),
            'is_obligatoire_affectation.required' => __('validation.required', ['attribute' => __('PkgSessions::workflowValidationSession.is_obligatoire_affectation')]),
            'statut_proposition.required' => __('validation.required', ['attribute' => __('PkgSessions::workflowValidationSession.statut_proposition')]),
            'statut_proposition.max' => __('validation.statut_propositionMax'),
            'is_active.required' => __('validation.required', ['attribute' => __('PkgSessions::workflowValidationSession.is_active')]),
            'propose_par_user_id.required' => __('validation.required', ['attribute' => __('PkgSessions::workflowValidationSession.propose_par_user_id')]),
            'description.required' => __('validation.required', ['attribute' => __('PkgSessions::workflowValidationSession.description')])
        ];
    }

    /**
     * Prépare et sanitize les données avant la validation.
     *
     * - Pour les relations ManyToMany, on s'assure que le champ est toujours un tableau (vide si non fourni).
     * - Pour les champs éditables par rôles, on délègue au service la sanitation en fonction de l'utilisateur.
     *
     * @return void
     */
    protected function prepareForValidation()
    {
        // En création, on ne touche pas au payload (même traitement existant)
        $id = $this->route('workflowValidationSession')
        ?? $this->route('workflow_validation_session')
        ?? null;

        if (!$id) {
            return;
        }

        $model = \Modules\PkgSessions\Models\WorkflowValidationSession::find($id);
        if (!$model) {
            return;
        }

        /** @var \Modules\PkgSessions\Services\WorkflowValidationSessionService $service */
        $service = app(\Modules\PkgSessions\Services\WorkflowValidationSessionService::class);
        $user    = $this->user() ?: \Illuminate\Support\Facades\Auth::user();

        // Déléguer au service la sanitation par rôles
        [$sanitized] = $service->sanitizePayloadByRoles(
            $this->all(),
            $model,
            $user
        );

        // Remplacer la requête par la version nettoyée/merge
        $this->replace($sanitized);
    }
}
