<?php

namespace Modules\PkgWidgets\Widgets;

use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgWidgets\Enums\WidgetSectionEnum;
use Modules\PkgWidgets\Enums\WidgetTypeEnum;
use Modules\PkgWidgets\Models\WidgetUtilisateur;

class ApprenantsSansTacheEnCoursWidget extends AbstractApprenantWidget
{
    public function key(): string
    {
        return "Apprenants qui n'ont pas des tâches en cours";
    }

    public function defaultName(): string
    {
        return "Apprenants qui n'ont pas des tâches en cours";
    }

    public function defaultIcon(): string
    {
        return 'fas fa-user';
    }

    public function defaultColorHex(): string
    {
        return '#dc3545';
    }

    public function defaultColorReference(): ?string
    {
        return 'danger';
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
        return 10;
    }

    public function defaultRoles(): array
    {
        return [Role::ADMIN_ROLE, Role::FORMATEUR_ROLE];
    }

    protected function resolve(User $user, ?WidgetUtilisateur $preference = null): array
    {
        return $this->buildApprenantTablePayload(
            $user,
            'getApprenantSansTacheEnCours',
            'derniere_activite',
            'Dernière activité'
        );
    }
}
