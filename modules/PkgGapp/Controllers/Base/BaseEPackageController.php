<?php
// Gapp v3



namespace Modules\PkgGapp\Controllers\Base;

use Modules\Core\Controllers\Base\CrudController;
use Modules\PkgGapp\App\Exports\EPackageExport;
use Modules\PkgGapp\App\Imports\EPackageImport;
use Modules\PkgGapp\App\Requests\EPackageRequest;
use Modules\PkgGapp\Services\EDataFieldService;
use Modules\PkgGapp\Services\EMetadataDefinitionService;
use Modules\PkgGapp\Services\EModelService;
use Modules\PkgGapp\Services\EPackageService;
use Modules\PkgGapp\Services\ERelationshipService;

/**
 * Contrôleur de base généré par Gapp pour l'entité EPackage.
 *
 * @gapp-version V3
 */
class BaseEPackageController extends CrudController
{
    public const GAPP_GENERATION_MODE = 'full_crud';

    protected string $entitySlug = 'ePackage';
    protected string $viewPrefix = 'PkgGapp::ePackage';
    protected string $routePrefix = 'ePackages';
    protected string $bulkIdsKey = 'ePackage_ids';
    protected string $formRequestClass = EPackageRequest::class;
    protected string $singularTranslationKey = 'PkgGapp::ePackage.singular';
    protected string $pluralTranslationKey = 'PkgGapp::ePackage.plural';

    protected array $nullableFields = ['description'];
    protected array $defaultFormValues = [
        'name' => '',
        'description' => '',
    ];

    protected ?string $exportClass = EPackageExport::class;
    protected ?string $importClass = EPackageImport::class;

    protected EPackageService $ePackageService;
    protected EModelService $eModelService;
    protected ERelationshipService $eRelationshipService;
    protected EDataFieldService $eDataFieldService;
    protected EMetadataDefinitionService $eMetadataDefinitionService;

    /**
     * Initialise les services nécessaires à l'entité EPackage et à ses sélecteurs relationnels.
     */
    public function __construct(
        EPackageService $ePackageService,
        EModelService $eModelService,
        ERelationshipService $eRelationshipService,
        EDataFieldService $eDataFieldService,
        EMetadataDefinitionService $eMetadataDefinitionService
    ) {
        parent::__construct();
        $this->service = $ePackageService;
        $this->ePackageService = $ePackageService;
        $this->eModelService = $eModelService;
        $this->eRelationshipService = $eRelationshipService;
        $this->eDataFieldService = $eDataFieldService;
        $this->eMetadataDefinitionService = $eMetadataDefinitionService;
    }

    /**
     * Crée un(e) ePackage validé(e) par `EPackageRequest` via `CrudController::handleStore()`.
     */
    public function store(EPackageRequest $request)
    {
        return $this->handleStore($request->validated());
    }

    /**
     * Met à jour un(e) ePackage validé(e) par `EPackageRequest` via `CrudController::handleUpdate()`.
     */
    public function update(EPackageRequest $request, string $id)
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
            'ePackages' => $this->ePackageService->all(),
            'eModelPermissions' => $this->buildEntityPermissions('eModel'),
            'eModels' => $this->eModelService->all(),
            'eRelationships' => $this->eRelationshipService->all(),
            'eDataFieldPermissions' => $this->buildEntityPermissions('eDataField'),
            'eDataFields' => $this->eDataFieldService->all(),
            'eMetadataDefinitions' => $this->eMetadataDefinitionService->all(),
            'eMetadatumPermissions' => $this->buildEntityPermissions('eMetadatum'),
        ];
    }

    /**
     * Retourne le résumé des relations HasMany pour la modale Détail.
     *
     * @return array<string, mixed>
     */
    protected function showRelations($item): array
    {
        return $this->ePackageService->getRelationsSummary($item);
    }
}
