<?php
// Gapp v3



namespace Modules\PkgCreationProjet\Controllers\Base;

use Modules\Core\Controllers\Base\CrudController;
use Modules\PkgCreationProjet\App\Exports\ResourceExport;
use Modules\PkgCreationProjet\App\Imports\ResourceImport;
use Modules\PkgCreationProjet\App\Requests\ResourceRequest;
use Modules\PkgCreationProjet\Services\ProjetService;
use Modules\PkgCreationProjet\Services\ResourceService;

/**
 * Contrôleur de base généré par Gapp pour l'entité Resource.
 *
 * @gapp-version V3
 */
class BaseResourceController extends CrudController
{
    public const GAPP_GENERATION_MODE = 'full_crud';

    protected string $entitySlug = 'resource';
    protected string $viewPrefix = 'PkgCreationProjet::resource';
    protected string $routePrefix = 'resources';
    protected string $bulkIdsKey = 'resource_ids';
    protected string $formRequestClass = ResourceRequest::class;
    protected string $singularTranslationKey = 'PkgCreationProjet::resource.singular';
    protected string $pluralTranslationKey = 'PkgCreationProjet::resource.plural';

    protected array $filterableFields = ['projet_id'];
    protected array $nullableFields = ['description'];
    protected array $defaultFormValues = [
        'nom' => '',
        'lien' => '',
        'description' => '',
        'projet_id' => '',
    ];

    protected ?string $exportClass = ResourceExport::class;
    protected ?string $importClass = ResourceImport::class;

    protected ResourceService $resourceService;
    protected ProjetService $projetService;

    /**
     * Initialise les services nécessaires à l'entité Resource et à ses sélecteurs relationnels.
     */
    public function __construct(
        ResourceService $resourceService,
        ProjetService $projetService
    ) {
        parent::__construct();
        $this->service = $resourceService;
        $this->resourceService = $resourceService;
        $this->projetService = $projetService;
    }

    /**
     * Crée un(e) resource validé(e) par `ResourceRequest` via `CrudController::handleStore()`.
     */
    public function store(ResourceRequest $request)
    {
        return $this->handleStore($request->validated());
    }

    /**
     * Met à jour un(e) resource validé(e) par `ResourceRequest` via `CrudController::handleUpdate()`.
     */
    public function update(ResourceRequest $request, string $id)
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
            'projets' => $this->projetService->all(),
        ];
    }
}
