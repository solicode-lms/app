<?php

namespace Modules\PkgGapp\Services\GappStudio;

use Illuminate\Support\Str;
use Modules\Core\App\Exceptions\BlException;
use Modules\PkgGapp\App\Enums\FieldTypeEnum;
use Modules\PkgGapp\Models\EDataField;
use Modules\PkgGapp\Models\EMetadatum;
use Modules\PkgGapp\Models\EModel;
use Modules\PkgGapp\Services\EDataFieldService;
use Modules\PkgGapp\Services\EModelService;

/**
 * Édition structurelle EModel / EDataField et réordonnancement displayOrder depuis Gapp Studio.
 */
class StudioSchemaService
{
    public function __construct(
        private readonly StudioMetadataService $metadataService,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     * @throws BlException
     */
    public function saveModelAttributes(int $eModelId, array $data): array
    {
        $model = EModel::query()->with('eMetadata.eMetadataDefinition')->find($eModelId);
        if (!$model) {
            throw new BlException(__('Modèle EModel introuvable (:id).', ['id' => $eModelId]));
        }

        $modelPayload = [];
        if (array_key_exists('is_pivot_table', $data)) {
            $modelPayload['is_pivot_table'] = filter_var($data['is_pivot_table'], FILTER_VALIDATE_BOOLEAN);
        }
        if (array_key_exists('description', $data)) {
            $modelPayload['description'] = $data['description'] !== null ? (string) $data['description'] : null;
        }
        if ($modelPayload !== []) {
            app(EModelService::class)->updateOnlyExistanteAttribute($eModelId, $modelPayload);
        }

        if (!empty($data['generation_mode'])) {
            $this->metadataService->toggleQuickMetadata([
                'definition_reference' => 'generationMode',
                'e_model_id' => $eModelId,
                'value' => (string) $data['generation_mode'],
            ]);
        }

        if (array_key_exists('icon_model', $data)) {
            $iconValue = trim((string) ($data['icon_model'] ?? ''));
            $existingIcon = $model->eMetadata->first(
                static fn (EMetadatum $m): bool => $m->eMetadataDefinition?->reference === 'iconModel'
            );
            if ($iconValue === '' && $existingIcon) {
                $this->metadataService->deleteMetadata((int) $existingIcon->id);
            } elseif ($iconValue !== '') {
                $this->metadataService->toggleQuickMetadata([
                    'definition_reference' => 'iconModel',
                    'e_model_id' => $eModelId,
                    'value' => $iconValue,
                ]);
            }
        }

        return ['e_model_id' => $eModelId, 'pending_export' => true];
    }

    /**
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     * @throws BlException
     */
    public function saveFieldAttributes(int $eDataFieldId, array $data): array
    {
        $field = EDataField::query()->find($eDataFieldId);
        if (!$field) {
            throw new BlException(__('Champ EDataField introuvable (:id).', ['id' => $eDataFieldId]));
        }

        $payload = [];
        if (array_key_exists('name', $data)) {
            $name = trim((string) $data['name']);
            if (!preg_match('/^[a-zA-Z][a-zA-Z0-9_]*$/', $name)) {
                throw new BlException(__('Nom de champ invalide (:name).', ['name' => $name]));
            }
            $payload['name'] = $name;
        }
        foreach (['data_type', 'default_value', 'calculable_sql', 'description'] as $strAttr) {
            if (array_key_exists($strAttr, $data)) {
                $payload[$strAttr] = $data[$strAttr] !== '' ? $data[$strAttr] : null;
            }
        }
        foreach (['db_nullable', 'db_unique', 'calculable'] as $boolAttr) {
            if (array_key_exists($boolAttr, $data)) {
                $payload[$boolAttr] = filter_var($data[$boolAttr], FILTER_VALIDATE_BOOLEAN);
            }
        }

        if ($payload !== []) {
            EDataFieldService::withoutGappCommands(
                fn () => app(EDataFieldService::class)->updateOnlyExistanteAttribute($eDataFieldId, $payload)
            );
        }

        return ['e_data_field_id' => $eDataFieldId, 'e_model_id' => (int) $field->e_model_id, 'pending_export' => true];
    }

    /**
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     * @throws BlException
     */
    public function createField(int $eModelId, array $data): array
    {
        $model = EModel::query()->with('eDataFields.eMetadata.eMetadataDefinition')->find($eModelId);
        if (!$model) {
            throw new BlException(__('Modèle EModel introuvable (:id).', ['id' => $eModelId]));
        }

        $name = trim((string) ($data['name'] ?? ''));
        if (!preg_match('/^[a-zA-Z][a-zA-Z0-9_]*$/', $name)) {
            throw new BlException(__('Le nom technique du champ doit commencer par une lettre (a-z, 0-9, _).'));
        }
        if ($model->eDataFields->contains(static fn (EDataField $f): bool => strcasecmp((string) $f->name, $name) === 0)) {
            throw new BlException(__('Un champ nommé « :name » existe déjà sur ce modèle.', ['name' => $name]));
        }

        $nextOrder = ((int) $model->eDataFields->max(static fn (EDataField $f): int => (int) ($f->displayOrder ?? $f->getOrder() ?? 0))) + 1;
        $columnName = trim((string) ($data['column_name'] ?? '')) ?: Str::snake($name);
        $dataType = trim((string) ($data['data_type'] ?? FieldTypeEnum::STRING->value));

        $field = EDataFieldService::withoutGappCommands(function () use ($model, $name, $columnName, $dataType, $data, $nextOrder) {
            return app(EDataFieldService::class)->create([
                'e_model_id' => (int) $model->id,
                'name' => $name,
                'column_name' => $columnName,
                'data_type' => $dataType,
                'default_value' => ($data['default_value'] ?? '') !== '' ? (string) $data['default_value'] : null,
                'db_primaryKey' => filter_var($data['db_primaryKey'] ?? false, FILTER_VALIDATE_BOOLEAN),
                'db_nullable' => filter_var($data['db_nullable'] ?? true, FILTER_VALIDATE_BOOLEAN),
                'db_unique' => filter_var($data['db_unique'] ?? false, FILTER_VALIDATE_BOOLEAN),
                'calculable' => filter_var($data['calculable'] ?? false, FILTER_VALIDATE_BOOLEAN),
                'calculable_sql' => ($data['calculable_sql'] ?? '') !== '' ? (string) $data['calculable_sql'] : null,
                'description' => ($data['description'] ?? '') !== '' ? (string) $data['description'] : null,
                'field_order' => $nextOrder,
            ]);
        });

        $this->metadataService->toggleQuickMetadata([
            'definition_reference' => 'displayOrder',
            'e_data_field_id' => (int) $field->id,
            'value' => $nextOrder,
        ]);

        foreach (['displayInTable', 'displayInForm', 'required'] as $flag) {
            if (array_key_exists($flag, $data) && $data[$flag] !== null) {
                $this->metadataService->toggleQuickMetadata([
                    'definition_reference' => $flag,
                    'e_data_field_id' => (int) $field->id,
                    'value' => filter_var($data[$flag], FILTER_VALIDATE_BOOLEAN),
                ]);
            }
        }

        return ['e_data_field_id' => (int) $field->id, 'e_model_id' => $eModelId, 'pending_export' => true];
    }

    /**
     * @throws BlException
     */
    public function reorderField(int $eDataFieldId, int $ordre): array
    {
        $updated = EDataFieldService::withoutGappCommands(
            fn () => app(EDataFieldService::class)->updateOnlyExistanteAttribute($eDataFieldId, ['ordre' => max(1, $ordre)])
        );

        return ['e_model_id' => $updated?->e_model_id, 'ordre' => max(1, $ordre)];
    }
}
