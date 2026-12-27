<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;
use Modules\PkgAutorisation\Models\Permission;
use Modules\PkgAutorisation\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    /**
     * Attribue les permissions manquantes sur `tacheAffectation` aux rôles
     * `formateur`, `admin` et `admin-formateur`, et corrige la lecture
     * `realisationTache` sur `admin-formateur`.
     */
    public function up(): void
    {
        if (!Schema::hasTable('roles') || !Schema::hasTable('permissions')) {
            return;
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $grantsByRole = [
            Role::FORMATEUR_ROLE => [
                'index-tacheAffectation',
                'show-tacheAffectation',
                'edit-tacheAffectation',
                'update-tacheAffectation',
                'dataCalcul-tacheAffectation',
                'getData-tacheAffectation',
            ],
            Role::ADMIN_ROLE => [
                'index-tacheAffectation',
                'show-tacheAffectation',
                'getData-tacheAffectation',
            ],
            Role::ADMIN_FORMATEUR_ROLE => [
                'index-tacheAffectation',
                'show-tacheAffectation',
                'getData-tacheAffectation',
                'index-realisationTache',
                'show-realisationTache',
                'getData-realisationTache',
            ],
        ];

        foreach ($grantsByRole as $roleName => $permissionNames) {
            $role = Role::where('name', $roleName)->first();
            if (!$role) {
                continue;
            }

            foreach ($permissionNames as $permName) {
                $perm = Permission::firstOrCreate(
                    ['name' => $permName, 'guard_name' => 'web'],
                    ['reference' => $permName]
                );

                if (!$role->hasPermissionTo($perm)) {
                    $role->givePermissionTo($perm);
                }
            }
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    /**
     * Retire les permissions `tacheAffectation` ajoutées par cette migration.
     */
    public function down(): void
    {
        if (!Schema::hasTable('roles') || !Schema::hasTable('permissions')) {
            return;
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $revokesByRole = [
            Role::FORMATEUR_ROLE => [
                'index-tacheAffectation',
                'show-tacheAffectation',
                'edit-tacheAffectation',
                'update-tacheAffectation',
                'dataCalcul-tacheAffectation',
                'getData-tacheAffectation',
            ],
            Role::ADMIN_ROLE => [
                'index-tacheAffectation',
                'show-tacheAffectation',
                'getData-tacheAffectation',
            ],
            Role::ADMIN_FORMATEUR_ROLE => [
                'index-tacheAffectation',
                'show-tacheAffectation',
                'getData-tacheAffectation',
            ],
        ];

        foreach ($revokesByRole as $roleName => $permissionNames) {
            $role = Role::where('name', $roleName)->first();
            if (!$role) {
                continue;
            }

            foreach ($permissionNames as $permName) {
                $perm = Permission::where('name', $permName)->first();
                if ($perm && $role->hasPermissionTo($perm)) {
                    $role->revokePermissionTo($perm);
                }
            }
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
