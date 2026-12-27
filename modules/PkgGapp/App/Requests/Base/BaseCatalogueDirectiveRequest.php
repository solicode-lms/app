<?php
// Gapp v3



namespace Modules\PkgGapp\App\Requests\Base;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Modules\PkgGapp\Models\CatalogueDirective;

class BaseCatalogueDirectiveRequest extends FormRequest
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
            'scope' => 'required|string|max:255',
            'category' => 'required|string|max:255',
            'title_fr' => 'required|string|max:255',
            'type' => 'required|string|max:255',
            'is_implemented' => 'nullable|boolean',
            'description' => 'nullable|string',
            'default_value' => 'nullable|string|max:255',
            'example_value' => 'nullable|string|max:255'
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
            'slug.required' => __('validation.required', ['attribute' => __('PkgGapp::catalogueDirective.slug')]),
            'slug.max' => __('validation.slugMax'),
            'scope.required' => __('validation.required', ['attribute' => __('PkgGapp::catalogueDirective.scope')]),
            'scope.max' => __('validation.scopeMax'),
            'category.required' => __('validation.required', ['attribute' => __('PkgGapp::catalogueDirective.category')]),
            'category.max' => __('validation.categoryMax'),
            'title_fr.required' => __('validation.required', ['attribute' => __('PkgGapp::catalogueDirective.title_fr')]),
            'title_fr.max' => __('validation.title_frMax'),
            'type.required' => __('validation.required', ['attribute' => __('PkgGapp::catalogueDirective.type')]),
            'type.max' => __('validation.typeMax'),
            'is_implemented.required' => __('validation.required', ['attribute' => __('PkgGapp::catalogueDirective.is_implemented')]),
            'description.required' => __('validation.required', ['attribute' => __('PkgGapp::catalogueDirective.description')]),
            'default_value.required' => __('validation.required', ['attribute' => __('PkgGapp::catalogueDirective.default_value')]),
            'default_value.max' => __('validation.default_valueMax'),
            'example_value.required' => __('validation.required', ['attribute' => __('PkgGapp::catalogueDirective.example_value')]),
            'example_value.max' => __('validation.example_valueMax')
        ];
    }

}
