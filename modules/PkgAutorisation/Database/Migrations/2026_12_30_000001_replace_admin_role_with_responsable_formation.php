<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\Core\Services\MenuItemService;
use Modules\PkgAutorisation\Database\Seeders\DefaultResponsableFormationPermission;
use Modules\PkgAutorisation\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('roles')) {
            return;
        }

        $responsableRole = Role::firstOrCreate(
            ['name' => Role::RESPONSABLE_FORMATION_ROLE, 'guard_name' => 'web'],
            ['reference' => Role::RESPONSABLE_FORMATION_ROLE]
        );

        $adminRole = Role::where('name', 'admin')->first();
        if ($adminRole && (int) $adminRole->id !== (int) $responsableRole->id) {
            // 1. Transférer les comptes utilisateurs de `admin` vers `responsable-formation`
            if (Schema::hasTable('model_has_roles')) {
                $adminUserRows = DB::table('model_has_roles')
                    ->where('role_id', $adminRole->id)
                    ->get();

                foreach ($adminUserRows as $row) {
                    $exists = DB::table('model_has_roles')
                        ->where('role_id', $responsableRole->id)
                        ->where('model_type', $row->model_type)
                        ->where('model_id', $row->model_id)
                        ->exists();

                    if (!$exists) {
                        DB::table('model_has_roles')->insert([
                            'role_id' => $responsableRole->id,
                            'model_type' => $row->model_type,
                            'model_id' => $row->model_id,
                        ]);
                    }
                }

                DB::table('model_has_roles')->where('role_id', $adminRole->id)->delete();
            }

            // 2. Copier les liaisons widgets de `admin` vers `responsable-formation`
            if (Schema::hasTable('role_widget')) {
                $adminWidgetIds = DB::table('role_widget')
                    ->where('role_id', $adminRole->id)
                    ->pluck('widget_id')
                    ->all();

                foreach ($adminWidgetIds as $widgetId) {
                    $exists = DB::table('role_widget')
                        ->where('role_id', $responsableRole->id)
                        ->where('widget_id', $widgetId)
                        ->exists();

                    if (!$exists) {
                        DB::table('role_widget')->insert([
                            'role_id' => $responsableRole->id,
                            'widget_id' => $widgetId,
                        ]);
                    }
                }

                DB::table('role_widget')->where('role_id', $adminRole->id)->delete();
            }

            // 3. Nettoyer les menus et permissions de `admin`, puis supprimer le rôle `admin`
            if (Schema::hasTable('menu_items')) {
                DB::table('menu_items')->where('role_id', $adminRole->id)->delete();
            }
            if (Schema::hasTable('role_has_permissions')) {
                DB::table('role_has_permissions')->where('role_id', $adminRole->id)->delete();
            }

            DB::table('roles')->where('id', $adminRole->id)->delete();
        }

        // 4. Synchroniser les permissions strictes du Responsable de formation
        if (Schema::hasTable('permissions')) {
            DefaultResponsableFormationPermission::syncPermissionsForRole($responsableRole);
        }

        // 5. Synchroniser les menus officiels (`responsable-formation` et `root`)
        if (Schema::hasTable('menu_items')) {
            $menuService = app(MenuItemService::class);
            $menuService->syncRoleFromCode($responsableRole, true);

            $rootRole = Role::where('name', 'root')->first();
            if ($rootRole) {
                $menuService->syncRoleFromCode($rootRole, false);
            }
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        if (!Schema::hasTable('roles')) {
            return;
        }

        Role::firstOrCreate(
            ['name' => 'admin', 'guard_name' => 'web'],
            ['reference' => 'admin']
        );
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
