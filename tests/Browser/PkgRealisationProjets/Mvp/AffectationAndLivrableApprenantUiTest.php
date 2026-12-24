<?php

namespace Tests\Browser\PkgRealisationProjets\Mvp;

use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Dusk\Browser;
use Modules\Core\App\Manager\JobManager;
use Modules\PkgApprenants\Models\Apprenant;
use Modules\PkgApprenants\Models\Groupe;
use Modules\PkgAutorisation\Models\Permission;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgCreationProjet\Models\Livrable;
use Modules\PkgCreationProjet\Models\NatureLivrable;
use Modules\PkgCreationProjet\Models\Projet;
use Modules\PkgFormation\Models\AnneeFormation;
use Modules\PkgFormation\Models\Filiere;
use Modules\PkgFormation\Models\Formateur;
use Modules\PkgRealisationProjets\Models\AffectationProjet;
use Modules\PkgRealisationProjets\Models\LivrablesRealisation;
use Modules\PkgRealisationProjets\Models\RealisationProjet;
use Modules\PkgRealisationProjets\Services\AffectationProjetService;
use Tests\Browser\Components\GappV3Grid;
use Tests\Browser\Components\GappV3Modal;
use Tests\Browser\Pages\Login;
use Tests\DuskTestCase;

class AffectationAndLivrableApprenantUiTest extends DuskTestCase
{
    public function test_formateur_affecte_projet_and_apprenant_submits_livrable(): void
    {
        $suffix = Str::lower(Str::random(6));
        $password = 'DuskTest!' . $suffix;

        $annee = AnneeFormation::query()->first() ?? AnneeFormation::create([
            'titre' => '2025-2026-' . $suffix,
            'code' => 'AF-' . strtoupper($suffix),
            'date_debut' => now()->startOfYear(),
            'date_fin' => now()->endOfYear(),
            'reference' => 'af-dusk-aff-' . $suffix,
        ]);
        $nature = NatureLivrable::query()->first() ?? NatureLivrable::create([
            'nom' => 'Code-' . $suffix,
            'reference' => 'Code-' . $suffix,
        ]);
        $filiere = Filiere::create([
            'code' => 'FDA-' . strtoupper($suffix),
            'nom' => 'Filière Aff Dusk ' . $suffix,
            'reference' => 'fil-dusk-aff-' . $suffix,
        ]);
        $groupe = Groupe::create([
            'code' => 'GAD-' . strtoupper($suffix),
            'nom' => 'Groupe Aff Dusk ' . $suffix,
            'filiere_id' => $filiere->id,
            'annee_formation_id' => $annee->id,
            'reference' => 'grp-dusk-aff-' . $suffix,
        ]);

        $formRole = Role::firstOrCreate(['name' => 'formateur', 'guard_name' => 'web'], ['reference' => 'formateur']);
        foreach ([
            'index-affectationProjet', 'show-affectationProjet', 'create-affectationProjet',
            'store-affectationProjet', 'edit-affectationProjet', 'update-affectationProjet',
            'index-realisationProjet', 'index-livrablesRealisation',
        ] as $permName) {
            $perm = Permission::firstOrCreate(['name' => $permName, 'guard_name' => 'web'], ['reference' => $permName]);
            if (!$formRole->hasPermissionTo($perm)) {
                $formRole->givePermissionTo($perm);
            }
        }

        $appRole = Role::firstOrCreate(['name' => 'apprenant', 'guard_name' => 'web'], ['reference' => 'apprenant']);
        foreach ([
            'index-realisationProjet', 'show-realisationProjet',
            'index-livrablesRealisation', 'show-livrablesRealisation',
            'create-livrablesRealisation', 'store-livrablesRealisation',
            'edit-livrablesRealisation', 'update-livrablesRealisation',
        ] as $permName) {
            $perm = Permission::firstOrCreate(['name' => $permName, 'guard_name' => 'web'], ['reference' => $permName]);
            if (!$appRole->hasPermissionTo($perm)) {
                $appRole->givePermissionTo($perm);
            }
        }

        $formEmail = "dusk_form_aff_{$suffix}@solilms.test";
        $formUser = User::create([
            'name' => 'Dusk Formateur Aff ' . $suffix,
            'email' => $formEmail,
            'password' => Hash::make($password),
            'reference' => 'usr-dusk-fa-' . $suffix,
            'must_change_password' => false,
        ]);
        $formUser->assignRole($formRole);

        $formateur = Formateur::create([
            'matricule' => 'MATFA-' . strtoupper($suffix),
            'nom' => 'DuskF',
            'prenom' => 'Aff ' . $suffix,
            'email' => $formEmail,
            'user_id' => $formUser->id,
            'reference' => 'form-dusk-aff-' . $suffix,
        ]);
        $formateur->groupes()->attach($groupe->id);

        $appEmail = "dusk_app_aff_{$suffix}@solilms.test";
        $appUser = User::create([
            'name' => 'Dusk Apprenant Aff ' . $suffix,
            'email' => $appEmail,
            'password' => Hash::make($password),
            'reference' => 'usr-dusk-aa-' . $suffix,
            'must_change_password' => false,
        ]);
        $appUser->assignRole($appRole);

        $apprenant = Apprenant::create([
            'matricule' => 'APRA-' . strtoupper($suffix),
            'nom' => 'DuskA',
            'prenom' => 'Aff ' . $suffix,
            'nom_arab' => 'دوسك',
            'prenom_arab' => 'متعلم',
            'tele_num' => '0600000000',
            'sexe' => 'M',
            'user_id' => $appUser->id,
            'actif' => true,
            'reference' => 'apr-dusk-aff-' . $suffix,
        ]);
        $apprenant->groupes()->attach($groupe->id);

        $projet = Projet::create([
            'ordre' => 1,
            'titre' => 'Projet Aff Dusk ' . strtoupper($suffix),
            'travail_a_faire' => '<p>Travail</p>',
            'critere_de_travail' => '<p>Critères</p>',
            'filiere_id' => $filiere->id,
            'groupe_id' => $groupe->id,
            'formateur_id' => $formateur->id,
            'reference' => 'proj-dusk-aff-' . $suffix,
        ]);
        $livrable = Livrable::create([
            'titre' => 'Livrable Dusk ' . strtoupper($suffix),
            'nature_livrable_id' => $nature->id,
            'projet_id' => $projet->id,
            'is_affichable_seulement_par_formateur' => false,
            'reference' => 'liv-dusk-aff-' . $suffix,
        ]);

        try {
            $this->browse(function (Browser $formateurBrowser, Browser $apprenantBrowser) use (
                $formEmail,
                $appEmail,
                $password,
                $projet,
                $groupe,
                $annee,
                $livrable,
                $apprenant,
                $suffix
            ) {
                (new Login())->loginAs($formateurBrowser, $formEmail, $password);

                $affGrid = new GappV3Grid('affectationprojet');
                $affModal = new GappV3Modal('affectationprojet');

                $formateurBrowser->visit('/admin/PkgRealisationProjets/affectationProjets');
                $affGrid->waitUntilReady($formateurBrowser);
                $affGrid->clickCreate($formateurBrowser);

                $affModal->waitUntilOpen($formateurBrowser);
                $affModal->select2($formateurBrowser, 'projet_id', $projet->id);
                $affModal->select2($formateurBrowser, 'groupe_id', $groupe->id);
                $affModal->select2($formateurBrowser, 'annee_formation_id', $annee->id);
                $affModal->fillDateTime($formateurBrowser, 'date_debut', now()->format('Y-m-d H:i'));
                $affModal->fillInput($formateurBrowser, 'seuil_blocage_minutes', '30');
                $affModal->fillInput($formateurBrowser, 'seuil_live_coding', '50');
                $affModal->submit($formateurBrowser);

                $formateurBrowser->waitFor('#affectationprojet-form-modal ul.nav-tabs', 10);
                $affModal->close($formateurBrowser);

                $affectation = AffectationProjet::where('projet_id', $projet->id)
                    ->where('groupe_id', $groupe->id)
                    ->firstOrFail();

                $realisationProjet = RealisationProjet::where('affectation_projet_id', $affectation->id)
                    ->where('apprenant_id', $apprenant->id)
                    ->first();

                if (!$realisationProjet) {
                    $jm = JobManager::initJob('createdObserverJob', 'affectationProjet', 'PkgRealisationProjets', $affectation->id);
                    app(AffectationProjetService::class)->createdObserverJob($affectation->id, $jm->getToken());
                    $realisationProjet = RealisationProjet::where('affectation_projet_id', $affectation->id)
                        ->where('apprenant_id', $apprenant->id)
                        ->firstOrFail();
                }

                (new Login())->loginAs($apprenantBrowser, $appEmail, $password);

                $livGrid = new GappV3Grid('livrablesrealisation');
                $livModal = new GappV3Modal('livrablesrealisation');
                $titreLivrable = 'Livrable Apprenant UI ' . strtoupper($suffix);

                $apprenantBrowser->visit('/admin/PkgRealisationProjets/livrablesRealisations');
                $livGrid->waitUntilReady($apprenantBrowser);
                $livGrid->clickCreate($apprenantBrowser);

                $livModal->waitUntilOpen($apprenantBrowser);
                $livModal->select2($apprenantBrowser, 'livrable_id', $livrable->id);
                $livModal->fillInput($apprenantBrowser, 'titre', $titreLivrable);
                $livModal->fillInput($apprenantBrowser, 'lien', 'https://github.com/solicode/ui-' . $suffix);
                $livModal->select2($apprenantBrowser, 'realisation_projet_id', $realisationProjet->id);
                $livModal->submit($apprenantBrowser);
                $livModal->waitUntilClosed($apprenantBrowser);

                $livGrid->search($apprenantBrowser, $titreLivrable);
                $livGrid->assertContainsText($apprenantBrowser, $titreLivrable);
            });
        } finally {
            $affIds = AffectationProjet::where('projet_id', $projet->id)->pluck('id');
            $rpIds = RealisationProjet::withoutGlobalScopes()->whereIn('affectation_projet_id', $affIds)->pluck('id');
            LivrablesRealisation::whereIn('realisation_projet_id', $rpIds)->delete();
            RealisationProjet::withoutGlobalScopes()->whereIn('id', $rpIds)->delete();
            AffectationProjet::withoutEvents(static fn () => AffectationProjet::whereIn('id', $affIds)->delete());
            $livrable->delete();
            $projet->delete();
            $apprenant->groupes()->detach();
            $apprenant->delete();
            $appUser->delete();
            $formateur->groupes()->detach();
            $formateur->delete();
            $formUser->delete();
            $groupe->delete();
            $filiere->delete();
        }
    }
}
