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

    public function createApplication()
    {
        $app = parent::createApplication();

        if (!Schema::hasTable('menu_items') || !Schema::hasTable('roles') || !Schema::hasTable('sys_modules')) {
            config(['database.connections.mysql.database' => env('TEST_MIGRATED_DB', 'solicode_2026')]);
            DB::purge('mysql');
        }

        return $app;
    }

    protected function setUp(): void
    {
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
        $this->assertTrue(Route::has('menuItems.resetForRole'));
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
            static fn () => view('layouts.tw._sidebar')->render()
        );
        $this->assertStringContainsString(__('Core::dashboard.title'), $html);
    }

    public function test_sync_from_code_is_idempotent_updates_default_items_deactivates_removed_and_preserves_custom_edits(): void
    {
        $this->requireMenuItemsTable();

        $apprenantRole = Role::firstOrCreate(
            ['name' => Role::APPRENANT_ROLE, 'guard_name' => 'web'],
            ['reference' => Role::APPRENANT_ROLE]
        );

        // Simuler une ancienne base avec ancien libellé, anciennes entrées et personnalisation Admin
        MenuItem::updateOrCreate(
            ['reference' => 'menu:apprenant:mes-modules'],
            [
                'role_id' => $apprenantRole->id,
                'label' => 'Mes Modules',
                'icon' => 'fas fa-medal',
                'route_name' => 'realisationModules.index',
                'url_pattern' => 'admin/PkgApprentissage/realisationModules*',
                'permission_name' => 'index-realisationModule',
                'ordre' => 50,
                'is_active' => true,
                'is_custom' => false,
            ]
        );
        MenuItem::updateOrCreate(
            ['reference' => 'menu:apprenant:mes-competences'],
            [
                'role_id' => $apprenantRole->id,
                'label' => 'Mes Compétences',
                'icon' => 'fas fa-award',
                'route_name' => 'realisationCompetences.index',
                'url_pattern' => 'admin/PkgApprentissage/realisationCompetences*',
                'permission_name' => 'index-realisationCompetence',
                'ordre' => 40,
                'is_active' => true,
                'is_custom' => false,
            ]
        );
        MenuItem::updateOrCreate(
            ['reference' => 'menu:apprenant:mon-profil'],
            [
                'role_id' => $apprenantRole->id,
                'label' => 'Mon Profil',
                'icon' => 'fas fa-user-circle',
                'route_name' => 'profiles.index',
                'url_pattern' => 'admin/PkgAutorisation/profiles*',
                'permission_name' => 'index-profile',
                'ordre' => 60,
                'is_active' => true,
                'is_custom' => false,
            ]
        );

        // Entrée retirée mais marquée is_custom = true : doit rester active
        MenuItem::updateOrCreate(
            ['reference' => 'menu:apprenant:custom-admin-link'],
            [
                'role_id' => $apprenantRole->id,
                'label' => 'Lien Custom Admin',
                'icon' => 'fas fa-star',
                'route_name' => 'widgetUtilisateurs.index',
                'ordre' => 90,
                'is_active' => true,
                'is_custom' => true,
            ]
        );

        $firstSummary = $this->menuItemService->syncFromCode();
        $this->assertGreaterThan(0, $firstSummary['total']);
        $this->assertGreaterThanOrEqual(1, $firstSummary['updated']);
        $this->assertGreaterThanOrEqual(2, $firstSummary['deactivated']);

        // Vérifier que les permissions menuItem ont été créées et données à admin
        $adminRole = Role::where('name', Role::ADMIN_ROLE)->first();
        if ($adminRole) {
            foreach (MenuItemService::ADMIN_PERMISSIONS as $perm) {
                $this->assertTrue($adminRole->hasPermissionTo($perm));
            }
        }

        // Vérifier l'attribution automatique de index-realisationModule au rôle apprenant
        $this->assertTrue($apprenantRole->fresh('permissions')->hasPermissionTo('index-realisationModule'));

        // Vérifier la mise à jour du libellé et de l'ordre + désactivation des anciennes entrées
        $mesModules = MenuItem::where('reference', 'menu:apprenant:mes-modules')->firstOrFail();
        $this->assertSame('Mes notes et Modules', $mesModules->label);
        $this->assertSame(40, (int) $mesModules->ordre);
        $this->assertTrue((bool) $mesModules->is_active);

        $mesCompetences = MenuItem::where('reference', 'menu:apprenant:mes-competences')->firstOrFail();
        $this->assertFalse((bool) $mesCompetences->is_active);

        $monProfil = MenuItem::where('reference', 'menu:apprenant:mon-profil')->firstOrFail();
        $this->assertFalse((bool) $monProfil->is_active);

        $customLink = MenuItem::where('reference', 'menu:apprenant:custom-admin-link')->firstOrFail();
        $this->assertTrue((bool) $customLink->is_active);
        $this->assertTrue((bool) $customLink->is_custom);

        // Personnalisation Admin d'une entrée existante via update() sans préciser is_custom
        $dashboardApprenant = MenuItem::where('reference', 'menu:apprenant:dashboard')->firstOrFail();
        $this->menuItemService->update($dashboardApprenant->id, [
            'label' => 'Mon Accueil Personnalisé',
            'is_active' => false,
        ]);
        $dashboardApprenant->refresh();
        $this->assertTrue((bool) $dashboardApprenant->is_custom);

        // Édition inline sans préciser is_custom : bascule aussi is_custom = true
        $adminUser = $this->createUserWithRoles('INLINE-' . Str::upper(Str::random(5)), [Role::ADMIN_ROLE]);
        Auth::login($adminUser);
        $mesProjets = MenuItem::where('reference', 'menu:apprenant:mes-projets')->firstOrFail();
        $this->menuItemService->applyInlinePatch($mesProjets, ['label' => 'Projets Custom']);
        $mesProjets->refresh();
        $this->assertTrue((bool) $mesProjets->is_custom);
        $this->assertSame('Projets Custom', $mesProjets->label);

        // Deuxième sync : 0 création, 0 mise à jour, 0 désactivation, 0 écrasement des lignes is_custom = true
        $secondSummary = $this->menuItemService->syncFromCode();
        $this->assertSame(0, $secondSummary['created']);
        $this->assertSame(0, $secondSummary['updated']);
        $this->assertSame(0, $secondSummary['deactivated']);
        $this->assertGreaterThan(0, $secondSummary['existing']);

        $dashboardApprenant->refresh();
        $this->assertSame('Mon Accueil Personnalisé', $dashboardApprenant->label);
        $this->assertFalse((bool) $dashboardApprenant->is_active);
        $mesProjets->refresh();
        $this->assertSame('Projets Custom', $mesProjets->label);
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
            'index-realisationQcm',
        ]);
        $this->grantPermissions($formateurRole, [
            'index-widgetUtilisateur',
            'index-seanceFormation',
            'index-presence',
            'index-projet',
            'index-apprenant',
        ]);

        // 1. Apprenant : 5 entrées épurées (inclut Mes notes et Modules + Mes QCMs, sans doublon Gestion des QCM)
        $apprenantUser = $this->createUserWithRoles('APP-' . $uid, [Role::APPRENANT_ROLE]);
        Auth::login($apprenantUser);
        $apprenantTree = $this->menuItemService->getSidebarTreeForUser($apprenantUser);
        $this->assertCount(1, $apprenantTree);
        $this->assertFalse($apprenantTree[0]['show_header']);
        $labels = collect($apprenantTree[0]['items'])->pluck('label')->all();
        $this->assertSame([
            'Tableau de bord',
            'Mes Projets',
            'Mes Tâches',
            'Mes notes et Modules',
            'Mes QCMs',
        ], $labels);
        $this->assertNotContains('Gestion des QCM', $labels);
        $this->assertNotContains('Mes Compétences', $labels);
        $this->assertNotContains('Mon Profil', $labels);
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
        $this->assertSame([
            'Tableau de bord',
            'Mes Projets',
            'Mes Tâches',
            'Mes notes et Modules',
            'Mes QCMs',
        ], collect($multiTreeIsolated[0]['items'])->pluck('label')->all());
    }

    public function test_left_navbar_is_simplified_for_apprenant_role_only(): void
    {
        $uid = Str::upper(Str::random(6));
        $apprenantRole = Role::firstOrCreate(
            ['name' => Role::APPRENANT_ROLE, 'guard_name' => 'web'],
            ['reference' => Role::APPRENANT_ROLE]
        );
        $formateurRole = Role::firstOrCreate(
            ['name' => Role::FORMATEUR_ROLE, 'guard_name' => 'web'],
            ['reference' => Role::FORMATEUR_ROLE]
        );

        $this->grantPermissions($apprenantRole, [
            'index-widgetUtilisateur',
            'index-realisationProjet',
            'index-realisationTache',
            'index-realisationModule',
        ]);
        $this->grantPermissions($formateurRole, [
            'index-widgetUtilisateur',
            'index-projet',
            'index-realisationProjet',
            'index-realisationTache',
            'index-realisationModule',
            'index-apprenant',
        ]);

        $activeRoleService = app(ActiveRoleService::class);

        // 1. Apprenant seul : sidebar ActiveUI avec libellés simples
        $apprenantUser = $this->createUserWithRoles('NAV-APP-' . $uid, [Role::APPRENANT_ROLE]);
        Auth::login($apprenantUser);
        $apprenantHtml = $activeRoleService->withUiScope(
            static fn () => view('layouts.tw._sidebar')->render()
        );
        $this->assertStringContainsString('fas fa-home', $apprenantHtml);
        $this->assertStringContainsString(route('dashboard.index'), $apprenantHtml);
        $this->assertStringContainsString('Tableau de bord', $apprenantHtml);
        $this->assertStringContainsString(route('realisationProjets.index'), $apprenantHtml);
        $this->assertStringContainsString('Mes Projets', $apprenantHtml);
        $this->assertStringContainsString(route('realisationTaches.index'), $apprenantHtml);
        $this->assertStringContainsString('Mes Tâches', $apprenantHtml);
        $this->assertStringContainsString(route('realisationModules.index'), $apprenantHtml);
        $this->assertStringContainsString('Mes notes et Modules', $apprenantHtml);
        $this->assertStringNotContainsString(route('projets.index'), $apprenantHtml);
        $this->assertStringNotContainsString(route('apprenants.index'), $apprenantHtml);

        // 2. Formateur : conserve ses raccourcis et libellés standards
        $formateurUser = $this->createUserWithRoles('NAV-FRM-' . $uid, [Role::FORMATEUR_ROLE]);
        Auth::login($formateurUser);
        $formateurHtml = $activeRoleService->withUiScope(
            static fn () => view('layouts.tw._sidebar')->render()
        );
        $this->assertStringContainsString(route('projets.index'), $formateurHtml);
        $this->assertStringContainsString(route('realisationProjets.index'), $formateurHtml);
        $this->assertStringContainsString(route('realisationTaches.index'), $formateurHtml);
        $this->assertStringContainsString(route('realisationModules.index'), $formateurHtml);
        $this->assertStringNotContainsString('Mes notes et Modules', $formateurHtml);
        $this->assertStringContainsString(route('apprenants.index'), $formateurHtml);

        // 3. Multi-rôles : "Tous mes rôles" garde la navigation formateur, puis isolé "apprenant" affiche le menu simplifié
        $multiUser = $this->createUserWithRoles('NAV-MUL-' . $uid, [Role::APPRENANT_ROLE, Role::FORMATEUR_ROLE]);
        Auth::login($multiUser);
        $multiAllHtml = $activeRoleService->withUiScope(
            static fn () => view('layouts.tw._sidebar')->render()
        );
        $this->assertStringContainsString(route('projets.index'), $multiAllHtml);
        $this->assertStringContainsString(route('realisationProjets.index'), $multiAllHtml);
        $this->assertStringContainsString(route('apprenants.index'), $multiAllHtml);

        $activeRoleService->setActiveRole($multiUser, Role::APPRENANT_ROLE);
        $multiApprenantHtml = $activeRoleService->withUiScope(
            static fn () => view('layouts.tw._sidebar')->render()
        );
        $this->assertStringContainsString(route('dashboard.index'), $multiApprenantHtml);
        $this->assertStringContainsString(route('realisationProjets.index'), $multiApprenantHtml);
        $this->assertStringContainsString(route('realisationTaches.index'), $multiApprenantHtml);
        $this->assertStringContainsString(route('realisationModules.index'), $multiApprenantHtml);
        $this->assertStringContainsString('Mes notes et Modules', $multiApprenantHtml);
        $this->assertStringNotContainsString(route('projets.index'), $multiApprenantHtml);
        $this->assertStringNotContainsString(route('apprenants.index'), $multiApprenantHtml);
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

        // Admin autorisé (index HTML + JSON + store + inline + sync + generate + reset + reorder + destroy)
        $indexViewSource = file_get_contents(base_path('modules/Core/resources/views/menuItem/_index.blade.php'));
        $this->assertNotFalse($indexViewSource);
        $this->assertStringNotContainsString('<x-guide-aide-button', $indexViewSource);

        $tableViewSource = file_get_contents(base_path('modules/Core/resources/views/menuItem/_table.blade.php'));
        $this->assertNotFalse($tableViewSource);
        $this->assertStringContainsString('{{-- Gapp v3 --}}', $tableViewSource);
        $this->assertStringContainsString("@include('Core::menuItem.custom.columns.menu_principal')", $tableViewSource);

        $this->actingAs($adminUser)
            ->get(route('menuItems.index'))
            ->assertOk()
            ->assertSee('id="btn-init-role-menus"', false)
            ->assertSee('Initialiser')
            ->assertSee('id="menu-item-init-modal"', false)
            ->assertSee('id="menu-item-init-reset-custom"', false)
            ->assertDontSee('id="btn-update-role-menus"', false)
            ->assertDontSee('id="btn-reset-menu-for-role"', false)
            ->assertDontSee('Mettre à jour les écrans')
            ->assertDontSee('Découvrir')
            ->assertDontSee('data-guide-button="inline"', false)
            ->assertDontSee("toggleSort('icon')", false)
            ->assertDontSee("toggleSort('route_name')", false)
            ->assertDontSee("toggleSort('permission_name')", false)
            ->assertSee('fas fa-sitemap mr-1', false)
            ->assertSee('fas fa-key mr-1', false)
            ->assertSee('Général')
            ->assertSee('entityFormModal', false)
            ->assertSee('openBulkEdit()', false)
            ->assertSee('x-model="bulkFields"', false)
            ->assertSee('inlineEdit.value = true; commitInlineEdit()', false)
            ->assertSee('openShow(item)', false)
            ->assertSee('openEdit(item)', false)
            ->assertSee('deleteItem(item)', false);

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

        $syncRes = $this->actingAs($adminUser)
            ->postJson(route('menuItems.syncFromCode'))
            ->assertOk()
            ->assertJsonPath('success', true);
        $this->assertStringContainsString('Menus initialisés pour tous les rôles', (string) $syncRes->json('message'));

        $resetAllRes = $this->actingAs($adminUser)
            ->postJson(route('menuItems.syncFromCode'), ['reset_custom' => true])
            ->assertOk()
            ->assertJsonPath('success', true);
        $this->assertStringContainsString("Menus d'origine rétablis pour tous les rôles", (string) $resetAllRes->json('message'));

        $genRes = $this->actingAs($adminUser)
            ->postJson(route('menuItems.generateForRole'), ['role_id' => $roleTarget->id])
            ->assertOk()
            ->assertJsonPath('success', true);
        $this->assertStringContainsString('Écrans mis à jour pour ' . $roleTarget->name, (string) $genRes->json('message'));
        $this->assertStringContainsString('en masqué', (string) $genRes->json('message'));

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

    public function test_update_validates_parent_id_preserves_route_params_and_validates_json(): void
    {
        $this->requireMenuItemsTable();
        $this->menuItemService->syncFromCode();

        $uid = Str::upper(Str::random(6));
        $adminUser = $this->createUserWithRoles('UPD-' . $uid, [Role::ADMIN_ROLE]);
        $adminRole = Role::where('name', Role::ADMIN_ROLE)->firstOrFail();
        $this->grantPermissions($adminRole, MenuItemService::ADMIN_PERMISSIONS);

        $evaluateurRole = Role::where('name', Role::EVALUATEUR_ROLE)->firstOrFail();
        $formateurRole = Role::where('name', Role::FORMATEUR_ROLE)->firstOrFail();

        $monProfil = MenuItem::where('reference', 'menu:evaluateur:mon-profil')->firstOrFail();
        $this->assertEquals(['modal' => 'edit', 'id' => '{auth_profile_id}'], $monProfil->route_params);

        // 1. PUT partiel sans route_params ni is_active : préserve route_params et is_active = true
        $this->actingAs($adminUser)
            ->putJson(route('menuItems.update', ['menuItem' => $monProfil->id]), [
                'label' => 'Mon Profil Modifié',
            ])
            ->assertOk()
            ->assertJsonPath('success', true);

        $monProfil->refresh();
        $this->assertSame('Mon Profil Modifié', $monProfil->label);
        $this->assertTrue((bool) $monProfil->is_active);
        $this->assertEquals(['modal' => 'edit', 'id' => '{auth_profile_id}'], $monProfil->route_params);

        // 2. Refus si parent_id === id
        $this->actingAs($adminUser)
            ->putJson(route('menuItems.update', ['menuItem' => $monProfil->id]), [
                'parent_id' => $monProfil->id,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['parent_id']);

        // 3. Refus si parent appartient à un autre rôle
        $formateurGroup = MenuItem::where('role_id', $formateurRole->id)->whereNull('parent_id')->firstOrFail();
        $this->actingAs($adminUser)
            ->putJson(route('menuItems.update', ['menuItem' => $monProfil->id]), [
                'parent_id' => $formateurGroup->id,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['parent_id']);

        // 4. Refus si parent est lui-même un sous-menu (non racine)
        $formateurChild = MenuItem::where('role_id', $formateurRole->id)->whereNotNull('parent_id')->firstOrFail();
        $formateurDashboard = MenuItem::where('reference', 'menu:formateur:dashboard')->firstOrFail();
        $this->actingAs($adminUser)
            ->putJson(route('menuItems.update', ['menuItem' => $formateurDashboard->id]), [
                'parent_id' => $formateurChild->id,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['parent_id']);

        // 5. Refus si route_params est un JSON invalide
        $this->actingAs($adminUser)
            ->putJson(route('menuItems.update', ['menuItem' => $monProfil->id]), [
                'route_params' => '{invalid-json',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['route_params']);

        // 6. Succès avec route_params JSON valide
        $this->actingAs($adminUser)
            ->putJson(route('menuItems.update', ['menuItem' => $monProfil->id]), [
                'role_id' => $evaluateurRole->id,
                'label' => 'Mon Profil JSON',
                'route_params' => '{"action":"show","id":"{auth_id}"}',
            ])
            ->assertOk();

        $this->assertEquals(['action' => 'show', 'id' => '{auth_id}'], $monProfil->fresh()->route_params);
    }

    public function test_sync_from_code_for_single_role_does_not_affect_other_roles(): void
    {
        $this->requireMenuItemsTable();
        $this->menuItemService->syncFromCode();

        $uid = Str::upper(Str::random(6));
        $adminUser = $this->createUserWithRoles('SYNC1-' . $uid, [Role::ADMIN_ROLE]);
        $adminRole = Role::where('name', Role::ADMIN_ROLE)->firstOrFail();
        $this->grantPermissions($adminRole, MenuItemService::ADMIN_PERMISSIONS);

        $apprenantRole = Role::where('name', Role::APPRENANT_ROLE)->firstOrFail();
        $formateurRole = Role::where('name', Role::FORMATEUR_ROLE)->firstOrFail();

        MenuItem::where('reference', 'menu:apprenant:mes-projets')->delete();
        MenuItem::where('reference', 'menu:formateur:projets')->delete();

        $this->actingAs($adminUser)
            ->postJson(route('menuItems.syncFromCode'), ['role_id' => $apprenantRole->id])
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertNotNull(MenuItem::where('reference', 'menu:apprenant:mes-projets')->first());
        $this->assertNull(MenuItem::where('reference', 'menu:formateur:projets')->first());
    }

    public function test_generate_for_role_on_explicit_roles_creates_extra_routes_inactive_without_duplicates(): void
    {
        $this->requireMenuItemsTable();

        $uid = Str::upper(Str::random(6));
        $apprenantRole = Role::where('name', Role::APPRENANT_ROLE)->firstOrFail();
        $formateurRole = Role::where('name', Role::FORMATEUR_ROLE)->firstOrFail();

        MenuItem::whereIn('role_id', [$apprenantRole->id, $formateurRole->id])->delete();
        $this->menuItemService->syncFromCode();

        $this->grantPermissions($apprenantRole, [
            'index-widgetUtilisateur',
            'index-realisationProjet',
            'index-realisationTache',
            'index-realisationModule',
            'index-realisationQcm',
            'index-presence',
        ]);
        $this->grantPermissions($formateurRole, [
            'index-widgetUtilisateur',
            'index-seanceFormation',
            'index-presence',
            'index-projet',
            'index-role',
        ]);

        $createdApp = $this->menuItemService->generateForRole($apprenantRole);
        $this->assertGreaterThanOrEqual(2, $createdApp);

        // Zéro doublon avec MenuRegistry
        $this->assertSame(
            1,
            MenuItem::where('role_id', $apprenantRole->id)->where('route_name', 'realisationProjets.index')->count()
        );
        $this->assertSame(
            1,
            MenuItem::where('role_id', $apprenantRole->id)->where('route_name', 'widgetUtilisateurs.index')->count()
        );

        // Route découverte hors MenuRegistry créée inactive avec son groupe inactif
        $extraPresence = MenuItem::where('role_id', $apprenantRole->id)->where('route_name', 'presences.index')->firstOrFail();
        $this->assertFalse((bool) $extraPresence->is_active);
        $extraGroup = MenuItem::findOrFail($extraPresence->parent_id);
        $this->assertFalse((bool) $extraGroup->is_active);

        // Sidebar apprenant inchangée (5 entrées)
        $apprenantUser = $this->createUserWithRoles('GEN-APP-' . $uid, [Role::APPRENANT_ROLE]);
        Auth::login($apprenantUser);
        $tree = $this->menuItemService->getSidebarTreeForUser($apprenantUser);
        $this->assertCount(1, $tree);
        $this->assertSame([
            'Tableau de bord',
            'Mes Projets',
            'Mes Tâches',
            'Mes notes et Modules',
            'Mes QCMs',
        ], collect($tree[0]['items'])->pluck('label')->all());

        // Formateur : route hors MenuRegistry créée inactive sans doublon
        $createdFrm = $this->menuItemService->generateForRole($formateurRole);
        $this->assertGreaterThanOrEqual(2, $createdFrm);
        $extraRoleItem = MenuItem::where('role_id', $formateurRole->id)->where('route_name', 'roles.index')->firstOrFail();
        $this->assertFalse((bool) $extraRoleItem->is_active);
        $this->assertSame(
            1,
            MenuItem::where('role_id', $formateurRole->id)->where('route_name', 'projets.index')->count()
        );
    }

    public function test_reset_role_from_code_and_auto_activation_of_inactive_parent(): void
    {
        $this->requireMenuItemsTable();
        $this->menuItemService->syncFromCode();

        $uid = Str::upper(Str::random(6));
        $adminUser = $this->createUserWithRoles('RST-' . $uid, [Role::ADMIN_ROLE]);
        $adminRole = Role::where('name', Role::ADMIN_ROLE)->firstOrFail();
        $this->grantPermissions($adminRole, MenuItemService::ADMIN_PERMISSIONS);

        $apprenantRole = Role::where('name', Role::APPRENANT_ROLE)->firstOrFail();

        // Personnalisation d'une entrée MenuRegistry
        $dashboard = MenuItem::where('reference', 'menu:apprenant:dashboard')->firstOrFail();
        $this->menuItemService->update($dashboard->id, [
            'label' => 'Accueil Custom',
            'is_active' => false,
        ]);

        // Création d'un groupe inactif + sous-menu inactif hors MenuRegistry
        $inactiveGroup = MenuItem::create([
            'role_id' => $apprenantRole->id,
            'label' => 'Groupe Découvert',
            'icon' => 'fas fa-folder',
            'ordre' => 200,
            'is_active' => false,
            'is_custom' => false,
            'reference' => 'menu:apprenant:group:decouvert-' . strtolower($uid),
        ]);
        $inactiveChild = MenuItem::create([
            'role_id' => $apprenantRole->id,
            'parent_id' => $inactiveGroup->id,
            'label' => 'Sous-menu Découvert',
            'icon' => 'fas fa-circle',
            'route_name' => 'presences.index',
            'ordre' => 201,
            'is_active' => false,
            'is_custom' => false,
            'reference' => 'menu:apprenant:decouvert-child-' . strtolower($uid),
        ]);

        // Activer le sous-menu inactif via applyInlinePatch : active aussi le parent
        Auth::login($adminUser);
        $this->menuItemService->applyInlinePatch($inactiveChild, ['is_active' => true]);
        $this->assertTrue((bool) $inactiveChild->fresh()->is_active);
        $this->assertTrue((bool) $inactiveGroup->fresh()->is_active);

        // Réinitialisation du rôle apprenant via endpoint
        $resetRes = $this->actingAs($adminUser)
            ->postJson(route('menuItems.resetForRole'), ['role_id' => $apprenantRole->id])
            ->assertOk()
            ->assertJsonPath('success', true);
        $this->assertSame("Menu d'origine rétabli pour {$apprenantRole->name}.", $resetRes->json('message'));

        $dashboard->refresh();
        $this->assertSame('Tableau de bord', $dashboard->label);
        $this->assertTrue((bool) $dashboard->is_active);
        $this->assertFalse((bool) $dashboard->is_custom);

        $this->assertFalse((bool) $inactiveGroup->fresh()->is_active);
        $this->assertFalse((bool) $inactiveChild->fresh()->is_active);

        // Rôle personnalisé absent de MenuRegistry : refus propre
        $customRole = Role::create([
            'name' => 'custom-no-reset-' . strtolower($uid),
            'guard_name' => 'web',
            'reference' => 'custom-no-reset-' . strtolower($uid),
        ]);
        $this->actingAs($adminUser)
            ->postJson(route('menuItems.resetForRole'), ['role_id' => $customRole->id])
            ->assertStatus(400)
            ->assertJsonPath('success', false);
    }

    public function test_menu_item_inline_boolean_edit_bulk_update_and_edit_payload_work(): void
    {
        $this->requireMenuItemsTable();
        $this->menuItemService->syncFromCode();

        $uid = Str::upper(Str::random(6));
        $adminUser = $this->createUserWithRoles('V3-' . $uid, [Role::ADMIN_ROLE]);
        $adminRole = Role::where('name', Role::ADMIN_ROLE)->firstOrFail();
        $this->grantPermissions($adminRole, MenuItemService::ADMIN_PERMISSIONS);

        $evaluateurRole = Role::where('name', Role::EVALUATEUR_ROLE)->firstOrFail();
        $apprenantRole = Role::where('name', Role::APPRENANT_ROLE)->firstOrFail();

        $monProfil = MenuItem::where('reference', 'menu:evaluateur:mon-profil')->firstOrFail();
        $editPayload = $this->actingAs($adminUser)
            ->getJson(route('menuItems.edit', ['menuItem' => $monProfil->id]))
            ->assertOk()
            ->json('item.route_params');
        $this->assertIsString($editPayload);
        $this->assertEquals(['modal' => 'edit', 'id' => '{auth_profile_id}'], json_decode($editPayload, true));

        $itemA = MenuItem::create([
            'role_id' => $apprenantRole->id,
            'label' => 'Test Inline A ' . $uid,
            'icon' => 'fas fa-circle',
            'ordre' => 910,
            'is_active' => false,
            'is_custom' => false,
            'reference' => 'menu-test-inline-a-' . strtolower($uid),
        ]);
        $itemB = MenuItem::create([
            'role_id' => $apprenantRole->id,
            'label' => 'Test Inline B ' . $uid,
            'icon' => 'fas fa-circle',
            'ordre' => 911,
            'is_active' => false,
            'is_custom' => false,
            'reference' => 'menu-test-inline-b-' . strtolower($uid),
        ]);

        // Inline boolean PATCH Non -> Oui puis Oui -> Non
        $this->actingAs($adminUser)
            ->patchJson(route('menuItems.patchInline', ['id' => $itemA->id]), [
                'changes' => ['is_active' => true],
            ])
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('item.is_active', true);

        $itemA->refresh();
        $this->assertTrue((bool) $itemA->is_active);
        $this->assertTrue((bool) $itemA->is_custom);

        $this->actingAs($adminUser)
            ->patchJson(route('menuItems.patchInline', ['id' => $itemA->id]), [
                'changes' => ['is_active' => false],
            ])
            ->assertOk()
            ->assertJsonPath('item.is_active', false);

        $this->assertFalse((bool) $itemA->fresh()->is_active);

        // Bulk Edit sur is_active sans fournir role_id ni label
        $this->actingAs($adminUser)
            ->postJson(route('menuItems.bulkUpdate'), [
                'menuItem_ids' => [$itemA->id, $itemB->id],
                'fields_modifiables' => ['is_active'],
                'is_active' => true,
            ])
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertTrue((bool) $itemA->fresh()->is_active);
        $this->assertTrue((bool) $itemB->fresh()->is_active);
    }

    public function test_discover_module_index_entries_excludes_embedded_crud_controllers(): void
    {
        Route::get('admin/PkgTestEmbedded/embeddedDemos', [EmbeddedCrudMenuFixtureController::class, 'index'])
            ->name('embeddedDemos.index');
        Route::get('admin/PkgTestEmbedded/businessDemos', [BusinessOnlyMenuFixtureController::class, 'index'])
            ->name('businessDemos.index');
        Route::get('admin/PkgTestEmbedded/noneDemos', [NoneMenuFixtureController::class, 'index'])
            ->name('noneDemos.index');
        Route::get('admin/PkgTestEmbedded/customPageDemos', [CustomPageMenuFixtureController::class, 'index'])
            ->name('customPageDemos.index');
        Route::get('admin/PkgTestEmbedded/fullDemos', [FullCrudMenuFixtureController::class, 'index'])
            ->name('fullDemos.index');

        $discovered = MenuRegistry::discoverModuleIndexEntries();
        $pkgEntries = collect($discovered['PkgTestEmbedded'] ?? []);

        $this->assertTrue($pkgEntries->contains('route_name', 'fullDemos.index'));
        $this->assertFalse($pkgEntries->contains('route_name', 'embeddedDemos.index'));
        $this->assertFalse($pkgEntries->contains('route_name', 'businessDemos.index'));
        $this->assertFalse($pkgEntries->contains('route_name', 'noneDemos.index'));
        $this->assertFalse($pkgEntries->contains('route_name', 'customPageDemos.index'));

        $widgetEntries = collect($discovered['PkgWidgets'] ?? []);
        $this->assertFalse($widgetEntries->contains('route_name', 'widgetUtilisateurs.groupeDashboard.index'));
    }

    public function test_root_menu_is_organized_by_package_in_logical_order_with_only_full_crud_and_cleans_stale_items(): void
    {
        $this->requireMenuItemsTable();

        $rootEntries = collect(MenuRegistry::forRole('root'));
        $this->assertSame('menu:root:dashboard', $rootEntries->first()['reference'] ?? null);
        $this->assertFalse($rootEntries->contains('route_name', 'widgetUtilisateurs.groupeDashboard.index'));
        $this->assertFalse($rootEntries->contains('route_name', 'articles.index'));
        $this->assertFalse($rootEntries->contains('route_name', 'categories.index'));
        $this->assertFalse($rootEntries->contains('route_name', 'tags.index'));
        $this->assertSame(1, $rootEntries->where('route_name', 'widgetUtilisateurs.index')->count());
        $this->assertTrue($rootEntries->contains('route_name', 'vsDirectives.index'));
        $this->assertTrue($rootEntries->contains('route_name', 'roles.permissionsMatrix'));

        $groupSlugs = $rootEntries
            ->whereNull('parent_reference')
            ->whereNull('route_name')
            ->pluck('sys_module_slug')
            ->values()
            ->all();
        $this->assertSame('PkgWidgets', $groupSlugs[0] ?? null);
        $this->assertSame('PkgGapp', $groupSlugs[count($groupSlugs) - 1] ?? null);
        $this->assertLessThan(
            array_search('PkgAutorisation', $groupSlugs, true),
            array_search('PkgFormation', $groupSlugs, true)
        );
        $this->assertLessThan(
            array_search('Core', $groupSlugs, true),
            array_search('PkgAutorisation', $groupSlugs, true)
        );

        $rootRole = Role::firstOrCreate(['name' => 'root', 'guard_name' => 'web'], ['reference' => 'root']);
        $this->menuItemService->syncFromCode($rootRole);

        $widgetsGroup = MenuItem::where('reference', 'menu:root:group:pkgwidgets')->firstOrFail();
        $staleNonCrud = MenuItem::updateOrCreate(
            ['reference' => 'menu:root:widgetutilisateursgroupedashboardindex'],
            [
                'role_id' => $rootRole->id,
                'parent_id' => $widgetsGroup->id,
                'label' => 'Paramétrage Dashboard',
                'icon' => 'fas fa-sliders-h',
                'route_name' => 'widgetUtilisateurs.groupeDashboard.index',
                'ordre' => 990,
                'is_active' => true,
                'is_custom' => true,
            ]
        );
        $staleBlogGroup = MenuItem::updateOrCreate(
            ['reference' => 'menu:root:group:pkgblog'],
            [
                'role_id' => $rootRole->id,
                'parent_id' => null,
                'label' => 'Blog',
                'icon' => 'fas fa-folder',
                'ordre' => 995,
                'is_active' => true,
                'is_custom' => true,
            ]
        );
        $staleBlogChild = MenuItem::updateOrCreate(
            ['reference' => 'menu:root:articlesindex'],
            [
                'role_id' => $rootRole->id,
                'parent_id' => $staleBlogGroup->id,
                'label' => 'Articles',
                'icon' => 'fas fa-circle',
                'route_name' => 'articles.index',
                'ordre' => 996,
                'is_active' => true,
                'is_custom' => true,
            ]
        );
        $manualCustomLink = MenuItem::updateOrCreate(
            ['reference' => 'menu-custom-root-bookmark'],
            [
                'role_id' => $rootRole->id,
                'parent_id' => null,
                'label' => 'Raccourci Manuel',
                'icon' => 'fas fa-star',
                'route_name' => 'core.guides.index',
                'ordre' => 999,
                'is_active' => true,
                'is_custom' => true,
            ]
        );

        $this->menuItemService->syncFromCode($rootRole);

        $this->assertFalse((bool) $staleNonCrud->fresh()->is_active);
        $this->assertFalse((bool) $staleBlogChild->fresh()->is_active);
        $this->assertFalse((bool) $staleBlogGroup->fresh()->is_active);
        $this->assertTrue((bool) MenuItem::where('reference', 'menu:root:dashboard')->value('is_active'));
        $this->assertTrue((bool) $manualCustomLink->fresh()->is_active);

        $uid = Str::upper(Str::random(6));
        $rootUser = $this->createUserWithRoles('RT-ORG-' . $uid, ['root']);
        Auth::login($rootUser);
        $rootTree = $this->menuItemService->getSidebarTreeForUser($rootUser);
        $rootItems = collect($rootTree[0]['items'] ?? []);

        $this->assertFalse($rootItems->contains('label', 'Blog'));
        $widgetsSection = $rootItems->firstWhere('label', 'Widgets');
        $this->assertNotNull($widgetsSection);
        $widgetsChildrenRoutes = collect($widgetsSection['children'] ?? [])->pluck('label')->all();
        $this->assertNotContains('Paramétrage Dashboard', $widgetsChildrenRoutes);
        $this->assertContains('Widgets', $widgetsChildrenRoutes);
        $this->assertContains('Widgets utilisateur', $widgetsChildrenRoutes);
        $this->assertCount(2, $widgetsChildrenRoutes);
    }

    public function test_gapp_menu_has_no_studio_duplicate_cleans_legacy_routes_and_exposes_yaml_cruds(): void
    {
        $this->requireMenuItemsTable();

        // 1. MenuRegistry ne contient aucun doublon StudioWorkspace, aucune route Studio V1 ni ancienne route SQL e_*
        $registry = MenuRegistry::all();
        foreach (['root', Role::ADMIN_ROLE, Role::GAPP_ROLE] as $roleKey) {
            $entries = collect($registry[$roleKey] ?? []);
            $this->assertFalse($entries->contains('label', 'StudioWorkspace'), "Doublon StudioWorkspace trouvé pour {$roleKey}");
            $this->assertFalse($entries->contains('route_name', 'eModels.index'), "Route legacy eModels.index trouvée pour {$roleKey}");
            $this->assertSame(0, $entries->where('route_name', 'gappStudio.index')->count(), "Gapp Studio V1 ne doit plus exister pour {$roleKey}");
            $expectedVsDirectives = in_array($roleKey, ['root', Role::GAPP_ROLE], true) ? 1 : 0;
            $this->assertSame($expectedVsDirectives, $entries->where('route_name', 'vsDirectives.index')->count(), "Nombre de VS Directives inattendu pour {$roleKey}");
            $this->assertTrue($entries->contains('route_name', 'gappPackages.index'));
            $this->assertTrue($entries->contains('route_name', 'gappEntities.index'));
            $this->assertTrue($entries->contains('route_name', 'gappAppliedDirectives.index'));
            $this->assertTrue($entries->contains('route_name', 'gappMixins.index'));
            $this->assertTrue($entries->contains('route_name', 'catalogueDirectives.index'));
            if (in_array($roleKey, ['root', Role::GAPP_ROLE], true)) {
                $this->assertTrue($entries->contains('route_name', 'ficheIaDirectives.index'));
            }
        }

        // 2. Simuler des lignes obsolètes actives pour root et gapp (ex. ancien Gapp Studio V1)
        $rootRole = Role::firstOrCreate(['name' => 'root', 'guard_name' => 'web'], ['reference' => 'root']);
        $gappRole = Role::firstOrCreate(['name' => Role::GAPP_ROLE, 'guard_name' => 'web'], ['reference' => Role::GAPP_ROLE]);

        MenuItem::updateOrCreate(
            ['reference' => 'menu:root:gappstudioindex'],
            [
                'role_id' => $rootRole->id,
                'label' => 'StudioWorkspace',
                'icon' => 'fas fa-circle',
                'route_name' => 'gappStudio.index',
                'permission_name' => 'index-studioWorkspace',
                'ordre' => 50,
                'is_active' => true,
                'is_custom' => false,
            ]
        );
        MenuItem::updateOrCreate(
            ['reference' => 'menu:root:emodelsindex'],
            [
                'role_id' => $rootRole->id,
                'label' => 'Entités',
                'icon' => 'fas fa-table',
                'route_name' => 'eModels.index',
                'permission_name' => 'index-eModel',
                'ordre' => 51,
                'is_active' => true,
                'is_custom' => false,
            ]
        );

        // 3. Synchronisation -> désactive les anciennes entrées et accorde les permissions Gapp
        $this->menuItemService->syncFromCode();

        $this->assertFalse((bool) MenuItem::where('reference', 'menu:root:gappstudioindex')->value('is_active'));
        $this->assertFalse((bool) MenuItem::where('reference', 'menu:root:emodelsindex')->value('is_active'));
        $this->assertTrue($gappRole->fresh('permissions')->hasPermissionTo('index-catalogueDirective'));
        $this->assertTrue($gappRole->fresh('permissions')->hasPermissionTo('index-gappEntity'));
        $this->assertTrue($gappRole->fresh('permissions')->hasPermissionTo('index-gappPackage'));
        $this->assertTrue($gappRole->fresh('permissions')->hasPermissionTo('index-gappAppliedDirective'));
        $this->assertTrue($gappRole->fresh('permissions')->hasPermissionTo('index-gappMixin'));
        $this->assertTrue($gappRole->fresh('permissions')->hasPermissionTo('index-ficheIaDirective'));

        // 4. Rôle gapp : menu direct complet (VS Directives + 6 CRUDs YAML Gapp)
        $this->grantPermissions($gappRole, ['index-widgetUtilisateur', 'index-profile']);
        $uid = Str::upper(Str::random(6));
        $gappUser = $this->createUserWithRoles('GAPP-' . $uid, [Role::GAPP_ROLE]);
        Auth::login($gappUser);

        $gappTree = $this->menuItemService->getSidebarTreeForUser($gappUser);
        $this->assertCount(1, $gappTree);
        $gappLabels = collect($gappTree[0]['items'])->pluck('label')->all();
        $this->assertSame([
            'Tableau de bord',
            'VS Directives',
            'Packages Gapp',
            'Entités Gapp',
            'Attributs',
            'Relations',
            'Directives appliquées',
            'Mixins Gapp',
            'Catalogue de Directives',
            'Fiches IA Directives',
            'Mon Profil',
        ], $gappLabels);

        // 5. Rôle root : groupe Gapp contient VS Directives + les 8 CRUDs YAML Gapp (sans Studio V1)
        $rootUser = $this->createUserWithRoles('ROOT-' . $uid, ['root']);
        Auth::login($rootUser);
        $rootTree = $this->menuItemService->getSidebarTreeForUser($rootUser);
        $gappGroup = collect($rootTree[0]['items'] ?? [])->firstWhere('label', 'Gapp');
        $this->assertNotNull($gappGroup);
        $childLabels = collect($gappGroup['children'] ?? [])->pluck('label')->all();
        $this->assertSame('VS Directives', $childLabels[0] ?? null);
        $this->assertNotContains('Gapp Studio', $childLabels);
        foreach ([
            'Packages Gapp',
            'Entités Gapp',
            'Attributs',
            'Relations',
            'Directives appliquées',
            'Mixins Gapp',
            'Catalogue de Directives',
            'Fiches IA Directives',
        ] as $expectedLabel) {
            $this->assertContains($expectedLabel, $childLabels);
        }
    }

    public function test_apprenant_qcm_duplicate_is_deduplicated_in_sidebar_and_deactivated_on_initialize(): void
    {
        $this->requireMenuItemsTable();
        $this->menuItemService->initializeMenus();

        $apprenantRole = Role::where('name', Role::APPRENANT_ROLE)->firstOrFail();
        $this->grantPermissions($apprenantRole, [
            'index-widgetUtilisateur',
            'index-realisationProjet',
            'index-realisationTache',
            'index-realisationModule',
            'index-realisationQcm',
        ]);

        // Simuler l'ancien groupe auto-découvert passé is_custom = true sur le rôle apprenant
        $dupGroup = MenuItem::updateOrCreate(
            ['reference' => 'menu:apprenant:group:pkgqcm'],
            [
                'role_id' => $apprenantRole->id,
                'parent_id' => null,
                'label' => 'Gestion des QCM',
                'icon' => 'fas fa-folder',
                'ordre' => 520,
                'is_active' => true,
                'is_custom' => true,
            ]
        );
        $dupChild = MenuItem::updateOrCreate(
            ['reference' => 'menu:apprenant:realisationqcmsindex'],
            [
                'role_id' => $apprenantRole->id,
                'parent_id' => $dupGroup->id,
                'label' => 'Réalisations QCM',
                'icon' => 'fas fa-circle',
                'route_name' => 'realisationQcms.index',
                'permission_name' => 'index-realisationQcm',
                'ordre' => 521,
                'is_active' => true,
                'is_custom' => true,
            ]
        );

        // 1. Déduplication immédiate côté sidebar même avant ré-initialisation
        $uid = Str::upper(Str::random(6));
        $appUser = $this->createUserWithRoles('DUP-' . $uid, [Role::APPRENANT_ROLE]);
        Auth::login($appUser);
        $treeBefore = $this->menuItemService->getSidebarTreeForUser($appUser);
        $labelsBefore = collect($treeBefore[0]['items'] ?? [])->pluck('label')->all();
        $this->assertContains('Mes QCMs', $labelsBefore);
        $this->assertNotContains('Gestion des QCM', $labelsBefore);

        // 2. initializeMenus désactive proprement le doublon et son groupe parent devenu vide
        $summary = $this->menuItemService->initializeMenus($apprenantRole, false);
        $this->assertGreaterThanOrEqual(2, $summary['deactivated']);
        $this->assertFalse((bool) $dupChild->fresh()->is_active);
        $this->assertFalse((bool) $dupGroup->fresh()->is_active);
        $this->assertTrue((bool) MenuItem::where('reference', 'menu:apprenant:mes-qcms')->value('is_active'));
    }
}

class EmbeddedCrudMenuFixtureController
{
    public const GAPP_GENERATION_MODE = 'embedded_crud';

    public function index(): void
    {
    }
}

class BusinessOnlyMenuFixtureController
{
    public const GAPP_GENERATION_MODE = 'business_only';

    public function index(): void
    {
    }
}

class NoneMenuFixtureController
{
    public const GAPP_GENERATION_MODE = 'none';

    public function index(): void
    {
    }
}

class CustomPageMenuFixtureController
{
    public function index(): void
    {
    }
}

class FullCrudMenuFixtureController
{
    public const GAPP_GENERATION_MODE = 'full_crud';

    public function index(): void
    {
    }
}
