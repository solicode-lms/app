<?php

namespace Modules\PkgGapp\Services;

use Modules\Core\App\Exceptions\BlException;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgGapp\Models\EDataField;
use Modules\PkgGapp\Models\EMetadataDefinition;
use Modules\PkgGapp\Models\EMetadatum;
use Modules\PkgGapp\Models\EModel;
use Modules\PkgGapp\Models\EPackage;
use Modules\PkgGapp\Services\Traits\GappStudio\GappStudioCliTrait;
use Modules\PkgGapp\Services\Traits\GappStudio\GappStudioMutationTrait;

/**
 * Orchestrateur métier de Gapp Studio V2 (catalogue, workspace consolidé, 97 métadonnées, CLI unitaire & batch).
 */
class GappStudioService
{
    use GappStudioMutationTrait;
    use GappStudioCliTrait;

    public const QUICK_FIELD_BOOLEANS = ['displayInTable', 'displayInForm', 'sortable', 'filterable', 'required'];
    public const ALLOWED_GENERATION_MODES = ['business_only', 'full_crud', 'embedded_crud', 'none'];
    public const ALLOWED_CLI_ACTIONS = ['meta:status', 'meta:export', 'make:crud'];

    public function canAccessStudio(User $user): bool
    {
        return $user->hasAnyRole(['root', Role::GAPP_ROLE, Role::ADMIN_ROLE]);
    }

    public function canExecuteCli(User $user): bool
    {
        return $user->hasAnyRole(['root', Role::GAPP_ROLE]);
    }

    /**
     * Retourne l'arborescence EPackage -> EModel enrichie des indicateurs d'audit et generationMode.
     *
     * @return array<int, array<string, mixed>>
     */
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
                    'unlocked_count' => count($audit['unlocked_base_files'] ?? []),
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

    /**
     * Retourne la configuration des onglets UI (labels, accents, descriptions) pour Field et Model.
     *
     * @return array<string, mixed>
     */
    public function getUiTabsConfig(): array
    {
        $uiConfig = require __DIR__ . '/../App/Data/metadata_ui_tabs.php';

        return [
            'field_tabs' => $uiConfig['field_tabs'] ?? [],
            'model_tabs' => $uiConfig['model_tabs'] ?? [],
        ];
    }

    /**
     * Retourne le catalogue complet des définitions (field + model) enrichi de leur guide V3,
     * de l'onglet fonctionnel UX (`ui_tab`) et de la clé d'illustration SVG (`svg_key`).
     *
     * @return array<int, array<string, mixed>>
     */
    public function getDefinitionsCatalog(): array
    {
        $guideService = app(MetadataGuideService::class);
        $uiConfig = require __DIR__ . '/../App/Data/metadata_ui_tabs.php';

        return EMetadataDefinition::query()
            ->orderByRaw("LOWER(COALESCE(groupe, '')) ASC")
            ->orderBy('reference')
            ->get()
            ->map(function (EMetadataDefinition $def) use ($guideService, $uiConfig): array {
                $guide = $guideService->getGuideForDefinition($def);
                $scope = strtolower((string) $def->scope);
                $type = ucfirst(strtolower((string) $def->type));
                $tabInfo = $this->resolveUiTab($def, $scope, $uiConfig);
                $bespoke = $uiConfig['bespoke_svg_refs'] ?? [];

                return [
                    'id' => (int) $def->id,
                    'reference' => (string) $def->reference,
                    'name' => (string) $def->name,
                    'scope' => $scope,
                    'type' => $type,
                    'groupe' => (string) ($def->groupe ?: 'Autre'),
                    'ui_tab' => $tabInfo['key'],
                    'ui_tab_label' => $tabInfo['label'],
                    'ui_tab_order' => $tabInfo['order'],
                    'ui_tab_accent' => $tabInfo['accent'],
                    'svg_key' => in_array((string) $def->reference, $bespoke, true) ? (string) $def->reference : '',
                    'default_value' => $def->default_value,
                    'description' => (string) ($guide['description'] ?? ''),
                    'aide_saisie' => (string) ($guide['aide_saisie'] ?? ''),
                    'example_value' => (string) ($guide['example_value'] ?? ''),
                    'supported_v3' => (bool) ($guide['supported_v3'] ?? false),
                ];
            })
            ->values()
            ->all();
    }

    /**
     * Associe chaque définition à un onglet UX consolidé sans modifier `e_metadata_definitions.groupe`.
     *
     * @param array<string, mixed> $uiConfig
     * @return array{key: string, label: string, order: int, accent: string}
     */
    protected function resolveUiTab(EMetadataDefinition $def, string $scope, array $uiConfig): array
    {
        $ref = (string) $def->reference;
        $rawGroup = strtolower((string) ($def->groupe ?: 'general'));

        if ($scope === 'model') {
            $tabs = $uiConfig['model_tabs'];
            $key = $uiConfig['model_ref_overrides'][$ref]
                ?? match (true) {
                    str_contains($rawGroup, 'viewform') || $rawGroup === 'form' => 'form',
                    str_contains($rawGroup, 'viewshow') => 'show',
                    str_contains($rawGroup, 'table') || $rawGroup === 'index' => 'table',
                    default => 'identity',
                };
            $meta = $tabs[$key] ?? $tabs['identity'];
            return ['key' => $key, 'label' => $meta['label'], 'order' => $meta['order'], 'accent' => $meta['accent']];
        }

        $tabs = $uiConfig['field_tabs'];
        $key = $uiConfig['field_ref_overrides'][$ref]
            ?? match (true) {
                $rawGroup === 'relations' => 'relations',
                $rawGroup === 'viewshowfield' => 'show',
                in_array($rawGroup, ['tables', 'table', 'viewtablefield', 'filter', 'display'], true) => 'table',
                default => 'form',
            };
        $meta = $tabs[$key] ?? $tabs['form'];

        return ['key' => $key, 'label' => $meta['label'], 'order' => $meta['order'], 'accent' => $meta['accent']];
    }

    /**
     * Retourne la fiche de travail consolidée d'un EModel (champs SQL + toggles, métadonnées entité, relations, audit).
     *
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
        $audit = $analyzer->inspectModel($model);

        $fields = $model->eDataFields
            ->sortBy(static fn (EDataField $f) => [(int) ($f->displayOrder ?? $f->getOrder() ?? 9999), (int) $f->id])
            ->values()
            ->map(function (EDataField $field) use ($fieldService, $analyzer, $guideService): array {
                $serialized = $fieldService->serializeItem($field);
                $toggles = [];
                foreach (self::QUICK_FIELD_BOOLEANS as $key) {
                    $toggles[$key] = $this->resolveFieldBooleanMetadata($field, $key);
                }

                $fieldMeta = $field->eMetadata->map(static function (EMetadatum $m) use ($guideService): array {
                    $def = $m->eMetadataDefinition;
                    $guide = $def ? $guideService->getGuideForDefinition($def) : null;
                    return [
                        'id' => (int) $m->id,
                        'definition_id' => (int) $m->e_metadata_definition_id,
                        'definition_reference' => (string) ($def?->reference ?? ''),
                        'type' => ucfirst(strtolower((string) ($def?->type ?? 'String'))),
                        'groupe' => (string) ($def?->groupe ?? 'Autre'),
                        'value' => $m->getValue(),
                        'supported_v3' => (bool) ($guide['supported_v3'] ?? false),
                    ];
                })->values()->all();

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
                    'metadata' => $fieldMeta,
                ];
            })->all();

        $modelMetadata = $model->eMetadata->map(static function (EMetadatum $m) use ($guideService): array {
            $def = $m->eMetadataDefinition;
            $guide = $def ? $guideService->getGuideForDefinition($def) : null;
            return [
                'id' => (int) $m->id,
                'definition_id' => (int) $m->e_metadata_definition_id,
                'definition_reference' => (string) ($def?->reference ?? ''),
                'type' => ucfirst(strtolower((string) ($def?->type ?? 'String'))),
                'groupe' => (string) ($def?->groupe ?? 'Autre'),
                'value' => $m->getValue(),
                'value_raw' => $m->value_json ?? $m->value_text ?? $m->value_string ?? $m->value_enum ?? $m->value_integer ?? $m->value_boolean,
                'supported_v3' => (bool) ($guide['supported_v3'] ?? false),
            ];
        })->values()->all();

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
            'audit' => $audit,
        ];
    }

    protected function resolveGenerationMode(EModel $model): string
    {
        $meta = $model->eMetadata->first(
            static fn (EMetadatum $m): bool => $m->eMetadataDefinition?->reference === 'generationMode'
        );
        $val = (string) ($meta?->value_string ?? '');

        return in_array($val, self::ALLOWED_GENERATION_MODES, true) ? $val : 'business_only';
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
