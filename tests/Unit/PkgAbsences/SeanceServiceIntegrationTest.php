<?php

namespace Tests\Unit\PkgAbsences;

use Carbon\Carbon;
use Modules\PkgRealisationTache\Services\SeanceService;
use Tests\TestCase;

class SeanceServiceIntegrationTest extends TestCase
{
    public function test_seance_service_exposes_three_solicode_seances(): void
    {
        $service = new SeanceService();
        $seances = $service->getSeances();

        $this->assertCount(3, $seances);
        $this->assertSame(['S1', 'S2', 'S3'], array_column($seances, 'id'));
        $this->assertSame('09:00', $seances[0]['debut']);
        $this->assertSame('11:30', $seances[0]['fin']);
        $this->assertSame('11:30', $seances[1]['debut']);
        $this->assertSame('14:00', $seances[1]['fin']);
        $this->assertSame('14:30', $seances[2]['debut']);
        $this->assertSame('17:00', $seances[2]['fin']);
    }

    public function test_get_current_seance_detects_active_slot_and_breaks(): void
    {
        $service = new SeanceService();

        $this->assertNull($service->getCurrentSeance(Carbon::parse('2026-12-02 08:45:00')));
        $this->assertSame('S1', $service->getCurrentSeance(Carbon::parse('2026-12-02 09:30:00'))['id']);
        $this->assertSame('S2', $service->getCurrentSeance(Carbon::parse('2026-12-02 12:15:00'))['id']);
        $this->assertNull($service->getCurrentSeance(Carbon::parse('2026-12-02 14:15:00')));
        $this->assertSame('S3', $service->getCurrentSeance(Carbon::parse('2026-12-02 15:00:00'))['id']);
    }

    public function test_get_seance_time_range_returns_expected_bounds(): void
    {
        $service = new SeanceService();
        $date = Carbon::parse('2026-12-02');

        [$start, $end] = $service->getSeanceTimeRange('S2', $date);

        $this->assertSame('2026-12-02 11:30:00', $start->format('Y-m-d H:i:s'));
        $this->assertSame('2026-12-02 14:00:00', $end->format('Y-m-d H:i:s'));
    }
}
