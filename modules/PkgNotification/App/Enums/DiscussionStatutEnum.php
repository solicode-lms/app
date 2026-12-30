<?php

namespace Modules\PkgNotification\App\Enums;

enum DiscussionStatutEnum: string
{
    case OUVERTE = 'ouverte';
    case EN_DISCUSSION = 'en_discussion';
    case REUNION_DEMANDEE = 'reunion_demandee';
    case INTEGREE = 'integree';
    case FERMEE = 'fermee';

    public function label(): string
    {
        return match ($this) {
            self::OUVERTE => 'Ouverte',
            self::EN_DISCUSSION => 'En discussion',
            self::REUNION_DEMANDEE => 'Réunion demandée',
            self::INTEGREE => 'Intégrée',
            self::FERMEE => 'Fermée',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::OUVERTE => 'aui-badge-warning',
            self::EN_DISCUSSION => 'aui-badge-info',
            self::REUNION_DEMANDEE => 'aui-badge-danger',
            self::INTEGREE => 'aui-badge-success',
            self::FERMEE => 'aui-badge-neutral',
        };
    }

    public function isOpen(): bool
    {
        return in_array($this, [
            self::OUVERTE,
            self::EN_DISCUSSION,
            self::REUNION_DEMANDEE,
        ], true);
    }

    /**
     * @return array<int, array{id: string, label: string, badge_class: string}>
     */
    public static function options(): array
    {
        return array_map(
            static fn (self $case) => [
                'id' => $case->value,
                'label' => $case->label(),
                'badge_class' => $case->badgeClass(),
            ],
            self::cases()
        );
    }
}
