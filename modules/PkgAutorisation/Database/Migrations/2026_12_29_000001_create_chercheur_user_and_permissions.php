<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;
use Modules\Core\Services\MenuItemService;
use Modules\PkgAutorisation\Database\Seeders\DefaultChercheurPermission;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgWidgets\Enums\WidgetSectionEnum;
use Modules\PkgWidgets\Models\Widget;
use Modules\PkgWidgets\Services\WidgetService;
use Modules\PkgWidgets\Widgets\WidgetRegistry;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    /**
     * Crée le compte utilisateur `chercheur`, applique `DefaultChercheurPermission`,
     * synchronise son menu et active les 9 widgets de la section `recherche`.
     */
    public function up(): void
    {
        if (!Schema::hasTable('users') || !Schema::hasTable('roles') || !Schema::hasTable('permissions')) {
            return;
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        (new DefaultChercheurPermission())->run();

        $chercheurRole = Role::where('name', Role::CHERCHEUR_ROLE)
            ->where('guard_name', 'web')
            ->firstOrFail();

        $user = User::firstOrCreate(
            ['email' => 'chercheur@ofppt-edu.ma'],
            [
                'name' => 'chercheur',
                'password' => 'chercheur',
                'must_change_password' => false,
                'reference' => 'chercheur@ofppt-edu.ma',
            ]
        );

        if (!$user->hasRole(Role::CHERCHEUR_ROLE)) {
            $user->assignRole($chercheurRole);
        }

        if (Schema::hasTable('profiles') && !$user->profile()->exists()) {
            $user->profile()->create();
        }

        if (Schema::hasTable('menu_items')) {
            app(MenuItemService::class)->syncRoleFromCode($chercheurRole);
        }

        if (Schema::hasTable('widgets') && Schema::hasTable('role_widget')) {
            WidgetRegistry::flush();
            app(WidgetService::class)->syncFromRegistry();

            Widget::query()
                ->where('section', WidgetSectionEnum::RECHERCHE->value)
                ->get()
                ->each(static function (Widget $widget) use ($chercheurRole): void {
                    if (!(bool) $widget->is_active) {
                        $widget->forceFill(['is_active' => true])->save();
                    }
                    $widget->roles()->syncWithoutDetaching([$chercheurRole->id]);
                });
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    /**
     * Annule la création du compte `chercheur@ofppt-edu.ma`.
     */
    public function down(): void
    {
        if (!Schema::hasTable('users')) {
            return;
        }

        $user = User::where('email', 'chercheur@ofppt-edu.ma')->first();
        if ($user) {
            if (Schema::hasTable('profiles')) {
                $user->profile()->delete();
            }
            $user->delete();
        }
    }
};
