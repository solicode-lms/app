<?php
// Gapp v3



namespace Modules\PkgGapp\App\Requests\Base;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Modules\PkgGapp\Models\GappEntity;

class BaseGappEntityRequest extends FormRequest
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
            'package_name' => 'required|string|max:255',
            'table_name' => 'nullable|string|max:255',
            'generation' => 'required|string|max:255',
            'storage_driver' => 'required|string|max:255',
            'icon' => 'nullable|string|max:255',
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
            'name.required' => __('validation.required', ['attribute' => __('PkgGapp::gappEntity.name')]),
            'name.max' => __('validation.nameMax'),
            'package_name.required' => __('validation.required', ['attribute' => __('PkgGapp::gappEntity.package_name')]),
            'package_name.max' => __('validation.package_nameMax'),
            'table_name.required' => __('validation.required', ['attribute' => __('PkgGapp::gappEntity.table_name')]),
            'table_name.max' => __('validation.table_nameMax'),
            'generation.required' => __('validation.required', ['attribute' => __('PkgGapp::gappEntity.generation')]),
            'generation.max' => __('validation.generationMax'),
            'storage_driver.required' => __('validation.required', ['attribute' => __('PkgGapp::gappEntity.storage_driver')]),
            'storage_driver.max' => __('validation.storage_driverMax'),
            'icon.required' => __('validation.required', ['attribute' => __('PkgGapp::gappEntity.icon')]),
            'icon.max' => __('validation.iconMax'),
            'directives_count.required' => __('validation.required', ['attribute' => __('PkgGapp::gappEntity.directives_count')])
        ];
    }

}
