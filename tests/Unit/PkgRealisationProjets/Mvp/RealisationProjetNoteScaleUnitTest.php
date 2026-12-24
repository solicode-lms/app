<?php

namespace Tests\Unit\PkgRealisationProjets\Mvp;

use Modules\PkgApprenants\Models\Apprenant;
use Modules\PkgApprenants\Models\Groupe;
use Modules\PkgApprenants\Models\SousGroupe;
use Modules\PkgCreationProjet\Models\Projet;
use Modules\PkgRealisationProjets\Models\AffectationProjet;
use Modules\PkgRealisationProjets\Models\RealisationProjet;
use Tests\TestCase;

class RealisationProjetNoteScaleUnitTest extends TestCase
{
    public function test_calculer_note_avec_echelle_repli_quand_bareme_nul_ou_sans_echelle(): void
    {
        $rpBaremeNul = new RealisationProjet([
            'note_cache' => 14.345,
            'bareme_cache' => 0,
        ]);
        $this->assertSame(14.35, $rpBaremeNul->calculerNoteAvecEchelle());

        $affSansEchelle = new AffectationProjet(['echelle_note_cible' => null]);
        $rpSansEchelle = new RealisationProjet([
            'note_cache' => 12.666,
            'bareme_cache' => 20,
        ]);
        $rpSansEchelle->setRelation('affectationProjet', $affSansEchelle);
        $this->assertSame(12.67, $rpSansEchelle->calculerNoteAvecEchelle());
    }

    public function test_calculer_note_avec_echelle_4_arrondit_au_quart_de_point(): void
    {
        $affEchelle4 = new AffectationProjet(['echelle_note_cible' => 4]);

        // 7 / 20 * 4 = 1.4 -> arrondi 0.25 => 1.5
        $rp1 = new RealisationProjet(['note_cache' => 7, 'bareme_cache' => 20]);
        $rp1->setRelation('affectationProjet', $affEchelle4);
        $this->assertSame(1.5, $rp1->calculerNoteAvecEchelle());

        // 13 / 20 * 4 = 2.6 -> arrondi 0.25 => 2.5
        $rp2 = new RealisationProjet(['note_cache' => 13, 'bareme_cache' => 20]);
        $rp2->setRelation('affectationProjet', $affEchelle4);
        $this->assertSame(2.5, $rp2->calculerNoteAvecEchelle());

        // 18.75 / 20 * 4 = 3.75 -> exact 3.75
        $rp3 = new RealisationProjet(['note_cache' => 18.75, 'bareme_cache' => 20]);
        $rp3->setRelation('affectationProjet', $affEchelle4);
        $this->assertSame(3.75, $rp3->calculerNoteAvecEchelle());
    }

    public function test_calculer_note_avec_echelle_20_et_generate_references(): void
    {
        $affEchelle20 = new AffectationProjet(['echelle_note_cible' => 20]);
        $rp = new RealisationProjet(['note_cache' => 15, 'bareme_cache' => 30]);
        $rp->setRelation('affectationProjet', $affEchelle20);
        $this->assertSame(10.0, $rp->calculerNoteAvecEchelle());

        $projet = new Projet(['reference' => 'PRJ-X']);
        $groupe = new Groupe(['reference' => 'GRP-A']);
        $sousGroupe = new SousGroupe(['reference' => 'SG-1']);

        $affGroupe = new AffectationProjet();
        $affGroupe->setRelation('projet', $projet);
        $affGroupe->setRelation('groupe', $groupe);
        $this->assertSame('PRJ-X.GRP-A', $affGroupe->generateReference());
        $this->assertSame(50, $affGroupe->getSeuilLiveCoding());

        $affSousGroupe = new AffectationProjet(['seuil_live_coding' => 75]);
        $affSousGroupe->setRelation('projet', $projet);
        $affSousGroupe->setRelation('groupe', $groupe);
        $affSousGroupe->setRelation('sousGroupe', $sousGroupe);
        $this->assertSame('PRJ-X.SG-1', $affSousGroupe->generateReference());
        $this->assertSame(75, $affSousGroupe->getSeuilLiveCoding());

        $affGroupe->reference = 'PRJ-X.GRP-A';
        $apprenant = new Apprenant(['reference' => 'APR-9']);
        $rpRef = new RealisationProjet();
        $rpRef->setRelation('affectationProjet', $affGroupe);
        $rpRef->setRelation('apprenant', $apprenant);
        $this->assertSame('PRJ-X.GRP-A-APR-9', $rpRef->generateReference());
    }
}
