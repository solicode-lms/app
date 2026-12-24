<?php

namespace Tests\Unit\PkgCreationTache\Mvp;

use Modules\PkgCompetences\Models\PhaseEvaluation;
use Modules\PkgCreationProjet\Models\Projet;
use Modules\PkgCreationTache\Models\Tache;
use Modules\PkgRealisationProjets\Models\AffectationProjet;
use Modules\PkgRealisationTache\Models\TacheAffectation;
use Tests\TestCase;

class TacheRulesUnitTest extends TestCase
{
    public function test_tache_generate_reference_with_and_without_projet(): void
    {
        $tacheSansProjet = new Tache(['titre' => 'Tâche Libre']);
        $this->assertSame('PRJ-Tâche Libre', $tacheSansProjet->generateReference());

        $projet = new Projet(['reference' => 'PRJ-01']);
        $tacheAvecProjet = new Tache(['titre' => 'Tâche Analyse']);
        $tacheAvecProjet->setRelation('projet', $projet);

        $this->assertSame('PRJ-01-Tâche Analyse', $tacheAvecProjet->generateReference());
    }

    public function test_tache_is_prototype_checks_phase_evaluation_n2(): void
    {
        $tacheN1 = new Tache(['titre' => 'Tuto']);
        $tacheN1->setRelation('phaseEvaluation', new PhaseEvaluation(['code' => 'N1']));
        $this->assertFalse($tacheN1->isPrototype());

        $tacheN2 = new Tache(['titre' => 'Prototype']);
        $tacheN2->setRelation('phaseEvaluation', new PhaseEvaluation(['code' => 'N2']));
        $this->assertTrue($tacheN2->isPrototype());
    }

    public function test_tache_and_tache_affectation_seuil_live_coding_defaults_to_50_percent(): void
    {
        $tacheSansSeuil = new Tache(['titre' => 'Tâche LC']);
        $this->assertNull($tacheSansSeuil->getSeuilLiveCoding());

        $tacheAvecSeuil = new Tache(['titre' => 'Tâche LC', 'seuil_live_coding' => 70]);
        $this->assertSame(70, $tacheAvecSeuil->getSeuilLiveCoding());

        $taDefault = new TacheAffectation();
        $this->assertSame(50, $taDefault->getSeuilLiveCoding());

        $aff = new AffectationProjet(['seuil_live_coding' => 60]);
        $taFromAff = new TacheAffectation();
        $taFromAff->setRelation('tache', $tacheSansSeuil);
        $taFromAff->setRelation('affectationProjet', $aff);
        $this->assertSame(60, $taFromAff->getSeuilLiveCoding());

        $taFromTache = new TacheAffectation();
        $taFromTache->setRelation('tache', $tacheAvecSeuil);
        $taFromTache->setRelation('affectationProjet', $aff);
        $this->assertSame(70, $taFromTache->getSeuilLiveCoding());
    }
}
