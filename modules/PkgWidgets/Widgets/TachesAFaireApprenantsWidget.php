<?php

namespace Modules\PkgWidgets\Widgets;

use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgWidgets\Enums\WidgetSectionEnum;
use Modules\PkgWidgets\Enums\WidgetTypeEnum;
use Modules\PkgWidgets\Models\WidgetUtilisateur;

class TachesAFaireApprenantsWidget extends AbstractApprenantWidget
{
    public function key(): string
    {
        return 'Tâches à faire';
    }

    public function defaultName(): string
    {
        return 'Tâches à faire';
    }

    public function defaultLabel(): string
    {
        return "Nombre d'apprenants avec des tâches à faire";
    }

    public function defaultIcon(): string
    {
        return 'fas fa-user';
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
        return 23;
    }

    public function defaultRoles(): array
    {
        return [Role::ADMIN_ROLE, Role::FORMATEUR_ROLE];
    }

    protected function resolve(User $user, ?WidgetUtilisateur $preference = null): array
    {
        return [
            'count' => $this->scopedApprenantsCount($user, 'TODO', true),
            'total' => $this->scopedApprenantsCount($user, 'TODO', true)
                + $this->scopedApprenantsCount($user, 'TODO', false),
            'link' => $this->safeRoute('apprenants.index'),
        ];
    }
}
