<?php
// Gapp v3



namespace Modules\PkgGapp\Controllers\Base;

use Modules\Core\Controllers\Base\CrudController;
use Modules\PkgGapp\App\Exports\EModelExport;
use Modules\PkgGapp\App\Imports\EModelImport;
use Modules\PkgGapp\App\Requests\EModelRequest;
use Modules\PkgGapp\Services\EDataFieldService;
use Modules\PkgGapp\Services\EMetadataDefinitionService;
use Modules\PkgGapp\Services\EModelService;
use Modules\PkgGapp\Services\EPackageService;
use Modules\PkgGapp\Services\ERelationshipService;

/**
 * Contrôleur de base généré par Gapp pour l'entité EModel.
 *
 * @gapp-version V3
 */
class BaseEModelController extends CrudController
{
    public const GAPP_GENERATION_MODE = 'full_crud';

    protected string $entitySlug = 'eModel';
    protected string $viewPrefix = 'PkgGapp::eModel';
    protected string $routePrefix = 'eModels';
    protected string $bulkIdsKey = 'eModel_ids';
    protected string $formRequestClass = EModelRequest::class;
    protected string $singularTranslationKey = 'PkgGapp::eModel.singular';
    protected string $pluralTranslationKey = 'PkgGapp::eModel.plural';

    protected array $filterableFields = ['e_package_id'];
    protected array $nullableFields = ['description'];
    protected array $booleanFields = ['is_pivot_table'];
    protected array $defaultFormValues = [
        'name' => '',
        'table_name' => '',
        'is_pivot_table' => false,
        'description' => '',
        'e_package_id' => '',
    ];

    protected ?string $exportClass = EModelExport::class;
    protected ?string $importClass = EModelImport::class;

    protected EModelService $eModelService;
    protected EPackageService $ePackageService;
    protected ERelationshipService $eRelationshipService;
    protected EDataFieldService $eDataFieldService;
    protected EMetadataDefinitionService $eMetadataDefinitionService;

    /**
     * Initialise les services nécessaires à l'entité EModel et à ses sélecteurs relationnels.
     */
    public function __construct(
        EModelService $eModelService,
        EPackageService $ePackageService,
        ERelationshipService $eRelationshipService,
        EDataFieldService $eDataFieldService,
        EMetadataDefinitionService $eMetadataDefinitionService
    ) {
        parent::__construct();
        $this->service = $eModelService;
        $this->eModelService = $eModelService;
        $this->ePackageService = $ePackageService;
        $this->eRelationshipService = $eRelationshipService;
        $this->eDataFieldService = $eDataFieldService;
        $this->eMetadataDefinitionService = $eMetadataDefinitionService;
    }

    /**
     * Crée un(e) eModel validé(e) par `EModelRequest` via `CrudController::handleStore()`.
     */
    public function store(EModelRequest $request)
    {
        return $this->handleStore($request->validated());
    }

    /**
     * Met à jour un(e) eModel validé(e) par `EModelRequest` via `CrudController::handleUpdate()`.
     */
    public function update(EModelRequest $request, string $id)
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
        return $this->eModelService->getRelationsSummary($item);
    }
}
