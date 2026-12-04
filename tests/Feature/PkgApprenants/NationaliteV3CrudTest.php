<?php

namespace Tests\Feature\PkgApprenants;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Modules\PkgApprenants\Models\Nationalite;
use Modules\PkgAutorisation\Models\Permission;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Tests\TestCase;

class NationaliteV3CrudTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        $this->afterApplicationCreated(function () {
            try {
                if (!Schema::hasTable('nationalites')) {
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
            if (!Schema::hasTable('nationalites')) {
                $this->markTestSkipped('Les tables PkgApprenants ne sont pas migrées sur la base de test.');
            }
        } catch (\Throwable $e) {
            $this->markTestSkipped('Base de test indisponible : ' . $e->getMessage());
        }
    }

    private function createUserWithPermissions(array $permissionNames = []): User
    {
        $uid = Str::lower(Str::random(8));
        $user = User::create([
            'name' => 'Test V3 ' . $uid,
            'email' => "test_v3_{$uid}@solicode.test",
            'password' => Hash::make('password'),
            'reference' => 'user_v3_' . $uid,
            'must_change_password' => false,
        ]);

        foreach ($permissionNames as $permName) {
            $permission = Permission::firstOrCreate(
                ['name' => $permName, 'guard_name' => 'web'],
                ['reference' => $permName]
            );
            $user->givePermissionTo($permission);
        }

        return $user;
    }

    private function createRootUser(): User
    {
        $uid = Str::lower(Str::random(8));
        $rootRole = Role::firstOrCreate(
            ['name' => 'root', 'guard_name' => 'web'],
            ['reference' => 'root']
        );

        $user = User::create([
            'name' => 'Root V3 ' . $uid,
            'email' => "root_v3_{$uid}@solicode.test",
            'password' => Hash::make('password'),
            'reference' => 'root_v3_' . $uid,
            'must_change_password' => false,
        ]);

        $user->assignRole($rootRole);
        return $user;
    }

    public function test_index_requires_permission(): void
    {
        $user = $this->createUserWithPermissions([]);

        $this->actingAs($user)
            ->get('/admin/PkgApprenants/nationalites')
            ->assertStatus(403);
    }

    public function test_index_renders_v3_layout_without_viewstate_and_returns_json(): void
    {
        $user = $this->createRootUser();
        $code = 'TST_' . Str::upper(Str::random(5));

        Nationalite::create([
            'code' => $code,
            'nom' => 'Nationalité Test',
            'description' => 'Description test V3',
            'reference' => $code,
        ]);

        $htmlResponse = $this->actingAs($user)->get('/admin/PkgApprenants/nationalites');
        $htmlResponse->assertStatus(200);
        $htmlResponse->assertSee('nationalite-crud', false);
        $htmlResponse->assertSee('dataGrid(', false);
        $htmlResponse->assertDontSee('window.viewState', false);
        $htmlResponse->assertDontSee('crudModalManagersConfig', false);

        $jsonResponse = $this->actingAs($user)
            ->getJson("/admin/PkgApprenants/nationalites?search={$code}&sort=code&dir=asc&per_page=10");

        $jsonResponse->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    '*' => ['id', 'code', 'nom', 'description', 'reference', 'label', 'apprenants_count'],
                ],
                'meta' => ['current_page', 'last_page', 'per_page', 'total', 'from', 'to'],
                'permissions' => ['create', 'edit', 'destroy', 'show', 'import', 'export'],
                'permissionsByItem',
            ])
            ->assertJsonFragment(['code' => $code]);
    }

    public function test_create_and_edit_redirect_to_v3_index_modal(): void
    {
        $user = $this->createRootUser();
        $code = 'RED_' . Str::upper(Str::random(5));
        $nat = Nationalite::create([
            'code' => $code,
            'nom' => 'Test Redirect',
            'reference' => $code,
        ]);

        $this->actingAs($user)
            ->get('/admin/PkgApprenants/nationalites/create')
            ->assertRedirect(route('nationalites.index', ['modal' => 'create']));

        $this->actingAs($user)
            ->get("/admin/PkgApprenants/nationalites/{$nat->id}/edit")
            ->assertRedirect(route('nationalites.index', ['modal' => 'edit', 'id' => $nat->id]));
    }

    public function test_store_validation_and_creation_json(): void
    {
        $user = $this->createRootUser();

        $this->actingAs($user)
            ->postJson('/admin/PkgApprenants/nationalites', [
                'code' => '',
                'nom' => 'Sans code',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['code']);

        $code = 'NEW_' . Str::upper(Str::random(5));
        $response = $this->actingAs($user)
            ->postJson('/admin/PkgApprenants/nationalites', [
                'code' => $code,
                'nom' => 'Nouvelle Nationalité',
                'description' => 'Créée via gapp-ui V3',
            ]);

        $response->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('item.code', $code)
            ->assertJsonPath('item.reference', $code);

        $this->assertDatabaseHas('nationalites', [
            'code' => $code,
            'reference' => $code,
        ]);
    }

    public function test_show_update_destroy_and_bulk_delete_json(): void
    {
        $user = $this->createRootUser();

        $code1 = 'UP1_' . Str::upper(Str::random(5));
        $code2 = 'UP2_' . Str::upper(Str::random(5));
        $nat1 = Nationalite::create(['code' => $code1, 'nom' => 'Nat 1', 'reference' => $code1]);
        $nat2 = Nationalite::create(['code' => $code2, 'nom' => 'Nat 2', 'reference' => $code2]);

        $this->actingAs($user)
            ->getJson("/admin/PkgApprenants/nationalites/{$nat1->id}")
            ->assertStatus(200)
            ->assertJsonPath('item.code', $code1)
            ->assertJsonStructure(['item', 'relations' => ['apprenants_count', 'apprenants_preview'], 'permissions']);

        $updatedCode = 'UPD_' . Str::upper(Str::random(5));
        $this->actingAs($user)
            ->putJson("/admin/PkgApprenants/nationalites/{$nat1->id}", [
                'code' => $updatedCode,
                'nom' => 'Nat 1 Modifiée',
                'description' => '<p>Maj OK</p>',
            ])
            ->assertStatus(200)
            ->assertJsonPath('item.code', $updatedCode);

        $this->actingAs($user)
            ->postJson('/admin/PkgApprenants/nationalites/bulk-update', [
                'nationalite_ids' => [$nat1->id, $nat2->id],
                'fields_modifiables' => ['nom', 'description'],
                'nom' => 'Nom Bulk V3',
                'description' => '<p>Description Bulk V3</p>',
            ])
            ->assertStatus(200)
            ->assertJsonPath('success', true);

        $this->assertDatabaseHas('nationalites', [
            'id' => $nat1->id,
            'nom' => 'Nom Bulk V3',
        ]);
        $this->assertDatabaseHas('nationalites', [
            'id' => $nat2->id,
            'nom' => 'Nom Bulk V3',
        ]);

        $this->actingAs($user)
            ->deleteJson("/admin/PkgApprenants/nationalites/{$nat1->id}")
            ->assertStatus(200)
            ->assertJsonPath('success', true);

        $this->assertDatabaseMissing('nationalites', ['id' => $nat1->id]);

        $this->actingAs($user)
            ->postJson('/admin/PkgApprenants/nationalites/bulk-delete', [
                'ids' => [$nat2->id],
            ])
            ->assertStatus(200)
            ->assertJsonPath('success', true);

        $this->assertDatabaseMissing('nationalites', ['id' => $nat2->id]);
    }

    public function test_other_v1_crud_remains_untouched(): void
    {
        $user = $this->createRootUser();

        $response = $this->actingAs($user)->get('/admin/PkgApprenants/niveauxScolaires');
        $response->assertStatus(200);
        $response->assertSee('niveauxScolaire-crud', false);
        $response->assertSee('crudModalManagersConfig', false);
    }
}
