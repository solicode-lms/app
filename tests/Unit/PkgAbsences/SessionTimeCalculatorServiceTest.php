<?php

namespace Tests\Unit\PkgAbsences;

use Carbon\Carbon;
use Modules\PkgAbsences\Services\SessionTimeCalculatorService;
use Tests\TestCase;

class SessionTimeCalculatorServiceTest extends TestCase
{
    public function test_excludes_overnight_hours_between_evening_and_next_morning(): void
    {
        $service = new SessionTimeCalculatorService();

        // Mercredi 16:45 -> Jeudi 09:10 : 15 min fin S3 + 0 min nuit + 10 min début S1 = 25 min
        $from = Carbon::parse('2026-12-30 16:45:00');
        $to = Carbon::parse('2026-12-31 09:10:00');

        $minutes = $service->diffSessionMinutes($from, $to);

        $this->assertSame(25, $minutes);
    }

    public function test_excludes_lunch_break_between_s2_and_s3(): void
    {
        $service = new SessionTimeCalculatorService();

        // Jeudi 13:50 -> 14:40 : 10 min fin S2 (13:50-14:00) + 0 min pause (14:00-14:30) + 10 min début S3 (14:30-14:40)
        $from = Carbon::parse('2026-12-31 13:50:00');
        $to = Carbon::parse('2026-12-31 14:40:00');

        $minutes = $service->diffSessionMinutes($from, $to);

        $this->assertSame(20, $minutes);
    }

    public function test_excludes_entire_weekend(): void
    {
        $service = new SessionTimeCalculatorService();

        // Vendredi 16:50 -> Lundi 09:20 : 10 min vendredi + 0 min samedi/dimanche + 20 min lundi = 30 min
        $from = Carbon::parse('2026-12-25 16:50:00'); // Vendredi
        $to = Carbon::parse('2026-12-28 09:20:00');   // Lundi

        $minutes = $service->diffSessionMinutes($from, $to);

        $this->assertSame(30, $minutes);
    }

    public function test_returns_zero_when_entire_interval_is_at_night(): void
    {
        $service = new SessionTimeCalculatorService();

        $from = Carbon::parse('2026-12-30 18:00:00');
        $to = Carbon::parse('2026-12-31 08:30:00');

        $this->assertSame(0, $service->diffSessionMinutes($from, $to));
    }

    public function test_counts_only_configured_group_session_slots(): void
    {
        $service = new class extends SessionTimeCalculatorService {
            public function seedMockGroupeSchedule(int $groupeId): void
            {
                $this->preloadedGroupes[$groupeId] = true;
                // Ce groupe n'a que S1 (09:00-11:30) le jeudi (jour 4), aucune séance S2 ni S3
                $this->planningsByGroupe[$groupeId] = [[
                    'date_debut' => '2026-09-01',
                    'date_fin' => '2027-07-01',
                    'est_actif' => true,
                    'days' => [
                        4 => ['S1'],
                    ],
                ]];
            }
        };

        $service->seedMockGroupeSchedule(999);

        // Jeudi 11:00 -> 16:00 : seule S1 (11:00-11:30 = 30 min) doit compter, pas S2/S3
        $from = Carbon::parse('2026-12-31 11:00:00');
        $to = Carbon::parse('2026-12-31 16:00:00');

        $this->assertSame(30, $service->diffSessionMinutes($from, $to, 999));
    }
}
