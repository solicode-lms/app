<?php

namespace Modules\PkgWidgets\Widgets;

use Modules\PkgWidgets\Widgets\AutoFormation\UaNonAligneeWidget;
use Modules\PkgWidgets\Widgets\Kpi\TachesEnCoursApprenantsWidget;
use Modules\PkgWidgets\Widgets\Notifications\NotificationsUaNonAligneeWidget;
use Modules\PkgWidgets\Widgets\Planning\AbsentsJourWidget;
use Modules\PkgWidgets\Widgets\Planning\GroupesSuiviSessionsWidget;
use Modules\PkgWidgets\Widgets\Planning\SeancesNonFermeesWidget;
use Modules\PkgWidgets\Widgets\Progression\SuiviCompetencesWidget;
use Modules\PkgWidgets\Widgets\Recherche\AmorcageBenchmarkCohortesWidget;
use Modules\PkgWidgets\Widgets\Recherche\AmorcageDistributionChartWidget;
use Modules\PkgWidgets\Widgets\Recherche\AmorcageRechercheWidget;
use Modules\PkgWidgets\Widgets\Recherche\ChargeLogistiqueRechercheWidget;
use Modules\PkgWidgets\Widgets\Recherche\CouvertureCompetencesRechercheWidget;
use Modules\PkgWidgets\Widgets\Recherche\FileAttenteRechercheWidget;
use Modules\PkgWidgets\Widgets\Recherche\GatingRechercheWidget;
use Modules\PkgWidgets\Widgets\Recherche\InterventionRemediationRechercheWidget;
use Modules\PkgWidgets\Widgets\Recherche\PlanificationUaRechercheWidget;
use Modules\PkgWidgets\Widgets\Recherche\RevisionRechercheWidget;
use Modules\PkgWidgets\Widgets\Recherche\TrvsRechercheWidget;
use Modules\PkgWidgets\Widgets\SuiviTaches\ApprenantsSansTacheAFaireWidget;
use Modules\PkgWidgets\Widgets\SuiviTaches\ActiviteGroupeSeanceWidget;
use Modules\PkgWidgets\Widgets\SuiviTaches\ControleTableauBordApprenantWidget;
use Modules\PkgWidgets\Widgets\SuiviTaches\EncadrementTacheEnCoursWidget;
use Modules\PkgWidgets\Widgets\SuiviTaches\EncadrementTacheKpiWidget;
use Modules\PkgWidgets\Widgets\SuiviTaches\LiveCodingTutorielWidget;
use Modules\PkgWidgets\Widgets\SuiviTaches\ProjetsActifsFormateurWidget;
use Modules\PkgWidgets\Widgets\SuiviTaches\ProjetsEnCoursWidget;
use Modules\PkgWidgets\Widgets\SuiviTaches\RemediationBlocageWidget;
use Modules\PkgWidgets\Widgets\SuiviTaches\TachesAEvaluerWidget;
use Modules\PkgWidgets\Widgets\SuiviTaches\TachesEnCoursAFaireWidget;
use Modules\PkgWidgets\Widgets\SuiviTaches\TachesEnCoursWidget;
use Modules\PkgWidgets\Widgets\SuiviTaches\TachesEnValidationEnCoursWidget;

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
        GroupesSuiviSessionsWidget::class,
        ProjetsActifsFormateurWidget::class,
        ActiviteGroupeSeanceWidget::class,
        ControleTableauBordApprenantWidget::class,
        EncadrementTacheKpiWidget::class,
        EncadrementTacheEnCoursWidget::class,
        LiveCodingTutorielWidget::class,
        TachesAEvaluerWidget::class,
        RemediationBlocageWidget::class,
        TachesEnCoursApprenantsWidget::class,
        UaNonAligneeWidget::class,
        NotificationsUaNonAligneeWidget::class,
        TachesEnCoursAFaireWidget::class,
        TachesEnValidationEnCoursWidget::class,
        ProjetsEnCoursWidget::class,
        TachesEnCoursWidget::class,
        SuiviCompetencesWidget::class,
        ApprenantsSansTacheAFaireWidget::class,
        AmorcageRechercheWidget::class,
        AmorcageDistributionChartWidget::class,
        AmorcageBenchmarkCohortesWidget::class,
        GatingRechercheWidget::class,
        RevisionRechercheWidget::class,
        ChargeLogistiqueRechercheWidget::class,
        FileAttenteRechercheWidget::class,
        InterventionRemediationRechercheWidget::class,
        TrvsRechercheWidget::class,
        CouvertureCompetencesRechercheWidget::class,
        PlanificationUaRechercheWidget::class,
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
