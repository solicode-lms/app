<?php
// Gapp v3



namespace Modules\Core\Services\Base;

use Modules\Core\Models\MenuItem;
use Modules\Core\Models\SysModule;
use Modules\Core\Services\Base3Service;
use Modules\Core\Services\MenuItemService;
use Modules\Core\Services\SysModuleService;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Services\RoleService;

/**
 * Service de base généré par Gapp pour l'entité MenuItem.
 *
 * @gapp-version V3
 */
class BaseMenuItemService extends Base3Service
{
    /**
     * Colonnes recherchables et éditables par défaut pour MenuItem.
     *
     * @var array<int, string>
     */
    protected array $fieldsSearchable = [
        'parent_id',
        'ordre',
        'role_id',
        'label',
        'icon',
        'route_name',
        'permission_name',
        'is_active',
        'sys_module_id',
        'url_pattern',
        'route_params',
        'is_custom',
        'reference',
    ];

    protected array $index_with_relations = ['parent', 'role', 'sysModule.sysColor'];
    protected array $booleanFields = ['is_active', 'is_custom'];
    protected array $manyToOneMeta = ['parent' => 'label', 'role' => 'name', 'sysModule' => 'name'];
    protected string $labelAttribute = 'label';

    protected array $inlineEditableFields = [
        'parent_id',
        'ordre',
        'role_id',
        'label',
        'icon',
        'route_name',
        'permission_name',
        'is_active',
    ];

    protected array $inlineFieldTypes = [
        'parent_id' => 'select',
        'ordre' => 'number',
        'role_id' => 'select',
        'label' => 'string',
        'icon' => 'string',
        'route_name' => 'string',
        'permission_name' => 'string',
        'is_active' => 'boolean',
    ];

    /**
     * Constructeur de BaseMenuItemService (mode stateless sans ViewStateService).
     */
    public function __construct()
    {
        parent::__construct(new MenuItem());
        $this->title = __('Core::menuItem.plural');
    }

    /**
     * Initialise les définitions de filtres relationnels via FilterTrait (stateless V3).
     */
    public function initFieldsFilterable(): void
    {
        $this->fieldsFilterable = [];

        $menuItemService = new MenuItemService();
        $menuItemIds = $this->getAvailableFilterValues('parent_id');
        $menuItems = $menuItemService->getByIds($menuItemIds);

        $this->fieldsFilterable[] = $this->generateManyToOneFilter(
            __('Core::menuItem.plural'),
            'parent_id',
            MenuItem::class,
            'label',
            $menuItems
        );

        $roleService = new RoleService();
        $roleIds = $this->getAvailableFilterValues('role_id');
        $roles = $roleService->getByIds($roleIds);

        $this->fieldsFilterable[] = $this->generateManyToOneFilter(
            __('PkgAutorisation::role.plural'),
            'role_id',
            Role::class,
            'name',
            $roles
        );

        $this->fieldsFilterable[] = [
            'label' => ucfirst(__('Core::menuItem.is_active')),
            'field' => 'is_active',
            'type' => 'Boolean',
            'placeholder' => __('Tous statuts'),
            'options' => [
                ['id' => '1', 'label' => __('Oui')],
                ['id' => '0', 'label' => __('Non')],
            ],
        ];

        $sysModuleService = new SysModuleService();
        $sysModuleIds = $this->getAvailableFilterValues('sys_module_id');
        $sysModules = $sysModuleService->getByIds($sysModuleIds);

        $this->fieldsFilterable[] = $this->generateManyToOneFilter(
            __('Core::sysModule.plural'),
            'sys_module_id',
            SysModule::class,
            'name',
            $sysModules
        );
    }

    /**
     * Retourne un résumé sécurisé des relations HasMany pour la modale Détail V3.
     *
     * @return array<string, mixed>
     */
    public function getRelationsSummary(MenuItem $menuItem, int $limit = 10): array
    {
        $parentIdMenuItemsCount = $menuItem->parentIdMenuItems()->toBase()->count();
        $parentIdMenuItemsPreview = $menuItem->parentIdMenuItems()
            ->latest('id')
            ->take($limit)
            ->get(['id', 'parent_id', 'ordre', 'role_id', 'label', 'icon', 'route_name', 'permission_name', 'is_active', 'sys_module_id', 'url_pattern', 'route_params', 'is_custom', 'reference'])
            ->map(static fn ($menuItem) => [
                'id' => $menuItem->id,
                'ordre' => $menuItem->ordre,
                'label' => $menuItem->label,
                'icon' => $menuItem->icon,
                'route_name' => $menuItem->route_name,
                'permission_name' => $menuItem->permission_name,
                'url_pattern' => $menuItem->url_pattern,
                'route_params' => $menuItem->route_params,
                'reference' => $menuItem->reference,
                'is_active' => (bool) $menuItem->is_active,
                'is_custom' => (bool) $menuItem->is_custom,
            ])
            ->values()
            ->all();

        return [
            'parentIdMenuItems_count' => $parentIdMenuItemsCount,
            'parentIdMenuItems_preview' => $parentIdMenuItemsPreview,
        ];
    }
}
