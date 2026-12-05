<?php

namespace Modules\PkgWidgets\Widgets;

use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgWidgets\Enums\WidgetSectionEnum;
use Modules\PkgWidgets\Enums\WidgetTypeEnum;
use Modules\PkgWidgets\Models\WidgetUtilisateur;

class ApprenantsSansTacheAFaireWidget extends AbstractApprenantWidget
{
    public function key(): string
    {
        return "Apprenants qui n'ont pas des tâches à faire";
    }

    public function defaultName(): string
    {
        return "Apprenants qui n'ont pas des tâches à faire";
    }

    public function defaultIcon(): string
    {
        return 'fas fa-user';
    }

    public function defaultColorHex(): string
    {
        return '#ffc107';
    }

    public function defaultColorReference(): ?string
    {
        return 'warning';
    }

    public function defaultType(): WidgetTypeEnum
    {
        return WidgetTypeEnum::TABLE;
    }

    public function defaultSection(): WidgetSectionEnum
    {
        return WidgetSectionEnum::SUIVI_TACHES;
    }

    public function defaultOrder(): int
    {
        return 69;
    }

    public function defaultRoles(): array
    {
        return [Role::ADMIN_ROLE, Role::FORMATEUR_ROLE];
    }

    protected function resolve(User $user, ?WidgetUtilisateur $preference = null): array
    {
        return $this->buildApprenantTablePayload(
            $user,
            'getApprenantSansTacheAFaire',
            'duree',
            'Durée'
        );
    }
}
