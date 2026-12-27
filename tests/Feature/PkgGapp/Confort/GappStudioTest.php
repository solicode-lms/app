<?php

namespace Tests\Feature\PkgGapp\Confort;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgGapp\Services\CrudCustomizationAnalyzerService;
use Modules\PkgGapp\Services\GappStudio\StudioAuditFileService;
use Modules\PkgGapp\Services\GappStudio\StudioCatalogService;
use Modules\PkgGapp\Services\GappStudio\StudioPendingChangesService;
use Modules\PkgGapp\Services\GappStudio\StudioYamlDiffService;
use Modules\PkgGapp\Services\GappStudio\YamlGappRepository;
use Symfony\Component\Yaml\Yaml;
use Tests\TestCase;

class GappStudioTest extends TestCase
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
        } catch (\Throwable $e) {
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
            $this->markTestSkipped('Le dossier gapp/ YAML-First est absent.');
        }

        // Copier gapp/ dans un répertoire temporaire isolé pour ne jamais modifier les YAML du projet pendant les tests
        $this->tmpGappDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'gapp_studio_test_' . Str::random(8);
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
            'name' => 'Studio ' . $roleName . ' ' . $uid,
            'email' => "studio_{$roleName}_{$uid}@solicode.test",
            'password' => Hash::make('password'),
            'reference' => "studio_{$roleName}_{$uid}",
            'must_change_password' => false,
        ]);
        $user->assignRole($role);

        return $user;
    }

    public function test_studio_blocks_non_authorized_roles_and_renders_yaml_directives_catalog(): void
    {
        $apprenant = $this->createUserWithRole(Role::APPRENANT_ROLE);
        $this->actingAs($apprenant)
            ->get(route('gappStudio.index'))
            ->assertStatus(403);

        $gappUser = $this->createUserWithRole(Role::GAPP_ROLE);
        $this->actingAs($gappUser)
            ->get(route('gappStudio.index'))
            ->assertStatus(200)
            ->assertSee('gappStudioShell', false)
            ->assertSee('gappStudioMetaModal', false)
            ->assertSee('YAML SSOT', false)
            ->assertSee('Catalogue de directives', false)
            ->assertSee('Implémentées', false)
            ->assertSee('Non implémentées', false)
            ->assertSee('Synchroniser schéma SQL', false)
            ->assertSee('gapp-svg-group-base_sql', false)
            ->assertSee('gapp-svg-sub-eye', false)
            ->assertSee('gapp-svg-meta-required', false);
    }

    public function test_workspace_returns_consolidated_yaml_model_and_150_directives(): void
    {
        $gappUser = $this->createUserWithRole(Role::GAPP_ROLE);
        $repo = app(YamlGappRepository::class);
        $article = $repo->findModelByName('Article');
        $this->assertNotNull($article);

        $defs = app(StudioCatalogService::class)->getDefinitionsCatalog();
        $this->assertCount(152, $defs);

        $response = $this->actingAs($gappUser)
            ->getJson(route('gappStudio.workspace', ['id' => $article['id']]));

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('workspace.model.name', 'Article')
            ->assertJsonPath('workspace.model.entity_file', 'gapp/entities/PkgBlog/Article.yaml')
            ->assertJsonStructure([
                'workspace' => [
                    'model' => ['id', 'name', 'table_name', 'generation_mode', 'schema_file', 'entity_file'],
                    'fields',
                    'model_metadata',
                    'project_metadata',
                    'relationships',
                    'audit' => ['gapp_mode', 'affichage_custom', 'traitement_custom'],
                ],
            ]);
    }

    public function test_toggle_directive_writes_directly_to_entity_and_project_yaml(): void
    {
        $gappUser = $this->createUserWithRole(Role::GAPP_ROLE);
        $repo = app(YamlGappRepository::class);
        $article = $repo->findModelByName('Article');
        $this->assertNotNull($article);
        $titreField = collect($article['fields'])->firstWhere('key', 'titre');
        $this->assertNotNull($titreField);

        // 1. Directive attribut non implémentée (`copyable`) enregistrée directement dans gapp/entities/PkgBlog/Article.yaml
        $this->actingAs($gappUser)
            ->postJson(route('gappStudio.toggleMetadata'), [
                'definition_reference' => 'copyable',
                'scope' => 'attribute',
                'e_data_field_id' => $titreField['id'],
                'value' => true,
            ])
            ->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.saved_to_yaml', true)
            ->assertJsonPath('data.is_implemented', false);

        $savedArticleYaml = Yaml::parseFile("{$this->tmpGappDir}/entities/PkgBlog/Article.yaml");
        $this->assertTrue($savedArticleYaml['attributes']['titre']['copyable'] ?? false);

        // 2. Directive entité `generation` + validation stricte
        $this->actingAs($gappUser)
            ->postJson(route('gappStudio.toggleMetadata'), [
                'definition_reference' => 'generation',
                'scope' => 'entity',
                'e_model_id' => $article['id'],
                'value' => 'embedded_crud',
            ])
            ->assertStatus(200)
            ->assertJsonPath('data.value', 'embedded_crud');

        $this->actingAs($gappUser)
            ->postJson(route('gappStudio.toggleMetadata'), [
                'definition_reference' => 'generation',
                'scope' => 'entity',
                'e_model_id' => $article['id'],
                'value' => 'invalid_mode',
            ])
            ->assertStatus(422);

        // 3. Directive globale Projet (`locale`) enregistrée directement dans gapp/project.yaml
        $this->actingAs($gappUser)
            ->postJson(route('gappStudio.toggleMetadata'), [
                'definition_reference' => 'locale',
                'scope' => 'project',
                'value' => 'en',
            ])
            ->assertStatus(200)
            ->assertJsonPath('data.scope', 'project')
            ->assertJsonPath('data.value', 'en');

        $savedProjectYaml = Yaml::parseFile("{$this->tmpGappDir}/project.yaml");
        $this->assertSame('en', $savedProjectYaml['directives']['locale'] ?? null);
    }

    public function test_run_command_enforces_roles_whitelist_and_supports_gapp_sync(): void
    {
        $admin = $this->createUserWithRole(Role::ADMIN_ROLE);
        $gappUser = $this->createUserWithRole(Role::GAPP_ROLE);
        $article = app(YamlGappRepository::class)->findModelByName('Article');

        $this->actingAs($admin)
            ->postJson(route('gappStudio.runCommand'), ['action' => 'sync'])
            ->assertStatus(403);

        $this->actingAs($gappUser)
            ->postJson(route('gappStudio.runCommand'), ['action' => 'rm:-rf'])
            ->assertStatus(422);

        $this->actingAs($gappUser)
            ->postJson(route('gappStudio.runCommand'), [
                'action' => 'make:crud',
                'e_model_id' => $article['id'],
            ])
            ->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('result.simulated', true);

        Process::fake([
            '*' => Process::result(output: '[FAKE] gapp sync OK', exitCode: 0),
        ]);
        $previousEnv = app()->environment();
        app()->detectEnvironment(static fn () => 'production');
        try {
            $this->actingAs($gappUser)
                ->withSession(['_token' => 'test-csrf'])
                ->withHeader('X-CSRF-TOKEN', 'test-csrf')
                ->postJson(route('gappStudio.runCommand'), ['action' => 'sync'])
                ->assertStatus(200)
                ->assertJsonPath('success', true)
                ->assertJsonPath('result.output', '[FAKE] gapp sync OK');
        } finally {
            app()->detectEnvironment(static fn () => $previousEnv);
        }
    }

    public function test_save_entity_field_create_and_delete_directive_in_yaml(): void
    {
        $gappUser = $this->createUserWithRole(Role::GAPP_ROLE);
        $repo = app(YamlGappRepository::class);
        $article = $repo->findModelByName('Article');
        $titreField = collect($article['fields'])->firstWhere('key', 'titre');

        $this->actingAs($gappUser)
            ->postJson(route('gappStudio.saveEntity', ['id' => $article['id']]), [
                'generation_mode' => 'full_crud',
                'icon_model' => 'fa-newspaper',
                'description' => 'Description YAML Studio',
            ])
            ->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.saved_to_yaml', true);

        $entityYaml = Yaml::parseFile("{$this->tmpGappDir}/entities/PkgBlog/Article.yaml");
        $this->assertSame('Description YAML Studio', $entityYaml['entity']['description'] ?? null);
        $this->assertSame('fa-newspaper', $entityYaml['entity']['icon'] ?? null);

        $this->actingAs($gappUser)
            ->postJson(route('gappStudio.saveField', ['id' => $titreField['id']]), [
                'db_nullable' => false,
                'default_value' => 'Sans titre',
                'description' => 'Note SQL YAML',
            ])
            ->assertStatus(200)
            ->assertJsonPath('success', true);

        $createRes = $this->actingAs($gappUser)
            ->postJson(route('gappStudio.createField', ['modelId' => $article['id']]), [
                'name' => 'score_calc_' . Str::lower(Str::random(4)),
                'data_type' => 'Integer',
                'calculable' => true,
                'calculable_sql' => 'SELECT 1',
                'table_visible' => true,
                'in_form' => false,
                'required' => false,
            ])
            ->assertStatus(200)
            ->assertJsonPath('success', true);

        $newFieldId = (int) $createRes->json('data.e_data_field_id');
        $this->assertGreaterThan(0, $newFieldId);

        $toggleRes = $this->actingAs($gappUser)
            ->postJson(route('gappStudio.toggleMetadata'), [
                'definition_reference' => 'required',
                'scope' => 'attribute',
                'e_data_field_id' => $newFieldId,
                'value' => true,
            ])
            ->assertStatus(200);

        $appliedId = (int) $toggleRes->json('data.id');
        $this->actingAs($gappUser)
            ->deleteJson(route('gappStudio.deleteMetadata', ['id' => $appliedId]))
            ->assertStatus(200)
            ->assertJsonPath('success', true);
    }

    public function test_run_batch_enforces_roles_and_executes_sync_plus_make_crud(): void
    {
        $admin = $this->createUserWithRole(Role::ADMIN_ROLE);
        $gappUser = $this->createUserWithRole(Role::GAPP_ROLE);
        $repo = app(YamlGappRepository::class);
        $models = [
            $repo->findModelByName('Article')['id'],
            $repo->findModelByName('Categorie')['id'],
        ];

        $this->actingAs($admin)
            ->postJson(route('gappStudio.runBatch'), [
                'e_model_ids' => $models,
                'sync_before' => true,
            ])
            ->assertStatus(403);

        $this->actingAs($gappUser)
            ->postJson(route('gappStudio.runBatch'), [
                'e_model_ids' => [],
                'sync_before' => false,
            ])
            ->assertStatus(422);

        $res = $this->actingAs($gappUser)
            ->postJson(route('gappStudio.runBatch'), [
                'e_model_ids' => $models,
                'sync_before' => true,
            ])
            ->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('result.synced', true);

        $this->assertCount(count($models) + 1, $res->json('result.steps'));
    }

    public function test_json_directive_returns_structured_payload_and_rejects_invalid_json(): void
    {
        $gappUser = $this->createUserWithRole(Role::GAPP_ROLE);
        $repo = app(YamlGappRepository::class);
        $article = $repo->findModelByName('Article');
        $titreField = collect($article['fields'])->firstWhere('key', 'titre');

        $entityPayload = json_encode(['infos' => ['label' => 'Infos', 'order' => 10]], JSON_UNESCAPED_UNICODE);
        $fieldPayload = json_encode(['max:120'], JSON_UNESCAPED_UNICODE);

        $this->actingAs($gappUser)
            ->postJson(route('gappStudio.toggleMetadata'), [
                'definition_reference' => 'sections',
                'scope' => 'entity',
                'e_model_id' => $article['id'],
                'value' => $entityPayload,
            ])
            ->assertStatus(200)
            ->assertJsonPath('data.value.infos.label', 'Infos');

        $this->actingAs($gappUser)
            ->postJson(route('gappStudio.toggleMetadata'), [
                'definition_reference' => 'validation',
                'scope' => 'attribute',
                'e_data_field_id' => $titreField['id'],
                'value' => $fieldPayload,
            ])
            ->assertStatus(200)
            ->assertJsonPath('data.value.0', 'max:120');

        $this->actingAs($gappUser)
            ->postJson(route('gappStudio.toggleMetadata'), [
                'definition_reference' => 'validation',
                'scope' => 'attribute',
                'e_data_field_id' => $titreField['id'],
                'value' => '{invalid json',
            ])
            ->assertStatus(422);
    }

    public function test_audit_file_endpoint_reads_whitelisted_custom_file_and_blocks_traversal(): void
    {
        $apprenant = $this->createUserWithRole(Role::APPRENANT_ROLE);
        $gappUser = $this->createUserWithRole(Role::GAPP_ROLE);
        $repo = app(YamlGappRepository::class);
        $model = $repo->findModelByName('Projet') ?? $repo->findModelByName('Article');

        $this->actingAs($apprenant)
            ->getJson(route('gappStudio.auditFile', ['id' => $model['id'], 'path' => 'Services/ProjetService.php']))
            ->assertStatus(403);

        $this->actingAs($gappUser)
            ->getJson(route('gappStudio.auditFile', ['id' => $model['id'], 'path' => '../../.env']))
            ->assertStatus(404);

        $workspace = $this->actingAs($gappUser)
            ->getJson(route('gappStudio.workspace', ['id' => $model['id']]))
            ->assertStatus(200)
            ->json('workspace');

        $auditedFiles = array_values(array_unique(array_merge(
            $workspace['audit']['affichage_files'] ?? [],
            $workspace['audit']['traitement_files'] ?? [],
            $workspace['audit']['unlocked_base_files'] ?? []
        )));

        $this->assertNotEmpty($auditedFiles);
        $targetPath = $auditedFiles[0];

        $this->actingAs($gappUser)
            ->getJson(route('gappStudio.auditFile', ['id' => $model['id'], 'path' => $targetPath]))
            ->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('file.path', $targetPath);
    }

    public function test_studio_proposes_contextual_directive_options_and_rejects_invalid_values(): void
    {
        $gappUser = $this->createUserWithRole(Role::GAPP_ROLE);
        $repo = app(YamlGappRepository::class);
        $article = $repo->findModelByName('Article');
        $this->assertNotNull($article);

        $titreField = collect($article['fields'])->firstWhere('key', 'titre');
        $pubField = collect($article['fields'])->firstWhere('key', 'est_publie');
        $this->assertNotNull($titreField);
        $this->assertNotNull($pubField);

        // 1. Le catalogue expose value_ui, value_options, value_source, strict_values et value_pattern
        $defs = collect(app(StudioCatalogService::class)->getDefinitionsCatalog());
        $widgetDef = $defs->firstWhere('key', 'attribute.widget');
        $this->assertSame('select', $widgetDef['value_ui'] ?? null);
        $this->assertTrue((bool) ($widgetDef['strict_values'] ?? false));
        $this->assertContains('richtext', $widgetDef['value_options'] ?? []);

        // 2. Le workspace Article retourne les options dynamiques contextualisées
        $ws = $this->actingAs($gappUser)
            ->getJson(route('gappStudio.workspace', ['id' => $article['id']]))
            ->assertStatus(200)
            ->json('workspace');

        $opts = $ws['directive_options'] ?? [];
        $this->assertContains('editorial_content', array_column($opts['mixins'] ?? [], 'value'));
        $this->assertContains('titre', array_column($opts['entity_columns'] ?? [], 'value'));
        $this->assertContains('server:suggest_publication_date', array_column($opts['entity_handlers'] ?? [], 'value'));
        $this->assertContains('PkgBlog::article.custom.blocks.editorial_preview', array_column($opts['entity_custom_blocks'] ?? [], 'value'));
        $this->assertContains('article', array_column($opts['entity_table_column_groups'] ?? [], 'value'));
        $this->assertContains('nom', array_column($opts['relation_target_columns']['tags'] ?? [], 'value'));
        $this->assertNotEmpty($opts['roles'] ?? []);

        // 3. Sauvegardes valides acceptées (widget, mixins, hidden_on, on_change serveur existant, slots officiel)
        $this->actingAs($gappUser)
            ->postJson(route('gappStudio.toggleMetadata'), [
                'definition_reference' => 'widget',
                'scope' => 'attribute',
                'e_data_field_id' => $titreField['id'],
                'value' => 'url',
            ])
            ->assertStatus(200)
            ->assertJsonPath('data.value', 'url');

        $this->actingAs($gappUser)
            ->postJson(route('gappStudio.toggleMetadata'), [
                'definition_reference' => 'on_change',
                'scope' => 'attribute',
                'e_data_field_id' => $pubField['id'],
                'value' => 'server:suggest_publication_date',
            ])
            ->assertStatus(200)
            ->assertJsonPath('data.value', 'server:suggest_publication_date');

        $this->actingAs($gappUser)
            ->postJson(route('gappStudio.toggleMetadata'), [
                'definition_reference' => 'mixins',
                'scope' => 'entity',
                'e_model_id' => $article['id'],
                'value' => json_encode(['editorial_content']),
            ])
            ->assertStatus(200);

        $this->actingAs($gappUser)
            ->postJson(route('gappStudio.toggleMetadata'), [
                'definition_reference' => 'hidden_on',
                'scope' => 'attribute',
                'e_data_field_id' => $titreField['id'],
                'value' => json_encode(['export']),
            ])
            ->assertStatus(200);

        // 4. Rejets stricts 422 pour toutes les valeurs invalides
        $invalidCases = [
            ['definition_reference' => 'widget', 'scope' => 'attribute', 'e_data_field_id' => $titreField['id'], 'value' => 'composant_inconnu'],
            ['definition_reference' => 'col_span', 'scope' => 'attribute', 'e_data_field_id' => $titreField['id'], 'value' => 99],
            ['definition_reference' => 'hidden_on', 'scope' => 'attribute', 'e_data_field_id' => $titreField['id'], 'value' => json_encode(['ecran_invalide'])],
            ['definition_reference' => 'mixins', 'scope' => 'entity', 'e_model_id' => $article['id'], 'value' => json_encode(['mixin_inexistant'])],
            ['definition_reference' => 'record_title_field', 'scope' => 'entity', 'e_model_id' => $article['id'], 'value' => 'colonne_absente'],
            ['definition_reference' => 'on_change', 'scope' => 'attribute', 'e_data_field_id' => $pubField['id'], 'value' => 'server:handler_inexistant'],
            ['definition_reference' => 'icon', 'scope' => 'entity', 'e_model_id' => $article['id'], 'value' => 'pas une icone !!'],
            ['definition_reference' => 'slots', 'scope' => 'entity', 'e_model_id' => $article['id'], 'value' => json_encode(['slot_invalide' => 'PkgBlog::article.x'])],
            ['definition_reference' => 'badge_colors', 'scope' => 'attribute', 'e_data_field_id' => $titreField['id'], 'value' => 'rose_fluo'],
        ];

        foreach ($invalidCases as $payload) {
            $this->actingAs($gappUser)
                ->postJson(route('gappStudio.toggleMetadata'), $payload)
                ->assertStatus(422);
        }
    }

    public function test_pending_changes_drawer_tracks_reverts_and_clears_after_make_crud(): void
    {
        $gappUser = $this->createUserWithRole(Role::GAPP_ROLE);
        $repo = app(YamlGappRepository::class);
        $article = $repo->findModelByName('Article');
        $titreField = collect($article['fields'])->firstWhere('key', 'titre');
        $this->assertNotNull($article);
        $this->assertNotNull($titreField);

        // 0. Au départ, 0 modification en attente et le rendu HTML expose le tiroir
        $this->actingAs($gappUser)
            ->get(route('gappStudio.index'))
            ->assertStatus(200)
            ->assertSee('Directives non générées', false);

        $this->actingAs($gappUser)
            ->getJson(route('gappStudio.pendingChanges'))
            ->assertStatus(200)
            ->assertJsonPath('pending_changes.total_changes', 0);

        $initialArticleYaml = Yaml::parseFile("{$this->tmpGappDir}/entities/PkgBlog/Article.yaml");
        $hadAlign = array_key_exists('align', $initialArticleYaml['attributes']['titre'] ?? []);
        $initialAlign = $initialArticleYaml['attributes']['titre']['align'] ?? null;

        // 1. Modifier 2 directives sur Article (`align` + `help`) + 1 sur Project (`locale`)
        $this->actingAs($gappUser)
            ->postJson(route('gappStudio.toggleMetadata'), [
                'definition_reference' => 'align',
                'scope' => 'attribute',
                'e_data_field_id' => $titreField['id'],
                'value' => $initialAlign === 'center' ? 'right' : 'center',
            ])
            ->assertStatus(200);

        $this->actingAs($gappUser)
            ->postJson(route('gappStudio.toggleMetadata'), [
                'definition_reference' => 'help',
                'scope' => 'attribute',
                'e_data_field_id' => $titreField['id'],
                'value' => 'Nouveau texte aide',
            ])
            ->assertStatus(200);

        $this->actingAs($gappUser)
            ->postJson(route('gappStudio.toggleMetadata'), [
                'definition_reference' => 'locale',
                'scope' => 'project',
                'value' => 'en',
            ])
            ->assertStatus(200);

        $pending = $this->actingAs($gappUser)
            ->getJson(route('gappStudio.pendingChanges'))
            ->assertStatus(200)
            ->assertJsonPath('pending_changes.total_changes', 3)
            ->assertJsonPath('pending_changes.total_models', 1)
            ->json('pending_changes');

        $this->assertCount(1, $pending['project_changes']);
        $this->assertSame('locale', $pending['project_changes'][0]['slug']);
        $this->assertSame('Article', $pending['groups'][0]['model_name']);
        $this->assertCount(2, $pending['groups'][0]['changes']);

        $alignChange = collect($pending['groups'][0]['changes'])->firstWhere('slug', 'align');
        $this->assertNotNull($alignChange);
        $this->assertSame($hadAlign ? 'updated' : 'added', $alignChange['action']);

        // 2. Retourner `locale` à sa valeur d'origine ('fr') retire automatiquement l'entrée du journal
        $this->actingAs($gappUser)
            ->postJson(route('gappStudio.toggleMetadata'), [
                'definition_reference' => 'locale',
                'scope' => 'project',
                'value' => 'fr',
            ])
            ->assertStatus(200)
            ->assertJsonPath('data.pending_changes.total_changes', 2)
            ->assertJsonCount(0, 'data.pending_changes.project_changes');

        // 3. Annuler (`revert`) `align` sur Article restaure l'état initial et retire l'entrée
        $this->actingAs($gappUser)
            ->postJson(route('gappStudio.revertPendingChange'), [
                'change_key' => $alignChange['change_key'],
            ])
            ->assertStatus(200)
            ->assertJsonPath('pending_changes.total_changes', 1);

        $revertedYaml = Yaml::parseFile("{$this->tmpGappDir}/entities/PkgBlog/Article.yaml");
        if ($hadAlign) {
            $this->assertSame($initialAlign, $revertedYaml['attributes']['titre']['align'] ?? null);
        } else {
            $this->assertArrayNotHasKey('align', $revertedYaml['attributes']['titre'] ?? []);
        }

        // 4. Exécuter `make:crud` sur Article purge les modifications restantes d'Article
        $this->actingAs($gappUser)
            ->postJson(route('gappStudio.runCommand'), [
                'action' => 'make:crud',
                'e_model_id' => $article['id'],
            ])
            ->assertStatus(200)
            ->assertJsonPath('result.pending_changes.total_changes', 0)
            ->assertJsonPath('result.pending_changes.total_models', 0);

        // 5. Purge manuelle via DELETE /pending-changes
        $this->actingAs($gappUser)
            ->postJson(route('gappStudio.toggleMetadata'), [
                'definition_reference' => 'locale',
                'scope' => 'project',
                'value' => 'ar',
            ])
            ->assertStatus(200);

        $this->actingAs($gappUser)
            ->deleteJson(route('gappStudio.clearPendingChanges'))
            ->assertStatus(200)
            ->assertJsonPath('pending_changes.total_changes', 0);

        // 6. Édition externe hors Studio (VS Code / CLI) -> diff exact directive par directive + revert
        $diffService = app(StudioYamlDiffService::class);
        $pendingService = app(StudioPendingChangesService::class);
        $diffService->saveSnapshot('PkgBlog', 'Article');

        $artDoc = $repo->readEntityYaml('PkgBlog', 'Article');
        $artDoc['attributes']['titre']['suffix'] = 'EDIT-EXTERNE';
        $repo->writeEntityYaml('PkgBlog', 'Article', $artDoc);
        @touch($repo->getEntityYamlPath('PkgBlog', 'Article'), time() + 60);

        $extSummary = $pendingService->getPendingSummary(true);
        $artGroup = collect($extSummary['groups'])->firstWhere('model_name', 'Article');
        $this->assertNotNull($artGroup);
        $suffixChange = collect($artGroup['changes'])->firstWhere('slug', 'suffix');
        $this->assertNotNull($suffixChange);
        $this->assertTrue((bool) ($suffixChange['external'] ?? false));
        $this->assertSame('added', $suffixChange['action']);
        $this->assertSame('EDIT-EXTERNE', $suffixChange['new_preview']);

        // Annuler cette directive modifiée hors Studio restaure le YAML proprement
        $pendingService->revertChange($suffixChange['change_key']);
        $afterExtRevert = $repo->readEntityYaml('PkgBlog', 'Article');
        $this->assertArrayNotHasKey('suffix', $afterExtRevert['attributes']['titre'] ?? []);

        // 7. Réordonnancement glisser-déposer (`reorderField`) enregistre bien les changements `display_order`
        $this->actingAs($gappUser)
            ->postJson(route('gappStudio.reorderField'), [
                'id' => $titreField['id'],
                'ordre' => 4,
            ])
            ->assertStatus(200)
            ->assertJsonPath('success', true);

        $afterReorder = $this->actingAs($gappUser)
            ->getJson(route('gappStudio.pendingChanges'))
            ->assertStatus(200)
            ->json('pending_changes');

        $this->assertGreaterThan(0, (int) ($afterReorder['total_changes'] ?? 0));
        $artReorderGroup = collect($afterReorder['groups'])->firstWhere('model_name', 'Article');
        $this->assertNotNull($artReorderGroup);
        $this->assertNotNull(collect($artReorderGroup['changes'])->firstWhere('slug', 'display_order'));
    }
}
