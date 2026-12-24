<?php

namespace Tests\Feature\PkgBlog\Article;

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

class ArticleV3Test extends TestCase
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
            'name' => 'NoPerm Article ' . $uid,
            'email' => "noperm_article_{$uid}@solicode.test",
            'password' => Hash::make('password'),
            'reference' => 'noperm_article_' . $uid,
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
            'index-article', 'show-article', 'create-article', 'store-article',
            'edit-article', 'update-article', 'destroy-article',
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
            'name' => 'Root Article ' . $uid,
            'email' => "root_article_{$uid}@solicode.test",
            'password' => Hash::make('password'),
            'reference' => 'root_article_' . $uid,
            'must_change_password' => false,
        ]);
        $user->assignRole($rootRole);

        return $user;
    }

    public function test_articles_require_permissions(): void
    {
        $user = $this->createUserWithoutPermissions();

        $this->actingAs($user)
            ->get('/admin/PkgBlog/articles')
            ->assertStatus(403);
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

    public function test_article_base3_service_and_admin3_controller_architecture_and_hooks_compatibility(): void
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

        // Statistiques dynamiques et configuration V3 sur index JSON
        $indexRes = $this->actingAs($user)
            ->getJson('/admin/PkgBlog/articles')
            ->assertOk()
            ->assertJsonStructure([
                'stats' => [['label', 'code', 'value']],
                'inlineFields',
                'editableFields',
                'viewTypes',
            ]);

        $statCodes = collect($indexRes->json('stats'))->pluck('code')->all();
        $this->assertContains('total', $statCodes);
        $this->assertContains('publies', $statCodes);
        $this->assertContains('brouillons', $statCodes);
        $this->assertContains('categorie_' . $catA->id, $statCodes);

        // Récupération des métadonnées et ETag pour édition inline
        $metaRes = $this->actingAs($user)
            ->getJson("/admin/PkgBlog/articles/{$art1->id}/field/titre/meta")
            ->assertOk()
            ->assertJsonPath('writable', true)
            ->assertJsonPath('field', 'titre');

        $etag = (string) $metaRes->json('etag');
        $this->assertNotEmpty($etag);

        // Conflit ETag -> 409
        $this->actingAs($user)
            ->withHeaders(['If-Match' => 'invalid-etag'])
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

    public function test_article_v3_url_filter_and_sort_persistence(): void
    {
        $user = $this->createRootUser();
        $suffix = Str::lower(Str::random(6));

        $cat1 = Categorie::create([
            'nom' => 'URL Cat 1 ' . $suffix,
            'reference' => 'url-cat1-' . $suffix,
        ]);
        $cat2 = Categorie::create([
            'nom' => 'URL Cat 2 ' . $suffix,
            'reference' => 'url-cat2-' . $suffix,
        ]);
        $tag1 = Tag::create(['nom' => 'URL Tag 1 ' . $suffix, 'reference' => 'url-tag1-' . $suffix]);
        $tag2 = Tag::create(['nom' => 'URL Tag 2 ' . $suffix, 'reference' => 'url-tag2-' . $suffix]);

        $artAlpha = Article::create([
            'titre' => 'Alpha URL ' . $suffix,
            'est_publie' => false,
            'categorie_id' => $cat1->id,
            'reference' => 'url-art-a-' . $suffix,
        ]);
        $artAlpha->tags()->sync([$tag1->id]);

        $artZulu = Article::create([
            'titre' => 'Zulu URL ' . $suffix,
            'est_publie' => false,
            'categorie_id' => $cat1->id,
            'reference' => 'url-art-z-' . $suffix,
        ]);
        $artZulu->tags()->sync([$tag1->id]);

        $artOther = Article::create([
            'titre' => 'Other URL ' . $suffix,
            'est_publie' => true,
            'categorie_id' => $cat2->id,
            'reference' => 'url-art-o-' . $suffix,
        ]);
        $artOther->tags()->sync([$tag2->id]);

        // Article active syncFiltersInUrl et liste dynamiquement tous les filtres dans initialFilters
        $this->actingAs($user)
            ->get('/admin/PkgBlog/articles')
            ->assertOk()
            ->assertSee('"syncFiltersInUrl":true', false)
            ->assertSee('"initialFilters":{"categorie_id":"","tag_id":"","est_publie":""}', false);

        // Rechargement HTML avec filtres + tri ASC
        $queryAsc = "/admin/PkgBlog/articles?categorie_id={$cat1->id}&tag_id={$tag1->id}&est_publie=0&sort=titre&dir=asc";
        $htmlAsc = $this->actingAs($user)->get($queryAsc)->assertOk()->getContent();
        $this->assertMatchesRegularExpression('/<option value="' . $cat1->id . '"[^>]*selected/', $htmlAsc);
        $this->assertMatchesRegularExpression('/<option value="' . $tag1->id . '"[^>]*selected/', $htmlAsc);
        $this->assertMatchesRegularExpression('/<option value="0"[^>]*selected/', $htmlAsc);
        $this->assertStringContainsString($artAlpha->titre, $htmlAsc);
        $this->assertStringContainsString($artZulu->titre, $htmlAsc);
        $this->assertStringNotContainsString($artOther->titre, $htmlAsc);
        $this->assertTrue(strpos($htmlAsc, $artAlpha->titre) < strpos($htmlAsc, $artZulu->titre));

        // Rechargement HTML avec filtres + tri DESC
        $queryDesc = "/admin/PkgBlog/articles?categorie_id={$cat1->id}&tag_id={$tag1->id}&est_publie=0&sort=titre&dir=desc";
        $htmlDesc = $this->actingAs($user)->get($queryDesc)->assertOk()->getContent();
        $this->assertTrue(strpos($htmlDesc, $artZulu->titre) < strpos($htmlDesc, $artAlpha->titre));

        // Cohérence JSON avec les mêmes paramètres URL
        $jsonRes = $this->actingAs($user)->getJson($queryDesc)->assertOk();
        $ids = collect($jsonRes->json('data'))->pluck('id')->all();
        $this->assertSame([$artZulu->id, $artAlpha->id], $ids);
    }

    public function test_article_uses_crud_stats_v3_component_and_persists_pinned_filters(): void
    {
        $user = $this->createRootUser();
        $suffix = Str::lower(Str::random(6));

        $cat = Categorie::create(['nom' => 'StatCat ' . $suffix, 'reference' => 'stat-cat-' . $suffix]);
        $artPub = Article::create([
            'titre' => 'Publie ' . $suffix,
            'est_publie' => true,
            'categorie_id' => $cat->id,
            'reference' => 'stat-pub-' . $suffix,
        ]);
        $artDraft = Article::create([
            'titre' => 'Brouillon ' . $suffix,
            'est_publie' => false,
            'categorie_id' => $cat->id,
            'reference' => 'stat-drf-' . $suffix,
        ]);

        // Rendu du composant générique <x-crud-stats-v3 /> avec <template x-if> et texte "Supprimer filtre"
        $html = $this->actingAs($user)->get('/admin/PkgBlog/articles')->assertOk()->getContent();
        $this->assertStringContainsString('Supprimer filtre', $html);
        $this->assertStringContainsString('<template x-if="hasActiveFilters">', $html);
        $this->assertStringContainsString('Cliquer pour supprimer le filtre', $html);

        // Épinglage d'un filtre statistique (est_publie=0) puis rechargement sans paramètres URL
        $this->actingAs($user)
            ->postJson(route('userModelFilters.pin'), [
                'model_name' => 'article',
                'context_key' => 'article',
                'filters' => ['est_publie' => '0'],
            ])
            ->assertOk()
            ->assertJsonPath('pinned', true);

        $pinnedHtml = $this->actingAs($user)->get('/admin/PkgBlog/articles')->assertOk()->getContent();
        $this->assertStringContainsString('"isFilterPinned":true', $pinnedHtml);
        $this->assertStringContainsString('"est_publie":"0"', $pinnedHtml);
        $this->assertStringContainsString($artDraft->titre, $pinnedHtml);
        $this->assertStringNotContainsString($artPub->titre, $pinnedHtml);

        // Détachement (équivalent clic "Supprimer filtre")
        $this->actingAs($user)
            ->deleteJson(route('userModelFilters.unpin'), [
                'model_name' => 'article',
                'context_key' => 'article',
            ])
            ->assertOk()
            ->assertJsonPath('pinned', false);
    }

    public function test_article_v3_renders_generic_widgets_view_and_persists_view_type_in_url(): void
    {
        $user = $this->createRootUser();
        $suffix = Str::lower(Str::random(6));
        $cat = Categorie::create(['nom' => 'WidgetCat ' . $suffix, 'reference' => 'w-cat-' . $suffix]);
        Article::create([
            'titre' => 'Article Carte ' . $suffix,
            'contenu' => '<p>Contenu extrait carte</p>',
            'est_publie' => true,
            'categorie_id' => $cat->id,
            'reference' => 'w-art-' . $suffix,
        ]);

        // 1. HTML inclut la vue générique _widgets / crud-widgets-grid + viewTypes + widgetViewConfig
        $html = $this->actingAs($user)->get('/admin/PkgBlog/articles?view_type=widgets')->assertOk()->getContent();
        $this->assertStringContainsString('crud-widgets-grid', $html);
        $this->assertStringContainsString('"type":"widgets"', $html);
        $this->assertStringContainsString('"widgetViewConfig":', $html);
        $this->assertStringContainsString('"viewType":"widgets"', $html);

        // 2. Endpoint JSON retourne widgetViewConfig avec les badges déduits automatiquement et toString
        $this->actingAs($user)
            ->getJson('/admin/PkgBlog/articles?view_type=widgets')
            ->assertOk()
            ->assertJsonPath('viewType', 'widgets')
            ->assertJsonPath('widgetViewConfig.title_field', 'label')
            ->assertJsonPath('widgetViewConfig.subtitle_field', 'contenu')
            ->assertJsonStructure(['data' => [['id', 'label', 'toString']]]);
    }

    public function test_article_v3_inline_boolean_buttons_and_bulk_update_est_publie(): void
    {
        $user = $this->createRootUser();
        $suffix = Str::lower(Str::random(6));
        $cat = Categorie::create([
            'nom' => 'BoolCat ' . $suffix,
            'reference' => 'bool-cat-' . $suffix,
        ]);

        $art1 = Article::create([
            'titre' => 'Bool Art 1 ' . $suffix,
            'est_publie' => false,
            'categorie_id' => $cat->id,
            'reference' => 'bool-art-1-' . $suffix,
        ]);
        $art2 = Article::create([
            'titre' => 'Bool Art 2 ' . $suffix,
            'est_publie' => false,
            'categorie_id' => $cat->id,
            'reference' => 'bool-art-2-' . $suffix,
        ]);

        // 1. La vue table expose les 2 boutons directs [Oui]/[Non] sans <select> pour est_publie
        $html = $this->actingAs($user)->get('/admin/PkgBlog/articles')->assertOk()->getContent();
        $this->assertStringContainsString('inlineEdit.value = true; commitInlineEdit()', $html);
        $this->assertStringContainsString('inlineEdit.value = false; commitInlineEdit()', $html);
        $this->assertStringContainsString('@keydown.escape.prevent="cancelInlineEdit()"', $html);

        // 2. PATCH inline est_publie : false -> true
        $metaFalse = $this->actingAs($user)
            ->getJson("/admin/PkgBlog/articles/{$art1->id}/field/est_publie/meta")
            ->assertOk()
            ->assertJsonPath('writable', true)
            ->assertJsonPath('type', 'boolean');

        $this->assertFalse((bool) $metaFalse->json('value'));
        $etag1 = (string) $metaFalse->json('etag');

        $this->actingAs($user)
            ->withHeaders(['If-Match' => $etag1])
            ->patchJson("/admin/PkgBlog/articles/{$art1->id}/inline", [
                'changes' => ['est_publie' => true],
            ])
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('item.est_publie', true);

        $this->assertTrue((bool) Article::find($art1->id)?->est_publie);

        // 3. PATCH inline est_publie : true -> false
        $metaTrue = $this->actingAs($user)
            ->getJson("/admin/PkgBlog/articles/{$art1->id}/field/est_publie/meta")
            ->assertOk()
            ->assertJsonPath('type', 'boolean');

        $this->assertTrue((bool) $metaTrue->json('value'));
        $etag2 = (string) $metaTrue->json('etag');

        $this->actingAs($user)
            ->withHeaders(['If-Match' => $etag2])
            ->patchJson("/admin/PkgBlog/articles/{$art1->id}/inline", [
                'changes' => ['est_publie' => false],
            ])
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('item.est_publie', false);

        $this->assertFalse((bool) Article::find($art1->id)?->est_publie);

        // 4. Bulk update sur est_publie : false -> true puis true -> false
        $this->actingAs($user)
            ->postJson('/admin/PkgBlog/articles/bulk-update', [
                'article_ids' => [$art1->id, $art2->id],
                'fields_modifiables' => ['est_publie'],
                'est_publie' => true,
            ])
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertTrue((bool) Article::find($art1->id)?->est_publie);
        $this->assertTrue((bool) Article::find($art2->id)?->est_publie);

        $this->actingAs($user)
            ->postJson('/admin/PkgBlog/articles/bulk-update', [
                'article_ids' => [$art1->id, $art2->id],
                'fields_modifiables' => ['est_publie'],
                'est_publie' => false,
            ])
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertFalse((bool) Article::find($art1->id)?->est_publie);
        $this->assertFalse((bool) Article::find($art2->id)?->est_publie);
    }
}
