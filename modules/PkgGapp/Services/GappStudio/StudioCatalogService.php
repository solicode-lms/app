<?php

namespace Modules\PkgGapp\Services\GappStudio;

use Illuminate\Support\Str;
use Modules\Core\App\Exceptions\BlException;
use Modules\PkgGapp\Models\EDataField;
use Modules\PkgGapp\Models\EMetadataDefinition;
use Modules\PkgGapp\Models\EMetadatum;
use Modules\PkgGapp\Models\EModel;
use Modules\PkgGapp\Models\EPackage;
use Modules\PkgGapp\Services\CrudCustomizationAnalyzerService;
use Modules\PkgGapp\Services\EDataFieldService;
use Modules\PkgGapp\Services\MetadataGuideService;

/**
 * Lecture et consolidation du catalogue Package -> Modèle -> Champs -> Définitions (SSOT e_metadata_definitions).
 */
class StudioCatalogService
{
    public const QUICK_FIELD_BOOLEANS = ['displayInTable', 'displayInForm', 'sortable', 'filterable', 'required'];

    public function getCatalogTree(): array
    {
        $analyzer = app(CrudCustomizationAnalyzerService::class);
        $packages = EPackage::query()
            ->with(['eModels' => static fn ($q) => $q->orderBy('name'), 'eModels.eMetadata.eMetadataDefinition'])
            ->orderBy('name')
            ->get();

        return $packages->map(function (EPackage $pkg) use ($analyzer): array {
            $pkgStats = $analyzer->inspectPackage($pkg);
            $models = $pkg->eModels->map(function (EModel $model) use ($analyzer): array {
                $audit = $analyzer->inspectModel($model);
                return [
                    'id' => (int) $model->id,
                    'name' => (string) $model->name,
                    'table_name' => (string) $model->table_name,
                    'reference' => (string) $model->reference,
                    'icone' => (string) ($model->icone ?: $model->getIcone()),
                    'gapp_mode' => $audit['gapp_mode'],
                    'gapp_version' => $audit['gapp_version'],
                    'generation_mode' => $this->resolveGenerationMode($model),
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
            })->values()->all();

            return array_merge([
                'id' => (int) $pkg->id,
                'name' => (string) $pkg->name,
                'reference' => (string) $pkg->reference,
                'models' => $models,
            ], $pkgStats);
        })->values()->all();
    }

    public function getUiTabsConfig(): array
    {
        $uiConfig = require __DIR__ . '/../../App/Data/metadata_ui_tabs.php';

        return [
            'field_tabs' => $uiConfig['field_tabs'] ?? [],
            'model_tabs' => $uiConfig['model_tabs'] ?? [],
            'field_subgroups' => $uiConfig['field_subgroups'] ?? [],
            'model_subgroups' => $uiConfig['model_subgroups'] ?? [],
        ];
    }

    public function getDefinitionsCatalog(): array
    {
        $guideService = app(MetadataGuideService::class);
        $uiConfig = require __DIR__ . '/../../App/Data/metadata_ui_tabs.php';
        $bespoke = $uiConfig['bespoke_svg_refs'] ?? [];

        return EMetadataDefinition::query()
            ->orderByRaw("LOWER(COALESCE(groupe, '')) ASC")
            ->orderBy('reference')
            ->get()
            ->map(function (EMetadataDefinition $def) use ($guideService, $uiConfig, $bespoke): array {
                $guide = $guideService->getGuideForDefinition($def);
                $scope = strtolower((string) $def->scope);
                $tabInfo = $this->resolveTabAndSubgroup($def, $scope, $uiConfig);

                return [
                    'id' => (int) $def->id,
                    'reference' => (string) $def->reference,
                    'name' => (string) $def->name,
                    'title_fr' => (string) $guide['title_fr'],
                    'scope' => $scope,
                    'type' => ucfirst(strtolower((string) $def->type)),
                    'groupe' => (string) ($def->groupe ?: 'Autre'),
                    'ui_tab' => $tabInfo['tab_key'],
                    'ui_tab_label' => $tabInfo['tab_label'],
                    'ui_tab_order' => $tabInfo['tab_order'],
                    'ui_tab_accent' => $tabInfo['tab_accent'],
                    'ui_subgroup' => $tabInfo['subgroup_key'],
                    'ui_subgroup_label' => $tabInfo['subgroup_label'],
                    'ui_subgroup_svg' => $tabInfo['subgroup_svg'],
                    'svg_key' => in_array((string) $def->reference, $bespoke, true) ? (string) $def->reference : '',
                    'default_value' => $def->default_value,
                    'description' => (string) $guide['description'],
                    'aide_saisie' => (string) $guide['aide_saisie'],
                    'example_value' => (string) $guide['example_value'],
                    'supported_v3' => (bool) $guide['supported_v3'],
                ];
            })
            ->values()
            ->all();
    }

    /**
     * @return array<string, mixed>
     * @throws BlException
     */
    public function getModelWorkspace(int $eModelId): array
    {
        $model = EModel::query()
            ->with([
                'ePackage',
                'eDataFields.eMetadata.eMetadataDefinition',
                'eDataFields.eRelationship',
                'eMetadata.eMetadataDefinition',
                'sourceERelationships.targetEModel',
                'targetERelationships.sourceEModel',
            ])
            ->find($eModelId);

        if (!$model) {
            throw new BlException(__('Modèle EModel introuvable (:id).', ['id' => $eModelId]));
        }

        $analyzer = app(CrudCustomizationAnalyzerService::class);
        $guideService = app(MetadataGuideService::class);
        $fieldService = app(EDataFieldService::class);

        $fields = $model->eDataFields
            ->sortBy(static fn (EDataField $f) => [(int) ($f->displayOrder ?? $f->getOrder() ?? 9999), (int) $f->id])
            ->values()
            ->map(fn (EDataField $field): array => $this->formatField($field, $fieldService, $analyzer, $guideService))
            ->all();

        $modelMetadata = $model->eMetadata->map(fn (EMetadatum $m): array => $this->formatMetadatum($m, $guideService, true))
            ->values()->all();

        $relationships = collect()
            ->merge($model->sourceERelationships->map(fn ($r) => [
                'id' => (int) $r->id,
                'name' => (string) $r->name,
                'type' => (string) $r->type,
                'direction' => 'sortante',
                'related_model' => (string) ($r->targetEModel?->name ?? '—'),
                'edit_has_many' => $this->hasEditHasManyOnModel($model, (string) $r->name),
            ]))
            ->merge($model->targetERelationships->map(fn ($r) => [
                'id' => (int) $r->id,
                'name' => (string) $r->name,
                'type' => (string) $r->type,
                'direction' => 'entrante',
                'related_model' => (string) ($r->sourceEModel?->name ?? '—'),
                'edit_has_many' => false,
            ]))
            ->values()->all();

        $iconMeta = $model->eMetadata->first(
            static fn (EMetadatum $m): bool => $m->eMetadataDefinition?->reference === 'iconModel'
        );

        return [
            'model' => [
                'id' => (int) $model->id,
                'name' => (string) $model->name,
                'table_name' => (string) $model->table_name,
                'reference' => (string) $model->reference,
                'icone' => (string) ($model->icone ?: $model->getIcone()),
                'icon_model' => (string) ($iconMeta?->value_string ?? ''),
                'is_pivot_table' => (bool) $model->is_pivot_table,
                'description' => (string) ($model->description ?? ''),
                'package_id' => (int) $model->e_package_id,
                'package_name' => (string) ($model->ePackage?->name ?? ''),
                'generation_mode' => $this->resolveGenerationMode($model),
            ],
            'fields' => $fields,
            'model_metadata' => $modelMetadata,
            'relationships' => $relationships,
            'audit' => $analyzer->inspectModel($model),
        ];
    }

    protected function formatField(EDataField $field, EDataFieldService $fieldService, CrudCustomizationAnalyzerService $analyzer, MetadataGuideService $guideService): array
    {
        $serialized = $fieldService->serializeItem($field);
        $toggles = [];
        foreach (self::QUICK_FIELD_BOOLEANS as $key) {
            $toggles[$key] = $this->resolveFieldBooleanMetadata($field, $key);
        }

        return [
            'id' => (int) $field->id,
            'reference' => (string) $field->reference,
            'name' => (string) $field->name,
            'column_name' => (string) ($field->column_name ?? ''),
            'translated_label' => (string) ($serialized['translated_label'] ?? $field->name),
            'data_type' => (string) $field->data_type,
            'default_value' => $field->default_value,
            'db_primaryKey' => (bool) $field->db_primaryKey,
            'db_nullable' => (bool) $field->db_nullable,
            'db_unique' => (bool) $field->db_unique,
            'display_order' => $serialized['displayOrder'],
            'calculable' => (bool) $field->calculable,
            'calculable_sql' => (string) ($field->calculable_sql ?? ''),
            'description' => (string) ($field->description ?? ''),
            'custom_ui' => $analyzer->inspectFieldCustomization($field),
            'toggles' => $toggles,
            'metadata' => $field->eMetadata->map(fn (EMetadatum $m): array => $this->formatMetadatum($m, $guideService, false))->values()->all(),
        ];
    }

    protected function formatMetadatum(EMetadatum $m, MetadataGuideService $guideService, bool $withRaw): array
    {
        $def = $m->eMetadataDefinition;
        $guide = $def ? $guideService->getGuideForDefinition($def) : null;
        $type = ucfirst(strtolower((string) ($def?->type ?? 'String')));
        $value = $m->getValue();
        $payload = [
            'id' => (int) $m->id,
            'definition_id' => (int) $m->e_metadata_definition_id,
            'definition_reference' => (string) ($def?->reference ?? ''),
            'title_fr' => (string) ($guide['title_fr'] ?? ($def?->reference ?? '')),
            'type' => $type,
            'groupe' => (string) ($def?->groupe ?? 'Autre'),
            'value' => $value,
            'value_preview' => $this->formatMetadatumPreview($type, $value),
            'supported_v3' => (bool) ($guide['supported_v3'] ?? false),
        ];
        if ($withRaw) {
            $payload['value_raw'] = $m->value_json ?? $m->value_text ?? $m->value_string ?? $m->value_enum ?? $m->value_integer ?? $m->value_boolean;
        }

        return $payload;
    }

    protected function formatMetadatumPreview(string $type, mixed $value): string
    {
        if ($type === 'Boolean') {
            return $value ? __('Oui') : __('Non');
        }
        if ($type === 'Json') {
            $raw = is_array($value)
                ? json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
                : (string) ($value ?? '');
            $compact = trim((string) preg_replace('/\s+/', ' ', $raw));

            return $compact !== '' ? Str::limit($compact, 90) : '—';
        }
        if ($type === 'Text' || $type === 'Object') {
            $clean = trim((string) preg_replace('/\s+/', ' ', strip_tags((string) ($value ?? ''))));

            return $clean !== '' ? Str::limit($clean, 90) : '—';
        }

        return ($value !== null && $value !== '') ? (string) $value : '—';
    }

    /**
     * @param array<string, mixed> $uiConfig
     * @return array<string, mixed>
     */
    protected function resolveTabAndSubgroup(EMetadataDefinition $def, string $scope, array $uiConfig): array
    {
        $tabs = $scope === 'model' ? ($uiConfig['model_tabs'] ?? []) : ($uiConfig['field_tabs'] ?? []);
        $subgroupsMap = $scope === 'model' ? ($uiConfig['model_subgroups'] ?? []) : ($uiConfig['field_subgroups'] ?? []);

        $tabKey = trim((string) ($def->ui_tab ?? ''));
        if ($tabKey === '' || !isset($tabs[$tabKey])) {
            $tabKey = $scope === 'model' ? 'identity' : 'form';
        }
        $tabMeta = $tabs[$tabKey] ?? reset($tabs);

        $tabSubgroups = $subgroupsMap[$tabKey] ?? [];
        $subKey = trim((string) ($def->ui_subgroup ?? ''));
        if ($subKey === '' || !isset($tabSubgroups[$subKey])) {
            $subKey = (string) array_key_first($tabSubgroups);
        }
        $subMeta = $tabSubgroups[$subKey] ?? ['label' => 'Général', 'svg' => 'sub-identite'];

        return [
            'tab_key' => $tabKey,
            'tab_label' => (string) ($tabMeta['label'] ?? $tabKey),
            'tab_order' => (int) ($tabMeta['order'] ?? 99),
            'tab_accent' => (string) ($tabMeta['accent'] ?? '#0ea5e9'),
            'subgroup_key' => $subKey,
            'subgroup_label' => (string) ($subMeta['label'] ?? $subKey),
            'subgroup_svg' => (string) ($subMeta['svg'] ?? 'sub-identite'),
        ];
    }

    protected function resolveGenerationMode(EModel $model): string
    {
        $meta = $model->eMetadata->first(
            static fn (EMetadatum $m): bool => $m->eMetadataDefinition?->reference === 'generationMode'
        );
        $val = (string) ($meta?->value_string ?? '');

        return in_array($val, StudioMetadataService::ALLOWED_GENERATION_MODES, true) ? $val : 'business_only';
    }

    protected function resolveFieldBooleanMetadata(EDataField $field, string $defReference): bool
    {
        $meta = $field->eMetadata->first(
            static fn (EMetadatum $m): bool => $m->eMetadataDefinition?->reference === $defReference
        );

        return (bool) ($meta?->value_boolean ?? false);
    }

    protected function hasEditHasManyOnModel(EModel $model, string $relationName): bool
    {
        $field = $model->eDataFields->first(static fn (EDataField $f): bool => $f->name === $relationName);

        return $field ? $this->resolveFieldBooleanMetadata($field, 'editHasMany') : false;
    }
}
