<?php

namespace Modules\PkgWidgets\Services;

use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Modules\Core\Services\ActiveRoleService;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgWidgets\Enums\WidgetSectionEnum;
use Modules\PkgWidgets\Enums\WidgetTypeEnum;
use Modules\PkgWidgets\Models\Widget;
use Modules\PkgWidgets\Models\WidgetUtilisateur;
use Modules\PkgWidgets\Services\Base\BaseWidgetUtilisateurService;
use Modules\PkgWidgets\Widgets\WidgetFilterContext;

/**
 * Service métier WidgetUtilisateur (Lecture directe de `widgets` + Surcharges paresseuses).
 */
class WidgetUtilisateurService extends BaseWidgetUtilisateurService
{
    protected ?int $tableRefreshInterval = null;
    protected array $index_with_relations = ['user', 'widget.sysColor', 'widget.roles'];

    protected array $inlineEditableFields = [
        'ordre',
        'visible',
        'titre',
    ];

    protected array $inlineFieldTypes = [
        'ordre' => 'string',
        'visible' => 'boolean',
        'titre' => 'string',
    ];

    public function editableFieldsByRoles(): array
    {
        return [
            'user_id' => ['root'],
            'widget_id' => ['root'],
        ];
    }

    public function getViewTypes(): array
    {
        return [
            [
                'type' => 'widgets',
                'label' => __('Vue Widgets'),
                'icon' => 'fas fa-th-large',
            ],
            [
                'type' => 'table',
                'label' => __('Vue Tableau'),
                'icon' => 'fas fa-table',
            ],
        ];
    }

    public function shouldScopeByOwnership(): bool
    {
        return Auth::check();
    }

    public function createInstance(array $data = [])
    {
        $item = parent::createInstance($data);
        $item->visible ??= true;
        $item->ordre ??= 1;

        return $item;
    }

    public function initFieldsFilterable(): void
    {
        $this->fieldsFilterable = [
            [
                'label' => __('PkgWidgets::widgetUtilisateur.section'),
                'field' => 'section',
                'type' => 'Select',
                'placeholder' => __('Toutes sections'),
                'options' => WidgetSectionEnum::options(),
            ],
            [
                'label' => __('PkgWidgets::widgetUtilisateur.type'),
                'field' => 'type',
                'type' => 'Select',
                'placeholder' => __('Tous types'),
                'options' => WidgetTypeEnum::options(),
            ],
            [
                'label' => __('PkgWidgets::widgetUtilisateur.visible'),
                'field' => 'visible',
                'type' => 'Boolean',
                'placeholder' => __('Visibilité'),
                'options' => [
                    ['id' => '1', 'label' => __('Oui')],
                    ['id' => '0', 'label' => __('Non')],
                ],
            ],
        ];
    }

    /**
     * Retourne les widgets visibles d'un utilisateur par fusion lecture directe + surcharges.
     */
    public function getWidgetUtilisateurOfCurrentUser(): Collection
    {
        $user = Auth::user();
        if (!$user instanceof User) {
            return collect();
        }

        return $this->resolveEntriesForUser($user)
            ->filter(static fn (array $entry) => $entry['visible'] === true)
            ->values();
    }

    /**
     * Fusionne les widgets autorisés pour les rôles de `$user` avec ses surcharges `widget_utilisateurs`
     * sans effectuer aucune écriture en base de données.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function resolveEntriesForUser(User $user): Collection
    {
        $activeRole = app(ActiveRoleService::class)->getActiveRole($user);
        $roleIds = $activeRole !== null
            ? $user->roles()->where('roles.name', $activeRole)->pluck('roles.id')->all()
            : $user->roles()->pluck('roles.id')->all();

        $catalogQuery = Widget::query()
            ->where('is_active', true)
            ->where('reference', '!=', 'ApprenantsSansTacheEnCoursWidget')
            ->with(['sysColor', 'roles:id,name']);

        if (!empty($roleIds)) {
            $catalogQuery->whereHas('roles', static fn ($q) => $q->whereIn('roles.id', $roleIds));
        } else {
            $catalogQuery->whereRaw('1 = 0');
        }

        $widgets = $catalogQuery->orderBy('ordre')->orderBy('id')->get();
        $configService = app(GroupeDashboardConfigService::class);
        $applyGroupRules = $configService->isApprenantContext($user);
        $groupRules = $applyGroupRules ? $configService->resolveWidgetRulesForApprenant($user) : [];
        if ($applyGroupRules && !empty($groupRules)) {
            $widgets = $widgets->filter(static function (Widget $widget) use ($groupRules): bool {
                $rule = $groupRules[$widget->id] ?? null;

                return $rule === null || (bool) ($rule['is_active'] ?? true);
            })->values();
        }

        $overrides = WidgetUtilisateur::query()
            ->where('user_id', $user->id)
            ->get()
            ->keyBy('widget_id');

        return $widgets->map(function (Widget $widget) use ($overrides, $user, $groupRules) {
            /** @var WidgetUtilisateur|null $override */
            $override = $overrides->get($widget->id);
            $isObligatoire = (bool) ($groupRules[$widget->id]['is_obligatoire'] ?? false);
            $typeValue = $widget->type instanceof WidgetTypeEnum
                ? $widget->type->value
                : (string) ($widget->type ?? 'card');
            $sectionValue = $widget->section instanceof WidgetSectionEnum
                ? $widget->section->value
                : (string) ($widget->section ?? '');

            $typeEnum = WidgetTypeEnum::tryFrom($typeValue) ?? WidgetTypeEnum::CARD;
            $colSpan = (int) ($override?->getParametre('col_span', 1) ?? 1);
            $colClass = $typeEnum->colClass();
            if ($colSpan === 2) {
                $colClass = $typeEnum === WidgetTypeEnum::CARD
                    ? 'col-span-1 md:col-span-2 lg:col-span-2'
                    : 'col-span-1 lg:col-span-2';
            }

            return [
                'widget_model' => $widget,
                'override_model' => $override,
                'id' => $override?->id,
                'widget_id' => $widget->id,
                'user_id' => $user->id,
                'widget_key' => (string) $widget->reference,
                'widget_slug' => $widget->slug,
                'widget_name' => (string) $widget->name,
                'icon' => (string) ($widget->icon ?: 'fas fa-chart-pie'),
                'titre' => (string) ($override?->titre ?: $widget->name),
                'sous_titre' => (string) ($override?->sous_titre ?? $widget->label ?? ''),
                'ordre' => $override !== null ? (int) $override->ordre : (int) ($widget->ordre ?? 100),
                'visible' => $isObligatoire ? true : ($override !== null ? (bool) $override->visible : (bool) ($widget->is_default_visible ?? true)),
                'is_obligatoire' => $isObligatoire,
                'is_expanded' => $override !== null ? (bool) ($override->is_expanded ?? false) : false,
                'parametres' => $override?->parametres ?? [],
                'is_customized' => $override !== null,
                'type' => $typeValue,
                'section' => $sectionValue,
                'package' => 'PkgWidgets',
                'sysColor_hex' => (string) ($widget->sysColor?->hex ?? '#17a2b8'),
                'widget_col_class' => $colClass,
            ];
        })->sortBy([
            ['ordre', 'asc'],
            ['widget_id', 'asc'],
        ])->values();
    }

    /**
     * Construit le payload complet (items, meta, stats, permissions, hiddenWidgets) pour `index()`.
     *
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     */
    public function buildDashboardListing(array $params, int $perPage, string $viewType, ?User $targetUser = null, bool $isPreviewMode = false): array
    {
        $user = $targetUser ?: Auth::user();
        if (!$user instanceof User) {
            return [
                'items' => collect(),
                'meta' => ['current_page' => 1, 'last_page' => 1, 'per_page' => $perPage, 'total' => 0, 'from' => 0, 'to' => 0],
                'stats' => [],
                'hiddenWidgets' => [],
                'permissionsByItem' => ['update' => [], 'delete' => [], 'view' => []],
            ];
        }

        $allEntries = $this->resolveEntriesForUser($user);
        $hiddenWidgets = $allEntries
            ->filter(static fn (array $e) => !$e['visible'] && empty($e['is_obligatoire']))
            ->map(static fn (array $e) => [
                'widget_id' => $e['widget_id'],
                'titre' => $e['titre'],
                'type' => $e['type'],
                'icon' => $e['icon'],
            ])
            ->values()
            ->all();

        $totalCount = $allEntries->count();
        $visibleCount = $allEntries->where('visible', true)->count();
        $stats = [
            ['icon' => 'fas fa-database', 'label' => __('Total'), 'code' => 'total', 'value' => $totalCount],
            ['icon' => 'fas fa-eye', 'label' => __('Visibles'), 'code' => 'visible_yes', 'value' => $visibleCount, 'filterField' => 'visible', 'filterValue' => '1'],
            ['icon' => 'fas fa-eye-slash', 'label' => __('Masqués'), 'code' => 'visible_no', 'value' => $totalCount - $visibleCount, 'filterField' => 'visible', 'filterValue' => '0'],
        ];

        $countsBySection = $allEntries->groupBy('section')->map->count();
        foreach (WidgetSectionEnum::cases() as $sectionCase) {
            $sectionCount = (int) ($countsBySection[$sectionCase->value] ?? 0);
            if ($sectionCount > 0) {
                $stats[] = [
                    'icon' => $sectionCase->icon(),
                    'label' => $sectionCase->label(),
                    'code' => 'section_' . $sectionCase->value,
                    'value' => $sectionCount,
                    'filterField' => 'section',
                    'filterValue' => $sectionCase->value,
                ];
            }
        }

        $filters = is_array($params['filters'] ?? null) ? $params['filters'] : [];
        $search = mb_strtolower(trim((string) ($params['search'] ?? '')));

        $filtered = $allEntries->filter(function (array $entry) use ($filters, $search, $viewType) {
            if ($viewType === 'widgets' && !array_key_exists('visible', $filters)) {
                if (!$entry['visible']) {
                    return false;
                }
            }

            if (array_key_exists('visible', $filters) && $filters['visible'] !== '' && $filters['visible'] !== null) {
                $expectedVisible = filter_var($filters['visible'], FILTER_VALIDATE_BOOLEAN);
                if ($entry['visible'] !== $expectedVisible) {
                    return false;
                }
            }

            if (!empty($filters['section']) && $entry['section'] !== (string) $filters['section']) {
                return false;
            }

            if (!empty($filters['type']) && $entry['type'] !== (string) $filters['type']) {
                return false;
            }

            if ($search !== '') {
                $haystack = mb_strtolower("{$entry['titre']} {$entry['sous_titre']} {$entry['widget_key']} {$entry['widget_slug']} {$entry['section']} {$entry['type']}");
                if (!str_contains($haystack, $search)) {
                    return false;
                }
            }

            return true;
        });

        $sortField = (string) ($params['sort'] ?? 'ordre');
        $sortDir = strtolower((string) ($params['dir'] ?? 'asc')) === 'desc' ? 'desc' : 'asc';
        $allowedSorts = ['ordre', 'titre', 'type', 'section', 'visible', 'widget_name'];
        if (!in_array($sortField, $allowedSorts, true)) {
            $sortField = 'ordre';
        }
        $filtered = $sortDir === 'desc'
            ? $filtered->sortByDesc($sortField)->values()
            : $filtered->sortBy($sortField)->values();

        $effectivePerPage = $viewType === 'widgets' ? max($perPage, 50) : max(5, $perPage);
        $page = max(1, (int) ($params['page'] ?? request()->query('page', 1)));
        $sliced = $filtered->forPage($page, $effectivePerPage)->values();

        $paginator = new LengthAwarePaginator(
            $sliced,
            $filtered->count(),
            $effectivePerPage,
            $page
        );

        $widgetService = app(WidgetService::class);
        $filterContext = $viewType === 'widgets'
            ? WidgetFilterContext::fromRequest($user, $filters)
            : null;
        $permissionsByItem = ['update' => [], 'delete' => [], 'view' => []];
        $canEditOwn = (Auth::user()?->can('edit-widgetUtilisateur') ?? false)
            || (Auth::user()?->can('index-widgetUtilisateur') ?? false);
        $canShowOwn = Auth::user()?->can('show-widgetUtilisateur') ?? false;

        $serialized = $sliced->map(function (array $entry) use ($viewType, $widgetService, $user, $filterContext, &$permissionsByItem, $canEditOwn, $canShowOwn, $isPreviewMode) {
            /** @var Widget $widgetModel */
            $widgetModel = $entry['widget_model'];
            /** @var WidgetUtilisateur|null $overrideModel */
            $overrideModel = $entry['override_model'];

            if ($overrideModel) {
                $isOwner = (int) $overrideModel->user_id === (int) Auth::id();
                $permissionsByItem['update'][$overrideModel->id] = $isPreviewMode
                    ? false
                    : ($isOwner && $canEditOwn ? true : Gate::check('update', $overrideModel));
                $permissionsByItem['delete'][$overrideModel->id] = $isPreviewMode ? false : Gate::check('delete', $overrideModel);
                $permissionsByItem['view'][$overrideModel->id] = Gate::check('view', $overrideModel);
            } else {
                $permissionsByItem['update']['w-' . $entry['widget_id']] = $isPreviewMode ? false : $canEditOwn;
                $permissionsByItem['view']['w-' . $entry['widget_id']] = $canShowOwn;
            }

            $item = collect($entry)->except(['widget_model', 'override_model'])->all();
            if ($viewType === 'widgets') {
                $rendered = $widgetService->renderWidget($widgetModel, $overrideModel, $user, $filterContext, $isPreviewMode);
                $item['widget_type'] = $rendered['type'];
                $item['widget_col_class'] = $rendered['col_class'];
                $item['widget_html'] = $rendered['html'];
            }

            return $item;
        });

        if ($isPreviewMode) {
            $permissionsByItem['update'] = [];
            $permissionsByItem['delete'] = [];
        }

        return [
            'items' => $serialized,
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'from' => $paginator->firstItem() ?? 0,
                'to' => $paginator->lastItem() ?? 0,
            ],
            'stats' => $stats,
            'hiddenWidgets' => $hiddenWidgets,
            'permissionsByItem' => $permissionsByItem,
        ];
    }

    /**
     * Vérifie si l'utilisateur dispose d'au moins un widget de la section `recherche` dans sa configuration BDD.
     */
    public function userHasRechercheWidgets(User $user, ?Collection $entries = null): bool
    {
        $resolved = $entries ?? $this->resolveEntriesForUser($user);

        return $resolved->contains(
            static fn (array $entry) => ($entry['section'] ?? '') === WidgetSectionEnum::RECHERCHE->value
        );
    }

    /**
     * Empreinte légère multi-tables pour court-circuiter les polls `3 s` lorsque rien n'a changé.
     *
     * @param array<string, mixed> $params
     */
    public function getRefreshVersionHash(array $params = [], ?User $targetUser = null): ?string
    {
        $user = $targetUser ?: Auth::user();
        if (!$user instanceof User) {
            return null;
        }

        try {
            $tables = [
                ['name' => 'widgets', 'userCol' => null],
                ['name' => 'widget_utilisateurs', 'userCol' => 'user_id'],
                ['name' => 'groupe_dashboard_configs', 'userCol' => null],
                ['name' => 'groupe_dashboard_widgets', 'userCol' => null],
                ['name' => 'presences', 'userCol' => null],
                ['name' => 'seance_formations', 'userCol' => null],
                ['name' => 'realisation_taches', 'userCol' => null],
                ['name' => 'historique_realisation_taches', 'userCol' => null],
                ['name' => 'tache_affectations', 'userCol' => null],
                ['name' => 'taches', 'userCol' => null],
                ['name' => 'projets', 'userCol' => null],
                ['name' => 'affectation_projets', 'userCol' => null],
                ['name' => 'realisation_projets', 'userCol' => null],
                ['name' => 'live_codings', 'userCol' => null],
                ['name' => 'revision_taches', 'userCol' => null],
                ['name' => 'suivi_accompagnements', 'userCol' => null],
                ['name' => 'realisation_micro_competences', 'userCol' => null],
                ['name' => 'alignement_uas', 'userCol' => null],
                ['name' => 'session_formations', 'userCol' => null],
                ['name' => 'chapitres', 'userCol' => null],
                ['name' => 'workflow_validation_sessions', 'userCol' => null],
                ['name' => 'session_validations', 'userCol' => null],
                ['name' => 'chapitre_validations', 'userCol' => null],
                ['name' => 'discussions', 'userCol' => null],
                ['name' => 'discussion_messages', 'userCol' => null],
                ['name' => 'user_package_parametres', 'userCol' => 'user_id'],
            ];

            $sources = [];
            foreach ($tables as $entry) {
                $table = $entry['name'];
                if (!\Illuminate\Support\Facades\Schema::hasTable($table)) {
                    continue;
                }
                $query = DB::table($table);
                if ($entry['userCol'] !== null) {
                    $query->where($entry['userCol'], $user->id);
                }
                $row = $query->selectRaw('COUNT(*) as c, MAX(updated_at) as m')->first();
                $sources[$table] = [(int) ($row->c ?? 0), (string) ($row->m ?? '')];
            }

            if (\Illuminate\Support\Facades\Schema::hasTable('widget_utilisateurs')) {
                $sources['widget_utilisateurs_order'] = DB::table('widget_utilisateurs')
                    ->where('user_id', $user->id)
                    ->orderBy('ordre')
                    ->orderBy('widget_id')
                    ->get(['widget_id', 'ordre', 'visible', 'is_expanded'])
                    ->map(static fn ($r): string => "{$r->widget_id}:{$r->ordre}:{$r->visible}:{$r->is_expanded}")
                    ->implode(',');
            }

            if (\Illuminate\Support\Facades\Schema::hasTable('role_widget')) {
                $sources['role_widget'] = DB::table('role_widget')->count();
            }

            return md5((string) json_encode([
                'user_id' => $user->id,
                'active_role' => app(ActiveRoleService::class)->getActiveRole($user),
                'anonymized_mode' => WidgetFilterContext::isAnonymizedForUser($user),
                'sources' => $sources,
                'params' => [
                    'search' => (string) ($params['search'] ?? ''),
                    'sort' => (string) ($params['sort'] ?? ''),
                    'dir' => (string) ($params['dir'] ?? ''),
                    'page' => (int) ($params['page'] ?? 1),
                    'per_page' => (int) ($params['per_page'] ?? $this->paginationLimit),
                    'filters' => $params['filters'] ?? [],
                    'view_type' => (string) ($params['view_type'] ?? 'widgets'),
                ],
            ]));
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Crée ou met à jour la préférence paresseuse d'un utilisateur pour un widget donné.
     *
     * @param array<string, mixed> $attributes
     */
    public function savePreference(User $user, int $widgetId, array $attributes = []): WidgetUtilisateur
    {
        $widget = Widget::where('is_active', true)->findOrFail($widgetId);
        if (array_key_exists('visible', $attributes) && !(bool) $attributes['visible']) {
            if (app(GroupeDashboardConfigService::class)->isWidgetObligatoireForUser($user, (int) $widget->id)) {
                throw ValidationException::withMessages([
                    'visible' => [__('Ce widget est obligatoire et ne peut pas être masqué.')],
                ]);
            }
        }
        $existing = WidgetUtilisateur::where('user_id', $user->id)
            ->where('widget_id', $widget->id)
            ->first();

        $values = [
            'ordre' => array_key_exists('ordre', $attributes)
                ? (int) $attributes['ordre']
                : ($existing?->ordre ?? (int) ($widget->ordre ?? 100)),
            'visible' => array_key_exists('visible', $attributes)
                ? (bool) $attributes['visible']
                : ($existing?->visible ?? (bool) ($widget->is_default_visible ?? true)),
            'is_expanded' => array_key_exists('is_expanded', $attributes)
                ? (bool) $attributes['is_expanded']
                : (bool) ($existing?->is_expanded ?? false),
            'titre' => array_key_exists('titre', $attributes)
                ? $attributes['titre']
                : ($existing?->titre ?? $widget->name),
            'sous_titre' => array_key_exists('sous_titre', $attributes)
                ? $attributes['sous_titre']
                : ($existing?->sous_titre ?? $widget->label),
        ];

        if (array_key_exists('parametres', $attributes) && is_array($attributes['parametres'])) {
            $existingParams = is_array($existing?->parametres) ? $existing->parametres : [];
            $values['parametres'] = array_merge($existingParams, $attributes['parametres']);
        } elseif ($existing !== null && is_array($existing->parametres)) {
            $values['parametres'] = $existing->parametres;
        }

        $saved = WidgetUtilisateur::updateOrCreate(
            ['user_id' => $user->id, 'widget_id' => $widget->id],
            $values
        );

        if ((int) ($attributes['parametres']['col_span'] ?? 0) === 2) {
            $this->alignRowOrderOnExpand($user, $widget);
            $saved->refresh();
        }

        return $saved;
    }

    /**
     * Si un widget passe à 2 colonnes depuis la partie droite d'une ligne déjà occupée,
     * il remonte juste devant le premier widget de sa ligne pour conserver son rang en tête de ligne.
     */
    protected function alignRowOrderOnExpand(User $user, Widget $targetWidget): void
    {
        $entries = $this->resolveEntriesForUser($user);
        $targetType = $targetWidget->type instanceof WidgetTypeEnum
            ? $targetWidget->type->value
            : (string) ($targetWidget->type ?? 'card');
        $isCardGroup = $targetType === WidgetTypeEnum::CARD->value;

        $groupVisible = $entries
            ->filter(static fn (array $entry): bool => ($entry['visible'] ?? false) === true && (($entry['type'] === 'card') === $isCardGroup))
            ->values();

        $targetIdx = $groupVisible->search(static fn (array $entry): bool => (int) $entry['widget_id'] === (int) $targetWidget->id);
        if ($targetIdx === false) {
            return;
        }

        $rowCapacity = $isCardGroup ? 4 : 2;
        $rowStartIdx = 0;
        $used = 0;

        foreach ($groupVisible as $idx => $entry) {
            $span = ((int) ($entry['parametres']['col_span'] ?? 1)) === 2 ? 2 : 1;

            if ($idx === $targetIdx) {
                if ($used > 0 && ($used + 2 > $rowCapacity)) {
                    $rowStartWidgetId = (int) $groupVisible[$rowStartIdx]['widget_id'];
                    $allIds = $entries->pluck('widget_id')->map(static fn ($id): int => (int) $id)->values()->all();
                    $reorderedIds = array_values(array_filter(
                        $allIds,
                        static fn (int $id): bool => $id !== (int) $targetWidget->id
                    ));
                    $insertPos = array_search($rowStartWidgetId, $reorderedIds, true);
                    if ($insertPos !== false) {
                        array_splice($reorderedIds, $insertPos, 0, [(int) $targetWidget->id]);
                        $this->reorderForUser($user, $reorderedIds);
                    }
                }
                return;
            }

            if ($used + $span > $rowCapacity) {
                $rowStartIdx = $idx;
                $used = $span;
            } else {
                $used += $span;
            }

            if ($used >= $rowCapacity) {
                $rowStartIdx = $idx + 1;
                $used = 0;
            }
        }
    }

    /**
     * Persiste le nouvel ordre des widgets pour un utilisateur suite à un drag-and-drop.
     *
     * @param array<int, int|string> $orderedWidgetIds
     */
    public function reorderForUser(User $user, array $orderedWidgetIds): void
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $orderedWidgetIds))));
        if (empty($ids)) {
            return;
        }

        DB::transaction(function () use ($user, $ids) {
            $widgets = Widget::where('is_active', true)->whereIn('id', $ids)->get()->keyBy('id');
            foreach ($ids as $index => $widgetId) {
                $widget = $widgets->get($widgetId);
                if (!$widget) {
                    continue;
                }
                $this->savePreference($user, $widgetId, ['ordre' => $index + 1]);
            }
        });
    }

    public function resetForUser(int $userId): int
    {
        return WidgetUtilisateur::where('user_id', $userId)->delete();
    }

    public function deleteAllWidgetUtilisateursByWidgetId(int $widgetId): int
    {
        return WidgetUtilisateur::where('widget_id', $widgetId)->delete();
    }

    public function deleteWidgetUtilisateursNotInRoles(int $widgetId, array $roleIds): int
    {
        if (empty($roleIds)) {
            return WidgetUtilisateur::where('widget_id', $widgetId)->delete();
        }

        return WidgetUtilisateur::where('widget_id', $widgetId)
            ->whereDoesntHave('user.roles', static function ($query) use ($roleIds) {
                $query->whereIn('roles.id', $roleIds);
            })
            ->delete();
    }
}
