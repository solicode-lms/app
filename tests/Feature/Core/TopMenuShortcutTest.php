<?php

namespace Tests\Feature\Core;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Modules\Core\Models\MenuItem;
use Modules\Core\Models\UserPackageParametre;
use Modules\Core\Services\ActiveRoleService;
use Modules\Core\Services\TopMenuShortcutService;
use Modules\PkgAutorisation\Models\Permission;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Tests\TestCase;

class TopMenuShortcutTest extends TestCase
{
    use DatabaseTransactions;

    protected TopMenuShortcutService $shortcutService;
    protected ActiveRoleService $activeRoleService;

    public function createApplication()
    {
        $app = parent::createApplication();

        if (
            !Schema::hasTable('menu_items')
            || !Schema::hasTable('user_package_parametres')
            || !Schema::hasTable('roles')
        ) {
            config(['database.connections.mysql.database' => env('TEST_MIGRATED_DB', 'solicode_2026')]);
            DB::purge('mysql');
        }

        return $app;
    }

    protected function setUp(): void
    {
        parent::setUp();

        if (
            !Schema::hasTable('menu_items')
            || !Schema::hasTable('user_package_parametres')
            || !Schema::hasTable('roles')
        ) {
            $this->markTestSkipped('Base de test non migrée pour Core / PkgAutorisation.');
        }

        $this->shortcutService = app(TopMenuShortcutService::class);
        $this->activeRoleService = app(ActiveRoleService::class);
        $this->activeRoleService->clearCache();
    }

    private function createUserWithRoles(string $suffix, array $roleNames): User
    {
        $user = User::create([
            'name' => 'TopMenu User ' . $suffix,
            'email' => 'topmenu-' . strtolower($suffix) . '@example.test',
            'password' => Hash::make('password'),
            'reference' => 'USR-TOPMENU-' . $suffix,
            'must_change_password' => false,
        ]);

        foreach ($roleNames as $roleName) {
            $role = Role::firstOrCreate(
                ['name' => $roleName, 'guard_name' => 'web'],
                ['reference' => $roleName]
            );
            $user->assignRole($role);
        }

        return $user->fresh('roles');
    }

    private function grantPermissions(Role $role, array $permissionNames): void
    {
        foreach ($permissionNames as $name) {
            $perm = Permission::firstOrCreate(
                ['name' => $name, 'guard_name' => 'web'],
                ['reference' => $name]
            );
            if (!$role->hasPermissionTo($perm)) {
                $role->givePermissionTo($perm);
            }
        }
    }

    private function registerTestHtmlRoute(string $name, string $uri, bool $renderTopbar = false): void
    {
        Route::middleware(['web', 'auth'])->get($uri, static function () use ($name, $renderTopbar) {
            $body = $renderTopbar
                ? view('layouts.tw._topbar')->render()
                : '<html><body><h1>' . $name . '</h1></body></html>';

            return response($body, 200)
                ->header('Content-Type', 'text/html; charset=UTF-8');
        })->name($name);

        app('router')->getRoutes()->refreshNameLookups();
    }

    public function test_service_instantiates_without_constructor_arguments_and_cold_start_returns_empty(): void
    {
        $directInstance = new TopMenuShortcutService();
        $this->assertInstanceOf(TopMenuShortcutService::class, $directInstance);

        $uid = Str::upper(Str::random(6));
        $roleName = 'topmenu-cold-' . strtolower($uid);
        $user = $this->createUserWithRoles($uid, [$roleName]);

        $this->assertSame([], $this->shortcutService->getTopItemsForUser($user));

        Auth::login($user);
        $html = view('layouts.tw._topbar')->render();

        $this->assertStringNotContainsString('data-aui-top-shortcuts', $html);
        $this->assertStringNotContainsString('data-aui-top-shortcuts-mobile', $html);
    }

    public function test_middleware_tracks_html_get_requests_ignores_ajax_json_and_non_menu_routes(): void
    {
        $uid = Str::upper(Str::random(6));
        $roleName = 'topmenu-track-' . strtolower($uid);
        $user = $this->createUserWithRoles($uid, [$roleName]);
        $role = Role::where('name', $roleName)->firstOrFail();

        $this->grantPermissions($role, ['index-menuItem', 'index-sysColor']);

        MenuItem::create([
            'role_id' => $role->id,
            'label' => 'Menus par rôle',
            'icon' => 'fas fa-bars',
            'route_name' => 'menuItems.index',
            'url_pattern' => 'admin/Core/menuItems*',
            'permission_name' => 'index-menuItem',
            'ordre' => 10,
            'is_active' => true,
            'is_custom' => false,
            'reference' => 'test:topmenu:' . $uid . ':menuitems',
        ]);

        MenuItem::create([
            'role_id' => $role->id,
            'label' => 'Couleurs système',
            'icon' => 'fas fa-palette',
            'route_name' => 'sysColors.index',
            'url_pattern' => 'admin/Core/sysColors*',
            'permission_name' => 'index-sysColor',
            'ordre' => 20,
            'is_active' => true,
            'is_custom' => false,
            'reference' => 'test:topmenu:' . $uid . ':syscolors',
        ]);

        // Route hors menu (non déclarée dans menu_items)
        $nonMenuRoute = 'test.topmenu.nonmenu.' . strtolower($uid);
        $this->registerTestHtmlRoute($nonMenuRoute, '/admin/test-non-menu-' . strtolower($uid));

        // 1. Démarrage à froid -> 0 raccourci dans le rendu réel de menuItems.index
        $firstResponse = $this->actingAs($user)->get(route('menuItems.index'));
        $firstResponse->assertOk();
        $firstResponse->assertDontSee('data-aui-top-shortcuts', false);

        // Après la réponse 200 HTML, menuItems.index doit valoir 1 visite
        $param = UserPackageParametre::where('user_id', $user->id)
            ->where('package', 'Core')
            ->first();
        $this->assertNotNull($param);
        $this->assertSame(1, $param->parametres[TopMenuShortcutService::PARAM_KEY]['counts']['_all']['menuItems.index'] ?? null);

        // 2. Requête AJAX sur menuItems.index -> ne doit PAS incrémenter
        $this->actingAs($user)
            ->get(route('menuItems.index'), ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk();

        // 3. Requête JSON sur menuItems.index -> ne doit PAS incrémenter
        $this->actingAs($user)
            ->getJson(route('menuItems.index'))
            ->assertOk();

        // 4. Route hors menu -> ne doit PAS être enregistrée
        $this->actingAs($user)
            ->get(route($nonMenuRoute))
            ->assertOk();

        $param->refresh();
        $counts = $param->parametres[TopMenuShortcutService::PARAM_KEY]['counts']['_all'] ?? [];
        $this->assertSame(1, $counts['menuItems.index'] ?? null);
        $this->assertArrayNotHasKey($nonMenuRoute, $counts);

        // 5. Deuxième visite HTML sur sysColors.index -> la page rendue affiche déjà menuItems.index (1 raccourci)
        $secondResponse = $this->actingAs($user)->get(route('sysColors.index'));
        $secondResponse->assertOk();
        $secondResponse->assertSee('data-aui-top-shortcuts', false);
        $secondResponse->assertSee('aria-label="Menus par rôle"', false);
        $secondResponse->assertSee('data-aui-tooltip="Menus par rôle"', false);

        $topItems = $this->shortcutService->getTopItemsForUser($user);
        $this->assertCount(2, $topItems);
    }

    public function test_top_shortcuts_grow_progressively_rank_by_visits_and_cap_at_five(): void
    {
        $uid = Str::upper(Str::random(6));
        $roleName = 'topmenu-rank-' . strtolower($uid);
        $user = $this->createUserWithRoles($uid, [$roleName]);
        $role = Role::where('name', $roleName)->firstOrFail();

        $routes = [];
        $icons = ['fas fa-rocket', 'fas fa-tasks', 'fas fa-laptop', 'fas fa-code', 'fas fa-id-card', 'fas fa-medal'];

        for ($i = 1; $i <= 6; $i++) {
            $routeName = "test.topmenu.screen{$i}." . strtolower($uid);
            $permName = "index-screen{$i}-" . strtolower($uid);
            $this->registerTestHtmlRoute($routeName, "/admin/test-topmenu-{$i}-" . strtolower($uid));
            $this->grantPermissions($role, [$permName]);

            MenuItem::create([
                'role_id' => $role->id,
                'label' => "Écran {$i}",
                'icon' => $icons[$i - 1],
                'route_name' => $routeName,
                'url_pattern' => "admin/test-topmenu-{$i}-" . strtolower($uid) . '*',
                'permission_name' => $permName,
                'ordre' => $i * 10,
                'is_active' => true,
                'is_custom' => false,
                'reference' => "test:topmenu:{$uid}:{$i}",
            ]);

            $routes[$i] = $routeName;
        }

        // Visites progressives : 6 (x4), 3 (x3), 1 (x2), 4 (x2), 2 (x1), 5 (x1)
        // Attendu top 5 : 6 (4), 3 (3), 4 (2, plus récent que 1), 1 (2), 5 (1, plus récent que 2) -> 2 exclu
        $visitSequence = [
            $routes[1],
            $routes[4],
            $routes[1],
            $routes[4],
            $routes[2],
            $routes[5],
            $routes[3],
            $routes[3],
            $routes[3],
            $routes[6],
            $routes[6],
            $routes[6],
            $routes[6],
        ];

        foreach ($visitSequence as $routeName) {
            $this->actingAs($user)->get(route($routeName))->assertOk();
            usleep(2000);
        }

        $topItems = $this->shortcutService->getTopItemsForUser($user);
        $this->assertCount(5, $topItems);

        $orderedRoutes = array_column($topItems, 'route_name');
        $this->assertSame([
            $routes[6],
            $routes[3],
            $routes[4],
            $routes[1],
            $routes[5],
        ], $orderedRoutes);
        $this->assertNotContains($routes[2], $orderedRoutes);
    }

    public function test_top_shortcuts_isolate_by_active_role_and_enforce_rbac_and_render_topbar(): void
    {
        $uid = Str::upper(Str::random(6));
        $roleAName = 'topmenu-role-a-' . strtolower($uid);
        $roleBName = 'topmenu-role-b-' . strtolower($uid);
        $user = $this->createUserWithRoles($uid, [$roleAName, $roleBName]);

        $roleA = Role::where('name', $roleAName)->firstOrFail();
        $roleB = Role::where('name', $roleBName)->firstOrFail();

        $routeA1 = 'test.topmenu.a1.' . strtolower($uid);
        $routeA2 = 'test.topmenu.a2.' . strtolower($uid);
        $routeB1 = 'test.topmenu.b1.' . strtolower($uid);

        $this->registerTestHtmlRoute($routeA1, '/admin/test-a1-' . strtolower($uid), true);
        $this->registerTestHtmlRoute($routeA2, '/admin/test-a2-' . strtolower($uid));
        $this->registerTestHtmlRoute($routeB1, '/admin/test-b1-' . strtolower($uid));

        $permA1 = 'index-a1-' . strtolower($uid);
        $permA2 = 'index-a2-' . strtolower($uid);
        $permB1 = 'index-b1-' . strtolower($uid);

        $this->grantPermissions($roleA, [$permA1, $permA2]);
        $this->grantPermissions($roleB, [$permB1]);

        MenuItem::create([
            'role_id' => $roleA->id,
            'label' => 'Écran A1',
            'icon' => 'fas fa-rocket',
            'route_name' => $routeA1,
            'url_pattern' => 'admin/test-a1-' . strtolower($uid) . '*',
            'permission_name' => $permA1,
            'ordre' => 10,
            'is_active' => true,
            'is_custom' => false,
            'reference' => 'test:topmenu:' . $uid . ':a1',
        ]);

        $itemA2 = MenuItem::create([
            'role_id' => $roleA->id,
            'label' => 'Écran A2',
            'icon' => 'fas fa-circle',
            'route_name' => $routeA2,
            'url_pattern' => 'admin/test-a2-' . strtolower($uid) . '*',
            'permission_name' => $permA2,
            'ordre' => 20,
            'is_active' => true,
            'is_custom' => false,
            'reference' => 'test:topmenu:' . $uid . ':a2',
        ]);

        MenuItem::create([
            'role_id' => $roleB->id,
            'label' => 'Écran B1',
            'icon' => 'fas fa-award',
            'route_name' => $routeB1,
            'url_pattern' => 'admin/test-b1-' . strtolower($uid) . '*',
            'permission_name' => $permB1,
            'ordre' => 10,
            'is_active' => true,
            'is_custom' => false,
            'reference' => 'test:topmenu:' . $uid . ':b1',
        ]);

        // Rôle actif = Role A
        Auth::login($user);
        $this->activeRoleService->setActiveRole($user, $roleAName);

        $this->actingAs($user)->get(route($routeA1))->assertOk();
        $this->actingAs($user)->get(route($routeA2))->assertOk();

        $itemsRoleA = $this->shortcutService->getTopItemsForUser($user);
        $this->assertCount(2, $itemsRoleA);
        $this->assertEqualsCanonicalizing([$routeA1, $routeA2], array_column($itemsRoleA, 'route_name'));

        // Bascule sur Role B : démarrage à froid pour Role B (isolé de Role A)
        $this->activeRoleService->setActiveRole($user, $roleBName);
        $this->assertSame([], $this->shortcutService->getTopItemsForUser($user));

        $this->actingAs($user)->get(route($routeB1))->assertOk();
        $itemsRoleB = $this->shortcutService->getTopItemsForUser($user);
        $this->assertCount(1, $itemsRoleB);
        $this->assertSame([$routeB1], array_column($itemsRoleB, 'route_name'));

        // Retour sur Role A + désactivation de A2 -> A2 disparaît (RBAC / menu actif)
        $this->activeRoleService->setActiveRole($user, $roleAName);
        $itemA2->update(['is_active' => false]);

        $filteredA = $this->shortcutService->getTopItemsForUser($user);
        $this->assertCount(1, $filteredA);
        $this->assertSame([$routeA1], array_column($filteredA, 'route_name'));

        // Rendu effectif dans layouts.tw._topbar via requête HTTP réelle sur A1
        $topbarResponse = $this->actingAs($user)->get(route($routeA1));
        $topbarResponse->assertOk();
        $topbarResponse->assertSee('data-aui-top-shortcuts', false);
        $topbarResponse->assertSee('data-aui-top-shortcuts-mobile', false);
        $topbarResponse->assertSee('aria-label="Écran A1"', false);
        $topbarResponse->assertSee('data-aui-tooltip="Écran A1"', false);
        $topbarResponse->assertSee('aui-btn-soft', false);
        $topbarResponse->assertSee('aria-current="page"', false);
    }
}
