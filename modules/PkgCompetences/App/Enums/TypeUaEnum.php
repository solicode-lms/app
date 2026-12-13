<?php

namespace Modules\PkgCompetences\App\Enums;

enum TypeUaEnum: string
{
    case UA_TACHE = 'ua-tache';
    case UA_LAB_NON_GUIDE = 'ua-lab-non-guide';
    case UA_LAB_GUIDE = 'ua-lab-guide';
    case UA_TUTO = 'ua-tuto';

    public const DEFAULT = self::UA_TUTO->value;

    public static function values(): array
    {
        return array_map(static fn (self $case) => $case->value, self::cases());
    }

    public function label(): string
    {
        return __('PkgCompetences::uniteApprentissage.types.' . $this->value);
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::UA_TACHE => 'badge-warning',
            self::UA_LAB_NON_GUIDE => 'badge-info',
            self::UA_LAB_GUIDE => 'badge-primary',
            self::UA_TUTO => 'badge-success',
        };
    }
}
