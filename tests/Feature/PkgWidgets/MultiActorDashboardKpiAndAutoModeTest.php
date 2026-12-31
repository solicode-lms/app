<?php

namespace Tests\Feature\PkgWidgets;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgStatistiques\Services\Providers\CentrePilotageStatsProvider;
use Modules\PkgStatistiques\Services\Providers\CoordReferentielStatsProvider;
use Modules\PkgStatistiques\Services\Providers\EngagementStatsProvider;
use Modules\PkgStatistiques\Services\StatEngine;
use Modules\PkgWidgets\Models\Widget;
use Modules\PkgWidgets\Models\WidgetUtilisateur;
use Modules\PkgWidgets\Widgets\Kpi\BlocagePedagogiqueKpiWidget;
use Modules\PkgWidgets\Widgets\Kpi\EncadrementKpiWidget;
use Modules\PkgWidgets\Widgets\Kpi\EngagementKpiWidget;
use Modules\PkgWidgets\Widgets\Kpi\ValidationKpiWidget;
use Modules\PkgWidgets\Widgets\Planning\SeancesNonFermeesWidget;
use Modules\PkgWidgets\Widgets\WidgetRegistry;
use Tests\TestCase;

class MultiActorDashboardKpiAndAutoModeTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        WidgetRegistry::flush();
    }

    public function test_registry_has_all_20_actor_kpis_and_zero_legacy_widgets(): void
    {
        $all = WidgetRegistry::all();

        $legacyKeys = [
            'ProjetsActifsFormateurWidget',
            'TachesEnCoursApprenantsWidget',
            'ApprenantsSansTacheAFaireWidget',
            'TachesEnCoursAFaireWidget',
            'TachesEnValidationEnCoursWidget',
            'NotificationsUaNonAligneeWidget',
            'EncadrementTacheKpiWidget',
            'ApprenantsEnBlocageWidget',
            'TachesAFaireApprenantsWidget',
            'ApprenantsAucuneProgressionSemaineWidget',
        ];

        foreach ($legacyKeys as $legacy) {
            $this->assertArrayNotHasKey($legacy, $all, "Le widget obsolète {$legacy} ne doit plus être enregistré.");
        }

        $expectedKpis = [
            // Formateur
            'EngagementKpiWidget',
            'EncadrementKpiWidget',
            'ValidationKpiWidget',
            'BlocagePedagogiqueKpiWidget',
            // Apprenant
            'ApprenantEngagementKpiWidget',
            'ApprenantLiveCodingKpiWidget',
            'ApprenantProgressionKpiWidget',
            'ApprenantAideValidationKpiWidget',
            // Coordinateur Pédagogique
            'CoordSessionsValidationKpiWidget',
            'CoordTutosValidationKpiWidget',
            'CoordRemarquesDiscussionsKpiWidget',
            'CoordQualiteUaKpiWidget',
            // Responsable de Formation (Centre)
            'RespCouvertureUaKpiWidget',
            'RespActiviteCentreKpiWidget',
            'RespAuditHorsIaKpiWidget',
            'RespPvEfmCompletudeKpiWidget',
            // Surveillant Général
            'SurveillantAbsentsKpiWidget',
            'SurveillantNonValidesKpiWidget',
            'SurveillantSeancesKpiWidget',
            'SurveillantTauxAssiduiteKpiWidget',
        ];

        foreach ($expectedKpis as $kpiKey) {
            $this->assertArrayHasKey($kpiKey, $all, "KPI manquant dans WidgetRegistry : {$kpiKey}");
        }

        $this->assertArrayHasKey('RemarquesReferentielWidget', $all);
        $this->assertArrayHasKey('RespCouvertureUaWidget', $all);
        $this->assertArrayHasKey('RespAuditHorsIaWidget', $all);
        $this->assertArrayHasKey('RespPvEfmControleWidget', $all);
    }

    public function test_seances_non_fermees_widget_is_strictly_limited_to_surveillant_general(): void
    {
        $handler = app(SeancesNonFermeesWidget::class);

        $this->assertSame([Role::SURVEILLANT_GENERAL_ROLE], $handler->defaultRoles());
    }

    public function test_formateur_kpis_declare_target_widgets_for_click_to_reveal(): void
    {
        $this->assertContains('ActiviteGroupeSeanceWidget', app(EngagementKpiWidget::class)->targetWidgets());
        $this->assertContains('EncadrementTacheEnCoursWidget', app(EncadrementKpiWidget::class)->targetWidgets());
        $this->assertContains('TachesAEvaluerWidget', app(ValidationKpiWidget::class)->targetWidgets());
        $this->assertContains('RemediationBlocageWidget', app(BlocagePedagogiqueKpiWidget::class)->targetWidgets());
    }

    public function test_stat_engine_registers_all_eight_providers(): void
    {
        $engine = app(StatEngine::class);

        $this->assertTrue($engine->hasProvider(EngagementStatsProvider::KEY));
        $this->assertTrue($engine->hasProvider(CoordReferentielStatsProvider::KEY));
        $this->assertTrue($engine->hasProvider(CentrePilotageStatsProvider::KEY));
        $this->assertCount(8, $engine->registeredKeys());
    }

    public function test_auto_mode_hides_empty_action_widget_until_force_show_lazy_load(): void
    {
        $user = User::query()->whereHas('roles', fn ($q) => $q->where('name', 'root'))->first();
        if (!$user) {
            $this->markTestSkipped('Aucun utilisateur root disponible en base.');
        }

        $widget = Widget::query()->where('reference', 'SeancesNonFermeesWidget')->first();
        if (!$widget) {
            $this->markTestSkipped('Widget SeancesNonFermeesWidget absent en base.');
        }

        $pref = new WidgetUtilisateur([
            'user_id' => $user->id,
            'widget_id' => $widget->id,
            'visible' => true,
            'parametres' => ['auto_mode' => true],
        ]);

        // Handler factice à 0 action pour vérifier le mécanisme auto_mode + forceShow
        $emptyHandler = new class extends \Modules\PkgWidgets\Widgets\AbstractWidget {
            public function defaultName(): string { return 'Test Auto Empty'; }
            public function defaultType(): \Modules\PkgWidgets\Enums\WidgetTypeEnum { return \Modules\PkgWidgets\Enums\WidgetTypeEnum::TABLE; }
            public function getData(User $user, ?WidgetUtilisateur $preference = null): \Modules\PkgWidgets\Widgets\WidgetDataResult
            {
                return \Modules\PkgWidgets\Widgets\WidgetDataResult::aucunEnregistrement('Rien à faire');
            }
        };

        $hiddenRender = $emptyHandler->render($widget, $pref, $user, null, false, false);
        $this->assertTrue($hiddenRender['auto_mode']);
        $this->assertFalse($hiddenRender['has_actions_to_do']);
        $this->assertTrue($hiddenRender['auto_hidden']);
        $this->assertSame('', $hiddenRender['html']);

        $revealedRender = $emptyHandler->render($widget, $pref, $user, null, false, true);
        $this->assertTrue($revealedRender['auto_mode']);
        $this->assertFalse($revealedRender['auto_hidden']);
        $this->assertNotSame('', $revealedRender['html']);
    }

    public function test_refresh_stats_endpoint_returns_fresh_timestamp(): void
    {
        $user = User::query()->whereHas('roles', fn ($q) => $q->where('name', 'root'))->first();
        if (!$user) {
            $this->markTestSkipped('Aucun utilisateur root disponible en base.');
        }

        $response = $this->actingAs($user)
            ->postJson(route('widgetUtilisateurs.refreshStats'));

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonStructure(['success', 'message', 'statsUpdatedAt']);
    }
}
