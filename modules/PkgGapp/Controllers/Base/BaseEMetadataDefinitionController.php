<?php
// Gapp v3



namespace Modules\PkgGapp\Controllers\Base;

use Modules\Core\Controllers\Base\CrudController;
use Modules\PkgGapp\App\Exports\EMetadataDefinitionExport;
use Modules\PkgGapp\App\Imports\EMetadataDefinitionImport;
use Modules\PkgGapp\App\Requests\EMetadataDefinitionRequest;
use Modules\PkgGapp\Services\EDataFieldService;
use Modules\PkgGapp\Services\EMetadataDefinitionService;
use Modules\PkgGapp\Services\EModelService;

/**
 * Contrôleur de base généré par Gapp pour l'entité EMetadataDefinition.
 *
 * @gapp-version V3
 */
class BaseEMetadataDefinitionController extends CrudController
{
    public const GAPP_GENERATION_MODE = 'full_crud';

    protected string $entitySlug = 'eMetadataDefinition';
    protected string $viewPrefix = 'PkgGapp::eMetadataDefinition';
    protected string $routePrefix = 'eMetadataDefinitions';
    protected string $bulkIdsKey = 'eMetadataDefinition_ids';
    protected string $formRequestClass = EMetadataDefinitionRequest::class;
    protected string $singularTranslationKey = 'PkgGapp::eMetadataDefinition.singular';
    protected string $pluralTranslationKey = 'PkgGapp::eMetadataDefinition.plural';

    protected array $filterableFields = ['groupe'];
    protected array $nullableFields = ['description', 'default_value'];
    protected array $defaultFormValues = [
        'name' => '',
        'groupe' => '',
        'type' => '',
        'scope' => '',
        'description' => '',
        'default_value' => '',
    ];

    protected ?string $exportClass = EMetadataDefinitionExport::class;
    protected ?string $importClass = EMetadataDefinitionImport::class;

    protected EMetadataDefinitionService $eMetadataDefinitionService;
    protected EModelService $eModelService;
    protected EDataFieldService $eDataFieldService;

    /**
     * Initialise les services nécessaires à l'entité EMetadataDefinition et à ses sélecteurs relationnels.
     */
    public function __construct(
        EMetadataDefinitionService $eMetadataDefinitionService,
        EModelService $eModelService,
        EDataFieldService $eDataFieldService
    ) {
        parent::__construct();
        $this->service = $eMetadataDefinitionService;
        $this->eMetadataDefinitionService = $eMetadataDefinitionService;
        $this->eModelService = $eModelService;
        $this->eDataFieldService = $eDataFieldService;
    }

    /**
     * Crée un(e) eMetadataDefinition validé(e) par `EMetadataDefinitionRequest` via `CrudController::handleStore()`.
     */
    public function store(EMetadataDefinitionRequest $request)
    {
        return $this->handleStore($request->validated());
    }

    /**
     * Met à jour un(e) eMetadataDefinition validé(e) par `EMetadataDefinitionRequest` via `CrudController::handleUpdate()`.
     */
    public function update(EMetadataDefinitionRequest $request, string $id)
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
            'eModels' => $this->eModelService->all(),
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
        return $this->eMetadataDefinitionService->getRelationsSummary($item);
    }
}
