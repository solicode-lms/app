<?php

namespace Modules\PkgSessions\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\PkgAutorisation\Models\Permission;
use Modules\PkgAutorisation\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Attribue les permissions CRUD `SessionValidation` et `WorkflowValidationSession`
 * aux rôles pédagogiques sans modifier les autres entités.
 */
class SessionValidationPermissionSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $formateurRole = Role::where('name', Role::FORMATEUR_ROLE)->first();
        if ($formateurRole) {
            $this->grantPermissions($formateurRole, [
                'index-sessionValidation',
                'show-sessionValidation',
                'getData-sessionValidation',
                'create-sessionValidation',
                'store-sessionValidation',
                'edit-sessionValidation',
                'update-sessionValidation',
                'index-workflowValidationSession',
                'show-workflowValidationSession',
                'getData-workflowValidationSession',
                'create-workflowValidationSession',
                'store-workflowValidationSession',
            ]);
        }

        $adminFormateurRole = Role::where('name', Role::ADMIN_FORMATEUR_ROLE)->first();
        if ($adminFormateurRole) {
            $this->grantPermissions($adminFormateurRole, [
                'index-sessionValidation',
                'show-sessionValidation',
                'getData-sessionValidation',
                'create-sessionValidation',
                'store-sessionValidation',
                'edit-sessionValidation',
                'update-sessionValidation',
                'bulkUpdate-sessionValidation',
                'destroy-sessionValidation',
                'index-workflowValidationSession',
                'show-workflowValidationSession',
                'getData-workflowValidationSession',
                'create-workflowValidationSession',
                'store-workflowValidationSession',
                'edit-workflowValidationSession',
                'update-workflowValidationSession',
                'bulkUpdate-workflowValidationSession',
                'destroy-workflowValidationSession',
            ]);
        }

        $responsableRole = Role::where('name', Role::RESPONSABLE_FORMATION_ROLE)->first();
        if ($responsableRole) {
            $this->grantPermissions($responsableRole, [
                'index-sessionValidation',
                'show-sessionValidation',
                'getData-sessionValidation',
                'index-workflowValidationSession',
                'show-workflowValidationSession',
                'getData-workflowValidationSession',
            ]);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    /**
     * @param array<int, string> $permissionNames
     */
    private function grantPermissions(Role $role, array $permissionNames): void
    {
        foreach ($permissionNames as $name) {
            $permission = Permission::firstOrCreate(
                ['name' => $name, 'guard_name' => 'web'],
                ['reference' => $name]
            );

            if (!$role->hasPermissionTo($permission)) {
                $role->givePermissionTo($permission);
            }
        }
    }
}
