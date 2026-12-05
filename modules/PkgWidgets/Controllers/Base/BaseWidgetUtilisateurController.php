<?php
// Gapp v3

namespace Modules\PkgWidgets\Controllers\Base;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Modules\Core\Controllers\Base\CrudController;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgWidgets\App\Exports\WidgetUtilisateurExport;
use Modules\PkgWidgets\App\Imports\WidgetUtilisateurImport;
use Modules\PkgWidgets\App\Requests\WidgetUtilisateurRequest;
use Modules\PkgWidgets\Enums\WidgetSectionEnum;
use Modules\PkgWidgets\Enums\WidgetTypeEnum;
use Modules\PkgWidgets\Models\Widget;
use Modules\PkgWidgets\Services\WidgetUtilisateurService;

/**
 * Contrôleur de base généré par Gapp pour l'entité WidgetUtilisateur.
 *
 * @gapp-version V3
 */
class BaseWidgetUtilisateurController extends CrudController
{
    protected string $entitySlug = 'widgetUtilisateur';
    protected string $viewPrefix = 'PkgWidgets::widgetUtilisateur';
    protected string $routePrefix = 'widgetUtilisateurs';
    protected string $bulkIdsKey = 'widgetUtilisateur_ids';
    protected string $formRequestClass = WidgetUtilisateurRequest::class;
    protected string $singularTranslationKey = 'PkgWidgets::widgetUtilisateur.singular';
    protected string $pluralTranslationKey = 'PkgWidgets::widgetUtilisateur.plural';

    protected array $filterableFields = ['section', 'type', 'visible', 'user_id'];
    protected array $nullableFields = ['titre', 'sous_titre'];
    protected array $booleanFields = ['visible'];
    protected array $defaultFormValues = [
        'ordre' => 1,
        'user_id' => '',
        'widget_id' => '',
        'titre' => '',
        'sous_titre' => '',
        'visible' => true,
    ];

    protected ?string $exportClass = WidgetUtilisateurExport::class;
    protected ?string $importClass = WidgetUtilisateurImport::class;

    protected WidgetUtilisateurService $widgetUtilisateurService;

    public function __construct(WidgetUtilisateurService $widgetUtilisateurService)
    {
        parent::__construct();
        $this->service = $widgetUtilisateurService;
        $this->widgetUtilisateurService = $widgetUtilisateurService;
    }

    public function index(Request $request)
    {
        $perPage = $this->extractPerPage($request);
        $viewType = $request->query->has('view_type')
            ? ((string) $request->query('view_type') === 'widgets' ? 'widgets' : 'table')
            : 'widgets';

        $filters = $this->extractIndexFilters($request);
        $targetUser = $this->resolveTargetUser($filters);

        $params = [
            'search' => trim((string) $request->query('search', '')),
            'sort' => (string) $request->query('sort', 'ordre'),
            'dir' => strtolower((string) $request->query('dir', 'asc')) === 'desc' ? 'desc' : 'asc',
            'page' => (int) $request->query('page', 1),
            'filters' => $filters,
        ];

        $dashboard = $this->widgetUtilisateurService->buildDashboardListing($params, $perPage, $viewType, $targetUser);
        $permissions = $this->buildEntityPermissions($this->entitySlug);
        $inlineFields = $this->service->getInlineFieldsEditable();
        $editableFields = $this->service->getFieldsEditable();
        $viewTypes = $this->service->getViewTypes();
        $owned = $this->resolveOwnedFormConfig();

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'data' => $dashboard['items']->values(),
                'meta' => $dashboard['meta'],
                'stats' => $dashboard['stats'],
                'hiddenWidgets' => $dashboard['hiddenWidgets'],
                'permissions' => $permissions,
                'permissionsByItem' => $dashboard['permissionsByItem'],
                'inlineFields' => $inlineFields,
                'editableFields' => $editableFields,
                'viewTypes' => $viewTypes,
                'viewType' => $viewType,
                'ownedDefaults' => $owned['defaults'],
                'lockedFields' => $owned['lockedFields'],
            ]);
        }

        $entityTitle = __($this->pluralTranslationKey);
        $entityInstance = $this->service->createInstance();
        $entityFilters = $this->service->getFieldsFilterable();

        return view("{$this->viewPrefix}.index", array_merge([
            "{$this->entitySlug}_title" => $entityTitle,
            "{$this->entitySlug}_instance" => $entityInstance,
            'entity_title' => $entityTitle,
            'entity_instance' => $entityInstance,
            'initialData' => $dashboard['items']->all(),
            'initialMeta' => $dashboard['meta'],
            'initialStats' => $dashboard['stats'],
            'hiddenWidgets' => $dashboard['hiddenWidgets'],
            'permissions' => $permissions,
            'permissionsByItem' => $dashboard['permissionsByItem'],
            'filters' => $entityFilters,
            'inlineFields' => $inlineFields,
            'editableFields' => $editableFields,
            'viewTypes' => $viewTypes,
            'viewType' => $viewType,
            'ownedDefaults' => $owned['defaults'],
            'lockedFields' => $owned['lockedFields'],
        ], $this->indexViewData()));
    }

    public function store(WidgetUtilisateurRequest $request)
    {
        return $this->handleStore($request->validated());
    }

    public function update(WidgetUtilisateurRequest $request, string $id)
    {
        return $this->handleUpdate($request->validated(), $id);
    }

    /**
     * Crée ou met à jour de manière paresseuse la préférence de l'utilisateur pour un widget.
     *
     * @DynamicPermissionIgnore
     */
    public function savePreference(Request $request)
    {
        $this->authorizeAction('update');
        $validated = $request->validate([
            'widget_id' => 'required|integer|exists:widgets,id',
            'visible' => 'nullable|boolean',
            'ordre' => 'nullable|integer',
            'titre' => 'nullable|string|max:255',
            'sous_titre' => 'nullable|string|max:255',
        ]);

        /** @var User $user */
        $user = Auth::user();
        $attributes = collect($validated)->except('widget_id')->all();
        if (array_key_exists('visible', $attributes)) {
            $attributes['visible'] = (bool) $validated['visible'];
        }

        $preference = $this->widgetUtilisateurService->savePreference($user, (int) $validated['widget_id'], $attributes);

        return response()->json([
            'success' => true,
            'message' => __('Préférence enregistrée.'),
            'item' => $this->serializeItem($preference->fresh(['user', 'widget.sysColor'])),
        ]);
    }

    /**
     * Enregistre le nouvel ordre par drag-and-drop (Vue Widgets ou Vue Table).
     *
     * @DynamicPermissionIgnore
     */
    public function reorderPreferences(Request $request)
    {
        $this->authorizeAction('update');
        $validated = $request->validate([
            'ordered_keys' => 'required|array|min:1',
            'ordered_keys.*' => 'integer|exists:widgets,id',
        ]);

        /** @var User $user */
        $user = Auth::user();
        $this->widgetUtilisateurService->reorderForUser($user, $validated['ordered_keys']);

        return response()->json([
            'success' => true,
            'message' => __('Ordre du tableau de bord mis à jour.'),
        ]);
    }

    /**
     * Supprime les surcharges de l'utilisateur pour revenir au paramétrage par défaut des widgets.
     *
     * @DynamicPermissionIgnore
     */
    public function resetPreferences(Request $request)
    {
        $this->authorizeAction('update');
        $deleted = $this->widgetUtilisateurService->resetForUser((int) Auth::id());

        return response()->json([
            'success' => true,
            'message' => __('Tableau de bord réinitialisé (:count préférence(s) supprimée(s)).', ['count' => $deleted]),
        ]);
    }

    protected function indexViewData(): array
    {
        return [
            'sectionOptions' => WidgetSectionEnum::options(),
            'typeOptions' => WidgetTypeEnum::options(),
            'widgets' => Widget::orderBy('ordre')->get(),
            'users' => User::orderBy('name')->get(['id', 'name']),
        ];
    }

    private function resolveTargetUser(array $filters): ?User
    {
        $current = Auth::user();
        if (!$current instanceof User) {
            return null;
        }

        $requestedUserId = $filters['user_id'] ?? null;
        if ($requestedUserId && $current->hasRole(User::ADMIN)) {
            return User::find((int) $requestedUserId) ?: $current;
        }

        return $current;
    }
}
