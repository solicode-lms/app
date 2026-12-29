<?php

namespace Modules\Core\Services;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Facades\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Modules\Core\App\Exceptions\BlException;
use Modules\Core\Menus\MenuRegistry;
use Modules\Core\Models\MenuItem;
use Modules\Core\Models\SysModule;
use Modules\Core\Services\Base\BaseMenuItemService;
use Modules\PkgAutorisation\Models\Permission;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;

/**
 * Service métier de gestion des menus dynamiques par rôle (`menu_items`).
 *
 * @gapp-version V3
 */
class MenuItemService extends BaseMenuItemService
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

    protected array $fieldsSearchable = [
        'label',
        'route_name',
        'permission_name',
        'url_pattern',
        'reference',
    ];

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

    public function getFieldsEditable(): array
    {
        if (!Auth::check()) {
            return [];
        }

        return $this->model->getFillable();
    }

    public function serializeItem(Model $item): array
    {
        $data = parent::serializeItem($item);

        if (is_array($data['route_params'] ?? null)) {
            $data['route_params'] = $data['route_params'] === []
                ? ''
                : (json_encode($data['route_params'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '');
        } elseif (($data['route_params'] ?? null) === null) {
            $data['route_params'] = '';
        }

        return $data;
    }

    public function dataCalcul(array $data): array
    {
        if (empty($data['reference']) && !empty($data['label'])) {
            $rolePart = !empty($data['role_id']) ? (string) $data['role_id'] : '0';
            $data['reference'] = 'menu-custom-' . $rolePart . '-' . Str::slug((string) $data['label']);
        }

        return $data;
    }

    public function update($idOrItem, array $data)
    {
        $entity = is_object($idOrItem) ? $idOrItem : $this->find((int) $idOrItem);
        if (
            $entity
            && array_key_exists('parent_id', $data)
            && $data['parent_id'] !== null
            && $data['parent_id'] !== ''
            && (int) $data['parent_id'] === (int) $entity->getKey()
        ) {
            throw new BlException(__('Un élément de menu ne peut pas être son propre parent.'), 422);
        }

        if (
            !array_key_exists('is_custom', $data)
            && !empty(array_intersect(array_keys($data), ['label', 'ordre', 'is_active', 'parent_id', 'icon', 'route_name', 'permission_name', 'role_id']))
        ) {
            $data['is_custom'] = true;
        }

        $updated = parent::update($idOrItem, $data);
        if (
            $updated instanceof MenuItem
            && (bool) $updated->is_active
            && (
                (array_key_exists('is_active', $data) && (bool) $data['is_active'])
                || array_key_exists('parent_id', $data)
            )
        ) {
            $this->activateParentIfInactive($updated);
        }

        return $updated;
    }

    public function applyInlinePatch(Model $entity, array $changes, ?string $formRequestClass = null): Model
    {
        if (
            array_key_exists('parent_id', $changes)
            && $changes['parent_id'] !== null
            && $changes['parent_id'] !== ''
            && (int) $changes['parent_id'] === (int) $entity->getKey()
        ) {
            throw new BlException(__('Un élément de menu ne peut pas être son propre parent.'), 422);
        }

        $updated = parent::applyInlinePatch($entity, $changes, $formRequestClass);

        if (
            !array_key_exists('is_custom', $changes)
            && !empty(array_intersect(array_keys($changes), ['label', 'ordre', 'is_active', 'parent_id', 'icon', 'route_name', 'permission_name', 'role_id']))
            && !(bool) $updated->is_custom
        ) {
            $updated->forceFill(['is_custom' => true])->save();
        }

        if (
            $updated instanceof MenuItem
            && (bool) $updated->is_active
            && (
                array_key_exists('is_active', $changes)
                || array_key_exists('parent_id', $changes)
            )
        ) {
            $this->activateParentIfInactive($updated);
        }

        return $updated;
    }

    /**
     * Initialise ou synchronise les menus depuis `MenuRegistry` (pour tous les rôles ou un rôle ciblé).
     *
     * @return array{created: int, updated: int, deactivated: int, existing: int, total: int}
     */
    public function initializeMenus(?Role $onlyRole = null, bool $resetCustom = false): array
    {
        $this->ensureAdminMenuPermissions();
        $this->ensureApprenantModulePermission();
        $this->ensureGappMenuPermissions();

        $sysModulesBySlug = $this->loadSysModuleIdsBySlug();

        if ($onlyRole !== null) {
            if (MenuRegistry::hasExplicitDefinition($onlyRole->name)) {
                return $this->syncRoleFromCode($onlyRole, $resetCustom, $sysModulesBySlug);
            }

            $created = $this->generateForRole($onlyRole);

            return [
                'created' => $created,
                'updated' => 0,
                'deactivated' => 0,
                'existing' => 0,
                'total' => $created,
            ];
        }

        $rolesByName = Role::query()->get()->keyBy('name');
        $summary = ['created' => 0, 'updated' => 0, 'deactivated' => 0, 'existing' => 0, 'total' => 0];

        foreach (array_keys(MenuRegistry::all()) as $roleName) {
            /** @var Role|null $role */
            $role = $rolesByName->get($roleName);
            if (!$role) {
                continue;
            }

            $roleSummary = $this->syncRoleFromCode($role, $resetCustom, $sysModulesBySlug);
            foreach (['created', 'updated', 'deactivated', 'existing', 'total'] as $key) {
                $summary[$key] += $roleSummary[$key];
            }
        }

        return $summary;
    }

    /**
     * Synchronise les menus par défaut depuis `MenuRegistry` (pour tous les rôles ou un rôle ciblé)
     * sans écraser les lignes personnalisées (`is_custom = true`).
     *
     * @return array{created: int, updated: int, deactivated: int, existing: int, total: int}
     */
    public function syncFromCode(?Role $onlyRole = null, bool $resetCustom = false): array
    {
        return $this->initializeMenus($onlyRole, $resetCustom);
    }

    /**
     * Réinitialise un rôle défini dans `MenuRegistry` : réactive et restaure ses entrées par défaut
     * (`is_custom = false`) et désactive toute entrée absente de `MenuRegistry`.
     *
     * @return array{created: int, updated: int, deactivated: int, existing: int, total: int}
     *
     * @throws BlException
     */
    public function resetRoleFromCode(Role $role): array
    {
        if (!MenuRegistry::hasExplicitDefinition($role->name)) {
            throw new BlException(__('Ce rôle ne possède pas de menu par défaut dans MenuRegistry.'), 422);
        }

        return $this->syncRoleFromCode($role, true);
    }

    /**
     * Synchronise les entrées de `MenuRegistry` pour un rôle unique.
     *
     * @param array<string, int>|null $sysModulesBySlug
     * @return array{created: int, updated: int, deactivated: int, existing: int, total: int}
     */
    public function syncRoleFromCode(Role $role, bool $resetCustom = false, ?array $sysModulesBySlug = null): array
    {
        if ($role->name === Role::ADMIN_ROLE) {
            $this->ensureAdminMenuPermissions();
        } elseif ($role->name === Role::APPRENANT_ROLE) {
            $this->ensureApprenantModulePermission();
        } elseif ($role->name === Role::GAPP_ROLE) {
            $this->ensureGappMenuPermissions();
        }

        $entries = MenuRegistry::forRole($role->name);
        if ($entries === null) {
            return ['created' => 0, 'updated' => 0, 'deactivated' => 0, 'existing' => 0, 'total' => 0];
        }

        $sysModulesBySlug ??= $this->loadSysModuleIdsBySlug();

        $explicitCleanupRoles = [
            Role::APPRENANT_ROLE,
            Role::FORMATEUR_ROLE,
            Role::ADMIN_FORMATEUR_ROLE,
            Role::EVALUATEUR_ROLE,
            Role::SURVEILLANT_GENERAL_ROLE,
            Role::CHERCHEUR_ROLE,
            Role::GAPP_ROLE,
            Role::ADMIN_ROLE,
            'root',
        ];

        $existingItemsByRef = MenuItem::query()
            ->where('role_id', $role->id)
            ->get()
            ->keyBy('reference');

        $refToId = $existingItemsByRef
            ->map(static fn (MenuItem $item) => $item->id)
            ->all();

        $sortedEntries = collect($entries)->sortBy(
            static fn (array $entry) => empty($entry['parent_reference']) ? 0 : 1
        );

        $created = 0;
        $updated = 0;
        $deactivated = 0;
        $existing = 0;
        $registryRefs = [];

        foreach ($sortedEntries as $entry) {
            $reference = (string) $entry['reference'];
            $registryRefs[] = $reference;

            $parentRef = $entry['parent_reference'] ?? null;
            $parentId = $parentRef ? ($refToId[$parentRef] ?? null) : null;
            $moduleSlug = $entry['sys_module_slug'] ?? null;
            $sysModuleId = $moduleSlug ? ($sysModulesBySlug[$moduleSlug] ?? null) : null;

            $targetAttributes = [
                'parent_id' => $parentId !== null ? (int) $parentId : null,
                'sys_module_id' => $sysModuleId !== null ? (int) $sysModuleId : null,
                'label' => (string) $entry['label'],
                'icon' => $entry['icon'] ?: 'fas fa-circle',
                'route_name' => $entry['route_name'] ?? null,
                'route_params' => $entry['route_params'] ?? null,
                'url_pattern' => $entry['url_pattern'] ?? null,
                'permission_name' => $entry['permission_name'] ?? null,
                'ordre' => (int) ($entry['ordre'] ?? 100),
                'is_active' => (bool) ($entry['is_active'] ?? true),
            ];

            if ($resetCustom) {
                $targetAttributes['is_custom'] = false;
            }

            /** @var MenuItem|null $existingItem */
            $existingItem = $existingItemsByRef->get($reference);
            if ($existingItem) {
                if (!$resetCustom && (bool) $existingItem->is_custom) {
                    $existing++;
                    continue;
                }

                $needsCustomReset = $resetCustom && (bool) $existingItem->is_custom;
                if ($needsCustomReset || $this->hasMenuItemChanges($existingItem, $targetAttributes)) {
                    $existingItem->update($targetAttributes);
                    $updated++;
                } else {
                    $existing++;
                }
                continue;
            }

            $createdItem = MenuItem::create(array_merge($targetAttributes, [
                'role_id' => $role->id,
                'is_custom' => $resetCustom ? false : (bool) ($entry['is_custom'] ?? false),
                'reference' => $reference,
            ]));

            $refToId[$reference] = $createdItem->id;
            $existingItemsByRef->put($reference, $createdItem);
            $created++;
        }

        if ($resetCustom || in_array($role->name, $explicitCleanupRoles, true)) {
            $activeRegistryRoutes = $existingItemsByRef
                ->filter(static fn (MenuItem $item): bool => in_array((string) $item->reference, $registryRefs, true)
                    && (bool) $item->is_active
                    && !empty($item->route_name))
                ->map(static fn (MenuItem $item): string => strtolower((string) $item->route_name))
                ->unique()
                ->values()
                ->all();

            $autoChildPrefix = "menu:{$role->name}:";
            $autoGroupPrefix = "menu:{$role->name}:group:";
            $isFullAdminRole = in_array($role->name, [Role::ADMIN_ROLE, 'root'], true);

            $staleItems = $existingItemsByRef->filter(
                static function (MenuItem $item) use ($resetCustom, $registryRefs, $activeRegistryRoutes, $autoChildPrefix, $autoGroupPrefix, $isFullAdminRole, $role): bool {
                    if (!(bool) $item->is_active) {
                        return false;
                    }
                    $routeMissing = !empty($item->route_name) && !Route::has((string) $item->route_name);
                    if ($routeMissing) {
                        return true;
                    }
                    $ref = (string) $item->reference;
                    if (in_array($ref, $registryRefs, true)) {
                        return false;
                    }
                    // Nettoie tout doublon auto-découvert (même is_custom = true) partageant la même route qu'une entrée officielle active.
                    $isAutoDiscoveredChild = $item->parent_id !== null
                        && str_starts_with($ref, $autoChildPrefix)
                        && !str_starts_with($ref, $autoGroupPrefix)
                        && !empty($item->route_name)
                        && in_array(strtolower((string) $item->route_name), $activeRegistryRoutes, true);
                    if ($isAutoDiscoveredChild) {
                        return true;
                    }
                    // Pour root / admin, désactive aussi toute entrée auto-générée devenue exclue (non full_crud, PkgBlog ou doublon).
                    if (
                        $isFullAdminRole
                        && str_starts_with($ref, $autoChildPrefix)
                        && !str_starts_with($ref, $autoGroupPrefix)
                        && !empty($item->route_name)
                        && !MenuRegistry::isAllowedInFullAdminMenu((string) $item->route_name, $role->name)
                    ) {
                        return true;
                    }

                    return $resetCustom || !(bool) $item->is_custom;
                }
            );

            foreach ($staleItems as $staleItem) {
                $staleItem->update(['is_active' => false]);
                $staleItem->is_active = false;
                $deactivated++;
            }

            // Désactive aussi tout groupe parent auto-découvert devenu sans enfant actif (même si is_custom = true).
            $emptyAutoGroups = $existingItemsByRef->filter(
                static function (MenuItem $item) use ($registryRefs, $autoGroupPrefix, $existingItemsByRef): bool {
                    if (!(bool) $item->is_active || $item->parent_id !== null || !empty($item->route_name)) {
                        return false;
                    }
                    $ref = (string) $item->reference;
                    if (in_array($ref, $registryRefs, true) || !str_starts_with($ref, $autoGroupPrefix)) {
                        return false;
                    }

                    return !$existingItemsByRef->contains(
                        static fn (MenuItem $child): bool => (int) ($child->parent_id ?? 0) === (int) $item->id && (bool) $child->is_active
                    );
                }
            );

            foreach ($emptyAutoGroups as $emptyGroup) {
                $emptyGroup->update(['is_active' => false]);
                $emptyGroup->is_active = false;
                $deactivated++;
            }
        }

        return [
            'created' => $created,
            'updated' => $updated,
            'deactivated' => $deactivated,
            'existing' => $existing,
            'total' => $created + $updated + $deactivated + $existing,
        ];
    }

    /**
     * Génère automatiquement les `menu_items` manquants groupés par `SysModule`
     * à partir des permissions `index-*` d'un rôle.
     * Pour un rôle défini dans `MenuRegistry`, synchronise d'abord le catalogue officiel
     * puis ajoute les écrans découverts en plus avec `is_active = false` sans doublon de `route_name`.
     */
    public function generateForRole(Role $role): int
    {
        $hasExplicitDefinition = MenuRegistry::hasExplicitDefinition($role->name);
        if ($hasExplicitDefinition) {
            $this->syncRoleFromCode($role, false);
        }

        $role->load('permissions');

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
        $existingItems = MenuItem::query()
            ->where('role_id', $role->id)
            ->get(['id', 'reference', 'route_name', 'ordre']);

        $existingRefs = $existingItems->pluck('id', 'reference')->all();
        $existingRouteNames = $existingItems
            ->pluck('route_name')
            ->filter()
            ->mapWithKeys(static fn (string $route) => [strtolower($route) => true])
            ->all();

        $maxExistingOrdre = (int) ($existingItems->max('ordre') ?? 0);
        $groupOrdre = $maxExistingOrdre > 0 ? $maxExistingOrdre + 10 : 20;
        $newItemsActive = !$hasExplicitDefinition;
        $created = 0;

        foreach ($discovered as $moduleSlug => $routes) {
            $missingRoutes = array_values(array_filter(
                $routes,
                static function (array $routeEntry) use ($indexPermissions, $role, $existingRefs, $existingRouteNames): bool {
                    if (!$indexPermissions->has(strtolower((string) $routeEntry['permission_name']))) {
                        return false;
                    }

                    $routeName = (string) $routeEntry['route_name'];
                    $childRef = "menu:{$role->name}:" . Str::slug($routeName);

                    return !isset($existingRefs[$childRef])
                        && !isset($existingRouteNames[strtolower($routeName)]);
                }
            ));

            if (empty($missingRoutes)) {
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
                    'is_active' => $newItemsActive,
                    'is_custom' => false,
                    'reference' => $groupRef,
                ]);
                $existingRefs[$groupRef] = $groupItem->id;
                $created++;
            }

            $parentId = $existingRefs[$groupRef];
            $childOrdre = $groupOrdre + 1;

            foreach ($missingRoutes as $routeEntry) {
                $routeName = (string) $routeEntry['route_name'];
                $childRef = "menu:{$role->name}:" . Str::slug($routeName);

                $childItem = MenuItem::create([
                    'role_id' => $role->id,
                    'parent_id' => $parentId,
                    'sys_module_id' => $sysModule?->id,
                    'label' => $routeEntry['label'],
                    'icon' => $routeEntry['icon'] ?: 'fas fa-circle',
                    'route_name' => $routeName,
                    'route_params' => null,
                    'url_pattern' => $routeEntry['url_pattern'],
                    'permission_name' => $indexPermissions->get(strtolower((string) $routeEntry['permission_name'])),
                    'ordre' => $childOrdre++,
                    'is_active' => $newItemsActive,
                    'is_custom' => false,
                    'reference' => $childRef,
                ]);

                $existingRefs[$childRef] = $childItem->id;
                $existingRouteNames[strtolower($routeName)] = true;
                $created++;
            }

            $groupOrdre += 100;
        }

        return $created;
    }

    /**
     * Si un sous-menu devient actif alors que son parent existe et est inactif, active aussi le parent.
     */
    protected function activateParentIfInactive(MenuItem $item): void
    {
        if (!(bool) $item->is_active || $item->parent_id === null) {
            return;
        }

        $parent = MenuItem::query()->find((int) $item->parent_id);
        if ($parent && !(bool) $parent->is_active) {
            $parent->update([
                'is_active' => true,
                'is_custom' => true,
            ]);
        }
    }

    /**
     * @return array<string, int>
     */
    protected function loadSysModuleIdsBySlug(): array
    {
        return Schema::hasTable('sys_modules')
            ? SysModule::query()->pluck('id', 'slug')->all()
            : [];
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
            $rootRouteKeys = [];
            foreach ($rootItems as $rootCandidate) {
                if (!empty($rootCandidate->route_name) && $this->isItemAccessible($rootCandidate, $user, $activeRoleService)) {
                    $rootRouteKeys[$this->buildRouteDeduplicationKey($rootCandidate, $user)] = true;
                }
            }
            $autoChildPrefix = "menu:{$role->name}:";
            $autoGroupPrefix = "menu:{$role->name}:group:";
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
                        $childRef = (string) $child->reference;
                        $isAutoDiscoveredChild = str_starts_with($childRef, $autoChildPrefix)
                            && !str_starts_with($childRef, $autoGroupPrefix);
                        if (
                            $isAutoDiscoveredChild
                            && !empty($child->route_name)
                            && isset($rootRouteKeys[$this->buildRouteDeduplicationKey($child, $user)])
                        ) {
                            continue;
                        }
                        $formattedChildren[] = $this->formatItem($child, $user);
                    }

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

    /**
     * Retourne la liste à plat des écrans navigables (`route_name` non vide)
     * accessibles à `$user` selon `ActiveRoleService`.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getFlatAccessibleItemsForUser(User $user): array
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
        $flatItems = [];

        foreach ($roles as $role) {
            /** @var Collection<int, MenuItem> $roleItems */
            $roleItems = $itemsByRole->get($role->id, collect());
            if ($roleItems->isEmpty()) {
                continue;
            }

            $rootItems = $roleItems->whereNull('parent_id')->values();
            $childrenByParent = $roleItems->whereNotNull('parent_id')->groupBy('parent_id');
            $rootRouteKeys = [];
            foreach ($rootItems as $rootCandidate) {
                if (!empty($rootCandidate->route_name) && $this->isItemAccessible($rootCandidate, $user, $activeRoleService)) {
                    $rootRouteKeys[$this->buildRouteDeduplicationKey($rootCandidate, $user)] = true;
                }
            }
            $autoChildPrefix = "menu:{$role->name}:";
            $autoGroupPrefix = "menu:{$role->name}:group:";

            foreach ($rootItems as $rootItem) {
                if (!empty($rootItem->route_name) && $this->isItemAccessible($rootItem, $user, $activeRoleService)) {
                    $flatItems[] = $this->formatFlatItem($rootItem, $user);
                }

                /** @var Collection<int, MenuItem> $rawChildren */
                $rawChildren = $childrenByParent->get($rootItem->id, collect());
                foreach ($rawChildren as $child) {
                    if (!empty($child->route_name) && $this->isItemAccessible($child, $user, $activeRoleService)) {
                        $childRef = (string) $child->reference;
                        $isAutoDiscoveredChild = str_starts_with($childRef, $autoChildPrefix)
                            && !str_starts_with($childRef, $autoGroupPrefix);
                        if ($isAutoDiscoveredChild && isset($rootRouteKeys[$this->buildRouteDeduplicationKey($child, $user)])) {
                            continue;
                        }
                        $flatItems[] = $this->formatFlatItem($child, $user);
                    }
                }
            }
        }

        return $flatItems;
    }

    protected function buildRouteDeduplicationKey(MenuItem $item, User $user): string
    {
        $params = $this->resolveRouteParams($item->route_params ?? [], $user);
        ksort($params);

        return strtolower((string) $item->route_name) . '|' . (json_encode($params, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '');
    }

    /**
     * @return array<string, mixed>
     */
    protected function formatFlatItem(MenuItem $item, User $user): array
    {
        $formatted = $this->formatItem($item, $user);
        $formatted['route_name'] = (string) $item->route_name;
        $formatted['ordre'] = (int) $item->ordre;
        $formatted['url_pattern'] = $item->url_pattern;
        $formatted['role_id'] = (int) $item->role_id;

        return $formatted;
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

    protected function ensureApprenantModulePermission(): void
    {
        if (!Schema::hasTable('permissions') || !Schema::hasTable('roles')) {
            return;
        }

        $apprenantRole = Role::where('name', Role::APPRENANT_ROLE)->first();
        if (!$apprenantRole) {
            return;
        }

        $permission = Permission::firstOrCreate(
            ['name' => 'index-realisationModule', 'guard_name' => 'web'],
            ['reference' => 'index-realisationModule']
        );

        if (!$apprenantRole->hasPermissionTo($permission)) {
            $apprenantRole->givePermissionTo($permission);
        }
    }

    protected function ensureGappMenuPermissions(): void
    {
        if (!Schema::hasTable('permissions') || !Schema::hasTable('roles')) {
            return;
        }

        $gappRole = Role::where('name', Role::GAPP_ROLE)->first();
        if (!$gappRole) {
            return;
        }

        $actions = ['index', 'show', 'create', 'store', 'edit', 'update', 'destroy', 'dataCalcul', 'getData', 'patchInline', 'fieldMeta', 'bulkDelete', 'bulkUpdate'];
        foreach ([
            'catalogueDirective',
            'gappPackage',
            'gappEntity',
            'gappAttribute',
            'gappRelation',
            'gappAppliedDirective',
            'gappMixin',
            'ficheIaDirective',
        ] as $entity) {
            foreach ($actions as $action) {
                $permissionName = "{$action}-{$entity}";
                $permission = Permission::firstOrCreate(
                    ['name' => $permissionName, 'guard_name' => 'web'],
                    ['reference' => $permissionName]
                );
                if (!$gappRole->hasPermissionTo($permission)) {
                    $gappRole->givePermissionTo($permission);
                }
            }
        }
    }

    /**
     * @param array<string, mixed> $target
     */
    protected function hasMenuItemChanges(MenuItem $item, array $target): bool
    {
        $currentParentId = $item->parent_id !== null ? (int) $item->parent_id : null;
        $currentSysModuleId = $item->sys_module_id !== null ? (int) $item->sys_module_id : null;
        $currentRouteParams = is_array($item->route_params) ? $item->route_params : null;
        $targetRouteParams = is_array($target['route_params'] ?? null) ? $target['route_params'] : null;

        if ($currentRouteParams !== null) {
            ksort($currentRouteParams);
        }
        if ($targetRouteParams !== null) {
            ksort($targetRouteParams);
        }

        return $currentParentId !== $target['parent_id']
            || $currentSysModuleId !== $target['sys_module_id']
            || (string) $item->label !== (string) $target['label']
            || (string) $item->icon !== (string) $target['icon']
            || ($item->route_name ?? null) !== ($target['route_name'] ?? null)
            || $currentRouteParams !== $targetRouteParams
            || ($item->url_pattern ?? null) !== ($target['url_pattern'] ?? null)
            || ($item->permission_name ?? null) !== ($target['permission_name'] ?? null)
            || (int) $item->ordre !== (int) $target['ordre']
            || (bool) $item->is_active !== (bool) $target['is_active'];
    }

    public function isItemAccessible(MenuItem $item, User $user, ActiveRoleService $activeRoleService): bool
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
    public function formatItem(MenuItem $item, User $user): array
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

    public function resolveItemUrl(MenuItem $item, User $user): string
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
            } elseif ($value === '{auth_profile_id}') {
                $params[$key] = $user->profile?->id ?? $user->id;
            }
        }

        return $params;
    }

    public function matchesCurrentUrl(MenuItem $item): bool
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

    /**
     * Résout le fil d'Ariane de l'écran courant depuis les `MenuItem` actifs de l'utilisateur.
     *
     * @return array<int, array{label: string, url?: string}>|null
     */
    public function resolveCurrentBreadcrumb(?User $user = null): ?array
    {
        if (!$user || !$this->hasMenuItemsTable()) {
            return null;
        }

        $activeRoleService = app(ActiveRoleService::class);
        $activeRole = $activeRoleService->getActiveRole($user);

        $roles = $activeRole !== null
            ? $user->roles()->where('roles.name', $activeRole)->get()
            : $activeRoleService->getAvailableRoles($user);

        if ($roles->isEmpty()) {
            return null;
        }

        $items = MenuItem::query()
            ->with('parent')
            ->whereIn('role_id', $roles->pluck('id')->all())
            ->where('is_active', true)
            ->orderByRaw('CASE WHEN parent_id IS NOT NULL THEN 0 ELSE 1 END')
            ->orderBy('ordre')
            ->orderBy('id')
            ->get()
            ->filter(fn (MenuItem $item) => $this->isItemAccessible($item, $user, $activeRoleService) && $this->matchesCurrentUrl($item))
            ->values();

        if ($items->isEmpty()) {
            return null;
        }

        /** @var MenuItem $matched */
        $matched = $items->firstWhere('parent_id', '!=', null) ?? $items->first();

        if ($matched->parent) {
            return [
                [
                    'label' => (string) $matched->parent->label,
                    'url' => $this->resolveItemUrl($matched->parent, $user),
                ],
                [
                    'label' => (string) $matched->label,
                ],
            ];
        }

        return [
            [
                'label' => (string) $matched->label,
            ],
        ];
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
