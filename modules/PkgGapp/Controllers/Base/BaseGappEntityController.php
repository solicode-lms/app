<?php
// Gapp v3



namespace Modules\PkgGapp\Controllers\Base;

use Modules\Core\Controllers\Base\CrudController;
use Modules\PkgGapp\App\Requests\GappEntityRequest;
use Modules\PkgGapp\Services\CatalogueDirectiveService;
use Modules\PkgGapp\Services\GappEntityService;
use Modules\PkgGapp\Services\GappPackageService;

/**
 * Contrôleur de base généré par Gapp pour l'entité GappEntity.
 *
 * @gapp-version V3
 */
class BaseGappEntityController extends CrudController
{
    public const GAPP_GENERATION_MODE = 'full_crud';

    protected string $entitySlug = 'gappEntity';
    protected string $viewPrefix = 'PkgGapp::gappEntity';
    protected string $routePrefix = 'gappEntities';
    protected string $bulkIdsKey = 'gappEntity_ids';
    protected string $formRequestClass = GappEntityRequest::class;
    protected string $singularTranslationKey = 'PkgGapp::gappEntity.singular';
    protected string $pluralTranslationKey = 'PkgGapp::gappEntity.plural';

    protected array $filterableFields = ['gapp_package_id', 'package_name', 'generation', 'storage_driver'];
    protected array $nullableFields = ['gapp_package_id', 'icon', 'table_name'];
    protected array $defaultFormValues = [
        'gapp_package_id' => '',
        'icon' => '',
        'name' => '',
        'table_name' => '',
        'package_name' => '',
        'generation' => 'full_crud',
        'storage_driver' => 'yaml',
    ];

    protected ?string $exportClass = null;
    protected ?string $importClass = null;

    protected GappEntityService $gappEntityService;
    protected GappPackageService $gappPackageService;
    protected CatalogueDirectiveService $catalogueDirectiveService;

    /**
     * Initialise les services nécessaires à l'entité GappEntity et à ses sélecteurs relationnels.
     */
    public function __construct(
        GappEntityService $gappEntityService,
        GappPackageService $gappPackageService,
        CatalogueDirectiveService $catalogueDirectiveService
    ) {
        parent::__construct();
        $this->service = $gappEntityService;
        $this->gappEntityService = $gappEntityService;
        $this->gappPackageService = $gappPackageService;
        $this->catalogueDirectiveService = $catalogueDirectiveService;
    }

    /**
     * Crée un(e) gappEntity validé(e) par `GappEntityRequest` via `CrudController::handleStore()`.
     */
    public function store(GappEntityRequest $request)
    {
        return $this->handleStore($request->validated());
    }

    /**
     * Met à jour un(e) gappEntity validé(e) par `GappEntityRequest` via `CrudController::handleUpdate()`.
     */
    public function update(GappEntityRequest $request, string $id)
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
            'gappPackages' => $this->gappPackageService->allForSelect(),
            'gappAttributePermissions' => $this->buildEntityPermissions('gappAttribute'),
            'gappRelationPermissions' => $this->buildEntityPermissions('gappRelation'),
            'catalogueDirectives' => $this->catalogueDirectiveService->allForSelect(),
            'gappAppliedDirectivePermissions' => $this->buildEntityPermissions('gappAppliedDirective'),
        ];
    }

    /**
     * Retourne le résumé des relations HasMany pour la modale Détail.
     *
     * @return array<string, mixed>
     */
    protected function showRelations($item): array
    {
        return $this->gappEntityService->getRelationsSummary($item);
    }
}
