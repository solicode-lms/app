<?php
// Gapp v3



namespace Modules\PkgGapp\App\Requests\Base;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;

class BaseGappAttributeRequest extends FormRequest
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
            'ordre' => 'nullable|integer',
            'name' => 'required|string|max:255',
            'data_type' => 'required|string|max:255',
            'table_visible' => 'nullable|boolean',
            'in_form' => 'nullable|boolean',
            'sortable' => 'nullable|boolean',
            'filterable' => 'nullable|boolean',
            'required' => 'nullable|boolean',
            'db_nullable' => 'nullable|boolean',
            'calculable' => 'nullable|boolean',
            'calculable_sql' => 'nullable|string',
            'description' => 'nullable|string',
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
            'gapp_entity_id.required' => __('validation.required', ['attribute' => __('PkgGapp::gappAttribute.gapp_entity_id')]),
            'ordre.required' => __('validation.required', ['attribute' => __('PkgGapp::gappAttribute.ordre')]),
            'name.required' => __('validation.required', ['attribute' => __('PkgGapp::gappAttribute.name')]),
            'name.max' => __('validation.nameMax'),
            'data_type.required' => __('validation.required', ['attribute' => __('PkgGapp::gappAttribute.data_type')]),
            'data_type.max' => __('validation.data_typeMax'),
            'table_visible.required' => __('validation.required', ['attribute' => __('PkgGapp::gappAttribute.table_visible')]),
            'in_form.required' => __('validation.required', ['attribute' => __('PkgGapp::gappAttribute.in_form')]),
            'sortable.required' => __('validation.required', ['attribute' => __('PkgGapp::gappAttribute.sortable')]),
            'filterable.required' => __('validation.required', ['attribute' => __('PkgGapp::gappAttribute.filterable')]),
            'required.required' => __('validation.required', ['attribute' => __('PkgGapp::gappAttribute.required')]),
            'db_nullable.required' => __('validation.required', ['attribute' => __('PkgGapp::gappAttribute.db_nullable')]),
            'calculable.required' => __('validation.required', ['attribute' => __('PkgGapp::gappAttribute.calculable')]),
            'calculable_sql.required' => __('validation.required', ['attribute' => __('PkgGapp::gappAttribute.calculable_sql')]),
            'description.required' => __('validation.required', ['attribute' => __('PkgGapp::gappAttribute.description')]),
            'directives_count.required' => __('validation.required', ['attribute' => __('PkgGapp::gappAttribute.directives_count')])
        ];
    }

}
