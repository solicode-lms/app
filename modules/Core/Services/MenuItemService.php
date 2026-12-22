<?php

namespace Modules\Core\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Facades\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Modules\Core\Menus\MenuRegistry;
use Modules\Core\Models\MenuItem;
use Modules\Core\Models\SysModule;
use Modules\PkgAutorisation\Models\Permission;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;

/**
 * Service métier de gestion des menus dynamiques par rôle (`menu_items`).
 */
class MenuItemService extends Base3Service
{
    public const ADMIN_PERMISSIONS = [
        'index-menuItem',
        'show-menuItem',
        'create-menuItem',
        'store-menuItem',
        'edit-menuItem',
        'update-menuItem',
        'destroy-menuItem',
    ];

    protected ?string $ordreGroupColumn = 'role_id';

    protected array $index_with_relations = ['role', 'parent', 'sysModule'];

    protected array $fieldsSearchable = [
        'label',
        'route_name',
        'permission_name',
        'url_pattern',
        'reference',
    ];

    protected array $booleanFields = ['is_active', 'is_custom'];

    protected array $manyToOneMeta = [
        'role' => 'name',
        'parent' => 'label',
        'sysModule' => 'name',
    ];

    protected array $inlineEditableFields = [
        'ordre',
        'label',
        'is_active',
    ];

    protected array $inlineFieldTypes = [
        'ordre' => 'number',
        'label' => 'string',
        'is_active' => 'boolean',
    ];

    public function __construct()
    {
        parent::__construct(new MenuItem());
        $this->title = __('Core::menuItem.plural');
    }

    public function createInstance(array $data = [])
    {
        $item = parent::createInstance($data);
        $item->icon ??= 'fas fa-circle';
        $item->ordre ??= 100;
        $item->is_active ??= true;
        $item->is_custom ??= true;

        return $item;
    }

    public function initFieldsFilterable(): void
    {
        $this->fieldsFilterable = [];

        $roleIds = $this->getAvailableFilterValues('role_id');
        $roles = !empty($roleIds)
            ? Role::query()->whereIn('id', $roleIds)->orderBy('name')->get()
            : Role::query()->orderBy('name')->get();

        $this->fieldsFilterable[] = $this->generateManyToOneFilter(
            __('PkgAutorisation::role.singular'),
            'role_id',
            Role::class,
            'name',
            $roles
        );

        $this->fieldsFilterable[] = [
            'label' => __('Core::menuItem.is_active'),
            'field' => 'is_active',
            'type' => 'Select',
            'placeholder' => __('Tous statuts'),
            'options' => [
                ['id' => '1', 'label' => __('Actifs')],
                ['id' => '0', 'label' => __('Inactifs')],
            ],
        ];

        $sysModuleIds = $this->getAvailableFilterValues('sys_module_id');
        $sysModules = !empty($sysModuleIds)
            ? SysModule::query()->whereIn('id', $sysModuleIds)->orderBy('ordre')->get()
            : SysModule::query()->orderBy('ordre')->get();

        $this->fieldsFilterable[] = $this->generateManyToOneFilter(
            __('Core::sysModule.singular'),
            'sys_module_id',
            SysModule::class,
            'name',
            $sysModules
        );
    }

    public function getIndexStats(): array
    {
        $stats = parent::getIndexStats();

        $baseQuery = $this->model->newQuery()->withoutGlobalScope('dynamicAttributes');
        $activeCount = (clone $baseQuery)->where('is_active', true)->count();
        $inactiveCount = (clone $baseQuery)->where('is_active', false)->count();
        $customCount = (clone $baseQuery)->where('is_custom', true)->count();

        $stats[] = [
            'icon' => 'fas fa-check-circle',
            'label' => __('Actifs'),
            'code' => 'active_yes',
            'value' => $activeCount,
            'filterField' => 'is_active',
            'filterValue' => '1',
        ];
        $stats[] = [
            'icon' => 'fas fa-eye-slash',
            'label' => __('Inactifs'),
            'code' => 'active_no',
            'value' => $inactiveCount,
            'filterField' => 'is_active',
            'filterValue' => '0',
        ];
        $stats[] = [
            'icon' => 'fas fa-wrench',
            'label' => __('Personnalisés'),
            'code' => 'custom_yes',
            'value' => $customCount,
        ];

        return $stats;
    }

    public function dataCalcul(array $data): array
    {
        if (empty($data['reference']) && !empty($data['label'])) {
            $rolePart = !empty($data['role_id']) ? (string) $data['role_id'] : '0';
            $data['reference'] = 'menu-custom-' . $rolePart . '-' . Str::slug((string) $data['label']);
        }

        return $data;
    }

    /**
     * Synchronise les menus par défaut depuis `MenuRegistry` sans écraser les lignes existantes,
     * et garantit les permissions d'administration `menuItem` pour `admin`.
     *
     * @return array{created: int, existing: int, total: int}
     */
    public function syncFromCode(): array
    {
        $this->ensureAdminMenuPermissions();

        $rolesByName = Role::query()->get()->keyBy('name');
        $sysModulesBySlug = Schema::hasTable('sys_modules')
            ? SysModule::query()->pluck('id', 'slug')->all()
            : [];

        $created = 0;
        $existing = 0;

        foreach (MenuRegistry::all() as $roleName => $entries) {
            /** @var Role|null $role */
            $role = $rolesByName->get($roleName);
            if (!$role) {
                continue;
            }

            $refToId = MenuItem::query()
                ->where('role_id', $role->id)
                ->pluck('id', 'reference')
                ->all();

            // Passe 1 : parents (et éléments racine), Passe 2 : enfants
            $sortedEntries = collect($entries)->sortBy(
                static fn (array $entry) => empty($entry['parent_reference']) ? 0 : 1
            );

            foreach ($sortedEntries as $entry) {
                $reference = (string) $entry['reference'];
                if (isset($refToId[$reference])) {
                    $existing++;
                    continue;
                }

                $parentRef = $entry['parent_reference'] ?? null;
                $parentId = $parentRef ? ($refToId[$parentRef] ?? null) : null;
                $moduleSlug = $entry['sys_module_slug'] ?? null;
                $sysModuleId = $moduleSlug ? ($sysModulesBySlug[$moduleSlug] ?? null) : null;

                $createdItem = MenuItem::create([
                    'role_id' => $role->id,
                    'parent_id' => $parentId,
                    'sys_module_id' => $sysModuleId,
                    'label' => $entry['label'],
                    'icon' => $entry['icon'] ?: 'fas fa-circle',
                    'route_name' => $entry['route_name'] ?? null,
                    'route_params' => $entry['route_params'] ?? null,
                    'url_pattern' => $entry['url_pattern'] ?? null,
                    'permission_name' => $entry['permission_name'] ?? null,
                    'ordre' => (int) ($entry['ordre'] ?? 100),
                    'is_active' => (bool) ($entry['is_active'] ?? true),
                    'is_custom' => (bool) ($entry['is_custom'] ?? false),
                    'reference' => $reference,
                ]);

                $refToId[$reference] = $createdItem->id;
                $created++;
            }
        }

        return [
            'created' => $created,
            'existing' => $existing,
            'total' => $created + $existing,
        ];
    }

    /**
     * Génère automatiquement les `menu_items` manquants groupés par `SysModule`
     * à partir des permissions `index-*` d'un rôle (ex: rôle personnalisé Admin).
     */
    public function generateForRole(Role $role): int
    {
        $role->loadMissing('permissions');

        $indexPermissions = $role->permissions
            ->pluck('name')
            ->filter(static fn (string $name) => str_starts_with(strtolower($name), 'index-'))
            ->mapWithKeys(static fn (string $name) => [strtolower($name) => $name]);

        if ($indexPermissions->isEmpty()) {
            return 0;
        }

        $sysModulesBySlug = Schema::hasTable('sys_modules')
            ? SysModule::query()->orderBy('ordre')->orderBy('id')->get()->keyBy('slug')
            : collect();

        $discovered = MenuRegistry::discoverModuleIndexEntries();
        $existingRefs = MenuItem::query()
            ->where('role_id', $role->id)
            ->pluck('id', 'reference')
            ->all();

        $created = 0;
        $groupOrdre = 20;

        foreach ($discovered as $moduleSlug => $routes) {
            $matchingRoutes = array_values(array_filter(
                $routes,
                static fn (array $routeEntry) => $indexPermissions->has(strtolower((string) $routeEntry['permission_name']))
            ));

            if (empty($matchingRoutes)) {
                continue;
            }

            /** @var SysModule|null $sysModule */
            $sysModule = $sysModulesBySlug->get($moduleSlug);
            $groupRef = "menu:{$role->name}:group:" . Str::slug($moduleSlug);

            if (!isset($existingRefs[$groupRef])) {
                $groupLabelKey = "{$moduleSlug}::{$moduleSlug}.name";
                $groupLabel = Lang::has($groupLabelKey)
                    ? (string) __($groupLabelKey)
                    : ($sysModule?->name ?: $moduleSlug);

                $groupIconKey = "{$moduleSlug}::{$moduleSlug}.icon";
                $groupIcon = Lang::has($groupIconKey) ? trim((string) __($groupIconKey)) : 'fas fa-folder';
                if ($groupIcon !== '' && str_starts_with($groupIcon, 'fa') && !str_contains($groupIcon, ' ')) {
                    $groupIcon = "fas {$groupIcon}";
                }

                $groupItem = MenuItem::create([
                    'role_id' => $role->id,
                    'parent_id' => null,
                    'sys_module_id' => $sysModule?->id,
                    'label' => $groupLabel,
                    'icon' => $groupIcon ?: 'fas fa-folder',
                    'route_name' => null,
                    'route_params' => null,
                    'url_pattern' => "admin/{$moduleSlug}*",
                    'permission_name' => null,
                    'ordre' => $groupOrdre,
                    'is_active' => true,
                    'is_custom' => false,
                    'reference' => $groupRef,
                ]);
                $existingRefs[$groupRef] = $groupItem->id;
                $created++;
            }

            $parentId = $existingRefs[$groupRef];
            $childOrdre = $groupOrdre + 1;

            foreach ($matchingRoutes as $routeEntry) {
                $childRef = "menu:{$role->name}:" . Str::slug((string) $routeEntry['route_name']);
                if (isset($existingRefs[$childRef])) {
                    $childOrdre++;
                    continue;
                }

                $childItem = MenuItem::create([
                    'role_id' => $role->id,
                    'parent_id' => $parentId,
                    'sys_module_id' => $sysModule?->id,
                    'label' => $routeEntry['label'],
                    'icon' => $routeEntry['icon'] ?: 'fas fa-circle',
                    'route_name' => $routeEntry['route_name'],
                    'route_params' => null,
                    'url_pattern' => $routeEntry['url_pattern'],
                    'permission_name' => $indexPermissions->get(strtolower((string) $routeEntry['permission_name'])),
                    'ordre' => $childOrdre++,
                    'is_active' => true,
                    'is_custom' => false,
                    'reference' => $childRef,
                ]);

                $existingRefs[$childRef] = $childItem->id;
                $created++;
            }

            $groupOrdre += 100;
        }

        return $created;
    }

    /**
     * Réordonne séquentiellement les éléments de menu suite à un glisser-déposer.
     *
     * @param array<int, int|string> $orderedIds
     */
    public function reorderByIds(array $orderedIds): void
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $orderedIds))));
        if (empty($ids)) {
            return;
        }

        DB::transaction(function () use ($ids): void {
            foreach ($ids as $index => $id) {
                MenuItem::query()->whereKey($id)->update(['ordre' => $index + 1]);
            }
        });
    }

    /**
     * Construit l'arbre de menu latéral pour `$user` selon `ActiveRoleService`.
     * Retourne `[]` si `menu_items` n'est pas migrée ou ne contient aucun élément actif.
     *
     * @return array<int, array{role_name: string, role_label: string, show_header: bool, items: array<int, array<string, mixed>>}>
     */
    public function getSidebarTreeForUser(User $user): array
    {
        if (!$this->hasMenuItemsTable()) {
            return [];
        }

        $activeRoleService = app(ActiveRoleService::class);
        $activeRole = $activeRoleService->getActiveRole($user);

        $roles = $activeRole !== null
            ? $user->roles()->where('roles.name', $activeRole)->get()
            : $activeRoleService->getAvailableRoles($user);

        if ($roles->isEmpty()) {
            return [];
        }

        $allItems = MenuItem::query()
            ->whereIn('role_id', $roles->pluck('id')->all())
            ->where('is_active', true)
            ->orderBy('ordre')
            ->orderBy('id')
            ->get();

        if ($allItems->isEmpty()) {
            return [];
        }

        $itemsByRole = $allItems->groupBy('role_id');
        $sections = [];

        foreach ($roles as $role) {
            /** @var Collection<int, MenuItem> $roleItems */
            $roleItems = $itemsByRole->get($role->id, collect());
            if ($roleItems->isEmpty()) {
                continue;
            }

            $rootItems = $roleItems->whereNull('parent_id')->values();
            $childrenByParent = $roleItems->whereNotNull('parent_id')->groupBy('parent_id');
            $builtItems = [];

            foreach ($rootItems as $rootItem) {
                /** @var Collection<int, MenuItem> $rawChildren */
                $rawChildren = $childrenByParent->get($rootItem->id, collect());

                if ($rawChildren->isNotEmpty()) {
                    $formattedChildren = [];
                    foreach ($rawChildren as $child) {
                        if (!$this->isItemAccessible($child, $user, $activeRoleService)) {
                            continue;
                        }
                        $formattedChildren[] = $this->formatItem($child, $user);
                    }

                    // Élagage : ne pas afficher un groupe parent dont tous les enfants sont inaccessibles
                    if (empty($formattedChildren)) {
                        continue;
                    }

                    $isOpen = collect($formattedChildren)->contains('is_active', true)
                        || $this->matchesCurrentUrl($rootItem);

                    $formattedRoot = $this->formatItem($rootItem, $user);
                    $formattedRoot['children'] = $formattedChildren;
                    $formattedRoot['is_open'] = $isOpen;
                    $builtItems[] = $formattedRoot;
                    continue;
                }

                // Élagage : un groupe sans route et sans enfant actif n'est pas affiché
                if (empty($rootItem->route_name)) {
                    continue;
                }

                if (!$this->isItemAccessible($rootItem, $user, $activeRoleService)) {
                    continue;
                }

                $formattedRoot = $this->formatItem($rootItem, $user);
                $formattedRoot['children'] = [];
                $formattedRoot['is_open'] = false;
                $builtItems[] = $formattedRoot;
            }

            if (!empty($builtItems)) {
                $sections[] = [
                    'role_name' => $role->name,
                    'role_label' => $activeRoleService->getRoleLabel($role->name),
                    'show_header' => false,
                    'items' => $builtItems,
                ];
            }
        }

        if (empty($sections)) {
            return [];
        }

        $showHeader = count($sections) >= 2;
        foreach ($sections as $idx => $section) {
            $sections[$idx]['show_header'] = $showHeader;
        }

        return $sections;
    }

    protected function ensureAdminMenuPermissions(): void
    {
        if (!Schema::hasTable('permissions') || !Schema::hasTable('roles')) {
            return;
        }

        $adminRole = Role::where('name', Role::ADMIN_ROLE)->first();

        foreach (self::ADMIN_PERMISSIONS as $permissionName) {
            $permission = Permission::firstOrCreate(
                ['name' => $permissionName, 'guard_name' => 'web'],
                ['reference' => $permissionName]
            );

            if ($adminRole && !$adminRole->hasPermissionTo($permission)) {
                $adminRole->givePermissionTo($permission);
            }
        }
    }

    protected function isItemAccessible(MenuItem $item, User $user, ActiveRoleService $activeRoleService): bool
    {
        if (!empty($item->route_name) && !Route::has((string) $item->route_name)) {
            return false;
        }

        if (!empty($item->permission_name)) {
            return $activeRoleService->uiCan($user, (string) $item->permission_name);
        }

        return true;
    }

    /**
     * @return array<string, mixed>
     */
    protected function formatItem(MenuItem $item, User $user): array
    {
        return [
            'id' => $item->id,
            'label' => $item->label,
            'icon' => $item->icon ?: 'fas fa-circle',
            'url' => $this->resolveItemUrl($item, $user),
            'is_active' => $this->matchesCurrentUrl($item),
            'is_open' => false,
            'children' => [],
        ];
    }

    protected function resolveItemUrl(MenuItem $item, User $user): string
    {
        if (empty($item->route_name) || !Route::has((string) $item->route_name)) {
            return '#';
        }

        $params = $this->resolveRouteParams($item->route_params ?? [], $user);

        return route((string) $item->route_name, $params);
    }

    /**
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     */
    protected function resolveRouteParams(array $params, User $user): array
    {
        foreach ($params as $key => $value) {
            if ($value === '{auth_id}') {
                $params[$key] = $user->id;
            }
        }

        return $params;
    }

    protected function matchesCurrentUrl(MenuItem $item): bool
    {
        if (!empty($item->url_pattern)) {
            foreach (explode(',', (string) $item->url_pattern) as $pattern) {
                $trimmed = trim($pattern);
                if ($trimmed !== '' && Request::is($trimmed)) {
                    return true;
                }
            }

            return false;
        }

        if (!empty($item->route_name)) {
            return request()->routeIs((string) $item->route_name);
        }

        return false;
    }

    protected function hasMenuItemsTable(): bool
    {
        try {
            return Schema::hasTable('menu_items');
        } catch (\Throwable) {
            return false;
        }
    }
}
