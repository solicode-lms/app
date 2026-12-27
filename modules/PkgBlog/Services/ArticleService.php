<?php

namespace Modules\PkgBlog\Services;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Modules\PkgBlog\Models\Categorie;
use Modules\PkgBlog\Models\Tag;
use Modules\PkgBlog\Services\Base\BaseArticleService;

/**
 * Service métier Article — réservé aux personnalisations et règles du développeur.
 *
 * @gapp-version V3
 */
class ArticleService extends BaseArticleService
{
    /**
     * Active l'émission d'EntityLifecycleEvent (created / updated / deleted) sur le prototype Article.
     */
    protected bool $emitLifecycleEvents = true;

    /**
     * Traitements nommés invocables depuis la directive YAML `on_change: server:<nom>`.
     *
     * @var array<string, string>
     */
    protected array $namedHandlers = [
        'suggest_publication_date' => 'handleSuggestPublicationDate',
    ];

    /**
     * Normalise le titre et génère une référence lisible si elle est absente à la création.
     *
     * @param array<string, mixed> $data
     */
    protected function beforeCreate(array &$data): void
    {
        if (isset($data['titre']) && is_string($data['titre'])) {
            $data['titre'] = trim($data['titre']);
        }
        if (empty($data['reference']) && !empty($data['titre'])) {
            $data['reference'] = Str::slug((string) $data['titre']) . '-' . Str::lower(Str::random(4));
        }
    }

    /**
     * Normalise le titre lors d'une mise à jour.
     *
     * @param array<string, mixed> $data
     */
    protected function beforeUpdate(Model $entity, array &$data): void
    {
        if (isset($data['titre']) && is_string($data['titre'])) {
            $data['titre'] = trim($data['titre']);
        }
    }

    /**
     * Traitement nommé : pré-remplit `date_publication` dès que l'article passe en publié sans date.
     *
     * @param array<string, mixed> $computed
     * @return array<string, mixed>
     */
    protected function handleSuggestPublicationDate(array $computed): array
    {
        $isPublished = filter_var($computed['est_publie'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $currentDate = trim((string) ($computed['date_publication'] ?? ''));

        if ($isPublished && $currentDate === '') {
            return ['date_publication' => now()->format('Y-m-d H:i')];
        }

        return [];
    }
    /**
     * Initialise les filtres par Catégorie, Tag et Statut de publication (surcharge métier).
     */
    public function initFieldsFilterable(): void
    {
        $this->fieldsFilterable = [];

        $categorieIds = $this->getAvailableFilterValues('categorie_id');
        $categories = app(CategorieService::class)->getByIds($categorieIds);
        $this->fieldsFilterable[] = $this->generateManyToOneFilter(
            __('PkgBlog::categorie.plural'),
            'categorie_id',
            Categorie::class,
            'nom',
            $categories
        );

        $tagIds = $this->getAvailableFilterValues('tags.id');
        $tags = !empty($tagIds)
            ? Tag::query()->whereIn('id', $tagIds)->orderBy('nom')->get()
            : collect();
        $this->fieldsFilterable[] = $this->generateManyToManyFilter(
            __('PkgBlog::tag.plural'),
            'tag_id',
            Tag::class,
            'nom',
            $tags
        );

        $this->fieldsFilterable[] = [
            'label' => ucfirst(__('PkgBlog::article.est_publie')),
            'field' => 'est_publie',
            'type' => 'Boolean',
            'placeholder' => __('Tous statuts'),
            'options' => [
                ['id' => '1', 'label' => __('Publié')],
                ['id' => '0', 'label' => __('Brouillon')],
            ],
        ];
    }

    /**
     * Retourne les statistiques métier d'Article : total, statut de publication,
     * répartition par Catégorie et par Tag (avec troncature `...` côté interface).
     *
     * @return array<int, array<string, mixed>>
     */
    public function getIndexStats(): array
    {
        $stats = parent::getIndexStats();

        $publishedCount = $this->model->newQuery()->where('est_publie', true)->count();
        $draftCount = $this->model->newQuery()->where('est_publie', false)->count();

        $stats[] = [
            'icon' => 'fas fa-check-circle',
            'label' => __('Publiés'),
            'code' => 'publies',
            'value' => $publishedCount,
            'filterField' => 'est_publie',
            'filterValue' => '1',
        ];

        $stats[] = [
            'icon' => 'fas fa-pen-alt',
            'label' => __('Brouillons'),
            'code' => 'brouillons',
            'value' => $draftCount,
            'filterField' => 'est_publie',
            'filterValue' => '0',
        ];

        return array_merge(
            $stats,
            $this->buildRelationStats(Categorie::class, 'fas fa-folder', 'categorie_id', 'categorie'),
            $this->buildRelationStats(Tag::class, 'fas fa-tag', 'tag_id', 'tag')
        );
    }

    /**
     * Agrège le nombre d'articles rattachés à chaque enregistrement d'une relation.
     *
     * @param class-string $modelClass
     * @return array<int, array<string, mixed>>
     */
    private function buildRelationStats(
        string $modelClass,
        string $icon,
        string $filterField,
        string $codePrefix
    ): array {
        return $modelClass::query()
            ->withCount('articles')
            ->orderByDesc('articles_count')
            ->orderBy('nom')
            ->get(['id', 'nom'])
            ->filter(static fn ($item) => (int) $item->articles_count > 0)
            ->map(static fn ($item) => [
                'icon' => $icon,
                'label' => $item->nom,
                'code' => "{$codePrefix}_{$item->id}",
                'value' => (int) $item->articles_count,
                'filterField' => $filterField,
                'filterValue' => (string) $item->id,
            ])
            ->values()
            ->all();
    }
}
