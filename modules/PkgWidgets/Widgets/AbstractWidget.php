<?php

namespace Modules\PkgWidgets\Widgets;

use Illuminate\Support\Str;
use Modules\Core\Services\ActiveRoleService;
use Modules\Core\Services\SysColorService;
use Modules\Core\Services\SysColorThemeResolver;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgWidgets\Enums\WidgetEtatEnum;
use Modules\PkgWidgets\Enums\WidgetSectionEnum;
use Modules\PkgWidgets\Enums\WidgetTypeEnum;
use Modules\PkgWidgets\Models\Widget;
use Modules\PkgWidgets\Models\WidgetUtilisateur;
use Modules\PkgWidgets\Services\WidgetActionAuthorizer;
use Throwable;

/**
 * Classe mère minimaliste d'un widget applicatif (`1 widget = 1 classe PHP`).
 */
abstract class AbstractWidget
{
    public const MAX_WIDGET_ITEMS = 50;

    protected ?WidgetFilterContext $filterContext = null;

    protected ?User $currentRenderUser = null;

    protected bool $currentPreviewMode = false;

    public function setFilterContext(?WidgetFilterContext $context): static
    {
        $this->filterContext = $context;

        return $this;
    }

    protected function resolveFilterContext(User $user): WidgetFilterContext
    {
        return $this->filterContext ?? WidgetFilterContext::fromRequest($user);
    }

    protected function activeFilterContext(?WidgetFilterContext $context = null): ?WidgetFilterContext
    {
        $resolved = $context ?? $this->filterContext;

        return ($resolved && $resolved->hasActiveFilter) ? $resolved : null;
    }

    public function key(): string
    {
        return class_basename(static::class);
    }

    public static function resolveSlugFromKey(string $key): string
    {
        $clean = preg_replace('/[^A-Za-z0-9_-].*$/', '', $key) ?: 'widget';
        $base = Str::endsWith($clean, 'Widget') && strlen($clean) > 6
            ? substr($clean, 0, -6)
            : $clean;

        $slug = Str::kebab($base);

        return $slug !== '' ? $slug : (Str::slug($clean) ?: 'widget');
    }

    public function defaultSlug(): string
    {
        return self::resolveSlugFromKey($this->key());
    }

    public function defaultGuideAnchor(): ?string
    {
        return null;
    }

    abstract public function defaultName(): string;

    public function defaultLabel(): string
    {
        return $this->defaultName();
    }

    public function defaultDefinitionMetier(): ?string
    {
        return null;
    }

    public function defaultFormuleLabel(): ?string
    {
        return null;
    }

    public function defaultIcon(): string
    {
        return 'fas fa-chart-pie';
    }

    public function defaultColorHex(): string
    {
        return '#17a2b8';
    }

    public function defaultColorReference(): ?string
    {
        return 'info';
    }

    public function defaultType(): WidgetTypeEnum
    {
        return WidgetTypeEnum::CARD;
    }

    public function defaultSection(): WidgetSectionEnum
    {
        return WidgetSectionEnum::KPI;
    }

    public function defaultCrudRoute(): ?string
    {
        return null;
    }

    public function defaultDetailRoute(User $user, ?WidgetFilterContext $context = null): ?string
    {
        return null;
    }

    public function defaultOrder(): int
    {
        return 100;
    }

    /**
     * Noms des rôles autorisés par défaut lors de la synchronisation du catalogue `widgets`.
     *
     * @return array<int, string>
     */
    public function defaultRoles(): array
    {
        return [];
    }

    /**
     * Nom de la vue Blade utilisée pour afficher ce widget (surchargeable par widget).
     */
    public function view(WidgetTypeEnum $resolvedType): string
    {
        return $resolvedType->view();
    }

    /**
     * Calcule les données simples consommées par la vue Blade du widget (legacy pré-Itération 1).
     *
     * @return array<string, mixed>
     */
    protected function resolve(User $user, ?WidgetUtilisateur $preference = null): array
    {
        return [];
    }

    /**
     * Contrat officiel de fiabilité : retourne un `WidgetDataResult` portant l'un des 7 états.
     */
    public function getData(User $user, ?WidgetUtilisateur $preference = null): WidgetDataResult
    {
        if (!$this->userCanAccess($user)) {
            return WidgetDataResult::accesInterdit();
        }

        $previousUser = $this->currentRenderUser;
        $this->currentRenderUser = $user;

        try {
            $payload = $this->resolve($user, $preference);
        } catch (Throwable $e) {
            return WidgetDataResult::sourceEnErreur($e->getMessage());
        } finally {
            $this->currentRenderUser = $previousUser;
        }

        $type = $this->defaultType();
        if ($type === WidgetTypeEnum::TABLE && empty($payload['rows'])) {
            return WidgetDataResult::aucunEnregistrement(__('Aucune donnée à afficher.'), $payload);
        }
        if ($type === WidgetTypeEnum::LISTE && empty($payload['items'])) {
            return WidgetDataResult::aucunEnregistrement(__('Aucune donnée à afficher.'), $payload);
        }

        return WidgetDataResult::disponible($payload);
    }

    protected function userCanAccess(User $user, ?Widget $widget = null): bool
    {
        $activeRoleService = app(ActiveRoleService::class);
        if ($activeRoleService->hasActiveUiRole($user, 'root')) {
            return true;
        }

        $widgetModel = $widget ?? $this->resolveWidgetModel();
        if ($widgetModel && $widgetModel->exists) {
            $widgetModel->loadMissing('roles:id,name');
            $dbRoles = $widgetModel->roles->pluck('name')->all();

            return !empty($dbRoles) && $activeRoleService->hasActiveUiRole($user, $dbRoles);
        }

        if ($activeRoleService->hasActiveUiRole($user, Role::RESPONSABLE_FORMATION_ROLE)) {
            return true;
        }

        $allowedRoles = $this->defaultRoles();
        if (empty($allowedRoles)) {
            return true;
        }

        return $activeRoleService->hasActiveUiRole($user, $allowedRoles);
    }

    public function canAccessDetail(User $user): bool
    {
        return $this->userCanAccess($user, $this->resolveWidgetModel());
    }

    protected function resolveWidgetModel(): ?Widget
    {
        return Widget::query()
            ->with('roles:id,name')
            ->where('reference', $this->key())
            ->first();
    }

    /**
     * Détermine si le widget comporte au moins une action à réaliser (pilote le mode `Affichage automatique`).
     */
    public function hasActionsToDo(WidgetDataResult $result): bool
    {
        if ($result->etat === WidgetEtatEnum::AUCUN_ENREGISTREMENT) {
            return false;
        }
        if (!$result->canRenderData()) {
            return true;
        }

        $payload = $result->payload;
        if (array_key_exists('has_actions_to_do', $payload)) {
            return (bool) $payload['has_actions_to_do'];
        }
        if (isset($payload['rows']) && is_array($payload['rows'])) {
            return count($payload['rows']) > 0;
        }
        if (isset($payload['items']) && is_array($payload['items'])) {
            return count($payload['items']) > 0;
        }

        return ((int) ($payload['count'] ?? 0)) > 0;
    }

    /**
     * Construit le `StatScope` normalisé pour consommer `PkgStatistiques\Services\StatEngine`.
     */
    protected function buildStatScope(User $user, ?WidgetFilterContext $context = null, bool $forceRefresh = false): \Modules\PkgStatistiques\Services\DTO\StatScope
    {
        return \Modules\PkgStatistiques\Services\DTO\StatScope::fromDashboardContext(
            $user,
            $this->resolveDataScope($user),
            $this->activeFilterContext($context),
            $forceRefresh
        );
    }

    /**
     * Résout le type final, les couleurs et rend le fragment HTML du widget.
     *
     * @return array{type: string, col_class: string, html: string, auto_mode: bool, has_actions_to_do: bool, auto_hidden: bool}
     */
    public function render(Widget $widget, ?WidgetUtilisateur $preference, User $user, ?WidgetFilterContext $context = null, bool $isPreviewMode = false, bool $forceShow = false): array
    {
        $resolvedType = $widget->type instanceof WidgetTypeEnum
            ? $widget->type
            : (WidgetTypeEnum::tryFrom((string) $widget->type) ?? $this->defaultType());

        $title = $preference?->titre ?: ($widget->name ?: $this->defaultName());
        $subtitle = $preference?->sous_titre ?: ($widget->label ?: $this->defaultLabel());
        $icon = $widget->icon ?: $this->defaultIcon();
        $bgColor = $widget->sysColor?->hex ?: $this->defaultColorHex();
        $textColor = app(SysColorService::class)->getTextColorForBackground($bgColor);
        $tone = self::resolveActiveUiTone($bgColor);
        $colorSlug = self::resolveSysColorSlug($widget->sysColor?->reference ?? $this->defaultColorReference() ?? $bgColor);
        $definitionMetier = $widget->definition_metier ?: $this->defaultDefinitionMetier();
        $formuleLabel = $widget->formule_label ?: $this->defaultFormuleLabel();

        $this->setFilterContext($context);
        $previousUser = $this->currentRenderUser;
        $previousPreview = $this->currentPreviewMode;
        $this->currentRenderUser = $user;
        $this->currentPreviewMode = $isPreviewMode;

        try {
            $result = $this->userCanAccess($user, $widget)
                ? $this->getData($user, $preference)
                : WidgetDataResult::accesInterdit();
        } catch (Throwable $e) {
            $result = WidgetDataResult::sourceEnErreur($e->getMessage());
        } finally {
            $this->setFilterContext(null);
            $this->currentRenderUser = $previousUser;
            $this->currentPreviewMode = $previousPreview;
        }

        $autoMode = (bool) ($preference?->getParametre('auto_mode', false) ?? false);
        $hasActionsToDo = $this->hasActionsToDo($result);
        $autoHidden = $autoMode && !$forceShow && !$hasActionsToDo && $resolvedType !== WidgetTypeEnum::CARD;

        $colSpan = (int) ($preference?->getParametre('col_span', 1) ?? 1);
        $colClass = $resolvedType->colClass();
        if ($colSpan === 2) {
            $colClass = $resolvedType === WidgetTypeEnum::CARD
                ? 'col-span-1 md:col-span-2 lg:col-span-2'
                : 'col-span-1 lg:col-span-2';
        }

        if ($autoHidden) {
            return [
                'type' => $resolvedType->value,
                'col_class' => $colClass,
                'html' => '',
                'auto_mode' => true,
                'has_actions_to_do' => false,
                'auto_hidden' => true,
            ];
        }

        $displayPayload = $this->prepareDisplayPayload($result->payload, $user, $context, $isPreviewMode);

        try {
            $html = view($this->view($resolvedType), [
                'widget' => $widget,
                'widgetUtilisateur' => $preference,
                'widgetSlug' => $this->defaultSlug(),
                'widgetReference' => $widget->reference ?: $this->key(),
                'guideAnchor' => $this->defaultGuideAnchor(),
                'title' => $title,
                'subtitle' => $subtitle,
                'icon' => $icon,
                'bgColor' => $bgColor,
                'textColor' => $textColor,
                'tone' => $tone,
                'colorSlug' => $colorSlug,
                'payload' => $displayPayload,
                'result' => $result,
                'etat' => $result->etat,
                'definitionMetier' => $definitionMetier,
                'formuleLabel' => $formuleLabel,
                'derniereMaj' => $result->derniereMaj,
                'isPreviewMode' => $isPreviewMode,
                'autoMode' => $autoMode,
                'hasActionsToDo' => $hasActionsToDo,
            ])->render();
        } catch (Throwable $e) {
            $html = view('PkgWidgets::widget.types.error', [
                'widget' => $widget,
                'widgetSlug' => $this->defaultSlug(),
                'widgetReference' => $widget->reference ?: $this->key(),
                'title' => $title,
                'errorMessage' => $e->getMessage(),
            ])->render();
        }

        return [
            'type' => $resolvedType->value,
            'col_class' => $colClass,
            'html' => $html,
            'auto_mode' => $autoMode,
            'has_actions_to_do' => $hasActionsToDo,
            'auto_hidden' => false,
        ];
    }

    /**
     * Résout un slug SysColor canonique (`21` slugs traduits par thème) depuis une référence ou un code hex.
     */
    public static function resolveSysColorSlug(?string $slugOrHex, string $fallback = 'secondary'): string
    {
        $clean = strtolower(trim((string) $slugOrHex));
        if ($clean === '') {
            return $fallback;
        }

        // Alias hex gris neutres utilisés par certains indicateurs de widgets
        if (in_array($clean, ['#e9ecef', '#dee2e6', '#adb5bd', '#ced4da', 'neutral'], true)) {
            return 'secondary';
        }
        if ($clean === 'brand') {
            return 'indigo';
        }

        $resolved = SysColorThemeResolver::resolveSlug($clean, '');
        if ($resolved !== '') {
            return $resolved;
        }

        return match (self::resolveActiveUiTone($clean)) {
            'danger' => 'danger',
            'warning' => 'orange',
            'amber' => 'warning',
            'success' => 'success',
            'info' => 'info',
            'brand' => 'indigo',
            default => $fallback,
        };
    }

    /**
     * Mappe une couleur hexadécimale SysColor vers une tonalité douce ActiveUI.
     */
    public static function resolveActiveUiTone(?string $hex): string
    {
        $clean = strtolower(trim((string) $hex));
        $exactMap = [
            '#dc3545' => 'danger',
            '#c82333' => 'danger',
            '#e74c3c' => 'danger',
            '#ef4444' => 'danger',
            '#dc2626' => 'danger',
            '#fd7e14' => 'warning',
            '#e67e22' => 'warning',
            '#f97316' => 'warning',
            '#ea580c' => 'warning',
            '#ffc107' => 'amber',
            '#f39c12' => 'amber',
            '#eab308' => 'amber',
            '#d97706' => 'amber',
            '#28a745' => 'success',
            '#198754' => 'success',
            '#2ecc71' => 'success',
            '#20c997' => 'success',
            '#16a34a' => 'success',
            '#17a2b8' => 'info',
            '#0dcaf0' => 'info',
            '#3498db' => 'info',
            '#0284c7' => 'info',
            '#007bff' => 'info',
            '#6f42c1' => 'brand',
            '#6610f2' => 'brand',
            '#4f46e5' => 'brand',
            '#6366f1' => 'brand',
            '#0d9488' => 'brand',
            '#6c757d' => 'neutral',
            '#343a40' => 'neutral',
            '#64748b' => 'neutral',
        ];

        if (isset($exactMap[$clean])) {
            return $exactMap[$clean];
        }

        if (!preg_match('/^#([0-9a-f]{6})$/', $clean, $m)) {
            return 'info';
        }

        $r = hexdec(substr($m[1], 0, 2)) / 255;
        $g = hexdec(substr($m[1], 2, 2)) / 255;
        $b = hexdec(substr($m[1], 4, 2)) / 255;
        $max = max($r, $g, $b);
        $min = min($r, $g, $b);
        $delta = $max - $min;

        if ($delta < 0.12) {
            return 'neutral';
        }

        if ($max === $r) {
            $hue = 60 * fmod(($g - $b) / $delta, 6);
        } elseif ($max === $g) {
            $hue = 60 * ((($b - $r) / $delta) + 2);
        } else {
            $hue = 60 * ((($r - $g) / $delta) + 4);
        }
        if ($hue < 0) {
            $hue += 360;
        }

        return match (true) {
            $hue < 18 || $hue >= 340 => 'danger',
            $hue < 40 => 'warning',
            $hue < 65 => 'amber',
            $hue < 165 => 'success',
            $hue < 235 => 'info',
            default => 'brand',
        };
    }

    /**
     * Plafonne les listes/tableaux très longs à `MAX_WIDGET_ITEMS` et filtre les actions/liens non autorisés.
     *
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    protected function prepareDisplayPayload(
        array $payload,
        ?User $user = null,
        ?WidgetFilterContext $context = null,
        bool $isPreviewMode = false
    ): array {
        $limit = self::MAX_WIDGET_ITEMS;
        $fallbackLink = ($user ? $this->defaultDetailRoute($user, $context) : null) ?? $this->defaultCrudRoute();

        if ($user && $fallbackLink !== null && !$this->actionAuthorizer()->canAccessUrl($user, $fallbackLink, $isPreviewMode)) {
            $fallbackLink = null;
        }

        if ($user && !empty($payload['link']) && is_string($payload['link'])) {
            if (!$this->actionAuthorizer()->canAccessUrl($user, $payload['link'], $isPreviewMode)) {
                $payload['link'] = null;
            }
        }

        foreach (['rows', 'items'] as $key) {
            if (!isset($payload[$key]) || !is_array($payload[$key])) {
                continue;
            }

            $total = count($payload[$key]);
            if ($total <= $limit) {
                continue;
            }

            $payload[$key] = array_slice($payload[$key], 0, $limit);
            if ($key === 'rows') {
                if (isset($payload['row_classes']) && is_array($payload['row_classes'])) {
                    $payload['row_classes'] = array_slice($payload['row_classes'], 0, $limit);
                }
                if (isset($payload['row_filters']) && is_array($payload['row_filters'])) {
                    $payload['row_filters'] = array_slice($payload['row_filters'], 0, $limit);
                }
            }
            if ($key === 'items' && isset($payload['item_filters']) && is_array($payload['item_filters'])) {
                $payload['item_filters'] = array_slice($payload['item_filters'], 0, $limit);
            }
            $payload['is_truncated'] = true;
            $payload['total_items_count'] = $payload['count'] ?? $total;
            $payload['display_limit'] = $limit;
            $payload['link'] = $payload['link'] ?? $fallbackLink;
        }

        if (empty($payload['link'])) {
            $payload['link'] = $fallbackLink;
        }

        if ($user) {
            $authorizer = $this->actionAuthorizer();

            if (!empty($payload['rows']) && is_array($payload['rows'])) {
                foreach ($payload['rows'] as $rowIndex => $row) {
                    if (!is_array($row)) {
                        continue;
                    }
                    foreach ($row as $colIndex => $cell) {
                        $payload['rows'][$rowIndex][$colIndex] = $authorizer->sanitizeCell($cell, $user, $isPreviewMode);
                    }
                }

                $payload = $this->pruneEmptyTrailingActionColumn($payload);
            }

            if (!empty($payload['state_groups']) && is_array($payload['state_groups'])) {
                foreach ($payload['state_groups'] as $gIndex => $group) {
                    if (!is_array($group) || empty($group['rows']) || !is_array($group['rows'])) {
                        continue;
                    }
                    foreach ($group['rows'] as $rIndex => $row) {
                        if (!is_array($row)) {
                            continue;
                        }
                        foreach ($row as $cIndex => $cell) {
                            $payload['state_groups'][$gIndex]['rows'][$rIndex][$cIndex] = $authorizer->sanitizeCell($cell, $user, $isPreviewMode);
                        }
                    }
                }
            }

            if (!empty($payload['items']) && is_array($payload['items'])) {
                foreach ($payload['items'] as $idx => $item) {
                    if (is_array($item) && !empty($item['url']) && is_string($item['url'])) {
                        if (!$authorizer->canAccessUrl($user, $item['url'], $isPreviewMode)) {
                            $payload['items'][$idx]['url'] = null;
                        }
                    }
                }
            }
        }

        return $payload;
    }

    /**
     * Supprime la dernière colonne `Action` / `Actions` si toutes ses cellules sont vides après filtrage.
     *
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    protected function pruneEmptyTrailingActionColumn(array $payload): array
    {
        if (empty($payload['columns']) || !is_array($payload['columns']) || empty($payload['rows']) || !is_array($payload['rows'])) {
            return $payload;
        }

        $colCount = count($payload['columns']);
        $lastColIndex = $colCount - 1;
        $lastColLabel = mb_strtolower(trim((string) ($payload['columns'][$lastColIndex] ?? '')));

        if (!in_array($lastColLabel, ['action', 'actions'], true)) {
            return $payload;
        }

        foreach ($payload['rows'] as $row) {
            if (!is_array($row) || !array_key_exists($lastColIndex, $row)) {
                continue;
            }
            $val = $row[$lastColIndex];
            if ($val !== null && $val !== '' && $val !== '—' && $val !== '-') {
                return $payload;
            }
        }

        array_pop($payload['columns']);
        foreach ($payload['rows'] as $rowIndex => $row) {
            if (is_array($row) && array_key_exists($lastColIndex, $row)) {
                unset($payload['rows'][$rowIndex][$lastColIndex]);
                $payload['rows'][$rowIndex] = array_values($payload['rows'][$rowIndex]);
            }
        }

        return $payload;
    }

    protected function actionAuthorizer(): WidgetActionAuthorizer
    {
        return app(WidgetActionAuthorizer::class);
    }

    protected function isPreviewMode(): bool
    {
        return $this->currentPreviewMode;
    }

    /**
     * @param string|array<int, string> $roles
     */
    protected function hasActiveUiRole(User $user, string|array $roles): bool
    {
        return $this->actionAuthorizer()->hasActiveUiRole($user, $roles);
    }

    protected function canCrud(User $user, string $ability, string $entity): bool
    {
        return $this->actionAuthorizer()->canCrud($user, $ability, $entity);
    }

    /**
     * @return array{mode: string, is_global: bool, is_formateur: bool, is_apprenant: bool, formateur_id: ?int, apprenant_id: ?int}
     */
    protected function resolveDataScope(User $user): array
    {
        return $this->actionAuthorizer()->resolveDataScope($user);
    }

    /**
     * Vérifie si l'utilisateur est autorisé à ouvrir/exécuter une route nommée.
     *
     * @param array<string, mixed> $context
     */
    protected function canAccessRoute(User $user, string $routeName, array $context = []): bool
    {
        return $this->actionAuthorizer()->canAccessRoute($user, $routeName, $context, $this->currentPreviewMode);
    }

    /**
     * Alias métier explicite pour vérifier l'autorisation d'une action de widget.
     *
     * @param array<string, mixed> $context
     */
    protected function canPerformAction(User $user, string $routeName, array $context = []): bool
    {
        return $this->canAccessRoute($user, $routeName, $context);
    }

    /**
     * Génère une URL Laravel uniquement si la route existe ET que l'utilisateur est autorisé à l'utiliser.
     *
     * @param array<string, mixed> $params
     * @param array<string, mixed> $context
     */
    protected function safeAuthorizedRoute(User $user, string $routeName, array $params = [], array $context = []): ?string
    {
        if (!$this->canAccessRoute($user, $routeName, $context)) {
            return null;
        }

        return route($routeName, $params);
    }

    /**
     * Génère une URL Laravel en toute sécurité (retourne null si la route n'existe pas).
     *
     * @param array<string, mixed> $params
     */
    protected function safeRoute(string $routeName, array $params = []): ?string
    {
        return app('router')->has($routeName) ? route($routeName, $params) : null;
    }

    /**
     * Formate une durée en minutes avec conversion automatique en jours dès 24h.
     */
    public static function formatDureeMinutes(int $minutes): string
    {
        $minutes = max(0, $minutes);

        if ($minutes < 60) {
            return $minutes . ' min';
        }

        if ($minutes < 1440) {
            $hours = intdiv($minutes, 60);
            $remMinutes = $minutes % 60;

            return $remMinutes > 0 ? ($hours . 'h ' . $remMinutes . 'min') : ($hours . 'h');
        }

        $days = intdiv($minutes, 1440);
        $remHours = intdiv($minutes % 1440, 60);

        return $remHours > 0 ? ($days . 'j ' . $remHours . 'h') : ($days . 'j');
    }

    /**
     * Formate une durée exprimée en heures avec conversion automatique en jours dès 24h.
     */
    public static function formatDureeHeures(int|float $hours): string
    {
        return self::formatDureeMinutes((int) round(max(0, (float) $hours) * 60));
    }
}
