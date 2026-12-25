<?php

namespace Modules\PkgGapp\Services\GappStudio;

use Modules\Core\App\Exceptions\BlException;
use Modules\PkgGapp\App\Enums\FieldTypeEnum;
use Modules\PkgGapp\Models\EMetadataDefinition;
use Modules\PkgGapp\Models\EMetadatum;
use Modules\PkgGapp\Services\EMetadatumService;

/**
 * Persistance différée (withoutGappCommands) des 97 définitions EMetadatum depuis Gapp Studio.
 */
class StudioMetadataService
{
    public const ALLOWED_GENERATION_MODES = ['business_only', 'full_crud', 'embedded_crud', 'none'];

    /**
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
     * @return array<string, mixed>
     * @throws BlException
     */
    public function buildTypedValuePayload(EMetadataDefinition $def, mixed $raw): array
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

        return match ($type) {
            FieldTypeEnum::ENUM->value => ['value_enum' => (string) $raw],
            FieldTypeEnum::DATE->value => ['value_date' => $raw !== '' ? (string) $raw : null],
            FieldTypeEnum::DATETIME->value => ['value_datetime' => $raw !== '' ? (string) $raw : null],
            FieldTypeEnum::TEXT->value, 'Object' => ['value_text' => (string) $raw],
            default => ['value_string' => (string) $raw],
        };
    }
}
