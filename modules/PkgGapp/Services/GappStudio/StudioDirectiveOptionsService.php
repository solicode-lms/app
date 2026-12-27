<?php

namespace Modules\PkgGapp\Services\GappStudio;

use Illuminate\Support\Facades\Schema;
use Modules\PkgAutorisation\Models\Role;

/**
 * Résout les propositions dynamiques et les ensembles de valeurs autorisées pour Gapp Studio
 * selon l'entité active, ses colonnes, ses sections, son Service PHP, ses vues custom/ et ses relations.
 */
class StudioDirectiveOptionsService
{
    /** @var array<int, string> */
    public const OFFICIAL_SLOTS = [
        'header_actions',
        'before_table',
        'after_table',
        'modals',
        'row_actions',
        'form_top',
        'form_bottom',
        'show_bottom',
    ];

    /** @var array<int, string> */
    public const BADGE_COLORS = [
        'brand',
        'success',
        'info',
        'warning',
        'danger',
        'neutral',
    ];

    public function __construct(
        private readonly YamlGappRepository $yamlRepo,
    ) {
    }

    /**
     * Construit le dictionnaire complet des options dynamiques pour une entité donnée.
     *
     * @param array<string, mixed> $modelEntry
     * @return array<string, mixed>
     */
    public function resolveForModel(array $modelEntry): array
    {
        $pkg = (string) ($modelEntry['package_name'] ?? '');
        $entityName = (string) ($modelEntry['name'] ?? '');
        $entityCamel = lcfirst($entityName);
        $entityDirs = is_array($modelEntry['entity_directives'] ?? null) ? $modelEntry['entity_directives'] : [];

        return [
            'mixins' => $this->yamlRepo->listMixins(),
            'roles' => $this->listRoles(),
            'entities' => $this->listEntities(),
            'entity_columns' => $this->extractColumnsFromSchema($modelEntry['schema'] ?? []),
            'entity_sections' => $this->extractMapKeys($entityDirs['sections'] ?? []),
            'entity_tabs' => $this->extractMapKeys($entityDirs['tabs'] ?? []),
            'entity_table_column_groups' => $this->extractMapKeys($entityDirs['table_column_groups'] ?? []),
            'entity_show_sections' => $this->extractMapKeys($entityDirs['show_sections'] ?? []),
            'entity_show_tabs' => $this->extractMapKeys($entityDirs['show_tabs'] ?? []),
            'entity_handlers' => $this->extractServiceNamedHandlers($pkg, $entityName),
            'entity_slots' => $this->buildSlotOptions($pkg, $entityCamel),
            'entity_custom_blocks' => $this->scanCustomViewFiles($pkg, $entityCamel, 'blocks'),
            'entity_custom_overrides' => array_values(array_merge(
                $this->scanCustomViewFiles($pkg, $entityCamel, 'fields'),
                $this->scanCustomViewFiles($pkg, $entityCamel, 'columns')
            )),
            'relation_target_columns' => $this->extractRelationTargetColumns($modelEntry),
        ];
    }

    /**
     * Résout la liste plate des valeurs scalaires autorisées pour valider une directive côté serveur.
     *
     * @param array<string, mixed>      $def
     * @param array<string, mixed>|null $modelEntry
     * @param array<string, mixed>|null $fieldEntry
     * @return array<int, string>
     */
    public function resolveAllowedValuesForDirective(
        array $def,
        ?array $modelEntry = null,
        ?array $fieldEntry = null
    ): array {
        $allowed = [];
        foreach (($def['value_options'] ?? []) as $opt) {
            $val = is_array($opt) ? ($opt['value'] ?? null) : $opt;
            if ($val !== null && $val !== '') {
                $allowed[] = (string) $val;
            }
        }

        $source = (string) ($def['value_source'] ?? '');
        if ($source !== '') {
            $dynamic = $this->resolveSourceOptions($source, $modelEntry, $fieldEntry);
            foreach ($dynamic as $opt) {
                $val = is_array($opt) ? ($opt['value'] ?? null) : $opt;
                if ($val !== null && $val !== '') {
                    $allowed[] = (string) $val;
                }
            }
        }

        return array_values(array_unique($allowed));
    }

    /**
     * @param array<string, mixed>|null $modelEntry
     * @param array<string, mixed>|null $fieldEntry
     * @return array<int, array<string, mixed>>
     */
    public function resolveSourceOptions(
        string $source,
        ?array $modelEntry = null,
        ?array $fieldEntry = null
    ): array {
        if ($source === 'mixins') {
            return $this->yamlRepo->listMixins();
        }
        if ($source === 'roles') {
            return $this->listRoles();
        }
        if ($source === 'entities') {
            return $this->listEntities();
        }
        if (!$modelEntry) {
            return [];
        }

        $all = $this->resolveForModel($modelEntry);

        if ($source === 'target_entity_columns') {
            $relKey = (string) ($fieldEntry['relation'] ?? $fieldEntry['key'] ?? '');
            return $all['relation_target_columns'][$relKey] ?? [];
        }

        return is_array($all[$source] ?? null) ? $all[$source] : [];
    }

    /**
     * @return array<int, array{value: string, label: string}>
     */
    protected function listRoles(): array
    {
        try {
            if (!Schema::hasTable('roles')) {
                return [];
            }

            return Role::query()
                ->orderBy('name')
                ->pluck('name')
                ->map(static fn (string $name): array => ['value' => $name, 'label' => $name])
                ->values()
                ->all();
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * @return array<int, array{value: string, label: string}>
     */
    protected function listEntities(): array
    {
        $index = $this->yamlRepo->getIndex();
        $items = [];
        foreach (($index['models_by_name'] ?? []) as $name => $entry) {
            $items[] = [
                'value' => (string) $name,
                'label' => "{$name} ({$entry['package_name']})",
            ];
        }
        usort($items, static fn (array $a, array $b): int => strcmp($a['value'], $b['value']));

        return $items;
    }

    /**
     * @param array<string, mixed> $schemaDoc
     * @return array<int, array{value: string, label: string}>
     */
    protected function extractColumnsFromSchema(array $schemaDoc): array
    {
        $items = [];
        foreach (($schemaDoc['columns'] ?? []) as $col => $meta) {
            if (!is_array($meta)) {
                continue;
            }
            $type = (string) ($meta['type'] ?? 'String');
            $items[] = [
                'value' => (string) $col,
                'label' => "{$col} ({$type})",
            ];
        }

        return $items;
    }

    /**
     * @return array<int, array{value: string, label: string}>
     */
    protected function extractMapKeys(mixed $map): array
    {
        if (!is_array($map)) {
            return [];
        }
        $items = [];
        foreach ($map as $key => $cfg) {
            $keyStr = trim((string) $key);
            if ($keyStr === '') {
                continue;
            }
            $lbl = is_array($cfg) && !empty($cfg['label']) ? "{$keyStr} ({$cfg['label']})" : $keyStr;
            $items[] = ['value' => $keyStr, 'label' => $lbl];
        }

        return $items;
    }

    /**
     * Lit statiquement les clés de `protected array $namedHandlers = [...]` dans `<Model>Service.php`.
     *
     * @return array<int, array{value: string, label: string}>
     */
    protected function extractServiceNamedHandlers(string $pkg, string $entityName): array
    {
        if ($pkg === '' || $entityName === '') {
            return [];
        }
        $servicePath = base_path("modules/{$pkg}/Services/{$entityName}Service.php");
        if (!is_file($servicePath)) {
            return [];
        }
        $content = (string) file_get_contents($servicePath);
        if (!preg_match('/\$namedHandlers\s*=\s*\[(.*?)\];/s', $content, $block)) {
            return [];
        }

        $items = [];
        if (preg_match_all('/[\'"]([a-zA-Z0-9_.-]+)[\'"]\s*=>\s*[\'"]([a-zA-Z0-9_]+)[\'"]/', $block[1], $matches, PREG_SET_ORDER)) {
            foreach ($matches as $m) {
                $val = 'server:' . $m[1];
                $items[] = [
                    'value' => $val,
                    'label' => "{$val} → {$m[2]}()",
                ];
            }
        }

        return $items;
    }

    /**
     * @return array<int, array{value: string, label: string, view: string}>
     */
    protected function buildSlotOptions(string $pkg, string $entityCamel): array
    {
        $items = [];
        foreach (self::OFFICIAL_SLOTS as $slot) {
            $viewPath = "{$pkg}::{$entityCamel}.custom.slots.{$slot}";
            $items[] = [
                'value' => $slot,
                'label' => $slot,
                'view' => $viewPath,
            ];
        }

        return $items;
    }

    /**
     * @return array<int, array{value: string, label: string, key: string}>
     */
    protected function scanCustomViewFiles(string $pkg, string $entityCamel, string $subFolder): array
    {
        if ($pkg === '' || $entityCamel === '') {
            return [];
        }
        $dir = base_path("modules/{$pkg}/resources/views/{$entityCamel}/custom/{$subFolder}");
        if (!is_dir($dir)) {
            return [];
        }
        $items = [];
        foreach (scandir($dir) ?: [] as $file) {
            if (!str_ends_with($file, '.blade.php')) {
                continue;
            }
            $base = substr($file, 0, -10);
            $viewName = "{$pkg}::{$entityCamel}.custom.{$subFolder}.{$base}";
            $items[] = [
                'value' => $viewName,
                'label' => "{$subFolder}/{$base}",
                'key' => $base,
            ];
        }
        usort($items, static fn (array $a, array $b): int => strcmp($a['value'], $b['value']));

        return $items;
    }

    /**
     * @param array<string, mixed> $modelEntry
     * @return array<string, array<int, array{value: string, label: string}>>
     */
    protected function extractRelationTargetColumns(array $modelEntry): array
    {
        $map = [];
        $relations = is_array($modelEntry['schema']['relations'] ?? null) ? $modelEntry['schema']['relations'] : [];
        foreach ($relations as $relKey => $relDef) {
            if (!is_array($relDef) || empty($relDef['target'])) {
                continue;
            }
            $targetEntry = $this->yamlRepo->findModelByName((string) $relDef['target']);
            if ($targetEntry) {
                $map[(string) $relKey] = $this->extractColumnsFromSchema($targetEntry['schema'] ?? []);
            }
        }

        return $map;
    }
}
