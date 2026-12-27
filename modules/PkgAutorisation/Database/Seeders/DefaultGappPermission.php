<?php

namespace Modules\PkgAutorisation\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\PkgAutorisation\Models\Permission;
use Modules\PkgAutorisation\Models\Role;

// php artisan db:seed --class=Modules\PkgAutorisation\Database\Seeders\DefaultGappPermission
class DefaultGappPermission extends Seeder
{
    public static int $order = 1001;

    public function run(): void
    {
        $gappRole = Role::where('name', Role::GAPP_ROLE)->first();

        if (!$gappRole) {
            $this->command?->error('Rôle "Gapp" introuvable.');
            return;
        }

        $permissionsMap = [
            'profile' => 'Édition sans Ajouter',
            'catalogueDirective' => 'Édition',
            'gappEntity' => 'Édition',
            'widget' => 'Lecture',
            'widgetUtilisateur' => 'Édition',
        ];

        $featurePermissions = [
            'Afficher' => ['show', 'getData'],
            'Lecture' => ['index', 'show', 'getData'],
            'Édition sans Ajouter' => ['index', 'show', 'edit', 'update', 'dataCalcul', 'getData'],
            'Édition' => ['index', 'show', 'create', 'store', 'edit', 'update', 'destroy', 'dataCalcul', 'getData', 'patchInline', 'fieldMeta', 'bulkDelete', 'bulkUpdate'],
        ];

        foreach ($permissionsMap as $model => $accessTypes) {
            $types = explode(',', $accessTypes);

            foreach ($types as $type) {
                $type = trim($type);
                $actions = $featurePermissions[$type] ?? [];

                foreach ($actions as $action) {
                    $permissionName = "{$action}-{$model}";
                    $permission = Permission::firstOrCreate(
                        ['name' => $permissionName, 'guard_name' => 'web'],
                        ['reference' => $permissionName]
                    );
                    $gappRole->givePermissionTo($permission);
                }
            }
        }

        // Retirer les anciennes permissions des 6 CRUDs SQL Gapp supprimés
        $legacyModels = ['edatafield', 'emetadatadefinition', 'emetadatum', 'emodel', 'epackage', 'erelationship'];
        $gappRole->permissions()->get()->each(function (Permission $perm) use ($gappRole, $legacyModels): void {
            $lower = strtolower((string) $perm->name);
            foreach ($legacyModels as $legacy) {
                if (str_ends_with($lower, '-' . $legacy)) {
                    $gappRole->revokePermissionTo($perm);
                    break;
                }
            }
        });

        $this->command?->info('Permissions associées au rôle "gapp" avec succès.');
    }
}
