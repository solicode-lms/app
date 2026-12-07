<?php

namespace Modules\PkgWidgets\Widgets;

/**
 * Registre central reliant chaque clé `widgets.reference` à sa classe PHP dédiée.
 */
class WidgetRegistry
{
    /**
     * Liste ordonnée des classes Widget disponibles dans l'application.
     *
     * @var array<int, class-string<AbstractWidget>>
     */
    private const WIDGET_CLASSES = [
        AbsentsJourWidget::class,
        SeancesNonFermeesWidget::class,
        DebutSeanceTachesActivesWidget::class,
        TachesAEvaluerWidget::class,
        LiveCodingTutorielWidget::class,
        RemediationBlocageWidget::class,
        TachesEnCoursApprenantsWidget::class,
        ApprenantsEnBlocageWidget::class,
        UaNonAligneeWidget::class,
        ApprenantsSansTacheEnCoursWidget::class,
        NotificationsUaNonAligneeWidget::class,
        TachesAFaireApprenantsWidget::class,
        TachesEnCoursAFaireWidget::class,
        TachesEnValidationEnCoursWidget::class,
        ProjetsEnCoursWidget::class,
        TachesEnCoursWidget::class,
        SuiviCompetencesWidget::class,
        ApprenantsAucuneProgressionSemaineWidget::class,
        ApprenantsSansTacheAFaireWidget::class,
    ];

    /**
     * @var array<string, AbstractWidget>|null
     */
    private static ?array $instances = null;

    /**
     * Retourne tous les handlers indexés par leur clé unique (`class_basename`, stockée dans `widgets.reference`).
     *
     * @return array<string, AbstractWidget>
     */
    public static function all(): array
    {
        if (self::$instances !== null) {
            return self::$instances;
        }

        $map = [];
        foreach (self::WIDGET_CLASSES as $class) {
            /** @var AbstractWidget $instance */
            $instance = app($class);
            $map[$instance->key()] = $instance;
        }

        return self::$instances = $map;
    }

    public static function find(string $key): ?AbstractWidget
    {
        $all = self::all();

        return $all[$key] ?? ($all[class_basename($key)] ?? null);
    }

    public static function flush(): void
    {
        self::$instances = null;
    }
}
