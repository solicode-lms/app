<?php
// Gapp v3



namespace Modules\PkgGapp\Controllers\Base;

use Modules\Core\Controllers\Base\CrudController;
use Modules\PkgGapp\App\Exports\ERelationshipExport;
use Modules\PkgGapp\App\Imports\ERelationshipImport;
use Modules\PkgGapp\App\Requests\ERelationshipRequest;
use Modules\PkgGapp\Services\EDataFieldService;
use Modules\PkgGapp\Services\EMetadataDefinitionService;
use Modules\PkgGapp\Services\EModelService;
use Modules\PkgGapp\Services\ERelationshipService;

/**
 * Contrôleur de base généré par Gapp pour l'entité ERelationship.
 *
 * @gapp-version V3
 */
class BaseERelationshipController extends CrudController
{
    public const GAPP_GENERATION_MODE = 'full_crud';

    protected string $entitySlug = 'eRelationship';
    protected string $viewPrefix = 'PkgGapp::eRelationship';
    protected string $routePrefix = 'eRelationships';
    protected string $bulkIdsKey = 'eRelationship_ids';
    protected string $formRequestClass = ERelationshipRequest::class;
    protected string $singularTranslationKey = 'PkgGapp::eRelationship.singular';
    protected string $pluralTranslationKey = 'PkgGapp::eRelationship.plural';

    protected array $filterableFields = ['type', 'source_e_model_id', 'target_e_model_id'];
    protected array $nullableFields = ['description', 'column_name', 'referenced_table', 'referenced_column', 'through', 'with_column', 'morph_name'];
    protected array $booleanFields = ['cascade_on_delete', 'is_cascade'];
    protected array $defaultFormValues = [
        'name' => '',
        'type' => '',
        'source_e_model_id' => '',
        'target_e_model_id' => '',
        'cascade_on_delete' => false,
        'is_cascade' => false,
        'description' => '',
        'column_name' => '',
        'referenced_table' => '',
        'referenced_column' => '',
        'through' => '',
        'with_column' => '',
        'morph_name' => '',
    ];

    protected ?string $exportClass = ERelationshipExport::class;
    protected ?string $importClass = ERelationshipImport::class;

    protected ERelationshipService $eRelationshipService;
    protected EModelService $eModelService;
    protected EDataFieldService $eDataFieldService;
    protected EMetadataDefinitionService $eMetadataDefinitionService;

    /**
     * Initialise les services nécessaires à l'entité ERelationship et à ses sélecteurs relationnels.
     */
    public function __construct(
        ERelationshipService $eRelationshipService,
        EModelService $eModelService,
        EDataFieldService $eDataFieldService,
        EMetadataDefinitionService $eMetadataDefinitionService
    ) {
        parent::__construct();
        $this->service = $eRelationshipService;
        $this->eRelationshipService = $eRelationshipService;
        $this->eModelService = $eModelService;
        $this->eDataFieldService = $eDataFieldService;
        $this->eMetadataDefinitionService = $eMetadataDefinitionService;
    }

    /**
     * Crée un(e) eRelationship validé(e) par `ERelationshipRequest` via `CrudController::handleStore()`.
     */
    public function store(ERelationshipRequest $request)
    {
        return $this->handleStore($request->validated());
    }

    /**
     * Met à jour un(e) eRelationship validé(e) par `ERelationshipRequest` via `CrudController::handleUpdate()`.
     */
    public function update(ERelationshipRequest $request, string $id)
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
            'sourceEModels' => $this->eModelService->all(),
            'targetEModels' => $this->eModelService->all(),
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
        return $this->eRelationshipService->getRelationsSummary($item);
    }
}
