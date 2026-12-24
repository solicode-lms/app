<?php

namespace Tests\Unit\PkgRealisationTache\Mvp;

use Modules\PkgRealisationTache\Services\SituationPedagogiqueService;
use Tests\TestCase;

class SituationPedagogiqueUnitTest extends TestCase
{
    public function test_situation_workflow_map_contains_expected_macro_situations(): void
    {
        $service = new SituationPedagogiqueService();
        $map = $service->getSituationWorkflowMap();

        $this->assertSame(SituationPedagogiqueService::SITUATION_WORKFLOW_MAP, $map);
        $this->assertSame([
            SituationPedagogiqueService::SITUATION_TRAVAIL,
            SituationPedagogiqueService::SITUATION_BLOCAGE,
            SituationPedagogiqueService::SITUATION_ATTENTE,
            SituationPedagogiqueService::SITUATION_TERMINEE,
            SituationPedagogiqueService::SITUATION_PAUSE_ABSENCE,
        ], array_keys($map));

        $this->assertContains('IN_PROGRESS', $map[SituationPedagogiqueService::SITUATION_TRAVAIL]);
        $this->assertContains('EN_REMEDIATION', $map[SituationPedagogiqueService::SITUATION_BLOCAGE]);
        $this->assertContains('TO_APPROVE', $map[SituationPedagogiqueService::SITUATION_ATTENTE]);
        $this->assertContains('APPROVED', $map[SituationPedagogiqueService::SITUATION_TERMINEE]);
        $this->assertContains('PAUSED', $map[SituationPedagogiqueService::SITUATION_PAUSE_ABSENCE]);
        $this->assertContains('ABSENT', $map[SituationPedagogiqueService::SITUATION_PAUSE_ABSENCE]);
    }

    public function test_get_situation_filter_options_returns_all_eight_situations(): void
    {
        $service = new SituationPedagogiqueService();
        $options = $service->getSituationFilterOptions();

        $this->assertCount(8, $options);
        $ids = array_column($options, 'id');
        $this->assertSame([
            SituationPedagogiqueService::SITUATION_TRAVAIL,
            SituationPedagogiqueService::SITUATION_BLOCAGE,
            SituationPedagogiqueService::SITUATION_ATTENTE,
            SituationPedagogiqueService::SITUATION_TERMINEE,
            SituationPedagogiqueService::SITUATION_PAUSE_ABSENCE,
            SituationPedagogiqueService::SITUATION_INACTIF_SEANCE,
            SituationPedagogiqueService::SITUATION_INACTIF_JOUR,
            SituationPedagogiqueService::SITUATION_CUSTOM,
        ], $ids);

        foreach ($options as $option) {
            $this->assertNotEmpty($option['label']);
        }
    }
}
