<?php

namespace Tests\Feature\PkgGapp;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\PkgGapp\Models\EDataField;
use Modules\PkgGapp\Models\EMetadataDefinition;
use Modules\PkgGapp\Models\EMetadatum;
use Modules\PkgGapp\Models\EModel;
use Tests\TestCase;

class GappMetaSetCommandTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        $this->afterApplicationCreated(function () {
            try {
                if (!Schema::hasTable('e_models') || !Schema::hasTable('e_metadata') || !EModel::query()->exists()) {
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
            if (
                !Schema::hasTable('e_models')
                || !Schema::hasTable('e_data_fields')
                || !Schema::hasTable('e_metadata_definitions')
                || !Schema::hasTable('e_metadata')
            ) {
                $this->markTestSkipped('Les tables PkgGapp ne sont pas migrées sur la base de test.');
            }
        } catch (\Throwable $e) {
            $this->markTestSkipped('Base de test indisponible : ' . $e->getMessage());
        }
    }

    public function test_unit_mode_sets_model_and_field_metadata_with_typed_columns_and_canonical_reference(): void
    {
        $model = EModel::where('name', 'MenuItem')->firstOrFail();
        $isActiveField = EDataField::where('e_model_id', $model->id)->where('name', 'is_active')->firstOrFail();
        $labelField = EDataField::where('e_model_id', $model->id)->where('name', 'label')->firstOrFail();
        $ordreField = EDataField::where('e_model_id', $model->id)->where('name', 'ordre')->firstOrFail();
        $hasManyField = EDataField::where('e_model_id', $model->id)
            ->where('reference', 'menu_items_hasMany_menu_items_parent_id')
            ->firstOrFail();

        // 1. Model-scoped Json via model name
        $this->artisan('gapp:meta-set', [
            '--model' => 'MenuItem',
            '--def' => 'viewFormGroups',
            '--value' => '{"structure":{"label":"Structure","order":1}}',
        ])->assertExitCode(0);

        $jsonMeta = EMetadatum::where('reference', 'menu_items_viewFormGroups')->first();
        $this->assertNotNull($jsonMeta);
        $this->assertSame($model->id, $jsonMeta->e_model_id);
        $this->assertNull($jsonMeta->e_data_field_id);
        $this->assertSame(
            ['structure' => ['label' => 'Structure', 'order' => 1]],
            json_decode($jsonMeta->value_json, true)
        );
        $this->assertNull($jsonMeta->value_string);
        $this->assertNull($jsonMeta->value_boolean);
        $this->assertNull($jsonMeta->value_integer);

        // 2. Update existing model-scoped Json via model reference
        $this->artisan('gapp:meta-set', [
            '--model' => 'menu_items',
            '--def' => 'viewFormGroups',
            '--value' => '{"affichage":{"label":"Affichage","order":2}}',
        ])->assertExitCode(0);

        $this->assertSame(1, EMetadatum::where('reference', 'menu_items_viewFormGroups')->count());
        $jsonMeta->refresh();
        $this->assertSame(
            ['affichage' => ['label' => 'Affichage', 'order' => 2]],
            json_decode($jsonMeta->value_json, true)
        );

        // 3. Field-scoped Boolean via short field name
        $this->artisan('gapp:meta-set', [
            '--model' => 'MenuItem',
            '--field' => 'is_active',
            '--def' => 'displayInTable',
            '--value' => '1',
        ])->assertExitCode(0);

        $boolMeta = EMetadatum::where('reference', 'MenuItem_is_active_displayInTable')->first();
        $this->assertNotNull($boolMeta);
        $this->assertNull($boolMeta->e_model_id);
        $this->assertSame($isActiveField->id, $boolMeta->e_data_field_id);
        $this->assertTrue((bool) $boolMeta->value_boolean);
        $this->assertNull($boolMeta->value_string);
        $this->assertNull($boolMeta->value_json);

        // 4. Field-scoped String via field reference
        $this->artisan('gapp:meta-set', [
            '--model' => 'MenuItem',
            '--field' => 'MenuItem_label',
            '--def' => 'viewFormFieldGroup',
            '--value' => 'structure',
        ])->assertExitCode(0);

        $stringMeta = EMetadatum::where('reference', 'MenuItem_label_viewFormFieldGroup')->first();
        $this->assertNotNull($stringMeta);
        $this->assertNull($stringMeta->e_model_id);
        $this->assertSame($labelField->id, $stringMeta->e_data_field_id);
        $this->assertSame('structure', $stringMeta->value_string);
        $this->assertNull($stringMeta->value_integer);
        $this->assertNull($stringMeta->value_boolean);

        // 5. Field-scoped Integer
        $this->artisan('gapp:meta-set', [
            '--model' => 'MenuItem',
            '--field' => 'ordre',
            '--def' => 'viewFormFieldOrder',
            '--value' => '15',
        ])->assertExitCode(0);

        $intMeta = EMetadatum::where('reference', 'MenuItem_ordre_viewFormFieldOrder')->first();
        $this->assertNotNull($intMeta);
        $this->assertNull($intMeta->e_model_id);
        $this->assertSame($ordreField->id, $intMeta->e_data_field_id);
        $this->assertSame(15, (int) $intMeta->value_integer);
        $this->assertNull($intMeta->value_string);

        // 6. Field-scoped hasMany field resolved by full reference
        $this->artisan('gapp:meta-set', [
            '--model' => 'MenuItem',
            '--field' => 'menu_items_hasMany_menu_items_parent_id',
            '--def' => 'editHasMany',
            '--value' => '1',
        ])->assertExitCode(0);

        $hasManyMeta = EMetadatum::where('reference', 'menu_items_hasMany_menu_items_parent_id_editHasMany')->first();
        $this->assertNotNull($hasManyMeta);
        $this->assertNull($hasManyMeta->e_model_id);
        $this->assertSame($hasManyField->id, $hasManyMeta->e_data_field_id);
        $this->assertTrue((bool) $hasManyMeta->value_boolean);
    }

    public function test_batch_json_mode_sets_multiple_metadata_entries(): void
    {
        $payload = json_encode([
            [
                'def' => 'viewFormGroups',
                'field' => null,
                'value' => ['general' => ['label' => 'Général', 'order' => 1]],
            ],
            [
                'def' => 'viewFormFieldGroup',
                'field' => 'role_id',
                'value' => 'general',
            ],
            [
                'def' => 'viewFormFieldOrder',
                'field' => 'MenuItem_role_id',
                'value' => 5,
            ],
            [
                'def' => 'displayInTable',
                'field' => 'is_custom',
                'value' => false,
            ],
        ], JSON_THROW_ON_ERROR);

        $this->artisan('gapp:meta-set', [
            '--model' => 'MenuItem',
            '--json' => $payload,
        ])->assertExitCode(0);

        $groupMeta = EMetadatum::where('reference', 'menu_items_viewFormGroups')->first();
        $this->assertNotNull($groupMeta);
        $this->assertSame(
            ['general' => ['label' => 'Général', 'order' => 1]],
            json_decode($groupMeta->value_json, true)
        );

        $fieldGroupMeta = EMetadatum::where('reference', 'MenuItem_role_id_viewFormFieldGroup')->first();
        $this->assertNotNull($fieldGroupMeta);
        $this->assertSame('general', $fieldGroupMeta->value_string);

        $fieldOrderMeta = EMetadatum::where('reference', 'MenuItem_role_id_viewFormFieldOrder')->first();
        $this->assertNotNull($fieldOrderMeta);
        $this->assertSame(5, (int) $fieldOrderMeta->value_integer);

        $boolMeta = EMetadatum::where('reference', 'MenuItem_is_custom_displayInTable')->first();
        $this->assertNotNull($boolMeta);
        $this->assertFalse((bool) $boolMeta->value_boolean);
    }

    public function test_batch_file_mode_sets_metadata_from_json_file(): void
    {
        $tempFile = tempnam(sys_get_temp_dir(), 'gapp_meta_');
        $this->assertNotFalse($tempFile);

        try {
            file_put_contents($tempFile, json_encode([
                [
                    'def' => 'viewShowGroups',
                    'field' => null,
                    'value' => ['details' => ['label' => 'Détails', 'order' => 1]],
                ],
                [
                    'def' => 'viewShowFieldGroup',
                    'field' => 'label',
                    'value' => 'details',
                ],
                [
                    'def' => 'viewShowFieldOrder',
                    'field' => 'label',
                    'value' => 10,
                ],
            ], JSON_THROW_ON_ERROR));

            $this->artisan('gapp:meta-set', [
                '--model' => 'MenuItem',
                '--file' => $tempFile,
            ])->assertExitCode(0);

            $showGroups = EMetadatum::where('reference', 'menu_items_viewShowGroups')->first();
            $this->assertNotNull($showGroups);
            $this->assertSame(
                ['details' => ['label' => 'Détails', 'order' => 1]],
                json_decode($showGroups->value_json, true)
            );

            $showFieldGroup = EMetadatum::where('reference', 'MenuItem_label_viewShowFieldGroup')->first();
            $this->assertNotNull($showFieldGroup);
            $this->assertSame('details', $showFieldGroup->value_string);

            $showFieldOrder = EMetadatum::where('reference', 'MenuItem_label_viewShowFieldOrder')->first();
            $this->assertNotNull($showFieldOrder);
            $this->assertSame(10, (int) $showFieldOrder->value_integer);
        } finally {
            @unlink($tempFile);
        }
    }

    public function test_command_returns_failure_on_unknown_targets_or_invalid_inputs(): void
    {
        $this->artisan('gapp:meta-set', [
            '--model' => 'UnknownModelXyz',
            '--def' => 'viewFormGroups',
            '--value' => '{}',
        ])->assertExitCode(1);

        $this->artisan('gapp:meta-set', [
            '--model' => 'MenuItem',
            '--def' => 'unknownDefinitionXyz',
            '--value' => '1',
        ])->assertExitCode(1);

        $this->artisan('gapp:meta-set', [
            '--model' => 'MenuItem',
            '--field' => 'unknown_field_xyz',
            '--def' => 'displayInTable',
            '--value' => '1',
        ])->assertExitCode(1);

        // Définition scope=field sans --field
        $this->artisan('gapp:meta-set', [
            '--model' => 'MenuItem',
            '--def' => 'displayInTable',
            '--value' => '1',
        ])->assertExitCode(1);

        // Définition scope=model avec --field
        $this->artisan('gapp:meta-set', [
            '--model' => 'MenuItem',
            '--field' => 'label',
            '--def' => 'viewFormGroups',
            '--value' => '{}',
        ])->assertExitCode(1);

        // JSON invalide en mode lot
        $this->artisan('gapp:meta-set', [
            '--model' => 'MenuItem',
            '--json' => '{invalid json',
        ])->assertExitCode(1);

        // Valeur entière invalide
        $this->artisan('gapp:meta-set', [
            '--model' => 'MenuItem',
            '--field' => 'ordre',
            '--def' => 'viewFormFieldOrder',
            '--value' => 'not-an-integer',
        ])->assertExitCode(1);

        // Valeur booléenne invalide
        $this->artisan('gapp:meta-set', [
            '--model' => 'MenuItem',
            '--field' => 'is_active',
            '--def' => 'displayInTable',
            '--value' => 'maybe',
        ])->assertExitCode(1);
    }
}
