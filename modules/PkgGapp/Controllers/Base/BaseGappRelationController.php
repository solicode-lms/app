<?php
// Gapp v3



namespace Modules\PkgGapp\Controllers\Base;

use Modules\Core\Controllers\Base\CrudController;
use Modules\PkgGapp\App\Requests\GappRelationRequest;
use Modules\PkgGapp\Services\GappEntityService;
use Modules\PkgGapp\Services\GappRelationService;

/**
 * Contrôleur de base généré par Gapp pour l'entité GappRelation.
 *
 * @gapp-version V3
 */
class BaseGappRelationController extends CrudController
{
    public const GAPP_GENERATION_MODE = 'full_crud';

    protected string $entitySlug = 'gappRelation';
    protected string $viewPrefix = 'PkgGapp::gappRelation';
    protected string $routePrefix = 'gappRelations';
    protected string $bulkIdsKey = 'gappRelation_ids';
    protected string $formRequestClass = GappRelationRequest::class;
    protected string $singularTranslationKey = 'PkgGapp::gappRelation.singular';
    protected string $pluralTranslationKey = 'PkgGapp::gappRelation.plural';

    protected array $filterableFields = ['gapp_entity_id', 'type', 'display'];
    protected array $nullableFields = ['column_name', 'through', 'display'];
    protected array $defaultFormValues = [
        'gapp_entity_id' => '',
        'key' => '',
        'type' => '',
        'target' => '',
        'column_name' => '',
        'through' => '',
        'display' => '',
    ];

    protected ?string $exportClass = null;
    protected ?string $importClass = null;

    protected GappRelationService $gappRelationService;
    protected GappEntityService $gappEntityService;

    /**
     * Initialise les services nécessaires à l'entité GappRelation et à ses sélecteurs relationnels.
     */
    public function __construct(
        GappRelationService $gappRelationService,
        GappEntityService $gappEntityService
    ) {
        parent::__construct();
        $this->service = $gappRelationService;
        $this->gappRelationService = $gappRelationService;
        $this->gappEntityService = $gappEntityService;
    }

    /**
     * Crée un(e) gappRelation validé(e) par `GappRelationRequest` via `CrudController::handleStore()`.
     */
    public function store(GappRelationRequest $request)
    {
        return $this->handleStore($request->validated());
    }

    /**
     * Met à jour un(e) gappRelation validé(e) par `GappRelationRequest` via `CrudController::handleUpdate()`.
     */
    public function update(GappRelationRequest $request, string $id)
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
