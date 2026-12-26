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
use Modules\PkgGapp\Models\EDataField;
use Modules\PkgGapp\Models\EMetadataDefinition;
use Modules\PkgGapp\Models\EMetadatum;
use Modules\PkgGapp\Models\EModel;
use Modules\PkgGapp\Models\EPackage;
use Modules\PkgGapp\Services\CrudCustomizationAnalyzerService;
use Modules\PkgGapp\Services\GappStudio\StudioAuditFileService;
use Modules\PkgGapp\Services\GappStudio\StudioCatalogService;
use Tests\TestCase;

class GappStudioTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUpTraits()
    {
        try {
            if (!Schema::hasTable('e_models') || !EModel::query()->exists()) {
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

        if (!Schema::hasTable('e_models') || !Schema::hasTable('e_metadata') || !EModel::query()->exists()) {
            $this->markTestSkipped('Les tables PkgGapp ne sont pas migrées ou peuplées sur la base de test.');
        }

        $this->assertGreaterThanOrEqual(
            1,
            DB::connection()->transactionLevel(),
            'Le test doit s\'exécuter dans une transaction active.'
        );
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

    public function test_studio_blocks_non_authorized_roles_and_renders_for_gapp(): void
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
            ->assertSee('modalFieldSelect2', false)
            ->assertSee('gapp-hdr-ctrl', false)
            ->assertSee('gapp-modal-fullscreen', false)
            ->assertSee('gapp-studio-meta-modal', false)
            ->assertSee('gapp-svg-group-base_sql', false)
            ->assertSee('gapp-svg-sub-eye', false)
            ->assertSee('gapp-svg-meta-required', false)
            ->assertSee('title_fr', false)
            ->assertSee('ui_subgroup', false)
            ->assertSee('ui_tab', false);
    }

    public function test_workspace_returns_consolidated_model_payload(): void
    {
        $gappUser = $this->createUserWithRole(Role::GAPP_ROLE);
        $model = EModel::query()->whereHas('eDataFields')->firstOrFail();

        $response = $this->actingAs($gappUser)
            ->getJson(route('gappStudio.workspace', ['id' => $model->id]));

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('workspace.model.id', $model->id)
            ->assertJsonStructure([
                'workspace' => [
                    'model' => ['id', 'name', 'table_name', 'generation_mode'],
                    'fields',
                    'model_metadata',
                    'relationships',
                    'audit' => ['gapp_mode', 'affichage_custom', 'traitement_custom'],
                ],
            ]);
    }

    public function test_toggle_metadata_persists_field_and_generation_mode_in_deferred_mode(): void
    {
        $gappUser = $this->createUserWithRole(Role::GAPP_ROLE);
        $field = EDataField::query()->firstOrFail();
        $model = EModel::query()->findOrFail($field->e_model_id);

        $sortableDef = EMetadataDefinition::query()->where('reference', 'sortable')->first();
        if ($sortableDef) {
            $this->actingAs($gappUser)
                ->postJson(route('gappStudio.toggleMetadata'), [
                    'definition_reference' => 'sortable',
                    'e_data_field_id' => $field->id,
                    'value' => true,
                ])
                ->assertStatus(200)
                ->assertJsonPath('success', true)
                ->assertJsonPath('data.pending_export', true);

            $saved = EMetadatum::query()
                ->where('e_metadata_definition_id', $sortableDef->id)
                ->where('e_data_field_id', $field->id)
                ->first();
            $this->assertNotNull($saved);
            $this->assertTrue((bool) $saved->value_boolean);
        }

        $genDef = EMetadataDefinition::query()->where('reference', 'generationMode')->first();
        if ($genDef) {
            $this->actingAs($gappUser)
                ->postJson(route('gappStudio.toggleMetadata'), [
                    'definition_reference' => 'generationMode',
                    'e_model_id' => $model->id,
                    'value' => 'embedded_crud',
                ])
                ->assertStatus(200)
                ->assertJsonPath('data.value', 'embedded_crud');

            $this->actingAs($gappUser)
                ->postJson(route('gappStudio.toggleMetadata'), [
                    'definition_reference' => 'generationMode',
                    'e_model_id' => $model->id,
                    'value' => 'invalid_mode',
                ])
                ->assertStatus(422);
        }
    }

    public function test_run_command_enforces_roles_and_whitelist(): void
    {
        $admin = $this->createUserWithRole(Role::ADMIN_ROLE);
        $gappUser = $this->createUserWithRole(Role::GAPP_ROLE);
        $model = EModel::query()->firstOrFail();

        $this->actingAs($admin)
            ->postJson(route('gappStudio.runCommand'), ['action' => 'meta:status'])
            ->assertStatus(403);

        $this->actingAs($gappUser)
            ->postJson(route('gappStudio.runCommand'), ['action' => 'rm:-rf'])
            ->assertStatus(422);

        $this->actingAs($gappUser)
            ->postJson(route('gappStudio.runCommand'), [
                'action' => 'make:crud',
                'e_model_id' => $model->id,
            ])
            ->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('result.simulated', true);

        // Vérifie que l'exécution CLI reste active pour gapp même avec APP_ENV=production (Windows)
        Process::fake([
            '*' => Process::result(output: '[FAKE] meta:status SYNCED', exitCode: 0),
        ]);
        $previousEnv = app()->environment();
        app()->detectEnvironment(static fn () => 'production');
        try {
            $this->actingAs($gappUser)
                ->get(route('gappStudio.index'))
                ->assertStatus(200)
                ->assertSee('env=production', false)
                ->assertSee(__('CLI actif'), false);

            $this->actingAs($gappUser)
                ->withSession(['_token' => 'test-csrf'])
                ->withHeader('X-CSRF-TOKEN', 'test-csrf')
                ->postJson(route('gappStudio.runCommand'), ['action' => 'meta:status'])
                ->assertStatus(200)
                ->assertJsonPath('success', true)
                ->assertJsonPath('result.output', '[FAKE] meta:status SYNCED');
        } finally {
            app()->detectEnvironment(static fn () => $previousEnv);
        }
    }

    public function test_save_entity_field_create_and_delete_metadata(): void
    {
        $gappUser = $this->createUserWithRole(Role::GAPP_ROLE);
        $model = EModel::query()->whereHas('eDataFields')->firstOrFail();
        $field = $model->eDataFields()->firstOrFail();

        $this->actingAs($gappUser)
            ->postJson(route('gappStudio.saveEntity', ['id' => $model->id]), [
                'generation_mode' => 'full_crud',
                'icon_model' => 'fa-cubes',
                'is_pivot_table' => false,
                'description' => 'Description test studio V2',
            ])
            ->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.pending_export', true);

        $this->assertSame('Description test studio V2', $model->refresh()->description);

        $this->actingAs($gappUser)
            ->postJson(route('gappStudio.saveField', ['id' => $field->id]), [
                'db_nullable' => true,
                'db_unique' => false,
                'default_value' => 'studio_def',
                'description' => 'Note SQL studio V2',
            ])
            ->assertStatus(200)
            ->assertJsonPath('success', true);

        $this->assertSame('studio_def', $field->refresh()->default_value);

        $createRes = $this->actingAs($gappUser)
            ->postJson(route('gappStudio.createField', ['modelId' => $model->id]), [
                'name' => 'studio_custom_col_' . Str::lower(Str::random(4)),
                'data_type' => 'String',
                'db_nullable' => true,
                'displayInTable' => true,
                'displayInForm' => true,
                'required' => false,
            ])
            ->assertStatus(200)
            ->assertJsonPath('success', true);

        $newFieldId = (int) $createRes->json('data.e_data_field_id');
        $this->assertGreaterThan(0, $newFieldId);

        $requiredDef = EMetadataDefinition::query()->where('reference', 'required')->first();
        if ($requiredDef) {
            $toggleRes = $this->actingAs($gappUser)
                ->postJson(route('gappStudio.toggleMetadata'), [
                    'definition_reference' => 'required',
                    'e_data_field_id' => $newFieldId,
                    'value' => true,
                ])
                ->assertStatus(200);

            $metaId = (int) $toggleRes->json('data.id');
            $this->actingAs($gappUser)
                ->deleteJson(route('gappStudio.deleteMetadata', ['id' => $metaId]))
                ->assertStatus(200)
                ->assertJsonPath('success', true);

            $this->assertNull(EMetadatum::query()->find($metaId));
        }
    }

    public function test_run_batch_enforces_roles_and_executes_make_crud_plus_export(): void
    {
        $admin = $this->createUserWithRole(Role::ADMIN_ROLE);
        $gappUser = $this->createUserWithRole(Role::GAPP_ROLE);
        $models = EModel::query()->limit(2)->pluck('id')->all();

        $this->actingAs($admin)
            ->postJson(route('gappStudio.runBatch'), [
                'e_model_ids' => $models,
                'export_after' => true,
            ])
            ->assertStatus(403);

        $this->actingAs($gappUser)
            ->postJson(route('gappStudio.runBatch'), [
                'e_model_ids' => [],
                'export_after' => false,
            ])
            ->assertStatus(422);

        $res = $this->actingAs($gappUser)
            ->postJson(route('gappStudio.runBatch'), [
                'e_model_ids' => $models,
                'export_after' => true,
            ])
            ->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('result.exported', true);

        $this->assertCount(count($models) + 1, $res->json('result.steps'));
    }

    public function test_json_metadata_returns_real_json_content_in_workspace_and_toggle(): void
    {
        $gappUser = $this->createUserWithRole(Role::GAPP_ROLE);
        $model = EModel::query()->whereHas('eDataFields')->firstOrFail();
        $field = $model->eDataFields()->firstOrFail();

        $modelJsonDef = EMetadataDefinition::query()
            ->whereRaw('LOWER(scope) = ?', ['model'])
            ->whereRaw('LOWER(type) = ?', ['json'])
            ->first();
        $fieldJsonDef = EMetadataDefinition::query()
            ->whereRaw('LOWER(scope) = ?', ['field'])
            ->whereRaw('LOWER(type) = ?', ['json'])
            ->first();

        if (!$modelJsonDef || !$fieldJsonDef) {
            $this->markTestSkipped('Définitions Json (model/field) absentes.');
        }

        $modelPayload = json_encode(['demoKey' => 'model_val', 'nested' => ['enabled' => true]], JSON_UNESCAPED_UNICODE);
        $fieldPayload = json_encode([['key' => 'scope.test.id', 'value' => 'parent_id']], JSON_UNESCAPED_UNICODE);

        // 1. Sauvegarde JSON sur modèle et vérification du retour toggle (jamais 'JSON')
        $modelToggle = $this->actingAs($gappUser)
            ->postJson(route('gappStudio.toggleMetadata'), [
                'definition_reference' => $modelJsonDef->reference,
                'e_model_id' => $model->id,
                'value' => $modelPayload,
            ])
            ->assertStatus(200)
            ->assertJsonPath('success', true);

        $this->assertNotSame('JSON', $modelToggle->json('data.value'));
        $this->assertEquals(json_decode($modelPayload, true), json_decode((string) $modelToggle->json('data.value'), true));

        // 2. Sauvegarde JSON sur champ et vérification du retour toggle
        $fieldToggle = $this->actingAs($gappUser)
            ->postJson(route('gappStudio.toggleMetadata'), [
                'definition_reference' => $fieldJsonDef->reference,
                'e_data_field_id' => $field->id,
                'value' => $fieldPayload,
            ])
            ->assertStatus(200)
            ->assertJsonPath('success', true);

        $this->assertNotSame('JSON', $fieldToggle->json('data.value'));
        $this->assertEquals(json_decode($fieldPayload, true), json_decode((string) $fieldToggle->json('data.value'), true));

        // 3. Rejet 422 sur JSON invalide
        $this->actingAs($gappUser)
            ->postJson(route('gappStudio.toggleMetadata'), [
                'definition_reference' => $fieldJsonDef->reference,
                'e_data_field_id' => $field->id,
                'value' => '{invalid json',
            ])
            ->assertStatus(422);

        // 4. Vérification du payload workspace (model_metadata et fields[].metadata)
        $workspace = $this->actingAs($gappUser)
            ->getJson(route('gappStudio.workspace', ['id' => $model->id]))
            ->assertStatus(200)
            ->json('workspace');

        $modelMeta = collect($workspace['model_metadata'])
            ->firstWhere('definition_reference', $modelJsonDef->reference);
        $this->assertNotNull($modelMeta);
        $this->assertNotSame('JSON', $modelMeta['value']);
        $this->assertEquals(json_decode($modelPayload, true), json_decode((string) $modelMeta['value'], true));
        $this->assertStringContainsString('demoKey', (string) ($modelMeta['value_preview'] ?? ''));

        $fieldEntry = collect($workspace['fields'])->firstWhere('id', $field->id);
        $fieldMeta = collect($fieldEntry['metadata'] ?? [])
            ->firstWhere('definition_reference', $fieldJsonDef->reference);
        $this->assertNotNull($fieldMeta);
        $this->assertNotSame('JSON', $fieldMeta['value']);
        $this->assertEquals(json_decode($fieldPayload, true), json_decode((string) $fieldMeta['value'], true));
        $this->assertStringContainsString('scope.test.id', (string) ($fieldMeta['value_preview'] ?? ''));
    }

    public function test_audit_file_endpoint_reads_whitelisted_custom_file_and_blocks_traversal(): void
    {
        $apprenant = $this->createUserWithRole(Role::APPRENANT_ROLE);
        $gappUser = $this->createUserWithRole(Role::GAPP_ROLE);
        $model = EModel::query()->where('name', 'EMetadatum')->first()
            ?? EModel::query()->whereHas('ePackage')->firstOrFail();

        // 1. Blocage rôle non autorisé
        $this->actingAs($apprenant)
            ->getJson(route('gappStudio.auditFile', ['id' => $model->id, 'path' => 'Services/EMetadatumService.php']))
            ->assertStatus(403);

        // 2. Blocage path traversal & fichiers hors liste blanche
        $this->actingAs($gappUser)
            ->getJson(route('gappStudio.auditFile', ['id' => $model->id, 'path' => '../../.env']))
            ->assertStatus(404);

        $this->actingAs($gappUser)
            ->getJson(route('gappStudio.auditFile', ['id' => $model->id, 'path' => 'composer.json']))
            ->assertStatus(404);

        // 3. Lecture réussie d'un vrai fichier custom audité du modèle
        $workspace = $this->actingAs($gappUser)
            ->getJson(route('gappStudio.workspace', ['id' => $model->id]))
            ->assertStatus(200)
            ->json('workspace');

        $auditedFiles = array_values(array_unique(array_merge(
            $workspace['audit']['affichage_files'] ?? [],
            $workspace['audit']['traitement_files'] ?? [],
            $workspace['audit']['unlocked_base_files'] ?? []
        )));

        $this->assertNotEmpty($auditedFiles, 'Le modèle de test doit exposer au moins un fichier custom audité.');
        $targetPath = $auditedFiles[0];

        $fileRes = $this->actingAs($gappUser)
            ->getJson(route('gappStudio.auditFile', ['id' => $model->id, 'path' => $targetPath]))
            ->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('file.path', $targetPath);

        $file = $fileRes->json('file');
        $this->assertNotEmpty($file['content']);
        $this->assertGreaterThan(0, (int) $file['lines_count']);
        $this->assertStringStartsWith('modules/', (string) $file['full_relative_path']);
        $this->assertContains($file['language'], ['blade', 'php', 'js', 'css', 'json', 'text']);
    }

    public function test_custom_validated_markers_are_detected_exposed_and_rendered_in_studio(): void
    {
        $analyzer = app(CrudCustomizationAnalyzerService::class);

        $bladeMeta = $analyzer->extractValidatedCustomMetadata("{{-- @gapp-custom-validated: 2026-12-26 | Raison Blade validée --}}\n<div></div>");
        $this->assertSame([
            'validated' => true,
            'date' => '2026-12-26',
            'reason' => 'Raison Blade validée',
        ], $bladeMeta);

        $phpMeta = $analyzer->extractValidatedCustomMetadata("<?php\n// @gapp-custom-validated: 2026-12-25 | Raison PHP validée\nclass X {}");
        $this->assertSame([
            'validated' => true,
            'date' => '2026-12-25',
            'reason' => 'Raison PHP validée',
        ], $phpMeta);

        $this->assertNull($analyzer->extractValidatedCustomMetadata("<?php\nclass Plain {}"));

        $uid = Str::upper(Str::random(5));
        $pkgName = 'PkgTmpVal' . $uid;
        $tmpDir = base_path("modules/{$pkgName}");

        $pkg = EPackage::create([
            'name' => $pkgName,
            'reference' => $pkgName,
        ]);
        $model = EModel::create([
            'name' => 'DemoVal',
            'table_name' => 'demo_vals',
            'reference' => 'demo_vals_' . $uid,
            'is_pivot_table' => false,
            'e_package_id' => $pkg->id,
        ]);

        try {
            @mkdir("{$tmpDir}/resources/views/demoVal/custom", 0777, true);
            @mkdir("{$tmpDir}/Services/Base", 0777, true);
            @mkdir("{$tmpDir}/Models/Base", 0777, true);
            @mkdir("{$tmpDir}/Controllers/Base", 0777, true);
            @mkdir("{$tmpDir}/App/Requests/Base", 0777, true);
            @mkdir("{$tmpDir}/Routes", 0777, true);

            foreach (['index', '_index', '_table', '_fields', '_show', '_widgets'] as $v) {
                file_put_contents("{$tmpDir}/resources/views/demoVal/{$v}.blade.php", "{{-- Gapp v3 --}}\n<div></div>\n");
            }
            foreach ([
                "Models/Base/BaseDemoVal.php",
                "Services/Base/BaseDemoValService.php",
                "Controllers/Base/BaseDemoValController.php",
                "App/Requests/Base/BaseDemoValRequest.php",
                "Routes/DemoValRoute.php",
            ] as $phpLock) {
                file_put_contents("{$tmpDir}/{$phpLock}", "<?php\n// Gapp v3\n");
            }

            file_put_contents(
                "{$tmpDir}/resources/views/demoVal/custom/_table.blade.php",
                "@extends('{$pkgName}::demoVal._table')\n{{-- @gapp-custom-validated: 2026-12-26 | Tableau validé Concepteur --}}\n@section('demoVal-table')\n@endsection\n"
            );
            file_put_contents(
                "{$tmpDir}/Services/DemoValService.php",
                "<?php\n// @gapp-custom-validated: 2026-12-25 | Règle service validée\nclass DemoValService { public function customRule(): bool { return true; } }\n"
            );

            $freshAnalyzer = new CrudCustomizationAnalyzerService();
            $audit = $freshAnalyzer->inspectModel($model);

            $this->assertTrue($audit['affichage_custom']);
            $this->assertTrue($audit['traitement_custom']);
            $this->assertSame(1, $audit['affichage_validated_count']);
            $this->assertSame(0, $audit['affichage_pending_count']);
            $this->assertTrue($audit['affichage_all_validated']);
            $this->assertSame(1, $audit['traitement_validated_count']);
            $this->assertSame(0, $audit['traitement_pending_count']);
            $this->assertTrue($audit['traitement_all_validated']);
            $this->assertTrue($audit['all_custom_validated']);
            $this->assertSame('2026-12-26', $audit['validated_files_meta']['resources/views/demoVal/custom/_table.blade.php']['date'] ?? null);
            $this->assertSame('Tableau validé Concepteur', $audit['validated_files_meta']['resources/views/demoVal/custom/_table.blade.php']['reason'] ?? null);

            $pkgAudit = $freshAnalyzer->inspectPackage($pkg);
            $this->assertSame(1, $pkgAudit['affichage_validated_count']);
            $this->assertSame(1, $pkgAudit['traitement_validated_count']);

            // Vérification StudioCatalogService & StudioAuditFileService
            app()->instance(CrudCustomizationAnalyzerService::class, $freshAnalyzer);
            $catalog = app(StudioCatalogService::class)->getCatalogTree();
            $pkgNode = collect($catalog)->firstWhere('id', $pkg->id);
            $this->assertNotNull($pkgNode);
            $modelNode = collect($pkgNode['models'] ?? [])->firstWhere('id', $model->id);
            $this->assertNotNull($modelNode);
            $this->assertTrue($modelNode['all_custom_validated']);
            $this->assertTrue($modelNode['affichage_all_validated']);
            $this->assertTrue($modelNode['traitement_all_validated']);

            $workspace = app(StudioCatalogService::class)->getModelWorkspace($model->id);
            $this->assertTrue($workspace['audit']['all_custom_validated']);
            $this->assertArrayHasKey('Services/DemoValService.php', $workspace['audit']['validated_files_meta']);

            $auditFileService = new StudioAuditFileService($freshAnalyzer);
            $bladeAudit = $auditFileService->readModelAuditFile($model->id, 'resources/views/demoVal/custom/_table.blade.php');
            $this->assertTrue($bladeAudit['is_custom_validated']);
            $this->assertSame('2026-12-26', $bladeAudit['validation_date']);
            $this->assertSame('Tableau validé Concepteur', $bladeAudit['validation_reason']);

            // Vérification du rendu des vues Gapp Studio & EModel
            $gappUser = $this->createUserWithRole(Role::GAPP_ROLE);
            $studioHtml = $this->actingAs($gappUser)
                ->get(route('gappStudio.index'))
                ->assertStatus(200)
                ->getContent();
            $this->assertStringContainsString('all_custom_validated', $studioHtml);
            $this->assertStringContainsString('Validé Concepteur', $studioHtml);
            $this->assertStringContainsString('auditValidatedCount', $studioHtml);
            $this->assertStringContainsString('auditFileData.is_custom_validated', $studioHtml);

            $eModelTableHtml = view('PkgGapp::eModel.custom._table', [
                'isMany' => false,
                'channelSlug' => 'eModel',
            ])->render();
            $this->assertStringContainsString('affichage_all_validated', $eModelTableHtml);
            $this->assertStringContainsString('traitement_all_validated', $eModelTableHtml);
            $this->assertStringContainsString('Validé Concepteur', $eModelTableHtml);

            $eModelShowHtml = view('PkgGapp::eModel.custom._show', [
                'channel' => 'eModel',
                'modalIdPrefix' => 'eModel',
            ])->render();
            $this->assertStringContainsString('validated_files_meta', $eModelShowHtml);
            $this->assertStringContainsString('Validé Concepteur', $eModelShowHtml);
            } finally {
            if (is_dir($tmpDir)) {
                $it = new \RecursiveIteratorIterator(
                    new \RecursiveDirectoryIterator($tmpDir, \FilesystemIterator::SKIP_DOTS),
                    \RecursiveIteratorIterator::CHILD_FIRST
                );
                foreach ($it as $entry) {
                    $entry->isDir() ? @rmdir($entry->getPathname()) : @unlink($entry->getPathname());
                }
                @rmdir($tmpDir);
            }
        }
    }

    public function test_custom_view_vs_code_lock_and_parent_execution_visibility(): void
    {
        $analyzer = app(CrudCustomizationAnalyzerService::class);

        // 1. Role : custom/_fields.blade.php (sans @extends -> remplace parent) + custom code normal
        $role = EModel::where('name', 'Role')->first();
        if ($role) {
            $roleAudit = $analyzer->inspectModel($role);
            $this->assertGreaterThan(0, $roleAudit['custom_view_count']);
            $this->assertGreaterThan(0, $roleAudit['custom_code_count']);
            $this->assertSame(0, $roleAudit['unlocked_count']);

            $fieldsMeta = $roleAudit['file_audit_meta']['resources/views/role/custom/_fields.blade.php'] ?? null;
            $this->assertNotNull($fieldsMeta);
            $this->assertSame('replaces_parent', $fieldsMeta['execution_status']);
            $this->assertFalse($fieldsMeta['gapp_changes_executed']);
        }

        // 1b. Projet : custom/_index.blade.php (@extends + @parent) & _secondary_actions.blade.php -> garde parent
        $projet = EModel::where('name', 'Projet')->first();
        if ($projet) {
            $projetAudit = $analyzer->inspectModel($projet);
            $idxMeta = $projetAudit['file_audit_meta']['resources/views/projet/custom/_index.blade.php'] ?? null;
            $secMeta = $projetAudit['file_audit_meta']['resources/views/projet/custom/_secondary_actions.blade.php'] ?? null;
            $this->assertNotNull($idxMeta);
            $this->assertSame('executed_with_parent', $idxMeta['execution_status']);
            $this->assertTrue($idxMeta['details']['has_parent_directive']);
            $this->assertNotNull($secMeta);
            $this->assertSame('executed_with_parent', $secMeta['execution_status']);
            $this->assertSame('keeps_parent', $secMeta['parent_behavior']);
        }

        // 2. AffectationProjet : custom/_fields.blade.php (@extends + @parent -> garde parent)
        $affProjet = EModel::where('name', 'AffectationProjet')->first();
        if ($affProjet) {
            $affAudit = $analyzer->inspectModel($affProjet);
            $affFieldsMeta = $affAudit['file_audit_meta']['resources/views/affectationProjet/custom/_fields.blade.php'] ?? null;
            $this->assertNotNull($affFieldsMeta);
            $this->assertSame('executed_with_parent', $affFieldsMeta['execution_status']);
            $this->assertTrue($affFieldsMeta['details']['has_parent_directive']);
        }

        // 3. EMetadatum : custom/_fields.blade.php (@extends sans @parent sur section racine -> remplace parent) + fields/eMetadataDefinition.blade.php (orphelin V3)
        $eMetadatum = EModel::where('name', 'EMetadatum')->first();
        if ($eMetadatum) {
            $metaAudit = $analyzer->inspectModel($eMetadatum);
            $metaFields = $metaAudit['file_audit_meta']['resources/views/eMetadatum/custom/_fields.blade.php'] ?? null;
            $metaOrphan = $metaAudit['file_audit_meta']['resources/views/eMetadatum/custom/fields/eMetadataDefinition.blade.php'] ?? null;
            $this->assertNotNull($metaFields);
            $this->assertSame('replaces_parent', $metaFields['execution_status']);
            $this->assertNotNull($metaOrphan);
            $this->assertSame('orphan_not_executed', $metaOrphan['execution_status']);

            // Vérification via endpoint auditFile
            $gappUser = $this->createUserWithRole(Role::GAPP_ROLE);
            $fileRes = $this->actingAs($gappUser)
                ->getJson(route('gappStudio.auditFile', [
                    'id' => $eMetadatum->id,
                    'path' => 'resources/views/eMetadatum/custom/_fields.blade.php',
                ]))
                ->assertStatus(200)
                ->json('file');
            $this->assertSame('replaces_parent', $fileRes['audit_meta']['execution_status'] ?? null);
        }

        // 4. Tache : custom/_table.blade.php (sous-section -table-tbody sans @parent -> partiel parent)
        $tache = EModel::where('name', 'Tache')->first();
        if ($tache) {
            $tAudit = $analyzer->inspectModel($tache);
            $tTable = $tAudit['file_audit_meta']['resources/views/tache/custom/_table.blade.php'] ?? null;
            $this->assertNotNull($tTable);
            $this->assertSame('partial_parent', $tTable['execution_status']);
        }

        // 4b. AffectationQcmProjet : custom/_table.blade.php (hook -actions-secondary -> garde parent)
        $affQcm = EModel::where('name', 'AffectationQcmProjet')->first();
        if ($affQcm) {
            $aqAudit = $analyzer->inspectModel($affQcm);
            $aqTable = $aqAudit['file_audit_meta']['resources/views/affectationQcmProjet/custom/_table.blade.php'] ?? null;
            $this->assertNotNull($aqTable);
            $this->assertSame('executed_with_parent', $aqTable['execution_status']);
            $this->assertSame('keeps_parent', $aqTable['parent_behavior']);
            $this->assertTrue($aqTable['gapp_changes_executed']);
        }

        // 5. EModelService : étend serializeItem / getIndexStats / filter avec parent::
        $eModel = EModel::where('name', 'EModel')->first();
        if ($eModel) {
            $eModelAudit = $analyzer->inspectModel($eModel);
            $svcMeta = $eModelAudit['file_audit_meta']['Services/EModelService.php'] ?? null;
            $this->assertNotNull($svcMeta);
            $this->assertSame('code', $svcMeta['layer']);
            $this->assertSame('custom_override', $svcMeta['origin']);
            $this->assertSame('executed_with_parent', $svcMeta['execution_status']);
            $this->assertContains('serializeItem', $svcMeta['details']['extended_base_methods'] ?? []);
        }

        // 6. GroupeDashboardConfig : fichier natif déverrouillé séparé des custom_code_files
        $gdc = EModel::where('name', 'GroupeDashboardConfig')->first();
        if ($gdc) {
            $gdcAudit = $analyzer->inspectModel($gdc);
            $this->assertSame(0, $gdcAudit['custom_view_count']);
            $this->assertGreaterThan(0, $gdcAudit['unlocked_count']);
            $unlockedMeta = $gdcAudit['file_audit_meta']['resources/views/groupeDashboardConfig/index.blade.php'] ?? null;
            $this->assertNotNull($unlockedMeta);
            $this->assertSame('unlocked_base', $unlockedMeta['origin']);
            $this->assertSame('unlocked_warning', $gdcAudit['crud_execution_summary']['status']);
        }
    }
}
