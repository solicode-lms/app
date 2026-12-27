<?php

namespace Modules\PkgGapp\Services;

use Modules\Core\App\Exceptions\BlException;
use Modules\Core\Models\YamlRecord;
use Modules\PkgGapp\Services\Base\BaseGappEntityService;
use Modules\PkgGapp\Services\GappStudio\StudioMetadataService;
use Modules\PkgGapp\Services\GappStudio\YamlGappRepository;

/**
 * Service métier GappEntity — liste et édite les entités YAML (`gapp/schemas/` + `gapp/entities/`).
 *
 * @gapp-custom-validated: 2026-12-27 | Dépôt YAML multi-entités via YamlGappRepository (zéro table SQL)
 * @gapp-version V3
 */
class GappEntityService extends BaseGappEntityService
{
    protected function repo(): YamlGappRepository
    {
        return app(YamlGappRepository::class);
    }

    /**
     * Charge toutes les entités depuis `gapp/schemas/` + `gapp/entities/`.
     *
     * @return array<int, array<string, mixed>>
     */
    protected function loadRawItems(): array
    {
        $index = $this->repo()->getIndex();
        $rows = [];

        foreach (($index['models_by_id'] ?? []) as $m) {
            $attrCount = 0;
            foreach (($m['attributes_directives'] ?? []) as $dirs) {
                if (is_array($dirs)) {
                    $attrCount += count($dirs);
                }
            }
            $relCount = 0;
            foreach (($m['relations_directives'] ?? []) as $dirs) {
                if (is_array($dirs)) {
                    $relCount += count($dirs);
                }
            }
            $totalDirs = count($m['entity_directives'] ?? []) + $attrCount + $relCount;

            $generation = !empty($m['is_pivot_table'])
                ? 'none'
                : (trim((string) ($m['entity_directives']['generation'] ?? '')) ?: 'business_only');

            $rows[] = [
                'id' => (int) $m['id'],
                'name' => (string) $m['name'],
                'package_name' => (string) $m['package_name'],
                'table_name' => (string) $m['table_name'],
                'generation' => $generation,
                'storage_driver' => (string) ($m['storage_driver'] ?? 'sql'),
                'icon' => (string) ($m['entity_directives']['icon'] ?? ''),
                'directives_count' => $totalDirs,
                'reference' => "{$m['package_name']}.{$m['name']}",
            ];
        }

        return $rows;
    }

    /**
     * Crée une nouvelle entité YAML autonome (`gapp/schemas/` + `gapp/entities/`).
     */
    public function create(array|object $data): YamlRecord
    {
        $payload = is_object($data) ? (array) $data : $data;
        $name = trim((string) ($payload['name'] ?? ''));
        $pkg = trim((string) ($payload['package_name'] ?? ''));
        $generation = trim((string) ($payload['generation'] ?? 'full_crud'));
        $driver = strtolower(trim((string) ($payload['storage_driver'] ?? 'yaml')));
        $icon = trim((string) ($payload['icon'] ?? 'fas fa-table'));

        if (!preg_match('/^[A-Z][A-Za-z0-9]*$/', $name)) {
            throw new BlException(__('Le nom de l\'entité doit être en PascalCase (ex. Tag).'));
        }
        if (!preg_match('/^[A-Z][A-Za-z0-9]*$/', $pkg)) {
            throw new BlException(__('Le nom du package doit être en PascalCase (ex. PkgBlog).'));
        }
        if (!in_array($generation, StudioMetadataService::ALLOWED_GENERATION_MODES, true)) {
            throw new BlException(__('Mode de génération invalide (:mode).', ['mode' => $generation]));
        }
        if (!in_array($driver, ['sql', 'yaml'], true)) {
            throw new BlException(__('Driver de stockage invalide (:driver).', ['driver' => $driver]));
        }

        $tableName = trim((string) ($payload['table_name'] ?? '')) ?: strtolower(preg_replace('/(?<!^)[A-Z]/', '_$0', $name) . 's');
        $storageFile = $driver === 'yaml' ? "modules/{$pkg}/Database/data/{$tableName}.yaml" : '';

        $schemaDoc = [
            'entity' => $name,
            'module' => $pkg,
            'table' => $tableName,
            'storage_driver' => $driver,
            'is_pivot' => false,
            'columns' => [
                'id' => ['reference' => "{$name}_id", 'type' => 'Integer', 'nullable' => false, 'primary_key' => true, 'field_order' => 1],
                'nom' => ['reference' => "{$name}_nom", 'type' => 'String', 'nullable' => false, 'field_order' => 2],
                'reference' => ['reference' => "{$name}_reference", 'type' => 'String', 'nullable' => false, 'unique' => true, 'field_order' => 3],
            ],
        ];
        if ($storageFile !== '') {
            $schemaDoc['storage_file'] = $storageFile;
        }
        $this->repo()->writeSchemaYaml($pkg, $name, $schemaDoc);

        $entityDirs = [
            'generation' => $generation,
            'storage_driver' => $driver,
            'icon' => $icon,
        ];
        if ($storageFile !== '') {
            $entityDirs['storage_file'] = $storageFile;
        }
        $this->repo()->writeEntityYaml($pkg, $name, [
            'entity' => $entityDirs,
            'attributes' => [
                'nom' => ['table_visible' => true, 'sortable' => true, 'required' => true, 'col_span' => 6, 'display_order' => 1],
            ],
        ]);

        $created = $this->repo()->findModelByName($name);
        return $this->hydrateRecord([
            'id' => (int) ($created['id'] ?? 0),
            'name' => $name,
            'package_name' => $pkg,
            'table_name' => $tableName,
            'generation' => $generation,
            'storage_driver' => $driver,
            'icon' => $icon,
            'directives_count' => count($entityDirs) + 5,
            'reference' => "{$pkg}.{$name}",
        ]);
    }

    /**
     * Met à jour les directives d'entité (`generation`, `storage_driver`, `icon`) dans `gapp/entities/<Module>/<Entity>.yaml`.
     */
    public function update(int|string|object $idOrItem, array $data): YamlRecord
    {
        $id = is_object($idOrItem) && method_exists($idOrItem, 'getKey')
            ? (int) $idOrItem->getKey()
            : (int) $idOrItem;
        $model = $this->repo()->findModelById($id);
        if (!$model) {
            throw new BlException(__('Entité Gapp introuvable (:id).', ['id' => $id]));
        }

        $doc = $this->repo()->readEntityYaml($model['package_name'], $model['name']);
        $doc['entity'] = is_array($doc['entity'] ?? null) ? $doc['entity'] : [];

        if (isset($data['generation'])) {
            $mode = trim((string) $data['generation']);
            if (!in_array($mode, StudioMetadataService::ALLOWED_GENERATION_MODES, true)) {
                throw new BlException(__('Mode de génération invalide (:mode).', ['mode' => $mode]));
            }
            $doc['entity']['generation'] = $mode;
        }

        if (isset($data['storage_driver'])) {
            $driver = strtolower(trim((string) $data['storage_driver']));
            if (!in_array($driver, ['sql', 'yaml'], true)) {
                throw new BlException(__('Driver de stockage invalide (:driver).', ['driver' => $driver]));
            }
            $doc['entity']['storage_driver'] = $driver;
        }

        if (array_key_exists('icon', $data)) {
            $icon = trim((string) ($data['icon'] ?? ''));
            if ($icon === '') {
                unset($doc['entity']['icon']);
            } else {
                $doc['entity']['icon'] = $icon;
            }
        }

        $this->repo()->writeEntityYaml($model['package_name'], $model['name'], $doc);

        return $this->find($id) ?? $this->hydrateRecord($model);
    }

    /**
     * Supprime une entité YAML autonome (protège les entités SQL gérées par MySQL).
     */
    public function destroy(int|string $id): bool
    {
        $model = $this->repo()->findModelById((int) $id);
        if (!$model) {
            return false;
        }

        if (($model['storage_driver'] ?? 'sql') !== 'yaml') {
            throw new BlException(__("Impossible de supprimer une entité SQL depuis ce CRUD (supprimez d'abord sa table MySQL puis lancez `gapp sync`)."));
        }

        @unlink($model['schema_path']);
        @unlink($model['entity_path']);
        $this->repo()->clearCache();

        return true;
    }

    /**
     * Filtres dynamiques (Package, Génération, Stockage).
     */
    public function initFieldsFilterable(): void
    {
        $index = $this->repo()->getIndex();
        $pkgOptions = [];
        foreach (($index['packages'] ?? []) as $pkg) {
            $pkgOptions[] = ['id' => (string) $pkg['name'], 'label' => (string) $pkg['name']];
        }

        $this->fieldsFilterable = [
            [
                'label' => ucfirst(__('PkgGapp::gappEntity.package_name')),
                'field' => 'package_name',
                'type' => 'String',
                'placeholder' => __('Tous les packages'),
                'options' => $pkgOptions,
            ],
            [
                'label' => ucfirst(__('PkgGapp::gappEntity.generation')),
                'field' => 'generation',
                'type' => 'String',
                'placeholder' => __('Tous les modes'),
                'options' => [
                    ['id' => 'full_crud', 'label' => 'full_crud'],
                    ['id' => 'embedded_crud', 'label' => 'embedded_crud'],
                    ['id' => 'business_only', 'label' => 'business_only'],
                    ['id' => 'none', 'label' => 'none'],
                ],
            ],
            [
                'label' => ucfirst(__('PkgGapp::gappEntity.storage_driver')),
                'field' => 'storage_driver',
                'type' => 'String',
                'placeholder' => __('Tous les stockages'),
                'options' => [
                    ['id' => 'sql', 'label' => 'SQL (MySQL)'],
                    ['id' => 'yaml', 'label' => 'YAML (Fichier)'],
                ],
            ],
        ];
    }
}
