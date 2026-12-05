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

    protected array $inlineEditableFields = [
        'nom',
    ];

    protected array $inlineFieldTypes = [
        'nom' => 'string',
    ];

    /**
     * Constructeur de BaseCategorieService (mode stateless sans ViewStateService).
     */
    public function __construct()
    {
        parent::__construct(new Categorie());
        $this->title = __('PkgBlog::categorie.plural');
    }

    /**
     * Retourne un résumé sécurisé des relations HasMany pour la modale Détail V3.
     *
     * @return array<string, mixed>
     */
    public function getRelationsSummary(Categorie $categorie, int $limit = 10): array
    {
        $articlesCount = $categorie->articles()->toBase()->count();
        $articlesPreview = $categorie->articles()
            ->with(['tags:id,nom'])
            ->latest('id')
            ->take($limit)
            ->get(['id', 'titre', 'contenu', 'est_publie', 'date_publication', 'categorie_id', 'reference'])
            ->map(static fn ($article) => [
                'id' => $article->id,
                'titre' => $article->titre,
                'contenu' => $article->contenu,
                'reference' => $article->reference,
                'est_publie' => (bool) $article->est_publie,
                'date_publication' => $article->date_publication
                    ? Carbon::parse($article->date_publication)->format('Y-m-d H:i')
                    : null,
                'tags' => $article->tags->pluck('nom')->values()->all(),
            ])
            ->values()
            ->all();

        return [
            'articles_count' => $articlesCount,
            'articles_preview' => $articlesPreview,
        ];
    }
}
