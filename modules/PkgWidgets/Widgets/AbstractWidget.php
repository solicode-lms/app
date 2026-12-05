<?php

namespace Modules\PkgWidgets\Widgets;

use Modules\Core\Services\SysColorService;
use Modules\PkgAutorisation\Models\User;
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
    abstract public function key(): string;

    abstract public function defaultName(): string;

    public function defaultLabel(): string
    {
        return $this->defaultName();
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
     * Calcule les données simples consommées par la vue Blade du widget.
     *
     * @return array<string, mixed>
     */
    abstract protected function resolve(User $user, ?WidgetUtilisateur $preference = null): array;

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

        try {
            $payload = $this->resolve($user, $preference);
            $html = view($this->view($resolvedType), [
                'widget' => $widget,
                'widgetUtilisateur' => $preference,
                'title' => $title,
                'subtitle' => $subtitle,
                'icon' => $icon,
                'bgColor' => $bgColor,
                'textColor' => $textColor,
                'payload' => $payload,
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
