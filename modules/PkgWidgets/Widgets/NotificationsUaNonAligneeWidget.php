<?php

namespace Modules\PkgWidgets\Widgets;

use Modules\PkgWidgets\Enums\WidgetSectionEnum;

class NotificationsUaNonAligneeWidget extends UaNonAligneeWidget
{
    public function key(): string
    {
        return 'Notifications';
    }

    public function defaultName(): string
    {
        return 'Notifications';
    }

    public function defaultLabel(): string
    {
        return '';
    }

    public function defaultIcon(): string
    {
        return 'fas fa-bell';
    }

    public function defaultColorHex(): string
    {
        return '#ffc107';
    }

    public function defaultColorReference(): ?string
    {
        return 'warning';
    }

    public function defaultSection(): WidgetSectionEnum
    {
        return WidgetSectionEnum::NOTIFICATIONS;
    }

    public function defaultOrder(): int
    {
        return 13;
    }

    public function defaultRoles(): array
    {
        return [];
    }
}
