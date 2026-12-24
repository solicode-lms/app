<?php

namespace Tests\Feature\PkgGapp;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Modules\PkgAutorisation\Models\Permission;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgGapp\Models\EDataField;
use Modules\PkgGapp\Models\EMetadataDefinition;
use Modules\PkgGapp\Models\EMetadatum;
use Modules\PkgGapp\Models\EModel;
use Modules\PkgGapp\Models\EPackage;
use Modules\PkgGapp\Models\ERelationship;
use Modules\PkgGapp\Services\CrudCustomizationAnalyzerService;
use Modules\PkgGapp\Services\EMetadatumService;
use Modules\PkgGapp\Services\MetadataGuideService;
use Tests\TestCase;

class PkgGappV3CrudTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        $this->afterApplicationCreated(function () {
            try {
                if (!Schema::hasTable('e_models') || !EModel::query()->exists()) {
                    config(['database.connections.mysql.database' => env('TEST_MIGRATED_DB', 'solicode_2026')]);
                    DB::purge('mysql');
                }
            } catch (\Throwable $e) {
                config(['database.connections.mysql.database' => env('TEST_MIGRATED_DB', 'solicode_2026')]);
                DB::purge('mysql');
            }
        });

        parent::setUp();

        if (!Schema::hasTable('e_models') || !Schema::hasTable('e_metadata') || !EModel::query()->exists()) {
            $this->markTestSkipped('Les tables PkgGapp ne sont pas migrées ou peuplées sur la base de test.');
        }
    }

    private function createAdminUser(): User
    {
        $uid = Str::lower(Str::random(8));
        $role = Role::firstOrCreate(['name' => 'root', 'guard_name' => 'web'], ['reference' => 'root']);

        $slugs = ['ePackage', 'eModel', 'eDataField', 'eRelationship', 'eMetadataDefinition', 'eMetadatum'];
        $actions = ['index', 'show', 'create', 'store', 'edit', 'update', 'destroy', 'getData', 'dataCalcul', 'updateAttributes'];
        foreach ($slugs as $slug) {
            foreach ($actions as $action) {
                $perm = Permission::firstOrCreate(
                    ['name' => "{$action}-{$slug}", 'guard_name' => 'web'],
                    ['reference' => "{$action}-{$slug}"]
                );
                if (!$role->hasPermissionTo($perm)) {
                    $role->givePermissionTo($perm);
                }
            }
        }

        $user = User::create([
            'name' => 'Gapp Tester ' . $uid,
            'email' => "gapp_tester_{$uid}@solicode.test",
            'password' => Hash::make('password'),
            'reference' => 'gapp_tester_' . $uid,
            'must_change_password' => false,
        ]);
        $user->assignRole($role);

        return $user;
    }

    public function test_all_six_entities_render_v3_index_and_get_data_without_view_state(): void
    {
        $user = $this->createAdminUser();
        $this->actingAs($user);

        $pkg = EPackage::query()->firstOrFail();
        $model = EModel::query()->firstOrFail();
        $field = EDataField::query()->firstOrFail();
        $rel = ERelationship::query()->firstOrFail();
        $def = EMetadataDefinition::query()->firstOrFail();
        $meta = EMetadatum::query()->firstOrFail();

        $entities = [
            ['route' => 'ePackages', 'filter' => 'name', 'value' => $pkg->name],
            ['route' => 'eModels', 'filter' => 'e_package_id', 'value' => $model->e_package_id],
            ['route' => 'eDataFields', 'filter' => 'e_model_id', 'value' => $field->e_model_id],
            ['route' => 'eRelationships', 'filter' => 'source_e_model_id', 'value' => $rel->source_e_model_id],
            ['route' => 'eMetadataDefinitions', 'filter' => 'groupe', 'value' => $def->groupe],
            ['route' => 'eMetadata', 'filter' => 'e_metadata_definition_id', 'value' => $meta->e_metadata_definition_id],
        ];

        foreach ($entities as $entry) {
            $routePrefix = $entry['route'];
            $htmlResponse = $this->get(route("{$routePrefix}.index"));
            $htmlResponse->assertStatus(200);
            $htmlResponse->assertSee('dataGrid(', false);

            $jsonResponse = $this->getJson(route("{$routePrefix}.index"));
            $jsonResponse->assertStatus(200)
                ->assertJsonStructure(['data', 'meta', 'stats', 'permissions']);

            $dataResponse = $this->getJson(route("{$routePrefix}.getData", [
                'filter' => $entry['filter'],
                'value' => $entry['value'],
            ]));
            $dataResponse->assertStatus(200);
            $this->assertNotEmpty($dataResponse->json());
        }

        $viewsPath = base_path('modules/PkgGapp/resources/views');
        $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($viewsPath));
        foreach ($iterator as $file) {
            if ($file->isFile() && str_ends_with($file->getFilename(), '.blade.php')) {
                $content = (string) file_get_contents($file->getPathname());
                $this->assertDoesNotMatchRegularExpression('/ViewState|SessionState|ContextState|viewState|sessionState|contextState/', $content, $file->getPathname());
            }
        }
    }

    public function test_parent_modals_include_edit_has_many_v3_tabs(): void
    {
        $user = $this->createAdminUser();
        $this->actingAs($user);

        $this->get(route('ePackages.index'))
            ->assertStatus(200)
            ->assertSee('ePackage.eModels', false);

        $this->get(route('eModels.index'))
            ->assertStatus(200)
            ->assertSee('eModel.eDataFields', false)
            ->assertSee('eModel.eMetadata', false);

        $this->get(route('eRelationships.index'))
            ->assertStatus(200)
            ->assertSee('eRelationship.eDataFields', false);

        $this->get(route('eDataFields.index'))
            ->assertStatus(200)
            ->assertSee('eDataField.eMetadata', false);

        $this->get(route('eMetadataDefinitions.index'))
            ->assertStatus(200)
            ->assertSee('eMetadataDefinition.eMetadata', false);

        $this->get(route('eMetadata.index'))
            ->assertStatus(200)
            ->assertSee('Guide MetaData', false)
            ->assertSee('applyExampleValue', false);
    }

    public function test_e_metadatum_data_calcul_serialize_and_metadata_guide_service(): void
    {
        /** @var MetadataGuideService $guideService */
        $guideService = app(MetadataGuideService::class);
        $guides = $guideService->getAllGuidesKeyedByDefinitionId();
        $this->assertNotEmpty($guides);

        $viewTableGroupsDef = EMetadataDefinition::where('reference', 'viewTableGroups')->first();
        if (!$viewTableGroupsDef) {
            $viewTableGroupsDef = EMetadataDefinition::create([
                'name' => 'viewTableGroups',
                'reference' => 'viewTableGroups',
                'groupe' => 'tables',
                'type' => 'Json',
                'scope' => 'model',
                'description' => 'Groupes tableau',
                'default_value' => null,
            ]);
        }

        $guide = $guideService->getGuideForDefinition($viewTableGroupsDef);
        $this->assertTrue($guide['supported_v3']);
        $this->assertStringContainsString('menu_principal', $guide['example_value']);

        $legacyDef = EMetadataDefinition::where('reference', 'iconModel')->first();
        if ($legacyDef) {
            $legacyGuide = $guideService->getGuideForDefinition($legacyDef);
            $this->assertFalse($legacyGuide['supported_v3']);
        }

        /** @var EMetadatumService $service */
        $service = app(EMetadatumService::class);
        $calcul = $service->dataCalcul([
            'e_metadata_definition_id' => $viewTableGroupsDef->id,
        ]);
        $this->assertNotEmpty($calcul['value_json']);

        $model = EModel::query()->firstOrFail();
        $existingMeta = EMetadatum::where('e_model_id', $model->id)
            ->where('e_metadata_definition_id', $viewTableGroupsDef->id)
            ->first();

        if (!$existingMeta) {
            $existingMeta = $service->create([
                'e_model_id' => $model->id,
                'e_metadata_definition_id' => $viewTableGroupsDef->id,
                'value_json' => '{"grp":{"label":"Test","order":1}}',
            ]);
        }

        $serialized = $service->serializeItem($existingMeta);
        $this->assertArrayHasKey('value_resolved', $serialized);
        $this->assertArrayHasKey('value_preview', $serialized);
        $this->assertSame($viewTableGroupsDef->type, $serialized['definition_type']);
        $this->assertTrue($serialized['supported_v3']);
    }

    public function test_crud_customization_analyzer_inspects_real_models_and_ignores_stubs(): void
    {
        /** @var CrudCustomizationAnalyzerService $analyzer */
        $analyzer = app(CrudCustomizationAnalyzerService::class);

        $menuItem = EModel::where('name', 'MenuItem')->first();
        if ($menuItem) {
            $info = $analyzer->inspectModel($menuItem);
            $this->assertSame('V3', $info['gapp_mode']);
            $this->assertTrue($info['affichage_custom']);
            $this->assertTrue($info['traitement_custom']);
            $this->assertContains('resources/views/menuItem/custom/columns/menu_principal.blade.php', $info['affichage_files']);
            $this->assertContains('Services/MenuItemService.php', $info['traitement_files']);
            $this->assertNotContains('resources/views/menuItem/custom/_table.blade.php', $info['affichage_files']);
        }

        $article = EModel::where('name', 'Article')->first();
        if ($article) {
            $info = $analyzer->inspectModel($article);
            $this->assertSame('V3', $info['gapp_mode']);
            $this->assertTrue($info['affichage_custom']);
            $this->assertTrue($info['traitement_custom']);
            $this->assertContains('resources/views/article/custom/columns/article.blade.php', $info['affichage_files']);
            $this->assertContains('Services/ArticleService.php', $info['traitement_files']);
            $this->assertContains('Models/Article.php', $info['traitement_files']);
            $this->assertNotContains('Controllers/ArticleController.php', $info['traitement_files']);
            $this->assertNotContains('resources/views/article/custom/_table.blade.php', $info['affichage_files']);
        }

        $userModel = EModel::where('name', 'User')->first();
        if ($userModel) {
            $info = $analyzer->inspectModel($userModel);
            $this->assertTrue($info['traitement_custom']);
            $this->assertContains('Services/UserService.php', $info['traitement_files']);
        }

        $pkgGapp = EPackage::where('name', 'PkgGapp')->first();
        if ($pkgGapp) {
            $pkgSummary = $analyzer->inspectPackage($pkgGapp);
            $this->assertGreaterThanOrEqual(6, $pkgSummary['models_count']);
            $this->assertSame(6, $pkgSummary['v3_count']);
        }
    }

    public function test_e_data_field_update_attributes_reorders_display_order(): void
    {
        $user = $this->createAdminUser();
        $this->actingAs($user);

        $displayOrderDef = EMetadataDefinition::where('reference', 'displayOrder')->first();
        if (!$displayOrderDef) {
            $displayOrderDef = EMetadataDefinition::create([
                'name' => 'displayOrder',
                'reference' => 'displayOrder',
                'groupe' => 'display',
                'type' => 'Integer',
                'scope' => 'field',
            ]);
        }

        $model = EModel::where('name', 'MenuItem')->first() ?? EModel::query()->firstOrFail();
        $fields = EDataField::where('e_model_id', $model->id)->orderBy('id')->take(3)->get();
        if ($fields->count() < 2) {
            $this->markTestSkipped('Pas assez de EDataFields sur le modèle cible.');
        }

        $targetField = $fields->last();
        $response = $this->postJson(route('eDataFields.updateAttributes'), [
            'id' => $targetField->id,
            'ordre' => 1,
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'entity_id' => $targetField->id,
            ]);

        $this->assertSame(1, (int) $targetField->fresh()->getOrder());
    }
}
