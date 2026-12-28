<?php

namespace Modules\PkgGapp\Services;

use Modules\Core\App\Exceptions\BlException;
use Modules\Core\Models\YamlRecord;
use Modules\PkgGapp\App\Enums\FieldTypeEnum;
use Modules\PkgGapp\Services\Base\BaseGappAttributeService;
use Modules\PkgGapp\Services\GappStudio\StudioMetadataService;
use Modules\PkgGapp\Services\GappStudio\StudioSchemaService;
use Modules\PkgGapp\Services\GappStudio\YamlGappRepository;

/**
 * Service métier GappAttribute — gère les colonnes YAML (`gapp/schemas/<Pkg>/<Entity>.schema.yaml`) et les 5 flags rapides.
 *
 * @gapp-custom-validated: 2026-12-28 | Délégation YAML-First vers YamlGappRepository, StudioSchemaService & StudioMetadataService
 * @gapp-version V3
 */
class GappAttributeService extends BaseGappAttributeService
{
    private const QUICK_FLAGS = ['table_visible', 'in_form', 'sortable', 'filterable', 'required'];

    protected function repo(): YamlGappRepository
    {
        return app(YamlGappRepository::class);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected function loadRawItems(): array
    {
        $index = $this->repo()->getIndex();
        $rows = [];

        foreach (($index['models_by_id'] ?? []) as $model) {
            foreach (($model['fields'] ?? []) as $f) {
                if (!empty($f['is_relation'])) {
                    continue;
                }
                $dirs = is_array($f['directives'] ?? null) ? $f['directives'] : [];
                $hiddenOn = is_array($dirs['hidden_on'] ?? null) ? $dirs['hidden_on'] : [];
                $inForm = !in_array('create', $hiddenOn, true) || !in_array('edit', $hiddenOn, true);
                $ordre = isset($dirs['display_order']) ? (int) $dirs['display_order'] : (int) ($f['field_order'] ?? 0);

                $rows[] = [
                    'id' => (int) $f['id'],
                    'gapp_entity_id' => (int) $model['id'],
                    'gappEntity_name' => (string) $model['name'],
                    'ordre' => $ordre,
                    'name' => (string) $f['name'],
                    'data_type' => (string) ($f['data_type'] ?? 'String'),
                    'table_visible' => (bool) ($dirs['table_visible'] ?? false),
                    'in_form' => $inForm,
                    'sortable' => (bool) ($dirs['sortable'] ?? false),
                    'filterable' => (bool) ($dirs['filterable'] ?? false),
                    'required' => (bool) ($dirs['required'] ?? false),
                    'db_nullable' => (bool) ($f['db_nullable'] ?? true),
                    'calculable' => (bool) ($f['calculable'] ?? false),
                    'calculable_sql' => (string) ($f['calculable_sql'] ?? ''),
                    'description' => (string) ($f['description'] ?? ''),
                    'directives_count' => count($dirs),
                    'reference' => (string) ($f['reference'] ?? "{$model['name']}_{$f['name']}"),
                ];
            }
        }

        return $rows;
    }

    /**
     * Crée un champ (calculable ou colonne YAML autonome) via `StudioSchemaService`.
     */
    public function create(array|object $data): YamlRecord
    {
        $payload = is_object($data) ? (array) $data : $data;
        $entityId = (int) ($payload['gapp_entity_id'] ?? 0);
        if ($entityId <= 0) {
            throw new BlException(__('Sélectionnez une entité cible.'));
        }

        $schemaSvc = app(StudioSchemaService::class);
        $metaSvc = app(StudioMetadataService::class);
        $res = $schemaSvc->createField($entityId, [
            'name' => (string) ($payload['name'] ?? ''),
            'data_type' => (string) ($payload['data_type'] ?? FieldTypeEnum::STRING->value),
            'db_nullable' => $payload['db_nullable'] ?? true,
            'calculable' => $payload['calculable'] ?? false,
            'calculable_sql' => (string) ($payload['calculable_sql'] ?? ''),
            'description' => (string) ($payload['description'] ?? ''),
        ]);

        $newId = (int) ($res['e_data_field_id'] ?? 0);
        if ($newId > 0) {
            foreach (self::QUICK_FLAGS as $flag) {
                if (array_key_exists($flag, $payload)) {
                    $metaSvc->toggleQuickMetadata([
                        'scope' => 'attribute',
                        'e_data_field_id' => $newId,
                        'slug' => $flag,
                        'value' => filter_var($payload[$flag], FILTER_VALIDATE_BOOLEAN),
                    ]);
                }
            }
        }

        return $this->find($newId) ?? $this->hydrateRecord(array_merge($payload, ['id' => $newId]));
    }

    /**
     * Met à jour les propriétés d'attribut, son ordre (`ordre`) et/ou les 5 flags rapides.
     */
    public function update(int|string|object $idOrItem, array $data): YamlRecord
    {
        $id = is_object($idOrItem) && method_exists($idOrItem, 'getKey')
            ? (int) $idOrItem->getKey()
            : (int) $idOrItem;
        $field = $this->repo()->findFieldById($id);
        if (!$field || !empty($field['is_relation'])) {
            throw new BlException(__('Attribut Gapp introuvable (:id).', ['id' => $id]));
        }

        $schemaSvc = app(StudioSchemaService::class);
        $metaSvc = app(StudioMetadataService::class);

        $schemaPatch = array_intersect_key($data, array_flip([
            'data_type',
            'db_nullable',
            'calculable',
            'calculable_sql',
            'description',
        ]));
        if ($schemaPatch !== []) {
            $schemaSvc->saveFieldAttributes($id, $schemaPatch);
        }

        if (isset($data['ordre']) && is_numeric($data['ordre'])) {
            $schemaSvc->reorderField($id, (int) $data['ordre']);
        }

        foreach (self::QUICK_FLAGS as $flag) {
            if (array_key_exists($flag, $data)) {
                $metaSvc->toggleQuickMetadata([
                    'scope' => 'attribute',
                    'e_data_field_id' => $id,
                    'slug' => $flag,
                    'value' => filter_var($data[$flag], FILTER_VALIDATE_BOOLEAN),
                ]);
            }
        }

        return $this->find($id) ?? $this->hydrateRecord($field);
    }

    /**
     * Supprime une colonne uniquement si elle est calculable ou portée par une entité `storage_driver: yaml`.
     */
    public function destroy(int|string $id): bool
    {
        $field = $this->repo()->findFieldById((int) $id);
        if (!$field || !empty($field['is_relation'])) {
            return false;
        }
        $model = $this->repo()->findModelById((int) $field['model_id']);
        if (!$model) {
            return false;
        }

        $isYamlEntity = ($model['storage_driver'] ?? 'sql') === 'yaml';
        $isCalculable = !empty($field['calculable']);
        if (!$isYamlEntity && !$isCalculable) {
            throw new BlException(__("Impossible de supprimer une colonne SQL physique depuis ce CRUD (seuls les champs calculables ou YAML sont supprimables)."));
        }

        $colKey = (string) $field['key'];
        if ($colKey === 'id') {
            throw new BlException(__("Impossible de supprimer la clé primaire id."));
        }

        $schemaDoc = $model['schema'];
        unset($schemaDoc['columns'][$colKey]);
        $this->repo()->writeSchemaYaml($model['package_name'], $model['name'], $schemaDoc);

        $entityDoc = $this->repo()->readEntityYaml($model['package_name'], $model['name']);
        if (isset($entityDoc['attributes'][$colKey])) {
            unset($entityDoc['attributes'][$colKey]);
            $this->repo()->writeEntityYaml($model['package_name'], $model['name'], $entityDoc);
        }

        return true;
    }

    protected function getInlineSelectOptions(string $field, mixed $entity): array
    {
        if ($field === 'data_type') {
            return array_map(
                static fn (string $t): array => ['value' => $t, 'label' => $t],
                FieldTypeEnum::values()
            );
        }

        return parent::getInlineSelectOptions($field, $entity);
    }

    public function initFieldsFilterable(): void
    {
        parent::initFieldsFilterable();

        $typeOptions = array_map(
            static fn (string $t): array => ['id' => $t, 'label' => $t],
            FieldTypeEnum::values()
        );
        foreach ($this->fieldsFilterable as &$f) {
            if (($f['field'] ?? '') === 'data_type') {
                $f['options'] = $typeOptions;
                $f['placeholder'] = __('Tous les types');
            }
        }
        unset($f);
    }
}
