<?php

namespace Modules\PkgWidgets\Widgets;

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
    public function key(): string
    {
        return class_basename(static::class);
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
        if ($user->hasAnyRole([Role::ADMIN_ROLE, 'root'])) {
            return true;
        }

        if ($widget && $widget->relationLoaded('roles') && $widget->roles->isNotEmpty()) {
            return $user->hasAnyRole($widget->roles->pluck('name')->all());
        }

        $allowedRoles = $this->defaultRoles();
        if (empty($allowedRoles)) {
            return true;
        }

        return $user->hasAnyRole($allowedRoles);
    }

    /**
     * Résout le type final, les couleurs et rend le fragment HTML du widget.
     *
     * @return array{type: string, col_class: string, html: string}
     */
    public function render(Widget $widget, ?WidgetUtilisateur $preference, User $user): array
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

        try {
            $result = $this->userCanAccess($user, $widget)
                ? $this->getData($user, $preference)
                : WidgetDataResult::accesInterdit();
        } catch (Throwable $e) {
            $result = WidgetDataResult::sourceEnErreur($e->getMessage());
        }

        try {
            $html = view($this->view($resolvedType), [
                'widget' => $widget,
                'widgetUtilisateur' => $preference,
                'title' => $title,
                'subtitle' => $subtitle,
                'icon' => $icon,
                'bgColor' => $bgColor,
                'textColor' => $textColor,
                'payload' => $result->payload,
                'result' => $result,
                'etat' => $result->etat,
                'definitionMetier' => $definitionMetier,
                'formuleLabel' => $formuleLabel,
                'derniereMaj' => $result->derniereMaj,
            ])->render();
        } catch (Throwable $e) {
            $html = view('PkgWidgets::widget.types.error', [
                'widget' => $widget,
                'title' => $title,
                'errorMessage' => $e->getMessage(),
            ])->render();
        }

        return [
            'type' => $resolvedType->value,
            'col_class' => $resolvedType->colClass(),
            'html' => $html,
        ];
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
