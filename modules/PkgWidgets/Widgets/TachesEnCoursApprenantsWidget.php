<?php

namespace Modules\PkgWidgets\Widgets;

use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgWidgets\Enums\WidgetSectionEnum;
use Modules\PkgWidgets\Enums\WidgetTypeEnum;
use Modules\PkgWidgets\Models\WidgetUtilisateur;

class TachesEnCoursApprenantsWidget extends AbstractApprenantWidget
{
    public function key(): string
    {
        return 'Tâches en cours / Apprenants';
    }

    public function defaultName(): string
    {
        return 'Tâches en cours / Apprenants';
    }

    public function defaultLabel(): string
    {
        return "Nombre d'apprenants avec des tâches en cours";
    }

    public function defaultIcon(): string
    {
        return 'fas fa-user';
    }

    public function defaultColorHex(): string
    {
        return '#28a745';
    }

    public function defaultColorReference(): ?string
    {
        return 'success';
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
        return 3;
    }

    public function defaultRoles(): array
    {
        return [Role::ADMIN_ROLE, Role::FORMATEUR_ROLE];
    }

    protected function resolve(User $user, ?WidgetUtilisateur $preference = null): array
    {
        return [
            'count' => $this->scopedApprenantsCount($user, 'IN_PROGRESS', true),
            'total' => $this->scopedApprenantsCount($user, 'IN_PROGRESS', true)
                + $this->scopedApprenantsCount($user, 'IN_PROGRESS', false),
            'link' => $this->safeRoute('apprenants.index'),
        ];
    }
}
