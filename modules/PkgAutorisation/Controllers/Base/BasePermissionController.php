<?php
// Gapp v3



namespace Modules\PkgAutorisation\Controllers\Base;

use Modules\Core\Controllers\Base\CrudController;
use Modules\Core\Services\FeatureService;
use Modules\Core\Services\SysControllerService;
use Modules\PkgAutorisation\App\Exports\PermissionExport;
use Modules\PkgAutorisation\App\Imports\PermissionImport;
use Modules\PkgAutorisation\App\Requests\PermissionRequest;
use Modules\PkgAutorisation\Services\PermissionService;
use Modules\PkgAutorisation\Services\RoleService;

/**
 * Contrôleur de base généré par Gapp pour l'entité Permission.
 *
 * @gapp-version V3
 */
class BasePermissionController extends CrudController
{
    public const GAPP_GENERATION_MODE = 'full_crud';

    protected string $entitySlug = 'permission';
    protected string $viewPrefix = 'PkgAutorisation::permission';
    protected string $routePrefix = 'permissions';
    protected string $bulkIdsKey = 'permission_ids';
    protected string $formRequestClass = PermissionRequest::class;
    protected string $singularTranslationKey = 'PkgAutorisation::permission.singular';
    protected string $pluralTranslationKey = 'PkgAutorisation::permission.plural';

    protected array $filterableFields = ['controller_id'];
    protected array $nullableFields = ['controller_id'];
    protected array $defaultFormValues = [
        'name' => '',
        'guard_name' => '',
        'controller_id' => '',
        'features' => [],
        'roles' => [],
    ];

    protected ?string $exportClass = PermissionExport::class;
    protected ?string $importClass = PermissionImport::class;

    protected PermissionService $permissionService;
    protected SysControllerService $sysControllerService;
    protected FeatureService $featureService;
    protected RoleService $roleService;

    /**
     * Initialise les services nécessaires à l'entité Permission et à ses sélecteurs relationnels.
     */
    public function __construct(
        PermissionService $permissionService,
        SysControllerService $sysControllerService,
        FeatureService $featureService,
        RoleService $roleService
    ) {
        parent::__construct();
        $this->service = $permissionService;
        $this->permissionService = $permissionService;
        $this->sysControllerService = $sysControllerService;
        $this->featureService = $featureService;
        $this->roleService = $roleService;
    }

    /**
     * Crée un(e) permission validé(e) par `PermissionRequest` via `CrudController::handleStore()`.
     */
    public function store(PermissionRequest $request)
    {
        return $this->handleStore($request->validated());
    }

    /**
     * Met à jour un(e) permission validé(e) par `PermissionRequest` via `CrudController::handleUpdate()`.
     */
    public function update(PermissionRequest $request, string $id)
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
            'controllers' => $this->sysControllerService->all(),
            'features' => $this->featureService->all(),
            'roles' => $this->roleService->all(),
        ];
    }
}
