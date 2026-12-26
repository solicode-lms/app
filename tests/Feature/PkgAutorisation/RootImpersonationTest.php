<?php

namespace Tests\Feature\PkgAutorisation;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;
use Modules\PkgAutorisation\Models\Permission;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Tests\TestCase;

class RootImpersonationTest extends TestCase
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
            if (!Schema::hasTable('users') || !Schema::hasTable('roles')) {
                $this->markTestSkipped('Les tables PkgAutorisation ne sont pas migrées sur la base de test.');
            }
        } catch (\Throwable $e) {
            $this->markTestSkipped('Base de test indisponible : ' . $e->getMessage());
        }
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function createUserWithRole(string $roleName, array $overrides = []): User
    {
        $uid = Str::lower(Str::random(8));
        $role = Role::firstOrCreate(
            ['name' => $roleName, 'guard_name' => 'web'],
            ['reference' => $roleName]
        );

        $user = User::create(array_merge([
            'name' => ucfirst($roleName) . ' ' . $uid,
            'email' => "{$roleName}_{$uid}@solicode.test",
            'password' => Hash::make('Secret123!'),
            'reference' => "{$roleName}_{$uid}",
            'must_change_password' => false,
        ], $overrides));

        $user->assignRole($role);

        return $user->fresh(['roles', 'profile']);
    }

    private function resetAuthAndSession(): void
    {
        if (Auth::guard('web')->check()) {
            Auth::guard('web')->logout();
        }
        $this->app['auth']->forgetGuards();
        Session::flush();
    }

    public function test_user_v3_crud_and_role_filter_and_init_password(): void
    {
        $root = $this->createUserWithRole('root');
        $formateurRole = Role::firstOrCreate(['name' => 'formateur', 'guard_name' => 'web'], ['reference' => 'formateur']);
        $apprenantRole = Role::firstOrCreate(['name' => 'apprenant', 'guard_name' => 'web'], ['reference' => 'apprenant']);

        // 1) Index HTML V3 (sans erreur de vue manquante)
        $this->actingAs($root)
            ->get('/admin/PkgAutorisation/users')
            ->assertOk()
            ->assertSee('dataGrid', false)
            ->assertSee('user-impersonation-modal', false);

        // 2) Store V3
        $uid = Str::lower(Str::random(6));
        $createRes = $this->actingAs($root)
            ->postJson('/admin/PkgAutorisation/users', [
                'name' => 'Test User ' . $uid,
                'email' => "user_{$uid}@solicode.test",
                'password' => 'InitialPass#99',
                'must_change_password' => false,
                'roles' => [$formateurRole->id],
            ])
            ->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('item.password', '');

        $createdId = (int) $createRes->json('item.id');
        $createdUser = User::findOrFail($createdId);
        $this->assertTrue(Hash::check('InitialPass#99', $createdUser->password));
        $this->assertTrue($createdUser->hasRole('formateur'));
        $this->assertNotNull($createdUser->profile);

        // 3) Update V3 sans changer le mot de passe (password vide -> conservé)
        $this->actingAs($root)
            ->putJson("/admin/PkgAutorisation/users/{$createdId}", [
                'name' => 'Updated User ' . $uid,
                'email' => "user_{$uid}@solicode.test",
                'password' => '',
                'must_change_password' => false,
                'roles' => [$formateurRole->id],
            ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('item.name', 'Updated User ' . $uid);

        $createdUser->refresh();
        $this->assertSame('Updated User ' . $uid, $createdUser->name);
        $this->assertTrue(Hash::check('InitialPass#99', $createdUser->password));

        // 4) Filtre role_id (assertions positives et négatives)
        $otherUser = $this->createUserWithRole('apprenant');
        $filtered = $this->actingAs($root)
            ->getJson('/admin/PkgAutorisation/users?filters[role_id]=' . $formateurRole->id . '&per_page=100')
            ->assertOk();

        $returnedIds = collect($filtered->json('data'))->pluck('id')->all();
        $this->assertContains($createdId, $returnedIds);
        $this->assertNotContains($otherUser->id, $returnedIds);

        // 5) initPassword (autorisé pour root / refusé pour apprenant sans permission)
        $this->actingAs($otherUser)
            ->getJson("/admin/PkgAutorisation/users/initPassword/{$createdId}")
            ->assertStatus(403);

        $this->actingAs($root)
            ->getJson("/admin/PkgAutorisation/users/initPassword/{$createdId}")
            ->assertOk()
            ->assertJsonPath('success', true);

        $createdUser->refresh();
        $this->assertTrue(Hash::check('12345678', $createdUser->password));
        $this->assertTrue((bool) $createdUser->must_change_password);

        // 6) Destroy V3
        $this->actingAs($root)
            ->deleteJson("/admin/PkgAutorisation/users/{$createdId}")
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertNull(User::find($createdId));
    }

    public function test_non_root_actors_cannot_generate_impersonation_link(): void
    {
        $target = $this->createUserWithRole('apprenant');

        foreach (['admin', 'formateur', 'apprenant'] as $roleName) {
            $actor = $this->createUserWithRole($roleName);
            $this->actingAs($actor)
                ->postJson("/admin/PkgAutorisation/users/{$target->id}/impersonation-link")
                ->assertStatus(403);
        }
    }

    public function test_root_cannot_impersonate_self_or_another_root_or_when_disabled(): void
    {
        $rootA = $this->createUserWithRole('root');
        $rootB = $this->createUserWithRole('root');
        $target = $this->createUserWithRole('formateur');

        // Soi-même -> 422
        $selfRes = $this->actingAs($rootA)
            ->postJson("/admin/PkgAutorisation/users/{$rootA->id}/impersonation-link");
        $this->assertTrue(in_array($selfRes->status(), [403, 422], true));

        // Un autre root -> 422
        $otherRootRes = $this->actingAs($rootA)
            ->postJson("/admin/PkgAutorisation/users/{$rootB->id}/impersonation-link");
        $this->assertTrue(in_array($otherRootRes->status(), [403, 422], true));

        // Désactivé par config -> 403
        config(['app.allow_root_impersonation' => false]);
        $this->actingAs($rootA)
            ->postJson("/admin/PkgAutorisation/users/{$target->id}/impersonation-link")
            ->assertStatus(403);
    }

    public function test_impersonation_token_is_single_use_and_connects_publicly(): void
    {
        config(['app.allow_root_impersonation' => true]);

        $root = $this->createUserWithRole('root');
        $target = $this->createUserWithRole('formateur');

        $genRes = $this->actingAs($root)
            ->postJson("/admin/PkgAutorisation/users/{$target->id}/impersonation-link")
            ->assertOk()
            ->assertJsonPath('success', true);

        $token = (string) $genRes->json('data.token');
        $this->assertNotEmpty($token);

        // Appel public (sans session authentifiée) : 1er usage OK
        $this->resetAuthAndSession();
        $consumeRes = $this->get("/impersonate/{$token}");
        $consumeRes->assertRedirect('/admin');
        $this->assertAuthenticatedAs($target);
        $this->assertSame($root->id, session('impersonated_by_id'));
        $this->assertSame($root->name, session('impersonated_by_name'));

        // 2e usage du même token -> 403
        $this->resetAuthAndSession();
        $this->get("/impersonate/{$token}")->assertStatus(403);
        $this->assertGuest();
    }

    public function test_impersonation_token_expires_after_20_seconds(): void
    {
        config(['app.allow_root_impersonation' => true]);

        $now = Carbon::now();
        Carbon::setTestNow($now);

        $root = $this->createUserWithRole('root');
        $target = $this->createUserWithRole('apprenant');

        $genRes = $this->actingAs($root)
            ->postJson("/admin/PkgAutorisation/users/{$target->id}/impersonation-link")
            ->assertOk();

        $token = (string) $genRes->json('data.token');

        // Avancer le temps de 21 secondes (> TTL 20 s)
        Carbon::setTestNow($now->copy()->addSeconds(21));
        $this->resetAuthAndSession();

        $this->get("/impersonate/{$token}")->assertStatus(403);
        $this->assertGuest();
    }

    public function test_must_change_password_is_bypassed_only_during_impersonation_and_banner_is_shown(): void
    {
        config(['app.allow_root_impersonation' => true]);

        $root = $this->createUserWithRole('root');
        $target = $this->createUserWithRole('admin', ['must_change_password' => true]);

        $indexUserPerm = Permission::firstOrCreate(
            ['name' => 'index-user', 'guard_name' => 'web']
        );
        $target->givePermissionTo($indexUserPerm);

        // 1) Connexion normale : doit rediriger vers profiles.index pour changer le mot de passe
        $normalRes = $this->actingAs($target)->get('/admin/PkgAutorisation/users');
        $normalRes->assertRedirect();
        $this->assertStringContainsString('profiles', (string) $normalRes->headers->get('Location'));

        // 2) Connexion via impersonation Root : pas de redirection + bandeau visible
        $genRes = $this->actingAs($root)
            ->postJson("/admin/PkgAutorisation/users/{$target->id}/impersonation-link")
            ->assertOk();
        $token = (string) $genRes->json('data.token');

        $this->resetAuthAndSession();
        $this->get("/impersonate/{$token}")->assertRedirect('/admin');

        $impersonatedRes = $this->get('/admin/PkgAutorisation/users');
        $impersonatedRes->assertOk()
            ->assertSee('Mode assistance Root actif', false)
            ->assertSee($root->name, false);
    }

    public function test_role_and_user_custom_table_stubs_render_native_entity_actions(): void
    {
        $roleCustomPath = base_path('modules/PkgAutorisation/resources/views/role/custom/_table.blade.php');
        $userCustomPath = base_path('modules/PkgAutorisation/resources/views/user/custom/_table.blade.php');

        $this->assertSame("@extends('PkgAutorisation::role._table')", trim(file_get_contents($roleCustomPath) ?: ''));
        $this->assertSame("@extends('PkgAutorisation::user._table')", trim(file_get_contents($userCustomPath) ?: ''));

        $root = $this->createUserWithRole('root');

        $rolesHtml = $this->actingAs($root)
            ->get('/admin/PkgAutorisation/roles')
            ->assertOk()
            ->getContent();
        $this->assertStringContainsString('Gérer les permissions', $rolesHtml);
        $this->assertStringContainsString('permissions-matrix', $rolesHtml);

        $usersHtml = $this->actingAs($root)
            ->get('/admin/PkgAutorisation/users')
            ->assertOk()
            ->getContent();
        $this->assertStringContainsString('Initialiser le mot de passe', $usersHtml);
        $this->assertStringContainsString('user:init-password', $usersHtml);
        $this->assertStringContainsString('Lien temporaire (20 s)', $usersHtml);
        $this->assertStringContainsString('user:open-impersonation', $usersHtml);
    }
}
