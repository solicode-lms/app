<?php

namespace Modules\PkgWidgets\Enums;

enum WidgetTypeEnum: string
{
    case CARD = 'card';
    case TABLE = 'table';
    case LISTE = 'liste';
    case CHART = 'chart';

    public function label(): string
    {
        return match ($this) {
            self::CARD => 'Carte (KPI)',
            self::TABLE => 'Tableau',
            self::LISTE => 'Liste',
            self::CHART => 'Graphique',
        };
    }

    public function colClass(): string
    {
        return match ($this) {
            self::CARD => 'col-span-1',
            self::TABLE, self::LISTE, self::CHART => 'col-span-1',
        };
    }

    public function view(): string
    {
        return "PkgWidgets::widget.types.{$this->value}";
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
