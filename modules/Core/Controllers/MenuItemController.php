<?php

namespace Modules\Core\Controllers;

use Illuminate\Http\Request;
use Modules\Core\App\Requests\MenuItemRequest;
use Modules\Core\Controllers\Base\CrudController;
use Modules\Core\Models\MenuItem;
use Modules\Core\Models\SysModule;
use Modules\Core\Services\MenuItemService;
use Modules\PkgAutorisation\Models\Role;

class MenuItemController extends CrudController
{
    protected string $entitySlug = 'menuItem';
    protected string $viewPrefix = 'Core::menuItem';
    protected string $routePrefix = 'menuItems';
    protected string $bulkIdsKey = 'menuItem_ids';
    protected string $formRequestClass = MenuItemRequest::class;
    protected string $singularTranslationKey = 'Core::menuItem.singular';
    protected string $pluralTranslationKey = 'Core::menuItem.plural';

    protected array $filterableFields = ['role_id', 'is_active', 'sys_module_id'];
    protected array $nullableFields = [
        'parent_id',
        'sys_module_id',
        'route_name',
        'route_params',
        'url_pattern',
        'permission_name',
        'ordre',
        'reference',
    ];
    protected array $booleanFields = ['is_active', 'is_custom'];
    protected array $defaultFormValues = [
        'role_id' => '',
        'parent_id' => '',
        'sys_module_id' => '',
        'label' => '',
        'icon' => 'fas fa-circle',
        'route_name' => '',
        'route_params' => null,
        'url_pattern' => '',
        'permission_name' => '',
        'ordre' => 100,
        'is_active' => true,
        'is_custom' => true,
    ];

    protected MenuItemService $menuItemService;

    public function __construct(MenuItemService $menuItemService)
    {
        parent::__construct();
        $this->service = $menuItemService;
        $this->menuItemService = $menuItemService;
    }

    public function store(MenuItemRequest $request)
    {
        return $this->handleStore($request->validated());
    }

    public function update(MenuItemRequest $request, string $id)
    {
        return $this->handleUpdate($request->validated(), $id);
    }

    /**
     * Synchronise les entrées manquantes depuis `MenuRegistry` sans écraser les choix Admin.
     *
     * @DynamicPermissionIgnore
     */
    public function syncFromCode(Request $request)
    {
        $this->authorizeAction('create');
        $summary = $this->menuItemService->syncFromCode();

        return response()->json([
            'success' => true,
            'message' => __('Synchronisation terminée : :created ajouté(s), :updated mis à jour, :deactivated désactivé(s), :existing inchangé(s).', [
                'created' => $summary['created'],
                'updated' => $summary['updated'],
                'deactivated' => $summary['deactivated'],
                'existing' => $summary['existing'],
            ]),
            'summary' => $summary,
        ]);
    }

    /**
     * Génère automatiquement les menus manquants pour un rôle donné depuis ses permissions `index-*`.
     *
     * @DynamicPermissionIgnore
     */
    public function generateForRole(Request $request)
    {
        $this->authorizeAction('create');

        $validated = $request->validate([
            'role_id' => 'required|integer|exists:roles,id',
        ]);

        /** @var Role $role */
        $role = Role::findOrFail((int) $validated['role_id']);
        $created = $this->menuItemService->generateForRole($role);

        return response()->json([
            'success' => true,
            'message' => __('Génération pour :role terminée : :created entrée(s) créée(s).', [
                'role' => $role->name,
                'created' => $created,
            ]),
            'created' => $created,
        ]);
    }

    /**
     * Persiste le nouvel ordre suite au glisser-déposer dans `dataGrid`.
     *
     * @DynamicPermissionIgnore
     */
    public function reorder(Request $request)
    {
        $this->authorizeAction('update');

        $validated = $request->validate([
            'ordered_keys' => 'required|array|min:1',
            'ordered_keys.*' => 'integer|exists:menu_items,id',
        ]);

        $this->menuItemService->reorderByIds($validated['ordered_keys']);

        return response()->json([
            'success' => true,
            'message' => __('Ordre des menus mis à jour.'),
        ]);
    }

    protected function indexViewData(): array
    {
        return [
            'roles' => Role::query()->orderBy('name')->get(),
            'parents' => MenuItem::query()->with('role:id,name')->whereNull('parent_id')->orderBy('role_id')->orderBy('ordre')->get(),
            'sysModules' => SysModule::query()->orderBy('ordre')->get(),
        ];
    }
}
