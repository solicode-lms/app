<?php
// Gapp v3

namespace Modules\Core\Controllers\Base;

use App\Http\Middleware\CheckDynamicPermission;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;
use Modules\Core\Controllers\Traits\JsonCrudControllerTrait;

/**
 * Contrôleur parent générique des CRUD V3 (`gapp-ui` / Alpine.js / `iziModal`),
 * totalement découplé de `ViewStateService`, `ContextState` et `SessionState`.
 *
 * @gapp-version V3
 */
class Admin3Controller extends AppController
{
    use JsonCrudControllerTrait;

    protected $service;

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
     * Configure les middlewares V3 (authentification + permissions dynamiques, sans aucun *State legacy).
     */
    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware(CheckDynamicPermission::class);
    }

    protected function getService()
    {
        return $this->service;
    }

    /**
     * Retourne la vue index AdminLTE V3 (HTML) ou la réponse paginée JSON stateless.
     */
    public function index(Request $request)
    {
        $perPage = $this->extractPerPage($request);
        $params = [
            'search' => trim((string) $request->query('search', '')),
            'sort' => (string) $request->query('sort', 'updated_at'),
            'dir' => strtolower((string) $request->query('dir', 'desc')) === 'asc' ? 'asc' : 'desc',
            'filters' => $this->extractIndexFilters($request),
        ];

        $paginator = $this->service->paginateStateless($params, $perPage);
        $items = $paginator->getCollection()
            ->map(fn ($entity) => $this->serializeItem($entity))
            ->values();

        $meta = $this->buildPaginationMeta($paginator);
        $permissions = $this->buildEntityPermissions($this->entitySlug);
        $permissionsByItem = $this->buildPermissionsByItem($paginator->getCollection());

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'data' => $items,
                'meta' => $meta,
                'permissions' => $permissions,
                'permissionsByItem' => $permissionsByItem,
            ]);
        }

        $entityTitle = __($this->pluralTranslationKey);
        $entityInstance = $this->service->createInstance();
        $initialData = $items->all();
        $initialMeta = $meta;
        $entityFilters = method_exists($this->service, 'getFieldsFilterable')
            ? $this->service->getFieldsFilterable()
            : [];

        $viewData = array_merge([
            "{$this->entitySlug}_title" => $entityTitle,
            "{$this->entitySlug}_instance" => $entityInstance,
            'entity_title' => $entityTitle,
            'entity_instance' => $entityInstance,
            'initialData' => $initialData,
            'initialMeta' => $initialMeta,
            'permissions' => $permissions,
            'permissionsByItem' => $permissionsByItem,
            'filters' => $entityFilters,
        ], $this->indexViewData());

        return view("{$this->viewPrefix}.index", $viewData);
    }

    /**
     * Retourne les valeurs par défaut d'une nouvelle entité pour `entityFormModal`.
     */
    public function create()
    {
        $this->authorizeAction('create');

        return response()->json([
            'item' => $this->defaultFormFields(),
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
        $payload = $this->prepareMutationPayload($validatedData);
        $entity = $this->service->create($payload);

        return response()->json([
            'success' => true,
            'message' => __('Core::msg.addSuccess', [
                'entityToString' => $entity,
                'modelName' => __($this->singularTranslationKey),
            ]),
            'item' => $this->serializeItem($entity),
        ], 201);
    }

    /**
     * Met à jour une entité validée via son `FormRequest` et retourne l'objet JSON sérialisé.
     *
     * @param array<string, mixed> $validatedData
     */
    protected function handleUpdate(array $validatedData, string $id)
    {
        $payload = $this->prepareMutationPayload($validatedData);
        $entity = $this->service->update($id, $payload);

        return response()->json([
            'success' => true,
            'message' => __('Core::msg.updateSuccess', [
                'entityToString' => $entity,
                'modelName' => __($this->singularTranslationKey),
            ]),
            'item' => $this->serializeItem($entity),
        ]);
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

        return response()->json([
            'success' => true,
            'message' => __('Core::msg.deleteSuccess', [
                'entityToString' => $entity,
                'modelName' => __($this->singularTranslationKey),
            ]),
        ]);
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
     * Retourne une liste filtrée simple au format JSON (utilitaire compatible AdminController).
     */
    public function getData(Request $request)
    {
        $filter = $request->query('filter');
        $value = $request->query('value');

        if (!$filter || !$value) {
            return response()->json([
                'errors' => 'getData : Les paramètres "filter" et "value" sont requis',
            ], 400);
        }

        $entities = $this->service->getData((string) $filter, $value);

        return response()->json($entities->map(static fn ($entity) => array_merge(
            $entity->toArray(),
            ['toString' => (string) $entity]
        )));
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
     * Hook fournissant les relations à exposer dans `show()`.
     *
     * @return array<string, mixed>
     */
    protected function showRelations($item): array
    {
        return [];
    }

    /**
     * Extrait les filtres autorisés depuis `?filters[...]` et les paramètres plats de requête.
     *
     * @return array<string, mixed>
     */
    protected function extractIndexFilters(Request $request): array
    {
        $filters = is_array($request->query('filters')) ? $request->query('filters') : [];

        foreach ($this->filterableFields as $field) {
            if ($request->query->has($field) && $request->query($field) !== '' && $request->query($field) !== null) {
                $filters[$field] = $request->query($field);
            }
        }

        return $filters;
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

    protected function authorizeAction(string $action): void
    {
        $controller = $this->getControllerName();
        $permission = "{$action}-{$controller}";

        if (!auth()->user()?->can($permission)) {
            abort(403, "Permission refusée : {$permission}");
        }
    }

    protected function getControllerName(): string
    {
        $class = class_basename(static::class);
        $controllerName = preg_replace('/Controller$/', '', $class);

        return Str::camel((string) $controllerName);
    }

    protected function getModelName(): string
    {
        return Str::studly($this->getControllerName());
    }
}
