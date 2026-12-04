<?php

namespace Modules\PkgBlog\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Modules\Core\Services\Traits\StatelessQueryTrait;
use Modules\PkgBlog\Models\Article;
use Modules\PkgBlog\Services\Base\BaseArticleService;

/**
 * Classe ArticleService pour gérer la persistance et l'interrogation V3 de l'entité Article.
 */
class ArticleService extends BaseArticleService
{
    /**
     * Ajout du trait StatelessQueryTrait pour permettre l'interrogation, le filtrage (dont categorie_id)
     * et la pagination stateless (sans ViewStateService) en mode autonome et hasMany.
     */
    use StatelessQueryTrait;

    /**
     * Eager-load systématique des relations nécessaires à la sérialisation JSON (tableau + modale édition).
     *
     * Surchargée par rapport à BaseService::$index_with_relations afin d'éviter les requêtes N+1
     * sur `categorie` et `tags` lors de l'appel à `paginateStateless()`.
     *
     * @var array<int, string>
     */
    protected array $index_with_relations = ['categorie', 'tags'];

    /**
     * Inclut la relation ManyToMany `tags` dans la liste des champs modifiables en masse.
     *
     * Surchargée par rapport à BaseService::getFieldsEditable() car `tags` n'est pas dans
     * `$fieldsSearchable` (colonne pivot), tout en conservant le filtrage par rôle.
     */
    public function getFieldsEditable(): array
    {
        $fields = parent::getFieldsEditable();

        if (!Auth::user()?->roles()->exists()) {
            return $fields;
        }

        if (!in_array('tags', $fields, true)) {
            $fields[] = 'tags';
        }

        return $fields;
    }

    /**
     * Sérialise un Article pour les composants Alpine.js (tableau, modale édition, modale détail).
     *
     * Convertit notamment `tags` en tableau d'IDs entiers pour Select2Adapter
     * et formate `date_publication` pour DateTimeAdapter (Flatpickr).
     *
     * @return array<string, mixed>
     */
    public function serializeItem(Article $article): array
    {
        $article->loadMissing(['categorie', 'tags']);

        $formattedDate = $article->date_publication
            ? Carbon::parse($article->date_publication)->format('Y-m-d H:i')
            : null;

        return [
            'id' => $article->id,
            'reference' => $article->reference,
            'titre' => $article->titre,
            'label' => $article->titre,
            'contenu' => $article->contenu,
            'est_publie' => (bool) $article->est_publie,
            'date_publication' => $formattedDate,
            'categorie_id' => $article->categorie_id ? (int) $article->categorie_id : null,
            'categorie_nom' => $article->categorie?->nom,
            'tags' => $article->tags->pluck('id')->map(static fn ($id) => (int) $id)->values()->all(),
            'tags_items' => $article->tags->map(static fn ($tag) => [
                'id' => (int) $tag->id,
                'nom' => $tag->nom,
            ])->values()->all(),
            'updated_at' => $article->updated_at?->toISOString(),
        ];
    }
}
