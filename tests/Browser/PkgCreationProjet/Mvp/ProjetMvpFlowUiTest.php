<?php

namespace Tests\Browser\PkgCreationProjet\Mvp;

use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Dusk\Browser;
use Modules\PkgApprenants\Models\Groupe;
use Modules\PkgAutorisation\Models\Permission;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgCreationProjet\Models\Projet;
use Modules\PkgFormation\Models\AnneeFormation;
use Modules\PkgFormation\Models\Filiere;
use Modules\PkgFormation\Models\Formateur;
use Tests\Browser\Components\GappV3Grid;
use Tests\Browser\Components\GappV3Modal;
use Tests\Browser\Pages\Login;
use Tests\DuskTestCase;

class ProjetMvpFlowUiTest extends DuskTestCase
{
    public function test_formateur_creates_projet_and_navigates_has_many_tabs(): void
    {
        $suffix = Str::lower(Str::random(6));
        $password = 'DuskTest!' . $suffix;

        $annee = AnneeFormation::query()->first() ?? AnneeFormation::create([
            'titre' => '2025-2026-' . $suffix,
            'code' => 'AF-' . strtoupper($suffix),
            'date_debut' => now()->startOfYear(),
            'date_fin' => now()->endOfYear(),
            'reference' => 'af-dusk-' . $suffix,
        ]);

        $filiere = Filiere::create([
            'code' => 'FDK-' . strtoupper($suffix),
            'nom' => 'Filière Dusk ' . $suffix,
            'reference' => 'fil-dusk-' . $suffix,
        ]);

        $groupe1 = Groupe::create([
            'code' => 'G1D-' . strtoupper($suffix),
            'nom' => 'Groupe 1 Dusk ' . $suffix,
            'filiere_id' => $filiere->id,
            'annee_formation_id' => $annee->id,
            'reference' => 'grp1-dusk-' . $suffix,
        ]);
        $groupe2 = Groupe::create([
            'code' => 'G2D-' . strtoupper($suffix),
            'nom' => 'Groupe 2 Dusk ' . $suffix,
            'filiere_id' => $filiere->id,
            'annee_formation_id' => $annee->id,
            'reference' => 'grp2-dusk-' . $suffix,
        ]);

        $role = Role::firstOrCreate(['name' => 'formateur', 'guard_name' => 'web'], ['reference' => 'formateur']);
        foreach ([
            'index-projet', 'show-projet', 'create-projet', 'store-projet',
            'edit-projet', 'update-projet', 'destroy-projet',
            'index-mobilisationUa', 'index-livrable', 'index-resource',
            'index-equipeProjet', 'index-tache', 'index-affectationProjet',
        ] as $permName) {
            $perm = Permission::firstOrCreate(['name' => $permName, 'guard_name' => 'web'], ['reference' => $permName]);
            if (!$role->hasPermissionTo($perm)) {
                $role->givePermissionTo($perm);
            }
        }

        $email = "dusk_formateur_{$suffix}@solilms.test";
        $user = User::create([
            'name' => 'Dusk Formateur ' . $suffix,
            'email' => $email,
            'password' => Hash::make($password),
            'reference' => 'usr-dusk-f-' . $suffix,
            'must_change_password' => false,
        ]);
        $user->assignRole($role);

        $formateur = Formateur::create([
            'matricule' => 'MATD-' . strtoupper($suffix),
            'nom' => 'Dusk',
            'prenom' => 'Formateur ' . $suffix,
            'email' => $email,
            'user_id' => $user->id,
            'reference' => 'form-dusk-' . $suffix,
        ]);
        $formateur->groupes()->attach([$groupe1->id, $groupe2->id]);

        $titreProjet = 'Projet UI MVP ' . strtoupper($suffix);

        try {
            $this->browse(function (Browser $browser) use ($email, $password, $filiere, $groupe1, $titreProjet) {
                (new Login())->loginAs($browser, $email, $password);

                $grid = new GappV3Grid('projet');
                $modal = new GappV3Modal('projet');

                $browser->visit('/admin/PkgCreationProjet/projets');
                $grid->waitUntilReady($browser);
                $grid->clickCreate($browser);

                $modal->waitUntilOpen($browser);
                $modal->select2($browser, 'filiere_id', $filiere->id);
                $modal->select2($browser, 'groupe_id', $groupe1->id);
                $modal->fillInput($browser, 'titre', $titreProjet);
                $modal->fillRichText($browser, 'travail_a_faire', '<p>Travail UI MVP</p>');
                $modal->fillRichText($browser, 'critere_de_travail', '<p>Critères UI MVP</p>');
                $modal->submit($browser);

                $browser->waitFor('#projet-form-modal ul.nav-tabs', 10);
                $modal->switchTab($browser, 'mobilisationUas');
                $browser->waitFor('#projetmobilisationuas-crud', 10);
                $modal->switchTab($browser, 'livrables');
                $browser->waitFor('#projetlivrables-crud', 10);
                $modal->switchTab($browser, 'resources');
                $browser->waitFor('#projetresources-crud', 10);
                $modal->close($browser);

                $grid->search($browser, $titreProjet);
                $grid->assertContainsText($browser, $titreProjet);
            });
        } finally {
            $projets = Projet::where('formateur_id', $formateur->id)->get();
            foreach ($projets as $p) {
                $p->livrables()->delete();
                $p->resources()->delete();
                $p->taches()->delete();
                $p->delete();
            }
            $formateur->groupes()->detach();
            $formateur->delete();
            $user->delete();
            $groupe1->delete();
            $groupe2->delete();
            $filiere->delete();
        }
    }
}
