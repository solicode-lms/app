<?php

namespace Modules\Core\Services\Traits;

use BadMethodCallException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Modules\Core\Services\ViewStateService;

/**
 * Trait de compatibilité V1 -> V3 pour `Base3Service`.
 *
 * Toutes les méthodes de ce trait sont ajoutées uniquement pour assurer la compatibilité
 * lorsqu'un contrôleur ou une vue V1 (`AdminController`, `_edit`, `_show`) appelle un service V3.
 *
 * @internal Compatibilité V1 -> V3
 */
trait V1CompatibilityTrait
{
    /**
     * Retourne l'intervalle optionnel de rafraîchissement TableUI (compatibilité V1 `BaseService`).
     *
     * @internal Compatibilité V1 -> V3
     */
    public function getTableRefreshInterval(): ?int
    {
        // Compatibilité V1 -> V3 : propriété optionnelle héritée des tableaux V1
        return property_exists($this, 'tableRefreshInterval') ? $this->tableRefreshInterval : null;
    }

    /**
     * Prépare les données d'index au format attendu par les contrôleurs V1
     * (`index`, `dataForEditView`, `dataForShowView`) et transmet le pont V3 préfixé.
     *
     * @internal Compatibilité V1 -> V3
     *
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     */
    public function prepareDataForIndexView(array $params = []): array
    {
        // Compatibilité V1 -> V3 : lecture ponctuelle du ViewState V1 s'il est initialisé par le parent
        $v1ViewState = app()->bound(ViewStateService::class) ? app(ViewStateService::class) : null;
        $scope = $v1ViewState ? $v1ViewState->getScopeVariables($this->modelName) : [];
        $scopeTitles = $v1ViewState ? $v1ViewState->getScopeVariablesTitles($this->modelName) : [];
        $contextKey = $v1ViewState ? $v1ViewState->getContextKey() : null;

        $explicitFilters = is_array($params['filters'] ?? null) ? $params['filters'] : [];
        $effectiveFilters = array_merge($scope, $explicitFilters);
        $perPage = (int) ($params['per_page'] ?? $this->paginationLimit);

        $paginator = $this->paginateStateless(
            array_merge($params, ['filters' => $effectiveFilters]),
            $perPage
        );

        $initialData = $paginator->getCollection()
            ->map(fn ($item) => $this->serializeItem($item))
            ->values()
            ->all();

        $initialMeta = [
            'current_page' => $paginator->currentPage(),
            'last_page' => $paginator->lastPage(),
            'per_page' => $paginator->perPage(),
            'total' => $paginator->total(),
            'from' => $paginator->firstItem() ?? 0,
            'to' => $paginator->lastItem() ?? 0,
        ];

        $stats = $this->getIndexStats();
        $total = $this->count();
        $filters = $this->getFieldsFilterable();
        $instance = $this->createInstance($scope);
        $viewTypes = $this->getViewTypes();
        $viewType = $viewTypes[0]['type'] ?? 'table';
        $partialViewName = $this->getPartialViewName($viewType);
        $inlineFields = $this->getInlineFieldsEditable();
        $editableFields = $this->getFieldsEditable();

        $singular = $this->modelName;
        $plural = Str::plural($singular);
        $user = Auth::user();

        // Compatibilité V1 -> V3 : permissions au format V1 (clé action-entité) et V3 (create/edit/destroy/show)
        $v1Permissions = [
            "edit-{$singular}" => (bool) $user?->can("edit-{$singular}"),
            "destroy-{$singular}" => (bool) $user?->can("destroy-{$singular}"),
            "show-{$singular}" => (bool) $user?->can("show-{$singular}"),
        ];

        $v3Permissions = [
            'create' => (bool) $user?->can("create-{$singular}"),
            'edit' => (bool) $user?->can("edit-{$singular}"),
            'destroy' => (bool) $user?->can("destroy-{$singular}"),
            'show' => (bool) $user?->can("show-{$singular}"),
            'import' => (bool) $user?->can("import-{$singular}"),
            'export' => (bool) $user?->can("export-{$singular}"),
        ];

        $permissionsByItem = ['update' => [], 'delete' => [], 'view' => []];
        foreach ($paginator->getCollection() as $item) {
            foreach (['update', 'delete', 'view'] as $ability) {
                $permissionsByItem[$ability][$item->id] = Gate::check($ability, $item);
            }
        }

        // Compatibilité V1 -> V3 : précharge les entités parentes liées au scope pour les modales V3
        $relationData = [];
        foreach ($this->model->manyToOne ?? [] as $relConfig) {
            $foreignKey = $relConfig['foreign_key'] ?? null;
            $modelClass = $relConfig['model'] ?? null;
            $relation = $relConfig['relation'] ?? null;
            if (
                $foreignKey && $modelClass && $relation
                && array_key_exists($foreignKey, $scope)
                && $scope[$foreignKey] !== null && $scope[$foreignKey] !== ''
                && class_exists($modelClass)
            ) {
                $relationData[Str::plural($relation)] = $modelClass::query()
                    ->where('id', $scope[$foreignKey])
                    ->get();
            }
        }

        $compactValue = [
            "{$singular}_viewTypes" => $viewTypes,
            "{$singular}_viewType" => $viewType,
            "{$plural}_data" => $paginator,
            "{$plural}_stats" => $stats,
            "{$plural}_total" => $total,
            "{$plural}_filters" => $filters,
            "{$singular}_instance" => $instance,
            "{$singular}_title" => $this->title,
            'contextKey' => $contextKey,
            "{$plural}_permissions" => $v1Permissions,
            "{$plural}_permissionsByItem" => $permissionsByItem,
            'scopeVariables' => $scopeTitles,
            // Clés pont préfixées consommées par les vues _index.blade.php V3 en contexte V1
            "{$plural}_initialData" => $initialData,
            "{$plural}_initialMeta" => $initialMeta,
            "{$singular}_scope" => $scope,
            "{$singular}_permissions" => $v3Permissions,
            "{$singular}_inlineFields" => $inlineFields,
            "{$singular}_editableFields" => $editableFields,
            "{$singular}_relationData" => $relationData,
        ];

        return [
            "{$plural}_data" => $paginator,
            "{$plural}_stats" => $stats,
            "{$plural}_total" => $total,
            "{$plural}_filters" => $filters,
            "{$singular}_instance" => $instance,
            "{$singular}_viewType" => $viewType,
            "{$singular}_viewTypes" => $viewTypes,
            "{$singular}_partialViewName" => $partialViewName,
            'contextKey' => $contextKey,
            "{$singular}_compact_value" => $compactValue,
            "{$plural}_permissions" => $v1Permissions,
            "{$plural}_permissionsByItem" => $permissionsByItem,
        ];
    }

    /**
     * Redirige les anciens appels V1 nommés par entité (ex: `getResourceStats()`) vers V3.
     *
     * @internal Compatibilité V1 -> V3
     *
     * @param array<int, mixed> $arguments
     */
    public function __call(string $method, array $arguments): mixed
    {
        // Compatibilité V1 -> V3 : alias dynamique get<StudlyModel>Stats() -> getIndexStats()
        $expectedStatsMethod = 'get' . Str::studly($this->modelName) . 'Stats';
        if (strcasecmp($method, $expectedStatsMethod) === 0) {
            return $this->getIndexStats();
        }

        throw new BadMethodCallException(sprintf('Method %s::%s does not exist.', static::class, $method));
    }
}
