<?php

namespace Modules\PkgBlog\Services;

use Modules\Core\Services\Traits\StatelessQueryTrait;
use Modules\PkgBlog\Models\Categorie;
use Modules\PkgBlog\Services\Base\BaseCategorieService;

/**
 * Classe CategorieService pour gérer la persistance et l'interrogation V3 de l'entité Categorie.
 */
class CategorieService extends BaseCategorieService
{
    /**
     * Ajout du trait StatelessQueryTrait pour supporter la pagination, recherche et tri stateless
     * (sans ViewStateService) dans le CRUD de Categorie, sans modifier BaseCategorieService.
     */
    use StatelessQueryTrait;

    /**
     * Retourne un résumé sécurisé des articles rattachés à une catégorie pour la modale Détail V3.
     *
     * @return array{articles_count: int, articles_preview: array<int, array<string, mixed>>}
     */
    public function getRelationsSummary(Categorie $categorie, int $limit = 10): array
    {
        $count = $categorie->articles()->toBase()->count();
        $preview = $categorie->articles()
            ->with('tags:id,nom')
            ->latest('id')
            ->take($limit)
            ->get(['id', 'titre', 'est_publie', 'date_publication', 'categorie_id', 'reference'])
            ->map(static fn ($article) => [
                'id' => $article->id,
                'titre' => $article->titre,
                'est_publie' => (bool) $article->est_publie,
                'date_publication' => $article->date_publication
                    ? \Illuminate\Support\Carbon::parse($article->date_publication)->format('Y-m-d H:i')
                    : null,
                'reference' => $article->reference,
                'tags' => $article->tags->pluck('nom')->values()->all(),
            ])
            ->values()
            ->all();

        return [
            'articles_count' => $count,
            'articles_preview' => $preview,
        ];
    }
}
