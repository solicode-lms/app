<?php

namespace Modules\PkgCompetences\App\Enums;

enum TypeChapitreEnum: string
{
    case TUTO_TACHE = 'tuto-tache';
    case TUTO_ATELIER = 'tuto-atelier';
    case TUTO_ISOLE = 'tuto-isole';
    case TUTO_SEQUENCE = 'tuto-sequence';

    public const DEFAULT = self::TUTO_ISOLE->value;

    public static function values(): array
    {
        return array_map(static fn (self $case) => $case->value, self::cases());
    }

    public function label(): string
    {
        return __('PkgCompetences::chapitre.types.' . $this->value);
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::TUTO_TACHE => 'badge-warning',
            self::TUTO_ATELIER => 'badge-info',
            self::TUTO_ISOLE => 'badge-secondary',
            self::TUTO_SEQUENCE => 'badge-primary',
        };
    }
}
