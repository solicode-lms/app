<?php
// Gapp v3



namespace Modules\PkgAutorisation\Controllers\Base;

use Modules\Core\Controllers\Base\CrudController;
use Modules\Core\Models\SysModule;
use Modules\Core\Services\MenuItemService;
use Modules\PkgAutorisation\App\Exports\RoleExport;
use Modules\PkgAutorisation\App\Imports\RoleImport;
use Modules\PkgAutorisation\App\Requests\RoleRequest;
use Modules\PkgAutorisation\Services\PermissionService;
use Modules\PkgAutorisation\Services\RoleService;
use Modules\PkgAutorisation\Services\UserService;
use Modules\PkgWidgets\Models\Widget;
use Modules\PkgWidgets\Services\WidgetService;

/**
 * Contrôleur de base généré par Gapp pour l'entité Role.
 *
 * @gapp-version V3
 */
class BaseRoleController extends CrudController
{
    public const GAPP_GENERATION_MODE = 'full_crud';

    protected string $entitySlug = 'role';
    protected string $viewPrefix = 'PkgAutorisation::role';
    protected string $routePrefix = 'roles';
    protected string $bulkIdsKey = 'role_ids';
    protected string $formRequestClass = RoleRequest::class;
    protected string $singularTranslationKey = 'PkgAutorisation::role.singular';
    protected string $pluralTranslationKey = 'PkgAutorisation::role.plural';

    protected array $defaultFormValues = [
        'name' => '',
        'guard_name' => '',
        'permissions' => [],
        'widgets' => [],
        'users' => [],
    ];

    protected ?string $exportClass = RoleExport::class;
    protected ?string $importClass = RoleImport::class;

    protected RoleService $roleService;
    protected PermissionService $permissionService;
    protected WidgetService $widgetService;
    protected UserService $userService;
    protected MenuItemService $menuItemService;

    /**
     * Initialise les services nécessaires à l'entité Role et à ses sélecteurs relationnels.
     */
    public function __construct(
        RoleService $roleService,
        PermissionService $permissionService,
        WidgetService $widgetService,
        UserService $userService,
        MenuItemService $menuItemService
    ) {
        parent::__construct();
        $this->service = $roleService;
        $this->roleService = $roleService;
        $this->permissionService = $permissionService;
        $this->widgetService = $widgetService;
        $this->userService = $userService;
        $this->menuItemService = $menuItemService;
    }

    /**
     * Crée un(e) role validé(e) par `RoleRequest` via `CrudController::handleStore()`.
     */
    public function store(RoleRequest $request)
    {
        return $this->handleStore($request->validated());
    }

    /**
     * Met à jour un(e) role validé(e) par `RoleRequest` via `CrudController::handleUpdate()`.
     */
    public function update(RoleRequest $request, string $id)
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
            'permissions' => $this->permissionService->allForSelect(),
            'widgets' => Widget::with('sysColor')->orderBy('ordre')->get(),
            'users' => $this->userService->allForSelect(),
            'parents' => $this->menuItemService->allForSelect(),
            'sysModules' => SysModule::with('sysColor')->orderBy('ordre')->get(),
            'menuItemPermissions' => $this->buildEntityPermissions('menuItem'),
            'roles' => $this->roleService->allForSelect(),
        ];
    }

    /**
     * Retourne le résumé des relations HasMany pour la modale Détail.
     *
     * @return array<string, mixed>
     */
    protected function showRelations($item): array
    {
        return $this->roleService->getRelationsSummary($item);
    }
}
