<?php
// Gapp v3



namespace Modules\PkgGapp\Controllers\Base;

use Modules\Core\Controllers\Base\CrudController;
use Modules\PkgGapp\App\Exports\EDataFieldExport;
use Modules\PkgGapp\App\Imports\EDataFieldImport;
use Modules\PkgGapp\App\Requests\EDataFieldRequest;
use Modules\PkgGapp\Services\EDataFieldService;
use Modules\PkgGapp\Services\EMetadataDefinitionService;
use Modules\PkgGapp\Services\EModelService;
use Modules\PkgGapp\Services\ERelationshipService;

/**
 * Contrôleur de base généré par Gapp pour l'entité EDataField.
 *
 * @gapp-version V3
 */
class BaseEDataFieldController extends CrudController
{
    public const GAPP_GENERATION_MODE = 'full_crud';

    protected string $entitySlug = 'eDataField';
    protected string $viewPrefix = 'PkgGapp::eDataField';
    protected string $routePrefix = 'eDataFields';
    protected string $bulkIdsKey = 'eDataField_ids';
    protected string $formRequestClass = EDataFieldRequest::class;
    protected string $singularTranslationKey = 'PkgGapp::eDataField.singular';
    protected string $pluralTranslationKey = 'PkgGapp::eDataField.plural';

    protected array $filterableFields = ['e_model_id', 'data_type', 'calculable', 'e_relationship_id'];
    protected array $nullableFields = ['default_value', 'e_relationship_id', 'calculable_sql', 'description'];
    protected array $booleanFields = ['db_primaryKey', 'db_nullable', 'db_unique', 'calculable'];
    protected array $defaultFormValues = [
        'name' => '',
        'e_model_id' => '',
        'data_type' => '',
        'default_value' => '',
        'column_name' => '',
        'e_relationship_id' => '',
        'field_order' => '',
        'db_primaryKey' => false,
        'db_nullable' => false,
        'db_unique' => false,
        'calculable' => false,
        'calculable_sql' => '',
        'description' => '',
    ];

    protected ?string $exportClass = EDataFieldExport::class;
    protected ?string $importClass = EDataFieldImport::class;

    protected EDataFieldService $eDataFieldService;
    protected EModelService $eModelService;
    protected ERelationshipService $eRelationshipService;
    protected EMetadataDefinitionService $eMetadataDefinitionService;

    /**
     * Initialise les services nécessaires à l'entité EDataField et à ses sélecteurs relationnels.
     */
    public function __construct(
        EDataFieldService $eDataFieldService,
        EModelService $eModelService,
        ERelationshipService $eRelationshipService,
        EMetadataDefinitionService $eMetadataDefinitionService
    ) {
        parent::__construct();
        $this->service = $eDataFieldService;
        $this->eDataFieldService = $eDataFieldService;
        $this->eModelService = $eModelService;
        $this->eRelationshipService = $eRelationshipService;
        $this->eMetadataDefinitionService = $eMetadataDefinitionService;
    }

    /**
     * Crée un(e) eDataField validé(e) par `EDataFieldRequest` via `CrudController::handleStore()`.
     */
    public function store(EDataFieldRequest $request)
    {
        return $this->handleStore($request->validated());
    }

    /**
     * Met à jour un(e) eDataField validé(e) par `EDataFieldRequest` via `CrudController::handleUpdate()`.
     */
    public function update(EDataFieldRequest $request, string $id)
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
            'eRelationships' => $this->eRelationshipService->all(),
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
        return $this->eDataFieldService->getRelationsSummary($item);
    }
}
