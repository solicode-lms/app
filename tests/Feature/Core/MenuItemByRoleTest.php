<?php

namespace Tests\Feature\Core;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Modules\Core\Database\Seeders\MenuItemSeeder;
use Modules\Core\Menus\MenuRegistry;
use Modules\Core\Models\MenuItem;
use Modules\Core\Services\ActiveRoleService;
use Modules\Core\Services\MenuItemService;
use Modules\PkgAutorisation\Models\Permission;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Tests\TestCase;

class MenuItemByRoleTest extends TestCase
{
    use DatabaseTransactions;

    protected MenuItemService $menuItemService;

    protected function setUp(): void
    {
        $this->afterApplicationCreated(function () {
            if (!Schema::hasTable('menu_items') || !Schema::hasTable('roles') || !Schema::hasTable('sys_modules')) {
                config(['database.connections.mysql.database' => env('TEST_MIGRATED_DB', 'solicode_2026')]);
                DB::purge('mysql');
            }
        });

        parent::setUp();

        if (!Schema::hasTable('roles') || !Schema::hasTable('sys_modules')) {
            $this->markTestSkipped('Base de test non migrée pour Core / PkgAutorisation.');
        }

        $this->menuItemService = app(MenuItemService::class);
        app(ActiveRoleService::class)->clearCache();
    }

    private function requireMenuItemsTable(): void
    {
        if (!Schema::hasTable('menu_items')) {
            $this->markTestSkipped('Table menu_items non migrée : exécutez php artisan migrate.');
        }
    }

    private function createUserWithRoles(string $suffix, array $roleNames): User
    {
        $user = User::create([
            'name' => 'Menu User ' . $suffix,
            'email' => 'menu-' . strtolower($suffix) . '@example.test',
            'password' => Hash::make('password'),
            'reference' => 'USR-MENU-' . $suffix,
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

    public function test_get_sidebar_tree_and_menu_sidebar_fallback_without_crash_when_empty_or_unmigrated(): void
    {
        $this->assertTrue(Route::has('menuItems.index'));
        $this->assertTrue(Route::has('menuItems.syncFromCode'));
        $this->assertTrue(Route::has('menuItems.generateForRole'));
        $this->assertTrue(Route::has('menuItems.reorder'));

        $registry = MenuRegistry::all();
        $this->assertArrayHasKey(Role::APPRENANT_ROLE, $registry);
        $this->assertArrayHasKey(Role::FORMATEUR_ROLE, $registry);
        $this->assertArrayHasKey(Role::ADMIN_ROLE, $registry);
        $this->assertArrayHasKey('root', $registry);
        $this->assertTrue(collect($registry[Role::ADMIN_ROLE])->contains('route_name', 'menuItems.index'));
        $this->assertTrue(collect($registry[Role::ADMIN_ROLE])->contains('route_name', 'widgets.index'));

        $uid = Str::upper(Str::random(6));
        $customRoleName = 'role-vide-' . strtolower($uid);
        $user = $this->createUserWithRoles($uid, [$customRoleName]);
        Auth::login($user);

        $tree = $this->menuItemService->getSidebarTreeForUser($user);
        $this->assertSame([], $tree);

        $html = app(ActiveRoleService::class)->withUiScope(
            static fn () => view('layouts.menu-sidebar')->render()
        );
        $this->assertStringContainsString(__('Core::dashboard.title'), $html);
    }

    public function test_sync_from_code_is_idempotent_and_preserves_admin_customizations(): void
    {
        $this->requireMenuItemsTable();

        $firstSummary = $this->menuItemService->syncFromCode();
        $this->assertGreaterThan(0, $firstSummary['total']);

        // Vérifier que les permissions menuItem ont été créées et données à admin
        $adminRole = Role::where('name', Role::ADMIN_ROLE)->first();
        if ($adminRole) {
            foreach (MenuItemService::ADMIN_PERMISSIONS as $perm) {
                $this->assertTrue($adminRole->hasPermissionTo($perm));
            }
        }

        // Personnalisation Admin d'une entrée existante
        $dashboardApprenant = MenuItem::where('reference', 'menu:apprenant:dashboard')->first();
        $this->assertNotNull($dashboardApprenant);
        $dashboardApprenant->update([
            'label' => 'Mon Accueil Personnalisé',
            'is_active' => false,
            'is_custom' => true,
        ]);

        // Deuxième sync : 0 création, 0 écrasement
        $secondSummary = $this->menuItemService->syncFromCode();
        $this->assertSame(0, $secondSummary['created']);
        $this->assertSame($firstSummary['total'], $secondSummary['existing']);

        $dashboardApprenant->refresh();
        $this->assertSame('Mon Accueil Personnalisé', $dashboardApprenant->label);
        $this->assertFalse($dashboardApprenant->is_active);
    }

    public function test_generate_for_role_creates_grouped_items_from_index_permissions(): void
    {
        $this->requireMenuItemsTable();

        $uid = Str::upper(Str::random(6));
        $customRole = Role::create([
            'name' => 'custom-pedago-' . strtolower($uid),
            'guard_name' => 'web',
            'reference' => 'custom-pedago-' . strtolower($uid),
        ]);

        $this->grantPermissions($customRole, ['index-widgetUtilisateur', 'index-projet', 'index-menuItem']);

        $created = $this->menuItemService->generateForRole($customRole);
        $this->assertGreaterThan(0, $created);

        $roleItems = MenuItem::where('role_id', $customRole->id)->get();
        $this->assertTrue($roleItems->contains('route_name', 'projets.index'));
        $this->assertTrue($roleItems->contains('route_name', 'menuItems.index'));

        // Idempotence : relancer ne recrée rien
        $this->assertSame(0, $this->menuItemService->generateForRole($customRole));
    }

    public function test_get_sidebar_tree_for_apprenant_formateur_and_multi_role_switching(): void
    {
        $this->requireMenuItemsTable();

        $this->menuItemService->syncFromCode();

        $uid = Str::upper(Str::random(6));
        $apprenantRole = Role::where('name', Role::APPRENANT_ROLE)->firstOrFail();
        $formateurRole = Role::where('name', Role::FORMATEUR_ROLE)->firstOrFail();

        $this->grantPermissions($apprenantRole, [
            'index-widgetUtilisateur',
            'index-realisationProjet',
            'index-realisationTache',
            'index-realisationCompetence',
            'index-realisationModule',
            'index-profile',
        ]);
        $this->grantPermissions($formateurRole, [
            'index-widgetUtilisateur',
            'index-seanceFormation',
            'index-presence',
            'index-projet',
            'index-apprenant',
        ]);

        // 1. Apprenant : menu épuré sans entrée technique
        $apprenantUser = $this->createUserWithRoles('APP-' . $uid, [Role::APPRENANT_ROLE]);
        Auth::login($apprenantUser);
        $apprenantTree = $this->menuItemService->getSidebarTreeForUser($apprenantUser);
        $this->assertCount(1, $apprenantTree);
        $this->assertFalse($apprenantTree[0]['show_header']);
        $labels = collect($apprenantTree[0]['items'])->pluck('label')->all();
        $this->assertContains('Mes Projets', $labels);
        $this->assertContains('Mon Profil', $labels);
        $this->assertNotContains('Séances & Présences', $labels);

        // 2. Formateur : menu structuré par workflow métier
        $formateurUser = $this->createUserWithRoles('FRM-' . $uid, [Role::FORMATEUR_ROLE]);
        Auth::login($formateurUser);
        $formateurTree = $this->menuItemService->getSidebarTreeForUser($formateurUser);
        $this->assertCount(1, $formateurTree);
        $formateurLabels = collect($formateurTree[0]['items'])->pluck('label')->all();
        $this->assertContains('Séances & Présences', $formateurLabels);
        $this->assertContains('Projets & Tâches', $formateurLabels);

        // 3. Multi-rôles : Tous mes rôles (2 sections avec en-tête) puis isolé sur Apprenant (1 section sans en-tête)
        $multiUser = $this->createUserWithRoles('MUL-' . $uid, [Role::APPRENANT_ROLE, Role::FORMATEUR_ROLE]);
        Auth::login($multiUser);

        $multiTreeAll = $this->menuItemService->getSidebarTreeForUser($multiUser);
        $this->assertCount(2, $multiTreeAll);
        $this->assertTrue($multiTreeAll[0]['show_header']);
        $this->assertTrue($multiTreeAll[1]['show_header']);

        app(ActiveRoleService::class)->setActiveRole($multiUser, Role::APPRENANT_ROLE);
        $multiTreeIsolated = $this->menuItemService->getSidebarTreeForUser($multiUser);
        $this->assertCount(1, $multiTreeIsolated);
        $this->assertFalse($multiTreeIsolated[0]['show_header']);
        $this->assertSame(Role::APPRENANT_ROLE, $multiTreeIsolated[0]['role_name']);
    }

    public function test_menu_item_controller_crud_and_custom_endpoints_enforce_permissions(): void
    {
        $this->requireMenuItemsTable();

        $this->menuItemService->syncFromCode();

        $uid = Str::upper(Str::random(6));
        $apprenantUser = $this->createUserWithRoles('UNAUTH-' . $uid, [Role::APPRENANT_ROLE]);
        $adminUser = $this->createUserWithRoles('ADM-' . $uid, [Role::ADMIN_ROLE]);
        $adminRole = Role::where('name', Role::ADMIN_ROLE)->firstOrFail();
        $this->grantPermissions($adminRole, MenuItemService::ADMIN_PERMISSIONS);

        // Apprenant interdit
        $this->actingAs($apprenantUser)
            ->get(route('menuItems.index'))
            ->assertForbidden();

        // Admin autorisé (index HTML + JSON + store + inline + sync + generate + reorder + destroy)
        $this->actingAs($adminUser)
            ->get(route('menuItems.index'))
            ->assertOk()
            ->assertSee('Synchroniser depuis le code');

        $roleTarget = Role::where('name', Role::APPRENANT_ROLE)->firstOrFail();

        $storeRes = $this->actingAs($adminUser)
            ->postJson(route('menuItems.store'), [
                'role_id' => $roleTarget->id,
                'label' => 'Lien Custom ' . $uid,
                'icon' => 'fas fa-star',
                'route_name' => 'widgetUtilisateurs.index',
                'ordre' => 999,
                'is_active' => true,
                'is_custom' => true,
                'reference' => 'menu-test-custom-' . strtolower($uid),
            ]);
        $storeRes->assertCreated();
        $createdId = $storeRes->json('item.id');
        $this->assertNotNull($createdId);

        $this->actingAs($adminUser)
            ->postJson(route('menuItems.syncFromCode'))
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->actingAs($adminUser)
            ->postJson(route('menuItems.generateForRole'), ['role_id' => $roleTarget->id])
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->actingAs($adminUser)
            ->postJson(route('menuItems.reorder'), ['ordered_keys' => [$createdId]])
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->actingAs($adminUser)
            ->deleteJson(route('menuItems.destroy', ['menuItem' => $createdId]))
            ->assertOk()
            ->assertJsonPath('success', true);
    }

    public function test_menu_item_seeder_has_order_after_roles_and_is_idempotent(): void
    {
        $this->requireMenuItemsTable();

        $this->assertGreaterThan(1000, MenuItemSeeder::$order);

        $seeder = app(MenuItemSeeder::class);
        $seeder->run();
        $countAfterFirst = MenuItem::count();
        $this->assertGreaterThan(0, $countAfterFirst);

        $seeder->run();
        $countAfterSecond = MenuItem::count();
        $this->assertSame($countAfterFirst, $countAfterSecond);
    }
}
