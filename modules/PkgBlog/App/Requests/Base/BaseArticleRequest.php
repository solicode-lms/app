<?php
// Gapp v3

namespace Modules\PkgBlog\App\Requests\Base;

use Illuminate\Foundation\Http\FormRequest;

class BaseArticleRequest extends FormRequest
{
    /**
     * Détermine si l'utilisateur est autorisé à effectuer cette requête.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Retourne les règles de validation appliquées aux champs de la requête.
     *
     * @return array<string, string>
     */
    public function rules(): array
    {
        return [
            'titre' => 'required|string|max:255',
            'contenu' => 'nullable|string',
            'est_publie' => 'required|boolean',
            'date_publication' => 'nullable',
            'categorie_id' => 'required',
            'tags' => 'nullable|array',
        ];
    }

    /**
     * Retourne les messages de validation associés aux règles.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'titre.required' => __('validation.required', ['attribute' => __('PkgBlog::article.titre')]),
            'titre.max' => __('validation.titreMax'),
            'contenu.required' => __('validation.required', ['attribute' => __('PkgBlog::article.contenu')]),
            'est_publie.required' => __('validation.required', ['attribute' => __('PkgBlog::article.est_publie')]),
            'date_publication.required' => __('validation.required', ['attribute' => __('PkgBlog::article.date_publication')]),
            'categorie_id.required' => __('validation.required', ['attribute' => __('PkgBlog::article.categorie_id')]),
            'tags.required' => __('validation.required', ['attribute' => __('PkgBlog::tag.plural')]),
            'tags.array' => __('validation.array', ['attribute' => __('PkgBlog::tag.plural')]),
        ];
    }

    /**
     * S'assure que `tags` est toujours normalisé en tableau avant validation.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'tags' => $this->has('tags') ? $this->tags : [],
        ]);
    }
}
