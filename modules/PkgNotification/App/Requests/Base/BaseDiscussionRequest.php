<?php
// Gapp v3



namespace Modules\PkgNotification\App\Requests\Base;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Modules\PkgNotification\Models\Discussion;

class BaseDiscussionRequest extends FormRequest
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
            'titre' => 'required|string|max:255',
            'aspect' => 'required|string|max:255',
            'statut' => 'required|string|max:255',
            'user_id' => 'required',
            'discussable_type' => 'required|string|max:255',
            'discussable_id' => 'required|integer',
            'context_type' => 'nullable|string|max:255',
            'context_id' => 'nullable|integer',
            'reunion_demandee_at' => 'nullable'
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
            'titre.required' => __('validation.required', ['attribute' => __('PkgNotification::discussion.titre')]),
            'titre.max' => __('validation.titreMax'),
            'aspect.required' => __('validation.required', ['attribute' => __('PkgNotification::discussion.aspect')]),
            'aspect.max' => __('validation.aspectMax'),
            'statut.required' => __('validation.required', ['attribute' => __('PkgNotification::discussion.statut')]),
            'statut.max' => __('validation.statutMax'),
            'user_id.required' => __('validation.required', ['attribute' => __('PkgNotification::discussion.user_id')]),
            'discussable_type.required' => __('validation.required', ['attribute' => __('PkgNotification::discussion.discussable_type')]),
            'discussable_type.max' => __('validation.discussable_typeMax'),
            'discussable_id.required' => __('validation.required', ['attribute' => __('PkgNotification::discussion.discussable_id')]),
            'context_type.required' => __('validation.required', ['attribute' => __('PkgNotification::discussion.context_type')]),
            'context_type.max' => __('validation.context_typeMax'),
            'context_id.required' => __('validation.required', ['attribute' => __('PkgNotification::discussion.context_id')]),
            'reunion_demandee_at.required' => __('validation.required', ['attribute' => __('PkgNotification::discussion.reunion_demandee_at')])
        ];
    }

}
