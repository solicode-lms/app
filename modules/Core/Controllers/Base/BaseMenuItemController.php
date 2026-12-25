<?php
// Gapp v3



namespace Modules\Core\Controllers\Base;

use Modules\Core\App\Exports\MenuItemExport;
use Modules\Core\App\Imports\MenuItemImport;
use Modules\Core\App\Requests\MenuItemRequest;
use Modules\Core\Controllers\Base\CrudController;
use Modules\Core\Models\SysModule;
use Modules\Core\Services\MenuItemService;
use Modules\Core\Services\SysModuleService;
use Modules\PkgAutorisation\Services\RoleService;

/**
 * Contrôleur de base généré par Gapp pour l'entité MenuItem.
 *
 * @gapp-version V3
 */
class BaseMenuItemController extends CrudController
{
    public const GAPP_GENERATION_MODE = 'full_crud';

    protected string $entitySlug = 'menuItem';
    protected string $viewPrefix = 'Core::menuItem';
    protected string $routePrefix = 'menuItems';
    protected string $bulkIdsKey = 'menuItem_ids';
    protected string $formRequestClass = MenuItemRequest::class;
    protected string $singularTranslationKey = 'Core::menuItem.singular';
    protected string $pluralTranslationKey = 'Core::menuItem.plural';

    protected array $filterableFields = ['parent_id', 'is_active', 'sys_module_id', 'role_id'];
    protected array $nullableFields = ['parent_id', 'route_name', 'permission_name', 'sys_module_id', 'url_pattern', 'route_params'];
    protected array $booleanFields = ['is_active', 'is_custom'];
    protected array $defaultFormValues = [
        'parent_id' => '',
        'ordre' => '',
        'role_id' => '',
        'label' => '',
        'icon' => '',
        'route_name' => '',
        'permission_name' => '',
        'is_active' => false,
        'sys_module_id' => '',
        'url_pattern' => '',
        'route_params' => '',
        'is_custom' => false,
    ];

    protected ?string $exportClass = MenuItemExport::class;
    protected ?string $importClass = MenuItemImport::class;

    protected MenuItemService $menuItemService;
    protected RoleService $roleService;
    protected SysModuleService $sysModuleService;

    /**
     * Initialise les services nécessaires à l'entité MenuItem et à ses sélecteurs relationnels.
     */
    public function __construct(
        MenuItemService $menuItemService,
        RoleService $roleService,
        SysModuleService $sysModuleService
    ) {
        parent::__construct();
        $this->service = $menuItemService;
        $this->menuItemService = $menuItemService;
        $this->roleService = $roleService;
        $this->sysModuleService = $sysModuleService;
    }

    /**
     * Crée un(e) menuItem validé(e) par `MenuItemRequest` via `CrudController::handleStore()`.
     */
    public function store(MenuItemRequest $request)
    {
        return $this->handleStore($request->validated());
    }

    /**
     * Met à jour un(e) menuItem validé(e) par `MenuItemRequest` via `CrudController::handleUpdate()`.
     */
    public function update(MenuItemRequest $request, string $id)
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
            'parents' => $this->menuItemService->all(),
            'roles' => $this->roleService->all(),
            'sysModules' => SysModule::with('sysColor')->orderBy('ordre')->get(),
            'menuItemPermissions' => $this->buildEntityPermissions('menuItem'),
        ];
    }

    /**
     * Retourne le résumé des relations HasMany pour la modale Détail.
     *
     * @return array<string, mixed>
     */
    protected function showRelations($item): array
    {
        return $this->menuItemService->getRelationsSummary($item);
    }
}
