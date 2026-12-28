<?php

namespace Modules\PkgGapp\Services\GappStudio;

use Modules\Core\App\Exceptions\BlException;
use Symfony\Component\Yaml\Yaml;

/**
 * Dépôt YAML-First SSOT (`gapp/`) pour Gapp Studio et les CRUDs YAML `PkgGapp` (100 % symfony/yaml, zéro SQL Gapp).
 *
 * Structure lue/écrite :
 * - `gapp/catalogue-directives/{project,entity,attribute,relation}.yaml` + `INDEX.md` (catalogue de directives)
 * - `gapp/project.yaml` (directives globales `project.global` + modules)
 * - `gapp/schemas/<Module>/<Entity>.schema.yaml` (schéma physique SQL / YAML)
 * - `gapp/entities/<Module>/<Entity>.yaml` (directives appliquées)
 */
class YamlGappRepository
{
    public const CATALOG_SCOPES = ['project', 'entity', 'attribute', 'relation'];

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

    public function getCatalogDir(): string
    {
        return $this->gappDir . DIRECTORY_SEPARATOR . 'catalogue-directives';
    }

    public function getCatalogScopeFilePath(string $scope): string
    {
        $norm = $this->normalizeScope($scope);
        return $this->getCatalogDir() . DIRECTORY_SEPARATOR . "{$norm}.yaml";
    }

    public function hasYamlStore(): bool
    {
        $hasCatalog = is_dir($this->getCatalogDir())
            || is_file($this->gappDir . DIRECTORY_SEPARATOR . 'catalogue-directives.yaml');

        return $hasCatalog && is_dir($this->gappDir . DIRECTORY_SEPARATOR . 'schemas');
    }

    /**
     * Charge les 4 fichiers du catalogue (`gapp/catalogue-directives/{project,entity,attribute,relation}.yaml`).
     *
     * @return array<string, mixed>
     */
    public function getCatalog(): array
    {
        if ($this->catalogCache !== null) {
            return $this->catalogCache;
        }

        $version = '1.0';
        $scopes = self::CATALOG_SCOPES;
        $categories = [];
        $rawDirectives = [];

        $catalogDir = $this->getCatalogDir();
        if (is_dir($catalogDir)) {
            foreach (self::CATALOG_SCOPES as $scopeName) {
                $scopePath = $catalogDir . DIRECTORY_SEPARATOR . "{$scopeName}.yaml";
                if (!is_file($scopePath)) {
                    continue;
                }
                $parsed = Yaml::parseFile($scopePath);
                if (!is_array($parsed)) {
                    continue;
                }
                if (!empty($parsed['version'])) {
                    $version = (string) $parsed['version'];
                }
                foreach (($parsed['categories'] ?? []) as $cat) {
                    if (is_array($cat)) {
                        $catKey = (string) ($cat['key'] ?? '');
                        if ($catKey !== '' && !isset($categories[$catKey])) {
                            $categories[$catKey] = $cat;
                        }
                    } else {
                        $catStr = (string) $cat;
                        if ($catStr !== '' && !isset($categories[$catStr])) {
                            $categories[$catStr] = ['key' => $catStr, 'scope' => $scopeName, 'label' => $catStr];
                        }
                    }
                }
                foreach (($parsed['directives'] ?? []) as $entry) {
                    if (is_array($entry) && !empty($entry['slug'])) {
                        $entry['scope'] = (string) ($entry['scope'] ?? $scopeName);
                        $rawDirectives[] = $entry;
                    }
                }
            }
        } else {
            // Repli rétro-compatible si fichier monolithique présent dans un dossier de test
            $legacyPath = $this->gappDir . DIRECTORY_SEPARATOR . 'catalogue-directives.yaml';
            if (is_file($legacyPath)) {
                $parsed = Yaml::parseFile($legacyPath);
                if (is_array($parsed)) {
                    $version = (string) ($parsed['version'] ?? '1.0');
                    $scopes = is_array($parsed['scopes'] ?? null) ? $parsed['scopes'] : self::CATALOG_SCOPES;
                    $categories = is_array($parsed['categories'] ?? null) ? $parsed['categories'] : [];
                    $rawDirectives = is_array($parsed['directives'] ?? null) ? $parsed['directives'] : [];
                }
            }
        }

        $directives = [];
        $byId = [];
        $byScopeSlug = [];
        foreach (array_values($rawDirectives) as $idx => $entry) {
            if (!is_array($entry) || empty($entry['slug'])) {
                continue;
            }
            $numId = $idx + 1;
            $scope = $this->normalizeScope((string) ($entry['scope'] ?? 'attribute'));
            $slug = (string) $entry['slug'];
            $item = [
                'id' => $numId,
                'key' => "{$scope}.{$slug}",
                'slug' => $slug,
                'reference' => "{$scope}.{$slug}",
                'name' => $slug,
                'scope' => $scope,
                'category' => (string) ($entry['category'] ?? ''),
                'title_fr' => (string) ($entry['title_fr'] ?? $slug),
                'type' => ucfirst(strtolower((string) ($entry['type'] ?? 'String'))),
                'is_implemented' => (bool) ($entry['is_implemented'] ?? false),
                'description' => (string) ($entry['description'] ?? ''),
                'default_value' => $entry['default_value'] ?? null,
                'example_value' => $entry['example_value'] ?? null,
                'value_ui' => isset($entry['value_ui']) ? (string) $entry['value_ui'] : null,
                'value_options' => is_array($entry['value_options'] ?? null) ? array_values($entry['value_options']) : [],
                'value_source' => isset($entry['value_source']) ? (string) $entry['value_source'] : null,
                'strict_values' => (bool) ($entry['strict_values'] ?? false),
                'value_pattern' => isset($entry['value_pattern']) ? (string) $entry['value_pattern'] : null,
                'legacy_keys' => is_array($entry['legacy_keys'] ?? null) ? $entry['legacy_keys'] : [],
            ];
            $directives[] = $item;
            $byId[$numId] = $item;
            $byScopeSlug["{$scope}.{$slug}"] = $item;
        }

        return $this->catalogCache = [
            'version' => $version,
            'scopes' => $scopes,
            'categories' => array_values($categories),
            'directives' => $directives,
            'by_id' => $byId,
            'by_scope_slug' => $byScopeSlug,
        ];
    }

    /**
     * Enregistre ou met à jour une définition de directive dans `gapp/catalogue-directives/<scope>.yaml` et régénère `INDEX.md`.
     *
     * @param array<string, mixed> $entry
     * @return array<string, mixed>
     * @throws BlException
     */
    public function saveDirectiveDefinition(array $entry, ?string $previousScope = null, ?string $previousSlug = null): array
    {
        $scope = $this->normalizeScope((string) ($entry['scope'] ?? 'attribute'));
        if (!in_array($scope, self::CATALOG_SCOPES, true)) {
            throw new BlException(__('Portée de directive invalide (:scope).', ['scope' => $scope]));
        }

        $slug = trim((string) ($entry['slug'] ?? ''));
        if (!preg_match('/^[a-z][a-z0-9_]*$/', $slug)) {
            throw new BlException(__('Le slug de directive doit être en snake_case (a-z, 0-9, _).'));
        }

        // Si la portée ou le slug a changé, supprimer l'ancienne entrée
        if ($previousScope !== null && $previousSlug !== null) {
            $normPrevScope = $this->normalizeScope($previousScope);
            if ($normPrevScope !== $scope || $previousSlug !== $slug) {
                $this->removeFromScopeFile($normPrevScope, $previousSlug);
            }
        }

        $scopePath = $this->getCatalogScopeFilePath($scope);
        $doc = is_file($scopePath) ? (Yaml::parseFile($scopePath) ?: []) : [];
        if (!is_array($doc)) {
            $doc = [];
        }

        $directives = is_array($doc['directives'] ?? null) ? array_values($doc['directives']) : [];
        $cleanEntry = [
            'id' => "{$scope}.{$slug}",
            'slug' => $slug,
            'scope' => $scope,
            'category' => trim((string) ($entry['category'] ?? "{$scope}.custom")),
            'title_fr' => trim((string) ($entry['title_fr'] ?? $slug)),
            'type' => ucfirst(strtolower(trim((string) ($entry['type'] ?? 'String')))),
            'is_implemented' => filter_var($entry['is_implemented'] ?? false, FILTER_VALIDATE_BOOLEAN),
            'description' => trim((string) ($entry['description'] ?? '')),
        ];

        if (array_key_exists('default_value', $entry) && $entry['default_value'] !== null && $entry['default_value'] !== '') {
            $cleanEntry['default_value'] = $entry['default_value'];
        }
        if (array_key_exists('example_value', $entry) && $entry['example_value'] !== null && $entry['example_value'] !== '') {
            $cleanEntry['example_value'] = $entry['example_value'];
        }

        $replaced = false;
        foreach ($directives as $idx => $existing) {
            if (is_array($existing) && ($existing['slug'] ?? null) === $slug) {
                foreach (['value_ui', 'value_options', 'value_source', 'strict_values', 'value_pattern', 'legacy_keys'] as $preserveKey) {
                    if (!array_key_exists($preserveKey, $cleanEntry) && array_key_exists($preserveKey, $existing)) {
                        $cleanEntry[$preserveKey] = $existing[$preserveKey];
                    }
                }
                $directives[$idx] = $cleanEntry;
                $replaced = true;
                break;
            }
        }
        if (!$replaced) {
            $directives[] = $cleanEntry;
        }

        $existingCategories = is_array($doc['categories'] ?? null) ? array_values($doc['categories']) : [];
        $knownKeys = array_map(static fn ($c): string => is_array($c) ? (string) ($c['key'] ?? '') : (string) $c, $existingCategories);
        if ($cleanEntry['category'] !== '' && !in_array($cleanEntry['category'], $knownKeys, true)) {
            $existingCategories[] = [
                'key' => $cleanEntry['category'],
                'scope' => $scope,
                'label' => $cleanEntry['category'],
                'order' => count($existingCategories) + 1,
            ];
        }

        $scopeMeta = [
            'project' => ['label' => 'Projet', 'level' => 0],
            'entity' => ['label' => 'Entité', 'level' => 1],
            'attribute' => ['label' => 'Attribut', 'level' => 2],
            'relation' => ['label' => 'Relation', 'level' => 3],
        ][$scope] ?? ['label' => $scope, 'level' => 9];

        $this->writeYamlFile(
            $scopePath,
            [
                'version' => (string) ($doc['version'] ?? '1.0'),
                'scope' => $scope,
                'label' => (string) ($doc['label'] ?? $scopeMeta['label']),
                'level' => (int) ($doc['level'] ?? $scopeMeta['level']),
                'categories' => $existingCategories,
                'directives' => $directives,
            ],
            "# Catalogue des Directives Gapp — Portée `{$scope}` ({$scopeMeta['label']})"
        );

        $this->clearCache();
        $this->rebuildCatalogIndex();

        return $this->findDirectiveDefinition($scope, $slug) ?? $cleanEntry;
    }

    /**
     * Supprime une directive de `gapp/catalogue-directives/<scope>.yaml` et régénère `INDEX.md`.
     *
     * @throws BlException
     */
    public function deleteDirectiveDefinition(string $scope, string $slug): void
    {
        $normScope = $this->normalizeScope($scope);
        $this->removeFromScopeFile($normScope, $slug);
        $this->clearCache();
        $this->rebuildCatalogIndex();
    }

    protected function removeFromScopeFile(string $scope, string $slug): void
    {
        $scopePath = $this->getCatalogScopeFilePath($scope);
        if (!is_file($scopePath)) {
            return;
        }
        $doc = Yaml::parseFile($scopePath);
        if (!is_array($doc)) {
            return;
        }
        $directives = array_values(array_filter(
            is_array($doc['directives'] ?? null) ? $doc['directives'] : [],
            static fn ($d): bool => is_array($d) && ($d['slug'] ?? null) !== $slug
        ));
        $scopeMeta = [
            'project' => ['label' => 'Projet', 'level' => 0],
            'entity' => ['label' => 'Entité', 'level' => 1],
            'attribute' => ['label' => 'Attribut', 'level' => 2],
            'relation' => ['label' => 'Relation', 'level' => 3],
        ][$scope] ?? ['label' => $scope, 'level' => 9];

        $this->writeYamlFile(
            $scopePath,
            [
                'version' => (string) ($doc['version'] ?? '1.0'),
                'scope' => $scope,
                'label' => (string) ($doc['label'] ?? $scopeMeta['label']),
                'level' => (int) ($doc['level'] ?? $scopeMeta['level']),
                'categories' => is_array($doc['categories'] ?? null) ? array_values($doc['categories']) : [],
                'directives' => $directives,
            ],
            "# Catalogue des Directives Gapp — Portée `{$scope}` ({$scopeMeta['label']})"
        );
    }

    /**
     * Régénère l'index IA compact `gapp/catalogue-directives/INDEX.md` (1 ligne par directive).
     */
    public function rebuildCatalogIndex(): void
    {
        $catalog = $this->getCatalog();
        $directives = $catalog['directives'] ?? [];
        $implementedCount = count(array_filter($directives, static fn (array $d): bool => !empty($d['is_implemented'])));
        $totalCount = count($directives);

        $scopeTitles = [
            'project' => 'Niveau 0 — Projet (`project.yaml`)',
            'entity' => 'Niveau 1 — Entité (`entities/<Module>/<Entity>.yaml -> entity`)',
            'attribute' => 'Niveau 2 — Attribut (`entities/<Module>/<Entity>.yaml -> attributes.<col>`)',
            'relation' => 'Niveau 3 — Relation (`entities/<Module>/<Entity>.yaml -> relations.<rel>`)',
        ];

        $lines = [
            '# Index IA Compact — Catalogue des Directives Gapp',
            '',
            "> Fichier généré automatiquement depuis `gapp/catalogue-directives/{project,entity,attribute,relation}.yaml` — **{$totalCount} directives** ({$implementedCount} `Implémenté`, " . ($totalCount - $implementedCount) . " `N'est pas implémenté`).",
            '> Usage IA : parcourir cet index léger, puis exécuter `gapp directive:show <slug> .` pour le détail d’une directive ou `gapp directive:set` pour l’appliquer.',
            '',
        ];

        foreach (self::CATALOG_SCOPES as $scope) {
            $scopeItems = array_values(array_filter($directives, static fn (array $d): bool => $d['scope'] === $scope));
            $lines[] = '## ' . ($scopeTitles[$scope] ?? $scope) . ' (' . count($scopeItems) . ')';
            foreach ($scopeItems as $d) {
                $status = !empty($d['is_implemented']) ? 'Implémenté' : "N'est pas implémenté";
                $desc = preg_replace('/\s+/', ' ', trim((string) ($d['description'] ?: $d['title_fr'])));
                $lines[] = "- `{$d['slug']}` ({$d['type']}, {$status}) : {$desc}";
            }
            $lines[] = '';
        }

        $indexPath = $this->getCatalogDir() . DIRECTORY_SEPARATOR . 'INDEX.md';
        if (is_dir($this->getCatalogDir())) {
            file_put_contents($indexPath, implode("\n", $lines));
        }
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
     * Liste les mixins réutilisables présents dans `gapp/mixins/*.yaml`.
     *
     * @return array<int, array{value: string, label: string}>
     */
    public function listMixins(): array
    {
        return array_map(
            static fn (array $entry): array => ['value' => $entry['slug'], 'label' => $entry['slug']],
            $this->listMixinEntries()
        );
    }

    /**
     * Retourne la liste détaillée et déterministe des mixins YAML (`gapp/mixins/*.yaml`)
     * avec leur description, leur contenu YAML brut et le nombre d'entités utilisatrices.
     *
     * @return array<int, array<string, mixed>>
     */
    public function listMixinEntries(): array
    {
        $dir = $this->gappDir . DIRECTORY_SEPARATOR . 'mixins';
        if (!is_dir($dir)) {
            return [];
        }

        $usageCounts = [];
        $index = $this->getIndex();
        foreach (($index['models_by_id'] ?? []) as $model) {
            $mixins = $model['entity_directives']['mixins'] ?? [];
            if (!is_array($mixins)) {
                continue;
            }
            foreach ($mixins as $mSlug) {
                $clean = preg_replace('/\.ya?ml$/i', '', trim((string) $mSlug));
                if ($clean !== null && $clean !== '') {
                    $usageCounts[$clean] = ($usageCounts[$clean] ?? 0) + 1;
                }
            }
        }

        $files = [];
        foreach (scandir($dir) ?: [] as $entry) {
            if (!str_ends_with($entry, '.yaml') && !str_ends_with($entry, '.yml')) {
                continue;
            }
            $slug = preg_replace('/\.ya?ml$/i', '', $entry);
            if ($slug !== null && $slug !== '') {
                $files[$slug] = $dir . DIRECTORY_SEPARATOR . $entry;
            }
        }
        ksort($files, SORT_STRING);

        $entries = [];
        $seq = 1;
        foreach ($files as $slug => $filePath) {
            $rawContent = is_file($filePath) ? (string) file_get_contents($filePath) : '';
            $firstComment = '';
            foreach (preg_split('/\r?\n/', $rawContent) ?: [] as $line) {
                $trim = trim($line);
                if (str_starts_with($trim, '#')) {
                    $firstComment = trim(ltrim($trim, '# '));
                    break;
                }
                if ($trim !== '') {
                    break;
                }
            }

            $entries[] = [
                'id' => $seq++,
                'slug' => $slug,
                'description' => $firstComment,
                'used_by_count' => (int) ($usageCounts[$slug] ?? 0),
                'yaml_content' => $rawContent,
                'path' => $filePath,
                'reference' => "mixin.{$slug}",
            ];
        }

        return $entries;
    }

    /**
     * Crée ou met à jour un fichier mixin YAML (`gapp/mixins/<slug>.yaml`) après validation syntaxique.
     *
     * @return array<string, mixed>
     * @throws BlException
     */
    public function saveMixinYaml(string $slug, string $rawYaml, string $description = '', ?string $previousSlug = null): array
    {
        $cleanSlug = trim($slug);
        if (!preg_match('/^[a-z][a-z0-9_-]*$/', $cleanSlug)) {
            throw new BlException(__('Le slug du mixin doit être en snake_case (a-z, 0-9, _, -).'));
        }

        $trimmedYaml = trim($rawYaml);
        if ($trimmedYaml === '') {
            throw new BlException(__('Le contenu YAML du mixin ne peut pas être vide.'));
        }

        try {
            $parsed = Yaml::parse($trimmedYaml);
        } catch (\Throwable $e) {
            throw new BlException(__('YAML invalide : :msg', ['msg' => $e->getMessage()]));
        }

        if (!is_array($parsed)) {
            throw new BlException(__('Le contenu YAML du mixin doit être un objet (clés entity / attributes / relations).'));
        }

        $dir = $this->gappDir . DIRECTORY_SEPARATOR . 'mixins';
        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
            throw new BlException(__('Impossible de créer le dossier :dir.', ['dir' => $dir]));
        }

        if ($previousSlug !== null && $previousSlug !== '' && $previousSlug !== $cleanSlug) {
            $oldPath = $dir . DIRECTORY_SEPARATOR . "{$previousSlug}.yaml";
            if (is_file($oldPath)) {
                @unlink($oldPath);
            }
        }

        $contentToWrite = $trimmedYaml;
        $cleanDesc = trim($description);
        if ($cleanDesc !== '' && !str_starts_with($contentToWrite, '#')) {
            $contentToWrite = "# {$cleanDesc}\n{$contentToWrite}";
        }
        $targetPath = $dir . DIRECTORY_SEPARATOR . "{$cleanSlug}.yaml";
        if (file_put_contents($targetPath, rtrim($contentToWrite) . "\n") === false) {
            throw new BlException(__('Impossible d\'écrire le mixin :path.', ['path' => $targetPath]));
        }

        $this->clearCache();
        foreach ($this->listMixinEntries() as $item) {
            if ($item['slug'] === $cleanSlug) {
                return $item;
            }
        }

        return [
            'id' => 0,
            'slug' => $cleanSlug,
            'description' => $cleanDesc,
            'used_by_count' => 0,
            'yaml_content' => $contentToWrite,
            'reference' => "mixin.{$cleanSlug}",
        ];
    }

    /**
     * Supprime un fichier mixin YAML (`gapp/mixins/<slug>.yaml`).
     */
    public function deleteMixinYaml(string $slug): bool
    {
        $cleanSlug = trim($slug);
        if ($cleanSlug === '') {
            return false;
        }
        $path = $this->gappDir . DIRECTORY_SEPARATOR . 'mixins' . DIRECTORY_SEPARATOR . "{$cleanSlug}.yaml";
        if (!is_file($path)) {
            return false;
        }
        $deleted = @unlink($path);
        $this->clearCache();

        return $deleted;
    }

    /**
     * Liste déterministe de toutes les relations déclarées dans `gapp/schemas/<Pkg>/<Entity>.schema.yaml`
     * (ManyToOne, HasMany, ManyToMany, OneToOne, Polymorphic) avec leurs directives appliquées.
     *
     * @return array<int, array<string, mixed>>
     */
    public function listAllRelations(): array
    {
        $index = $this->getIndex();
        $rows = [];

        foreach (($index['models_by_id'] ?? []) as $model) {
            $modelId = (int) $model['id'];
            $schemaRels = is_array($model['schema']['relations'] ?? null) ? $model['schema']['relations'] : [];
            $relDirsMap = is_array($model['relations_directives'] ?? null) ? $model['relations_directives'] : [];
            $relSeq = 1;

            foreach ($schemaRels as $relKey => $relDef) {
                if (!is_array($relDef)) {
                    continue;
                }
                $relId = ($modelId * 1000) + $relSeq++;
                $applied = is_array($relDirsMap[$relKey] ?? null) ? $relDirsMap[$relKey] : [];

                $rows[] = [
                    'id' => $relId,
                    'gapp_entity_id' => $modelId,
                    'gappEntity_name' => (string) $model['name'],
                    'package_name' => (string) $model['package_name'],
                    'model_name' => (string) $model['name'],
                    'key' => (string) $relKey,
                    'type' => (string) ($relDef['type'] ?? ''),
                    'target' => (string) ($relDef['target'] ?? ''),
                    'column_name' => (string) ($relDef['column_name'] ?? ''),
                    'through' => (string) ($relDef['through'] ?? ''),
                    'display' => (string) ($applied['display'] ?? ''),
                    'directives_count' => count($applied),
                    'directives' => $applied,
                    'reference' => "{$model['name']}.{$relKey}",
                ];
            }
        }

        return $rows;
    }

    /**
     * Liste plate et déterministe de toutes les directives appliquées (`project`, `entity`, `attribute`, `relation`)
     * avec identifiants stables encodés via `encodeAppliedId()`.
     *
     * @return array<int, array<string, mixed>>
     */
    public function listAllAppliedDirectives(): array
    {
        $catalog = $this->getCatalog();
        $byScopeSlug = $catalog['by_scope_slug'] ?? [];
        $rows = [];

        // 1. Portée project (`gapp/project.yaml`)
        $project = $this->getProject();
        foreach (($project['directives'] ?? []) as $slug => $val) {
            $def = $byScopeSlug["project.{$slug}"] ?? null;
            if (!$def) {
                continue;
            }
            $rows[] = [
                'id' => $this->encodeAppliedId('project', 0, (int) $def['id']),
                'scope' => 'project',
                'gapp_entity_id' => null,
                'gappEntity_name' => 'Projet (Global)',
                'package_name' => 'Projet',
                'model_name' => '',
                'target_key' => '',
                'catalogue_directive_id' => (int) $def['id'],
                'catalogueDirective_slug' => (string) $def['slug'],
                'title_fr' => (string) ($def['title_fr'] ?? $def['slug']),
                'value' => $this->stringifyDirectiveValue($val),
                'raw_value' => $val,
                'is_implemented' => (bool) ($def['is_implemented'] ?? false),
                'reference' => "project.{$slug}",
            ];
        }

        // 2. Portées entity / attribute / relation (`gapp/entities/<Pkg>/<Entity>.yaml`)
        $index = $this->getIndex();
        foreach (($index['models_by_id'] ?? []) as $model) {
            $modelId = (int) $model['id'];
            $modelName = (string) $model['name'];
            $pkgName = (string) $model['package_name'];

            foreach (($model['entity_directives'] ?? []) as $slug => $val) {
                $def = $byScopeSlug["entity.{$slug}"] ?? null;
                if (!$def) {
                    continue;
                }
                $rows[] = [
                    'id' => $this->encodeAppliedId('entity', $modelId, (int) $def['id']),
                    'scope' => 'entity',
                    'gapp_entity_id' => $modelId,
                    'gappEntity_name' => $modelName,
                    'package_name' => $pkgName,
                    'model_name' => $modelName,
                    'target_key' => '',
                    'catalogue_directive_id' => (int) $def['id'],
                    'catalogueDirective_slug' => (string) $def['slug'],
                    'title_fr' => (string) ($def['title_fr'] ?? $def['slug']),
                    'value' => $this->stringifyDirectiveValue($val),
                    'raw_value' => $val,
                    'is_implemented' => (bool) ($def['is_implemented'] ?? false),
                    'reference' => "{$modelName}.{$slug}",
                ];
            }

            $fieldIdByAttrKey = [];
            $fieldIdByRelKey = [];
            foreach (($model['fields'] ?? []) as $f) {
                if (!empty($f['is_relation'])) {
                    $fieldIdByRelKey[(string) $f['key']] = (int) $f['id'];
                } else {
                    $fieldIdByAttrKey[(string) $f['key']] = (int) $f['id'];
                    if (!empty($f['relation'])) {
                        $fieldIdByRelKey[(string) $f['relation']] = (int) $f['id'];
                    }
                }
            }

            foreach (($model['attributes_directives'] ?? []) as $colKey => $dirs) {
                if (!is_array($dirs)) {
                    continue;
                }
                $fieldId = $fieldIdByAttrKey[(string) $colKey] ?? null;
                if (!$fieldId) {
                    continue;
                }
                foreach ($dirs as $slug => $val) {
                    $def = $byScopeSlug["attribute.{$slug}"] ?? null;
                    if (!$def) {
                        continue;
                    }
                    $rows[] = [
                        'id' => $this->encodeAppliedId('attribute', $fieldId, (int) $def['id']),
                        'scope' => 'attribute',
                        'gapp_entity_id' => $modelId,
                        'gappEntity_name' => $modelName,
                        'package_name' => $pkgName,
                        'model_name' => $modelName,
                        'target_key' => (string) $colKey,
                        'e_data_field_id' => $fieldId,
                        'catalogue_directive_id' => (int) $def['id'],
                        'catalogueDirective_slug' => (string) $def['slug'],
                        'title_fr' => (string) ($def['title_fr'] ?? $def['slug']),
                        'value' => $this->stringifyDirectiveValue($val),
                        'raw_value' => $val,
                        'is_implemented' => (bool) ($def['is_implemented'] ?? false),
                        'reference' => "{$modelName}.{$colKey}.{$slug}",
                    ];
                }
            }

            foreach (($model['relations_directives'] ?? []) as $relKey => $dirs) {
                if (!is_array($dirs)) {
                    continue;
                }
                $fieldId = $fieldIdByRelKey[(string) $relKey] ?? null;
                if (!$fieldId) {
                    continue;
                }
                foreach ($dirs as $slug => $val) {
                    $def = $byScopeSlug["relation.{$slug}"] ?? ($byScopeSlug["attribute.{$slug}"] ?? null);
                    if (!$def) {
                        continue;
                    }
                    $rows[] = [
                        'id' => $this->encodeAppliedId('relation', $fieldId, (int) $def['id']),
                        'scope' => 'relation',
                        'gapp_entity_id' => $modelId,
                        'gappEntity_name' => $modelName,
                        'package_name' => $pkgName,
                        'model_name' => $modelName,
                        'target_key' => (string) $relKey,
                        'e_data_field_id' => $fieldId,
                        'catalogue_directive_id' => (int) $def['id'],
                        'catalogueDirective_slug' => (string) $def['slug'],
                        'title_fr' => (string) ($def['title_fr'] ?? $def['slug']),
                        'value' => $this->stringifyDirectiveValue($val),
                        'raw_value' => $val,
                        'is_implemented' => (bool) ($def['is_implemented'] ?? false),
                        'reference' => "{$modelName}.{$relKey}.{$slug}",
                    ];
                }
            }
        }

        return $rows;
    }

    protected function stringifyDirectiveValue(mixed $value): string
    {
        if ($value === null) {
            return '';
        }
        if (is_bool($value)) {
            return $value ? 'true' : 'false';
        }
        if (is_array($value)) {
            return (string) json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }

        return (string) $value;
    }

    /**
     * @param array<string, mixed> $projectData
     */
    public function writeProject(array $projectData): void
    {
        $path = $this->gappDir . DIRECTORY_SEPARATOR . 'project.yaml';
        if (isset($projectData['directives']) && $projectData['directives'] === []) {
            $projectData['directives'] = (object) [];
        }
        if (isset($projectData['modules']) && $projectData['modules'] === []) {
            $projectData['modules'] = (object) [];
        }

        $this->writeYamlFile(
            $path,
            $projectData,
            '# Directives globales du projet (Niveau 0) et déclaration des modules/tables',
            Yaml::DUMP_OBJECT_AS_MAP | Yaml::DUMP_EMPTY_ARRAY_AS_SEQUENCE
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

                // 2. Relations virtuelles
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

                $entityDirs = is_array($entityDoc['entity'] ?? null) ? $entityDoc['entity'] : [];
                $storageDriver = strtolower(trim((string) ($entityDirs['storage_driver'] ?? $schemaDoc['storage_driver'] ?? 'sql')));
                if ($storageDriver === '') {
                    $storageDriver = 'sql';
                }

                $modelEntry = [
                    'id' => $curModelId,
                    'package_id' => $pkgId,
                    'package_name' => $modName,
                    'name' => $entityName,
                    'table_name' => (string) ($schemaDoc['table'] ?? ''),
                    'reference' => (string) ($schemaDoc['table'] ?? $entityName),
                    'is_pivot_table' => (bool) ($schemaDoc['is_pivot'] ?? false),
                    'storage_driver' => $storageDriver,
                    'storage_file' => (string) ($entityDirs['storage_file'] ?? $schemaDoc['storage_file'] ?? ''),
                    'schema_path' => $schemaPath,
                    'entity_path' => $entityPath,
                    'schema' => $schemaDoc,
                    'entity_doc' => $entityDoc,
                    'entity_directives' => $entityDirs,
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
    protected function writeYamlFile(
        string $filePath,
        array $data,
        string $headerComment = '',
        int $flags = Yaml::DUMP_OBJECT_AS_MAP
    ): void {
        $dir = dirname($filePath);
        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
            throw new BlException(__('Impossible de créer le dossier :dir.', ['dir' => $dir]));
        }

        $body = Yaml::dump($data, 6, 2, $flags);
        $content = $headerComment !== '' ? trim($headerComment) . "\n" . $body : $body;
        if (file_put_contents($filePath, $content) === false) {
            throw new BlException(__('Impossible d\'écrire le fichier YAML :path.', ['path' => $filePath]));
        }
    }
}
