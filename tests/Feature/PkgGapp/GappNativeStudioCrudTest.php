<?php

namespace Tests\Feature\PkgGapp;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgGapp\Services\Yaml\YamlGappRepository;
use Symfony\Component\Yaml\Yaml;
use Tests\TestCase;

class GappNativeStudioCrudTest extends TestCase
{
    use DatabaseTransactions;

    private string $tmpGappDir = '';

    protected function setUpTraits()
    {
        try {
            if (!Schema::hasTable('users')) {
                config(['database.connections.mysql.database' => env('TEST_MIGRATED_DB', 'solicode_2026')]);
                DB::purge('mysql');
            }
        } catch (\Throwable) {
            config(['database.connections.mysql.database' => env('TEST_MIGRATED_DB', 'solicode_2026')]);
            DB::purge('mysql');
        }

        return parent::setUpTraits();
    }

    protected function setUp(): void
    {
        parent::setUp();

        $sourceGapp = base_path('gapp');
        if (!is_dir("{$sourceGapp}/catalogue-directives")) {
            $this->markTestSkipped('Le dossier gapp/catalogue-directives/ est absent.');
        }

        $this->tmpGappDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'gapp_native_studio_test_' . Str::random(8);
        $this->copyDirectory($sourceGapp, $this->tmpGappDir);
        app(YamlGappRepository::class)->setBasePath($this->tmpGappDir);
    }

    protected function tearDown(): void
    {
        app(YamlGappRepository::class)->setBasePath(base_path('gapp'));
        if ($this->tmpGappDir !== '' && is_dir($this->tmpGappDir)) {
            $this->deleteDirectory($this->tmpGappDir);
        }
        parent::tearDown();
    }

    private function copyDirectory(string $src, string $dst): void
    {
        @mkdir($dst, 0775, true);
        $it = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($src, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::SELF_FIRST
        );
        foreach ($it as $item) {
            $target = $dst . DIRECTORY_SEPARATOR . $it->getSubPathname();
            if ($item->isDir()) {
                @mkdir($target, 0775, true);
            } else {
                copy($item->getPathname(), $target);
            }
        }
    }

    private function deleteDirectory(string $dir): void
    {
        $it = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($it as $entry) {
            $entry->isDir() ? @rmdir($entry->getPathname()) : @unlink($entry->getPathname());
        }
        @rmdir($dir);
    }

    private function createUserWithRole(string $roleName): User
    {
        $uid = Str::lower(Str::random(8));
        $role = Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'web'], ['reference' => $roleName]);

        $user = User::create([
            'name' => 'User ' . $roleName . ' ' . $uid,
            'email' => "native_{$roleName}_{$uid}@solicode.test",
            'password' => Hash::make('password'),
            'reference' => "native_{$roleName}_{$uid}",
            'must_change_password' => false,
        ]);
        $user->assignRole($role);

        return $user;
    }

    public function test_gapp_package_and_entity_hub_with_has_many_summaries_and_cli_endpoints(): void
    {
        $gappUser = $this->createUserWithRole(Role::GAPP_ROLE);

        // 1. GappPackage : index HTML + JSON + show (HasMany gappEntities)
        $this->actingAs($gappUser)
            ->get(route('gappPackages.index'))
            ->assertStatus(200)
            ->assertSee('Packages Gapp', false);

        $pkgJson = $this->actingAs($gappUser)
            ->getJson(route('gappPackages.index'))
            ->assertStatus(200);
        $pkgBlog = collect($pkgJson->json('data'))->firstWhere('name', 'PkgBlog');
        $this->assertNotNull($pkgBlog);

        $pkgShow = $this->actingAs($gappUser)
            ->getJson(route('gappPackages.show', ['gappPackage' => $pkgBlog['id']]))
            ->assertStatus(200);
        $this->assertGreaterThanOrEqual(2, (int) $pkgShow->json('relations.gappEntities_count'));

        // 2. GappEntity : index HTML + filtre par package + show (3 relations HasMany) + audit + CLI simulé
        $this->actingAs($gappUser)
            ->get(route('gappEntities.index'))
            ->assertStatus(200)
            ->assertSee('Entités Gapp', false)
            ->assertSee('Sync SQL', false);

        $entJson = $this->actingAs($gappUser)
            ->getJson(route('gappEntities.index', ['gapp_package_id' => $pkgBlog['id']]))
            ->assertStatus(200);
        $article = collect($entJson->json('data'))->firstWhere('name', 'Article');
        $this->assertNotNull($article);

        $entShow = $this->actingAs($gappUser)
            ->getJson(route('gappEntities.show', ['gappEntity' => $article['id']]))
            ->assertStatus(200);
        $this->assertGreaterThan(0, (int) $entShow->json('relations.gappAttributes_count'));
        $this->assertGreaterThan(0, (int) $entShow->json('relations.gappRelations_count'));
        $this->assertGreaterThan(0, (int) $entShow->json('relations.gappAppliedDirectives_count'));

        $this->actingAs($gappUser)
            ->getJson(route('gappEntities.auditSummary', ['id' => $article['id']]))
            ->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('entity.name', 'Article');

        $this->actingAs($gappUser)
            ->postJson(route('gappEntities.makeCrud', ['id' => $article['id']]))
            ->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('simulated', true);

        $this->actingAs($gappUser)
            ->postJson(route('gappEntities.cliAction'), ['action' => 'check:version'])
            ->assertStatus(200)
            ->assertJsonPath('success', true);
    }

    public function test_gapp_attribute_inline_flags_and_relation_display_update(): void
    {
        $root = $this->createUserWithRole('root');
        $repo = app(YamlGappRepository::class);
        $article = $repo->findModelByName('Article');
        $this->assertNotNull($article);

        // 1. Liste filtrée sur Article (contexte EditHasMany)
        $attrRes = $this->actingAs($root)
            ->getJson(route('gappAttributes.index', ['filters' => ['gapp_entity_id' => $article['id']]]))
            ->assertStatus(200);
        $titreAttr = collect($attrRes->json('data'))->firstWhere('name', 'titre');
        $this->assertNotNull($titreAttr);

        // Toggle inline `filterable` -> persiste dans Article.yaml
        $this->actingAs($root)
            ->patchJson(route('gappAttributes.patchInline', ['id' => $titreAttr['id']]), [
                'changes' => ['filterable' => false],
            ])
            ->assertStatus(200)
            ->assertJsonPath('ok', true);

        $articleYaml = Yaml::parseFile("{$this->tmpGappDir}/entities/PkgBlog/Article.yaml");
        $this->assertFalse($articleYaml['attributes']['titre']['filterable'] ?? true);

        // Création d'un champ calculable sur Article
        $this->actingAs($root)
            ->postJson(route('gappAttributes.store'), [
                'gapp_entity_id' => $article['id'],
                'name' => 'resume_court',
                'data_type' => 'String',
                'calculable' => true,
                'table_visible' => true,
                'in_form' => false,
                'db_nullable' => true,
            ])
            ->assertStatus(201);

        $articleSchema = Yaml::parseFile("{$this->tmpGappDir}/schemas/PkgBlog/Article.schema.yaml");
        $this->assertArrayHasKey('resume_court', $articleSchema['columns'] ?? []);

        // 2. GappRelation : filtrage sur Article + mise à jour `display` sur `tags`
        $relRes = $this->actingAs($root)
            ->getJson(route('gappRelations.index', ['filters' => ['gapp_entity_id' => $article['id']]]))
            ->assertStatus(200);
        $tagsRel = collect($relRes->json('data'))->firstWhere('key', 'tags');
        $this->assertNotNull($tagsRel);

        $this->actingAs($root)
            ->patchJson(route('gappRelations.patchInline', ['id' => $tagsRel['id']]), [
                'changes' => ['display' => 'relation_manager_tab'],
            ])
            ->assertStatus(200)
            ->assertJsonPath('ok', true);

        $articleYamlAfter = Yaml::parseFile("{$this->tmpGappDir}/entities/PkgBlog/Article.yaml");
        $this->assertSame('relation_manager_tab', $articleYamlAfter['relations']['tags']['display'] ?? null);
    }

    public function test_gapp_applied_directive_crud_data_calcul_pending_changes_and_mixin_crud(): void
    {
        $root = $this->createUserWithRole('root');
        $repo = app(YamlGappRepository::class);
        $tag = $repo->findModelByName('Tag');
        $this->assertNotNull($tag);
        $formModeDef = $repo->findDirectiveDefinition('entity', 'form_mode');
        $this->assertNotNull($formModeDef);

        // 1. dataCalcul handler `resolve_directive_meta`
        $calcRes = $this->actingAs($root)
            ->postJson(route('gappAppliedDirectives.dataCalcul'), [
                '__handler' => 'resolve_directive_meta',
                'scope' => 'entity',
                'gapp_entity_id' => $tag['id'],
                'catalogue_directive_id' => $formModeDef['id'],
            ])
            ->assertStatus(200)
            ->assertJsonPath('entity.__directive_meta.slug', 'form_mode')
            ->assertJsonPath('entity.__directive_meta.is_implemented', true);
        $this->assertNotEmpty($calcRes->json('entity.__directive_meta.value_options'));

        // 2. Rejet 422 si valeur invalide sur directive stricte
        $this->actingAs($root)
            ->postJson(route('gappAppliedDirectives.store'), [
                'scope' => 'entity',
                'gapp_entity_id' => $tag['id'],
                'catalogue_directive_id' => $formModeDef['id'],
                'value' => 'mode_invalide_xyz',
            ])
            ->assertStatus(422);

        // 3. Création valide -> persiste dans Tag.yaml + apparaît dans pendingChanges
        $storeRes = $this->actingAs($root)
            ->postJson(route('gappAppliedDirectives.store'), [
                'scope' => 'entity',
                'gapp_entity_id' => $tag['id'],
                'catalogue_directive_id' => $formModeDef['id'],
                'value' => 'fullscreen',
            ])
            ->assertStatus(201);
        $appliedId = (int) $storeRes->json('item.id');
        $this->assertGreaterThan(0, $appliedId);

        $tagYaml = Yaml::parseFile("{$this->tmpGappDir}/entities/PkgBlog/Tag.yaml");
        $this->assertSame('fullscreen', $tagYaml['entity']['form_mode'] ?? null);

        $pendingRes = $this->actingAs($root)
            ->getJson(route('gappEntities.pendingChanges'))
            ->assertStatus(200);
        $this->assertGreaterThanOrEqual(1, (int) $pendingRes->json('pending_changes.total_changes'));

        // 4. Suppression directive appliquée
        $this->actingAs($root)
            ->deleteJson(route('gappAppliedDirectives.destroy', ['gappAppliedDirective' => $appliedId]))
            ->assertStatus(200);
        $tagYamlAfter = Yaml::parseFile("{$this->tmpGappDir}/entities/PkgBlog/Tag.yaml");
        $this->assertArrayNotHasKey('form_mode', $tagYamlAfter['entity'] ?? []);

        // 5. GappMixin CRUD + validation YAML
        $this->actingAs($root)
            ->get(route('gappMixins.index'))
            ->assertStatus(200)
            ->assertSee('Mixins Gapp', false);

        $this->actingAs($root)
            ->postJson(route('gappMixins.store'), [
                'slug' => 'demo_mixin_test',
                'description' => 'Mixin de test',
                'yaml_content' => "entity:\n  form_mode: fullscreen\n",
            ])
            ->assertStatus(201);

        $this->assertFileExists("{$this->tmpGappDir}/mixins/demo_mixin_test.yaml");

        $mixinsJson = $this->actingAs($root)
            ->getJson(route('gappMixins.index'))
            ->assertStatus(200);
        $createdMixin = collect($mixinsJson->json('data'))->firstWhere('slug', 'demo_mixin_test');
        $this->assertNotNull($createdMixin);

        $this->actingAs($root)
            ->deleteJson(route('gappMixins.destroy', ['gappMixin' => $createdMixin['id']]))
            ->assertStatus(200);
        $this->assertFileDoesNotExist("{$this->tmpGappDir}/mixins/demo_mixin_test.yaml");
    }
}
