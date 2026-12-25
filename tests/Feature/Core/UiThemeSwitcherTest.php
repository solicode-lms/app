<?php

namespace Tests\Feature\Core;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Modules\Core\Services\ActiveRoleService;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Tests\TestCase;

class UiThemeSwitcherTest extends TestCase
{
    use DatabaseTransactions;

    protected ActiveRoleService $activeRoleService;

    protected function setUp(): void
    {
        $this->afterApplicationCreated(function () {
            if (!Schema::hasTable('user_package_parametres') || !Schema::hasTable('roles')) {
                config(['database.connections.mysql.database' => env('TEST_MIGRATED_DB', 'solicode_2026')]);
                DB::purge('mysql');
            }
        });

        parent::setUp();

        if (!Schema::hasTable('user_package_parametres') || !Schema::hasTable('roles')) {
            $this->markTestSkipped('Base de test non migrée pour Core / PkgAutorisation.');
        }

        $this->activeRoleService = app(ActiveRoleService::class);
        $this->activeRoleService->clearCache();
    }

    private function createAdminUser(string $suffix): User
    {
        $user = User::create([
            'name' => 'Theme Switcher ' . $suffix,
            'email' => 'theme-' . strtolower($suffix) . '@example.test',
            'password' => Hash::make('password'),
            'reference' => 'USR-THM-' . $suffix,
            'must_change_password' => false,
        ]);

        $role = Role::firstOrCreate(
            ['name' => Role::ADMIN_ROLE, 'guard_name' => 'web'],
            ['reference' => Role::ADMIN_ROLE]
        );
        $user->assignRole($role);

        return $user;
    }

    public function test_authenticated_pages_and_layouts_include_theme_switcher_and_anti_fouc_script(): void
    {
        $uid = Str::upper(Str::random(6));
        $admin = $this->createAdminUser($uid);

        $this->actingAs($admin)
            ->get(route('core.guides.index'))
            ->assertOk()
            ->assertSee("localStorage.getItem('solilms_ui_theme')", false)
            ->assertSee('data-theme-toggle', false)
            ->assertSee('data-theme-label', false)
            ->assertSee('AdminLTE', false);

        Auth::login($admin);

        $htmlV3 = $this->activeRoleService->withUiScope(static fn () => view('layouts.admin-v3')->render());
        $this->assertStringContainsString("localStorage.getItem('solilms_ui_theme')", $htmlV3);
        $this->assertStringContainsString("t==='tailwind'||t==='dark'", $htmlV3);
        foreach (['adminlte', 'tailwind', 'dark'] as $theme) {
            $this->assertStringContainsString('data-theme-option="' . $theme . '"', $htmlV3);
        }
        $this->assertStringContainsString('data-theme-toggle', $htmlV3);
        $this->assertStringContainsString('data-active-theme="adminlte"', $htmlV3);
        $this->assertStringContainsString('data-toggle="dropdown"', $htmlV3);

        $htmlV1 = $this->activeRoleService->withUiScope(static fn () => view('layouts.admin', [
            'contextState' => [],
            'sessionState' => [],
            'viewState' => [],
            'unreadNotificationCount' => 0,
        ])->render());
        $this->assertStringContainsString("localStorage.getItem('solilms_ui_theme')", $htmlV1);
        $this->assertStringContainsString("t==='tailwind'||t==='dark'", $htmlV1);
        $this->assertStringContainsString('data-theme-option="dark"', $htmlV1);
        $this->assertStringContainsString('data-theme-toggle', $htmlV1);
        $this->assertStringContainsString('data-active-theme="adminlte"', $htmlV1);
    }

    public function test_tailwind_ui_theme_css_is_scoped_without_preflight(): void
    {
        $cssPath = resource_path('css/themes/tailwind-ui.css');
        $adminCssPath = resource_path('css/admin.css');

        $this->assertFileExists($cssPath);
        $css = file_get_contents($cssPath);
        $adminCss = file_get_contents($adminCssPath);

        $this->assertStringContainsString('[data-ui-theme="tailwind"]', $css);
        $this->assertStringContainsString('html[data-ui-theme="dark"] {', $css);
        $this->assertStringContainsString('color-scheme: dark;', $css);
        $this->assertStringNotContainsString('@tailwind base', $css);

        // Thème doux : cibles AdminLTE neutralisées et aucune couleur saturée de l'ancienne version.
        foreach (['.small-box', '.alert-danger', '.card.card-outline', '.btn-info', '.badge-success', '.text-danger'] as $selector) {
            $this->assertStringContainsString($selector, $css);
        }
        foreach (['#17a2b8', '#0284c7', '#10b981', '#ef4444', '#4f46e5', '#0f172a'] as $saturated) {
            $this->assertStringNotContainsString($saturated, strtolower($css));
        }
        $this->assertStringContainsString("@import './themes/tailwind-ui.css';", $adminCss);

        // Un @import CSS placé après une règle est ignoré : il doit précéder le premier bloc ":root {".
        $this->assertLessThan(
            strpos($adminCss, ':root {'),
            strpos($adminCss, "@import './themes/tailwind-ui.css';")
        );
    }
}
