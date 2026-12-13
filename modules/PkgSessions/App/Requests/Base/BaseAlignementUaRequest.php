<?php
// Gapp v3



namespace Modules\PkgSessions\App\Requests\Base;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Modules\PkgSessions\Models\AlignementUa;

class BaseAlignementUaRequest extends FormRequest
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
            'ordre' => 'nullable|integer',
            'unite_apprentissage_id' => 'required',
            'session_formation_id' => 'nullable',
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
            'ordre.required' => __('validation.required', ['attribute' => __('PkgSessions::alignementUa.ordre')]),
            'unite_apprentissage_id.required' => __('validation.required', ['attribute' => __('PkgSessions::alignementUa.unite_apprentissage_id')]),
            'session_formation_id.required' => __('validation.required', ['attribute' => __('PkgSessions::alignementUa.session_formation_id')]),
            'description.required' => __('validation.required', ['attribute' => __('PkgSessions::alignementUa.description')])
        ];
    }

}
