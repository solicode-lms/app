<?php

namespace Modules\PkgWidgets\Widgets;

use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgWidgets\Enums\WidgetSectionEnum;
use Modules\PkgWidgets\Enums\WidgetTypeEnum;
use Modules\PkgWidgets\Models\WidgetUtilisateur;

class TachesEnValidationEnCoursWidget extends AbstractRealisationTacheWidget
{
    public function key(): string
    {
        return 'Tâches en Validation / En Cours';
    }

    public function defaultName(): string
    {
        return 'Tâches en Validation / En Cours';
    }

    public function defaultLabel(): string
    {
        return 'Nombre des tâches en validation';
    }

    public function defaultIcon(): string
    {
        return 'fas fa-laptop-code';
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
        return WidgetTypeEnum::CARD;
    }

    public function defaultSection(): WidgetSectionEnum
    {
        return WidgetSectionEnum::SUIVI_TACHES;
    }

    public function defaultOrder(): int
    {
        return 38;
    }

    public function defaultRoles(): array
    {
        return [Role::APPRENANT_ROLE, Role::FORMATEUR_ROLE, Role::ADMIN_ROLE];
    }

    protected function resolve(User $user, ?WidgetUtilisateur $preference = null): array
    {
        return $this->buildCountRatioPayload($user, 'TO_APPROVE', 'IN_PROGRESS');
    }
}
