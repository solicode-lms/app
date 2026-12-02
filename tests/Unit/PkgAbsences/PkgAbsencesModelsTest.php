<?php

namespace Tests\Unit\PkgAbsences;

use Modules\PkgAbsences\Models\EmploiTemp;
use Modules\PkgAbsences\Models\Presence;
use Modules\PkgAbsences\Models\SeanceFormation;
use Modules\PkgAbsences\Models\SeancePlanning;
use Tests\TestCase;

class PkgAbsencesModelsTest extends TestCase
{
    public function test_emploi_temp_table_and_reference_generation(): void
    {
        $model = new EmploiTemp([
            'formateur_id' => 7,
            'date_debut' => '2026-12-01',
            'date_fin' => '2026-12-05',
            'est_actif' => true,
        ]);

        $this->assertSame('emploi_temps', $model->getTable());
        $this->assertMatchesRegularExpression('/^ET-F7-20261201-20261205-[A-Z0-9]{4}$/', $model->generateReference());
    }

    public function test_seance_planning_reference_and_jour_label(): void
    {
        $model = new SeancePlanning([
            'emploi_temps_id' => 3,
            'groupe_id' => 12,
            'jour_semaine' => 2,
            'code_seance' => 'S2',
        ]);

        $this->assertSame('seance_plannings', $model->getTable());
        $this->assertSame('SP-ET3-G12-J2-S2', $model->generateReference());
        $this->assertSame('Mardi', $model->jour_semaine_label);
    }

    public function test_seance_formation_and_presence_references(): void
    {
        $seanceFormation = new SeanceFormation([
            'seance_planning_id' => 15,
            'date_seance' => '2026-12-02',
            'est_cloturee' => false,
        ]);

        $presence = new Presence([
            'seance_formation_id' => 22,
            'apprenant_id' => 99,
            'est_present' => null,
        ]);

        $this->assertSame('seance_formations', $seanceFormation->getTable());
        $this->assertSame('SF-SP15-20261202', $seanceFormation->generateReference());
        $this->assertSame('presences', $presence->getTable());
        $this->assertSame('PR-SF22-A99', $presence->generateReference());
        $this->assertNull($presence->est_present);
    }
}
