<?php
// Gapp v3



namespace Modules\PkgGapp\App\Requests\Base;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;

class BaseGappMixinRequest extends FormRequest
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
            'slug' => 'required|string|max:255',
            'description' => 'nullable|string|max:255',
            'used_by_count' => 'nullable|integer',
            'yaml_content' => 'required|string'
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
            'slug.required' => __('validation.required', ['attribute' => __('PkgGapp::gappMixin.slug')]),
            'slug.max' => __('validation.slugMax'),
            'description.required' => __('validation.required', ['attribute' => __('PkgGapp::gappMixin.description')]),
            'description.max' => __('validation.descriptionMax'),
            'used_by_count.required' => __('validation.required', ['attribute' => __('PkgGapp::gappMixin.used_by_count')]),
            'yaml_content.required' => __('validation.required', ['attribute' => __('PkgGapp::gappMixin.yaml_content')])
        ];
    }

}
