<?php
// Gapp v3

namespace Modules\PkgBlog\Services\Base;

use Illuminate\Support\Carbon;
use Modules\Core\Services\Base3Service;
use Modules\PkgBlog\Models\Categorie;

/**
 * Service de base généré par Gapp pour l'entité Categorie.
 *
 * @gapp-version V3
 */
class BaseCategorieService extends Base3Service
{
    /**
     * Colonnes recherchables et éditables par défaut pour Categorie.
     *
     * @var array<int, string>
     */
    protected array $fieldsSearchable = [
        'nom',
        'description',
        'reference',
    ];

    protected string $labelAttribute = 'nom';

    /**
     * Constructeur de BaseCategorieService (mode stateless sans ViewStateService).
     */
    public function __construct()
    {
        parent::__construct(new Categorie());
        $this->title = __('PkgBlog::categorie.plural');
    }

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
                    ? Carbon::parse($article->date_publication)->format('Y-m-d H:i')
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
