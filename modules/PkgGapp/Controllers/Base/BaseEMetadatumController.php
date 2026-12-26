<?php
// Gapp v3



namespace Modules\PkgGapp\Controllers\Base;

use Modules\Core\Controllers\Base\CrudController;
use Modules\PkgGapp\App\Exports\EMetadatumExport;
use Modules\PkgGapp\App\Imports\EMetadatumImport;
use Modules\PkgGapp\App\Requests\EMetadatumRequest;
use Modules\PkgGapp\Services\EDataFieldService;
use Modules\PkgGapp\Services\EMetadataDefinitionService;
use Modules\PkgGapp\Services\EMetadatumService;
use Modules\PkgGapp\Services\EModelService;

/**
 * Contrôleur de base généré par Gapp pour l'entité EMetadatum.
 *
 * @gapp-version V3
 */
class BaseEMetadatumController extends CrudController
{
    public const GAPP_GENERATION_MODE = 'full_crud';

    protected string $entitySlug = 'eMetadatum';
    protected string $viewPrefix = 'PkgGapp::eMetadatum';
    protected string $routePrefix = 'eMetadata';
    protected string $bulkIdsKey = 'eMetadatum_ids';
    protected string $formRequestClass = EMetadatumRequest::class;
    protected string $singularTranslationKey = 'PkgGapp::eMetadatum.singular';
    protected string $pluralTranslationKey = 'PkgGapp::eMetadatum.plural';

    protected array $filterableFields = ['e_model_id', 'e_data_field_id', 'e_metadata_definition_id'];
    protected array $nullableFields = ['value_string', 'value_integer', 'value_float', 'value_date', 'value_datetime', 'value_enum', 'value_json', 'value_text', 'e_model_id', 'e_data_field_id'];
    protected array $booleanFields = ['value_boolean'];
    protected array $defaultFormValues = [
        'value_boolean' => false,
        'value_string' => '',
        'value_integer' => '',
        'value_float' => '',
        'value_date' => '',
        'value_datetime' => '',
        'value_enum' => '',
        'value_json' => '',
        'value_text' => '',
        'e_model_id' => '',
        'e_data_field_id' => '',
        'e_metadata_definition_id' => '',
    ];

    protected ?string $exportClass = EMetadatumExport::class;
    protected ?string $importClass = EMetadatumImport::class;

    protected EMetadatumService $eMetadatumService;
    protected EModelService $eModelService;
    protected EDataFieldService $eDataFieldService;
    protected EMetadataDefinitionService $eMetadataDefinitionService;

    /**
     * Initialise les services nécessaires à l'entité EMetadatum et à ses sélecteurs relationnels.
     */
    public function __construct(
        EMetadatumService $eMetadatumService,
        EModelService $eModelService,
        EDataFieldService $eDataFieldService,
        EMetadataDefinitionService $eMetadataDefinitionService
    ) {
        parent::__construct();
        $this->service = $eMetadatumService;
        $this->eMetadatumService = $eMetadatumService;
        $this->eModelService = $eModelService;
        $this->eDataFieldService = $eDataFieldService;
        $this->eMetadataDefinitionService = $eMetadataDefinitionService;
    }

    /**
     * Crée un(e) eMetadatum validé(e) par `EMetadatumRequest` via `CrudController::handleStore()`.
     */
    public function store(EMetadatumRequest $request)
    {
        return $this->handleStore($request->validated());
    }

    /**
     * Met à jour un(e) eMetadatum validé(e) par `EMetadatumRequest` via `CrudController::handleUpdate()`.
     */
    public function update(EMetadatumRequest $request, string $id)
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
        ];
    }
}
