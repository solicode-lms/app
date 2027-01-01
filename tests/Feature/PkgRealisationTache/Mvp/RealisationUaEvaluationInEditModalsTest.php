<?php

namespace Tests\Feature\PkgRealisationTache\Mvp;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Modules\Core\Models\SysColor;
use Modules\Core\Services\ActiveRoleService;
use Modules\PkgApprenants\Models\Apprenant;
use Modules\PkgApprenants\Models\Groupe;
use Modules\PkgApprentissage\Models\EtatRealisationCompetence;
use Modules\PkgApprentissage\Models\EtatRealisationMicroCompetence;
use Modules\PkgApprentissage\Models\EtatRealisationModule;
use Modules\PkgApprentissage\Models\EtatRealisationUa;
use Modules\PkgApprentissage\Models\RealisationCompetence;
use Modules\PkgApprentissage\Models\RealisationMicroCompetence;
use Modules\PkgApprentissage\Models\RealisationModule;
use Modules\PkgApprentissage\Models\RealisationUa;
use Modules\PkgApprentissage\Models\RealisationUaProjet;
use Modules\PkgApprentissage\Models\RealisationUaPrototype;
use Modules\PkgAutorisation\Models\Permission;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgCompetences\Models\Competence;
use Modules\PkgCompetences\Models\MicroCompetence;
use Modules\PkgCompetences\Models\UniteApprentissage;
use Modules\PkgCreationProjet\Models\Projet;
use Modules\PkgCreationTache\Models\Tache;
use Modules\PkgFormation\Models\AnneeFormation;
use Modules\PkgFormation\Models\Filiere;
use Modules\PkgFormation\Models\Formateur;
use Modules\PkgFormation\Models\Module;
use Modules\PkgRealisationProjets\Models\AffectationProjet;
use Modules\PkgRealisationProjets\Models\EtatsRealisationProjet;
use Modules\PkgRealisationProjets\Models\RealisationProjet;
use Modules\PkgRealisationProjets\Services\RealisationProjetService;
use Modules\PkgRealisationTache\App\Enums\WorkflowTacheEnum;
use Modules\PkgRealisationTache\Models\EtatRealisationTache;
use Modules\PkgRealisationTache\Models\RealisationTache;
use Modules\PkgRealisationTache\Models\TacheAffectation;
use Modules\PkgRealisationTache\Models\WorkflowTache;
use Modules\PkgRealisationTache\Services\RealisationTacheService;
use Tests\TestCase;

class RealisationUaEvaluationInEditModalsTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        app(ActiveRoleService::class)->clearCache();
    }

    public function test_edit_modals_expose_ua_tabs_and_filter_ua_evaluations_by_realisation_projet(): void
    {
        $uid = Str::upper(Str::random(5));

        $formRole = Role::firstOrCreate(['name' => Role::FORMATEUR_ROLE, 'guard_name' => 'web'], ['reference' => Role::FORMATEUR_ROLE]);
        foreach ([
            'index-realisationTache',
            'edit-realisationTache',
            'index-realisationProjet',
            'edit-realisationProjet',
            'index-realisationUaProjet',
            'edit-realisationUaProjet',
            'index-realisationUaPrototype',
            'edit-realisationUaPrototype',
        ] as $permName) {
            $perm = Permission::firstOrCreate(['name' => $permName, 'guard_name' => 'web']);
            $formRole->givePermissionTo($perm);
        }

        $formUser = User::create([
            'name' => 'Form UA ' . $uid,
            'email' => 'form-ua-' . strtolower($uid) . '@example.test',
            'password' => Hash::make('password'),
            'reference' => 'USR-FUA-' . $uid,
            'must_change_password' => false,
        ]);
        $formUser->assignRole($formRole);
        Auth::login($formUser);

        $appUser1 = User::create([
            'name' => 'App1 UA ' . $uid,
            'email' => 'app1-ua-' . strtolower($uid) . '@example.test',
            'password' => Hash::make('password'),
            'reference' => 'USR-A1-' . $uid,
            'must_change_password' => false,
        ]);
        $appUser2 = User::create([
            'name' => 'App2 UA ' . $uid,
            'email' => 'app2-ua-' . strtolower($uid) . '@example.test',
            'password' => Hash::make('password'),
            'reference' => 'USR-A2-' . $uid,
            'must_change_password' => false,
        ]);

        $annee = AnneeFormation::first() ?? AnneeFormation::create([
            'titre' => '2026-2027-' . $uid,
            'date_debut' => '2026-09-01',
            'date_fin' => '2027-07-01',
            'reference' => 'ANN-UA-' . $uid,
        ]);
        $filiere = Filiere::first() ?? Filiere::create([
            'code' => 'FLUA-' . $uid,
            'nom' => 'Filière UA ' . $uid,
            'reference' => 'FL-UA-' . $uid,
        ]);
        $sysColor = SysColor::first() ?? SysColor::create([
            'name' => 'color-ua-' . $uid,
            'hex' => '#3b82f6',
            'reference' => 'CLR-UA-' . $uid,
        ]);
        $formateur = Formateur::create([
            'matricule' => 'MAT-UA-' . $uid,
            'nom' => 'TrainerUA',
            'prenom' => $uid,
            'email' => $formUser->email,
            'user_id' => $formUser->id,
            'reference' => 'FMT-UA-' . $uid,
        ]);
        $groupe = Groupe::create([
            'code' => 'G-UA-' . $uid,
            'nom' => 'Groupe UA ' . $uid,
            'filiere_id' => $filiere->id,
            'annee_formation_id' => $annee->id,
            'reference' => 'GRP-UA-' . $uid,
        ]);
        $formateur->groupes()->sync([$groupe->id]);

        $apprenant1 = Apprenant::create([
            'matricule' => 'A1-' . $uid,
            'nom' => 'Alpha',
            'prenom' => $uid,
            'nom_arab' => 'طالب',
            'prenom_arab' => $uid,
            'tele_num' => '0600000101',
            'sexe' => 'M',
            'actif' => true,
            'user_id' => $appUser1->id,
            'reference' => 'APP1-' . $uid,
        ]);
        $apprenant2 = Apprenant::create([
            'matricule' => 'A2-' . $uid,
            'nom' => 'Beta',
            'prenom' => $uid,
            'nom_arab' => 'طالب',
            'prenom_arab' => $uid,
            'tele_num' => '0600000102',
            'sexe' => 'M',
            'actif' => true,
            'user_id' => $appUser2->id,
            'reference' => 'APP2-' . $uid,
        ]);
        $groupe->apprenants()->sync([$apprenant1->id, $apprenant2->id]);

        $projet = Projet::create([
            'ordre' => 1,
            'titre' => 'Projet UA ' . $uid,
            'formateur_id' => $formateur->id,
            'filiere_id' => $filiere->id,
            'groupe_id' => $groupe->id,
            'travail_a_faire' => '<p>Travail UA</p>',
            'critere_de_travail' => '<p>Critères UA</p>',
            'reference' => 'PRJ-UA-' . $uid,
        ]);
        $tache = Tache::create([
            'titre' => 'Tache UA ' . $uid,
            'projet_id' => $projet->id,
            'ordre' => 1,
            'priorite' => 1,
            'reference' => 'TCH-UA-' . $uid,
        ]);
        $affectation = AffectationProjet::create([
            'projet_id' => $projet->id,
            'groupe_id' => $groupe->id,
            'annee_formation_id' => $annee->id,
            'date_debut' => now()->subDays(5)->toDateString(),
            'date_fin' => now()->addDays(5)->toDateString(),
            'seuil_live_coding' => 50,
            'reference' => 'AFF-UA-' . $uid,
        ]);
        $etatRp = EtatsRealisationProjet::first() ?? EtatsRealisationProjet::create([
            'titre' => 'En cours ' . $uid,
            'code' => 'IN_PROGRESS_' . $uid,
            'ordre' => 1,
            'sys_color_id' => $sysColor->id,
            'reference' => 'ERP-UA-' . $uid,
        ]);

        $rp1 = RealisationProjet::firstOrCreate(
            ['affectation_projet_id' => $affectation->id, 'apprenant_id' => $apprenant1->id],
            ['etats_realisation_projet_id' => $etatRp->id, 'date_debut' => now()->subDays(4), 'reference' => 'RP1-UA-' . $uid]
        );
        $rp2 = RealisationProjet::firstOrCreate(
            ['affectation_projet_id' => $affectation->id, 'apprenant_id' => $apprenant2->id],
            ['etats_realisation_projet_id' => $etatRp->id, 'date_debut' => now()->subDays(4), 'reference' => 'RP2-UA-' . $uid]
        );

        $workflow = WorkflowTache::where('code', WorkflowTacheEnum::IN_PROGRESS->value)->first()
            ?? WorkflowTache::create([
                'code' => WorkflowTacheEnum::IN_PROGRESS->value,
                'titre' => 'En cours',
                'ordre' => 2,
                'sys_color_id' => $sysColor->id,
                'reference' => 'WF-UA-' . $uid,
            ]);
        $etatRt = EtatRealisationTache::firstOrCreate(
            ['workflow_tache_id' => $workflow->id, 'formateur_id' => $formateur->id],
            [
                'nom' => 'En cours UA ' . $uid,
                'sys_color_id' => $sysColor->id,
                'ordre' => 1,
                'is_editable_only_by_formateur' => false,
                'reference' => 'ERT-UA-' . $uid,
            ]
        );
        $tacheAffectation = TacheAffectation::firstOrCreate(
            ['tache_id' => $tache->id, 'affectation_projet_id' => $affectation->id],
            ['reference' => 'TA-UA-' . $uid]
        );

        $rt1 = RealisationTache::firstWhere(['tache_id' => $tache->id, 'realisation_projet_id' => $rp1->id])
            ?? RealisationTache::create([
                'tache_id' => $tache->id,
                'realisation_projet_id' => $rp1->id,
                'tache_affectation_id' => $tacheAffectation->id,
                'etat_realisation_tache_id' => $etatRt->id,
                'reference' => 'RT1-UA-' . $uid,
            ]);
        $rt2 = RealisationTache::firstWhere(['tache_id' => $tache->id, 'realisation_projet_id' => $rp2->id])
            ?? RealisationTache::create([
                'tache_id' => $tache->id,
                'realisation_projet_id' => $rp2->id,
                'tache_affectation_id' => $tacheAffectation->id,
                'etat_realisation_tache_id' => $etatRt->id,
                'reference' => 'RT2-UA-' . $uid,
            ]);

        $module = Module::create([
            'code' => 'M-UA-' . $uid,
            'nom' => 'Module UA ' . $uid,
            'masse_horaire' => 40,
            'filiere_id' => $filiere->id,
            'isHaveUa' => true,
            'reference' => 'MOD-UA-' . $uid,
        ]);
        $competence = Competence::create([
            'code' => 'C-UA-' . $uid,
            'mini_code' => 'C' . substr($uid, 0, 2),
            'nom' => 'Competence UA ' . $uid,
            'module_id' => $module->id,
            'reference' => 'CMP-UA-' . $uid,
        ]);
        $microCompetence = MicroCompetence::create([
            'ordre' => 1,
            'code' => 'MC-UA-' . $uid,
            'titre' => 'Micro UA ' . $uid,
            'sous_titre' => 'Sous-titre UA ' . $uid,
            'competence_id' => $competence->id,
            'reference' => 'MC-UA-' . $uid,
        ]);
        $ua = UniteApprentissage::create([
            'ordre' => 1,
            'code' => 'UA-' . $uid,
            'nom' => 'UA Test ' . $uid,
            'micro_competence_id' => $microCompetence->id,
            'reference' => 'UA-REF-' . $uid,
        ]);
        $etatMod = EtatRealisationModule::first() ?? EtatRealisationModule::create([
            'ordre' => 1,
            'code' => 'TODO_M_' . $uid,
            'nom' => 'À faire',
            'sys_color_id' => $sysColor->id,
            'reference' => 'ERM-' . $uid,
        ]);
        $etatComp = EtatRealisationCompetence::first() ?? EtatRealisationCompetence::create([
            'ordre' => 1,
            'code' => 'TODO_C_' . $uid,
            'nom' => 'À faire',
            'sys_color_id' => $sysColor->id,
            'reference' => 'ERC-' . $uid,
        ]);
        $etatMc = EtatRealisationMicroCompetence::first() ?? EtatRealisationMicroCompetence::create([
            'ordre' => 1,
            'code' => 'TODO_MC_' . $uid,
            'nom' => 'À faire',
            'sys_color_id' => $sysColor->id,
            'is_editable_only_by_formateur' => false,
            'reference' => 'ERMC-' . $uid,
        ]);
        $etatUa = EtatRealisationUa::first() ?? EtatRealisationUa::create([
            'ordre' => 1,
            'code' => 'TODO_UA_' . $uid,
            'nom' => 'À faire',
            'sys_color_id' => $sysColor->id,
            'is_editable_only_by_formateur' => false,
            'reference' => 'ERUA-' . $uid,
        ]);
        $realMod = RealisationModule::create([
            'module_id' => $module->id,
            'apprenant_id' => $apprenant1->id,
            'etat_realisation_module_id' => $etatMod->id,
            'reference' => 'RMOD-' . $uid,
        ]);
        $realComp = RealisationCompetence::create([
            'competence_id' => $competence->id,
            'realisation_module_id' => $realMod->id,
            'apprenant_id' => $apprenant1->id,
            'etat_realisation_competence_id' => $etatComp->id,
            'reference' => 'RCMP-' . $uid,
        ]);
        $realMc = RealisationMicroCompetence::create([
            'micro_competence_id' => $microCompetence->id,
            'realisation_competence_id' => $realComp->id,
            'apprenant_id' => $apprenant1->id,
            'etat_realisation_micro_competence_id' => $etatMc->id,
            'reference' => 'RMCP-' . $uid,
        ]);
        $realisationUa = RealisationUa::create([
            'unite_apprentissage_id' => $ua->id,
            'realisation_micro_competence_id' => $realMc->id,
            'etat_realisation_ua_id' => $etatUa->id,
            'reference' => 'RUA-' . $uid,
        ]);

        $uap1 = RealisationUaProjet::create([
            'realisation_tache_id' => $rt1->id,
            'realisation_ua_id' => $realisationUa->id,
            'note' => 14,
            'bareme' => 20,
            'reference' => 'UAP1-' . $uid,
        ]);
        $uap2 = RealisationUaProjet::create([
            'realisation_tache_id' => $rt2->id,
            'realisation_ua_id' => $realisationUa->id,
            'note' => 9,
            'bareme' => 20,
            'reference' => 'UAP2-' . $uid,
        ]);

        $uapt1 = RealisationUaPrototype::create([
            'realisation_tache_id' => $rt1->id,
            'realisation_ua_id' => $realisationUa->id,
            'note' => 15,
            'bareme' => 20,
            'reference' => 'UAPT1-' . $uid,
        ]);
        $uapt2 = RealisationUaPrototype::create([
            'realisation_tache_id' => $rt2->id,
            'realisation_ua_id' => $realisationUa->id,
            'note' => 8,
            'bareme' => 20,
            'reference' => 'UAPT2-' . $uid,
        ]);

        // 1. HTML modale Édition RealisationTache contient les onglets et modales sœurs UA
        $rtHtml = $this->actingAs($formUser)
            ->get(route('realisationTaches.index'))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('realisationTache.realisationUaProjets', $rtHtml);
        $this->assertStringContainsString('realisationTache.realisationUaPrototypes', $rtHtml);
        $this->assertStringContainsString('realisationtache-realisationUaProjets-form-modal', $rtHtml);
        $this->assertStringContainsString('realisationtache-realisationUaPrototypes-form-modal', $rtHtml);

        // 2. HTML modale Édition RealisationProjet contient les onglets et modales sœurs UA
        $rpHtml = $this->actingAs($formUser)
            ->get(route('realisationProjets.index'))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('realisationProjet.realisationUaProjets', $rpHtml);
        $this->assertStringContainsString('realisationProjet.realisationUaPrototypes', $rpHtml);
        $this->assertStringContainsString('RealisationTache.realisation_projet_id', $rpHtml);
        $this->assertStringContainsString('realisationprojet-realisationUaProjets-form-modal', $rpHtml);
        $this->assertStringContainsString('realisationprojet-realisationUaPrototypes-form-modal', $rpHtml);

        // 3. Filtrage JSON par RealisationTache.realisation_projet_id pour les deux entités UA
        $uapJson = $this->actingAs($formUser)
            ->getJson(route('realisationUaProjets.index', ['filters' => ['RealisationTache.realisation_projet_id' => $rp1->id]]))
            ->assertOk()
            ->json('data');
        $uapIds = collect($uapJson)->pluck('id')->all();
        $this->assertContains($uap1->id, $uapIds);
        $this->assertNotContains($uap2->id, $uapIds);

        $uaptJson = $this->actingAs($formUser)
            ->getJson(route('realisationUaPrototypes.index', ['filters' => ['RealisationTache.realisation_projet_id' => $rp1->id]]))
            ->assertOk()
            ->json('data');
        $uaptIds = collect($uaptJson)->pluck('id')->all();
        $this->assertContains($uapt1->id, $uaptIds);
        $this->assertNotContains($uapt2->id, $uaptIds);

        // 4. Compteurs UA exposés dans RealisationTacheService et RealisationProjetService
        $rtService = app(RealisationTacheService::class);
        $rtSerialized = $rtService->serializeItem($rtService->edit($rt1->id));
        $this->assertSame(1, $rtSerialized['realisation_ua_projets_count']);
        $this->assertSame(1, $rtSerialized['realisation_ua_prototypes_count']);

        $rpService = app(RealisationProjetService::class);
        $rpPage = $rpService->paginateStateless(['filters' => ['apprenant_id' => $apprenant1->id]]);
        $rpRow = $rpPage->getCollection()->firstWhere('id', $rp1->id);
        $this->assertNotNull($rpRow);
        $rpSerialized = $rpService->serializeItem($rpRow);
        $this->assertSame(1, $rpSerialized['realisation_ua_projets_count']);
        $this->assertSame(1, $rpSerialized['realisation_ua_prototypes_count']);
    }
}
