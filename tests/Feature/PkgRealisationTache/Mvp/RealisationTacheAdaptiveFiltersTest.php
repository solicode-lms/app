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
use Modules\PkgAutorisation\Models\Permission;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgCreationProjet\Models\Projet;
use Modules\PkgCreationTache\Models\Tache;
use Modules\PkgFormation\Models\AnneeFormation;
use Modules\PkgFormation\Models\Filiere;
use Modules\PkgFormation\Models\Formateur;
use Modules\PkgRealisationProjets\Models\AffectationProjet;
use Modules\PkgRealisationProjets\Models\RealisationProjet;
use Modules\PkgRealisationTache\App\Enums\WorkflowTacheEnum;
use Modules\PkgRealisationTache\Models\EtatRealisationTache;
use Modules\PkgRealisationTache\Models\WorkflowTache;
use Modules\PkgRealisationTache\Services\RealisationTacheService;
use Tests\TestCase;

class RealisationTacheAdaptiveFiltersTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        app(ActiveRoleService::class)->clearCache();
    }

    /**
     * Crée un contexte complet : Admin, 2 Formateurs, 1 Apprenant, 2 Projets/Affectations et leurs états dédiés.
     *
     * @return array<string, mixed>
     */
    private function createAdaptiveFiltersFixture(): array
    {
        $uid = Str::upper(Str::random(5));

        $rootRole = Role::firstOrCreate(['name' => 'root', 'guard_name' => 'web'], ['reference' => 'root']);
        $formRole = Role::firstOrCreate(['name' => Role::FORMATEUR_ROLE, 'guard_name' => 'web'], ['reference' => Role::FORMATEUR_ROLE]);
        $appRole = Role::firstOrCreate(['name' => Role::APPRENANT_ROLE, 'guard_name' => 'web'], ['reference' => Role::APPRENANT_ROLE]);

        $permIndex = Permission::firstOrCreate(['name' => 'index-realisationTache', 'guard_name' => 'web']);
        $rootRole->givePermissionTo($permIndex);
        $formRole->givePermissionTo($permIndex);
        $appRole->givePermissionTo($permIndex);

        $adminUser = User::create([
            'name' => 'Admin Filter ' . $uid,
            'email' => 'admin-flt-' . strtolower($uid) . '@example.test',
            'password' => Hash::make('password'),
            'reference' => 'USR-ADF-' . $uid,
            'must_change_password' => false,
        ]);
        $adminUser->assignRole($rootRole);

        $form1User = User::create([
            'name' => 'Form1 Filter ' . $uid,
            'email' => 'form1-flt-' . strtolower($uid) . '@example.test',
            'password' => Hash::make('password'),
            'reference' => 'USR-F1F-' . $uid,
            'must_change_password' => false,
        ]);
        $form1User->assignRole($formRole);

        $form2User = User::create([
            'name' => 'Form2 Filter ' . $uid,
            'email' => 'form2-flt-' . strtolower($uid) . '@example.test',
            'password' => Hash::make('password'),
            'reference' => 'USR-F2F-' . $uid,
            'must_change_password' => false,
        ]);
        $form2User->assignRole($formRole);

        $appUser = User::create([
            'name' => 'App Filter ' . $uid,
            'email' => 'app-flt-' . strtolower($uid) . '@example.test',
            'password' => Hash::make('password'),
            'reference' => 'USR-APF-' . $uid,
            'must_change_password' => false,
        ]);
        $appUser->assignRole($appRole);

        Auth::login($adminUser);

        $annee = AnneeFormation::first() ?? AnneeFormation::create([
            'titre' => '2026-2027-' . $uid,
            'date_debut' => '2026-09-01',
            'date_fin' => '2027-07-01',
            'reference' => 'ANN-AF-' . $uid,
        ]);
        $filiere = Filiere::first() ?? Filiere::create([
            'code' => 'FLAF-' . $uid,
            'nom' => 'Filière AF ' . $uid,
            'reference' => 'FL-AF-' . $uid,
        ]);
        $sysColor = SysColor::first() ?? SysColor::create([
            'name' => 'color-af-' . $uid,
            'hex' => '#3b82f6',
            'reference' => 'CLR-AF-' . $uid,
        ]);

        $formateur1 = Formateur::create([
            'matricule' => 'MAT-F1F-' . $uid,
            'nom' => 'FormateurUn',
            'prenom' => $uid,
            'email' => $form1User->email,
            'user_id' => $form1User->id,
            'reference' => 'FRM-F1F-' . $uid,
        ]);
        $formateur2 = Formateur::create([
            'matricule' => 'MAT-F2F-' . $uid,
            'nom' => 'FormateurDeux',
            'prenom' => $uid,
            'email' => $form2User->email,
            'user_id' => $form2User->id,
            'reference' => 'FRM-F2F-' . $uid,
        ]);

        $groupe = Groupe::create([
            'code' => 'GRPAF-' . $uid,
            'nom' => 'Groupe AF ' . $uid,
            'filiere_id' => $filiere->id,
            'annee_formation_id' => $annee->id,
            'reference' => 'GRP-AF-' . $uid,
        ]);
        $formateur1->groupes()->sync([$groupe->id]);
        $formateur2->groupes()->sync([$groupe->id]);

        $apprenant = Apprenant::create([
            'nom' => 'AppAF',
            'prenom' => $uid,
            'nom_arab' => 'طالب',
            'prenom_arab' => $uid,
            'tele_num' => '0600000002',
            'sexe' => 'M',
            'matricule' => 'MAT-APF-' . $uid,
            'reference' => 'APP-AF-' . $uid,
            'actif' => true,
            'user_id' => $appUser->id,
        ]);
        $apprenant->groupes()->sync([$groupe->id]);

        $wfTodo = WorkflowTache::firstOrCreate(
            ['code' => WorkflowTacheEnum::TODO->value],
            ['titre' => 'À faire', 'sys_color_id' => $sysColor->id, 'reference' => 'WF-TODO']
        );

        $etatF1 = EtatRealisationTache::firstOrCreate(
            ['workflow_tache_id' => $wfTodo->id, 'formateur_id' => $formateur1->id],
            ['nom' => 'À faire F1 ' . $uid, 'sys_color_id' => $sysColor->id, 'is_editable_only_by_formateur' => false, 'reference' => 'ET-F1F-' . $uid]
        );
        $etatF2 = EtatRealisationTache::firstOrCreate(
            ['workflow_tache_id' => $wfTodo->id, 'formateur_id' => $formateur2->id],
            ['nom' => 'À faire F2 ' . $uid, 'sys_color_id' => $sysColor->id, 'is_editable_only_by_formateur' => false, 'reference' => 'ET-F2F-' . $uid]
        );

        $projet1 = Projet::create([
            'ordre' => 1,
            'filiere_id' => $filiere->id,
            'formateur_id' => $formateur1->id,
            'groupe_id' => $groupe->id,
            'titre' => 'Projet AF1 ' . $uid,
            'travail_a_faire' => '<p>T1</p>',
            'critere_de_travail' => '<p>C1</p>',
            'reference' => 'PRJ-AF1-' . $uid,
        ]);
        $projet2 = Projet::create([
            'ordre' => 2,
            'filiere_id' => $filiere->id,
            'formateur_id' => $formateur2->id,
            'groupe_id' => $groupe->id,
            'titre' => 'Projet AF2 ' . $uid,
            'travail_a_faire' => '<p>T2</p>',
            'critere_de_travail' => '<p>C2</p>',
            'reference' => 'PRJ-AF2-' . $uid,
        ]);

        Tache::create([
            'ordre' => 1,
            'titre' => 'Tâche AF1 ' . $uid,
            'projet_id' => $projet1->id,
            'is_live_coding_task' => false,
            'reference' => 'TCH-AF1-' . $uid,
        ]);
        Tache::create([
            'ordre' => 1,
            'titre' => 'Tâche AF2 ' . $uid,
            'projet_id' => $projet2->id,
            'is_live_coding_task' => false,
            'reference' => 'TCH-AF2-' . $uid,
        ]);

        // Projet 1 actif en cours (séance courante), Projet 2 terminé dans le passé
        $aff1Active = AffectationProjet::create([
            'projet_id' => $projet1->id,
            'groupe_id' => $groupe->id,
            'annee_formation_id' => $annee->id,
            'date_debut' => now()->subDays(2)->toDateString(),
            'date_fin' => now()->addDays(5)->toDateString(),
            'seuil_live_coding' => 50,
            'reference' => 'AFF-AF1-' . $uid,
        ]);
        $aff2Past = AffectationProjet::create([
            'projet_id' => $projet2->id,
            'groupe_id' => $groupe->id,
            'annee_formation_id' => $annee->id,
            'date_debut' => now()->subDays(20)->toDateString(),
            'date_fin' => now()->subDays(10)->toDateString(),
            'seuil_live_coding' => 50,
            'reference' => 'AFF-AF2-' . $uid,
        ]);

        RealisationProjet::firstOrCreate(
            ['affectation_projet_id' => $aff1Active->id, 'apprenant_id' => $apprenant->id],
            ['reference' => 'RP-AF1-' . $uid]
        );
        RealisationProjet::firstOrCreate(
            ['affectation_projet_id' => $aff2Past->id, 'apprenant_id' => $apprenant->id],
            ['reference' => 'RP-AF2-' . $uid]
        );

        return compact(
            'adminUser',
            'form1User',
            'form2User',
            'appUser',
            'formateur1',
            'formateur2',
            'etatF1',
            'etatF2',
            'aff1Active',
            'aff2Past'
        );
    }

    public function test_removed_filters_are_absent_and_admin_sees_school_workflow_without_project_then_project_trainer_etats(): void
    {
        $fx = $this->createAdaptiveFiltersFixture();
        $service = app(RealisationTacheService::class);

        // 1. Admin sans projet sélectionné -> formateur inconnu => Workflow école visible, état formateur masqué & vide
        $this->actingAs($fx['adminUser']);
        $service->setActiveFilters([]);
        $filtersWithoutProject = collect($service->getFieldsFilterable())->keyBy('field');

        $this->assertFalse($filtersWithoutProject->has('situation_pedagogique'));
        $this->assertFalse($filtersWithoutProject->has('realisation_projet_id'));
        $this->assertFalse($filtersWithoutProject->has('is_rattrapage'));

        $this->assertTrue((bool) ($filtersWithoutProject['etat_realisation_tache_id']['hidden'] ?? false));
        $this->assertEmpty($filtersWithoutProject['etat_realisation_tache_id']['options'] ?? []);
        $this->assertFalse((bool) ($filtersWithoutProject['etatRealisationTache.WorkflowTache.Code']['hidden'] ?? true));
        $this->assertNotEmpty($filtersWithoutProject['etatRealisationTache.WorkflowTache.Code']['options'] ?? []);

        // 2. Admin avec Projet 2 sélectionné -> état du formateur 2 uniquement visible, Workflow école masqué
        $service->setActiveFilters(['RealisationProjet.Affectation_projet_id' => (string) $fx['aff2Past']->id]);
        $filtersWithProject2 = collect($service->getFieldsFilterable())->keyBy('field');

        $this->assertFalse((bool) ($filtersWithProject2['etat_realisation_tache_id']['hidden'] ?? true));
        $this->assertTrue((bool) ($filtersWithProject2['etatRealisationTache.WorkflowTache.Code']['hidden'] ?? false));

        $etatOptIds = collect($filtersWithProject2['etat_realisation_tache_id']['options'] ?? [])->pluck('id')->all();
        $this->assertContains($fx['etatF2']->id, $etatOptIds);
        $this->assertNotContains($fx['etatF1']->id, $etatOptIds);

        // Vérifier le rendu HTML index : pas de filtre situation_pedagogique / is_rattrapage / realisation_projet_id
        $res = $this->actingAs($fx['adminUser'])->get('/admin/PkgRealisationTache/realisationTaches');
        $res->assertOk();
        $res->assertDontSee('data-gapp-filter="situation_pedagogique"', false);
        $res->assertDontSee('data-gapp-filter="is_rattrapage"', false);
        $res->assertDontSee('data-gapp-filter="realisation_projet_id"', false);
        $res->assertDontSee('id="situation-pedagogique-container"', false);
        $res->assertSee('initRealisationTacheStateFilterSync', false);
    }

    public function test_trainer_and_learner_deduce_formateur_from_active_session_or_selected_project(): void
    {
        $fx = $this->createAdaptiveFiltersFixture();
        $service = app(RealisationTacheService::class);

        // 1. Formateur 1 connecté sans projet sélectionné -> déduit formateur 1
        $this->actingAs($fx['form1User']);
        $service->setActiveFilters([]);
        $formFilters = collect($service->getFieldsFilterable())->keyBy('field');

        $this->assertFalse((bool) ($formFilters['etat_realisation_tache_id']['hidden'] ?? true));
        $this->assertTrue((bool) ($formFilters['etatRealisationTache.WorkflowTache.Code']['hidden'] ?? false));
        $formOptIds = collect($formFilters['etat_realisation_tache_id']['options'] ?? [])->pluck('id')->all();
        $this->assertContains($fx['etatF1']->id, $formOptIds);
        $this->assertNotContains($fx['etatF2']->id, $formOptIds);

        // 2. Apprenant sans projet sélectionné -> déduit formateur 1 depuis l'affectation active en cours
        $this->actingAs($fx['appUser']);
        $service->setActiveFilters([]);
        $appFilters = collect($service->getFieldsFilterable())->keyBy('field');

        $this->assertFalse((bool) ($appFilters['etat_realisation_tache_id']['hidden'] ?? true));
        $this->assertTrue((bool) ($appFilters['etatRealisationTache.WorkflowTache.Code']['hidden'] ?? false));
        $appOptIds = collect($appFilters['etat_realisation_tache_id']['options'] ?? [])->pluck('id')->all();
        $this->assertContains($fx['etatF1']->id, $appOptIds);
        $this->assertNotContains($fx['etatF2']->id, $appOptIds);

        // 3. Apprenant sélectionne le Projet 2 (formateur 2) -> bascule sur les états du formateur 2
        $service->setActiveFilters(['RealisationProjet.Affectation_projet_id' => (string) $fx['aff2Past']->id]);
        $appProject2Filters = collect($service->getFieldsFilterable())->keyBy('field');

        $this->assertFalse((bool) ($appProject2Filters['etat_realisation_tache_id']['hidden'] ?? true));
        $appP2OptIds = collect($appProject2Filters['etat_realisation_tache_id']['options'] ?? [])->pluck('id')->all();
        $this->assertContains($fx['etatF2']->id, $appP2OptIds);
        $this->assertNotContains($fx['etatF1']->id, $appP2OptIds);
    }
}
