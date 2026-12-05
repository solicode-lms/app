<?php

namespace Tests\Feature\PkgBlog\Categorie;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Modules\PkgAutorisation\Models\Permission;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgBlog\Models\Article;
use Modules\PkgBlog\Models\Categorie;
use Tests\TestCase;

class CategorieV3Test extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        $this->afterApplicationCreated(function () {
            try {
                if (!Schema::hasTable('categories') || !Schema::hasTable('articles')) {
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
            if (!Schema::hasTable('categories') || !Schema::hasTable('articles')) {
                $this->markTestSkipped('Les tables PkgBlog ne sont pas migrées sur la base de test.');
            }
        } catch (\Throwable $e) {
            $this->markTestSkipped('Base de test indisponible : ' . $e->getMessage());
        }
    }

    private function createUserWithoutPermissions(): User
    {
        $uid = Str::lower(Str::random(8));

        return User::create([
            'name' => 'NoPerm Categorie ' . $uid,
            'email' => "noperm_categorie_{$uid}@solicode.test",
            'password' => Hash::make('password'),
            'reference' => 'noperm_categorie_' . $uid,
            'must_change_password' => false,
        ]);
    }

    private function createRootUser(): User
    {
        $uid = Str::lower(Str::random(8));
        $rootRole = Role::firstOrCreate(
            ['name' => 'root', 'guard_name' => 'web'],
            ['reference' => 'root']
        );

        $permissions = [
            'index-categorie', 'show-categorie', 'create-categorie', 'store-categorie',
            'edit-categorie', 'update-categorie', 'destroy-categorie',
        ];
        foreach ($permissions as $permName) {
            $perm = Permission::firstOrCreate(
                ['name' => $permName, 'guard_name' => 'web'],
                ['reference' => $permName]
            );
            if (!$rootRole->hasPermissionTo($perm)) {
                $rootRole->givePermissionTo($perm);
            }
        }

        $user = User::create([
            'name' => 'Root Categorie ' . $uid,
            'email' => "root_categorie_{$uid}@solicode.test",
            'password' => Hash::make('password'),
            'reference' => 'root_categorie_' . $uid,
            'must_change_password' => false,
        ]);
        $user->assignRole($rootRole);

        return $user;
    }

    public function test_categories_require_permissions(): void
    {
        $user = $this->createUserWithoutPermissions();

        $this->actingAs($user)
            ->get('/admin/PkgBlog/categories')
            ->assertStatus(403);
    }

    public function test_categorie_v3_index_renders_edit_has_many_and_json_pagination(): void
    {
        $user = $this->createRootUser();
        $suffix = Str::upper(Str::random(5));
        $categorie = Categorie::create([
            'nom' => 'Cat V3 ' . $suffix,
            'description' => '<p>Description V3</p>',
            'reference' => 'cat-v3-' . Str::lower($suffix),
        ]);

        $htmlResponse = $this->actingAs($user)
            ->get('/admin/PkgBlog/categories')
            ->assertOk();

        $htmlResponse->assertSee('categorie-crud', false);
        $htmlResponse->assertSee('categorie-form-modal', false);
        $htmlResponse->assertSee('categorie-articles-form-modal', false);
        $htmlResponse->assertSee('categorie.articles', false);
        $htmlResponse->assertSee('afterCreateAction', false);
        $htmlResponse->assertSee('"syncFiltersInUrl":true', false);
        $htmlResponse->assertSee('"channel":"categorie.articles","isMany":true,"syncUrl":false,"syncFiltersInUrl":false', false);

        $jsonResponse = $this->actingAs($user)
            ->getJson('/admin/PkgBlog/categories?search=' . urlencode($suffix))
            ->assertOk()
            ->assertJsonStructure([
                'data' => [['id', 'nom', 'description', 'reference']],
                'meta' => ['current_page', 'last_page', 'per_page', 'total', 'from', 'to'],
                'permissions' => ['create', 'edit', 'destroy', 'show'],
                'permissionsByItem' => ['update', 'delete', 'view'],
            ]);

        $ids = collect($jsonResponse->json('data'))->pluck('id')->all();
        $this->assertContains($categorie->id, $ids);
    }

    public function test_categorie_crud_show_with_articles_preview_and_bulk_operations(): void
    {
        $user = $this->createRootUser();
        $suffix = Str::lower(Str::random(6));

        $storeRes = $this->actingAs($user)
            ->postJson('/admin/PkgBlog/categories', [
                'nom' => 'Categorie Alpha ' . $suffix,
                'description' => '<p>Contenu initial</p>',
            ])
            ->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('item.nom', 'Categorie Alpha ' . $suffix);

        $catId = (int) $storeRes->json('item.id');
        $this->assertGreaterThan(0, $catId);

        $article = Article::create([
            'titre' => 'Article lie ' . $suffix,
            'contenu' => '<p>Texte article</p>',
            'est_publie' => true,
            'date_publication' => '2026-12-04 10:00:00',
            'categorie_id' => $catId,
            'reference' => 'art-lie-' . $suffix,
        ]);

        $this->actingAs($user)
            ->getJson("/admin/PkgBlog/categories/{$catId}")
            ->assertOk()
            ->assertJsonPath('item.id', $catId)
            ->assertJsonPath('relations.articles_count', 1)
            ->assertJsonPath('relations.articles_preview.0.id', $article->id);

        $this->actingAs($user)
            ->putJson("/admin/PkgBlog/categories/{$catId}", [
                'nom' => 'Categorie Alpha Modifiee ' . $suffix,
                'description' => '<p>Updated</p>',
            ])
            ->assertOk()
            ->assertJsonPath('item.nom', 'Categorie Alpha Modifiee ' . $suffix);

        $catB = Categorie::create([
            'nom' => 'Categorie Beta ' . $suffix,
            'description' => '<p>Old</p>',
            'reference' => 'cat-beta-' . $suffix,
        ]);

        $this->actingAs($user)
            ->postJson('/admin/PkgBlog/categories/bulk-update', [
                'categorie_ids' => [$catId, $catB->id],
                'fields_modifiables' => ['description'],
                'description' => '<p>Bulk Description Sync</p>',
            ])
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertSame('<p>Bulk Description Sync</p>', Categorie::find($catB->id)?->description);

        $this->actingAs($user)
            ->postJson('/admin/PkgBlog/categories/bulk-delete', [
                'ids' => [$catB->id],
            ])
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertNull(Categorie::find($catB->id));

        $article->delete();
        $this->actingAs($user)
            ->deleteJson("/admin/PkgBlog/categories/{$catId}")
            ->assertOk();

        $this->assertNull(Categorie::find($catId));
    }

    public function test_categorie_base3_service_and_admin3_controller_architecture(): void
    {
        $categorieService = app(\Modules\PkgBlog\Services\CategorieService::class);
        $categorieController = app(\Modules\PkgBlog\Controllers\CategorieController::class);

        $this->assertInstanceOf(\Modules\Core\Services\Base3Service::class, $categorieService);
        $this->assertNotInstanceOf(\Modules\Core\Services\BaseService::class, $categorieService);
        $this->assertInstanceOf(\Modules\Core\Controllers\Base\CrudController::class, $categorieController);
        $this->assertInstanceOf(\Modules\Core\Controllers\Base\Admin3Controller::class, $categorieController);
        $this->assertNotInstanceOf(\Modules\Core\Controllers\Base\AdminController::class, $categorieController);

        $router = app('router');
        $this->assertTrue($router->has('categories.index'));
        $this->assertTrue($router->has('categories.bulkUpdate'));
        $this->assertTrue($router->has('categories.bulkDelete'));
        $this->assertTrue($router->has('categories.getData'));
        $this->assertTrue($router->has('categories.field.meta'));
        $this->assertTrue($router->has('categories.patchInline'));
        $this->assertTrue($router->has('categories.dataCalcul'));
        $this->assertTrue($router->has('categories.updateAttributes'));
    }
}
