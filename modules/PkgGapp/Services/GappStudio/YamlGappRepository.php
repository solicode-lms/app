<?php

namespace Modules\PkgGapp\Services\GappStudio;

use Illuminate\Support\Collection;
use Modules\Core\App\Exceptions\BlException;
use Modules\PkgGapp\Models\EDataField;
use Modules\PkgGapp\Models\EModel;
use Modules\PkgGapp\Models\EPackage;
use Symfony\Component\Yaml\Yaml;

/**
 * Dépôt YAML-First SSOT (`gapp/`) pour Gapp Studio (100 % symfony/yaml, zéro requête BDD Gapp).
 *
 * Structure lue/écrite :
 * - `gapp/catalogue-directives.yaml` (lecture)
 * - `gapp/project.yaml` (lecture / écriture directives globales `project.global`)
 * - `gapp/schemas/<Module>/<Entity>.schema.yaml` (lecture ; création champ calculable uniquement)
 * - `gapp/entities/<Module>/<Entity>.yaml` (lecture / écriture directe des directives appliquées)
 */
class YamlGappRepository
{
    private string $gappDir;

    /** @var array<string, mixed>|null */
    private ?array $catalogCache = null;

    /** @var array<string, mixed>|null */
    private ?array $indexCache = null;

    /** Alias legacy -> slug canonique snake_case */
    public const LEGACY_SLUG_ALIASES = [
        'generationMode' => ['scope' => 'entity', 'slug' => 'generation'],
        'creationOrder' => ['scope' => 'entity', 'slug' => 'creation_order'],
        'iconModel' => ['scope' => 'entity', 'slug' => 'icon'],
        'displayInSideBar' => ['scope' => 'entity', 'slug' => 'hidden_in_menu', 'invert' => true],
        'editOnFullScreen' => ['scope' => 'entity', 'slug' => 'form_mode'],
        'afterCreateAction' => ['scope' => 'entity', 'slug' => 'save_and_create_another'],
        'viewFormGroups' => ['scope' => 'entity', 'slug' => 'sections'],
        'viewFormSections' => ['scope' => 'entity', 'slug' => 'tabs'],
        'viewTableGroups' => ['scope' => 'entity', 'slug' => 'table_column_groups'],
        'viewShowGroups' => ['scope' => 'entity', 'slug' => 'show_sections'],
        'viewShowSections' => ['scope' => 'entity', 'slug' => 'show_tabs'],
        'ownedByUser' => ['scope' => 'entity', 'slug' => 'data_scope'],
        'systemContextScope' => ['scope' => 'entity', 'slug' => 'system_context_scope'],
        'displayInTable' => ['scope' => 'attribute', 'slug' => 'table_visible'],
        'displayInForm' => ['scope' => 'attribute', 'slug' => 'in_form'],
        'inputMdWidth' => ['scope' => 'attribute', 'slug' => 'col_span'],
        'displayOrder' => ['scope' => 'attribute', 'slug' => 'display_order'],
        'defaultValue' => ['scope' => 'attribute', 'slug' => 'default_value'],
        'editableByRoles' => ['scope' => 'attribute', 'slug' => 'editable_for'],
        'computedTargets' => ['scope' => 'attribute', 'slug' => 'computed'],
        'viewTableCustomView' => ['scope' => 'attribute', 'slug' => 'override_view'],
        'viewFormFieldGroup' => ['scope' => 'attribute', 'slug' => 'section'],
        'viewFormFieldSection' => ['scope' => 'attribute', 'slug' => 'tab'],
        'viewFormFieldOrder' => ['scope' => 'attribute', 'slug' => 'order'],
        'viewTableFieldGroup' => ['scope' => 'attribute', 'slug' => 'table_column_group'],
        'viewTableFieldOrder' => ['scope' => 'attribute', 'slug' => 'table_column_order'],
        'viewShowFieldGroup' => ['scope' => 'attribute', 'slug' => 'show_section'],
        'viewShowFieldSection' => ['scope' => 'attribute', 'slug' => 'show_tab'],
        'viewShowFieldOrder' => ['scope' => 'attribute', 'slug' => 'show_order'],
        'persistInLocalStorageOnCreate' => ['scope' => 'attribute', 'slug' => 'persist_on_create'],
        'sortByPath' => ['scope' => 'attribute', 'slug' => 'sort_by_path'],
        'toString' => ['scope' => 'attribute', 'slug' => 'in_record_title'],
        'editHasMany' => ['scope' => 'relation', 'slug' => 'display'],
        'relationFilter' => ['scope' => 'relation', 'slug' => 'relation_filter'],
        'selectOne' => ['scope' => 'relation', 'slug' => 'select_one'],
    ];

    public function __construct(?string $gappDir = null)
    {
        $this->gappDir = rtrim($gappDir ?? base_path('gapp'), "\\/");
    }

    public function setBasePath(string $gappDir): void
    {
        $this->gappDir = rtrim($gappDir, "\\/");
        $this->clearCache();
    }

    public function getBasePath(): string
    {
        return $this->gappDir;
    }

    public function clearCache(): void
    {
        $this->catalogCache = null;
        $this->indexCache = null;
    }

    public function hasYamlStore(): bool
    {
        return is_file($this->gappDir . DIRECTORY_SEPARATOR . 'catalogue-directives.yaml')
            && is_dir($this->gappDir . DIRECTORY_SEPARATOR . 'schemas');
    }

    /**
     * @return array<string, mixed>
     */
    public function getCatalog(): array
    {
        if ($this->catalogCache !== null) {
            return $this->catalogCache;
        }

        $path = $this->gappDir . DIRECTORY_SEPARATOR . 'catalogue-directives.yaml';
        if (!is_file($path)) {
            return $this->catalogCache = ['version' => '1.0', 'scopes' => [], 'categories' => [], 'directives' => []];
        }

        $parsed = Yaml::parseFile($path);
        if (!is_array($parsed)) {
            return $this->catalogCache = ['version' => '1.0', 'scopes' => [], 'categories' => [], 'directives' => []];
        }

        $directives = [];
        $byId = [];
        $byScopeSlug = [];
        foreach (array_values($parsed['directives'] ?? []) as $idx => $entry) {
            if (!is_array($entry) || empty($entry['slug'])) {
                continue;
            }
            $numId = $idx + 1;
            $scope = (string) ($entry['scope'] ?? 'attribute');
            $slug = (string) $entry['slug'];
            $item = [
                'id' => $numId,
                'key' => "{$scope}.{$slug}",
                'slug' => $slug,
                'reference' => $slug,
                'name' => $slug,
                'scope' => $scope,
                'category' => (string) ($entry['category'] ?? ''),
                'title_fr' => (string) ($entry['title_fr'] ?? $slug),
                'type' => ucfirst(strtolower((string) ($entry['type'] ?? 'String'))),
                'is_implemented' => (bool) ($entry['is_implemented'] ?? false),
                'description' => (string) ($entry['description'] ?? ''),
                'default_value' => $entry['default_value'] ?? null,
                'example_value' => $entry['example_value'] ?? null,
                'legacy_keys' => is_array($entry['legacy_keys'] ?? null) ? $entry['legacy_keys'] : [],
            ];
            $directives[] = $item;
            $byId[$numId] = $item;
            $byScopeSlug["{$scope}.{$slug}"] = $item;
        }

        return $this->catalogCache = [
            'version' => (string) ($parsed['version'] ?? '1.0'),
            'scopes' => $parsed['scopes'] ?? [],
            'categories' => $parsed['categories'] ?? [],
            'directives' => $directives,
            'by_id' => $byId,
            'by_scope_slug' => $byScopeSlug,
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findDirectiveDefinition(string $scope, string $slug): ?array
    {
        $catalog = $this->getCatalog();
        $normalizedScope = $this->normalizeScope($scope);
        return $catalog['by_scope_slug']["{$normalizedScope}.{$slug}"] ?? null;
    }

    public function normalizeScope(string $scope): string
    {
        return match (strtolower(trim($scope))) {
            'model', 'entity' => 'entity',
            'field', 'attribute' => 'attribute',
            'relation', 'relations' => 'relation',
            'project', 'global' => 'project',
            default => strtolower(trim($scope)),
        };
    }

    /**
     * @return array<string, mixed>
     */
    public function getProject(): array
    {
        $path = $this->gappDir . DIRECTORY_SEPARATOR . 'project.yaml';
        if (!is_file($path)) {
            return ['directives' => [], 'modules' => []];
        }
        $parsed = Yaml::parseFile($path);
        return is_array($parsed) ? $parsed : ['directives' => [], 'modules' => []];
    }

    /**
     * @param array<string, mixed> $projectData
     */
    public function writeProject(array $projectData): void
    {
        $path = $this->gappDir . DIRECTORY_SEPARATOR . 'project.yaml';
        $this->writeYamlFile(
            $path,
            $projectData,
            '# Directives globales du projet (Niveau 0) et déclaration des modules/tables'
        );
        $this->clearCache();
    }

    /**
     * Index complet en mémoire des packages, modèles, champs et relations depuis `gapp/schemas/` + `gapp/entities/`.
     *
     * @return array<string, mixed>
     */
    public function getIndex(): array
    {
        if ($this->indexCache !== null) {
            return $this->indexCache;
        }

        $schemasRoot = $this->gappDir . DIRECTORY_SEPARATOR . 'schemas';
        $packages = [];
        $modelsById = [];
        $modelsByName = [];
        $fieldsById = [];

        if (!is_dir($schemasRoot)) {
            return $this->indexCache = [
                'packages' => [],
                'models_by_id' => [],
                'models_by_name' => [],
                'fields_by_id' => [],
            ];
        }

        $moduleDirs = [];
        foreach (scandir($schemasRoot) ?: [] as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }
            $full = $schemasRoot . DIRECTORY_SEPARATOR . $entry;
            if (is_dir($full)) {
                $moduleDirs[] = $entry;
            }
        }
        sort($moduleDirs, SORT_STRING);

        $pkgId = 1;
        $modelId = 1;

        foreach ($moduleDirs as $modName) {
            $modSchemasDir = $schemasRoot . DIRECTORY_SEPARATOR . $modName;
            $schemaFiles = [];
            foreach (scandir($modSchemasDir) ?: [] as $file) {
                if (str_ends_with($file, '.schema.yaml')) {
                    $schemaFiles[] = $file;
                }
            }
            sort($schemaFiles, SORT_STRING);

            $pkgModels = [];
            foreach ($schemaFiles as $schemaFile) {
                $schemaPath = $modSchemasDir . DIRECTORY_SEPARATOR . $schemaFile;
                $schemaDoc = Yaml::parseFile($schemaPath);
                if (!is_array($schemaDoc) || empty($schemaDoc['entity'])) {
                    continue;
                }

                $entityName = (string) $schemaDoc['entity'];
                $entityPath = $this->getEntityYamlPath($modName, $entityName);
                $entityDoc = is_file($entityPath) ? (Yaml::parseFile($entityPath) ?: []) : [];
                if (!is_array($entityDoc)) {
                    $entityDoc = [];
                }

                $curModelId = $modelId++;
                $fields = [];
                $fieldSeq = 1;

                // 1. Colonnes physiques
                foreach (($schemaDoc['columns'] ?? []) as $colKey => $colDef) {
                    if (!is_array($colDef)) {
                        continue;
                    }
                    $fId = ($curModelId * 1000) + $fieldSeq++;
                    $colDirectives = is_array($entityDoc['attributes'][$colKey] ?? null) ? $entityDoc['attributes'][$colKey] : [];
                    $fieldEntry = [
                        'id' => $fId,
                        'model_id' => $curModelId,
                        'module' => $modName,
                        'entity' => $entityName,
                        'key' => (string) $colKey,
                        'is_relation' => false,
                        'reference' => (string) ($colDef['reference'] ?? "{$entityName}_{$colKey}"),
                        'name' => (string) $colKey,
                        'column_name' => (string) $colKey,
                        'data_type' => (string) ($colDef['type'] ?? 'String'),
                        'default_value' => $colDef['default'] ?? null,
                        'db_primaryKey' => (bool) ($colDef['primary_key'] ?? false),
                        'db_nullable' => (bool) ($colDef['nullable'] ?? true),
                        'db_unique' => (bool) ($colDef['unique'] ?? false),
                        'calculable' => (bool) ($colDef['calculable'] ?? false),
                        'calculable_sql' => (string) ($colDef['calculable_sql'] ?? ''),
                        'description' => (string) ($colDef['description'] ?? ''),
                        'field_order' => (int) ($colDef['field_order'] ?? $fieldSeq),
                        'relation' => $colDef['relation'] ?? null,
                        'directives' => $colDirectives,
                    ];
                    $fields[] = $fieldEntry;
                    $fieldsById[$fId] = $fieldEntry;
                }

                // 2. Relations virtuelles (ManyToMany, HasMany, HasManyPolymorphic, Polymorphic)
                foreach (($schemaDoc['relations'] ?? []) as $relKey => $relDef) {
                    if (!is_array($relDef)) {
                        continue;
                    }
                    $relType = (string) ($relDef['type'] ?? '');
                    if (!in_array($relType, ['ManyToMany', 'HasMany', 'HasManyPolymorphic', 'Polymorphic'], true)) {
                        continue;
                    }
                    $fId = ($curModelId * 1000) + $fieldSeq++;
                    $relDirectives = is_array($entityDoc['relations'][$relKey] ?? null) ? $entityDoc['relations'][$relKey] : [];
                    $fieldEntry = [
                        'id' => $fId,
                        'model_id' => $curModelId,
                        'module' => $modName,
                        'entity' => $entityName,
                        'key' => (string) $relKey,
                        'is_relation' => true,
                        'reference' => (string) ($relDef['field_reference'] ?? $relDef['reference'] ?? "{$entityName}_{$relKey}"),
                        'name' => (string) ($relDef['field_name'] ?? $relDef['target'] ?? $relKey),
                        'column_name' => (string) ($relDef['column_name'] ?? ''),
                        'data_type' => $relType,
                        'default_value' => null,
                        'db_primaryKey' => false,
                        'db_nullable' => true,
                        'db_unique' => false,
                        'calculable' => false,
                        'calculable_sql' => '',
                        'description' => "Relation {$relType} vers " . ($relDef['target'] ?? $relKey),
                        'field_order' => (int) ($relDef['field_order'] ?? $fieldSeq),
                        'relation' => (string) $relKey,
                        'target' => (string) ($relDef['target'] ?? ''),
                        'directives' => $relDirectives,
                    ];
                    $fields[] = $fieldEntry;
                    $fieldsById[$fId] = $fieldEntry;
                }

                $modelEntry = [
                    'id' => $curModelId,
                    'package_id' => $pkgId,
                    'package_name' => $modName,
                    'name' => $entityName,
                    'table_name' => (string) ($schemaDoc['table'] ?? ''),
                    'reference' => (string) ($schemaDoc['table'] ?? $entityName),
                    'is_pivot_table' => (bool) ($schemaDoc['is_pivot'] ?? false),
                    'schema_path' => $schemaPath,
                    'entity_path' => $entityPath,
                    'schema' => $schemaDoc,
                    'entity_doc' => $entityDoc,
                    'entity_directives' => is_array($entityDoc['entity'] ?? null) ? $entityDoc['entity'] : [],
                    'attributes_directives' => is_array($entityDoc['attributes'] ?? null) ? $entityDoc['attributes'] : [],
                    'relations_directives' => is_array($entityDoc['relations'] ?? null) ? $entityDoc['relations'] : [],
                    'fields' => $fields,
                ];

                $pkgModels[] = $modelEntry;
                $modelsById[$curModelId] = $modelEntry;
                $modelsByName[$entityName] = $modelEntry;
            }

            $packages[] = [
                'id' => $pkgId,
                'name' => $modName,
                'reference' => $modName,
                'models' => $pkgModels,
            ];
            $pkgId++;
        }

        return $this->indexCache = [
            'packages' => $packages,
            'models_by_id' => $modelsById,
            'models_by_name' => $modelsByName,
            'fields_by_id' => $fieldsById,
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findModelById(int $id): ?array
    {
        return $this->getIndex()['models_by_id'][$id] ?? null;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findModelByName(string $name): ?array
    {
        return $this->getIndex()['models_by_name'][$name] ?? null;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findFieldById(int $id): ?array
    {
        return $this->getIndex()['fields_by_id'][$id] ?? null;
    }

    public function getSchemaYamlPath(string $module, string $entity): string
    {
        return $this->gappDir . DIRECTORY_SEPARATOR . 'schemas' . DIRECTORY_SEPARATOR . $module . DIRECTORY_SEPARATOR . "{$entity}.schema.yaml";
    }

    public function getEntityYamlPath(string $module, string $entity): string
    {
        return $this->gappDir . DIRECTORY_SEPARATOR . 'entities' . DIRECTORY_SEPARATOR . $module . DIRECTORY_SEPARATOR . "{$entity}.yaml";
    }

    /**
     * Lit le fichier `gapp/entities/<Module>/<Entity>.yaml`.
     *
     * @return array<string, mixed>
     */
    public function readEntityYaml(string $module, string $entity): array
    {
        $path = $this->getEntityYamlPath($module, $entity);
        if (!is_file($path)) {
            return ['entity' => []];
        }
        $parsed = Yaml::parseFile($path);
        return is_array($parsed) ? $parsed : ['entity' => []];
    }

    /**
     * Écrit le fichier `gapp/entities/<Module>/<Entity>.yaml` (zéro écriture dans `gapp/schemas/`).
     *
     * @param array<string, mixed> $doc
     */
    public function writeEntityYaml(string $module, string $entity, array $doc): void
    {
        $clean = [];
        $clean['entity'] = is_array($doc['entity'] ?? null) ? $doc['entity'] : [];
        if (!empty($doc['attributes']) && is_array($doc['attributes'])) {
            $attrs = array_filter($doc['attributes'], static fn ($v): bool => is_array($v) && $v !== []);
            if ($attrs !== []) {
                $clean['attributes'] = $attrs;
            }
        }
        if (!empty($doc['relations']) && is_array($doc['relations'])) {
            $rels = array_filter($doc['relations'], static fn ($v): bool => is_array($v) && $v !== []);
            if ($rels !== []) {
                $clean['relations'] = $rels;
            }
        }

        $this->writeYamlFile(
            $this->getEntityYamlPath($module, $entity),
            $clean,
            '# Directives appliquées (humain / Gapp Studio / IA) — jamais écrasé par `gapp sync`'
        );
        $this->clearCache();
    }

    /**
     * Met à jour un fichier `.schema.yaml` (uniquement pour métadonnées structurelles explicites / champ calculable).
     *
     * @param array<string, mixed> $schemaDoc
     */
    public function writeSchemaYaml(string $module, string $entity, array $schemaDoc): void
    {
        $this->writeYamlFile(
            $this->getSchemaYamlPath($module, $entity),
            $schemaDoc,
            '# Fichier généré automatiquement par `gapp sync` depuis MySQL — ne pas éditer à la main'
        );
        $this->clearCache();
    }

    /**
     * Crée un objet EModel non persisté pour l'analyse disque `CrudCustomizationAnalyzerService` (zéro SQL).
     *
     * @param array<string, mixed> $modelEntry
     */
    public function toVirtualEModel(array $modelEntry): EModel
    {
        $pkg = new EPackage();
        $pkg->id = (int) $modelEntry['package_id'];
        $pkg->name = (string) $modelEntry['package_name'];
        $pkg->reference = (string) $modelEntry['package_name'];

        $model = new EModel();
        $model->id = (int) $modelEntry['id'];
        $model->name = (string) $modelEntry['name'];
        $model->table_name = (string) $modelEntry['table_name'];
        $model->reference = (string) $modelEntry['reference'];
        $model->e_package_id = (int) $modelEntry['package_id'];
        $model->is_pivot_table = (bool) $modelEntry['is_pivot_table'];
        $model->icon = (string) ($modelEntry['entity_directives']['icon'] ?? 'fa-table');
        $model->setRelation('ePackage', $pkg);

        return $model;
    }

    /**
     * Crée un objet EPackage non persisté avec ses EModel pour `CrudCustomizationAnalyzerService::inspectPackage()`.
     *
     * @param array<string, mixed> $pkgEntry
     */
    public function toVirtualEPackage(array $pkgEntry): EPackage
    {
        $pkg = new EPackage();
        $pkg->id = (int) $pkgEntry['id'];
        $pkg->name = (string) $pkgEntry['name'];
        $pkg->reference = (string) $pkgEntry['reference'];

        $models = new Collection();
        foreach (($pkgEntry['models'] ?? []) as $m) {
            $virtual = $this->toVirtualEModel($m);
            $virtual->setRelation('ePackage', $pkg);
            $models->push($virtual);
        }
        $pkg->setRelation('eModels', $models);

        return $pkg;
    }

    /**
     * Crée un objet EDataField non persisté pour `CrudCustomizationAnalyzerService::inspectFieldCustomization()`.
     *
     * @param array<string, mixed> $fieldEntry
     * @param array<string, mixed> $modelEntry
     */
    public function toVirtualEDataField(array $fieldEntry, array $modelEntry): EDataField
    {
        $field = new EDataField();
        $field->id = (int) $fieldEntry['id'];
        $field->name = (string) $fieldEntry['name'];
        $field->column_name = (string) $fieldEntry['column_name'];
        $field->data_type = (string) $fieldEntry['data_type'];
        $field->reference = (string) $fieldEntry['reference'];
        $field->e_model_id = (int) $modelEntry['id'];
        $field->setRelation('eModel', $this->toVirtualEModel($modelEntry));

        return $field;
    }

    /**
     * Encode un identifiant entier déterministe pour une directive appliquée (pour DELETE /api/.../{id}).
     */
    public function encodeAppliedId(string $scope, int $targetId, int $definitionId): int
    {
        $scopeCode = match ($this->normalizeScope($scope)) {
            'project' => 1,
            'entity' => 2,
            'attribute' => 3,
            'relation' => 4,
            default => 9,
        };
        return ($scopeCode * 1000000000) + ($targetId * 1000) + $definitionId;
    }

    /**
     * Décode un identifiant généré par `encodeAppliedId()`.
     *
     * @return array{scope: string, target_id: int, definition_id: int}|null
     */
    public function decodeAppliedId(int $appliedId): ?array
    {
        if ($appliedId < 1000000000) {
            return null;
        }
        $scopeCode = intdiv($appliedId, 1000000000);
        $rest = $appliedId % 1000000000;
        $targetId = intdiv($rest, 1000);
        $definitionId = $rest % 1000;

        $scope = match ($scopeCode) {
            1 => 'project',
            2 => 'entity',
            3 => 'attribute',
            4 => 'relation',
            default => null,
        };

        if ($scope === null || $definitionId <= 0) {
            return null;
        }

        return [
            'scope' => $scope,
            'target_id' => $targetId,
            'definition_id' => $definitionId,
        ];
    }

    /**
     * @param array<string, mixed> $data
     * @throws BlException
     */
    protected function writeYamlFile(string $filePath, array $data, string $headerComment = ''): void
    {
        $dir = dirname($filePath);
        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
            throw new BlException(__('Impossible de créer le dossier :dir.', ['dir' => $dir]));
        }

        $body = Yaml::dump($data, 6, 2, Yaml::DUMP_OBJECT_AS_MAP);
        $content = $headerComment !== '' ? trim($headerComment) . "\n" . $body : $body;
        if (file_put_contents($filePath, $content) === false) {
            throw new BlException(__('Impossible d\'écrire le fichier YAML :path.', ['path' => $filePath]));
        }
    }
}
