<?php

namespace Tests\Browser\PkgRealisationProjets\Mvp;

use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Laravel\Dusk\Browser;
use Modules\PkgApprenants\Models\Groupe;
use Modules\PkgCreationProjet\Models\Livrable;
use Modules\PkgCreationProjet\Models\Projet;
use Modules\PkgFormation\Models\AnneeFormation;
use Tests\Browser\Components\GappV3Grid;
use Tests\Browser\Components\GappV3Modal;
use Tests\Browser\Pages\Login;
use Tests\DuskTestCase;

class AffectationAndLivrableApprenantUiTest extends DuskTestCase
{
    public function test_formateur_affecte_projet_and_apprenant_submits_livrable(): void
    {
        $formateurEmail = env('DUSK_FORMATEUR_EMAIL');
        $formateurPass = env('DUSK_FORMATEUR_PASSWORD');
        $apprenantEmail = env('DUSK_APPRENANT_EMAIL');
        $apprenantPass = env('DUSK_APPRENANT_PASSWORD');

        if (
            empty($formateurEmail) || empty($formateurPass)
            || empty($apprenantEmail) || empty($apprenantPass)
            || !Schema::hasTable('affectation_projets')
        ) {
            $this->markTestSkipped('Environnement Dusk non initialisé (comptes DUSK_* / base dédiée requis).');
        }

        $projet = Projet::query()->first();
        $groupe = Groupe::query()->first();
        $annee = AnneeFormation::query()->first();
        $livrable = Livrable::query()->first();
        if (!$projet || !$groupe || !$annee || !$livrable) {
            $this->markTestSkipped('Données Projet/Groupe/AnneeFormation/Livrable absentes.');
        }

        $suffix = Str::random(5);

        $this->browse(function (Browser $formateurBrowser, Browser $apprenantBrowser) use (
            $formateurEmail,
            $formateurPass,
            $apprenantEmail,
            $apprenantPass,
            $projet,
            $groupe,
            $annee,
            $livrable,
            $suffix
        ) {
            // 1. Formateur crée une AffectationProjet V3
            (new Login())->loginAs($formateurBrowser, $formateurEmail, $formateurPass);

            $affGrid = new GappV3Grid('affectationprojet');
            $affModal = new GappV3Modal('affectationprojet');

            $formateurBrowser->visit('/admin/PkgRealisationProjets/affectationProjets');
            $affGrid->waitUntilReady($formateurBrowser);
            $affGrid->clickCreate($formateurBrowser);

            $affModal->waitUntilOpen($formateurBrowser);
            $affModal->select2($formateurBrowser, 'projet_id', $projet->id);
            $affModal->select2($formateurBrowser, 'groupe_id', $groupe->id);
            $affModal->select2($formateurBrowser, 'annee_formation_id', $annee->id);
            $affModal->submit($formateurBrowser);
            $formateurBrowser->waitFor('#affectationprojet-form-modal ul.nav-tabs');
            $affModal->close($formateurBrowser);

            // 2. Apprenant dépose un LivrablesRealisation V3
            (new Login())->loginAs($apprenantBrowser, $apprenantEmail, $apprenantPass);

            $livGrid = new GappV3Grid('livrablesrealisation');
            $livModal = new GappV3Modal('livrablesrealisation');
            $titreLivrable = 'Livrable Apprenant UI ' . $suffix;

            $apprenantBrowser->visit('/admin/PkgRealisationProjets/livrablesRealisations');
            $livGrid->waitUntilReady($apprenantBrowser);
            $livGrid->clickCreate($apprenantBrowser);

            $livModal->waitUntilOpen($apprenantBrowser);
            $livModal->select2($apprenantBrowser, 'livrable_id', $livrable->id);
            $livModal->fillInput($apprenantBrowser, 'titre', $titreLivrable);
            $livModal->fillInput($apprenantBrowser, 'lien', 'https://github.com/solicode/ui-' . $suffix);
            $livModal->submit($apprenantBrowser);

            $livGrid->search($apprenantBrowser, $titreLivrable);
            $livGrid->assertContainsText($apprenantBrowser, $titreLivrable);
        });
    }
}
