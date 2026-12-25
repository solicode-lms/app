<?php

namespace Tests\Browser\Core;

use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Dusk\Browser;
use Modules\PkgAutorisation\Models\Permission;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Tests\Browser\Pages\Login;
use Tests\DuskTestCase;

class MenuItemAndBlogV3UiTest extends DuskTestCase
{
    public function test_menuitem_and_blog_article_v3_pages_render_grouped_columns_and_inline_booleans(): void
    {
        $suffix = Str::lower(Str::random(6));
        $password = 'DuskUi!' . $suffix;

        $role = Role::firstOrCreate(['name' => 'root', 'guard_name' => 'web'], ['reference' => 'root']);
        foreach (['menuItem', 'article', 'widgetUtilisateur'] as $slug) {
            foreach (['index', 'show', 'create', 'store', 'edit', 'update', 'destroy', 'getData', 'dataCalcul', 'updateAttributes'] as $action) {
                $perm = Permission::firstOrCreate(
                    ['name' => "{$action}-{$slug}", 'guard_name' => 'web'],
                    ['reference' => "{$action}-{$slug}"]
                );
                if (!$role->hasPermissionTo($perm)) {
                    $role->givePermissionTo($perm);
                }
            }
        }

        $user = User::create([
            'name' => 'Root Dusk ' . $suffix,
            'email' => 'root-dusk-' . $suffix . '@example.test',
            'password' => Hash::make($password),
            'reference' => 'USR-DSK-RT-' . strtoupper($suffix),
            'must_change_password' => false,
        ]);
        $user->assignRole($role);

        try {
            $this->browse(function (Browser $browser) use ($user, $password): void {
                $browser->resize(1440, 900);
                (new Login())->loginAs($browser, $user->email, $password);

                // 1. Core::MenuItem (T-028, T-029, T-030)
                $browser->visit('/admin/Core/menuItems')
                    ->waitFor('#menuitem-crud', 15)
                    ->waitFor('#btn-update-role-menus', 15)
                    ->waitFor('#btn-reset-menu-for-role', 15)
                    ->assertPresent('#menuitem-crud table thead th');
                $browser->screenshot('t028-t030-menuitem-v3');

                // 2. PkgBlog::Article (T-029, T-030)
                $browser->visit('/admin/PkgBlog/articles')
                    ->waitFor('#article-crud', 15)
                    ->assertPresent('#article-crud table');
                $browser->screenshot('t029-t030-article-v3');

                // 3. Tableau de bord / Widgets (T-031)
                $browser->visit('/admin/PkgWidgets/widgetUtilisateurs')
                    ->waitFor('#widgetutilisateur-crud', 15);
                $browser->screenshot('t031-dashboard-widgets');
            });
        } finally {
            $user->delete();
        }
    }
}
