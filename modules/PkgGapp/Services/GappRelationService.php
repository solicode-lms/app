<?php

namespace Modules\PkgGapp\Services;

use Modules\Core\App\Exceptions\BlException;
use Modules\Core\Models\YamlRecord;
use Modules\PkgGapp\Services\Base\BaseGappRelationService;
use Modules\PkgGapp\Services\GappStudio\StudioMetadataService;
use Modules\PkgGapp\Services\GappStudio\YamlGappRepository;

/**
 * Service métier GappRelation — expose les relations YAML (`gapp/schemas/<Pkg>/<Entity>.schema.yaml`) et édite la directive `display`.
 *
 * @gapp-custom-validated: 2026-12-28 | Lecture relations YAML via YamlGappRepository + mise à jour `display` via StudioMetadataService
 * @gapp-version V3
 */
class GappRelationService extends BaseGappRelationService
{
    public const DISPLAY_MODES = ['searchable_select', 'tags', 'repeater_table', 'relation_manager_tab'];

    protected array $inlineFieldOptions = [
        'display' => [
            ['value' => '', 'label' => '— (Défaut)'],
            ['value' => 'searchable_select', 'label' => 'searchable_select'],
            ['value' => 'tags', 'label' => 'tags'],
            ['value' => 'repeater_table', 'label' => 'repeater_table'],
            ['value' => 'relation_manager_tab', 'label' => 'relation_manager_tab'],
        ],
    ];

    protected function repo(): YamlGappRepository
    {
        return app(YamlGappRepository::class);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected function loadRawItems(): array
    {
        return $this->repo()->listAllRelations();
    }

    /**
     * Crée une relation uniquement sur une entité `storage_driver: yaml`.
     */
    public function create(array|object $data): YamlRecord
    {
        $payload = is_object($data) ? (array) $data : $data;
        $entityId = (int) ($payload['gapp_entity_id'] ?? 0);
        $model = $entityId > 0 ? $this->repo()->findModelById($entityId) : null;
        if (!$model) {
            throw new BlException(__('Entité parente introuvable.'));
        }
        if (($model['storage_driver'] ?? 'sql') !== 'yaml') {
            throw new BlException(__("Les relations d'une entité SQL sont introspectées par `gapp sync` depuis MySQL."));
        }

        $key = trim((string) ($payload['key'] ?? ''));
        $type = trim((string) ($payload['type'] ?? 'ManyToOne'));
        $target = trim((string) ($payload['target'] ?? ''));
        if (!preg_match('/^[a-z][a-z0-9_]*$/', $key) || $target === '') {
            throw new BlException(__('Clé de relation (snake_case) et entité cible obligatoires.'));
        }

        $schemaDoc = $model['schema'];
        $schemaDoc['relations'] = is_array($schemaDoc['relations'] ?? null) ? $schemaDoc['relations'] : [];
        $schemaDoc['relations'][$key] = array_filter([
            'reference' => "{$model['table_name']}_{$key}",
            'field_reference' => "{$model['name']}_{$key}",
            'field_name' => $type === 'HasMany' ? $target : (string) ($payload['column_name'] ?: $key),
            'type' => $type,
            'target' => $target,
            'column_name' => (string) ($payload['column_name'] ?? ''),
            'through' => (string) ($payload['through'] ?? ''),
        ], static fn ($v) => $v !== '');
        $this->repo()->writeSchemaYaml($model['package_name'], $model['name'], $schemaDoc);

        $display = trim((string) ($payload['display'] ?? ''));
        if ($display !== '') {
            $this->saveDisplayDirective($model, $key, $display);
        }

        return $this->all()
            ->first(static fn (YamlRecord $r) => (int) $r['gapp_entity_id'] === $entityId && $r['key'] === $key)
            ?? $this->hydrateRecord($payload);
    }

    /**
     * Met à jour la directive `display` d'une relation dans `gapp/entities/<Pkg>/<Entity>.yaml`.
     */
    public function update(int|string|object $idOrItem, array $data): YamlRecord
    {
        $id = is_object($idOrItem) && method_exists($idOrItem, 'getKey')
            ? (int) $idOrItem->getKey()
            : (int) $idOrItem;
        $existing = $this->find($id);
        if (!$existing) {
            throw new BlException(__('Relation Gapp introuvable (:id).', ['id' => $id]));
        }

        $model = $this->repo()->findModelById((int) $existing['gapp_entity_id']);
        if (!$model) {
            throw new BlException(__('Entité parente introuvable.'));
        }

        if (array_key_exists('display', $data)) {
            $display = trim((string) ($data['display'] ?? ''));
            $this->saveDisplayDirective($model, (string) $existing['key'], $display);
        }

        return $this->find($id) ?? $existing;
    }

    /**
     * Supprime une relation uniquement si l'entité est `storage_driver: yaml`.
     */
    public function destroy(int|string $id): bool
    {
        $existing = $this->find($id);
        if (!$existing) {
            return false;
        }
        $model = $this->repo()->findModelById((int) $existing['gapp_entity_id']);
        if (!$model || ($model['storage_driver'] ?? 'sql') !== 'yaml') {
            throw new BlException(__("Impossible de supprimer une relation SQL depuis ce CRUD."));
        }

        $relKey = (string) $existing['key'];
        $schemaDoc = $model['schema'];
        unset($schemaDoc['relations'][$relKey]);
        $this->repo()->writeSchemaYaml($model['package_name'], $model['name'], $schemaDoc);

        $entityDoc = $this->repo()->readEntityYaml($model['package_name'], $model['name']);
        if (isset($entityDoc['relations'][$relKey])) {
            unset($entityDoc['relations'][$relKey]);
            $this->repo()->writeEntityYaml($model['package_name'], $model['name'], $entityDoc);
        }

        return true;
    }

    /**
     * @param array<string, mixed> $model
     */
    protected function saveDisplayDirective(array $model, string $relKey, string $display): void
    {
        if ($display === '') {
            $doc = $this->repo()->readEntityYaml($model['package_name'], $model['name']);
            if (isset($doc['relations'][$relKey]['display'])) {
                unset($doc['relations'][$relKey]['display']);
                $this->repo()->writeEntityYaml($model['package_name'], $model['name'], $doc);
            }
            return;
        }

        if (!in_array($display, self::DISPLAY_MODES, true)) {
            throw new BlException(__('Mode display invalide (:val).', ['val' => $display]));
        }

        app(StudioMetadataService::class)->toggleQuickMetadata([
            'scope' => 'relation',
            'e_model_id' => (int) $model['id'],
            'relation_key' => $relKey,
            'slug' => 'display',
            'value' => $display,
        ]);
    }

    public function initFieldsFilterable(): void
    {
        parent::initFieldsFilterable();

        foreach ($this->fieldsFilterable as &$f) {
            if (($f['field'] ?? '') === 'type') {
                $f['placeholder'] = __('Tous les types');
                $f['options'] = [
                    ['id' => 'ManyToOne', 'label' => 'ManyToOne'],
                    ['id' => 'HasMany', 'label' => 'HasMany'],
                    ['id' => 'ManyToMany', 'label' => 'ManyToMany'],
                    ['id' => 'OneToOne', 'label' => 'OneToOne'],
                    ['id' => 'Polymorphic', 'label' => 'Polymorphic'],
                ];
            }
            if (($f['field'] ?? '') === 'display') {
                $f['placeholder'] = __('Tous les modes display');
                $f['options'] = array_map(
                    static fn (string $m): array => ['id' => $m, 'label' => $m],
                    self::DISPLAY_MODES
                );
            }
        }
        unset($f);
    }
}
