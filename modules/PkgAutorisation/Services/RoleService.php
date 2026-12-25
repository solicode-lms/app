<?php

namespace Modules\PkgAutorisation\Services;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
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
}
