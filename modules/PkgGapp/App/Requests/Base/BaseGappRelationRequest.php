<?php
// Gapp v3



namespace Modules\PkgGapp\App\Requests\Base;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;

class BaseGappRelationRequest extends FormRequest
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
            'gapp_entity_id' => 'required',
            'key' => 'required|string|max:255',
            'type' => 'required|string|max:255',
            'target' => 'required|string|max:255',
            'column_name' => 'nullable|string|max:255',
            'through' => 'nullable|string|max:255',
            'display' => 'nullable|string|max:255',
            'directives_count' => 'nullable|integer'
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
            'gapp_entity_id.required' => __('validation.required', ['attribute' => __('PkgGapp::gappRelation.gapp_entity_id')]),
            'key.required' => __('validation.required', ['attribute' => __('PkgGapp::gappRelation.key')]),
            'key.max' => __('validation.keyMax'),
            'type.required' => __('validation.required', ['attribute' => __('PkgGapp::gappRelation.type')]),
            'type.max' => __('validation.typeMax'),
            'target.required' => __('validation.required', ['attribute' => __('PkgGapp::gappRelation.target')]),
            'target.max' => __('validation.targetMax'),
            'column_name.required' => __('validation.required', ['attribute' => __('PkgGapp::gappRelation.column_name')]),
            'column_name.max' => __('validation.column_nameMax'),
            'through.required' => __('validation.required', ['attribute' => __('PkgGapp::gappRelation.through')]),
            'through.max' => __('validation.throughMax'),
            'display.required' => __('validation.required', ['attribute' => __('PkgGapp::gappRelation.display')]),
            'display.max' => __('validation.displayMax'),
            'directives_count.required' => __('validation.required', ['attribute' => __('PkgGapp::gappRelation.directives_count')])
        ];
    }

}
