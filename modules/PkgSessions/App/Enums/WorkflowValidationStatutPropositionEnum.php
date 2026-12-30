<?php

namespace Modules\PkgSessions\App\Enums;

enum WorkflowValidationStatutPropositionEnum: string
{
    case PROPOSEE = 'proposee';
    case ACTIVE = 'active';
    case REJETEE = 'rejetee';
    case ARCHIVEE = 'archivee';

    public function label(): string
    {
        return match ($this) {
            self::PROPOSEE => 'Proposée (en attente)',
            self::ACTIVE => 'Active',
            self::REJETEE => 'Rejetée',
            self::ARCHIVEE => 'Archivée',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::PROPOSEE => 'aui-badge-warning',
            self::ACTIVE => 'aui-badge-success',
            self::REJETEE => 'aui-badge-danger',
            self::ARCHIVEE => 'aui-badge-neutral',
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
