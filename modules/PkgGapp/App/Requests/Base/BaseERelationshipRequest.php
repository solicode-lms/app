<?php
// Gapp v3



namespace Modules\PkgGapp\App\Requests\Base;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Modules\PkgGapp\Models\ERelationship;

class BaseERelationshipRequest extends FormRequest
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
            'name' => 'required|string|max:255',
            'type' => 'required|string|max:255',
            'source_e_model_id' => 'required',
            'target_e_model_id' => 'required',
            'cascade_on_delete' => 'required|boolean',
            'is_cascade' => 'required|boolean',
            'description' => 'nullable|string',
            'column_name' => 'nullable|string|max:255',
            'referenced_table' => 'nullable|string|max:255',
            'referenced_column' => 'nullable|string|max:255',
            'through' => 'nullable|string|max:255',
            'with_column' => 'nullable|string|max:255',
            'morph_name' => 'nullable|string|max:255'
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
            'name.required' => __('validation.required', ['attribute' => __('PkgGapp::eRelationship.name')]),
            'name.max' => __('validation.nameMax'),
            'type.required' => __('validation.required', ['attribute' => __('PkgGapp::eRelationship.type')]),
            'type.max' => __('validation.typeMax'),
            'source_e_model_id.required' => __('validation.required', ['attribute' => __('PkgGapp::eRelationship.source_e_model_id')]),
            'target_e_model_id.required' => __('validation.required', ['attribute' => __('PkgGapp::eRelationship.target_e_model_id')]),
            'cascade_on_delete.required' => __('validation.required', ['attribute' => __('PkgGapp::eRelationship.cascade_on_delete')]),
            'is_cascade.required' => __('validation.required', ['attribute' => __('PkgGapp::eRelationship.is_cascade')]),
            'description.required' => __('validation.required', ['attribute' => __('PkgGapp::eRelationship.description')]),
            'column_name.required' => __('validation.required', ['attribute' => __('PkgGapp::eRelationship.column_name')]),
            'column_name.max' => __('validation.column_nameMax'),
            'referenced_table.required' => __('validation.required', ['attribute' => __('PkgGapp::eRelationship.referenced_table')]),
            'referenced_table.max' => __('validation.referenced_tableMax'),
            'referenced_column.required' => __('validation.required', ['attribute' => __('PkgGapp::eRelationship.referenced_column')]),
            'referenced_column.max' => __('validation.referenced_columnMax'),
            'through.required' => __('validation.required', ['attribute' => __('PkgGapp::eRelationship.through')]),
            'through.max' => __('validation.throughMax'),
            'with_column.required' => __('validation.required', ['attribute' => __('PkgGapp::eRelationship.with_column')]),
            'with_column.max' => __('validation.with_columnMax'),
            'morph_name.required' => __('validation.required', ['attribute' => __('PkgGapp::eRelationship.morph_name')]),
            'morph_name.max' => __('validation.morph_nameMax')
        ];
    }

}
