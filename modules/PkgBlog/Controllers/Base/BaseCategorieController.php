<?php
// Gapp v3



namespace Modules\PkgBlog\Controllers\Base;

use Modules\Core\Controllers\Base\CrudController;
use Modules\PkgBlog\App\Exports\CategorieExport;
use Modules\PkgBlog\App\Imports\CategorieImport;
use Modules\PkgBlog\App\Requests\CategorieRequest;
use Modules\PkgBlog\Services\CategorieService;
use Modules\PkgBlog\Services\TagService;

/**
 * Contrôleur de base généré par Gapp pour l'entité Categorie.
 *
 * @gapp-version V3
 */
class BaseCategorieController extends CrudController
{
    public const GAPP_GENERATION_MODE = 'full_crud';

    protected string $entitySlug = 'categorie';
    protected string $viewPrefix = 'PkgBlog::categorie';
    protected string $routePrefix = 'categories';
    protected string $bulkIdsKey = 'categorie_ids';
    protected string $formRequestClass = CategorieRequest::class;
    protected string $singularTranslationKey = 'PkgBlog::categorie.singular';
    protected string $pluralTranslationKey = 'PkgBlog::categorie.plural';

    protected array $nullableFields = ['description'];
    protected array $defaultFormValues = [
        'nom' => '',
        'description' => '',
    ];

    protected ?string $exportClass = CategorieExport::class;
    protected ?string $importClass = CategorieImport::class;

    protected CategorieService $categorieService;
    protected TagService $tagService;

    /**
     * Initialise les services nécessaires à l'entité Categorie et à ses sélecteurs relationnels.
     */
    public function __construct(
        CategorieService $categorieService,
        TagService $tagService
    ) {
        parent::__construct();
        $this->service = $categorieService;
        $this->categorieService = $categorieService;
        $this->tagService = $tagService;
    }

    /**
     * Crée un(e) categorie validé(e) par `CategorieRequest` via `CrudController::handleStore()`.
     */
    public function store(CategorieRequest $request)
    {
        return $this->handleStore($request->validated());
    }

    /**
     * Met à jour un(e) categorie validé(e) par `CategorieRequest` via `CrudController::handleUpdate()`.
     */
    public function update(CategorieRequest $request, string $id)
    {
        return $this->handleUpdate($request->validated(), $id);
    }

    /**
     * Fournit les collections relationnelles nécessaires aux filtres Select2 et modales.
     *
     * @return array<string, mixed>
     */
    protected function indexViewData(): array
    {
        return [
            'categories' => $this->categorieService->all(),
            'tags' => $this->tagService->all(),
            'articlePermissions' => $this->buildEntityPermissions('article'),
        ];
    }

    /**
     * Retourne le résumé des relations HasMany pour la modale Détail.
     *
     * @return array<string, mixed>
     */
    protected function showRelations($item): array
    {
        return $this->categorieService->getRelationsSummary($item);
    }
}
