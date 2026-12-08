<?php

namespace Modules\PkgWidgets\Enums;

enum WidgetSectionEnum: string
{
    case SUIVI_TACHES = 'suivi_taches';
    case PROGRESSION = 'progression';
    case AUTO_FORMATION = 'auto_formation';
    case NOTIFICATIONS = 'notifications';
    case PLANNING = 'planning';
    case KPI = 'kpi';
    case RECHERCHE = 'recherche';

    public function label(): string
    {
        return match ($this) {
            self::SUIVI_TACHES => 'Suivi des Projets et Tâches',
            self::PROGRESSION => 'Progression des Compétences',
            self::AUTO_FORMATION => 'Auto-Formation',
            self::NOTIFICATIONS => 'Notifications et Feedback',
            self::PLANNING => 'Planning et Deadlines',
            self::KPI => 'Résumé Global / KPI',
            self::RECHERCHE => 'Recherche-Action & Pilotage',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::SUIVI_TACHES => 'fas fa-check',
            self::PROGRESSION => 'fas fa-battery-three-quarters',
            self::AUTO_FORMATION => 'fas fa-chalkboard',
            self::NOTIFICATIONS => 'fas fa-bell',
            self::PLANNING => 'fas fa-calendar',
            self::KPI => 'fas fa-user-check',
            self::RECHERCHE => 'fas fa-microscope',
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
