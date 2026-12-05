<?php

namespace Tests\Feature\PkgBlog;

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
use Modules\PkgBlog\Models\Tag;
use Tests\TestCase;

class CategorieAndArticleV3Test extends TestCase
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
            if (!Schema::hasTable('categories') || !Schema::hasTable('articles') || !Schema::hasTable('tags')) {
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
            'name' => 'NoPerm Blog ' . $uid,
            'email' => "noperm_blog_{$uid}@solicode.test",
            'password' => Hash::make('password'),
            'reference' => 'noperm_blog_' . $uid,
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
            'index-article', 'show-article', 'create-article', 'store-article',
            'edit-article', 'update-article', 'destroy-article',
            'index-tag',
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
            'name' => 'Root Blog ' . $uid,
            'email' => "root_blog_{$uid}@solicode.test",
            'password' => Hash::make('password'),
            'reference' => 'root_blog_' . $uid,
            'must_change_password' => false,
        ]);
        $user->assignRole($rootRole);

        return $user;
    }

    public function test_categories_and_articles_require_permissions(): void
    {
        $user = $this->createUserWithoutPermissions();

        $this->actingAs($user)
            ->get('/admin/PkgBlog/categories')
            ->assertStatus(403);

        $this->actingAs($user)
            ->get('/admin/PkgBlog/articles')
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

        $this->actingAs($user)
            ->deleteJson("/admin/PkgBlog/articles/{$article->id}")
            ->assertOk();
        $this->actingAs($user)
            ->deleteJson("/admin/PkgBlog/categories/{$catId}")
            ->assertOk();

        $this->assertNull(Categorie::find($catId));
    }

    public function test_article_v3_crud_tags_sync_and_scoped_filter_for_edit_has_many(): void
    {
        $user = $this->createRootUser();
        $suffix = Str::lower(Str::random(6));

        $cat1 = Categorie::create([
            'nom' => 'Cat Filter 1 ' . $suffix,
            'reference' => 'cat-f1-' . $suffix,
        ]);
        $cat2 = Categorie::create([
            'nom' => 'Cat Filter 2 ' . $suffix,
            'reference' => 'cat-f2-' . $suffix,
        ]);
        $tag1 = Tag::create(['nom' => 'TagOne ' . $suffix, 'reference' => 'tag1-' . $suffix]);
        $tag2 = Tag::create(['nom' => 'TagTwo ' . $suffix, 'reference' => 'tag2-' . $suffix]);

        $this->actingAs($user)
            ->get('/admin/PkgBlog/articles')
            ->assertOk()
            ->assertSee('article-crud', false)
            ->assertSee('article-form-modal', false)
            ->assertSee('gapp-ui-context', false)
            ->assertDontSee('window.viewState', false)
            ->assertDontSee('window.sessionState', false)
            ->assertDontSee('window.contextState', false)
            ->assertSee('data-gapp-filter="categorie_id"', false)
            ->assertSee('data-gapp-filter="tag_id"', false)
            ->assertSee('data-gapp-filter="est_publie"', false);

        // Validation error on missing required fields
        $this->actingAs($user)
            ->postJson('/admin/PkgBlog/articles', [
                'titre' => '',
                'est_publie' => true,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['titre', 'categorie_id']);

        // Store article in Cat 1 with empty date_publication (normalized to null) and tags[]
        $res1 = $this->actingAs($user)
            ->postJson('/admin/PkgBlog/articles', [
                'titre' => 'Article Scoped 1 ' . $suffix,
                'contenu' => '<p>Corps 1</p>',
                'est_publie' => true,
                'date_publication' => '',
                'categorie_id' => $cat1->id,
                'tags' => [$tag1->id, $tag2->id],
            ])
            ->assertStatus(201)
            ->assertJsonPath('item.categorie_id', $cat1->id)
            ->assertJsonPath('item.est_publie', true)
            ->assertJsonPath('item.tags', [$tag1->id, $tag2->id]);

        $art1Id = (int) $res1->json('item.id');

        $art2 = Article::create([
            'titre' => 'Article Scoped 2 ' . $suffix,
            'contenu' => '<p>Corps 2</p>',
            'est_publie' => false,
            'categorie_id' => $cat2->id,
            'reference' => 'art-s2-' . $suffix,
        ]);

        // Scope filter used by Categorie edit_has_many (?categorie_id=...)
        $scopedList = $this->actingAs($user)
            ->getJson("/admin/PkgBlog/articles?categorie_id={$cat1->id}")
            ->assertOk();

        $returnedIds = collect($scopedList->json('data'))->pluck('id')->all();
        $this->assertContains($art1Id, $returnedIds);
        $this->assertNotContains($art2->id, $returnedIds);

        // Tag filter (?tag_id=...) et statut (?est_publie=0)
        $tagFiltered = $this->actingAs($user)
            ->getJson("/admin/PkgBlog/articles?tag_id={$tag1->id}")
            ->assertOk();
        $tagFilteredIds = collect($tagFiltered->json('data'))->pluck('id')->all();
        $this->assertContains($art1Id, $tagFilteredIds);
        $this->assertNotContains($art2->id, $tagFilteredIds);

        $draftFiltered = $this->actingAs($user)
            ->getJson('/admin/PkgBlog/articles?est_publie=0')
            ->assertOk();
        $draftIds = collect($draftFiltered->json('data'))->pluck('id')->all();
        $this->assertContains($art2->id, $draftIds);
        $this->assertNotContains($art1Id, $draftIds);

        // Update article with date_publication & reduced tags
        $this->actingAs($user)
            ->putJson("/admin/PkgBlog/articles/{$art1Id}", [
                'titre' => 'Article Updated ' . $suffix,
                'contenu' => '<p>Corps Updated</p>',
                'est_publie' => false,
                'date_publication' => '2026-12-05 15:30',
                'categorie_id' => $cat1->id,
                'tags' => [$tag2->id],
            ])
            ->assertOk()
            ->assertJsonPath('item.titre', 'Article Updated ' . $suffix)
            ->assertJsonPath('item.est_publie', false)
            ->assertJsonPath('item.date_publication', '2026-12-05 15:30')
            ->assertJsonPath('item.tags', [$tag2->id]);

        // Bulk update synchronous (est_publie + tags)
        $this->actingAs($user)
            ->postJson('/admin/PkgBlog/articles/bulk-update', [
                'article_ids' => [$art1Id, $art2->id],
                'fields_modifiables' => ['est_publie', 'tags'],
                'est_publie' => true,
                'tags' => [$tag1->id],
            ])
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertTrue((bool) Article::find($art2->id)?->est_publie);
        $this->assertSame([$tag1->id], Article::find($art2->id)?->tags()->pluck('tags.id')->map(fn ($v) => (int) $v)->all());

        // Bulk delete articles
        $this->actingAs($user)
            ->postJson('/admin/PkgBlog/articles/bulk-delete', [
                'ids' => [$art1Id, $art2->id],
            ])
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertNull(Article::find($art1Id));
        $this->assertNull(Article::find($art2->id));
    }

    public function test_tag_v1_crud_remains_functional(): void
    {
        $user = $this->createRootUser();

        $this->actingAs($user)
            ->get('/admin/PkgBlog/tags')
            ->assertOk();
    }

    public function test_base3_service_and_admin3_controller_architecture_and_hooks_compatibility(): void
    {
        $service = app(\Modules\PkgBlog\Services\ArticleService::class);
        $controller = app(\Modules\PkgBlog\Controllers\ArticleController::class);

        $this->assertInstanceOf(\Modules\Core\Services\Base3Service::class, $service);
        $this->assertNotInstanceOf(\Modules\Core\Services\BaseService::class, $service);
        $this->assertInstanceOf(\Modules\Core\Controllers\Base\CrudController::class, $controller);
        $this->assertInstanceOf(\Modules\Core\Controllers\Base\Admin3Controller::class, $controller);
        $this->assertNotInstanceOf(\Modules\Core\Controllers\Base\AdminController::class, $controller);

        // Vérifier l'absence réelle de propriétés ou imports ContextState / SessionState / SetViewStateMiddleware
        $admin3Ref = new \ReflectionClass($controller);
        $base3Ref = new \ReflectionClass($service);
        $this->assertFalse($admin3Ref->hasProperty('contextState'));
        $this->assertFalse($admin3Ref->hasProperty('sessionState'));
        $this->assertFalse($admin3Ref->hasProperty('viewState'));
        $this->assertFalse($base3Ref->hasProperty('sessionState'));
        $admin3Source = (string) file_get_contents(base_path('modules/Core/Controllers/Base/Admin3Controller.php'));
        $crudSource = (string) file_get_contents(base_path('modules/Core/Controllers/Base/CrudController.php'));
        $this->assertDoesNotMatchRegularExpression('/^\s*use\s+.*(ContextState|SessionState|SetViewStateMiddleware)/m', $admin3Source);
        $this->assertDoesNotMatchRegularExpression('/^\s*use\s+.*(ContextState|SessionState|SetViewStateMiddleware)/m', $crudSource);

        // Compatibilité FilterTrait sans ViewStateService
        $filters = $service->getFieldsFilterable();
        $this->assertIsArray($filters);
        $this->assertSame(['categorie_id', 'tag_id', 'est_publie'], array_column($filters, 'field'));

        // Compatibilité hooks beforeCreateRules / afterCreateRules sur Base3Service
        $suffix = Str::lower(Str::random(6));
        $categorie = Categorie::create([
            'nom' => 'Hook Cat ' . $suffix,
            'reference' => 'cat-hook-' . $suffix,
        ]);

        $hookLog = [];
        $hookService = new class($hookLog) extends \Modules\PkgBlog\Services\Base\BaseArticleService {
            public function __construct(private array &$log)
            {
                parent::__construct();
            }

            protected function beforeCreateRules(array &$data): void
            {
                $this->log[] = 'beforeCreateRules';
                $data['titre'] = trim((string) ($data['titre'] ?? '')) . ' [hook]';
            }

            protected function afterCreateRules($entity): void
            {
                $this->log[] = 'afterCreateRules:' . $entity->id;
            }
        };

        $created = $hookService->create([
            'titre' => 'Hook Article ' . $suffix,
            'est_publie' => true,
            'categorie_id' => $categorie->id,
        ]);

        $this->assertSame('Hook Article ' . $suffix . ' [hook]', $created->titre);
        $this->assertSame(['beforeCreateRules', 'afterCreateRules:' . $created->id], $hookLog);

        // Vérification ArticleRoute.php V3 (avec inline, dataCalcul et updateAttributes)
        $router = app('router');
        $this->assertTrue($router->has('articles.index'));
        $this->assertTrue($router->has('articles.bulkUpdate'));
        $this->assertTrue($router->has('articles.bulkDelete'));
        $this->assertTrue($router->has('articles.getData'));
        $this->assertTrue($router->has('articles.field.meta'));
        $this->assertTrue($router->has('articles.patchInline'));
        $this->assertTrue($router->has('articles.dataCalcul'));
        $this->assertTrue($router->has('articles.updateAttributes'));

        // Vérification architecture Categorie (Base3Service, CrudController, Admin3Controller, CategorieRoute)
        $categorieService = app(\Modules\PkgBlog\Services\CategorieService::class);
        $categorieController = app(\Modules\PkgBlog\Controllers\CategorieController::class);
        $this->assertInstanceOf(\Modules\Core\Services\Base3Service::class, $categorieService);
        $this->assertNotInstanceOf(\Modules\Core\Services\BaseService::class, $categorieService);
        $this->assertInstanceOf(\Modules\Core\Controllers\Base\CrudController::class, $categorieController);
        $this->assertInstanceOf(\Modules\Core\Controllers\Base\Admin3Controller::class, $categorieController);
        $this->assertNotInstanceOf(\Modules\Core\Controllers\Base\AdminController::class, $categorieController);

        $this->assertTrue($router->has('categories.index'));
        $this->assertTrue($router->has('categories.bulkUpdate'));
        $this->assertTrue($router->has('categories.bulkDelete'));
        $this->assertTrue($router->has('categories.getData'));
        $this->assertFalse($router->has('categories.field.meta'));
        $this->assertFalse($router->has('categories.patchInline'));
        $this->assertFalse($router->has('categories.dataCalcul'));
        $this->assertFalse($router->has('categories.updateAttributes'));
    }

    public function test_article_v3_inline_edit_stats_calcul_update_attributes_and_bulk_job(): void
    {
        $user = $this->createRootUser();
        $suffix = Str::lower(Str::random(6));

        $catA = Categorie::create([
            'nom' => 'Stat Cat A ' . $suffix,
            'reference' => 'cat-sa-' . $suffix,
        ]);
        $catB = Categorie::create([
            'nom' => 'Stat Cat B ' . $suffix,
            'reference' => 'cat-sb-' . $suffix,
        ]);

        $art1 = Article::create([
            'titre' => 'Inline Art 1 ' . $suffix,
            'est_publie' => false,
            'categorie_id' => $catA->id,
            'reference' => 'art-in1-' . $suffix,
        ]);
        $art2 = Article::create([
            'titre' => 'Inline Art 2 ' . $suffix,
            'est_publie' => true,
            'categorie_id' => $catB->id,
            'reference' => 'art-in2-' . $suffix,
        ]);

        $tagStat = Tag::create([
            'nom' => 'Stat Tag ' . $suffix,
            'reference' => 'tag-stat-' . $suffix,
        ]);
        $art1->tags()->sync([$tagStat->id]);

        // Index JSON expose stats (total, publies, brouillons, par catégorie et tag), inlineFields et viewTypes
        $indexRes = $this->actingAs($user)
            ->getJson('/admin/PkgBlog/articles')
            ->assertOk()
            ->assertJsonFragment(['code' => 'total'])
            ->assertJsonFragment(['code' => 'publies'])
            ->assertJsonFragment(['code' => 'brouillons'])
            ->assertJsonFragment(['code' => 'categorie_' . $catA->id, 'value' => 1])
            ->assertJsonFragment(['code' => 'categorie_' . $catB->id, 'value' => 1])
            ->assertJsonFragment(['code' => 'tag_' . $tagStat->id, 'value' => 1]);

        $this->assertContains('titre', $indexRes->json('inlineFields'));
        $this->assertContains('categorie_id', $indexRes->json('inlineFields'));

        // FieldMeta string & select
        $metaRes = $this->actingAs($user)
            ->getJson("/admin/PkgBlog/articles/{$art1->id}/field/titre/meta")
            ->assertOk()
            ->assertJsonPath('field', 'titre')
            ->assertJsonPath('type', 'string')
            ->assertJsonPath('writable', true);

        $etag = (string) $metaRes->json('etag');
        $this->assertNotEmpty($etag);

        $this->actingAs($user)
            ->getJson("/admin/PkgBlog/articles/{$art1->id}/field/categorie_id/meta")
            ->assertOk()
            ->assertJsonPath('field', 'categorie_id')
            ->assertJsonPath('type', 'select')
            ->assertJsonFragment(['value' => (string) $catA->id, 'label' => $catA->nom]);

        // Conflit ETag -> 409
        $this->actingAs($user)
            ->withHeaders(['If-Match' => 'stale-etag'])
            ->patchJson("/admin/PkgBlog/articles/{$art1->id}/inline", [
                'changes' => ['titre' => 'Conflict Title'],
            ])
            ->assertStatus(409);

        // Validation inline -> 422
        $this->actingAs($user)
            ->withHeaders(['If-Match' => $etag])
            ->patchJson("/admin/PkgBlog/articles/{$art1->id}/inline", [
                'changes' => ['titre' => ''],
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['titre']);

        // Patch inline réussi -> 200
        $this->actingAs($user)
            ->withHeaders(['If-Match' => $etag])
            ->patchJson("/admin/PkgBlog/articles/{$art1->id}/inline", [
                'changes' => ['titre' => 'Inline Art Modifie ' . $suffix],
            ])
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('item.titre', 'Inline Art Modifie ' . $suffix);

        $this->assertSame('Inline Art Modifie ' . $suffix, Article::find($art1->id)?->titre);

        // Calcul dynamique de formulaire
        $this->actingAs($user)
            ->postJson('/admin/PkgBlog/articles/data-calcul', [
                'id' => $art1->id,
                'titre' => 'Calcul Titre',
                'categorie_id' => $catB->id,
            ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('entity.titre', 'Calcul Titre');

        // Mise à jour partielle type widget (updateAttributes)
        $this->actingAs($user)
            ->postJson('/admin/PkgBlog/articles/update-attributes', [
                'id' => $art1->id,
                'est_publie' => true,
            ])
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertTrue((bool) Article::find($art1->id)?->est_publie);

        // Bulk update via BulkEditJob retourne traitement_token et met à jour les entités
        $bulkRes = $this->actingAs($user)
            ->postJson('/admin/PkgBlog/articles/bulk-update', [
                'article_ids' => [$art1->id, $art2->id],
                'fields_modifiables' => ['categorie_id'],
                'categorie_id' => $catA->id,
            ])
            ->assertOk()
            ->assertJsonPath('success', true);

        $token = (string) $bulkRes->json('traitement_token');
        $this->assertNotEmpty($token);
        $this->assertSame($catA->id, Article::find($art2->id)?->categorie_id);

        $this->actingAs($user)
            ->getJson("/admin/traitement/status/{$token}")
            ->assertOk()
            ->assertJsonPath('status', 'done');
    }
}
