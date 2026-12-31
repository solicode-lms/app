<?php

namespace Modules\PkgWidgets\Widgets;

use Modules\PkgWidgets\Widgets\AutoFormation\UaNonAligneeWidget;
use Modules\PkgWidgets\Widgets\Kpi\ApprenantAideValidationKpiWidget;
use Modules\PkgWidgets\Widgets\Kpi\ApprenantEngagementKpiWidget;
use Modules\PkgWidgets\Widgets\Kpi\ApprenantLiveCodingKpiWidget;
use Modules\PkgWidgets\Widgets\Kpi\ApprenantProgressionKpiWidget;
use Modules\PkgWidgets\Widgets\Kpi\BlocagePedagogiqueKpiWidget;
use Modules\PkgWidgets\Widgets\Kpi\CoordQualiteUaKpiWidget;
use Modules\PkgWidgets\Widgets\Kpi\CoordRemarquesDiscussionsKpiWidget;
use Modules\PkgWidgets\Widgets\Kpi\CoordSessionsValidationKpiWidget;
use Modules\PkgWidgets\Widgets\Kpi\CoordTutosValidationKpiWidget;
use Modules\PkgWidgets\Widgets\Kpi\EncadrementKpiWidget;
use Modules\PkgWidgets\Widgets\Kpi\EngagementKpiWidget;
use Modules\PkgWidgets\Widgets\Kpi\RespActiviteCentreKpiWidget;
use Modules\PkgWidgets\Widgets\Kpi\RespAuditHorsIaKpiWidget;
use Modules\PkgWidgets\Widgets\Kpi\RespCouvertureUaKpiWidget;
use Modules\PkgWidgets\Widgets\Kpi\RespPvEfmCompletudeKpiWidget;
use Modules\PkgWidgets\Widgets\Kpi\SurveillantAbsentsKpiWidget;
use Modules\PkgWidgets\Widgets\Kpi\SurveillantNonValidesKpiWidget;
use Modules\PkgWidgets\Widgets\Kpi\SurveillantSeancesKpiWidget;
use Modules\PkgWidgets\Widgets\Kpi\SurveillantTauxAssiduiteKpiWidget;
use Modules\PkgWidgets\Widgets\Kpi\ValidationKpiWidget;
use Modules\PkgWidgets\Widgets\Pilotage\RespAuditHorsIaWidget;
use Modules\PkgWidgets\Widgets\Pilotage\RespCouvertureUaWidget;
use Modules\PkgWidgets\Widgets\Pilotage\RespPvEfmControleWidget;
use Modules\PkgWidgets\Widgets\Planning\AbsentsJourWidget;
use Modules\PkgWidgets\Widgets\Planning\GroupesSuiviSessionsWidget;
use Modules\PkgWidgets\Widgets\Planning\RemarquesReferentielWidget;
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
use Modules\PkgWidgets\Widgets\SuiviTaches\ActiviteGroupeSeanceWidget;
use Modules\PkgWidgets\Widgets\SuiviTaches\ControleTableauBordApprenantWidget;
use Modules\PkgWidgets\Widgets\SuiviTaches\EncadrementTacheEnCoursWidget;
use Modules\PkgWidgets\Widgets\SuiviTaches\LiveCodingTutorielWidget;
use Modules\PkgWidgets\Widgets\SuiviTaches\ProjetsEnCoursWidget;
use Modules\PkgWidgets\Widgets\SuiviTaches\RemediationBlocageWidget;
use Modules\PkgWidgets\Widgets\SuiviTaches\TachesAEvaluerWidget;
use Modules\PkgWidgets\Widgets\SuiviTaches\TachesEnCoursWidget;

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
        // 4 KPI Formateur
        EngagementKpiWidget::class,
        EncadrementKpiWidget::class,
        ValidationKpiWidget::class,
        BlocagePedagogiqueKpiWidget::class,

        // 4 KPI Apprenant
        ApprenantEngagementKpiWidget::class,
        ApprenantLiveCodingKpiWidget::class,
        ApprenantProgressionKpiWidget::class,
        ApprenantAideValidationKpiWidget::class,

        // 4 KPI Coordinateur Pédagogique
        CoordSessionsValidationKpiWidget::class,
        CoordTutosValidationKpiWidget::class,
        CoordRemarquesDiscussionsKpiWidget::class,
        CoordQualiteUaKpiWidget::class,

        // 4 KPI Responsable de Formation (Vue Centre)
        RespCouvertureUaKpiWidget::class,
        RespActiviteCentreKpiWidget::class,
        RespAuditHorsIaKpiWidget::class,
        RespPvEfmCompletudeKpiWidget::class,

        // 4 KPI Surveillant Général (Assiduité pure)
        SurveillantAbsentsKpiWidget::class,
        SurveillantNonValidesKpiWidget::class,
        SurveillantSeancesKpiWidget::class,
        SurveillantTauxAssiduiteKpiWidget::class,

        // Widgets opérationnels, Coordination & Pilotage Centre
        AbsentsJourWidget::class,
        SeancesNonFermeesWidget::class,
        GroupesSuiviSessionsWidget::class,
        RemarquesReferentielWidget::class,
        ActiviteGroupeSeanceWidget::class,
        ControleTableauBordApprenantWidget::class,
        EncadrementTacheEnCoursWidget::class,
        LiveCodingTutorielWidget::class,
        TachesAEvaluerWidget::class,
        RemediationBlocageWidget::class,
        UaNonAligneeWidget::class,
        ProjetsEnCoursWidget::class,
        TachesEnCoursWidget::class,
        SuiviCompetencesWidget::class,
        RespCouvertureUaWidget::class,
        RespAuditHorsIaWidget::class,
        RespPvEfmControleWidget::class,

        // 11 Widgets Chercheur (IND-100..108)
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
