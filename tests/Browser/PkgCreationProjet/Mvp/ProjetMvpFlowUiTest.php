<?php

namespace Tests\Browser\PkgCreationProjet\Mvp;

use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Laravel\Dusk\Browser;
use Modules\PkgFormation\Models\Filiere;
use Modules\PkgApprenants\Models\Groupe;
use Tests\Browser\Components\GappV3Grid;
use Tests\Browser\Components\GappV3Modal;
use Tests\Browser\Pages\Login;
use Tests\DuskTestCase;

class ProjetMvpFlowUiTest extends DuskTestCase
{
    public function test_formateur_creates_projet_and_navigates_has_many_tabs(): void
    {
        $email = env('DUSK_FORMATEUR_EMAIL');
        $password = env('DUSK_FORMATEUR_PASSWORD');
        if (empty($email) || empty($password) || !Schema::hasTable('projets')) {
            $this->markTestSkipped('Environnement Dusk non initialisé (DUSK_FORMATEUR_EMAIL / base dédiée requis).');
        }

        $filiere = Filiere::query()->first();
        $groupe = Groupe::query()->first();
        if (!$filiere || !$groupe) {
            $this->markTestSkipped('Données Filiere/Groupe absentes pour le parcours UI Projet.');
        }

        $titreProjet = 'Projet UI MVP ' . Str::random(5);

        $this->browse(function (Browser $browser) use ($email, $password, $filiere, $groupe, $titreProjet) {
            (new Login())->loginAs($browser, $email, $password);

            $grid = new GappV3Grid('projet');
            $modal = new GappV3Modal('projet');

            $browser->visit('/admin/PkgCreationProjet/projets');
            $grid->waitUntilReady($browser);
            $grid->clickCreate($browser);

            $modal->waitUntilOpen($browser);
            $modal->select2($browser, 'filiere_id', $filiere->id);
            $modal->select2($browser, 'groupe_id', $groupe->id);
            $modal->fillInput($browser, 'titre', $titreProjet);
            $modal->fillRichText($browser, 'travail_a_faire', '<p>Travail UI MVP</p>');
            $modal->fillRichText($browser, 'critere_de_travail', '<p>Critères UI MVP</p>');
            $modal->submit($browser);

            // afterCreateAction = 'edit' -> onglets EditHasMany visibles
            $browser->waitFor('#projet-form-modal ul.nav-tabs');
            $modal->switchTab($browser, 'mobilisationUas');
            $browser->waitFor('#projet-mobilisationuas-crud');
            $modal->switchTab($browser, 'livrables');
            $browser->waitFor('#projet-livrables-crud');
            $modal->switchTab($browser, 'resources');
            $browser->waitFor('#projet-resources-crud');
            $modal->close($browser);

            $grid->search($browser, $titreProjet);
            $grid->assertContainsText($browser, $titreProjet);
        });
    }
}
