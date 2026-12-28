<?php

namespace Modules\PkgGapp\Services\VsDirectives;

use Modules\Core\App\Exceptions\BlException;
use Modules\PkgGapp\Services\CatalogueDirectiveService;
use Modules\PkgGapp\Services\GappAppliedDirectiveService;
use Modules\PkgGapp\Services\GappAttributeService;
use Modules\PkgGapp\Services\GappRelationService;

/**
 * Moteur de validation typée, options contextuelles et métadonnées visuelles (SVG & Catégories)
 * pour VS Directives. 100 % agnostique du support de stockage : consomme uniquement les Services CRUD Native.
 */
class DirectiveValidationService
{
    public const SVG_MAP = [
        'generation' => 'meta-generationMode',
        'icon' => 'meta-iconModel',
        'hidden_in_menu' => 'meta-displayInSideBar',
        'form_mode' => 'meta-editOnFullScreen',
        'views' => 'meta-displayInTable',
        'default_view' => 'meta-displayInTable',
        'table_column_groups' => 'meta-viewFormGroups',
        'sections' => 'meta-viewFormGroups',
        'tabs' => 'meta-viewFormSections',
        'show_sections' => 'meta-viewShowGroups',
        'show_tabs' => 'meta-viewShowSections',
        'custom_actions' => 'meta-indexActions',
        'quick_tabs' => 'meta-indexActions',
        'table_visible' => 'meta-displayInTable',
        'sortable' => 'meta-sortable',
        'filterable' => 'meta-filterable',
        'required' => 'meta-required',
        'validation' => 'meta-validation',
        'placeholder' => 'meta-placeholder',
        'default_value' => 'meta-defaultValue',
        'col_span' => 'meta-inputMdWidth',
        'display_order' => 'meta-displayOrder',
        'badge_colors' => 'meta-badge',
        'badge_icons' => 'meta-badge',
        'format' => 'meta-badge',
        'align' => 'meta-alignment',
        'width' => 'meta-columnWidth',
        'readonly_on' => 'meta-readOnly',
        'hidden_on' => 'meta-hidden',
        'visible_when' => 'meta-dynamicFieldVisibility',
        'options_source' => 'meta-dynamicDropdown',
        'computed' => 'meta-computedTargets',
        'data_scope' => 'meta-scopeDataByRole',
        'editable_for' => 'meta-editableByRoles',
        'persist_on_create' => 'meta-persistInLocalStorageOnCreate',
        'display' => 'meta-editHasMany',
        'label' => 'meta-metaLabel',
        'locale' => 'meta-metaLabel',
    ];

    public const STATIC_OPTIONS = [
        'generation' => ['ui' => 'chips_single', 'values' => ['full_crud', 'embedded_crud', 'business_only', 'none']],
        'storage_driver' => ['ui' => 'chips_single', 'values' => ['sql', 'yaml']],
        'form_mode' => ['ui' => 'chips_single', 'values' => ['modal', 'fullscreen', 'drawer', 'page']],
        'views' => ['ui' => 'chips_multi', 'values' => ['table', 'widgets', 'cards', 'kanban', 'calendar']],
        'default_view' => ['ui' => 'chips_single', 'values' => ['table', 'widgets', 'cards', 'kanban']],
        'save_and_create_another' => ['ui' => 'chips_single', 'values' => ['close', 'edit', 'create_another']],
        'col_span' => ['ui' => 'chips_single', 'values' => ['3', '4', '6', '8', '12']],
        'hidden_on' => ['ui' => 'chips_multi', 'values' => ['create', 'edit', 'view', 'table', 'export']],
        'readonly_on' => ['ui' => 'chips_multi', 'values' => ['create', 'edit']],
        'align' => ['ui' => 'chips_single', 'values' => ['left', 'center', 'right']],
        'format' => ['ui' => 'chips_single', 'values' => ['badge', 'currency', 'date', 'image', 'boolean', 'progress']],
        'widget' => ['ui' => 'chips_single', 'values' => ['text', 'textarea', 'richtext', 'select', 'toggle', 'date', 'email', 'url', 'password']],
        'display' => ['ui' => 'chips_single', 'values' => ['searchable_select', 'tags', 'repeater_table', 'relation_manager_tab']],
    ];

    public function __construct(
        private readonly CatalogueDirectiveService $catalogueService,
        private readonly GappAttributeService $attributeService,
        private readonly GappRelationService $relationService,
        private readonly GappAppliedDirectiveService $appliedDirectiveService,
    ) {
    }

    /**
     * Enrichit tout le catalogue de directives avec `svg_key`, `category_group` et contrôle UI.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getEnrichedCatalogue(?int $entityId = null): array
    {
        return $this->catalogueService->all()
            ->map(fn ($item) => $this->enrichDefinition($item->toArray(), $entityId))
            ->values()
            ->all();
    }

    /**
     * @param array<string, mixed> $def
     * @return array<string, mixed>
     */
    public function enrichDefinition(array $def, ?int $entityId = null): array
    {
        $slug = (string) ($def['slug'] ?? '');
        $type = (string) ($def['type'] ?? 'String');
        $scope = (string) ($def['scope'] ?? 'attribute');
        $rawCat = (string) ($def['category'] ?? '');

        $uiInfo = $this->resolveUiControl($slug, $type, $entityId);

        return array_merge($def, [
            'svg_key' => $this->mapSvgKey($slug, $type),
            'category_group' => $this->normalizeCategoryGroup($scope, $rawCat, $slug),
            'value_ui' => $uiInfo['ui'],
            'value_options' => $uiInfo['options'],
        ]);
    }

    /**
     * Valide strictement la valeur d'une directive avant persistance via `GappAppliedDirectiveService`.
     */
    public function validateValue(int $catalogueDirectiveId, mixed $value, ?int $entityId = null): mixed
    {
        $def = $this->catalogueService->find($catalogueDirectiveId);
        if (!$def) {
            throw new BlException(__('Directive catalogue introuvable (:id).', ['id' => $catalogueDirectiveId]));
        }

        $type = (string) ($def['type'] ?? 'String');
        $slug = (string) ($def['slug'] ?? '');

        if ($type === 'Boolean') {
            if (is_bool($value)) {
                return $value;
            }
            $low = strtolower(trim((string) $value));
            if (in_array($low, ['1', 'true', 'oui', 'yes'], true)) {
                return true;
            }
            if (in_array($low, ['0', 'false', 'non', 'no'], true)) {
                return false;
            }
            throw new BlException(__('La directive :slug attend un booléen (true/false).', ['slug' => $slug]));
        }

        if ($type === 'Integer') {
            if (!is_numeric($value)) {
                throw new BlException(__('La directive :slug attend un entier.', ['slug' => $slug]));
            }
            return (int) $value;
        }

        if ($type === 'Json') {
            if (is_array($value)) {
                return $value;
            }
            $str = trim((string) $value);
            if ($str === '') {
                return [];
            }
            $decoded = json_decode($str, true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                throw new BlException(__('JSON invalide pour :slug : :err', [
                    'slug' => $slug,
                    'err' => json_last_error_msg(),
                ]));
            }
            return $decoded;
        }

        $strVal = trim((string) $value);
        if (isset(self::STATIC_OPTIONS[$slug]) && self::STATIC_OPTIONS[$slug]['ui'] === 'chips_single' && $strVal !== '') {
            if (!in_array($strVal, self::STATIC_OPTIONS[$slug]['values'], true)) {
                throw new BlException(__('Valeur « :val » non autorisée pour :slug.', [
                    'val' => $strVal,
                    'slug' => $slug,
                ]));
            }
        }

        return $strVal;
    }

    public function mapSvgKey(string $slug, string $type): string
    {
        if (isset(self::SVG_MAP[$slug])) {
            return self::SVG_MAP[$slug];
        }

        return match ($type) {
            'Boolean' => 'arch-boolean',
            'Integer', 'Float' => 'arch-number',
            'Json', 'Object' => 'arch-json',
            default => 'arch-text',
        };
    }

    public function normalizeCategoryGroup(string $scope, string $rawCategory, string $slug): string
    {
        if ($scope === 'relation') {
            return 'relations';
        }
        $low = strtolower($rawCategory . ' ' . $slug);
        if (preg_match('/table|col|sort|filter|badge|view|inline|search|per_page|quick_tab|align|width|format/', $low)) {
            return 'tableau';
        }
        if (preg_match('/form|input|widget|span|placeholder|help|section|tab|hidden|readonly|visible_when|default|persist/', $low)) {
            return 'formulaire';
        }
        if (preg_match('/valid|req|scope|perm|audit|pii|role|auth|computed|on_change|confirm|transform/', $low)) {
            return 'validation';
        }
        if (preg_match('/show|detail/', $low)) {
            return 'detail';
        }

        return 'identite';
    }

    /**
     * @return array{ui: string, options: array<int, string>}
     */
    protected function resolveUiControl(string $slug, string $type, ?int $entityId): array
    {
        if ($type === 'Boolean') {
            return ['ui' => 'boolean', 'options' => ['true', 'false']];
        }
        if (isset(self::STATIC_OPTIONS[$slug])) {
            return ['ui' => self::STATIC_OPTIONS[$slug]['ui'], 'options' => self::STATIC_OPTIONS[$slug]['values']];
        }
        if ($entityId && in_array($slug, ['record_title_field', 'auto_slug_from'], true)) {
            $cols = $this->attributeService->all()
                ->filter(static fn ($a) => (int) ($a['gapp_entity_id'] ?? 0) === $entityId)
                ->pluck('name')
                ->filter()
                ->values()
                ->all();
            return ['ui' => 'select', 'options' => $cols];
        }
        if ($entityId && $slug === 'table_column_group') {
            $dir = $this->appliedDirectiveService->all()
                ->first(static fn ($d) => (int) ($d['gapp_entity_id'] ?? 0) === $entityId && ($d['reference'] ?? '') === 'entity.table_column_groups');
            $decoded = $dir ? json_decode((string) ($dir['value'] ?? ''), true) : null;
            if (is_array($decoded)) {
                return ['ui' => 'select', 'options' => array_keys($decoded)];
            }
        }
        if ($type === 'Json') {
            return ['ui' => 'json', 'options' => []];
        }

        return ['ui' => 'text', 'options' => []];
    }
}
