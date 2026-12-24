<?php

namespace Tests\Browser\PkgCreationProjet\Mvp;

use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Dusk\Browser;
use Modules\PkgApprenants\Models\Apprenant;
use Modules\PkgApprenants\Models\Groupe;
use Modules\PkgAutorisation\Models\Permission;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgCompetences\Models\MicroCompetence;
use Modules\PkgCompetences\Models\UniteApprentissage;
use Modules\PkgCreationProjet\Models\MobilisationUa;
use Modules\PkgCreationProjet\Models\Projet;
use Modules\PkgFormation\Models\AnneeFormation;
use Modules\PkgFormation\Models\Filiere;
use Modules\PkgFormation\Models\Formateur;
use Modules\PkgRealisationProjets\Models\AffectationProjet;
use Modules\PkgRealisationProjets\Models\EtatsRealisationProjet;
use Modules\PkgRealisationProjets\Models\RealisationProjet;
use Modules\PkgSessions\Models\SessionFormation;
use Tests\Browser\Components\GappV3Grid;
use Tests\Browser\Components\GappV3Modal;
use Tests\Browser\Pages\Login;
use Tests\DuskTestCase;

class ProjetNestedModalsAndDefaultsUiTest extends DuskTestCase
{
    public function test_projet_empty_create_defaults_mobilisation_column_and_depth3_modals(): void
    {
        $suffix = Str::lower(Str::random(6));
        $password = 'DuskTest!' . $suffix;

        $annee = AnneeFormation::query()->first() ?? AnneeFormation::create([
            'titre' => '2025-2026-' . $suffix,
            'code' => 'AF-' . strtoupper($suffix),
            'date_debut' => now()->startOfYear(),
            'date_fin' => now()->endOfYear(),
            'reference' => 'af-dusk-n3-' . $suffix,
        ]);

        $micro = MicroCompetence::with('competence.module.filiere')->firstOrFail();
        $filiere = $micro->competence->module->filiere;
        $otherFiliere = Filiere::create([
            'code' => 'FO-' . strtoupper($suffix),
            'nom' => 'Filière Autre ' . $suffix,
            'reference' => 'fil-oth-' . $suffix,
        ]);
        $groupe = Groupe::create([
            'code' => 'G1-' . strtoupper($suffix),
            'nom' => 'Groupe Unique ' . $suffix,
            'filiere_id' => $filiere->id,
            'annee_formation_id' => $annee->id,
            'reference' => 'grp-u-' . $suffix,
        ]);

        $sessionValid = SessionFormation::create([
            'titre' => 'Session Fil1 ' . strtoupper($suffix),
            'code' => 'SF1-' . strtoupper($suffix),
            'filiere_id' => $filiere->id,
            'annee_formation_id' => $annee->id,
            'objectifs_pedagogique' => '<p>Objectifs session ' . $suffix . '</p>',
            'titre_prototype' => 'Prototype ' . strtoupper($suffix),
            'description_prototype' => '<p>Description prototype ' . $suffix . '</p>',
            'titre_projet' => 'Projet Session ' . strtoupper($suffix),
            'description_projet' => '<p>Description Session ' . $suffix . '</p>',
            'contraintes_projet' => '<p>Contraintes Session ' . $suffix . '</p>',
            'reference' => 'sf1-' . $suffix,
        ]);
        $sessionOther = SessionFormation::create([
            'titre' => 'Session AutreFil ' . strtoupper($suffix),
            'code' => 'SF2-' . strtoupper($suffix),
            'filiere_id' => $otherFiliere->id,
            'annee_formation_id' => $annee->id,
            'objectifs_pedagogique' => '<p>Objectifs autre ' . $suffix . '</p>',
            'titre_prototype' => 'Prototype Autre ' . strtoupper($suffix),
            'description_prototype' => '<p>Description prototype autre ' . $suffix . '</p>',
            'titre_projet' => 'Projet Autre ' . strtoupper($suffix),
            'description_projet' => '<p>Description Autre ' . $suffix . '</p>',
            'contraintes_projet' => '<p>Contraintes Autre ' . $suffix . '</p>',
            'reference' => 'sf2-' . $suffix,
        ]);

        $ua = UniteApprentissage::create([
            'ordre' => 999,
            'code' => 'UA-COL-' . strtoupper($suffix),
            'nom' => 'Unité Nom Tableau ' . strtoupper($suffix),
            'micro_competence_id' => $micro->id,
            'reference' => 'ua-col-' . $suffix,
        ]);

        $role = Role::firstOrCreate(['name' => 'formateur', 'guard_name' => 'web'], ['reference' => 'formateur']);
        foreach ([
            'index-projet', 'show-projet', 'create-projet', 'store-projet', 'edit-projet', 'update-projet',
            'index-mobilisationUa', 'show-mobilisationUa',
            'index-affectationProjet', 'show-affectationProjet', 'edit-affectationProjet', 'update-affectationProjet',
            'index-realisationProjet', 'show-realisationProjet', 'edit-realisationProjet', 'update-realisationProjet',
            'index-sessionFormation', 'show-sessionFormation',
        ] as $permName) {
            $perm = Permission::firstOrCreate(['name' => $permName, 'guard_name' => 'web'], ['reference' => $permName]);
            if (!$role->hasPermissionTo($perm)) {
                $role->givePermissionTo($perm);
            }
        }

        $email = "dusk_nested_{$suffix}@solilms.test";
        $user = User::create([
            'name' => 'Dusk Nested ' . $suffix,
            'email' => $email,
            'password' => Hash::make($password),
            'reference' => 'usr-dusk-n3-' . $suffix,
            'must_change_password' => false,
        ]);
        $user->assignRole($role);

        $formateur = Formateur::create([
            'matricule' => 'MATN3-' . strtoupper($suffix),
            'nom' => 'DuskN3',
            'prenom' => 'Formateur ' . $suffix,
            'email' => $email,
            'user_id' => $user->id,
            'reference' => 'form-n3-' . $suffix,
        ]);
        $formateur->groupes()->attach($groupe->id);

        $apprenant = Apprenant::create([
            'matricule' => 'APRN3-' . strtoupper($suffix),
            'nom' => 'AppN3',
            'prenom' => 'Etudiant ' . $suffix,
            'nom_arab' => 'طالب',
            'prenom_arab' => 'تجربة',
            'tele_num' => '0600000001',
            'sexe' => 'M',
            'actif' => true,
            'reference' => 'apr-n3-' . $suffix,
        ]);
        $apprenant->groupes()->attach($groupe->id);

        $projetInit = Projet::create([
            'ordre' => 2,
            'titre' => 'Projet N3 ' . strtoupper($suffix),
            'travail_a_faire' => '<p>Travail N3</p>',
            'critere_de_travail' => '<p>Critère N3</p>',
            'filiere_id' => $filiere->id,
            'groupe_id' => $groupe->id,
            'formateur_id' => $formateur->id,
            'reference' => 'proj-n3-' . $suffix,
        ]);
        $mob = MobilisationUa::create([
            'projet_id' => $projetInit->id,
            'unite_apprentissage_id' => $ua->id,
            'bareme_evaluation_prototype' => 4,
            'bareme_evaluation_projet' => 2,
            'reference' => 'mob-n3-' . $suffix,
        ]);
        $affectation = AffectationProjet::withoutEvents(static fn () => AffectationProjet::create([
            'projet_id' => $projetInit->id,
            'groupe_id' => $groupe->id,
            'annee_formation_id' => $annee->id,
            'date_debut' => now(),
            'seuil_blocage_minutes' => 30,
            'seuil_live_coding' => 50,
            'reference' => 'aff-n3-' . $suffix,
        ]));
        $etat = EtatsRealisationProjet::query()->first();
        $realisation = RealisationProjet::create([
            'affectation_projet_id' => $affectation->id,
            'apprenant_id' => $apprenant->id,
            'etats_realisation_projet_id' => $etat?->id,
            'date_debut' => now(),
            'reference' => 'rp-n3-' . $suffix,
        ]);

        $titreCree = 'Projet Premier ' . strtoupper($suffix);

        try {
            $this->browse(function (Browser $browser) use (
                $email,
                $password,
                $filiere,
                $groupe,
                $sessionValid,
                $sessionOther,
                $ua,
                $projetInit,
                $affectation,
                $realisation,
                $titreCree
            ) {
                (new Login())->loginAs($browser, $email, $password);

                $grid = new GappV3Grid('projet');
                $modal = new GappV3Modal('projet');

                $browser->visit('/admin/PkgCreationProjet/projets');
                $grid->waitUntilReady($browser);

                // 1. + Ajouter Projet : filière & groupe uniques pré-sélectionnés/verrouillés + sessions filtrées
                $grid->clickCreate($browser);
                $modal->waitUntilOpen($browser);
                $browser->waitFor("#projet_session_formation_id option[value='{$sessionValid->id}']", 10);

                $createState = $browser->script("
                    var f = document.getElementById('projet_filiere_id');
                    var g = document.getElementById('projet_groupe_id');
                    var s = document.getElementById('projet_session_formation_id');
                    var hasOther = Array.from(s ? s.options : []).some(function (o) { return o.value === '{$sessionOther->id}'; });
                    return {
                        filiereVal: f ? f.value : '',
                        groupeVal: g ? g.value : '',
                        filiereDisabled: f ? f.disabled === true : false,
                        groupeDisabled: g ? g.disabled === true : false,
                        hasOtherSession: hasOther
                    };
                ")[0];
                $this->assertSame((string) $filiere->id, $createState['filiereVal']);
                $this->assertSame((string) $groupe->id, $createState['groupeVal']);
                $this->assertTrue($createState['filiereDisabled']);
                $this->assertTrue($createState['groupeDisabled']);
                $this->assertFalse($createState['hasOtherSession']);

                $modal->select2($browser, 'session_formation_id', $sessionValid->id);
                $browser->waitUntil("document.getElementById('projet_titre')?.value !== ''", 5);
                $modal->fillInput($browser, 'titre', $titreCree);
                $modal->submit($browser);
                $browser->waitFor('#projet-form-modal ul.nav-tabs', 10);
                $modal->close($browser);

                // 2. Ré-ouvrir + Ajouter Projet : le titre et la session doivent être vides (localStorageFields filtré)
                $grid->clickCreate($browser);
                $modal->waitUntilOpen($browser);
                $secondCreate = $browser->script("
                    return {
                        titre: document.getElementById('projet_titre')?.value || '',
                        session: document.getElementById('projet_session_formation_id')?.value || '',
                        filiere: document.getElementById('projet_filiere_id')?.value || '',
                        groupe: document.getElementById('projet_groupe_id')?.value || ''
                    };
                ")[0];
                $this->assertSame('', $secondCreate['titre']);
                $this->assertSame('', $secondCreate['session']);
                $this->assertSame((string) $filiere->id, $secondCreate['filiere']);
                $this->assertSame((string) $groupe->id, $secondCreate['groupe']);
                $modal->close($browser);

                // 3. Edit Projet -> Table & Filtre MobilisationUa + Modales imbriquées niveau 3
                $grid->search($browser, $projetInit->titre);
                $grid->openRowEdit($browser, $projetInit->id);
                $modal->waitUntilOpen($browser);
                $modal->switchTab($browser, 'mobilisationUas');
                $browser->waitFor('#projetmobilisationuas-crud-card-body', 10)
                    ->waitForTextIn('#projetmobilisationuas-crud-card-body', $ua->nom, 10)
                    ->waitForTextIn('#projetmobilisationuas-crud-card-body', 'Prototype : 4', 10);

                $filterLabel = $browser->script("
                    var opt = document.querySelector('#projetmobilisationuas-crud select[data-gapp-filter=\"unite_apprentissage_id\"] option[value=\"{$ua->id}\"]');
                    return opt ? opt.textContent.trim() : '';
                ")[0];
                $this->assertSame((string) $ua, $filterLabel);

                $modal->switchTab($browser, 'affectationProjets');
                $affGrid = new GappV3Grid('projetaffectationprojets');
                $affGrid->waitUntilReady($browser);
                $affGrid->openRowEdit($browser, $affectation->id);

                $affModal = new GappV3Modal('projet-affectationProjets');
                $affModal->waitUntilOpen($browser);
                $affModal->switchTab($browser, 'realisationProjets');

                $rpGrid = new GappV3Grid('affectationprojetrealisationprojets');
                $rpGrid->waitUntilReady($browser);
                $rpGrid->openRowEdit($browser, $realisation->id);

                $rpModal = new GappV3Modal('affectationProjet-realisationProjets');
                $rpModal->waitUntilOpen($browser);

                $zCheck = $browser->script("
                    var parentModal = document.getElementById('projet-affectationProjets-form-modal');
                    var childModal = document.getElementById('affectationProjet-realisationProjets-form-modal');
                    var zParent = parentModal ? parseInt(window.getComputedStyle(parentModal).zIndex || '0', 10) : 0;
                    var zChild = childModal ? parseInt(window.getComputedStyle(childModal).zIndex || '0', 10) : 0;
                    return { visible: childModal ? window.getComputedStyle(childModal).display !== 'none' : false, zParent: zParent, zChild: zChild };
                ")[0];
                $this->assertTrue($zCheck['visible']);
                $this->assertGreaterThan($zCheck['zParent'], $zCheck['zChild']);

                $rpModal->close($browser);
                $affModal->close($browser);
                $modal->close($browser);
            });
        } finally {
            $projIds = Projet::where('formateur_id', $formateur->id)->pluck('id');
            $affIds = AffectationProjet::whereIn('projet_id', $projIds)->pluck('id');
            RealisationProjet::withoutGlobalScopes()->whereIn('affectation_projet_id', $affIds)->delete();
            AffectationProjet::withoutEvents(static fn () => AffectationProjet::whereIn('id', $affIds)->delete());
            MobilisationUa::whereIn('projet_id', $projIds)->delete();
            Projet::whereIn('id', $projIds)->each(static function ($p) {
                $p->livrables()->delete();
                $p->resources()->delete();
                $p->taches()->each(static fn ($t) => $t->livrables()->detach());
                $p->taches()->delete();
                $p->delete();
            });
            $ua->delete();
            $sessionValid->delete();
            $sessionOther->delete();
            $apprenant->groupes()->detach();
            $apprenant->delete();
            $formateur->groupes()->detach();
            $formateur->delete();
            $user->delete();
            $groupe->delete();
            $otherFiliere->delete();
        }
    }
}