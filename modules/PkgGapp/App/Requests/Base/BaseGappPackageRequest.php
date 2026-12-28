<?php
// Gapp v3



namespace Modules\PkgGapp\App\Requests\Base;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;

class BaseGappPackageRequest extends FormRequest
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
            'gapp_version' => 'nullable|string|max:255',
            'entities_count' => 'nullable|integer',
            'full_crud_count' => 'nullable|integer',
            'custom_count' => 'nullable|integer'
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
            'name.required' => __('validation.required', ['attribute' => __('PkgGapp::gappPackage.name')]),
            'name.max' => __('validation.nameMax'),
            'gapp_version.required' => __('validation.required', ['attribute' => __('PkgGapp::gappPackage.gapp_version')]),
            'gapp_version.max' => __('validation.gapp_versionMax'),
            'entities_count.required' => __('validation.required', ['attribute' => __('PkgGapp::gappPackage.entities_count')]),
            'full_crud_count.required' => __('validation.required', ['attribute' => __('PkgGapp::gappPackage.full_crud_count')]),
            'custom_count.required' => __('validation.required', ['attribute' => __('PkgGapp::gappPackage.custom_count')])
        ];
    }

}
