<?php

namespace Tests\Feature\Core;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Modules\Core\Models\MenuItem;
use Modules\Core\Services\ActiveRoleService;
use Modules\Core\Services\MenuItemService;
use Modules\PkgAutorisation\Models\Permission;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Tests\TestCase;

class CrudHeaderBreadcrumbTest extends TestCase
{
    use DatabaseTransactions;

    protected MenuItemService $menuItemService;

    public function createApplication()
    {
        $app = parent::createApplication();

        if (!Schema::hasTable('menu_items') || !Schema::hasTable('roles') || !Schema::hasTable('projets')) {
            config(['database.connections.mysql.database' => env('TEST_MIGRATED_DB', 'solicode_2026')]);
            DB::purge('mysql');
        }

        return $app;
    }

    protected function setUp(): void
    {
        parent::setUp();

        if (!Schema::hasTable('menu_items') || !Schema::hasTable('roles') || !Schema::hasTable('projets')) {
            $this->markTestSkipped('Base de test non migrée pour Core / PkgCreationProjet.');
        }

        $this->menuItemService = app(MenuItemService::class);
        app(ActiveRoleService::class)->clearCache();
    }

    private function createUserForRole(string $roleName, array $permissions = ['index-projet']): User
    {
        $uid = Str::lower(Str::random(6));
        $role = Role::firstOrCreate(
            ['name' => $roleName, 'guard_name' => 'web'],
            ['reference' => $roleName]
        );

        foreach ($permissions as $permName) {
            $perm = Permission::firstOrCreate(
                ['name' => $permName, 'guard_name' => 'web'],
                ['reference' => $permName]
            );
            if (!$role->hasPermissionTo($perm)) {
                $role->givePermissionTo($perm);
            }
        }

        $user = User::create([
            'name' => 'Breadcrumb User ' . $uid,
            'email' => "breadcrumb-{$uid}@example.test",
            'password' => Hash::make('password'),
            'reference' => 'USR-BC-' . $uid,
            'must_change_password' => false,
        ]);
        $user->assignRole($role);

        return $user->fresh('roles');
    }

    private function extractBreadcrumbHtml(string $html): string
    {
        if (preg_match('/<nav aria-label="Fil d\'Ariane"[^>]*>.*?<\/nav>/s', $html, $matches) === 1) {
            return $matches[0];
        }

        $this->fail('Le bloc <nav aria-label="Fil d\'Ariane"> est absent du HTML rendu.');
    }

    public function test_formateur_breadcrumb_on_projets_displays_parent_menu_without_package_name(): void
    {
        $role = Role::firstOrCreate(['name' => Role::FORMATEUR_ROLE, 'guard_name' => 'web'], ['reference' => Role::FORMATEUR_ROLE]);
        $this->menuItemService->syncRoleFromCode($role, true);

        $user = $this->createUserForRole(Role::FORMATEUR_ROLE);

        $response = $this->actingAs($user)->get('/admin/PkgCreationProjet/projets');
        $response->assertOk();

        $breadcrumbHtml = $this->extractBreadcrumbHtml($response->getContent());
        $this->assertStringContainsString('Projets &amp; Tâches', $breadcrumbHtml);
        $this->assertStringContainsString('Projets', $breadcrumbHtml);
        $this->assertStringNotContainsString('PkgCreationProjet', $breadcrumbHtml);

        $resolved = $this->menuItemService->resolveCurrentBreadcrumb($user);
        $this->assertIsArray($resolved);
        $this->assertCount(2, $resolved);
        $this->assertSame('Projets & Tâches', $resolved[0]['label']);
        $this->assertSame('Projets', $resolved[1]['label']);
    }

    public function test_admin_formateur_breadcrumb_on_projets_displays_suivi_pedagogique_without_package_name(): void
    {
        $role = Role::firstOrCreate(['name' => Role::ADMIN_FORMATEUR_ROLE, 'guard_name' => 'web'], ['reference' => Role::ADMIN_FORMATEUR_ROLE]);
        $this->menuItemService->syncRoleFromCode($role, true);

        $user = $this->createUserForRole(Role::ADMIN_FORMATEUR_ROLE);

        $response = $this->actingAs($user)->get('/admin/PkgCreationProjet/projets');
        $response->assertOk();

        $breadcrumbHtml = $this->extractBreadcrumbHtml($response->getContent());
        $this->assertStringContainsString('Suivi Pédagogique', $breadcrumbHtml);
        $this->assertStringContainsString('Projets', $breadcrumbHtml);
        $this->assertStringNotContainsString('PkgCreationProjet', $breadcrumbHtml);

        $resolved = $this->menuItemService->resolveCurrentBreadcrumb($user);
        $this->assertIsArray($resolved);
        $this->assertCount(2, $resolved);
        $this->assertSame('Suivi Pédagogique', $resolved[0]['label']);
        $this->assertSame('Projets', $resolved[1]['label']);
    }

    public function test_root_menu_item_without_parent_renders_single_breadcrumb_item(): void
    {
        $uid = Str::lower(Str::random(5));
        $customRoleName = 'role-bc-root-' . $uid;
        $role = Role::create(['name' => $customRoleName, 'guard_name' => 'web', 'reference' => $customRoleName]);
        $user = $this->createUserForRole($customRoleName);

        MenuItem::create([
            'reference' => 'menu:test-root:' . $uid,
            'role_id' => $role->id,
            'parent_id' => null,
            'label' => 'Projets Racine',
            'icon' => 'fas fa-rocket',
            'route_name' => 'projets.index',
            'url_pattern' => 'admin/PkgCreationProjet/projets*',
            'permission_name' => 'index-projet',
            'ordre' => 1,
            'is_active' => true,
            'is_custom' => false,
        ]);

        $response = $this->actingAs($user)->get('/admin/PkgCreationProjet/projets');
        $response->assertOk();

        $breadcrumbHtml = $this->extractBreadcrumbHtml($response->getContent());
        $this->assertStringContainsString('Projets Racine', $breadcrumbHtml);
        $this->assertStringNotContainsString('fa-chevron-right', $breadcrumbHtml);
        $this->assertStringNotContainsString('PkgCreationProjet', $breadcrumbHtml);

        $resolved = $this->menuItemService->resolveCurrentBreadcrumb($user);
        $this->assertSame([['label' => 'Projets Racine']], $resolved);
    }
}
