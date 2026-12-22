<?php

namespace Tests\Unit\Core;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;
use Modules\Core\Models\UserPackageParametre;
use Modules\Core\Services\ActiveRoleService;
use Modules\PkgAutorisation\Models\Permission;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Tests\TestCase;

class ActiveRoleServiceTest extends TestCase
{
    use DatabaseTransactions;

    protected ActiveRoleService $service;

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

        $this->service = app(ActiveRoleService::class);
        $this->service->clearCache();
    }

    private function makeUser(string $suffix, array $roleNames): User
    {
        $user = User::create([
            'name' => 'Test User ' . $suffix,
            'email' => 'active-role-' . strtolower($suffix) . '@example.test',
            'password' => Hash::make('password'),
            'reference' => 'USR-AR-' . $suffix,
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

    private function grantPermissionToRole(string $roleName, string $permissionName): Permission
    {
        $role = Role::firstOrCreate(
            ['name' => $roleName, 'guard_name' => 'web'],
            ['reference' => $roleName]
        );
        $permission = Permission::firstOrCreate(
            ['name' => $permissionName, 'guard_name' => 'web'],
            ['reference' => $permissionName]
        );
        if (!$role->hasPermissionTo($permission)) {
            $role->givePermissionTo($permission);
        }

        return $permission;
    }

    public function test_mono_role_user_is_not_multi_role_and_always_returns_null_active_role(): void
    {
        $uid = Str::upper(Str::random(6));
        $user = $this->makeUser($uid, [Role::FORMATEUR_ROLE]);

        $this->assertFalse($this->service->isMultiRole($user));
        $this->assertNull($this->service->getActiveRole($user));

        $this->service->setActiveRole($user, Role::FORMATEUR_ROLE);
        $this->assertNull($this->service->getActiveRole($user));
    }

    public function test_set_and_get_active_role_persists_in_database_and_normalizes_all(): void
    {
        $uid = Str::upper(Str::random(6));
        $user = $this->makeUser($uid, [Role::ADMIN_FORMATEUR_ROLE, Role::FORMATEUR_ROLE]);
        Auth::login($user);

        $this->assertTrue($this->service->isMultiRole($user));
        $this->assertNull($this->service->getActiveRole($user));

        $this->service->setActiveRole($user, Role::FORMATEUR_ROLE);
        $this->assertSame(Role::FORMATEUR_ROLE, $this->service->getActiveRole($user));
        $this->assertSame(Role::FORMATEUR_ROLE, Session::get(ActiveRoleService::SESSION_KEY));

        $record = UserPackageParametre::where('user_id', $user->id)
            ->where('package', ActiveRoleService::PARAM_PACKAGE)
            ->first();
        $this->assertNotNull($record);
        $this->assertSame(Role::FORMATEUR_ROLE, $record->parametres[ActiveRoleService::PARAM_KEY] ?? null);

        $this->service->setActiveRole($user, 'all');
        $this->assertNull($this->service->getActiveRole($user));

        $this->service->setActiveRole($user, Role::ADMIN_FORMATEUR_ROLE);
        $this->service->setActiveRole($user, '');
        $this->assertNull($this->service->getActiveRole($user));
    }

    public function test_set_active_role_throws_authorization_exception_for_unassigned_role(): void
    {
        $uid = Str::upper(Str::random(6));
        $user = $this->makeUser($uid, [Role::ADMIN_FORMATEUR_ROLE, Role::FORMATEUR_ROLE]);

        $this->expectException(AuthorizationException::class);
        $this->service->setActiveRole($user, Role::APPRENANT_ROLE);
    }

    public function test_get_active_role_isolates_session_between_users_and_falls_back_when_role_revoked(): void
    {
        $uid = Str::upper(Str::random(6));
        $userA = $this->makeUser('A-' . $uid, [Role::ADMIN_FORMATEUR_ROLE, Role::FORMATEUR_ROLE]);
        $userB = $this->makeUser('B-' . $uid, [Role::ADMIN_FORMATEUR_ROLE, Role::FORMATEUR_ROLE]);

        Auth::login($userA);
        $this->service->setActiveRole($userA, Role::FORMATEUR_ROLE);
        $this->service->setActiveRole($userB, Role::ADMIN_FORMATEUR_ROLE);

        $this->assertSame(Role::FORMATEUR_ROLE, $this->service->getActiveRole($userA));
        $this->assertSame(Role::ADMIN_FORMATEUR_ROLE, $this->service->getActiveRole($userB));

        $userB->removeRole(Role::ADMIN_FORMATEUR_ROLE);
        $userB = $userB->fresh('roles');
        $this->assertNull($this->service->getActiveRole($userB));
    }

    public function test_ui_can_and_with_ui_scope_restrict_ui_gates_without_breaking_server_permissions(): void
    {
        $uid = Str::upper(Str::random(6));
        $permFormateur = 'test-ui-formateur-' . strtolower($uid);
        $permAdminForm = 'test-ui-admin-formateur-' . strtolower($uid);
        $this->grantPermissionToRole(Role::FORMATEUR_ROLE, $permFormateur);
        $this->grantPermissionToRole(Role::ADMIN_FORMATEUR_ROLE, $permAdminForm);

        $user = $this->makeUser($uid, [Role::ADMIN_FORMATEUR_ROLE, Role::FORMATEUR_ROLE, 'root']);
        Auth::login($user);

        // Mode Tous mes rôles : toutes les permissions UI passent
        $this->assertTrue($this->service->uiCan($user, $permFormateur));
        $this->assertTrue($this->service->uiCan($user, $permAdminForm));
        $this->assertTrue($this->service->hasActiveUiRole($user, Role::ADMIN_FORMATEUR_ROLE));

        // Isolation sur formateur : uniquement les permissions du rôle formateur (même si root est détenu)
        $this->service->setActiveRole($user, Role::FORMATEUR_ROLE);
        $this->assertTrue($this->service->uiCan($user, $permFormateur));
        $this->assertFalse($this->service->uiCan($user, $permAdminForm));
        $this->assertTrue($this->service->hasActiveUiRole($user, Role::FORMATEUR_ROLE));
        $this->assertFalse($this->service->hasActiveUiRole($user, Role::ADMIN_FORMATEUR_ROLE));
        $this->assertFalse($this->service->hasActiveUiRole($user, 'root'));

        // Hors uiScope : les permissions serveur restent intactes
        $this->assertTrue(Gate::forUser($user)->allows($permAdminForm));

        // Dans uiScope : Gate::before bloque la permission hors rôle isolé
        $insideAllowed = $this->service->withUiScope(function () use ($user, $permFormateur, $permAdminForm) {
            return [
                'formateur' => Gate::forUser($user)->allows($permFormateur),
                'admin_formateur' => Gate::forUser($user)->allows($permAdminForm),
            ];
        });

        $this->assertTrue($insideAllowed['formateur']);
        $this->assertFalse($insideAllowed['admin_formateur']);
        $this->assertFalse($this->service->isInUiScope());

        // Vérifie la remise à zéro de la portée même en cas d'exception
        try {
            $this->service->withUiScope(static function (): void {
                throw new \RuntimeException('Simulated failure');
            });
        } catch (\RuntimeException) {
            // attendu
        }
        $this->assertFalse($this->service->isInUiScope());
    }
}
