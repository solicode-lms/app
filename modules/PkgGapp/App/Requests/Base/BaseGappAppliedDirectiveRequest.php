<?php
// Gapp v3



namespace Modules\PkgGapp\App\Requests\Base;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;

class BaseGappAppliedDirectiveRequest extends FormRequest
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
            'scope' => 'required|string|max:255',
            'gapp_entity_id' => 'nullable',
            'target_key' => 'nullable|string|max:255',
            'catalogue_directive_id' => 'required',
            'value' => 'nullable|string',
            'is_implemented' => 'nullable|boolean'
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
            'scope.required' => __('validation.required', ['attribute' => __('PkgGapp::gappAppliedDirective.scope')]),
            'scope.max' => __('validation.scopeMax'),
            'gapp_entity_id.required' => __('validation.required', ['attribute' => __('PkgGapp::gappAppliedDirective.gapp_entity_id')]),
            'target_key.required' => __('validation.required', ['attribute' => __('PkgGapp::gappAppliedDirective.target_key')]),
            'target_key.max' => __('validation.target_keyMax'),
            'catalogue_directive_id.required' => __('validation.required', ['attribute' => __('PkgGapp::gappAppliedDirective.catalogue_directive_id')]),
            'value.required' => __('validation.required', ['attribute' => __('PkgGapp::gappAppliedDirective.value')]),
            'is_implemented.required' => __('validation.required', ['attribute' => __('PkgGapp::gappAppliedDirective.is_implemented')])
        ];
    }

}
