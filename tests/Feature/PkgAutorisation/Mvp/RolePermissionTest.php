<?php

namespace Tests\Feature\PkgAutorisation\Mvp;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Modules\Core\Models\Feature;
use Modules\Core\Models\FeatureDomain;
use Modules\Core\Models\SysColor;
use Modules\Core\Models\SysController;
use Modules\Core\Models\SysModule;
use Modules\PkgAutorisation\Models\Permission;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Tests\TestCase;

class RolePermissionTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        $this->afterApplicationCreated(function () {
            try {
                if (!Schema::hasTable('users') || !Schema::hasTable('roles')) {
                    config(['database.connections.mysql.database' => env('TEST_MIGRATED_DB', 'solicode_2026')]);
                    DB::purge('mysql');
                }
            } catch (\Throwable $e) {
                config(['database.connections.mysql.database' => env('TEST_MIGRATED_DB', 'solicode_2026')]);
                DB::purge('mysql');
            }
        });

        parent::setUp();

        try {
            if (!Schema::hasTable('users') || !Schema::hasTable('roles') || !Schema::hasTable('permissions')) {
                $this->markTestSkipped('Les tables PkgAutorisation ne sont pas migrées sur la base de test.');
            }
        } catch (\Throwable $e) {
            $this->markTestSkipped('Base de test indisponible : ' . $e->getMessage());
        }
    }

    private function createUserWithRole(string $roleName): User
    {
        $uid = Str::lower(Str::random(8));
        $role = Role::firstOrCreate(
            ['name' => $roleName, 'guard_name' => 'web'],
            ['reference' => $roleName]
        );

        $user = User::create([
            'name' => ucfirst($roleName) . ' ' . $uid,
            'email' => "{$roleName}_{$uid}@solicode.test",
            'password' => Hash::make('Secret123!'),
            'reference' => "{$roleName}_{$uid}",
            'must_change_password' => false,
        ]);

        $user->assignRole($role);

        return $user->fresh(['roles', 'profile']);
    }

    public function test_permission_crud_controller_filter_and_spatie_compatibility(): void
    {
        $root = $this->createUserWithRole('root');
        $formateur = $this->createUserWithRole('formateur');

        $uid = Str::lower(Str::random(6));
        $sysColor = SysColor::firstOrCreate(
            ['reference' => 'test-info'],
            ['name' => 'Info', 'hex' => '#17a2b8']
        );
        $sysModule = SysModule::create([
            'name' => 'Mod ' . $uid,
            'slug' => 'mod-' . $uid,
            'ordre' => 900,
            'is_active' => true,
            'version' => '1.0.0',
            'sys_color_id' => $sysColor->id,
            'reference' => 'mod-' . $uid,
        ]);

        $controllerA = SysController::create([
            'name' => 'CtrlA' . $uid . 'Controller',
            'slug' => 'ctrla-' . $uid,
            'sys_module_id' => $sysModule->id,
            'reference' => 'ctrla-' . $uid,
        ]);
        $controllerB = SysController::create([
            'name' => 'CtrlB' . $uid . 'Controller',
            'slug' => 'ctrlb-' . $uid,
            'sys_module_id' => $sysModule->id,
            'reference' => 'ctrlb-' . $uid,
        ]);

        // Index HTML + JSON non autorisé
        $this->actingAs($root)
            ->get('/admin/PkgAutorisation/permissions')
            ->assertOk()
            ->assertSee('dataGrid', false);

        $this->actingAs($formateur)
            ->get('/admin/PkgAutorisation/permissions')
            ->assertStatus(403);

        // Create Permission
        $permRes = $this->actingAs($root)
            ->postJson('/admin/PkgAutorisation/permissions', [
                'name' => "index-alpha{$uid}",
                'guard_name' => 'web',
                'controller_id' => $controllerA->id,
            ])
            ->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('item.controller_id', $controllerA->id);

        $permAId = (int) $permRes->json('item.id');
        $permA = Permission::findByName("index-alpha{$uid}", 'web');
        $this->assertSame($permAId, $permA->id);
        $this->assertSame($controllerA->id, $permA->controller?->id);
        $this->assertSame($controllerA->id, $permA->sysController?->id);
        $this->assertSame("index-alpha{$uid}", $permA->generateReference());

        $permB = Permission::create([
            'name' => "index-beta{$uid}",
            'guard_name' => 'web',
            'controller_id' => $controllerB->id,
        ]);

        // Filtre par controller_id : assertion positive et négative
        $filteredIds = $this->actingAs($root)
            ->getJson("/admin/PkgAutorisation/permissions?controller_id={$controllerA->id}")
            ->assertOk()
            ->json('data.*.id');

        $this->assertContains($permAId, $filteredIds);
        $this->assertNotContains($permB->id, $filteredIds);
    }

    public function test_role_crud_syncs_features_permissions_and_users_and_preserves_without_features_key(): void
    {
        $root = $this->createUserWithRole('root');
        $targetUserA = $this->createUserWithRole('apprenant');
        $targetUserB = $this->createUserWithRole('apprenant');

        $uid = Str::lower(Str::random(6));
        $sysColor = SysColor::firstOrCreate(
            ['reference' => 'test-info'],
            ['name' => 'Info', 'hex' => '#17a2b8']
        );
        $sysModule = SysModule::create([
            'name' => 'ModRole ' . $uid,
            'slug' => 'modrole-' . $uid,
            'ordre' => 901,
            'is_active' => true,
            'version' => '1.0.0',
            'sys_color_id' => $sysColor->id,
            'reference' => 'modrole-' . $uid,
        ]);
        $domain = FeatureDomain::create([
            'name' => 'DomRole ' . $uid,
            'slug' => 'domrole-' . $uid,
            'sys_module_id' => $sysModule->id,
            'reference' => 'domrole-' . $uid,
        ]);

        $perm1 = Permission::create(['name' => "perm1-{$uid}", 'guard_name' => 'web']);
        $perm2 = Permission::create(['name' => "perm2-{$uid}", 'guard_name' => 'web']);
        $perm3 = Permission::create(['name' => "perm3-{$uid}", 'guard_name' => 'web']);

        $feature1 = Feature::create([
            'name' => "Feat1 {$uid}",
            'feature_domain_id' => $domain->id,
            'reference' => "feat1-{$uid}",
        ]);
        $feature1->permissions()->sync([$perm1->id, $perm2->id]);

        $feature2 = Feature::create([
            'name' => "Feat2 {$uid}",
            'feature_domain_id' => $domain->id,
            'reference' => "feat2-{$uid}",
        ]);
        $feature2->permissions()->sync([$perm3->id]);

        // Index HTML charge l'accordéon modules/features et l'onglet menuItems
        $this->actingAs($root)
            ->get('/admin/PkgAutorisation/roles')
            ->assertOk()
            ->assertSee('dataGrid', false)
            ->assertSee('role-features-list', false)
            ->assertSee("Feat1 {$uid}", false);

        // Création avec features[] et users[]
        $createRes = $this->actingAs($root)
            ->postJson('/admin/PkgAutorisation/roles', [
                'name' => "custom-role-{$uid}",
                'guard_name' => 'web',
                'users' => [$targetUserA->id],
                'features' => [$feature1->id],
            ])
            ->assertStatus(201)
            ->assertJsonPath('success', true);

        $roleId = (int) $createRes->json('item.id');
        $this->assertEquals([$feature1->id], $createRes->json('item.features'));
        $this->assertEquals([$targetUserA->id], $createRes->json('item.users'));

        $role = Role::findById($roleId, 'web');
        $this->assertTrue($role->hasPermissionTo($perm1));
        $this->assertTrue($role->hasPermissionTo($perm2));
        $this->assertFalse($role->hasPermissionTo($perm3));
        $this->assertTrue($targetUserA->fresh()->hasRole($role->name));
        $this->assertTrue($targetUserA->fresh()->can("perm1-{$uid}"));

        // Mise à jour SANS clé 'features' ni 'users' : doit préserver les permissions et utilisateurs existants
        $this->actingAs($root)
            ->putJson("/admin/PkgAutorisation/roles/{$roleId}", [
                'name' => "custom-role-renamed-{$uid}",
                'guard_name' => 'web',
            ])
            ->assertOk()
            ->assertJsonPath('item.name', "custom-role-renamed-{$uid}")
            ->assertJsonPath('item.features', [$feature1->id])
            ->assertJsonPath('item.users', [$targetUserA->id]);

        $role->refresh();
        $this->assertTrue($role->hasPermissionTo($perm1));
        $this->assertTrue($role->hasPermissionTo($perm2));
        $this->assertTrue($targetUserA->fresh()->hasRole($role->name));

        // Mise à jour AVEC features[] + users[] : remplace permissions et users
        $updateRes = $this->actingAs($root)
            ->putJson("/admin/PkgAutorisation/roles/{$roleId}", [
                'name' => "custom-role-renamed-{$uid}",
                'guard_name' => 'web',
                'users' => [$targetUserB->id],
                'features' => [$feature2->id],
            ])
            ->assertOk();

        $this->assertEquals([$feature2->id], $updateRes->json('item.features'));
        $this->assertEquals([$targetUserB->id], $updateRes->json('item.users'));

        $role->refresh();
        $this->assertFalse($role->hasPermissionTo($perm1));
        $this->assertTrue($role->hasPermissionTo($perm3));
        $this->assertFalse($targetUserA->fresh()->hasRole($role->name));
        $this->assertTrue($targetUserB->fresh()->hasRole($role->name));
        $this->assertTrue($targetUserB->fresh()->can("perm3-{$uid}"));
    }
}
