<?php

namespace Tests\Browser\PkgCreationProjet\Mvp;

use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Dusk\Browser;
use Modules\PkgApprenants\Models\Groupe;
use Modules\PkgAutorisation\Models\Permission;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgCompetences\Models\Competence;
use Modules\PkgCompetences\Models\CritereEvaluation;
use Modules\PkgCompetences\Models\MicroCompetence;
use Modules\PkgCompetences\Models\PhaseEvaluation;
use Modules\PkgCompetences\Models\UniteApprentissage;
use Modules\PkgCreationProjet\Models\Projet;
use Modules\PkgFormation\Models\AnneeFormation;
use Modules\PkgFormation\Models\Filiere;
use Modules\PkgFormation\Models\Formateur;
use Modules\PkgFormation\Models\Module;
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

        $module = Module::create([
            'code' => 'MOD-' . strtoupper($suffix),
            'nom' => 'Module Dusk ' . $suffix,
            'masse_horaire' => 30,
            'filiere_id' => $filiere->id,
            'isHaveUa' => true,
            'reference' => 'mod-dusk-' . $suffix,
        ]);
        $competence = Competence::create([
            'code' => 'C-' . strtoupper($suffix),
            'mini_code' => 'C1',
            'nom' => 'Comp Dusk ' . $suffix,
            'module_id' => $module->id,
            'reference' => 'comp-dusk-' . $suffix,
        ]);
        $micro = MicroCompetence::create([
            'ordre' => 1,
            'code' => 'MC-' . strtoupper($suffix),
            'titre' => 'Micro Dusk ' . $suffix,
            'competence_id' => $competence->id,
            'reference' => 'mc-dusk-' . $suffix,
        ]);
        $ua = UniteApprentissage::create([
            'ordre' => 1,
            'code' => 'UA-' . strtoupper($suffix),
            'nom' => 'UA Dusk ' . $suffix,
            'micro_competence_id' => $micro->id,
            'reference' => 'ua-dusk-' . $suffix,
        ]);

        $phaseN2 = PhaseEvaluation::where('code', 'N2')->first();
        $phaseN3 = PhaseEvaluation::where('code', 'N3')->first();
        $critN2 = $phaseN2 ? CritereEvaluation::create([
            'ordre' => 1, 'intitule' => 'Critère N2 Dusk', 'bareme' => 6,
            'phase_evaluation_id' => $phaseN2->id, 'unite_apprentissage_id' => $ua->id,
            'reference' => 'cn2-dusk-' . $suffix,
        ]) : null;
        $critN3 = $phaseN3 ? CritereEvaluation::create([
            'ordre' => 2, 'intitule' => 'Critère N3 Dusk', 'bareme' => 3,
            'phase_evaluation_id' => $phaseN3->id, 'unite_apprentissage_id' => $ua->id,
            'reference' => 'cn3-dusk-' . $suffix,
        ]) : null;

        $expectedProto = $critN2 ? '6' : '4';
        $expectedProj = $critN3 ? '3' : ($critN2 ? '0' : '2');

        $role = Role::firstOrCreate(['name' => 'formateur', 'guard_name' => 'web'], ['reference' => 'formateur']);
        foreach ([
            'index-projet', 'show-projet', 'create-projet', 'store-projet',
            'edit-projet', 'update-projet', 'destroy-projet',
            'index-mobilisationUa', 'show-mobilisationUa', 'create-mobilisationUa',
            'store-mobilisationUa', 'edit-mobilisationUa', 'update-mobilisationUa',
            'index-livrable', 'index-resource', 'index-equipeProjet', 'index-tache', 'index-affectationProjet',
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
            $this->browse(function (Browser $browser) use ($email, $password, $filiere, $groupe1, $ua, $expectedProto, $expectedProj, $titreProjet) {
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

                // Vérifier que le bouton Annuler n'est plus bloqué par :disabled="submitting" et que le loader iziModal n'intercepte pas les clics
                $cancelHasDisabledAttr = $browser->script("
                    var btn = document.querySelector('#projet-form .modal-footer button.btn-default');
                    return btn ? btn.hasAttribute(':disabled') || btn.disabled : true;
                ")[0];
                $this->assertFalse($cancelHasDisabledAttr);

                $modal->submit($browser);
                $browser->waitFor('#projet-form-modal ul.nav-tabs', 10);

                // Retour sur l'onglet principal : champs immuables disabled en édition
                $modal->switchTab($browser, 'main');
                $immutableStates = $browser->script("
                    return {
                        filiere: document.getElementById('projet_filiere_id')?.disabled === true,
                        groupe: document.getElementById('projet_groupe_id')?.disabled === true,
                        session: document.getElementById('projet_session_formation_id')?.disabled === true
                    };
                ")[0];
                $this->assertTrue($immutableStates['filiere']);
                $this->assertTrue($immutableStates['groupe']);
                $this->assertTrue($immutableStates['session']);

                // Onglet MobilisationUa -> + Ajouter -> choix UA -> barèmes auto-remplis et readOnly
                $modal->switchTab($browser, 'mobilisationUas');
                $browser->waitFor('#projetmobilisationuas-crud', 10);
                (new GappV3Grid('projetmobilisationuas'))->clickCreate($browser);

                $mobModal = new GappV3Modal('projet-mobilisationUas');
                $mobModal->waitUntilOpen($browser);
                $mobModal->select2($browser, 'unite_apprentissage_id', $ua->id);
                $browser->waitUntil("document.getElementById('projet-mobilisationUas_bareme_evaluation_prototype')?.value !== ''", 5);

                $baremeState = $browser->script("
                    var proto = document.getElementById('projet-mobilisationUas_bareme_evaluation_prototype');
                    var proj = document.getElementById('projet-mobilisationUas_bareme_evaluation_projet');
                    return {
                        protoVal: proto ? String(proto.value) : '',
                        projVal: proj ? String(proj.value) : '',
                        protoReadOnly: proto ? proto.readOnly === true : false,
                        projReadOnly: proj ? proj.readOnly === true : false
                    };
                ")[0];
                $this->assertSame($expectedProto, $baremeState['protoVal']);
                $this->assertSame($expectedProj, $baremeState['projVal']);
                $this->assertTrue($baremeState['protoReadOnly']);
                $this->assertTrue($baremeState['projReadOnly']);

                // Soumettre la MobilisationUa (afterCreateAction = 'edit') puis vérifier que unite_apprentissage_id devient immutableOnEdit (Select2 désactivé)
                $mobModal->submit($browser);
                $browser->waitFor('#projet-mobilisationUas-form-modal ul.nav-tabs', 25);
                $mobModal->switchTab($browser, 'main');
                $browser->waitUntil("document.getElementById('projet-mobilisationUas_unite_apprentissage_id')?.disabled === true", 5);

                $uaLockedState = $browser->script("
                    var selectEl = document.getElementById('projet-mobilisationUas_unite_apprentissage_id');
                    var container = selectEl ? selectEl.nextElementSibling : null;
                    return {
                        disabled: selectEl ? selectEl.disabled === true : false,
                        select2Disabled: container ? container.classList.contains('select2-container--disabled') : false
                    };
                ")[0];
                $this->assertTrue($uaLockedState['disabled']);
                $this->assertTrue($uaLockedState['select2Disabled']);
                $mobModal->close($browser);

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
                $p->taches()->each(static fn ($t) => $t->livrables()->detach());
                $p->taches()->delete();
                $p->mobilisationUas()->delete();
                $p->delete();
            }
            $critN2?->delete();
            $critN3?->delete();
            $ua->delete();
            $micro->delete();
            $competence->delete();
            $module->delete();
            $formateur->groupes()->detach();
            $formateur->delete();
            $user->delete();
            $groupe1->delete();
            $groupe2->delete();
            $filiere->delete();
        }
    }
}
