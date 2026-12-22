<?php

namespace Modules\PkgWidgets\Widgets;

use Illuminate\Support\Str;
use Modules\Core\Services\ActiveRoleService;
use Modules\Core\Services\SysColorService;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgWidgets\Enums\WidgetEtatEnum;
use Modules\PkgWidgets\Enums\WidgetSectionEnum;
use Modules\PkgWidgets\Enums\WidgetTypeEnum;
use Modules\PkgWidgets\Models\Widget;
use Modules\PkgWidgets\Models\WidgetUtilisateur;
use Throwable;

/**
 * Classe mère minimaliste d'un widget applicatif (`1 widget = 1 classe PHP`).
 */
abstract class AbstractWidget
{
    public const MAX_WIDGET_ITEMS = 50;

    protected ?WidgetFilterContext $filterContext = null;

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

        try {
            $payload = $this->resolve($user, $preference);
        } catch (Throwable $e) {
            return WidgetDataResult::sourceEnErreur($e->getMessage());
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

        if ($activeRoleService->hasActiveUiRole($user, Role::ADMIN_ROLE)) {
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
     * Résout le type final, les couleurs et rend le fragment HTML du widget.
     *
     * @return array{type: string, col_class: string, html: string}
     */
    public function render(Widget $widget, ?WidgetUtilisateur $preference, User $user, ?WidgetFilterContext $context = null, bool $isPreviewMode = false): array
    {
        $resolvedType = $widget->type instanceof WidgetTypeEnum
            ? $widget->type
            : (WidgetTypeEnum::tryFrom((string) $widget->type) ?? $this->defaultType());

        $title = $preference?->titre ?: ($widget->name ?: $this->defaultName());
        $subtitle = $preference?->sous_titre ?: ($widget->label ?: $this->defaultLabel());
        $icon = $widget->icon ?: $this->defaultIcon();
        $bgColor = $widget->sysColor?->hex ?: $this->defaultColorHex();
        $textColor = app(SysColorService::class)->getTextColorForBackground($bgColor);
        $definitionMetier = $widget->definition_metier ?: $this->defaultDefinitionMetier();
        $formuleLabel = $widget->formule_label ?: $this->defaultFormuleLabel();

        $this->setFilterContext($context);
        try {
            $result = $this->userCanAccess($user, $widget)
                ? $this->getData($user, $preference)
                : WidgetDataResult::accesInterdit();
        } catch (Throwable $e) {
            $result = WidgetDataResult::sourceEnErreur($e->getMessage());
        } finally {
            $this->setFilterContext(null);
        }

        $displayPayload = $this->prepareDisplayPayload($result->payload, $user, $context);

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
                'payload' => $displayPayload,
                'result' => $result,
                'etat' => $result->etat,
                'definitionMetier' => $definitionMetier,
                'formuleLabel' => $formuleLabel,
                'derniereMaj' => $result->derniereMaj,
                'isPreviewMode' => $isPreviewMode,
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

        $colSpan = (int) ($preference?->getParametre('col_span', 1) ?? 1);
        $colClass = $resolvedType->colClass();
        if ($colSpan === 2) {
            $colClass = $resolvedType === WidgetTypeEnum::CARD
                ? 'widget col-lg-6 col-md-12 col-12 mb-3'
                : 'widget col-lg-12 col-12 mb-3';
        }

        return [
            'type' => $resolvedType->value,
            'col_class' => $colClass,
            'html' => $html,
        ];
    }

    /**
     * Plafonne les listes/tableaux très longs à `MAX_WIDGET_ITEMS` pour préserver le DOM et l'auto-refresh.
     *
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    protected function prepareDisplayPayload(array $payload, ?User $user = null, ?WidgetFilterContext $context = null): array
    {
        $limit = self::MAX_WIDGET_ITEMS;
        $fallbackLink = ($user ? $this->defaultDetailRoute($user, $context) : null) ?? $this->defaultCrudRoute();

        foreach (['rows', 'items'] as $key) {
            if (!isset($payload[$key]) || !is_array($payload[$key])) {
                continue;
            }

            $total = count($payload[$key]);
            if ($total <= $limit) {
                continue;
            }

            $payload[$key] = array_slice($payload[$key], 0, $limit);
            if ($key === 'rows' && isset($payload['row_classes']) && is_array($payload['row_classes'])) {
                $payload['row_classes'] = array_slice($payload['row_classes'], 0, $limit);
            }
            $payload['is_truncated'] = true;
            $payload['total_items_count'] = $payload['count'] ?? $total;
            $payload['display_limit'] = $limit;
            $payload['link'] = $payload['link'] ?? $fallbackLink;
        }

        if (empty($payload['link'])) {
            $payload['link'] = $fallbackLink;
        }

        return $payload;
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
}
