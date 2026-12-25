<?php

namespace Modules\PkgAutorisation\Services;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Modules\Core\Models\SysModule;
use Modules\PkgAutorisation\Models\Permission;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Services\Base\BaseRoleService;
use Spatie\Permission\PermissionRegistrar;

/**
 * Service métier Role — réservé aux personnalisations et règles du développeur.
 *
 * @gapp-version V3
 */
class RoleService extends BaseRoleService
{
    /**
     * Cache local par requête de la table pivot `feature_permission` (`feature_id => [permission_id, ...]`).
     *
     * @var array<int, array<int, int>>|null
     */
    protected ?array $featurePermissionsMap = null;

    public function getFieldsEditable(): array
    {
        $fields = parent::getFieldsEditable();
        if (empty($fields)) {
            return [];
        }

        return array_values(array_unique(array_merge($fields, ['features'])));
    }

    public function serializeItem(Model $item): array
    {
        $data = parent::serializeItem($item);

        if ($item instanceof Role) {
            $data['features'] = $this->resolveFeatureIdsForRole($item);
        }

        return $data;
    }

    public function create(array|object $data)
    {
        $entity = parent::create($data);

        if ($entity instanceof Role) {
            $dataArray = is_array($data) ? $data : [];
            if (array_key_exists('features', $dataArray)) {
                $this->syncFeaturesPermissions($entity, is_array($dataArray['features']) ? $dataArray['features'] : []);
            }

            app(PermissionRegistrar::class)->forgetCachedPermissions();
            $entity->load(['permissions', 'widgets', 'users']);
        }

        return $entity;
    }

    public function update($idOrItem, array $data)
    {
        $updated = parent::update($idOrItem, $data);

        if ($updated instanceof Role) {
            if (array_key_exists('features', $data)) {
                $this->syncFeaturesPermissions($updated, is_array($data['features']) ? $data['features'] : []);
            }

            app(PermissionRegistrar::class)->forgetCachedPermissions();
            $updated->load(['permissions', 'widgets', 'users']);
        }

        return $updated;
    }

    /**
     * Synchronise les permissions Spatie d'un rôle depuis les identifiants de fonctionnalités sélectionnés.
     *
     * @param array<int, int|string> $featureIds
     */
    protected function syncFeaturesPermissions(Role $role, array $featureIds): void
    {
        $cleanFeatureIds = array_values(array_unique(array_filter(array_map('intval', $featureIds))));

        if (empty($cleanFeatureIds)) {
            $role->syncPermissions([]);
            return;
        }

        $permissionIds = DB::table('feature_permission')
            ->whereIn('feature_id', $cleanFeatureIds)
            ->pluck('permission_id')
            ->unique()
            ->values()
            ->all();

        $permissions = Permission::query()->whereIn('id', $permissionIds)->get();
        $role->syncPermissions($permissions);
    }

    /**
     * Calcule les IDs de fonctionnalités entièrement couvertes par les permissions du rôle.
     *
     * @return array<int, int>
     */
    protected function resolveFeatureIdsForRole(Role $role): array
    {
        $role->loadMissing('permissions');
        $rolePermissionIds = $role->permissions
            ->pluck('id')
            ->map(static fn ($id) => (int) $id)
            ->all();

        if (empty($rolePermissionIds)) {
            return [];
        }

        $rolePermissionSet = array_flip($rolePermissionIds);
        $selectedFeatures = [];

        foreach ($this->getFeaturePermissionsMap() as $featureId => $permissionIds) {
            if (empty($permissionIds)) {
                continue;
            }

            $allPresent = true;
            foreach ($permissionIds as $permissionId) {
                if (!isset($rolePermissionSet[$permissionId])) {
                    $allPresent = false;
                    break;
                }
            }

            if ($allPresent) {
                $selectedFeatures[] = (int) $featureId;
            }
        }

        return $selectedFeatures;
    }

    /**
     * @return array<int, array<int, int>>
     */
    protected function getFeaturePermissionsMap(): array
    {
        if ($this->featurePermissionsMap !== null) {
            return $this->featurePermissionsMap;
        }

        $rows = DB::table('feature_permission')->get(['feature_id', 'permission_id']);
        $grouped = [];

        foreach ($rows as $row) {
            $grouped[(int) $row->feature_id][] = (int) $row->permission_id;
        }

        $this->featurePermissionsMap = $grouped;

        return $this->featurePermissionsMap;
    }

    /**
     * Retourne le catalogue complet de la matrice Droits & Permissions par acteur :
     * rôles, arborescence SysModule -> FeatureDomain -> Feature -> Permissions,
     * et permissions sans fonctionnalité associée.
     *
     * @return array{
     *     roles: array<int, array<string, mixed>>,
     *     sys_modules: array<int, array<string, mixed>>,
     *     unassigned_permissions: array<int, array<string, mixed>>
     * }
     */
    public function getPermissionsMatrixCatalog(): array
    {
        $roles = Role::query()
            ->with(['permissions:id'])
            ->withCount('users')
            ->orderBy('name')
            ->get(['id', 'name', 'guard_name'])
            ->map(static fn (Role $role) => [
                'id' => (int) $role->id,
                'name' => (string) $role->name,
                'guard_name' => (string) $role->guard_name,
                'users_count' => (int) $role->users_count,
                'permission_ids' => $role->permissions
                    ->pluck('id')
                    ->map(static fn ($id) => (int) $id)
                    ->values()
                    ->all(),
            ])
            ->values()
            ->all();

        $sysModules = SysModule::query()
            ->with([
                'sysColor',
                'featureDomains' => static fn ($q) => $q->orderBy('name'),
                'featureDomains.features' => static fn ($q) => $q->orderBy('name'),
                'featureDomains.features.permissions' => static fn ($q) => $q->orderBy('name'),
            ])
            ->orderBy('ordre')
            ->orderBy('id')
            ->get()
            ->map(static function (SysModule $module): array {
                $domains = $module->featureDomains
                    ->map(static function ($domain): array {
                        $features = $domain->features
                            ->map(static function ($feature): array {
                                $permissions = $feature->permissions
                                    ->map(static fn (Permission $permission) => [
                                        'id' => (int) $permission->id,
                                        'name' => (string) $permission->name,
                                        'guard_name' => (string) $permission->guard_name,
                                    ])
                                    ->values()
                                    ->all();

                                return [
                                    'id' => (int) $feature->id,
                                    'name' => (string) $feature->name,
                                    'description' => (string) ($feature->description ?? ''),
                                    'permissions' => $permissions,
                                ];
                            })
                            ->filter(static fn (array $feature) => !empty($feature['permissions']))
                            ->values()
                            ->all();

                        return [
                            'id' => (int) $domain->id,
                            'name' => (string) $domain->name,
                            'features' => $features,
                        ];
                    })
                    ->filter(static fn (array $domain) => !empty($domain['features']))
                    ->values()
                    ->all();

                return [
                    'id' => (int) $module->id,
                    'name' => (string) $module->name,
                    'slug' => (string) $module->slug,
                    'color' => (string) ($module->sysColor?->hex ?? '#17a2b8'),
                    'domains' => $domains,
                ];
            })
            ->filter(static fn (array $module) => !empty($module['domains']))
            ->values()
            ->all();

        $unassignedPermissions = Permission::query()
            ->whereDoesntHave('features')
            ->orderBy('name')
            ->get(['id', 'name', 'guard_name'])
            ->map(static fn (Permission $permission) => [
                'id' => (int) $permission->id,
                'name' => (string) $permission->name,
                'guard_name' => (string) $permission->guard_name,
            ])
            ->values()
            ->all();

        return [
            'roles' => $roles,
            'sys_modules' => $sysModules,
            'unassigned_permissions' => $unassignedPermissions,
        ];
    }

    /**
     * Synchronise directement les permissions Spatie d'un rôle et purge le cache Spatie.
     *
     * @param array<int, int|string> $permissionIds
     */
    public function syncDirectPermissions(Role $role, array $permissionIds): Role
    {
        $cleanIds = array_values(array_unique(array_filter(array_map('intval', $permissionIds))));
        $permissions = empty($cleanIds)
            ? collect()
            : Permission::query()->whereIn('id', $cleanIds)->get();

        $role->syncPermissions($permissions);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return $role->load('permissions');
    }
}
