<?php

namespace Modules\PkgAutorisation\Services;

use Modules\PkgAutorisation\Services\Base\BasePermissionService;
use Spatie\Permission\PermissionRegistrar;

/**
 * Service métier Permission — réservé aux personnalisations et règles du développeur.
 *
 * @gapp-version V3
 */
class PermissionService extends BasePermissionService
{
    protected array $index_with_relations = ['controller', 'features', 'roles'];

    public function initFieldsFilterable(): void
    {
        parent::initFieldsFilterable();
    }

    public function create(array|object $data)
    {
        $created = parent::create($data);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return $created;
    }

    public function update($idOrItem, array $data)
    {
        $updated = parent::update($idOrItem, $data);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return $updated;
    }
}
