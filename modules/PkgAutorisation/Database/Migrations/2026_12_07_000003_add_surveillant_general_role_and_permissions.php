<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;
use Modules\PkgAutorisation\Models\Permission;
use Modules\PkgAutorisation\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    /**
     * Crée le rôle `surveillant-general` et lui attribue ses permissions `PkgAbsences` et `PkgWidgets`.
     */
    public function up(): void
    {
        if (!Schema::hasTable('roles') || !Schema::hasTable('permissions')) {
            return;
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $role = Role::firstOrCreate(
            ['name' => 'surveillant-general', 'guard_name' => 'web'],
            ['reference' => 'surveillant-general']
        );

        $permissions = [
            'index-presence',
            'show-presence',
            'getData-presence',
            'export-presence',
            'index-seanceFormation',
            'show-seanceFormation',
            'getData-seanceFormation',
            'edit-seanceFormation',
            'update-seanceFormation',
            'index-widgetUtilisateur',
            'show-widgetUtilisateur',
            'edit-widgetUtilisateur',
            'update-widgetUtilisateur',
            'destroy-widgetUtilisateur',
            'getData-widgetUtilisateur',
        ];

        foreach ($permissions as $permName) {
            $perm = Permission::firstOrCreate(
                ['name' => $permName, 'guard_name' => 'web'],
                ['reference' => $permName]
            );

            if (!$role->hasPermissionTo($perm)) {
                $role->givePermissionTo($perm);
            }
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    /**
     * Supprime le rôle `surveillant-general`.
     */
    public function down(): void
    {
        if (!Schema::hasTable('roles')) {
            return;
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $role = Role::where('name', 'surveillant-general')->where('guard_name', 'web')->first();
        if ($role) {
            $role->syncPermissions([]);
            $role->delete();
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
