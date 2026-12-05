<?php

namespace Modules\PkgWidgets\Widgets;

use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgWidgets\Enums\WidgetSectionEnum;
use Modules\PkgWidgets\Enums\WidgetTypeEnum;
use Modules\PkgWidgets\Models\WidgetUtilisateur;

class TachesEnCoursAFaireWidget extends AbstractRealisationTacheWidget
{
    public function key(): string
    {
        return 'Tâches en Cours / À Faire';
    }

    public function defaultName(): string
    {
        return 'Tâches en Cours / À Faire';
    }

    public function defaultLabel(): string
    {
        return 'Avancement des tâches';
    }

    public function defaultIcon(): string
    {
        return 'fas fa-laptop-code';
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
        return WidgetSectionEnum::SUIVI_TACHES;
    }

    public function defaultOrder(): int
    {
        return 28;
    }

    public function defaultRoles(): array
    {
        return [Role::APPRENANT_ROLE];
    }

    protected function resolve(User $user, ?WidgetUtilisateur $preference = null): array
    {
        return $this->buildCountRatioPayload($user, 'IN_PROGRESS', 'TODO');
    }
}
