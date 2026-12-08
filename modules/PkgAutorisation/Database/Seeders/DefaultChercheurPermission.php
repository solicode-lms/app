<?php

namespace Modules\PkgAutorisation\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\PkgAutorisation\Models\Permission;
use Modules\PkgAutorisation\Models\Role;

// php artisan db:seed --class="Modules\PkgAutorisation\Database\Seeders\DefaultChercheurPermission"
class DefaultChercheurPermission extends Seeder
{
    public static int $order = 1000;

    public function run(): void
    {
        $chercheurRole = Role::firstOrCreate(
            ['name' => Role::CHERCHEUR_ROLE, 'guard_name' => 'web'],
            ['reference' => Role::CHERCHEUR_ROLE]
        );

        $permissionsMap = [
            'sysColor' => 'Afficher',
            'profile' => 'Édition sans Ajouter',
            'anneeFormation' => 'Afficher',
            'filiere' => 'Afficher',
            'groupe' => 'Afficher',
            'projet' => 'Afficher',
            'notification' => 'Lecture',
            'widget' => 'Afficher',
            'widgetUtilisateur' => 'Édition sans Ajouter',
            'snapshotIndicateurRecherche' => 'Lecture',
        ];

        $featurePermissions = [
            'Afficher' => ['show', 'getData'],
            'Lecture' => ['index', 'show', 'getData'],
            'Édition sans Ajouter' => ['index', 'show', 'edit', 'update', 'dataCalcul', 'getData'],
        ];

        foreach ($permissionsMap as $model => $accessTypes) {
            $types = explode(',', $accessTypes);

            foreach ($types as $type) {
                $type = trim($type);
                $actions = $featurePermissions[$type] ?? [];

                foreach ($actions as $action) {
                    $permissionName = strtolower("$action-$model");
                    $permission = Permission::firstOrCreate(
                        ['name' => $permissionName, 'guard_name' => 'web'],
                        ['reference' => $permissionName]
                    );
                    if (!$chercheurRole->hasPermissionTo($permission)) {
                        $chercheurRole->givePermissionTo($permission);
                    }
                }
            }
        }

        $this->command->info('Permissions associées au rôle "chercheur" avec succès.');
    }
}
