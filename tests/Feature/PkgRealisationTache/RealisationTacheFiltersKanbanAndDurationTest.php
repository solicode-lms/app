<?php

namespace Tests\Feature\PkgRealisationTache;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Modules\Core\Services\ActiveRoleService;
use Modules\PkgApprenants\Models\Apprenant;
use Modules\PkgApprenants\Models\Groupe;
use Modules\PkgAutorisation\Models\Permission;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgCreationProjet\Models\Projet;
use Modules\PkgCreationTache\Models\Tache;
use Modules\PkgCreationTache\Services\TacheService;
use Modules\PkgFormation\Models\AnneeFormation;
use Modules\PkgFormation\Models\Filiere;
use Modules\PkgFormation\Models\Formateur;
use Modules\PkgRealisationProjets\Models\AffectationProjet;
use Modules\PkgRealisationProjets\Models\RealisationProjet;
use Modules\PkgRealisationTache\Models\EtatRealisationTache;
use Modules\PkgRealisationTache\Models\HistoriqueRealisationTache;
use Modules\PkgRealisationTache\Models\RealisationTache;
use Modules\PkgRealisationTache\Models\WorkflowTache;
use Modules\PkgRealisationTache\Services\RealisationTacheService;
use Tests\TestCase;

class RealisationTacheFiltersKanbanAndDurationTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        app(ActiveRoleService::class)->clearCache();
    }

    private function createContextFixture(): array
    {
        $uid = Str::upper(Str::random(5));

        $formRole = Role::firstOrCreate(['name' => Role::FORMATEUR_ROLE, 'guard_name' => 'web'], ['reference' => Role::FORMATEUR_ROLE]);
        $appRole = Role::firstOrCreate(['name' => Role::APPRENANT_ROLE, 'guard_name' => 'web'], ['reference' => Role::APPRENANT_ROLE]);

        $perm = Permission::firstOrCreate(['name' => 'index-realisationTache', 'guard_name' => 'web']);
        $formRole->givePermissionTo($perm);

        $formUser = User::create([
            'name' => 'Form ' . $uid,
            'email' => 'form-rt-' . strtolower($uid) . '@example.test',
            'password' => Hash::make('password'),
            'reference' => 'USR-FRT-' . $uid,
            'must_change_password' => false,
        ]);
        $formUser->assignRole($formRole);
        Auth::login($formUser);

        $appUser = User::create([
            'name' => 'App ' . $uid,
            'email' => 'app-rt-' . strtolower($uid) . '@example.test',
            'password' => Hash::make('password'),
            'reference' => 'USR-ART-' . $uid,
            'must_change_password' => false,
        ]);
        $appUser->assignRole($appRole);

        $annee = AnneeFormation::first() ?? AnneeFormation::create([
            'titre' => '2026-2027-' . $uid,
            'date_debut' => '2026-09-01',
            'date_fin' => '2027-07-01',
            'reference' => 'ANN-RT-' . $uid,
        ]);
        $filiere = Filiere::first() ?? Filiere::create([
            'code' => 'FL-' . $uid,
            'nom' => 'Filière ' . $uid,
            'reference' => 'FL-RT-' . $uid,
        ]);

        $formateur = Formateur::create([
            'matricule' => 'MAT-FRT-' . $uid,
            'nom' => 'Form',
            'prenom' => $uid,
            'email' => $formUser->email,
            'user_id' => $formUser->id,
            'reference' => 'FRM-RT-' . $uid,
        ]);

        $groupe = Groupe::create([
            'code' => 'GRP-' . $uid,
            'nom' => 'Groupe ' . $uid,
            'filiere_id' => $filiere->id,
            'annee_formation_id' => $annee->id,
            'reference' => 'GRP-RT-' . $uid,
        ]);
        $formateur->groupes()->sync([$groupe->id]);

        $apprenant = Apprenant::create([
            'nom' => 'App',
            'prenom' => $uid,
            'nom_arab' => 'طالب',
            'prenom_arab' => $uid,
            'tele_num' => '0600000000',
            'sexe' => 'M',
            'matricule' => 'MAT-ART-' . $uid,
            'reference' => 'APP-RT-' . $uid,
            'actif' => true,
            'user_id' => $appUser->id,
        ]);
        $apprenant->groupes()->sync([$groupe->id]);

        $projet = Projet::create([
            'ordre' => 1,
            'filiere_id' => $filiere->id,
            'formateur_id' => $formateur->id,
            'groupe_id' => $groupe->id,
            'titre' => 'Projet ' . $uid,
            'travail_a_faire' => '<p>Travail</p>',
            'critere_de_travail' => '<p>Critère</p>',
            'reference' => 'PRJ-RT-' . $uid,
        ]);

        // Créer les tâches dans le désordre d'ID par rapport à `ordre`
        $tacheOrdre3 = Tache::create([
            'ordre' => 3,
            'titre' => 'Tâche Ordre 3 ' . $uid,
            'projet_id' => $projet->id,
            'reference' => 'TCH-3-' . $uid,
        ]);
        $tacheOrdre1 = Tache::create([
            'ordre' => 1,
            'titre' => 'Tâche Ordre 1 ' . $uid,
            'projet_id' => $projet->id,
            'reference' => 'TCH-1-' . $uid,
        ]);

        $affectation = AffectationProjet::create([
            'projet_id' => $projet->id,
            'groupe_id' => $groupe->id,
            'annee_formation_id' => $annee->id,
            'date_debut' => now()->toDateString(),
            'date_fin' => now()->addDays(7)->toDateString(),
            'seuil_live_coding' => 50,
            'reference' => 'AFF-RT-' . $uid,
        ]);

        $rp = RealisationProjet::firstWhere([
            'affectation_projet_id' => $affectation->id,
            'apprenant_id' => $apprenant->id,
        ]) ?? RealisationProjet::create([
            'affectation_projet_id' => $affectation->id,
            'apprenant_id' => $apprenant->id,
            'reference' => 'RP-RT-' . $uid,
        ]);

        $wfTodo = WorkflowTache::firstOrCreate(['code' => 'TODO'], ['titre' => 'À faire', 'reference' => 'WF-TODO']);
        $wfInProgress = WorkflowTache::firstOrCreate(['code' => 'IN_PROGRESS'], ['titre' => 'En cours', 'reference' => 'WF-IN_PROGRESS']);
        $wfPaused = WorkflowTache::firstOrCreate(['code' => 'PAUSED'], ['titre' => 'En pause', 'reference' => 'WF-PAUSED']);
        $wfToApprove = WorkflowTache::firstOrCreate(['code' => 'TO_APPROVE'], ['titre' => 'À valider', 'reference' => 'WF-TO_APPROVE']);

        $etatTodo = EtatRealisationTache::firstOrCreate(
            ['workflow_tache_id' => $wfTodo->id, 'formateur_id' => $formateur->id],
            ['nom' => 'À faire', 'is_editable_only_by_formateur' => false, 'reference' => 'ET-TODO-' . $formateur->id]
        );
        $etatInProgress = EtatRealisationTache::firstOrCreate(
            ['workflow_tache_id' => $wfInProgress->id, 'formateur_id' => $formateur->id],
            ['nom' => 'En cours', 'is_editable_only_by_formateur' => false, 'reference' => 'ET-INP-' . $formateur->id]
        );
        $etatPaused = EtatRealisationTache::firstOrCreate(
            ['workflow_tache_id' => $wfPaused->id, 'formateur_id' => $formateur->id],
            ['nom' => 'En pause', 'is_editable_only_by_formateur' => false, 'reference' => 'ET-PAU-' . $formateur->id]
        );
        $etatToApprove = EtatRealisationTache::firstOrCreate(
            ['workflow_tache_id' => $wfToApprove->id, 'formateur_id' => $formateur->id],
            ['nom' => 'À valider', 'is_editable_only_by_formateur' => false, 'reference' => 'ET-TOA-' . $formateur->id]
        );

        $rt = RealisationTache::firstWhere([
            'tache_id' => $tacheOrdre1->id,
            'realisation_projet_id' => $rp->id,
        ]) ?? RealisationTache::create([
            'tache_id' => $tacheOrdre1->id,
            'realisation_projet_id' => $rp->id,
            'etat_realisation_tache_id' => $etatTodo->id,
            'reference' => 'RT-RT-' . $uid,
        ]);

        return compact(
            'formUser',
            'appUser',
            'formateur',
            'apprenant',
            'projet',
            'tacheOrdre1',
            'tacheOrdre3',
            'affectation',
            'rp',
            'etatTodo',
            'etatInProgress',
            'etatPaused',
            'etatToApprove',
            'rt'
        );
    }

    public function test_url_filters_realisation_projet_preselects_select_and_exposes_label_in_ui_context(): void
    {
        $fx = $this->createContextFixture();

        $res = $this->actingAs($fx['formUser'])
            ->get('/admin/PkgRealisationTache/realisationTaches?filters[realisation_projet_id]=' . $fx['rp']->id);

        $res->assertOk();
        $res->assertSee('data-gapp-filter="realisation_projet_id"', false);

        $html = $res->getContent();
        $this->assertMatchesRegularExpression('/<option\s+value="' . $fx['rp']->id . '"\s+selected\s*>/', $html);
        $this->assertMatchesRegularExpression('/"initialFilters":\{[^}]*"realisation_projet_id":"' . $fx['rp']->id . '"/', $html);
        $this->assertMatchesRegularExpression('/"initialFilterLabels":\{[^}]*"realisation_projet_id":"[^"]+"/', $html);
    }

    public function test_tache_filter_and_getters_are_sorted_by_ordre(): void
    {
        $fx = $this->createContextFixture();

        $tacheService = app(TacheService::class);
        $byFormateur = $tacheService->getTacheByFormateurId((int) $fx['formateur']->id);
        $ids = $byFormateur->pluck('id')->values()->all();

        $pos1 = array_search($fx['tacheOrdre1']->id, $ids, true);
        $pos3 = array_search($fx['tacheOrdre3']->id, $ids, true);
        $this->assertNotFalse($pos1);
        $this->assertNotFalse($pos3);
        $this->assertLessThan($pos3, $pos1);

        $this->actingAs($fx['formUser']);
        $rtService = app(RealisationTacheService::class);
        $filters = $rtService->getFieldsFilterable();
        $tacheFilter = collect($filters)->firstWhere('field', 'tache_id');

        $this->assertNotNull($tacheFilter);
        $optIds = collect($tacheFilter['options'])->pluck('id')->values()->all();
        $optPos1 = array_search($fx['tacheOrdre1']->id, $optIds, true);
        $optPos3 = array_search($fx['tacheOrdre3']->id, $optIds, true);
        $this->assertNotFalse($optPos1);
        $this->assertNotFalse($optPos3);
        $this->assertLessThan($optPos3, $optPos1);
    }

    public function test_kanban_requires_tache_or_apprenant_for_trainer_and_rejects_project_only(): void
    {
        $fx = $this->createContextFixture();

        // Avec uniquement un projet -> rabattu vers table
        $onlyProject = $this->actingAs($fx['formUser'])
            ->get('/admin/PkgRealisationTache/realisationTaches?view_type=kanban&filters[RealisationProjet.Affectation_projet_id]=' . $fx['affectation']->id);
        $onlyProject->assertOk();
        $onlyProject->assertDontSee('"viewType":"kanban"', false);

        // Avec une tâche -> kanban accepté
        $withTache = $this->actingAs($fx['formUser'])
            ->get('/admin/PkgRealisationTache/realisationTaches?view_type=kanban&filters[tache_id]=' . $fx['tacheOrdre1']->id);
        $withTache->assertOk();
        $withTache->assertSee('"viewType":"kanban"', false);

        // Avec un apprenant -> kanban accepté
        $withApprenant = $this->actingAs($fx['formUser'])
            ->get('/admin/PkgRealisationTache/realisationTaches?view_type=kanban&filters[RealisationProjet.Apprenant_id]=' . $fx['apprenant']->id);
        $withApprenant->assertOk();
        $withApprenant->assertSee('"viewType":"kanban"', false);
    }

    public function test_serialize_item_computes_work_duration_from_in_progress_history(): void
    {
        $fx = $this->createContextFixture();
        $rt = $fx['rt'];
        $rt->update(['etat_realisation_tache_id' => $fx['etatToApprove']->id]);

        HistoriqueRealisationTache::where('realisation_tache_id', $rt->id)->delete();

        // Session 1 : 45 min
        HistoriqueRealisationTache::create([
            'realisation_tache_id' => $rt->id,
            'dateModification' => now()->subMinutes(150),
            'changement' => 'État : En cours',
            'user_id' => $fx['appUser']->id,
        ]);
        HistoriqueRealisationTache::create([
            'realisation_tache_id' => $rt->id,
            'dateModification' => now()->subMinutes(105),
            'changement' => 'État : En pause',
            'user_id' => $fx['appUser']->id,
        ]);

        // Session 2 : 60 min (total = 105 min = 1h 45min)
        HistoriqueRealisationTache::create([
            'realisation_tache_id' => $rt->id,
            'dateModification' => now()->subMinutes(90),
            'changement' => '[Action rapide Widget] Passage à En cours depuis Besoin d\'aide & Blocages.',
            'user_id' => $fx['appUser']->id,
        ]);
        HistoriqueRealisationTache::create([
            'realisation_tache_id' => $rt->id,
            'dateModification' => now()->subMinutes(30),
            'changement' => 'État : À valider',
            'user_id' => $fx['appUser']->id,
        ]);

        $serialized = app(RealisationTacheService::class)->serializeItem($rt->fresh([
            'tache',
            'etatRealisationTache.workflowTache',
            'historiqueRealisationTaches',
            'realisationProjet.affectationProjet.projet',
        ]));

        $this->assertSame(105, $serialized['temps_passe_minutes']);
        $this->assertSame('1h 45min', $serialized['temps_passe_humain']);
        $this->assertSame(2, $serialized['temps_passe_sessions']);
        $this->assertFalse($serialized['temps_passe_en_cours']);
    }
}
