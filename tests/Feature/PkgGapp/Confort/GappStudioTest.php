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
use Tests\TestCase;

class GappStudioTest extends TestCase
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
}
