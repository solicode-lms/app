<?php
// Gapp v3



namespace Modules\PkgSessions\App\Requests\Base;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Modules\PkgSessions\Models\SessionValidation;

class BaseSessionValidationRequest extends FormRequest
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
            'session_formation_id' => 'required',
            'workflow_validation_session_id' => 'required',
            'user_id' => 'required',
            'validated_at' => 'nullable',
            'remarques' => 'nullable|string'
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
            'session_formation_id.required' => __('validation.required', ['attribute' => __('PkgSessions::sessionValidation.session_formation_id')]),
            'workflow_validation_session_id.required' => __('validation.required', ['attribute' => __('PkgSessions::sessionValidation.workflow_validation_session_id')]),
            'user_id.required' => __('validation.required', ['attribute' => __('PkgSessions::sessionValidation.user_id')]),
            'validated_at.required' => __('validation.required', ['attribute' => __('PkgSessions::sessionValidation.validated_at')]),
            'remarques.required' => __('validation.required', ['attribute' => __('PkgSessions::sessionValidation.remarques')])
        ];
    }

}
