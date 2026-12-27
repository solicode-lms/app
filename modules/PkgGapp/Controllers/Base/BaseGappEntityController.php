<?php
// Gapp v3



namespace Modules\PkgGapp\Controllers\Base;

use Modules\Core\Controllers\Base\CrudController;
use Modules\PkgGapp\App\Requests\GappEntityRequest;
use Modules\PkgGapp\Services\GappEntityService;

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

    protected array $filterableFields = ['package_name', 'generation', 'storage_driver'];
    protected array $nullableFields = ['table_name', 'icon'];
    protected array $defaultFormValues = [
        'name' => '',
        'package_name' => '',
        'table_name' => '',
        'generation' => '',
        'storage_driver' => '',
        'icon' => '',
    ];

    protected ?string $exportClass = null;
    protected ?string $importClass = null;

    protected GappEntityService $gappEntityService;

    /**
     * Initialise les services nécessaires à l'entité GappEntity et à ses sélecteurs relationnels.
     */
    public function __construct(
        GappEntityService $gappEntityService
    ) {
        parent::__construct();
        $this->service = $gappEntityService;
        $this->gappEntityService = $gappEntityService;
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
}
