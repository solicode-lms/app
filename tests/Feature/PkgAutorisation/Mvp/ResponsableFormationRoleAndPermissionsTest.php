<?php

namespace Tests\Feature\PkgAutorisation\Mvp;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Modules\Core\Menus\MenuRegistry;
use Modules\PkgAutorisation\Database\Seeders\DefaultResponsableFormationPermission;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class ResponsableFormationRoleAndPermissionsTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        if (!Schema::hasTable('roles') || !Schema::hasTable('permissions')) {
            $this->markTestSkipped('Tables PkgAutorisation absentes.');
        }

        if (Role::where('name', 'admin')->exists()) {
            $this->markTestSkipped('Migration replace_admin_role_with_responsable_formation non exécutée.');
        }
    }

    public function test_admin_role_is_removed_and_responsable_formation_role_has_strict_permissions(): void
    {
        $this->assertDatabaseMissing('roles', ['name' => 'admin']);

        $role = Role::where('name', Role::RESPONSABLE_FORMATION_ROLE)->first();
        $this->assertNotNull($role, 'Le rôle responsable-formation doit exister.');

        DefaultResponsableFormationPermission::syncPermissionsForRole($role);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $uid = Str::upper(Str::random(5));
        $user = User::create([
            'name' => 'Responsable Test ' . $uid,
            'email' => 'resp.' . strtolower($uid) . '@example.test',
            'password' => Hash::make('password'),
            'reference' => 'USR-RF-' . $uid,
            'must_change_password' => false,
        ]);
        $user->assignRole($role);

        // Droits autorisés : gestion Formateurs + lecture transversale + PV d'EFM
        $this->assertTrue($user->can('index-formateur'));
        $this->assertTrue($user->can('create-formateur'));
        $this->assertTrue($user->can('update-formateur'));
        $this->assertTrue($user->can('destroy-formateur'));
        $this->assertTrue($user->can('initPassword-formateur'));
        $this->assertTrue($user->can('index-filiere'));
        $this->assertTrue($user->can('index-module'));
        $this->assertTrue($user->can('index-apprenant'));
        $this->assertTrue($user->can('index-groupe'));
        $this->assertTrue($user->can('index-projet'));
        $this->assertTrue($user->can('index-realisationModule'));
        $this->assertTrue($user->can('index-bordereauxOfficiel'));
        $this->assertTrue($user->can('export-bordereauxOfficiel'));
        $this->assertTrue($user->can('index-widgetUtilisateur'));
        $this->assertTrue($user->can('edit-profile'));

        // Exclusions strictes : RBAC, MenuItem, Gapp et écriture hors Formateur
        $this->assertFalse($user->can('index-user'));
        $this->assertFalse($user->can('index-role'));
        $this->assertFalse($user->can('edit-role'));
        $this->assertFalse($user->can('index-permission'));
        $this->assertFalse($user->can('index-menuItem'));
        $this->assertFalse($user->can('create-apprenant'));
        $this->assertFalse($user->can('create-groupe'));
        $this->assertFalse($user->can('create-projet'));
        $this->assertFalse($user->can('destroy-projet'));
        $this->assertFalse($user->can('update-realisationTache'));

        // Contrôle HTTP 403 sur les routes techniques
        $this->actingAs($user)->get(route('users.index'))->assertForbidden();
        $this->actingAs($user)->get(route('roles.index'))->assertForbidden();
        $this->actingAs($user)->get(route('roles.permissionsMatrix'))->assertForbidden();
        $this->actingAs($user)->get(route('menuItems.index'))->assertForbidden();
        $this->actingAs($user)->get(route('vsDirectives.index'))->assertForbidden();

        // Contrôle HTTP 200 sur ses écrans métier
        $this->actingAs($user)->get(route('formateurs.index'))->assertOk();
        $this->actingAs($user)->get(route('bordereauxOfficiels.index'))->assertOk();
    }

    public function test_responsable_formation_menu_registry_excludes_technical_modules(): void
    {
        $registry = MenuRegistry::all();

        $this->assertArrayNotHasKey('admin', $registry);
        $this->assertArrayHasKey('root', $registry);
        $this->assertArrayHasKey(Role::RESPONSABLE_FORMATION_ROLE, $registry);

        $entries = collect($registry[Role::RESPONSABLE_FORMATION_ROLE]);
        $this->assertTrue($entries->contains('route_name', 'dashboard.index'));
        $this->assertTrue($entries->contains('route_name', 'formateurs.index'));
        $this->assertTrue($entries->contains('route_name', 'bordereauxOfficiels.index'));

        $this->assertFalse($entries->contains('route_name', 'users.index'));
        $this->assertFalse($entries->contains('route_name', 'roles.index'));
        $this->assertFalse($entries->contains('route_name', 'menuItems.index'));
        $this->assertFalse($entries->contains('route_name', 'vsDirectives.index'));
    }
}
