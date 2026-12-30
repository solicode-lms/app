<?php

namespace Modules\PkgSessions\App\Enums;

enum WorkflowValidationCibleEnum: string
{
    case SESSION = 'session';
    case CHAPITRE = 'chapitre';

    public function label(): string
    {
        return match ($this) {
            self::SESSION => 'Session globale',
            self::CHAPITRE => 'Tutoriel (tuto par tuto)',
        };
    }

    /**
     * @return array<int, array{id: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(
            static fn (self $case) => ['id' => $case->value, 'label' => $case->label()],
            self::cases()
        );
    }
}
