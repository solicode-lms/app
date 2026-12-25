<?php

namespace Modules\PkgGapp\Services\Traits\GappStudio;

use Illuminate\Support\Str;
use Modules\Core\App\Exceptions\BlException;
use Modules\PkgGapp\App\Enums\FieldTypeEnum;
use Modules\PkgGapp\Models\EDataField;
use Modules\PkgGapp\Models\EMetadataDefinition;
use Modules\PkgGapp\Models\EMetadatum;
use Modules\PkgGapp\Models\EModel;
use Modules\PkgGapp\Services\EDataFieldService;
use Modules\PkgGapp\Services\EMetadatumService;
use Modules\PkgGapp\Services\EModelService;

/**
 * Trait de mutations différées pour Gapp Studio (97 métadonnées, entité et champs SQL/Eloquent).
 */
trait GappStudioMutationTrait
{
    /**
     * Crée ou met à jour une EMetadatum en mode différé (sans exécuter make:crud à chaque clic).
     *
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     * @throws BlException
     */
    public function toggleQuickMetadata(array $data): array
    {
        $defRef = trim((string) ($data['definition_reference'] ?? ''));
        $definition = EMetadataDefinition::query()->where('reference', $defRef)->first();
        if (!$definition) {
            throw new BlException(__("Définition de métadonnée « :ref » introuvable.", ['ref' => $defRef]));
        }

        $scope = strtolower((string) $definition->scope);
        $targetFieldId = !empty($data['e_data_field_id']) ? (int) $data['e_data_field_id'] : null;
        $targetModelId = !empty($data['e_model_id']) ? (int) $data['e_model_id'] : null;

        if ($scope === 'field' && !$targetFieldId) {
            throw new BlException(__("Un champ (e_data_field_id) est requis pour « :ref ».", ['ref' => $defRef]));
        }
        if ($scope === 'model' && !$targetModelId) {
            throw new BlException(__("Un modèle (e_model_id) est requis pour « :ref ».", ['ref' => $defRef]));
        }

        $rawValue = $data['value'] ?? null;
        if ($defRef === 'generationMode' && !in_array((string) $rawValue, self::ALLOWED_GENERATION_MODES, true)) {
            throw new BlException(__('Valeur generationMode invalide (:val).', ['val' => (string) $rawValue]));
        }

        $columnPayload = $this->buildTypedValuePayload($definition, $rawValue);
        $match = [
            'e_metadata_definition_id' => $definition->id,
            'e_model_id' => $scope === 'model' ? $targetModelId : null,
            'e_data_field_id' => $scope === 'field' ? $targetFieldId : null,
        ];

        $metadatum = EMetadatumService::withoutGappCommands(function () use ($match, $columnPayload) {
            $service = app(EMetadatumService::class);
            $existing = EMetadatum::query()->where($match)->first();
            return $existing
                ? $service->update($existing->id, $columnPayload)
                : $service->create(array_merge($match, $columnPayload));
        });

        return [
            'id' => (int) $metadatum->id,
            'definition_id' => (int) $definition->id,
            'definition_reference' => $defRef,
            'scope' => $scope,
            'e_model_id' => $scope === 'model' ? $targetModelId : (int) ($metadatum->eDataField?->e_model_id ?? 0),
            'e_data_field_id' => $scope === 'field' ? $targetFieldId : null,
            'value' => $metadatum->refresh()->getValue(),
            'pending_export' => true,
        ];
    }

    /**
     * Supprime une métadonnée active sans déclencher make:crud ni meta:export.
     *
     * @return array<string, mixed>
     * @throws BlException
     */
    public function deleteMetadata(int $metadatumId): array
    {
        $metadatum = EMetadatum::query()->with(['eMetadataDefinition', 'eDataField'])->find($metadatumId);
        if (!$metadatum) {
            throw new BlException(__('Métadonnée introuvable (:id).', ['id' => $metadatumId]));
        }

        $modelId = (int) ($metadatum->e_model_id ?: ($metadatum->eDataField?->e_model_id ?? 0));
        $fieldId = $metadatum->e_data_field_id ? (int) $metadatum->e_data_field_id : null;
        $defRef = (string) ($metadatum->eMetadataDefinition?->reference ?? '');

        EMetadatumService::withoutGappCommands(
            fn () => app(EMetadatumService::class)->destroy($metadatumId)
        );

        return [
            'id' => $metadatumId,
            'definition_reference' => $defRef,
            'e_model_id' => $modelId,
            'e_data_field_id' => $fieldId,
            'pending_export' => true,
        ];
    }

    /**
     * Met à jour les propriétés structurelles d'un EModel + generationMode + iconModel.
     *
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

        if (array_key_exists('generation_mode', $data) && $data['generation_mode'] !== null && $data['generation_mode'] !== '') {
            $this->toggleQuickMetadata([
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
                $this->deleteMetadata((int) $existingIcon->id);
            } elseif ($iconValue !== '') {
                $this->toggleQuickMetadata([
                    'definition_reference' => 'iconModel',
                    'e_model_id' => $eModelId,
                    'value' => $iconValue,
                ]);
            }
        }

        return [
            'e_model_id' => $eModelId,
            'pending_export' => true,
        ];
    }

    /**
     * Met à jour les attributs SQL / Eloquent d'un EDataField existant en mode différé.
     *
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

        return [
            'e_data_field_id' => $eDataFieldId,
            'e_model_id' => (int) $field->e_model_id,
            'pending_export' => true,
        ];
    }

    /**
     * Crée un nouveau champ EDataField sur le modèle sélectionné en mode différé.
     *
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

        $this->toggleQuickMetadata([
            'definition_reference' => 'displayOrder',
            'e_data_field_id' => (int) $field->id,
            'value' => $nextOrder,
        ]);

        foreach (['displayInTable', 'displayInForm', 'required'] as $flag) {
            if (array_key_exists($flag, $data) && $data[$flag] !== null) {
                $this->toggleQuickMetadata([
                    'definition_reference' => $flag,
                    'e_data_field_id' => (int) $field->id,
                    'value' => filter_var($data[$flag], FILTER_VALIDATE_BOOLEAN),
                ]);
            }
        }

        return [
            'e_data_field_id' => (int) $field->id,
            'e_model_id' => $eModelId,
            'pending_export' => true,
        ];
    }

    /**
     * @return array<string, mixed>
     * @throws BlException
     */
    protected function buildTypedValuePayload(EMetadataDefinition $def, mixed $raw): array
    {
        $type = ucfirst(strtolower((string) $def->type));

        if ($type === FieldTypeEnum::BOOLEAN->value) {
            $bool = filter_var($raw, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
            if ($bool === null) {
                throw new BlException(__('Valeur booléenne attendue pour :ref.', ['ref' => $def->reference]));
            }
            return ['value_boolean' => $bool];
        }

        if ($type === FieldTypeEnum::INTEGER->value) {
            if ($raw === null || $raw === '' || !is_numeric($raw)) {
                throw new BlException(__('Valeur entière attendue pour :ref.', ['ref' => $def->reference]));
            }
            return ['value_integer' => (int) $raw];
        }

        if ($type === FieldTypeEnum::FLOAT->value) {
            if ($raw === null || $raw === '' || !is_numeric($raw)) {
                throw new BlException(__('Valeur décimale attendue pour :ref.', ['ref' => $def->reference]));
            }
            return ['value_float' => (float) $raw];
        }

        if ($type === FieldTypeEnum::JSON->value) {
            $jsonStr = is_string($raw) ? trim($raw) : json_encode($raw, JSON_UNESCAPED_UNICODE);
            json_decode((string) $jsonStr);
            if ($jsonStr === '' || json_last_error() !== JSON_ERROR_NONE) {
                throw new BlException(__('JSON invalide pour :ref.', ['ref' => $def->reference]));
            }
            return ['value_json' => $jsonStr];
        }

        if ($type === FieldTypeEnum::ENUM->value) {
            return ['value_enum' => (string) $raw];
        }

        if ($type === FieldTypeEnum::DATE->value) {
            return ['value_date' => $raw !== '' ? (string) $raw : null];
        }

        if ($type === FieldTypeEnum::DATETIME->value) {
            return ['value_datetime' => $raw !== '' ? (string) $raw : null];
        }

        if ($type === FieldTypeEnum::TEXT->value || $type === 'Object') {
            return ['value_text' => (string) $raw];
        }

        return ['value_string' => (string) $raw];
    }
}
