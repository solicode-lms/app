<?php
// Gapp v3



namespace Modules\PkgGapp\App\Requests\Base;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;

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
            'gapp_package_id' => 'nullable',
            'icon' => 'nullable|string|max:255',
            'name' => 'required|string|max:255',
            'table_name' => 'nullable|string|max:255',
            'package_name' => 'required|string|max:255',
            'generation' => 'required|string|max:255',
            'storage_driver' => 'required|string|max:255',
            'gapp_version' => 'nullable|string|max:255',
            'custom_status' => 'nullable|string|max:255',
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
            'gapp_package_id.required' => __('validation.required', ['attribute' => __('PkgGapp::gappEntity.gapp_package_id')]),
            'icon.required' => __('validation.required', ['attribute' => __('PkgGapp::gappEntity.icon')]),
            'icon.max' => __('validation.iconMax'),
            'name.required' => __('validation.required', ['attribute' => __('PkgGapp::gappEntity.name')]),
            'name.max' => __('validation.nameMax'),
            'table_name.required' => __('validation.required', ['attribute' => __('PkgGapp::gappEntity.table_name')]),
            'table_name.max' => __('validation.table_nameMax'),
            'package_name.required' => __('validation.required', ['attribute' => __('PkgGapp::gappEntity.package_name')]),
            'package_name.max' => __('validation.package_nameMax'),
            'generation.required' => __('validation.required', ['attribute' => __('PkgGapp::gappEntity.generation')]),
            'generation.max' => __('validation.generationMax'),
            'storage_driver.required' => __('validation.required', ['attribute' => __('PkgGapp::gappEntity.storage_driver')]),
            'storage_driver.max' => __('validation.storage_driverMax'),
            'gapp_version.required' => __('validation.required', ['attribute' => __('PkgGapp::gappEntity.gapp_version')]),
            'gapp_version.max' => __('validation.gapp_versionMax'),
            'custom_status.required' => __('validation.required', ['attribute' => __('PkgGapp::gappEntity.custom_status')]),
            'custom_status.max' => __('validation.custom_statusMax'),
            'directives_count.required' => __('validation.required', ['attribute' => __('PkgGapp::gappEntity.directives_count')])
        ];
    }

}
