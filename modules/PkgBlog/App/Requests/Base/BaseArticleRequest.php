<?php
// Ce fichier est maintenu par ESSARRAJ Fouad



namespace Modules\PkgBlog\App\Requests\Base;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Modules\PkgBlog\Models\Article;

class BaseArticleRequest extends FormRequest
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
            'titre' => 'required|string|max:255',
            'contenu' => 'nullable|string',
            'est_publie' => 'required|boolean',
            'date_publication' => 'nullable',
            'categorie_id' => 'required',
            'tags' => 'nullable|array'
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
            'titre.required' => __('validation.required', ['attribute' => __('PkgBlog::Article.titre')]),
            'titre.max' => __('validation.titreMax'),
            'contenu.required' => __('validation.required', ['attribute' => __('PkgBlog::Article.contenu')]),
            'est_publie.required' => __('validation.required', ['attribute' => __('PkgBlog::Article.est_publie')]),
            'date_publication.required' => __('validation.required', ['attribute' => __('PkgBlog::Article.date_publication')]),
            'categorie_id.required' => __('validation.required', ['attribute' => __('PkgBlog::Article.categorie_id')]),
            'tags.required' => __('validation.required', ['attribute' => __('PkgBlog::Article.tags')]),
            'tags.array' => __('validation.array', ['attribute' => __('PkgBlog::Article.tags')])
        ];
    }

    /**
     * Prépare et sanitize les données avant la validation.
     *
     * - Pour les relations ManyToMany, on s'assure que le champ est toujours un tableau (vide si non fourni).
     * - Pour les champs éditables par rôles, on délègue au service la sanitation en fonction de l'utilisateur.
     *
     * @return void
     */
    protected function prepareForValidation()
    {
        $this->merge([
            'tags' => $this->has('tags') ? $this->tags : []
        ]);
    }
}
