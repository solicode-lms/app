<?php

namespace Modules\PkgWidgets\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Modules\Core\Services\ActiveRoleService;
use Modules\Core\Services\UserModelFilterService;
use Modules\Core\Services\UserPackageParametreService;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgWidgets\Controllers\Base\BaseWidgetUtilisateurController;
use Modules\PkgWidgets\Enums\WidgetSectionEnum;
use Modules\PkgWidgets\Enums\WidgetTypeEnum;
use Modules\PkgWidgets\Models\Widget;
use Modules\PkgWidgets\Services\GroupeDashboardConfigService;
use Modules\PkgWidgets\Widgets\WidgetFilterContext;

class WidgetUtilisateurController extends BaseWidgetUtilisateurController
{
    protected array $filterableFields = ['section', 'type', 'visible', 'user_id', 'filiere_id', 'groupe_id', 'projet_id', 'apprenant_id'];
    protected array $nullableFields = ['titre', 'sous_titre'];
    protected array $defaultFormValues = [
        'ordre' => 1,
        'user_id' => '',
        'widget_id' => '',
        'titre' => '',
        'sous_titre' => '',
        'visible' => true,
    ];

    /**
     * Affiche le Tableau de bord utilisateur (Vue Widgets par défaut) sur `/admin/tableau-de-bord`.
     *
     * @DynamicPermissionIgnore
     */
    public function dashboard(Request $request)
    {
        $this->authorizeAction('index');

        return $this->renderDashboardOrCrud($request, 'widgets', true);
    }

    public function index(Request $request)
    {
        return $this->renderDashboardOrCrud($request, 'table', false);
    }

    protected function resolveViewSettingKey(bool $isDashboardPage): string
    {
        $user = Auth::user();
        if (
            $user instanceof User
            && $user->hasRole(Role::CHERCHEUR_ROLE)
            && !$user->hasAnyRole([Role::RESPONSABLE_FORMATION_ROLE, 'root'])
        ) {
            return 'dashboard_view_type';
        }

        return $isDashboardPage ? 'dashboard_view_type' : 'crud_view_type';
    }

    protected function renderDashboardOrCrud(Request $request, string $defaultViewType, bool $isDashboardPage)
    {
        $perPage = $this->extractPerPage($request);
        $viewSettingKey = $this->resolveViewSettingKey($isDashboardPage);
        $resolvedDefaultViewType = $defaultViewType;
        if ($viewSettingKey === 'dashboard_view_type' && !$isDashboardPage) {
            $resolvedDefaultViewType = 'widgets';
        }
        if (Auth::check()) {
            $savedViewType = app(UserPackageParametreService::class)->getParametre((int) Auth::id(), 'PkgWidgets', $viewSettingKey);
            if (in_array($savedViewType, ['widgets', 'table'], true)) {
                $resolvedDefaultViewType = $savedViewType;
            }
        }

        $viewType = $request->query->has('view_type')
            ? ((string) $request->query('view_type') === 'widgets' ? 'widgets' : 'table')
            : $resolvedDefaultViewType;

        $search = trim((string) $request->query('search', ''));
        $filters = $this->extractIndexFilters($request);
        $isAjax = $request->wantsJson() || $request->ajax();
        $isFilterPinned = false;
        $modelKey = $this->entitySlug ?: 'widgetUtilisateur';
        $contextKey = (string) $request->query('channel', $modelKey);

        if (!$isAjax && Auth::check() && empty($filters) && $search === '' && !$request->boolean('reset')) {
            $saved = app(UserModelFilterService::class)->getLastSavedFilter($contextKey, $modelKey);
            if (!empty($saved)) {
                if (isset($saved['__search']) && is_string($saved['__search'])) {
                    $search = trim($saved['__search']);
                    unset($saved['__search']);
                }
                $filters = $saved;
                $isFilterPinned = true;
            }
        } elseif (Auth::check()) {
            $isFilterPinned = app(UserModelFilterService::class)->getLastSavedFilter($contextKey, $modelKey) !== null;
        }

        $preview = $this->resolvePreviewTarget($filters);
        $targetUser = $preview['targetUser'];
        $isPreviewMode = (bool) $preview['isPreviewMode'];
        $previewContext = $preview['previewContext'];

        $configService = app(GroupeDashboardConfigService::class);
        $isTargetApprenantContext = $targetUser instanceof User
            && ($isPreviewMode || $configService->isApprenantContext($targetUser));
        $defaultProjet = $isTargetApprenantContext
            ? $configService->resolveActiveProjetForApprenant($targetUser)
            : null;

        // Pour un apprenant, un ancien projet_id épinglé ne doit jamais écraser le Projet Actif du formateur.
        if ($isTargetApprenantContext && !$request->query->has('projet_id')) {
            if ($isFilterPinned && isset($filters['projet_id'])) {
                unset($filters['projet_id']);
            }
            if (!$isAjax && !$request->boolean('reset') && $defaultProjet !== null) {
                $filters['projet_id'] = (string) $defaultProjet['id'];
            }
        }

        $params = [
            'search' => $search,
            'sort' => (string) $request->query('sort', 'ordre'),
            'dir' => strtolower((string) $request->query('dir', 'asc')) === 'desc' ? 'desc' : 'asc',
            'page' => max(1, (int) $request->query('page', 1)),
            'per_page' => $perPage,
            'view_type' => $viewType,
            'filters' => $filters,
        ];

        $refreshInterval = $this->service->getTableRefreshInterval();
        $versionHash = $this->widgetUtilisateurService->getRefreshVersionHash($params, $targetUser);
        $knownVersion = (string) $request->query('_known_version', '');
        if (($request->wantsJson() || $request->ajax()) && $knownVersion !== '' && $versionHash !== null && hash_equals($versionHash, $knownVersion)) {
            return response()->json([
                'unchanged' => true,
                'version' => $versionHash,
                'refreshInterval' => $refreshInterval,
            ]);
        }

        $dashboard = $this->widgetUtilisateurService->buildDashboardListing($params, $perPage, $viewType, $targetUser, $isPreviewMode);
        $permissions = $this->buildEntityPermissions($this->entitySlug);
        $inlineFields = $this->service->getInlineFieldsEditable();
        $editableFields = $this->service->getFieldsEditable();
        $viewerForPerms = Auth::user();
        if (!$isPreviewMode && $viewerForPerms instanceof User && $viewerForPerms->can('index-widgetUtilisateur')) {
            $permissions['edit'] = true;
        }
        if ($isPreviewMode) {
            $permissions['edit'] = false;
            $permissions['destroy'] = false;
            $permissions['delete'] = false;
            $permissions['create'] = false;
            $inlineFields = [];
            $editableFields = [];
        }
        $viewTypes = $this->service->getViewTypes();
        $owned = $this->resolveOwnedFormConfig();

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'data' => $dashboard['items']->values(),
                'meta' => $dashboard['meta'],
                'stats' => $dashboard['stats'],
                'hiddenWidgets' => $dashboard['hiddenWidgets'],
                'autoHiddenWidgets' => $dashboard['autoHiddenWidgets'] ?? [],
                'statsUpdatedAt' => $dashboard['statsUpdatedAt'] ?? now()->format('d/m/Y à H:i'),
                'permissions' => $permissions,
                'permissionsByItem' => $dashboard['permissionsByItem'],
                'inlineFields' => $inlineFields,
                'editableFields' => $editableFields,
                'viewTypes' => $viewTypes,
                'viewType' => $viewType,
                'widgetViewConfig' => ['preview' => $previewContext],
                'ownedDefaults' => $owned['defaults'],
                'lockedFields' => $owned['lockedFields'],
                'refreshInterval' => $refreshInterval,
                'version' => $versionHash,
            ]);
        }

        $entityTitle = $isDashboardPage ? __('Tableau de bord') : __($this->pluralTranslationKey);
        $entityInstance = $this->service->createInstance();
        $entityFilters = $this->service->getFieldsFilterable();
        $viewer = Auth::user();
        $filterContextConfig = $viewer instanceof User
            ? WidgetFilterContext::optionsForUser(
                $viewer,
                !empty($filters['filiere_id']) ? (int) $filters['filiere_id'] : null,
                !empty($filters['groupe_id']) ? (int) $filters['groupe_id'] : null,
                !empty($filters['apprenant_id']) ? (int) $filters['apprenant_id'] : null
            )
            : [];
        $filterContextConfig['defaultProjetId'] = $defaultProjet ? (string) $defaultProjet['id'] : '';
        $filterContextConfig['defaultProjetLabel'] = $defaultProjet['titre'] ?? '';
        $isViewerApprenantContext = $viewer instanceof User && $configService->isApprenantContext($viewer);
        $canManageGroupeDashboard = $viewer instanceof User && $configService->canManageDashboardConfig($viewer);
        $apprenantGroupeLabel = $isViewerApprenantContext ? $configService->resolveApprenantGroupeLabel($viewer) : null;

        return view("{$this->viewPrefix}.index", array_merge([
            "{$this->entitySlug}_title" => $entityTitle,
            "{$this->entitySlug}_instance" => $entityInstance,
            'entity_title' => $entityTitle,
            'entity_instance' => $entityInstance,
            'isDashboardPage' => $isDashboardPage,
            'initialData' => $dashboard['items']->all(),
            'initialMeta' => $dashboard['meta'],
            'initialStats' => $dashboard['stats'],
            'hiddenWidgets' => $dashboard['hiddenWidgets'],
            'autoHiddenWidgets' => $dashboard['autoHiddenWidgets'] ?? [],
            'statsUpdatedAt' => $dashboard['statsUpdatedAt'] ?? now()->format('d/m/Y à H:i'),
            'permissions' => $permissions,
            'permissionsByItem' => $dashboard['permissionsByItem'],
            'filters' => $entityFilters,
            'inlineFields' => $inlineFields,
            'editableFields' => $editableFields,
            'viewTypes' => $viewTypes,
            'viewType' => $viewType,
            'serverDefaultViewType' => $resolvedDefaultViewType,
            'previewContext' => $previewContext,
            'ownedDefaults' => $owned['defaults'],
            'lockedFields' => $owned['lockedFields'],
            'refreshInterval' => $refreshInterval,
            'initialVersion' => $versionHash,
            'initialUiScale' => Auth::check()
                ? max(0.8, min(1.3, round((float) app(UserPackageParametreService::class)->getParametre((int) Auth::id(), 'PkgWidgets', 'ui_scale', 1.0), 2)))
                : 1.0,
            'filterContextConfig' => $filterContextConfig,
            'isViewerApprenantContext' => $isViewerApprenantContext,
            'apprenantGroupeLabel' => $apprenantGroupeLabel,
            'canManageGroupeDashboard' => $canManageGroupeDashboard,
            'initialFilterValues' => array_merge($filters, [
                'filiere_id' => (string) ($filters['filiere_id'] ?? ''),
                'groupe_id' => (string) ($filters['groupe_id'] ?? ''),
                'projet_id' => (string) ($filters['projet_id'] ?? ''),
                'apprenant_id' => (string) ($filters['apprenant_id'] ?? ''),
            ]),
            'initialSearch' => $search,
            'isFilterPinned' => $isFilterPinned,
        ], $this->indexViewData()));
    }

    /**
     * Retourne les options dynamiques (Filiere -> Groupe -> Apprenant -> Projet) selon le rôle de l'utilisateur.
     *
     * @DynamicPermissionIgnore
     */
    public function filterContextOptions(Request $request)
    {
        $this->authorizeAction('index');
        /** @var User $user */
        $user = Auth::user();
        $filiereId = $request->filled('filiere_id') ? (int) $request->query('filiere_id') : null;
        $groupeId = $request->filled('groupe_id') ? (int) $request->query('groupe_id') : null;
        $apprenantId = $request->filled('apprenant_id') ? (int) $request->query('apprenant_id') : null;

        $options = WidgetFilterContext::optionsForUser($user, $filiereId, $groupeId, $apprenantId);
        $configService = app(GroupeDashboardConfigService::class);
        $targetForDefault = $apprenantId
            ? WidgetFilterContext::resolvePreviewApprenantUser($user, $apprenantId)?->user
            : ($configService->isApprenantContext($user) ? $user : null);
        $defaultProjet = $targetForDefault instanceof User
            ? $configService->resolveActiveProjetForApprenant($targetForDefault)
            : null;
        $options['defaultProjetId'] = $defaultProjet ? (string) $defaultProjet['id'] : '';
        $options['defaultProjetLabel'] = $defaultProjet['titre'] ?? '';

        return response()->json($options);
    }

    /**
     * Vérifie silencieusement si l'empreinte du Tableau de bord a changé en base
     * sans recharger ni remplacer le DOM des widgets.
     *
     * @DynamicPermissionIgnore
     */
    public function checkUpdates(Request $request)
    {
        $this->authorizeAction('index');
        $filters = $this->extractIndexFilters($request);
        $preview = $this->resolvePreviewTarget($filters);
        $targetUser = $preview['targetUser'] ?? Auth::user();
        $viewType = (string) $request->query('view_type', 'widgets');

        $params = [
            'search' => trim((string) $request->query('search', '')),
            'sort' => (string) $request->query('sort', 'ordre'),
            'dir' => strtolower((string) $request->query('dir', 'asc')) === 'asc' ? 'asc' : 'desc',
            'page' => max(1, (int) $request->query('page', 1)),
            'per_page' => $this->extractPerPage($request),
            'filters' => $filters,
            'view_type' => $viewType,
        ];

        $currentVersion = $this->widgetUtilisateurService->getRefreshVersionHash($params, $targetUser);
        $knownVersion = trim((string) ($request->query('_known_version') ?? $request->query('version', '')));
        $upToDate = $knownVersion !== '' && $currentVersion !== null && hash_equals($currentVersion, $knownVersion);

        return response()->json([
            'up_to_date' => $upToDate,
            'version' => $currentVersion,
        ]);
    }

    /**
     * Active ou désactive le mode anonymisé pour le rôle chercheur.
     *
     * @DynamicPermissionIgnore
     */
    public function toggleAnonymization(Request $request)
    {
        $this->authorizeAction('index');
        /** @var User $user */
        $user = Auth::user();
        if (!WidgetFilterContext::canToggleAnonymizationForUser($user)) {
            abort(403, __('Option réservée au rôle chercheur.'));
        }

        $enabled = $request->has('enabled')
            ? $request->boolean('enabled')
            : !WidgetFilterContext::isAnonymizedForUser($user);

        app(UserPackageParametreService::class)->setParametres($user->id, 'PkgWidgets', [
            'anonymized_mode' => $enabled,
        ]);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'isAnonymized' => $enabled,
                'message' => $enabled
                    ? __('Mode Chercheur Anonymisé activé.')
                    : __('Mode Chercheur Anonymisé désactivé.'),
            ]);
        }

        return back();
    }

    /**
     * Crée ou met à jour de manière paresseuse la préférence de l'utilisateur pour un widget.
     *
     * @DynamicPermissionIgnore
     */
    public function savePreference(Request $request)
    {
        $this->authorizeAction('index');
        $validated = $request->validate([
            'widget_id' => 'required|integer|exists:widgets,id',
            'visible' => 'nullable|boolean',
            'is_expanded' => 'nullable|boolean',
            'ordre' => 'nullable|integer',
            'titre' => 'nullable|string|max:255',
            'sous_titre' => 'nullable|string|max:255',
            'parametres' => 'nullable|array',
            'parametres.col_span' => 'nullable|integer|in:1,2',
            'parametres.is_collapsed' => 'nullable|boolean',
            'parametres.display_mode' => 'nullable|string|in:title,indicators,actions,full',
            'parametres.auto_mode' => 'nullable|boolean',
        ]);

        /** @var User $user */
        $user = Auth::user();
        $attributes = collect($validated)->except('widget_id')->all();
        if (array_key_exists('visible', $attributes)) {
            $attributes['visible'] = (bool) $validated['visible'];
        }
        if (array_key_exists('is_expanded', $attributes)) {
            $attributes['is_expanded'] = (bool) $validated['is_expanded'];
        }

        try {
            $preference = $this->widgetUtilisateurService->savePreference($user, (int) $validated['widget_id'], $attributes);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => collect($e->errors())->flatten()->first() ?: __('Action non autorisée.'),
                'errors' => $e->errors(),
            ], 422);
        }
        $orderedWidgetIds = array_key_exists('col_span', $attributes['parametres'] ?? [])
            ? $this->widgetUtilisateurService->resolveEntriesForUser($user)
                ->pluck('widget_id')
                ->map(static fn ($id): int => (int) $id)
                ->values()
                ->all()
            : null;

        return response()->json([
            'success' => true,
            'message' => __('Préférence enregistrée.'),
            'item' => $this->serializeItem($preference->fresh(['user', 'widget.sysColor'])),
            'ordered_widget_ids' => $orderedWidgetIds,
        ]);
    }

    /**
     * Enregistre le nouvel ordre par drag-and-drop (Vue Widgets ou Vue Table).
     *
     * @DynamicPermissionIgnore
     */
    public function reorderPreferences(Request $request)
    {
        $this->authorizeAction('index');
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
     * Rend un widget unique à la demande (lazy-loading au clic sur un KPI pour révéler un widget masqué en mode auto).
     *
     * @DynamicPermissionIgnore
     */
    public function renderSingleWidget(Request $request, int $widget)
    {
        $this->authorizeAction('index');

        /** @var User $viewer */
        $viewer = Auth::user();
        $filters = $this->extractIndexFilters($request);
        $preview = $this->resolvePreviewTarget($filters);
        $targetUser = $preview['targetUser'] ?? $viewer;
        $isPreviewMode = (bool) $preview['isPreviewMode'];

        $widgetModel = Widget::query()
            ->with(['sysColor', 'roles:id,name'])
            ->where('is_active', true)
            ->findOrFail($widget);

        $override = \Modules\PkgWidgets\Models\WidgetUtilisateur::query()
            ->where('user_id', $targetUser->id)
            ->where('widget_id', $widgetModel->id)
            ->first();

        $context = WidgetFilterContext::fromRequest($targetUser, $filters);
        $rendered = app(\Modules\PkgWidgets\Services\WidgetService::class)->renderWidget(
            $widgetModel,
            $override,
            $targetUser,
            $context,
            $isPreviewMode,
            $request->boolean('force_show', true)
        );

        return response()->json([
            'success' => true,
            'widget_id' => (int) $widgetModel->id,
            'widget_key' => (string) $widgetModel->reference,
            'widget_type' => $rendered['type'],
            'widget_col_class' => $rendered['col_class'],
            'widget_html' => $rendered['html'],
            'auto_mode' => (bool) ($rendered['auto_mode'] ?? false),
            'has_actions_to_do' => (bool) ($rendered['has_actions_to_do'] ?? true),
            'auto_hidden' => (bool) ($rendered['auto_hidden'] ?? false),
        ]);
    }

    /**
     * Force l'actualisation des statistiques du périmètre actif (bouton global « Actualiser les données »).
     *
     * @DynamicPermissionIgnore
     */
    public function refreshStats(Request $request)
    {
        $this->authorizeAction('index');

        /** @var User $viewer */
        $viewer = Auth::user();
        $filters = $this->extractIndexFilters($request);
        $preview = $this->resolvePreviewTarget($filters);
        $targetUser = $preview['targetUser'] ?? $viewer;

        $resolvedScope = app(\Modules\PkgWidgets\Services\WidgetActionAuthorizer::class)->resolveDataScope($targetUser);
        $context = WidgetFilterContext::fromRequest($targetUser, $filters);
        $statScope = \Modules\PkgStatistiques\Services\DTO\StatScope::fromDashboardContext($targetUser, $resolvedScope, $context, true);

        app(\Modules\PkgStatistiques\Services\StatEngine::class)->refreshForScope($statScope);

        return response()->json([
            'success' => true,
            'message' => __('Données statistiques actualisées.'),
            'statsUpdatedAt' => now()->format('d/m/Y à H:i'),
        ]);
    }

    /**
     * Supprime les surcharges de l'utilisateur pour revenir au paramétrage par défaut des widgets.
     *
     * @DynamicPermissionIgnore
     */
    public function resetPreferences(Request $request)
    {
        $this->authorizeAction('index');
        $deleted = $this->widgetUtilisateurService->resetForUser((int) Auth::id());
        app(UserPackageParametreService::class)->setParametres((int) Auth::id(), 'PkgWidgets', [
            'ui_scale' => 1.0,
            'dashboard_view_type' => null,
            'crud_view_type' => null,
        ]);

        return response()->json([
            'success' => true,
            'ui_scale' => 1.0,
            'message' => __('Tableau de bord réinitialisé (:count préférence(s) supprimée(s)).', ['count' => $deleted]),
        ]);
    }

    /**
     * Enregistre les paramètres globaux du tableau de bord pour l'utilisateur (ex. ui_scale, view_type).
     *
     * @DynamicPermissionIgnore
     */
    public function saveDashboardSettings(Request $request)
    {
        $this->authorizeAction('index');
        $validated = $request->validate([
            'ui_scale' => ['nullable', 'numeric', 'min:0.8', 'max:1.3'],
            'view_type' => ['nullable', 'string', 'in:widgets,table'],
            'view_context' => ['nullable', 'string', 'in:dashboard,crud'],
        ]);

        $updates = [];
        $response = ['success' => true];

        if (array_key_exists('ui_scale', $validated) && $validated['ui_scale'] !== null) {
            $scale = round((float) $validated['ui_scale'], 2);
            $updates['ui_scale'] = $scale;
            $response['ui_scale'] = $scale;
            $response['message'] = __('Taille du tableau de bord enregistrée (:pct %).', ['pct' => (int) round($scale * 100)]);
        }

        if (array_key_exists('view_type', $validated) && $validated['view_type'] !== null) {
            $isDashboardContext = ($validated['view_context'] ?? 'dashboard') === 'dashboard';
            $settingKey = $this->resolveViewSettingKey($isDashboardContext);
            $updates[$settingKey] = $validated['view_type'];
            $response['view_type'] = $validated['view_type'];
            $response['message'] = $response['message'] ?? __("Mode d'affichage enregistré.");
        }

        if (!empty($updates)) {
            app(UserPackageParametreService::class)->setParametres((int) Auth::id(), 'PkgWidgets', $updates);
        }

        return response()->json($response);
    }

    /**
     * Édition en masse compatible avec les lignes paresseuses (widget_id négatif si `id` null).
     *
     * @DynamicPermissionIgnore
     */
    public function bulkUpdate(Request $request)
    {
        $this->authorizeAction('update');

        $validated = $request->validate([
            'widgetUtilisateur_ids' => 'required|array|min:1',
            'widgetUtilisateur_ids.*' => 'integer',
            'fields_modifiables' => 'required|array|min:1',
        ]);

        $allowedFields = array_values(array_intersect(
            $validated['fields_modifiables'],
            ['ordre', 'visible', 'titre', 'sous_titre']
        ));

        if (empty($allowedFields)) {
            return response()->json(['success' => false, 'message' => __('Aucun champ valide sélectionné.')], 422);
        }

        $attributes = [];
        foreach ($allowedFields as $field) {
            $val = $request->input($field);
            if ($field === 'visible') {
                $val = filter_var($val, FILTER_VALIDATE_BOOLEAN);
            } elseif ($field === 'ordre') {
                $val = $val !== null && $val !== '' ? (int) $val : null;
            } elseif (in_array($field, $this->nullableFields, true) && $val === '') {
                $val = null;
            }
            $attributes[$field] = $val;
        }

        /** @var User $user */
        $user = Auth::user();
        $updated = 0;
        $skippedObligatoire = 0;
        $configService = app(GroupeDashboardConfigService::class);
        $wantsHide = array_key_exists('visible', $attributes) && !$attributes['visible'];

        foreach ($validated['widgetUtilisateur_ids'] as $rawId) {
            $rawId = (int) $rawId;
            if ($rawId > 0) {
                $entity = $this->service->find($rawId);
                if (!$entity) {
                    continue;
                }
                $this->authorize('update', $entity);
                if ($wantsHide && $configService->isWidgetObligatoireForUser($user, (int) $entity->widget_id)) {
                    $skippedObligatoire++;
                    continue;
                }
                $this->service->update($rawId, $attributes);
                $updated++;
            } elseif ($rawId < 0) {
                $widget = Widget::where('is_active', true)->find(abs($rawId));
                if ($widget) {
                    $isAdmin = $user->hasAnyRole([\Modules\PkgAutorisation\Models\Role::RESPONSABLE_FORMATION_ROLE, 'root']);
                    $hasRoleAccess = $isAdmin || $widget->roles()->whereIn('roles.id', $user->roles()->pluck('roles.id'))->exists();
                    if (!$hasRoleAccess) {
                        continue;
                    }
                    if ($wantsHide && $configService->isWidgetObligatoireForUser($user, (int) $widget->id)) {
                        $skippedObligatoire++;
                        continue;
                    }
                    $this->widgetUtilisateurService->savePreference($user, $widget->id, $attributes);
                    $updated++;
                }
            }
        }

        $message = $skippedObligatoire > 0
            ? __('Mise à jour effectuée sur :count widget(s) (:skipped obligatoire(s) ignoré(s)).', ['count' => $updated, 'skipped' => $skippedObligatoire])
            : __('Mise à jour effectuée sur :count widget(s).', ['count' => $updated]);

        return response()->json([
            'success' => true,
            'message' => $message,
        ]);
    }

    /**
     * Suppression en masse (réinitialisation aux réglages par défaut) compatible avec les lignes paresseuses.
     *
     * @DynamicPermissionIgnore
     */
    public function bulkDelete(Request $request)
    {
        $this->authorizeAction('destroy');
        $ids = $request->input('ids', []);
        if (!is_array($ids) || empty($ids)) {
            return response()->json(['success' => false, 'message' => __('Aucun élément sélectionné.')], 422);
        }

        $deleted = 0;
        foreach ($ids as $rawId) {
            $id = (int) $rawId;
            if ($id <= 0) {
                continue;
            }
            $entity = $this->service->find($id);
            if (!$entity) {
                continue;
            }
            $this->authorize('delete', $entity);
            $this->service->destroy($id);
            $deleted++;
        }

        return response()->json([
            'success' => true,
            'message' => __(':count personnalisation(s) supprimée(s).', ['count' => $deleted]),
        ]);
    }

    protected function indexViewData(): array
    {
        return [
            'sectionOptions' => WidgetSectionEnum::options(),
            'typeOptions' => WidgetTypeEnum::options(),
            'widgets' => Widget::where('is_active', true)->orderBy('ordre')->get(),
            'users' => User::orderBy('name')->get(['id', 'name']),
        ];
    }

    /**
     * @param array<string, mixed> $filters
     * @return array{targetUser: ?User, isPreviewMode: bool, previewContext: array<string, mixed>}
     */
    private function resolvePreviewTarget(array &$filters): array
    {
        $current = Auth::user();
        if (!$current instanceof User) {
            return [
                'targetUser' => null,
                'isPreviewMode' => false,
                'previewContext' => [
                    'active' => false,
                    'apprenant_id' => '',
                    'label' => '',
                    'groupe' => '',
                ],
            ];
        }

        if (!empty($filters['apprenant_id'])) {
            $apprenant = WidgetFilterContext::resolvePreviewApprenantUser($current, (int) $filters['apprenant_id']);
            if ($apprenant && $apprenant->user instanceof User) {
                $requestedGroupeId = !empty($filters['groupe_id']) ? (int) $filters['groupe_id'] : null;
                $groupeLabel = $apprenant->groupes
                    ->when($requestedGroupeId, fn ($c) => $c->where('id', $requestedGroupeId))
                    ->map(fn ($g) => $g->code ?: $g->nom)
                    ->filter()
                    ->unique()
                    ->implode(', ');
                if ($groupeLabel === '') {
                    $groupeLabel = $apprenant->groupes
                        ->map(fn ($g) => $g->code ?: $g->nom)
                        ->filter()
                        ->unique()
                        ->implode(', ');
                }

                return [
                    'targetUser' => $apprenant->user,
                    'isPreviewMode' => true,
                    'previewContext' => [
                        'active' => true,
                        'apprenant_id' => (string) $apprenant->id,
                        'label' => trim(($apprenant->nom ?? '') . ' ' . ($apprenant->prenom ?? '')),
                        'groupe' => $groupeLabel,
                    ],
                ];
            }

            unset($filters['apprenant_id']);
        }

        $requestedUserId = $filters['user_id'] ?? null;
        if ($requestedUserId && $current->hasAnyRole([Role::RESPONSABLE_FORMATION_ROLE, 'root'])) {
            $resolved = User::find((int) $requestedUserId);
            if ($resolved instanceof User) {
                $isPreview = $resolved->id !== $current->id;

                return [
                    'targetUser' => $resolved,
                    'isPreviewMode' => $isPreview,
                    'previewContext' => [
                        'active' => $isPreview,
                        'apprenant_id' => $resolved->apprenant?->id ? (string) $resolved->apprenant->id : '',
                        'label' => $resolved->name,
                        'groupe' => $resolved->apprenant?->groupes?->map(fn ($g) => $g->code ?: $g->nom)->filter()->unique()->implode(', ') ?? '',
                    ],
                ];
            }
        }

        return [
            'targetUser' => $current,
            'isPreviewMode' => false,
            'previewContext' => [
                'active' => false,
                'apprenant_id' => '',
                'label' => '',
                'groupe' => '',
            ],
        ];
    }
}
