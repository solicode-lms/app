<?php

namespace Modules\PkgGapp\Services\GappStudio;

use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Str;
use Modules\Core\App\Exceptions\BlException;
use Modules\PkgGapp\Services\CrudCustomizationAnalyzerService;
use Modules\PkgGapp\Services\MetadataGuideService;

/**
 * Lecture et consolidation du catalogue Package -> Entité -> Attributs/Relations -> Directives
 * directement depuis `gapp/` (`catalogue-directives/`, `project.yaml`, `schemas/`, `entities/`).
 */
class StudioCatalogService
{
    public const QUICK_FIELD_BOOLEANS = ['table_visible', 'in_form', 'sortable', 'filterable', 'required'];

    private StudioDirectiveOptionsService $directiveOptionsService;

    public function __construct(
        private readonly YamlGappRepository $yamlRepo,
        private readonly MetadataGuideService $guideService,
        ?StudioDirectiveOptionsService $directiveOptionsService = null,
    ) {
        $this->directiveOptionsService = $directiveOptionsService ?? app(StudioDirectiveOptionsService::class);
    }

    public function getCatalogTree(): array
    {
        $analyzer = app(CrudCustomizationAnalyzerService::class);
        $index = $this->yamlRepo->getIndex();

        $tree = [];
        foreach ($index['packages'] as $pkgEntry) {
            $pkgStats = $analyzer->inspectPackage($pkgEntry);
            $models = [];

            foreach ($pkgEntry['models'] as $modelEntry) {
                $audit = $analyzer->inspectModel($modelEntry);
                $models[] = [
                    'id' => (int) $modelEntry['id'],
                    'name' => (string) $modelEntry['name'],
                    'table_name' => (string) $modelEntry['table_name'],
                    'reference' => (string) $modelEntry['reference'],
                    'icone' => (string) ($modelEntry['entity_directives']['icon'] ?? 'fa-table'),
                    'storage_driver' => (string) ($modelEntry['storage_driver'] ?? 'sql'),
                    'gapp_mode' => $audit['gapp_mode'],
                    'gapp_version' => $audit['gapp_version'],
                    'generation_mode' => $this->resolveGenerationMode($modelEntry),
                    'affichage_custom' => (bool) $audit['affichage_custom'],
                    'traitement_custom' => (bool) $audit['traitement_custom'],
                    'custom_view_count' => (int) ($audit['custom_view_count'] ?? $audit['affichage_count'] ?? 0),
                    'custom_code_count' => (int) ($audit['custom_code_count'] ?? $audit['traitement_count'] ?? 0),
                    'affichage_validated_count' => (int) ($audit['affichage_validated_count'] ?? 0),
                    'traitement_validated_count' => (int) ($audit['traitement_validated_count'] ?? 0),
                    'affichage_all_validated' => (bool) ($audit['affichage_all_validated'] ?? false),
                    'traitement_all_validated' => (bool) ($audit['traitement_all_validated'] ?? false),
                    'all_custom_validated' => (bool) ($audit['all_custom_validated'] ?? false),
                    'unlocked_count' => (int) ($audit['unlocked_count'] ?? count($audit['unlocked_base_files'] ?? [])),
                    'crud_execution_status' => (string) ($audit['crud_execution_summary']['status'] ?? 'full_gapp'),
                ];
            }

            $tree[] = array_merge([
                'id' => (int) $pkgEntry['id'],
                'name' => (string) $pkgEntry['name'],
                'reference' => (string) $pkgEntry['reference'],
                'models' => $models,
            ], $pkgStats);
        }

        return $tree;
    }

    public function getUiTabsConfig(): array
    {
        $uiConfig = require __DIR__ . '/../../App/Data/metadata_ui_tabs.php';

        return [
            'project_tabs' => $uiConfig['project_tabs'] ?? [],
            'model_tabs' => $uiConfig['model_tabs'] ?? [],
            'field_tabs' => $uiConfig['field_tabs'] ?? [],
            'relation_tabs' => $uiConfig['relation_tabs'] ?? [],
            'project_subgroups' => $uiConfig['project_subgroups'] ?? [],
            'model_subgroups' => $uiConfig['model_subgroups'] ?? [],
            'field_subgroups' => $uiConfig['field_subgroups'] ?? [],
            'relation_subgroups' => $uiConfig['relation_subgroups'] ?? [],
        ];
    }

    public function getDefinitionsCatalog(): array
    {
        $uiConfig = require __DIR__ . '/../../App/Data/metadata_ui_tabs.php';
        $catToTab = $uiConfig['category_to_tab'] ?? [];
        $bespokeMap = $uiConfig['bespoke_svg_map'] ?? [];
        $catalog = $this->yamlRepo->getCatalog();

        $items = [];
        foreach (($catalog['directives'] ?? []) as $entry) {
            $scope = (string) $entry['scope'];
            $slug = (string) $entry['slug'];
            $category = (string) $entry['category'];
            $guide = $this->guideService->getGuideForDefinition($entry);

            $tabKey = (string) ($catToTab[$category] ?? match ($scope) {
                'project', 'entity' => 'identity',
                'relation' => 'relations',
                default => 'form',
            });

            $tabsMapKey = match ($scope) {
                'project' => 'project_tabs',
                'entity' => 'model_tabs',
                'relation' => 'relation_tabs',
                default => 'field_tabs',
            };
            $subMapKey = match ($scope) {
                'project' => 'project_subgroups',
                'entity' => 'model_subgroups',
                'relation' => 'relation_subgroups',
                default => 'field_subgroups',
            };

            $tabMeta = $uiConfig[$tabsMapKey][$tabKey] ?? ['label' => $tabKey, 'order' => 99, 'accent' => '#4f46e5'];
            $subMeta = $uiConfig[$subMapKey][$tabKey][$category] ?? ['label' => $category, 'svg' => 'sub-identite', 'order' => 99];

            $items[] = [
                'id' => (int) $entry['id'],
                'key' => "{$scope}.{$slug}",
                'slug' => $slug,
                'reference' => $slug,
                'name' => $slug,
                'title_fr' => (string) $guide['title_fr'],
                'scope' => $scope,
                'category' => $category,
                'type' => (string) $guide['type'],
                'groupe' => $category,
                'ui_tab' => $tabKey,
                'ui_tab_label' => (string) ($tabMeta['label'] ?? $tabKey),
                'ui_tab_order' => (int) ($tabMeta['order'] ?? 99),
                'ui_tab_accent' => (string) ($tabMeta['accent'] ?? '#4f46e5'),
                'ui_subgroup' => $category,
                'ui_subgroup_label' => (string) ($subMeta['label'] ?? $category),
                'ui_subgroup_svg' => (string) ($subMeta['svg'] ?? 'sub-identite'),
                'svg_key' => (string) ($bespokeMap[$slug] ?? ''),
                'default_value' => $entry['default_value'] ?? null,
                'description' => (string) $guide['description'],
                'aide_saisie' => (string) $guide['aide_saisie'],
                'example_value' => (string) $guide['example_value'],
                'value_ui' => $entry['value_ui'] ?? null,
                'value_options' => is_array($entry['value_options'] ?? null) ? $entry['value_options'] : [],
                'value_source' => $entry['value_source'] ?? null,
                'strict_values' => (bool) ($entry['strict_values'] ?? false),
                'value_pattern' => $entry['value_pattern'] ?? null,
                'is_implemented' => (bool) $entry['is_implemented'],
            ];
        }

        return $items;
    }

    /**
     * Retourne les directives globales appliquées dans `gapp/project.yaml`.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getProjectDirectives(): array
    {
        $project = $this->yamlRepo->getProject();
        $directives = is_array($project['directives'] ?? null) ? $project['directives'] : [];
        return $this->formatAppliedDirectivesMap('project', 0, $directives, true);
    }

    /**
     * @return array<string, mixed>
     * @throws BlException
     */
    public function getModelWorkspace(int $eModelId): array
    {
        $modelEntry = $this->yamlRepo->findModelById($eModelId);
        if (!$modelEntry) {
            throw new BlException(__('Entité YAML introuvable (:id).', ['id' => $eModelId]));
        }

        $analyzer = app(CrudCustomizationAnalyzerService::class);

        $sortedFields = $modelEntry['fields'];
        usort($sortedFields, static function (array $a, array $b): int {
            $orderA = (int) ($a['directives']['display_order'] ?? $a['field_order'] ?? 9999);
            $orderB = (int) ($b['directives']['display_order'] ?? $b['field_order'] ?? 9999);
            return [$orderA, $a['id']] <=> [$orderB, $b['id']];
        });

        $fields = array_map(
            fn (array $f): array => $this->formatField($f, $modelEntry, $analyzer),
            $sortedFields
        );

        $entityMetadata = $this->formatAppliedDirectivesMap(
            'entity',
            (int) $modelEntry['id'],
            $modelEntry['entity_directives'],
            true
        );

        $relationships = [];
        foreach (($modelEntry['schema']['relations'] ?? []) as $relKey => $relDef) {
            if (!is_array($relDef)) {
                continue;
            }
            $relType = (string) ($relDef['type'] ?? '');
            $isVirtual = in_array($relType, ['ManyToMany', 'HasMany', 'HasManyPolymorphic', 'Polymorphic'], true);
            $matchingField = null;
            foreach ($modelEntry['fields'] as $f) {
                if (($f['relation'] ?? null) === $relKey) {
                    $matchingField = $f;
                    break;
                }
            }
            $relDirs = $isVirtual
                ? ($modelEntry['relations_directives'][$relKey] ?? [])
                : ($modelEntry['attributes_directives'][$relDef['column_name'] ?? ''] ?? []);
            $relFieldId = (int) ($matchingField['id'] ?? 0);

            $relationships[] = [
                'id' => $relFieldId,
                'key' => (string) $relKey,
                'name' => (string) ($relDef['field_name'] ?? $relKey),
                'type' => $relType,
                'direction' => in_array($relType, ['HasMany', 'HasManyPolymorphic'], true) ? 'entrante' : 'sortante',
                'related_model' => (string) ($relDef['target'] ?? '—'),
                'column_name' => (string) ($relDef['column_name'] ?? ''),
                'through' => (string) ($relDef['through'] ?? ''),
                'edit_has_many' => (($relDirs['display'] ?? null) === 'relation_manager_tab'),
                'directives' => $this->formatAppliedDirectivesMap('relation', $relFieldId, is_array($relDirs) ? $relDirs : [], false),
            ];
        }

        return [
            'model' => [
                'id' => (int) $modelEntry['id'],
                'name' => (string) $modelEntry['name'],
                'table_name' => (string) $modelEntry['table_name'],
                'reference' => (string) $modelEntry['reference'],
                'icone' => (string) ($modelEntry['entity_directives']['icon'] ?? 'fa-table'),
                'icon_model' => (string) ($modelEntry['entity_directives']['icon'] ?? ''),
                'is_pivot_table' => (bool) $modelEntry['is_pivot_table'],
                'description' => (string) ($modelEntry['entity_directives']['description'] ?? ''),
                'package_id' => (int) $modelEntry['package_id'],
                'package_name' => (string) $modelEntry['package_name'],
                'generation_mode' => $this->resolveGenerationMode($modelEntry),
                'storage_driver' => (string) ($modelEntry['storage_driver'] ?? 'sql'),
                'schema_file' => "gapp/schemas/{$modelEntry['package_name']}/{$modelEntry['name']}.schema.yaml",
                'entity_file' => "gapp/entities/{$modelEntry['package_name']}/{$modelEntry['name']}.yaml",
            ],
            'fields' => $fields,
            'model_metadata' => $entityMetadata,
            'relationships' => $relationships,
            'project_metadata' => $this->getProjectDirectives(),
            'directive_options' => $this->directiveOptionsService->resolveForModel($modelEntry),
            'audit' => $analyzer->inspectModel($modelEntry),
        ];
    }

    /**
     * @param array<string, mixed> $fieldEntry
     * @param array<string, mixed> $modelEntry
     * @return array<string, mixed>
     */
    protected function formatField(array $fieldEntry, array $modelEntry, CrudCustomizationAnalyzerService $analyzer): array
    {
        $dirs = is_array($fieldEntry['directives'] ?? null) ? $fieldEntry['directives'] : [];
        $hiddenOn = is_array($dirs['hidden_on'] ?? null) ? $dirs['hidden_on'] : [];
        $inForm = !in_array('create', $hiddenOn, true) || !in_array('edit', $hiddenOn, true);

        $toggles = [
            'table_visible' => (bool) ($dirs['table_visible'] ?? false),
            'in_form' => $inForm,
            'sortable' => (bool) ($dirs['sortable'] ?? false),
            'filterable' => (bool) ($dirs['filterable'] ?? false),
            'required' => (bool) ($dirs['required'] ?? false),
        ];

        $scope = !empty($fieldEntry['is_relation']) ? 'relation' : 'attribute';

        return [
            'id' => (int) $fieldEntry['id'],
            'key' => (string) $fieldEntry['key'],
            'is_relation' => (bool) ($fieldEntry['is_relation'] ?? false),
            'scope' => $scope,
            'reference' => (string) $fieldEntry['reference'],
            'name' => (string) $fieldEntry['name'],
            'column_name' => (string) $fieldEntry['column_name'],
            'translated_label' => $this->resolveTranslatedLabel($modelEntry, $fieldEntry),
            'data_type' => (string) $fieldEntry['data_type'],
            'default_value' => $fieldEntry['default_value'],
            'db_primaryKey' => (bool) $fieldEntry['db_primaryKey'],
            'db_nullable' => (bool) $fieldEntry['db_nullable'],
            'db_unique' => (bool) $fieldEntry['db_unique'],
            'display_order' => (int) ($dirs['display_order'] ?? $fieldEntry['field_order'] ?? 0),
            'calculable' => (bool) $fieldEntry['calculable'],
            'calculable_sql' => (string) $fieldEntry['calculable_sql'],
            'description' => (string) $fieldEntry['description'],
            'custom_ui' => $analyzer->inspectFieldCustomization($fieldEntry, $modelEntry),
            'toggles' => $toggles,
            'metadata' => $this->formatAppliedDirectivesMap($scope, (int) $fieldEntry['id'], $dirs, false),
        ];
    }

    /**
     * @param array<string, mixed> $directivesMap
     * @return array<int, array<string, mixed>>
     */
    protected function formatAppliedDirectivesMap(string $scope, int $targetId, array $directivesMap, bool $withRaw): array
    {
        $items = [];
        foreach ($directivesMap as $slug => $value) {
            $slugStr = (string) $slug;
            $def = $this->yamlRepo->findDirectiveDefinition($scope, $slugStr)
                ?? ($scope === 'relation' ? $this->yamlRepo->findDirectiveDefinition('attribute', $slugStr) : null)
                ?? ($scope === 'attribute' ? $this->yamlRepo->findDirectiveDefinition('relation', $slugStr) : null);

            $defId = (int) ($def['id'] ?? 999);
            $type = (string) ($def['type'] ?? (is_bool($value) ? 'Boolean' : (is_int($value) ? 'Integer' : (is_array($value) ? 'Json' : 'String'))));
            $appliedId = $this->yamlRepo->encodeAppliedId($scope, $targetId, $defId);

            $payload = [
                'id' => $appliedId,
                'definition_id' => $defId,
                'definition_reference' => $slugStr,
                'slug' => $slugStr,
                'scope' => (string) ($def['scope'] ?? $scope),
                'title_fr' => (string) ($def['title_fr'] ?? $slugStr),
                'type' => $type,
                'groupe' => (string) ($def['category'] ?? 'Autre'),
                'value' => $value,
                'value_preview' => $this->formatDirectivePreview($type, $value),
                'is_implemented' => (bool) ($def['is_implemented'] ?? false),
            ];
            if ($withRaw) {
                $payload['value_raw'] = is_array($value)
                    ? json_encode($value, JSON_UNESCAPED_UNICODE)
                    : $value;
            }
            $items[] = $payload;
        }

        return $items;
    }

    /**
     * @param array<string, mixed> $modelEntry
     */
    protected function resolveGenerationMode(array $modelEntry): string
    {
        if (!empty($modelEntry['is_pivot_table'])) {
            return 'none';
        }
        $mode = trim((string) ($modelEntry['entity_directives']['generation'] ?? ''));
        return $mode !== '' ? $mode : 'business_only';
    }

    /**
     * @param array<string, mixed> $modelEntry
     * @param array<string, mixed> $fieldEntry
     */
    protected function resolveTranslatedLabel(array $modelEntry, array $fieldEntry): string
    {
        $pkg = (string) $modelEntry['package_name'];
        $modelCamel = lcfirst((string) $modelEntry['name']);
        $fieldName = (string) $fieldEntry['name'];

        $langKey = "{$pkg}::{$modelCamel}.{$fieldName}";
        if (Lang::has($langKey)) {
            $tr = __($langKey);
            if (is_string($tr) && $tr !== $langKey) {
                return ucfirst($tr);
            }
        }

        return ucfirst(str_replace('_', ' ', Str::snake($fieldName)));
    }

    protected function formatDirectivePreview(string $type, mixed $value): string
    {
        if ($type === 'Boolean') {
            return $value ? 'Oui' : 'Non';
        }
        if (is_array($value)) {
            return Str::limit((string) json_encode($value, JSON_UNESCAPED_UNICODE), 70);
        }
        if ($value === null || $value === '') {
            return '—';
        }

        return Str::limit((string) $value, 70);
    }
}
