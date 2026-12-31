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
use Modules\PkgRealisationTache\Models\RealisationTache;
use Modules\PkgRealisationTache\Models\WorkflowTache;
use Modules\PkgRealisationTache\Services\RealisationTacheService;
use Tests\TestCase;

class RealisationTacheBulkEditEtatsFormateurTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        app(ActiveRoleService::class)->clearCache();
    }

    /**
     * Crée deux formateurs distincts ayant chacun un projet, une tâche, ses propres états et une réalisation.
     *
     * @return array<string, mixed>
     */
    private function createTwoTrainersFixture(): array
    {
        $uid = Str::upper(Str::random(5));

        $adminRole = Role::firstOrCreate(
            ['name' => Role::ADMIN_FORMATEUR_ROLE, 'guard_name' => 'web'],
            ['reference' => Role::ADMIN_FORMATEUR_ROLE]
        );
        $formRole = Role::firstOrCreate(
            ['name' => Role::FORMATEUR_ROLE, 'guard_name' => 'web'],
            ['reference' => Role::FORMATEUR_ROLE]
        );
        $appRole = Role::firstOrCreate(
            ['name' => Role::APPRENANT_ROLE, 'guard_name' => 'web'],
            ['reference' => Role::APPRENANT_ROLE]
        );

        foreach (['index-realisationTache', 'edit-realisationTache', 'update-realisationTache'] as $permName) {
            $perm = Permission::firstOrCreate(['name' => $permName, 'guard_name' => 'web']);
            $adminRole->givePermissionTo($perm);
            $formRole->givePermissionTo($perm);
        }

        $formateur1User = User::create([
            'name' => 'Formateur A ' . $uid,
            'email' => 'form-a-' . strtolower($uid) . '@example.test',
            'password' => Hash::make('password'),
            'reference' => 'USR-FA-' . $uid,
            'must_change_password' => false,
        ]);
        $formateur1User->assignRole([$formRole, $adminRole]);
        Auth::login($formateur1User);

        $formateur2User = User::create([
            'name' => 'Formateur B ' . $uid,
            'email' => 'form-b-' . strtolower($uid) . '@example.test',
            'password' => Hash::make('password'),
            'reference' => 'USR-FB-' . $uid,
            'must_change_password' => false,
        ]);
        $formateur2User->assignRole($formRole);

        $appUser = User::create([
            'name' => 'Apprenant ' . $uid,
            'email' => 'app-bulk-' . strtolower($uid) . '@example.test',
            'password' => Hash::make('password'),
            'reference' => 'USR-AB-' . $uid,
            'must_change_password' => false,
        ]);
        $appUser->assignRole($appRole);

        $annee = AnneeFormation::first() ?? AnneeFormation::create([
            'titre' => '2026-2027-' . $uid,
            'date_debut' => '2026-09-01',
            'date_fin' => '2027-07-01',
            'reference' => 'ANN-BK-' . $uid,
        ]);
        $filiere = Filiere::first() ?? Filiere::create([
            'code' => 'FLB-' . $uid,
            'nom' => 'Filière Bulk ' . $uid,
            'reference' => 'FL-BK-' . $uid,
        ]);

        $formateur1 = Formateur::create([
            'matricule' => 'MAT-FA-' . $uid,
            'nom' => 'Alpha',
            'prenom' => $uid,
            'email' => $formateur1User->email,
            'user_id' => $formateur1User->id,
            'reference' => 'FRM-FA-' . $uid,
        ]);

        $formateur2 = Formateur::create([
            'matricule' => 'MAT-FB-' . $uid,
            'nom' => 'Beta',
            'prenom' => $uid,
            'email' => $formateur2User->email,
            'user_id' => $formateur2User->id,
            'reference' => 'FRM-FB-' . $uid,
        ]);

        $groupe = Groupe::create([
            'code' => 'GRPB-' . $uid,
            'nom' => 'Groupe Bulk ' . $uid,
            'filiere_id' => $filiere->id,
            'annee_formation_id' => $annee->id,
            'reference' => 'GRP-BK-' . $uid,
        ]);
        $formateur1->groupes()->sync([$groupe->id]);
        $formateur2->groupes()->sync([$groupe->id]);

        $apprenant = Apprenant::create([
            'nom' => 'App',
            'prenom' => $uid,
            'nom_arab' => 'طالب',
            'prenom_arab' => $uid,
            'tele_num' => '0600000001',
            'sexe' => 'M',
            'matricule' => 'MAT-AB-' . $uid,
            'reference' => 'APP-BK-' . $uid,
            'actif' => true,
            'user_id' => $appUser->id,
        ]);
        $apprenant->groupes()->sync([$groupe->id]);

        $sysColor = SysColor::first() ?? SysColor::create([
            'name' => 'color-' . $uid,
            'hex' => '#3b82f6',
            'reference' => 'CLR-' . $uid,
        ]);

        $wfTodo = WorkflowTache::firstOrCreate(
            ['code' => WorkflowTacheEnum::TODO->value],
            ['titre' => 'À faire', 'sys_color_id' => $sysColor->id, 'reference' => 'WF-TODO']
        );
        $wfApproved = WorkflowTache::firstOrCreate(
            ['code' => WorkflowTacheEnum::APPROVED->value],
            ['titre' => 'Validé', 'sys_color_id' => $sysColor->id, 'reference' => 'WF-APPROVED']
        );

        $etatTodoF1 = EtatRealisationTache::firstOrCreate(
            ['workflow_tache_id' => $wfTodo->id, 'formateur_id' => $formateur1->id],
            ['nom' => 'À faire F1 ' . $uid, 'sys_color_id' => $sysColor->id, 'is_editable_only_by_formateur' => false, 'reference' => 'ET-TD-F1-' . $uid]
        );
        $etatApprovedF1 = EtatRealisationTache::firstOrCreate(
            ['workflow_tache_id' => $wfApproved->id, 'formateur_id' => $formateur1->id],
            ['nom' => 'Validé F1 ' . $uid, 'sys_color_id' => $sysColor->id, 'is_editable_only_by_formateur' => true, 'reference' => 'ET-AP-F1-' . $uid]
        );

        $etatTodoF2 = EtatRealisationTache::firstOrCreate(
            ['workflow_tache_id' => $wfTodo->id, 'formateur_id' => $formateur2->id],
            ['nom' => 'À faire F2 ' . $uid, 'sys_color_id' => $sysColor->id, 'is_editable_only_by_formateur' => false, 'reference' => 'ET-TD-F2-' . $uid]
        );
        $etatApprovedF2 = EtatRealisationTache::firstOrCreate(
            ['workflow_tache_id' => $wfApproved->id, 'formateur_id' => $formateur2->id],
            ['nom' => 'Validé F2 ' . $uid, 'sys_color_id' => $sysColor->id, 'is_editable_only_by_formateur' => true, 'reference' => 'ET-AP-F2-' . $uid]
        );

        $projet1 = Projet::create([
            'ordre' => 1,
            'filiere_id' => $filiere->id,
            'formateur_id' => $formateur1->id,
            'groupe_id' => $groupe->id,
            'titre' => 'Projet F1 ' . $uid,
            'travail_a_faire' => '<p>Travail F1</p>',
            'critere_de_travail' => '<p>Critère F1</p>',
            'reference' => 'PRJ-F1-' . $uid,
        ]);
        $tache1 = Tache::create([
            'ordre' => 1,
            'titre' => 'Tâche F1 ' . $uid,
            'projet_id' => $projet1->id,
            'is_live_coding_task' => false,
            'reference' => 'TCH-F1-' . $uid,
        ]);
        $aff1 = AffectationProjet::create([
            'projet_id' => $projet1->id,
            'groupe_id' => $groupe->id,
            'annee_formation_id' => $annee->id,
            'date_debut' => now()->toDateString(),
            'date_fin' => now()->addDays(7)->toDateString(),
            'seuil_live_coding' => 50,
            'reference' => 'AFF-F1-' . $uid,
        ]);
        $rp1 = RealisationProjet::firstWhere([
            'affectation_projet_id' => $aff1->id,
            'apprenant_id' => $apprenant->id,
        ]) ?? RealisationProjet::create([
            'affectation_projet_id' => $aff1->id,
            'apprenant_id' => $apprenant->id,
            'reference' => 'RP-F1-' . $uid,
        ]);
        $rt1 = RealisationTache::firstWhere([
            'tache_id' => $tache1->id,
            'realisation_projet_id' => $rp1->id,
        ]) ?? RealisationTache::create([
            'tache_id' => $tache1->id,
            'realisation_projet_id' => $rp1->id,
            'etat_realisation_tache_id' => $etatTodoF1->id,
            'reference' => 'RT-F1-' . $uid,
        ]);

        $projet2 = Projet::create([
            'ordre' => 2,
            'filiere_id' => $filiere->id,
            'formateur_id' => $formateur2->id,
            'groupe_id' => $groupe->id,
            'titre' => 'Projet F2 ' . $uid,
            'travail_a_faire' => '<p>Travail F2</p>',
            'critere_de_travail' => '<p>Critère F2</p>',
            'reference' => 'PRJ-F2-' . $uid,
        ]);
        $tache2 = Tache::create([
            'ordre' => 1,
            'titre' => 'Tâche F2 ' . $uid,
            'projet_id' => $projet2->id,
            'is_live_coding_task' => false,
            'reference' => 'TCH-F2-' . $uid,
        ]);
        $aff2 = AffectationProjet::create([
            'projet_id' => $projet2->id,
            'groupe_id' => $groupe->id,
            'annee_formation_id' => $annee->id,
            'date_debut' => now()->toDateString(),
            'date_fin' => now()->addDays(7)->toDateString(),
            'seuil_live_coding' => 50,
            'reference' => 'AFF-F2-' . $uid,
        ]);
        $rp2 = RealisationProjet::firstWhere([
            'affectation_projet_id' => $aff2->id,
            'apprenant_id' => $apprenant->id,
        ]) ?? RealisationProjet::create([
            'affectation_projet_id' => $aff2->id,
            'apprenant_id' => $apprenant->id,
            'reference' => 'RP-F2-' . $uid,
        ]);
        $rt2 = RealisationTache::firstWhere([
            'tache_id' => $tache2->id,
            'realisation_projet_id' => $rp2->id,
        ]) ?? RealisationTache::create([
            'tache_id' => $tache2->id,
            'realisation_projet_id' => $rp2->id,
            'etat_realisation_tache_id' => $etatTodoF2->id,
            'reference' => 'RT-F2-' . $uid,
        ]);

        return compact(
            'formateur1User',
            'formateur2User',
            'formateur1',
            'formateur2',
            'etatTodoF1',
            'etatApprovedF1',
            'etatTodoF2',
            'etatApprovedF2',
            'rt1',
            'rt2'
        );
    }

    public function test_index_modal_scopes_bulk_etats_by_project_formateur_and_serializes_formateur_id(): void
    {
        $fx = $this->createTwoTrainersFixture();

        $res = $this->actingAs($fx['formateur1User'])
            ->get('/admin/PkgRealisationTache/realisationTaches');

        $res->assertOk();
        $res->assertSee('resolveBulkFormateurIds', false);
        $res->assertSee('resolveTargetFormateurIdForBulk', false);
        $res->assertSee('activeFormateurId:', false);

        $service = app(RealisationTacheService::class);
        $etatsByFormateur = $service->loadEtatsByFormateur();

        $f1Ids = collect($etatsByFormateur[(string) $fx['formateur1']->id] ?? [])->pluck('id')->all();
        $f2Ids = collect($etatsByFormateur[(string) $fx['formateur2']->id] ?? [])->pluck('id')->all();

        $this->assertContains($fx['etatApprovedF1']->id, $f1Ids);
        $this->assertNotContains($fx['etatApprovedF2']->id, $f1Ids);
        $this->assertContains($fx['etatApprovedF2']->id, $f2Ids);
        $this->assertNotContains($fx['etatApprovedF1']->id, $f2Ids);

        $serialized1 = $service->serializeItem($fx['rt1']->fresh());
        $serialized2 = $service->serializeItem($fx['rt2']->fresh());

        $this->assertSame($fx['formateur1']->id, $serialized1['formateur_id']);
        $this->assertSame($fx['formateur2']->id, $serialized2['formateur_id']);
    }

    public function test_bulk_update_remaps_etat_to_each_project_formateur_when_multiple_trainers_are_selected(): void
    {
        $fx = $this->createTwoTrainersFixture();
        $this->actingAs($fx['formateur1User']);

        $service = app(RealisationTacheService::class);

        // Simuler une mise à jour en masse appliquant l'état APPROVED du formateur 1 sur rt1 (projet F1) et rt2 (projet F2)
        $service->updateOnlyExistanteAttribute($fx['rt1']->id, [
            'etat_realisation_tache_id' => $fx['etatApprovedF1']->id,
        ]);
        $service->updateOnlyExistanteAttribute($fx['rt2']->id, [
            'etat_realisation_tache_id' => $fx['etatApprovedF1']->id,
        ]);

        $this->assertSame(
            $fx['etatApprovedF1']->id,
            $fx['rt1']->fresh()->etat_realisation_tache_id,
            'La tâche du projet F1 doit conserver l’état APPROVED du formateur 1.'
        );
        $this->assertSame(
            $fx['etatApprovedF2']->id,
            $fx['rt2']->fresh()->etat_realisation_tache_id,
            'La tâche du projet F2 doit être alignée automatiquement sur l’état APPROVED du formateur 2.'
        );
    }
}
