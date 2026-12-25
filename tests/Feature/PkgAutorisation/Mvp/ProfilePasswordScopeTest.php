<?php

namespace Tests\Feature\PkgAutorisation\Mvp;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Modules\Core\Services\MenuItemService;
use Modules\PkgAutorisation\Models\Permission;
use Modules\PkgAutorisation\Models\Profile;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Tests\TestCase;

class ProfilePasswordScopeTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        $this->afterApplicationCreated(function () {
            try {
                if (!Schema::hasTable('users') || !Schema::hasTable('profiles')) {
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
            if (!Schema::hasTable('users') || !Schema::hasTable('profiles')) {
                $this->markTestSkipped('Les tables PkgAutorisation ne sont pas migrées sur la base de test.');
            }
        } catch (\Throwable $e) {
            $this->markTestSkipped('Base de test indisponible : ' . $e->getMessage());
        }
    }

    private function createUserWithRole(string $roleName, array $overrides = [], bool $grantProfileCrud = false): User
    {
        $uid = Str::lower(Str::random(8));
        $role = Role::firstOrCreate(
            ['name' => $roleName, 'guard_name' => 'web'],
            ['reference' => $roleName]
        );

        if ($grantProfileCrud) {
            foreach (['index-profile', 'show-profile', 'edit-profile', 'update-profile'] as $permName) {
                $perm = Permission::firstOrCreate(
                    ['name' => $permName, 'guard_name' => 'web'],
                    ['reference' => $permName]
                );
                if (!$role->hasPermissionTo($perm)) {
                    $role->givePermissionTo($perm);
                }
            }
        }

        $user = User::create(array_merge([
            'name' => ucfirst($roleName) . ' ' . $uid,
            'email' => "{$roleName}_{$uid}@solicode.test",
            'password' => Hash::make('OldSecret#123'),
            'reference' => "{$roleName}_{$uid}",
            'must_change_password' => false,
        ], $overrides));

        $user->assignRole($role);

        return $user->fresh(['roles', 'profile']);
    }

    public function test_profile_password_change_validations_and_success(): void
    {
        $user = $this->createUserWithRole('formateur', [
            'must_change_password' => true,
        ], true);
        $profile = $user->profile;
        $this->assertNotNull($profile);

        // Index HTML affiche le flash warning si must_change_password = true + champs mot de passe V3
        $this->actingAs($user)
            ->get('/admin/PkgAutorisation/profiles')
            ->assertOk()
            ->assertSessionHas('warning')
            ->assertSee('password_confirmation', false)
            ->assertSee('old_password', false);

        // 1) Refus si mauvais old_password
        $this->actingAs($user)
            ->putJson("/admin/PkgAutorisation/profiles/{$profile->id}", [
                'phone' => '0611223344',
                'old_password' => 'WrongOldPass',
                'password' => 'NewSecret#456',
                'password_confirmation' => 'NewSecret#456',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['old_password']);

        // 2) Refus si nouveau mot de passe = '12345678'
        $this->actingAs($user)
            ->putJson("/admin/PkgAutorisation/profiles/{$profile->id}", [
                'old_password' => 'OldSecret#123',
                'password' => '12345678',
                'password_confirmation' => '12345678',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['password']);

        // 3) Refus si nouveau mot de passe identique à l'actuel
        $this->actingAs($user)
            ->putJson("/admin/PkgAutorisation/profiles/{$profile->id}", [
                'old_password' => 'OldSecret#123',
                'password' => 'OldSecret#123',
                'password_confirmation' => 'OldSecret#123',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['password']);

        // 4) Mise à jour du téléphone sans changer le mot de passe : conserve mot de passe et flag
        $this->actingAs($user)
            ->putJson("/admin/PkgAutorisation/profiles/{$profile->id}", [
                'phone' => '0611223344',
                'old_password' => '',
                'password' => '',
                'password_confirmation' => '',
            ])
            ->assertOk()
            ->assertJsonPath('item.phone', '0611223344');

        $user->refresh();
        $this->assertTrue(Hash::check('OldSecret#123', $user->password));
        $this->assertTrue((bool) $user->must_change_password);

        // 5) Changement de mot de passe valide : met à jour le hash et passe must_change_password à false
        $this->actingAs($user)
            ->putJson("/admin/PkgAutorisation/profiles/{$profile->id}", [
                'phone' => '0699887766',
                'old_password' => 'OldSecret#123',
                'password' => 'BrandNewPass#789',
                'password_confirmation' => 'BrandNewPass#789',
            ])
            ->assertOk()
            ->assertJsonPath('item.phone', '0699887766');

        $user->refresh();
        $this->assertTrue(Hash::check('BrandNewPass#789', $user->password));
        $this->assertFalse((bool) $user->must_change_password);
    }

    public function test_non_admin_only_sees_and_updates_own_profile(): void
    {
        $formateurA = $this->createUserWithRole('formateur', [], true);
        $formateurB = $this->createUserWithRole('formateur', [], true);
        $admin = $this->createUserWithRole('admin');

        // Non-admin ne voit que son propre profil dans l'index JSON
        $ids = $this->actingAs($formateurA)
            ->getJson('/admin/PkgAutorisation/profiles')
            ->assertOk()
            ->json('data.*.id');

        $this->assertContains($formateurA->profile->id, $ids);
        $this->assertNotContains($formateurB->profile->id, $ids);

        // Non-admin ne peut ni consulter (edit/show) ni modifier le profil d'un autre utilisateur
        $this->actingAs($formateurA)
            ->getJson("/admin/PkgAutorisation/profiles/{$formateurB->profile->id}/edit")
            ->assertStatus(403);

        $this->actingAs($formateurA)
            ->putJson("/admin/PkgAutorisation/profiles/{$formateurB->profile->id}", [
                'phone' => '0600000000',
            ])
            ->assertStatus(403);

        // Tentative de détourner user_id lors de l'update de son propre profil : user_id reste inchangé
        $this->actingAs($formateurA)
            ->putJson("/admin/PkgAutorisation/profiles/{$formateurA->profile->id}", [
                'user_id' => $formateurB->id,
                'phone' => '0655443322',
            ])
            ->assertOk();

        $this->assertSame($formateurA->id, $formateurA->profile->fresh()->user_id);

        // Admin voit tous les profils
        $adminIds = $this->actingAs($admin)
            ->getJson('/admin/PkgAutorisation/profiles')
            ->assertOk()
            ->json('data.*.id');

        $this->assertContains($formateurA->profile->id, $adminIds);
        $this->assertContains($formateurB->profile->id, $adminIds);
    }

    public function test_check_dynamic_permission_redirects_to_modal_edit_and_menu_resolves_profile_id(): void
    {
        $evaluateur = $this->createUserWithRole('evaluateur', [
            'must_change_password' => true,
        ], true);
        $profile = $evaluateur->profile;
        $this->assertNotNull($profile);

        // Redirection forcée vers ?modal=edit&id=<profile_id>
        $response = $this->actingAs($evaluateur)
            ->get('/admin/PkgAutorisation/users');

        $response->assertRedirect(route('profiles.index', [
            'modal' => 'edit',
            'id' => $profile->id,
        ]));

        // Vérification MenuItemService : {auth_profile_id} résolu vers profile->id
        if (Schema::hasTable('menu_items')) {
            $menuService = app(MenuItemService::class);
            $menuService->syncFromCode();
            $tree = $menuService->getSidebarTreeForUser($evaluateur);
            $items = collect($tree)->flatMap(static fn ($section) => $section['items'] ?? []);
            $monProfil = $items->firstWhere('label', 'Mon Profil');

            $this->assertNotNull($monProfil);
            $parts = parse_url($monProfil['url']);
            parse_str($parts['query'] ?? '', $query);
            $this->assertSame(parse_url(route('profiles.index'), PHP_URL_PATH), $parts['path'] ?? '');
            $this->assertSame('edit', $query['modal'] ?? null);
            $this->assertSame((string) $profile->id, $query['id'] ?? null);
        }

        // Garde sûre si profile est null
        Profile::whereKey($profile->id)->delete();
        $evaluateur->refresh();

        $this->actingAs($evaluateur)
            ->get('/admin/PkgAutorisation/users')
            ->assertRedirect(route('profiles.index'));
    }
}
