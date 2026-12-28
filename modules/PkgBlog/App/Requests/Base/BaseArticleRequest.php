<?php
// Gapp v3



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
            'titre.required' => __('validation.required', ['attribute' => __('PkgBlog::article.titre')]),
            'titre.max' => __('validation.titreMax'),
            'contenu.required' => __('validation.required', ['attribute' => __('PkgBlog::article.contenu')]),
            'est_publie.required' => __('validation.required', ['attribute' => __('PkgBlog::article.est_publie')]),
            'date_publication.required' => __('validation.required', ['attribute' => __('PkgBlog::article.date_publication')]),
            'categorie_id.required' => __('validation.required', ['attribute' => __('PkgBlog::article.categorie_id')]),
            'tags.required' => __('validation.required', ['attribute' => __('PkgBlog::tag.plural')]),
            'tags.array' => __('validation.array', ['attribute' => __('PkgBlog::tag.plural')])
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
