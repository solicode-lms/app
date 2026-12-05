<?php

namespace Modules\PkgWidgets\Widgets;

use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgWidgets\Enums\WidgetSectionEnum;
use Modules\PkgWidgets\Enums\WidgetTypeEnum;
use Modules\PkgWidgets\Models\WidgetUtilisateur;

class ApprenantsAucuneProgressionSemaineWidget extends AbstractApprenantWidget
{
    public function key(): string
    {
        return 'Aucune progression cette semaine';
    }

    public function defaultName(): string
    {
        return 'Aucune progression cette semaine';
    }

    public function defaultIcon(): string
    {
        return 'fas fa-hourglass-half';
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
        return WidgetSectionEnum::PROGRESSION;
    }

    public function defaultOrder(): int
    {
        return 58;
    }

    public function defaultRoles(): array
    {
        return [Role::ADMIN_ROLE, Role::FORMATEUR_ROLE];
    }

    protected function resolve(User $user, ?WidgetUtilisateur $preference = null): array
    {
        return $this->buildApprenantTablePayload(
            $user,
            'apprenantSansTacheTermineeDepuis7Jours',
            'duree',
            'Dernière tâche terminée'
        );
    }
}
