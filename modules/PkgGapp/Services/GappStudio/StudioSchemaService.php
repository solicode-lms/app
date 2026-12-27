<?php

namespace Modules\PkgGapp\Services\GappStudio;

use Illuminate\Support\Str;
use Modules\Core\App\Exceptions\BlException;
use Modules\PkgGapp\App\Enums\FieldTypeEnum;

/**
 * Édition YAML-First des propriétés d'entité, champs calculables et réordonnancement `display_order` depuis Gapp Studio.
 */
class StudioSchemaService
{
    private StudioPendingChangesService $pendingChangesService;

    public function __construct(
        private readonly YamlGappRepository $yamlRepo,
        private readonly StudioMetadataService $metadataService,
        ?StudioPendingChangesService $pendingChangesService = null,
    ) {
        $this->pendingChangesService = $pendingChangesService ?? app(StudioPendingChangesService::class);
    }

    /**
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     * @throws BlException
     */
    public function saveModelAttributes(int $eModelId, array $data): array
    {
        $model = $this->yamlRepo->findModelById($eModelId);
        if (!$model) {
            throw new BlException(__('Entité YAML introuvable (:id).', ['id' => $eModelId]));
        }

        $entityDoc = $this->yamlRepo->readEntityYaml($model['package_name'], $model['name']);
        $entityDoc['entity'] = is_array($entityDoc['entity'] ?? null) ? $entityDoc['entity'] : [];
        $beforeEntity = $entityDoc['entity'];

        if (!empty($data['generation_mode'])) {
            $mode = (string) $data['generation_mode'];
            if (!in_array($mode, StudioMetadataService::ALLOWED_GENERATION_MODES, true)) {
                throw new BlException(__('Valeur generation invalide (:val).', ['val' => $mode]));
            }
            $entityDoc['entity']['generation'] = $mode;
        }

        if (array_key_exists('description', $data)) {
            $desc = trim((string) ($data['description'] ?? ''));
            if ($desc === '') {
                unset($entityDoc['entity']['description']);
            } else {
                $entityDoc['entity']['description'] = $desc;
            }
        }

        if (array_key_exists('icon_model', $data)) {
            $iconValue = trim((string) ($data['icon_model'] ?? ''));
            if ($iconValue === '') {
                unset($entityDoc['entity']['icon']);
            } else {
                $entityDoc['entity']['icon'] = $iconValue;
            }
        }

        $this->yamlRepo->writeEntityYaml($model['package_name'], $model['name'], $entityDoc);

        foreach (['generation', 'description', 'icon'] as $slug) {
            $hadOld = array_key_exists($slug, $beforeEntity);
            $oldVal = $hadOld ? $beforeEntity[$slug] : null;
            $hasNew = array_key_exists($slug, $entityDoc['entity']);
            $newVal = $hasNew ? $entityDoc['entity'][$slug] : null;
            if ($hadOld === $hasNew && $oldVal === $newVal) {
                continue;
            }
            $def = $this->yamlRepo->findDirectiveDefinition('entity', $slug);
            $this->pendingChangesService->recordChange([
                'scope' => 'entity',
                'package_name' => (string) $model['package_name'],
                'model_name' => (string) $model['name'],
                'slug' => $slug,
                'title_fr' => (string) ($def['title_fr'] ?? $slug),
                'is_implemented' => (bool) ($def['is_implemented'] ?? false),
                'had_old_value' => $hadOld,
                'old_value' => $oldVal,
                'has_new_value' => $hasNew,
                'new_value' => $newVal,
            ]);
        }

        return [
            'e_model_id' => $eModelId,
            'saved_to_yaml' => true,
            'pending_export' => false,
            'pending_changes' => $this->pendingChangesService->getPendingSummary(),
        ];
    }

    /**
     * Met à jour les propriétés d'un champ (principalement description / calculable).
     *
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     * @throws BlException
     */
    public function saveFieldAttributes(int $eDataFieldId, array $data): array
    {
        $field = $this->yamlRepo->findFieldById($eDataFieldId);
        if (!$field) {
            throw new BlException(__('Attribut YAML introuvable (:id).', ['id' => $eDataFieldId]));
        }

        $model = $this->yamlRepo->findModelById((int) $field['model_id']);
        if (!$model) {
            throw new BlException(__('Entité parente introuvable.'));
        }

        $schemaDoc = $model['schema'];
        $colKey = (string) $field['key'];

        if (!empty($field['is_relation'])) {
            return ['e_data_field_id' => $eDataFieldId, 'e_model_id' => (int) $model['id'], 'saved_to_yaml' => true, 'pending_export' => false];
        }

        if (isset($schemaDoc['columns'][$colKey]) && is_array($schemaDoc['columns'][$colKey])) {
            foreach (['data_type' => 'type', 'default_value' => 'default', 'calculable_sql' => 'calculable_sql', 'description' => 'description'] as $inKey => $yamlKey) {
                if (array_key_exists($inKey, $data)) {
                    $val = $data[$inKey];
                    if ($val === '' || $val === null) {
                        unset($schemaDoc['columns'][$colKey][$yamlKey]);
                    } else {
                        $schemaDoc['columns'][$colKey][$yamlKey] = (string) $val;
                    }
                }
            }
            foreach (['db_nullable' => 'nullable', 'db_unique' => 'unique', 'calculable' => 'calculable'] as $inKey => $yamlKey) {
                if (array_key_exists($inKey, $data)) {
                    $schemaDoc['columns'][$colKey][$yamlKey] = filter_var($data[$inKey], FILTER_VALIDATE_BOOLEAN);
                }
            }
            $this->yamlRepo->writeSchemaYaml($model['package_name'], $model['name'], $schemaDoc);
        }

        return ['e_data_field_id' => $eDataFieldId, 'e_model_id' => (int) $model['id'], 'saved_to_yaml' => true, 'pending_export' => false];
    }

    /**
     * Crée un champ (ex. champ calculable) dans le schéma YAML et ses directives initiales.
     *
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     * @throws BlException
     */
    public function createField(int $eModelId, array $data): array
    {
        $model = $this->yamlRepo->findModelById($eModelId);
        if (!$model) {
            throw new BlException(__('Entité YAML introuvable (:id).', ['id' => $eModelId]));
        }

        $name = trim((string) ($data['name'] ?? ''));
        if (!preg_match('/^[a-zA-Z][a-zA-Z0-9_]*$/', $name)) {
            throw new BlException(__('Le nom technique du champ doit commencer par une lettre (a-z, 0-9, _).'));
        }

        $columnName = trim((string) ($data['column_name'] ?? '')) ?: Str::snake($name);
        $schemaDoc = $model['schema'];
        $schemaDoc['columns'] = is_array($schemaDoc['columns'] ?? null) ? $schemaDoc['columns'] : [];

        if (isset($schemaDoc['columns'][$columnName])) {
            throw new BlException(__('Un champ nommé « :name » existe déjà sur cette entité.', ['name' => $columnName]));
        }

        $nextOrder = count($model['fields']) + 1;
        $dataType = trim((string) ($data['data_type'] ?? FieldTypeEnum::STRING->value));

        $colDef = [
            'reference' => "{$model['name']}_{$columnName}",
            'type' => $dataType,
            'nullable' => filter_var($data['db_nullable'] ?? true, FILTER_VALIDATE_BOOLEAN),
            'field_order' => $nextOrder,
        ];
        if (filter_var($data['db_unique'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
            $colDef['unique'] = true;
        }
        if (($data['default_value'] ?? '') !== '') {
            $colDef['default'] = (string) $data['default_value'];
        }
        if (filter_var($data['calculable'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
            $colDef['calculable'] = true;
            if (($data['calculable_sql'] ?? '') !== '') {
                $colDef['calculable_sql'] = (string) $data['calculable_sql'];
            }
        }
        if (($data['description'] ?? '') !== '') {
            $colDef['description'] = (string) $data['description'];
        }

        $schemaDoc['columns'][$columnName] = $colDef;
        $this->yamlRepo->writeSchemaYaml($model['package_name'], $model['name'], $schemaDoc);

        // Directives initiales dans gapp/entities/<Module>/<Entity>.yaml
        $entityDoc = $this->yamlRepo->readEntityYaml($model['package_name'], $model['name']);
        $entityDoc['attributes'] = is_array($entityDoc['attributes'] ?? null) ? $entityDoc['attributes'] : [];
        $attrs = ['display_order' => $nextOrder];

        $inTable = $data['table_visible'] ?? $data['displayInTable'] ?? null;
        if ($inTable !== null && filter_var($inTable, FILTER_VALIDATE_BOOLEAN)) {
            $attrs['table_visible'] = true;
        }
        $inForm = $data['in_form'] ?? $data['displayInForm'] ?? true;
        if (!filter_var($inForm, FILTER_VALIDATE_BOOLEAN)) {
            $attrs['hidden_on'] = ['create', 'edit'];
        }
        if (array_key_exists('required', $data) && filter_var($data['required'], FILTER_VALIDATE_BOOLEAN)) {
            $attrs['required'] = true;
        }

        $entityDoc['attributes'][$columnName] = $attrs;
        $this->yamlRepo->writeEntityYaml($model['package_name'], $model['name'], $entityDoc);

        foreach ($attrs as $slug => $val) {
            $def = $this->yamlRepo->findDirectiveDefinition('attribute', (string) $slug);
            $this->pendingChangesService->recordChange([
                'scope' => 'attribute',
                'package_name' => (string) $model['package_name'],
                'model_name' => (string) $model['name'],
                'target_key' => $columnName,
                'slug' => (string) $slug,
                'title_fr' => (string) ($def['title_fr'] ?? $slug),
                'is_implemented' => (bool) ($def['is_implemented'] ?? true),
                'had_old_value' => false,
                'old_value' => null,
                'has_new_value' => true,
                'new_value' => $val,
            ]);
        }

        $reloadedModel = $this->yamlRepo->findModelById($eModelId);
        $createdFieldId = 0;
        foreach (($reloadedModel['fields'] ?? []) as $f) {
            if ($f['key'] === $columnName) {
                $createdFieldId = (int) $f['id'];
                break;
            }
        }

        return [
            'e_data_field_id' => $createdFieldId,
            'e_model_id' => $eModelId,
            'saved_to_yaml' => true,
            'pending_export' => false,
            'pending_changes' => $this->pendingChangesService->getPendingSummary(),
        ];
    }

    /**
     * Réordonne tous les champs/relations d'une entité dans `gapp/entities/<Module>/<Entity>.yaml` (`display_order`).
     *
     * @throws BlException
     */
    public function reorderField(int $eDataFieldId, int $ordre): array
    {
        $field = $this->yamlRepo->findFieldById($eDataFieldId);
        if (!$field) {
            throw new BlException(__('Attribut introuvable (:id).', ['id' => $eDataFieldId]));
        }

        $model = $this->yamlRepo->findModelById((int) $field['model_id']);
        if (!$model) {
            throw new BlException(__('Entité parente introuvable.'));
        }

        $fields = $model['fields'];
        usort($fields, static function (array $a, array $b): int {
            $orderA = (int) ($a['directives']['display_order'] ?? $a['field_order'] ?? 9999);
            $orderB = (int) ($b['directives']['display_order'] ?? $b['field_order'] ?? 9999);
            return [$orderA, $a['id']] <=> [$orderB, $b['id']];
        });

        $currentIdx = null;
        foreach ($fields as $idx => $f) {
            if ((int) $f['id'] === $eDataFieldId) {
                $currentIdx = $idx;
                break;
            }
        }
        if ($currentIdx === null) {
            throw new BlException(__('Attribut introuvable dans l\'entité.'));
        }

        $moved = array_splice($fields, $currentIdx, 1)[0];
        $targetIdx = max(0, min(count($fields), $ordre - 1));
        array_splice($fields, $targetIdx, 0, [$moved]);

        $entityDoc = $this->yamlRepo->readEntityYaml($model['package_name'], $model['name']);
        $displayOrderDef = $this->yamlRepo->findDirectiveDefinition('attribute', 'display_order');
        $changedOrders = [];

        foreach ($fields as $pos => $f) {
            $sec = !empty($f['is_relation']) ? 'relations' : 'attributes';
            $scope = !empty($f['is_relation']) ? 'relation' : 'attribute';
            $key = (string) $f['key'];
            $entityDoc[$sec][$key] = is_array($entityDoc[$sec][$key] ?? null) ? $entityDoc[$sec][$key] : [];
            $hadOld = array_key_exists('display_order', $entityDoc[$sec][$key]);
            $oldOrder = $hadOld ? $entityDoc[$sec][$key]['display_order'] : null;
            $newOrder = $pos + 1;

            if (!$hadOld || (int) $oldOrder !== $newOrder) {
                $changedOrders[] = [
                    'scope' => $scope,
                    'package_name' => (string) $model['package_name'],
                    'model_name' => (string) $model['name'],
                    'target_key' => $key,
                    'slug' => 'display_order',
                    'title_fr' => (string) ($displayOrderDef['title_fr'] ?? 'Ordre global d\'affichage'),
                    'is_implemented' => (bool) ($displayOrderDef['is_implemented'] ?? true),
                    'had_old_value' => $hadOld,
                    'old_value' => $oldOrder,
                    'has_new_value' => true,
                    'new_value' => $newOrder,
                ];
            }
            $entityDoc[$sec][$key]['display_order'] = $newOrder;
        }

        $this->yamlRepo->writeEntityYaml($model['package_name'], $model['name'], $entityDoc);

        foreach ($changedOrders as $chg) {
            $this->pendingChangesService->recordChange($chg);
        }

        return [
            'e_model_id' => (int) $model['id'],
            'ordre' => $targetIdx + 1,
            'saved_to_yaml' => true,
            'pending_changes' => $this->pendingChangesService->getPendingSummary(),
        ];
    }
}
