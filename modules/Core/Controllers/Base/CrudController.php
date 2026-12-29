<?php


namespace Modules\Core\Controllers\Base;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Maatwebsite\Excel\Facades\Excel;
use Modules\Core\Controllers\Traits\JsonCrudControllerTrait;
use Modules\Core\Services\UserModelFilterService;

/**
 * Contrôleur CRUD générique V3 (`gapp-ui` / Alpine.js / `iziModal`),
 * étendant `Admin3Controller` pour gérer les actions CRUD stateless,
 * la pagination JSON, les opérations groupées et l'import/export.
 *
 * @gapp-version V3
 */
class CrudController extends Admin3Controller
{
    use JsonCrudControllerTrait;

    protected string $entitySlug = '';
    protected string $viewPrefix = '';
    protected string $routePrefix = '';
    protected string $bulkIdsKey = '';
    protected string $formRequestClass = '';
    protected string $singularTranslationKey = '';
    protected string $pluralTranslationKey = '';

    /**
     * Champs autorisés comme filtres de requête sur `index()`.
     *
     * @var array<int, string>
     */
    protected array $filterableFields = [];

    /**
     * Champs pour lesquels une chaîne vide doit être normalisée en `null`.
     *
     * @var array<int, string>
     */
    protected array $nullableFields = [];

    /**
     * Champs booléens normalisés lors de `handleStore()` et `handleUpdate()`.
     *
     * @var array<int, string>
     */
    protected array $booleanFields = [];

    /**
     * Valeurs initiales renvoyées par `create()` pour le formulaire modal.
     *
     * @var array<string, mixed>
     */
    protected array $defaultFormValues = [];

    protected ?string $exportClass = null;
    protected ?string $importClass = null;

    /**
     * Retourne la vue index AdminLTE V3 (HTML) ou la réponse paginée JSON stateless.
     */
    public function index(Request $request)
    {
        $perPage = $this->extractPerPage($request);
        $hasOrdre = method_exists($this->service, 'hasOrdreColumn') && $this->service->hasOrdreColumn();
        $defaultSort = $hasOrdre ? 'ordre' : 'updated_at';
        $defaultDir = $hasOrdre ? 'asc' : 'desc';

        $search = trim((string) $request->query('search', ''));
        $urlFilters = $this->extractIndexFilters($request);
        $isAjax = $request->wantsJson() || $request->ajax();
        $isFilterPinned = false;
        $modelKey = $this->entitySlug ?: class_basename($this->service);
        $contextKey = (string) $request->query('channel', $modelKey ?: 'default');

        if (!$isAjax && Auth::check() && empty($urlFilters) && $search === '' && !$request->boolean('reset')) {
            $saved = app(UserModelFilterService::class)->getLastSavedFilter($contextKey, $modelKey);
            if (!empty($saved)) {
                if (isset($saved['__search']) && is_string($saved['__search'])) {
                    $search = trim($saved['__search']);
                    unset($saved['__search']);
                }
                $urlFilters = $saved;
                $isFilterPinned = true;
            }
        } elseif (Auth::check() && (!empty($urlFilters) || $search !== '')) {
            $isFilterPinned = app(UserModelFilterService::class)->getLastSavedFilter($contextKey, $modelKey) !== null;
        }

        $params = [
            'search' => $search,
            'sort' => (string) $request->query('sort', $defaultSort),
            'dir' => strtolower((string) $request->query('dir', $defaultDir)) === 'asc' ? 'asc' : 'desc',
            'page' => max(1, (int) $request->query('page', 1)),
            'per_page' => $perPage,
            'filters' => $urlFilters,
        ];

        $refreshInterval = method_exists($this->service, 'getTableRefreshInterval')
            ? $this->service->getTableRefreshInterval()
            : null;
        $versionHash = method_exists($this->service, 'getRefreshVersionHash')
            ? $this->service->getRefreshVersionHash($params)
            : null;

        $knownVersion = (string) $request->query('_known_version', '');
        if (($request->wantsJson() || $request->ajax()) && $knownVersion !== '' && $versionHash !== null && hash_equals($versionHash, $knownVersion)) {
            return response()->json([
                'unchanged' => true,
                'version' => $versionHash,
                'refreshInterval' => $refreshInterval,
            ]);
        }

        $paginator = $this->service->paginateStateless($params, $perPage);
        $items = $paginator->getCollection()
            ->map(fn ($entity) => $this->serializeItem($entity))
            ->values();

        $meta = $this->buildPaginationMeta($paginator);
        $permissions = $this->buildEntityPermissions($this->entitySlug);
        $permissionsByItem = $this->buildPermissionsByItem($paginator->getCollection());
        $stats = $this->buildIndexStats();
        $inlineFields = method_exists($this->service, 'getInlineFieldsEditable')
            ? $this->service->getInlineFieldsEditable()
            : [];
        $editableFields = method_exists($this->service, 'getFieldsEditable')
            ? $this->service->getFieldsEditable()
            : [];
        $viewTypes = method_exists($this->service, 'getViewTypes')
            ? $this->service->getViewTypes()
            : [];
        $viewType = (string) $request->query('view_type', $viewTypes[0]['type'] ?? 'table');
        $hasWidgetsView = collect($viewTypes)->contains(static fn ($vt) => ($vt['type'] ?? '') === 'widgets');
        $widgetViewConfig = $hasWidgetsView && method_exists($this->service, 'getWidgetViewConfig')
            ? $this->service->getWidgetViewConfig()
            : null;
        $owned = $this->resolveOwnedFormConfig();

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'data' => $items,
                'meta' => $meta,
                'stats' => $stats,
                'permissions' => $permissions,
                'permissionsByItem' => $permissionsByItem,
                'inlineFields' => $inlineFields,
                'editableFields' => $editableFields,
                'viewTypes' => $viewTypes,
                'viewType' => $viewType,
                'widgetViewConfig' => $widgetViewConfig,
                'ownedDefaults' => $owned['defaults'],
                'lockedFields' => $owned['lockedFields'],
                'refreshInterval' => $refreshInterval,
                'version' => $versionHash,
            ]);
        }

        $entityTitle = __($this->pluralTranslationKey);
        $entityInstance = $this->service->createInstance();
        $initialData = $items->all();
        $initialMeta = $meta;
        $entityFilters = method_exists($this->service, 'getFieldsFilterable')
            ? $this->service->getFieldsFilterable()
            : [];
        $initialFilterLabels = $this->buildInitialFilterLabels($entityFilters, $params['filters']);

        $viewData = array_merge([
            "{$this->entitySlug}_title" => $entityTitle,
            "{$this->entitySlug}_instance" => $entityInstance,
            'entity_title' => $entityTitle,
            'entity_instance' => $entityInstance,
            'initialData' => $initialData,
            'initialMeta' => $initialMeta,
            'initialStats' => $stats,
            'permissions' => $permissions,
            "{$this->entitySlug}Permissions" => $permissions,
            'permissionsByItem' => $permissionsByItem,
            'filters' => $entityFilters,
            'inlineFields' => $inlineFields,
            'editableFields' => $editableFields,
            'viewTypes' => $viewTypes,
            'viewType' => $viewType,
            'widgetViewConfig' => $widgetViewConfig,
            'ownedDefaults' => $owned['defaults'],
            'lockedFields' => $owned['lockedFields'],
            'refreshInterval' => $refreshInterval,
            'initialVersion' => $versionHash,
            'initialFilterValues' => $params['filters'],
            'initialFilterLabels' => $initialFilterLabels,
            'initialSearch' => $params['search'],
            'isFilterPinned' => $isFilterPinned,
        ], $this->indexViewData());

        return view("{$this->viewPrefix}.index", $viewData);
    }

    /**
     * Retourne les valeurs par défaut d'une nouvelle entité pour `entityFormModal`.
     */
    public function create()
    {
        $this->authorizeAction('create');
        $owned = $this->resolveOwnedFormConfig();

        return response()->json([
            'item' => array_merge($this->defaultFormFields(), $owned['defaults']),
            'lockedFields' => $owned['lockedFields'],
        ]);
    }

    /**
     * Retourne les détails complets d'une entité et ses relations pour `entityDetailModal`.
     */
    public function show(string $id)
    {
        $entity = $this->service->edit((int) $id);
        abort_if(!$entity, 404);
        $this->authorize('view', $entity);

        return response()->json([
            'item' => $this->serializeItem($entity),
            'relations' => $this->showRelations($entity),
            'permissions' => [
                'update' => Gate::check('update', $entity),
                'delete' => Gate::check('delete', $entity),
            ],
        ]);
    }

    /**
     * Retourne les données JSON d'une entité pour la modale d'édition.
     */
    public function edit(string $id)
    {
        $entity = $this->service->edit((int) $id);
        abort_if(!$entity, 404);
        $this->authorize('update', $entity);

        return response()->json([
            'item' => $this->serializeItem($entity),
        ]);
    }

    /**
     * Persiste une entité validée via son `FormRequest` et retourne l'objet JSON sérialisé.
     *
     * @param array<string, mixed> $validatedData
     */
    protected function handleStore(array $validatedData)
    {
        $owned = $this->resolveOwnedFormConfig();
        $payload = array_merge($this->prepareMutationPayload($validatedData), $owned['defaults']);
        $entity = $this->service->create($payload);

        return response()->json($this->appendJobToken([
            'success' => true,
            'message' => __('Core::msg.addSuccess', [
                'entityToString' => $entity,
                'modelName' => __($this->singularTranslationKey),
            ]),
            'item' => $this->serializeItem($entity),
        ]), 201);
    }

    /**
     * Met à jour une entité validée via son `FormRequest` et retourne l'objet JSON sérialisé.
     *
     * @param array<string, mixed> $validatedData
     */
    protected function handleUpdate(array $validatedData, string $id)
    {
        $existing = $this->service->find((int) $id);
        abort_if(!$existing, 404);
        $this->authorize('update', $existing);

        $owned = $this->resolveOwnedFormConfig();
        $prepared = $this->prepareMutationPayload($validatedData);
        $immutable = method_exists($this->service, 'getImmutableOnEditFields')
            ? $this->service->getImmutableOnEditFields()
            : [];
        $ownedDefaults = array_diff_key($owned['defaults'], array_flip($immutable));
        $payload = array_merge($prepared, $ownedDefaults);
        $entity = $this->service->update($id, $payload);

        return response()->json($this->appendJobToken([
            'success' => true,
            'message' => __('Core::msg.updateSuccess', [
                'entityToString' => $entity,
                'modelName' => __($this->singularTranslationKey),
            ]),
            'item' => $this->serializeItem($entity),
        ]));
    }

    /**
     * Retourne les métadonnées d'un champ pour l'édition inline dans `dataGrid`.
     *
     * @DynamicPermissionIgnore
     */
    public function fieldMeta(int $id, string $field)
    {
        $this->authorizeAction('update');
        $entity = $this->service->find($id);
        abort_if(!$entity, 404);
        $this->authorize('update', $entity);

        return response()->json(
            $this->service->buildFieldMeta($entity, $field, $this->formRequestClass ?: null)
        );
    }

    /**
     * Applique une mise à jour inline stateless sur une cellule avec contrôle `ETag` (`If-Match`).
     *
     * @DynamicPermissionIgnore
     */
    public function patchInline(Request $request, int $id)
    {
        $this->authorizeAction('update');
        $entity = $this->service->find($id);
        abort_if(!$entity, 404);
        $this->authorize('update', $entity);

        $ifMatch = $request->header('If-Match');
        $currentEtag = $this->service->etag($entity);
        if ($ifMatch && $ifMatch !== $currentEtag) {
            return response()->json(['error' => 'conflict'], 409);
        }

        $changes = $request->input('changes', []);
        if (!is_array($changes)) {
            $changes = [];
        }

        $updated = $this->service->applyInlinePatch($entity, $changes, $this->formRequestClass ?: null);

        return response()->json($this->appendJobToken([
            'ok' => true,
            'entity_id' => $updated->getKey(),
            'item' => $this->serializeItem($updated),
            'display' => $this->service->formatDisplayValues($updated, array_keys($changes)),
            'etag' => $this->service->etag($updated),
        ]));
    }

    /**
     * Recalcule les champs dynamiques d'un formulaire sans persistance (`[data-calcul="true"]`).
     *
     * @DynamicPermissionIgnore
     */
    public function dataCalcul(Request $request)
    {
        $entityData = $this->service->dataCalcul($request->all());

        return response()->json($this->appendJobToken([
            'success' => true,
            'entity' => $entityData,
        ]));
    }

    /**
     * Met à jour partiellement les attributs d'une entité depuis une vue `widgets`.
     *
     * @DynamicPermissionIgnore
     */
    public function updateAttributes(Request $request)
    {
        $this->authorizeAction('update');

        $table = $this->service->createInstance()->getTable();
        $updatableFields = $this->service->getFieldsEditable();
        $formRules = $this->formRequestClass && class_exists($this->formRequestClass)
            ? (new $this->formRequestClass())->rules()
            : [];

        $rules = collect($formRules)
            ->only(array_intersect(array_keys($request->all()), $updatableFields))
            ->toArray();
        $rules['id'] = $this->service instanceof \Modules\Core\Services\YamlBase3Service
            ? ['required', 'integer']
            : ['required', 'integer', "exists:{$table},id"];

        $validated = $request->validate($rules);
        $entity = $this->service->find((int) $validated['id']);
        abort_if(!$entity, 404);
        $this->authorize('update', $entity);

        $dataToUpdate = collect($validated)->only($updatableFields)->toArray();
        if (empty($dataToUpdate)) {
            return response()->json([
                'success' => false,
                'message' => 'Aucune donnée à mettre à jour.',
            ], 422);
        }

        $updated = $this->service->updateOnlyExistanteAttribute($entity->getKey(), $dataToUpdate);

        return response()->json($this->appendJobToken([
            'success' => true,
            'message' => __('Mise à jour réussie.'),
            'entity_id' => $entity->getKey(),
            'item' => $updated ? $this->serializeItem($updated) : null,
        ]));
    }

    /**
     * Exécute la mise à jour groupée synchrone sur les champs sélectionnés.
     *
     * @DynamicPermissionIgnore
     */
    public function bulkUpdate(Request $request)
    {
        return $this->executeBulkUpdate(
            $request,
            $this->service,
            $this->bulkIdsKey,
            $this->formRequestClass,
            $this->nullableFields
        );
    }

    /**
     * Supprime une entité et retourne une réponse JSON standard.
     */
    public function destroy(Request $request, string $id)
    {
        $entity = $this->service->find((int) $id);
        abort_if(!$entity, 404);
        $this->authorize('delete', $entity);
        $this->service->destroy($id);

        return response()->json($this->appendJobToken([
            'success' => true,
            'message' => __('Core::msg.deleteSuccess', [
                'entityToString' => $entity,
                'modelName' => __($this->singularTranslationKey),
            ]),
        ]));
    }

    /**
     * Supprime en masse les entités sélectionnées après contrôle Gate unitaire.
     *
     * @DynamicPermissionIgnore
     */
    public function bulkDelete(Request $request)
    {
        return $this->executeBulkDelete(
            $request,
            $this->service,
            $this->bulkIdsKey,
            $this->pluralTranslationKey
        );
    }

    /**
     * Exporte les données au format CSV ou XLSX lorsque `$exportClass` est configuré.
     */
    public function export(string $format)
    {
        abort_if(!$this->exportClass, 404);
        $items = $this->service->all();
        $exportClass = $this->exportClass;
        $slug = $this->entitySlug;

        if ($format === 'csv') {
            return Excel::download(
                new $exportClass($items, 'csv'),
                "{$slug}_export.csv",
                \Maatwebsite\Excel\Excel::CSV,
                ['Content-Type' => 'text/csv']
            );
        }

        if ($format === 'xlsx') {
            return Excel::download(
                new $exportClass($items, 'xlsx'),
                "{$slug}_export.xlsx",
                \Maatwebsite\Excel\Excel::XLSX
            );
        }

        return response()->json(['error' => 'Format non supporté'], 400);
    }

    /**
     * Importe un fichier CSV/Excel lorsque `$importClass` est configuré.
     */
    public function import(Request $request)
    {
        abort_if(!$this->importClass, 404);
        $request->validate([
            'file' => 'required|mimes:xlsx,xls,csv',
        ]);

        $importClass = $this->importClass;
        try {
            Excel::import(new $importClass(), $request->file('file'));
        } catch (\InvalidArgumentException $e) {
            return redirect()->route("{$this->routePrefix}.index")
                ->withError('Format invalide ou données manquantes.');
        }

        return redirect()->route("{$this->routePrefix}.index")->with(
            'success',
            __('Core::msg.importSuccess', [
                'modelNames' => __($this->pluralTranslationKey),
            ])
        );
    }

    /**
     * Retourne les badges statistiques associés à l'écran index.
     *
     * @return array<int, array<string, mixed>>
     */
    protected function buildIndexStats(): array
    {
        return method_exists($this->service, 'getIndexStats')
            ? $this->service->getIndexStats()
            : [];
    }

    /**
     * Ajoute `traitement_token` au payload JSON lorsqu'un job asynchrone CRUD est actif.
     *
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    protected function appendJobToken(array $payload): array
    {
        $token = method_exists($this->service, 'getCrudJobToken')
            ? $this->service->getCrudJobToken()
            : null;

        if ($token) {
            $payload['traitement_token'] = $token;
        }

        return $payload;
    }

    /**
     * Hook de données complémentaires transmises à la vue `index` (ex: listes Select2).
     *
     * @return array<string, mixed>
     */
    protected function indexViewData(): array
    {
        return [];
    }

    /**
     * Hook de sérialisation d'une entité (délègue par défaut à `$this->service->serializeItem()`).
     *
     * @return array<string, mixed>
     */
    protected function serializeItem($item): array
    {
        return $this->service->serializeItem($item);
    }

    /**
     * Hook fournissant les valeurs initiales du formulaire de création.
     *
     * @return array<string, mixed>
     */
    protected function defaultFormFields(): array
    {
        return $this->defaultFormValues;
    }

    /**
     * Retourne les valeurs par défaut et champs verrouillés issus de `OwnedByUser`.
     *
     * @return array{defaults: array<string, mixed>, lockedFields: array<int, string>}
     */
    protected function resolveOwnedFormConfig(): array
    {
        return method_exists($this->service, 'getOwnedDefaultValues')
            ? $this->service->getOwnedDefaultValues()
            : ['defaults' => [], 'lockedFields' => []];
    }

    /**
     * Hook fournissant les relations à exposer dans `show()`.
     *
     * @return array<string, mixed>
     */
    protected function showRelations($item): array
    {
        return [];
    }

    /**
     * Extrait les filtres autorisés depuis `?filters[...]` et les paramètres plats de requête,
     * sans exécuter `initFieldsFilterable()` ni `getIndexStats()` inutilement sur les requêtes JSON.
     *
     * @return array<string, mixed>
     */
    protected function extractIndexFilters(Request $request): array
    {
        $filters = is_array($request->query('filters')) ? $request->query('filters') : [];
        $isAjax = $request->wantsJson() || $request->ajax();

        if (method_exists($this->service, 'getFilterableFieldNames')) {
            $serviceFilterFields = $this->service->getFilterableFieldNames();
        } elseif (!$isAjax && method_exists($this->service, 'getFieldsFilterable')) {
            $serviceFilterFields = array_filter(array_column($this->service->getFieldsFilterable(), 'field'));
        } else {
            $serviceFilterFields = [];
        }

        $knownFields = array_values(array_unique(array_merge(
            $this->filterableFields,
            $serviceFilterFields
        )));

        $reservedQueryKeys = [
            'filters',
            'search',
            'sort',
            'dir',
            'page',
            'per_page',
            'view_type',
            'channel',
            'reset',
            '_known_version',
            'contextKey',
            'modal',
            'id',
        ];
        $unknownQueryKeys = array_diff(array_keys($request->query()), $knownFields, $reservedQueryKeys);

        $statsFields = (!empty($unknownQueryKeys) && method_exists($this->service, 'getIndexStats'))
            ? array_filter(array_column($this->service->getIndexStats(), 'filterField'))
            : [];

        $allowedFields = array_values(array_unique(array_merge(
            $knownFields,
            $statsFields
        )));

        foreach ($allowedFields as $field) {
            if ($request->query->has($field) && $request->query($field) !== '' && $request->query($field) !== null) {
                $filters[$field] = $request->query($field);
            }
        }

        return $filters;
    }

    /**
     * Résout les libellés lisibles des filtres initiaux (notamment si l'ID n'est pas dans les options préchargées).
     *
     * @param array<int, array<string, mixed>> $entityFilters
     * @param array<string, mixed> $activeFilters
     * @return array<string, string>
     */
    protected function buildInitialFilterLabels(array $entityFilters, array $activeFilters): array
    {
        if (empty($activeFilters)) {
            return [];
        }

        $optionsByField = [];
        foreach ($entityFilters as $filter) {
            $fieldKey = (string) ($filter['field'] ?? '');
            if ($fieldKey === '') {
                continue;
            }
            foreach (($filter['options'] ?? []) as $option) {
                $optId = (string) ($option['id'] ?? '');
                if ($optId !== '') {
                    $optionsByField[$fieldKey][$optId] = trim((string) ($option['label'] ?? ''));
                }
            }
        }

        $model = is_object($this->service ?? null) && isset($this->service->model)
            ? $this->service->model
            : null;
        $manyToOne = is_object($model) && isset($model->manyToOne) && is_array($model->manyToOne)
            ? $model->manyToOne
            : [];

        $labels = [];
        foreach ($activeFilters as $field => $rawValue) {
            if ($rawValue === '' || $rawValue === null || is_array($rawValue)) {
                continue;
            }
            $strVal = (string) $rawValue;
            $fieldKey = (string) $field;

            if (!empty($optionsByField[$fieldKey][$strVal])) {
                $labels[$fieldKey] = $optionsByField[$fieldKey][$strVal];
                continue;
            }

            foreach ($manyToOne as $meta) {
                $fk = (string) ($meta['foreign_key'] ?? '');
                $relatedClass = $meta['model'] ?? null;
                if ($fk === $fieldKey && is_string($relatedClass) && class_exists($relatedClass) && is_numeric($strVal)) {
                    try {
                        $record = method_exists($relatedClass, 'withScope')
                            ? $relatedClass::withScope(static fn () => $relatedClass::find((int) $strVal))
                            : $relatedClass::find((int) $strVal);
                        if ($record) {
                            $resolvedLabel = trim((string) $record);
                            if ($resolvedLabel !== '') {
                                $labels[$fieldKey] = $resolvedLabel;
                            }
                        }
                    } catch (\Throwable) {
                        // Ne pas bloquer le rendu si une relation externe échoue
                    }
                    break;
                }
            }
        }

        return $labels;
    }

    /**
     * Normalise les champs nullables et booléens avant persistance.
     *
     * @param array<string, mixed> $validatedData
     * @return array<string, mixed>
     */
    protected function prepareMutationPayload(array $validatedData): array
    {
        $payload = $this->normalizeNullableFields($validatedData, $this->nullableFields);

        foreach ($this->booleanFields as $booleanField) {
            if (array_key_exists($booleanField, $payload) || in_array($booleanField, $this->booleanFields, true)) {
                $payload[$booleanField] = (bool) ($payload[$booleanField] ?? false);
            }
        }

        return $payload;
    }
}
