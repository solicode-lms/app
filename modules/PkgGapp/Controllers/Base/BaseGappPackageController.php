<?php
// Gapp v3



namespace Modules\PkgGapp\Controllers\Base;

use Modules\Core\Controllers\Base\CrudController;
use Modules\PkgGapp\App\Requests\GappPackageRequest;
use Modules\PkgGapp\Services\CatalogueDirectiveService;
use Modules\PkgGapp\Services\GappPackageService;

/**
 * Contrôleur de base généré par Gapp pour l'entité GappPackage.
 *
 * @gapp-version V3
 */
class BaseGappPackageController extends CrudController
{
    public const GAPP_GENERATION_MODE = 'full_crud';

    protected string $entitySlug = 'gappPackage';
    protected string $viewPrefix = 'PkgGapp::gappPackage';
    protected string $routePrefix = 'gappPackages';
    protected string $bulkIdsKey = 'gappPackage_ids';
    protected string $formRequestClass = GappPackageRequest::class;
    protected string $singularTranslationKey = 'PkgGapp::gappPackage.singular';
    protected string $pluralTranslationKey = 'PkgGapp::gappPackage.plural';

    protected array $nullableFields = ['gapp_version'];
    protected array $defaultFormValues = [
        'name' => '',
        'gapp_version' => '',
    ];

    protected ?string $exportClass = null;
    protected ?string $importClass = null;

    protected GappPackageService $gappPackageService;
    protected CatalogueDirectiveService $catalogueDirectiveService;

    /**
     * Initialise les services nécessaires à l'entité GappPackage et à ses sélecteurs relationnels.
     */
    public function __construct(
        GappPackageService $gappPackageService,
        CatalogueDirectiveService $catalogueDirectiveService
    ) {
        parent::__construct();
        $this->service = $gappPackageService;
        $this->gappPackageService = $gappPackageService;
        $this->catalogueDirectiveService = $catalogueDirectiveService;
    }

    /**
     * Crée un(e) gappPackage validé(e) par `GappPackageRequest` via `CrudController::handleStore()`.
     */
    public function store(GappPackageRequest $request)
    {
        return $this->handleStore($request->validated());
    }

    /**
     * Met à jour un(e) gappPackage validé(e) par `GappPackageRequest` via `CrudController::handleUpdate()`.
     */
    public function update(GappPackageRequest $request, string $id)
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
            'gappEntityPermissions' => $this->buildEntityPermissions('gappEntity'),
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
        return $this->gappPackageService->getRelationsSummary($item);
    }
}
