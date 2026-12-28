<?php
// Gapp v3



namespace Modules\PkgGapp\Controllers\Base;

use Modules\Core\Controllers\Base\CrudController;
use Modules\PkgGapp\App\Requests\GappAttributeRequest;
use Modules\PkgGapp\Services\GappAttributeService;
use Modules\PkgGapp\Services\GappEntityService;

/**
 * Contrôleur de base généré par Gapp pour l'entité GappAttribute.
 *
 * @gapp-version V3
 */
class BaseGappAttributeController extends CrudController
{
    public const GAPP_GENERATION_MODE = 'full_crud';

    protected string $entitySlug = 'gappAttribute';
    protected string $viewPrefix = 'PkgGapp::gappAttribute';
    protected string $routePrefix = 'gappAttributes';
    protected string $bulkIdsKey = 'gappAttribute_ids';
    protected string $formRequestClass = GappAttributeRequest::class;
    protected string $singularTranslationKey = 'PkgGapp::gappAttribute.singular';
    protected string $pluralTranslationKey = 'PkgGapp::gappAttribute.plural';

    protected array $filterableFields = ['gapp_entity_id', 'data_type', 'table_visible', 'calculable'];
    protected array $nullableFields = ['ordre', 'calculable_sql', 'description'];
    protected array $booleanFields = ['table_visible', 'in_form', 'sortable', 'filterable', 'required', 'db_nullable', 'calculable'];
    protected array $defaultFormValues = [
        'gapp_entity_id' => '',
        'ordre' => '',
        'name' => '',
        'data_type' => 'String',
        'table_visible' => false,
        'in_form' => true,
        'sortable' => false,
        'filterable' => false,
        'required' => false,
        'db_nullable' => true,
        'calculable' => false,
        'calculable_sql' => '',
        'description' => '',
    ];

    protected ?string $exportClass = null;
    protected ?string $importClass = null;

    protected GappAttributeService $gappAttributeService;
    protected GappEntityService $gappEntityService;

    /**
     * Initialise les services nécessaires à l'entité GappAttribute et à ses sélecteurs relationnels.
     */
    public function __construct(
        GappAttributeService $gappAttributeService,
        GappEntityService $gappEntityService
    ) {
        parent::__construct();
        $this->service = $gappAttributeService;
        $this->gappAttributeService = $gappAttributeService;
        $this->gappEntityService = $gappEntityService;
    }

    /**
     * Crée un(e) gappAttribute validé(e) par `GappAttributeRequest` via `CrudController::handleStore()`.
     */
    public function store(GappAttributeRequest $request)
    {
        return $this->handleStore($request->validated());
    }

    /**
     * Met à jour un(e) gappAttribute validé(e) par `GappAttributeRequest` via `CrudController::handleUpdate()`.
     */
    public function update(GappAttributeRequest $request, string $id)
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
            'gappEntities' => $this->gappEntityService->allForSelect(),
        ];
    }
}
