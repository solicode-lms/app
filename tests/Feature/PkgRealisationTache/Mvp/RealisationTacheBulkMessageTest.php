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
use Modules\PkgNotification\Enums\NotificationType;
use Modules\PkgNotification\Models\Notification;
use Modules\PkgRealisationProjets\Models\AffectationProjet;
use Modules\PkgRealisationProjets\Models\RealisationProjet;
use Modules\PkgRealisationTache\App\Enums\WorkflowTacheEnum;
use Modules\PkgRealisationTache\Models\CommentaireRealisationTache;
use Modules\PkgRealisationTache\Models\EtatRealisationTache;
use Modules\PkgRealisationTache\Models\RealisationTache;
use Modules\PkgRealisationTache\Models\WorkflowTache;
use Tests\TestCase;

class RealisationTacheBulkMessageTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        app(ActiveRoleService::class)->clearCache();
    }

    /**
     * Crée un formateur propriétaire avec 2 apprenants (2 tâches), un second formateur externe et un admin sans profil formateur.
     *
     * @return array<string, mixed>
     */
    private function createBulkMessageFixture(): array
    {
        $uid = Str::upper(Str::random(5));

        $rootRole = Role::firstOrCreate(['name' => 'root', 'guard_name' => 'web'], ['reference' => 'root']);
        $formRole = Role::firstOrCreate(['name' => Role::FORMATEUR_ROLE, 'guard_name' => 'web'], ['reference' => Role::FORMATEUR_ROLE]);
        $appRole = Role::firstOrCreate(['name' => Role::APPRENANT_ROLE, 'guard_name' => 'web'], ['reference' => Role::APPRENANT_ROLE]);

        foreach (['index-realisationTache', 'edit-realisationTache', 'update-realisationTache'] as $permName) {
            $perm = Permission::firstOrCreate(['name' => $permName, 'guard_name' => 'web']);
            $rootRole->givePermissionTo($perm);
            $formRole->givePermissionTo($perm);
            $appRole->givePermissionTo($perm);
        }

        $rootUser = User::create([
            'name' => 'Root BulkMsg ' . $uid,
            'email' => 'root-bmsg-' . strtolower($uid) . '@example.test',
            'password' => Hash::make('password'),
            'reference' => 'USR-RBM-' . $uid,
            'must_change_password' => false,
        ]);
        $rootUser->assignRole($rootRole);

        $form1User = User::create([
            'name' => 'Form1 BulkMsg ' . $uid,
            'email' => 'form1-bmsg-' . strtolower($uid) . '@example.test',
            'password' => Hash::make('password'),
            'reference' => 'USR-F1BM-' . $uid,
            'must_change_password' => false,
        ]);
        $form1User->assignRole($formRole);

        $form2User = User::create([
            'name' => 'Form2 BulkMsg ' . $uid,
            'email' => 'form2-bmsg-' . strtolower($uid) . '@example.test',
            'password' => Hash::make('password'),
            'reference' => 'USR-F2BM-' . $uid,
            'must_change_password' => false,
        ]);
        $form2User->assignRole($formRole);

        $app1User = User::create([
            'name' => 'App1 BulkMsg ' . $uid,
            'email' => 'app1-bmsg-' . strtolower($uid) . '@example.test',
            'password' => Hash::make('password'),
            'reference' => 'USR-A1BM-' . $uid,
            'must_change_password' => false,
        ]);
        $app1User->assignRole($appRole);

        $app2User = User::create([
            'name' => 'App2 BulkMsg ' . $uid,
            'email' => 'app2-bmsg-' . strtolower($uid) . '@example.test',
            'password' => Hash::make('password'),
            'reference' => 'USR-A2BM-' . $uid,
            'must_change_password' => false,
        ]);
        $app2User->assignRole($appRole);

        Auth::login($form1User);

        $annee = AnneeFormation::first() ?? AnneeFormation::create([
            'titre' => '2026-2027-' . $uid,
            'date_debut' => '2026-09-01',
            'date_fin' => '2027-07-01',
            'reference' => 'ANN-BM-' . $uid,
        ]);
        $filiere = Filiere::first() ?? Filiere::create([
            'code' => 'FLBM-' . $uid,
            'nom' => 'Filière BM ' . $uid,
            'reference' => 'FL-BM-' . $uid,
        ]);
        $sysColor = SysColor::first() ?? SysColor::create([
            'name' => 'color-bm-' . $uid,
            'hex' => '#3b82f6',
            'reference' => 'CLR-BM-' . $uid,
        ]);

        $formateur1 = Formateur::create([
            'matricule' => 'MAT-F1BM-' . $uid,
            'nom' => 'Alpha',
            'prenom' => $uid,
            'email' => $form1User->email,
            'user_id' => $form1User->id,
            'reference' => 'FRM-F1BM-' . $uid,
        ]);
        $formateur2 = Formateur::create([
            'matricule' => 'MAT-F2BM-' . $uid,
            'nom' => 'Beta',
            'prenom' => $uid,
            'email' => $form2User->email,
            'user_id' => $form2User->id,
            'reference' => 'FRM-F2BM-' . $uid,
        ]);

        $groupe = Groupe::create([
            'code' => 'GRPBM-' . $uid,
            'nom' => 'Groupe BM ' . $uid,
            'filiere_id' => $filiere->id,
            'annee_formation_id' => $annee->id,
            'reference' => 'GRP-BM-' . $uid,
        ]);
        $formateur1->groupes()->sync([$groupe->id]);
        $formateur2->groupes()->sync([$groupe->id]);

        $apprenant1 = Apprenant::create([
            'nom' => 'EleveUn',
            'prenom' => $uid,
            'nom_arab' => 'طالب',
            'prenom_arab' => $uid,
            'tele_num' => '0600000011',
            'sexe' => 'M',
            'matricule' => 'MAT-A1BM-' . $uid,
            'reference' => 'APP-A1BM-' . $uid,
            'actif' => true,
            'user_id' => $app1User->id,
        ]);
        $apprenant2 = Apprenant::create([
            'nom' => 'EleveDeux',
            'prenom' => $uid,
            'nom_arab' => 'طالبة',
            'prenom_arab' => $uid,
            'tele_num' => '0600000012',
            'sexe' => 'F',
            'matricule' => 'MAT-A2BM-' . $uid,
            'reference' => 'APP-A2BM-' . $uid,
            'actif' => true,
            'user_id' => $app2User->id,
        ]);
        $apprenant1->groupes()->sync([$groupe->id]);
        $apprenant2->groupes()->sync([$groupe->id]);

        $wfInProgress = WorkflowTache::firstOrCreate(
            ['code' => WorkflowTacheEnum::IN_PROGRESS->value],
            ['titre' => 'En cours', 'sys_color_id' => $sysColor->id, 'reference' => 'WF-IN_PROGRESS']
        );
        $wfApproved = WorkflowTache::firstOrCreate(
            ['code' => WorkflowTacheEnum::APPROVED->value],
            ['titre' => 'Validé', 'sys_color_id' => $sysColor->id, 'reference' => 'WF-APPROVED']
        );
        $wfRevision = WorkflowTache::firstOrCreate(
            ['code' => WorkflowTacheEnum::REVISION_NECESSAIRE->value],
            ['titre' => 'Révision nécessaire', 'sys_color_id' => $sysColor->id, 'reference' => 'WF-REVISION']
        );

        $etatInProgressF1 = EtatRealisationTache::firstOrCreate(
            ['workflow_tache_id' => $wfInProgress->id, 'formateur_id' => $formateur1->id],
            ['nom' => 'En cours F1 ' . $uid, 'sys_color_id' => $sysColor->id, 'is_editable_only_by_formateur' => false, 'reference' => 'ET-IP-F1-' . $uid]
        );
        $etatApprovedF1 = EtatRealisationTache::firstOrCreate(
            ['workflow_tache_id' => $wfApproved->id, 'formateur_id' => $formateur1->id],
            ['nom' => 'Validé F1 ' . $uid, 'sys_color_id' => $sysColor->id, 'is_editable_only_by_formateur' => true, 'reference' => 'ET-AP-F1-' . $uid]
        );
        $etatRevisionF1 = EtatRealisationTache::firstOrCreate(
            ['workflow_tache_id' => $wfRevision->id, 'formateur_id' => $formateur1->id],
            ['nom' => 'Révision F1 ' . $uid, 'sys_color_id' => $sysColor->id, 'is_editable_only_by_formateur' => true, 'reference' => 'ET-RV-F1-' . $uid]
        );
        $etatInProgressF2 = EtatRealisationTache::firstOrCreate(
            ['workflow_tache_id' => $wfInProgress->id, 'formateur_id' => $formateur2->id],
            ['nom' => 'En cours F2 ' . $uid, 'sys_color_id' => $sysColor->id, 'is_editable_only_by_formateur' => false, 'reference' => 'ET-IP-F2-' . $uid]
        );

        $projet1 = Projet::create([
            'ordre' => 1,
            'filiere_id' => $filiere->id,
            'formateur_id' => $formateur1->id,
            'groupe_id' => $groupe->id,
            'titre' => 'Projet BM1 ' . $uid,
            'travail_a_faire' => '<p>T1</p>',
            'critere_de_travail' => '<p>C1</p>',
            'reference' => 'PRJ-BM1-' . $uid,
        ]);
        $tache1 = Tache::create([
            'ordre' => 1,
            'titre' => 'Tâche BM1 ' . $uid,
            'projet_id' => $projet1->id,
            'is_live_coding_task' => false,
            'reference' => 'TCH-BM1-' . $uid,
        ]);
        $aff1 = AffectationProjet::create([
            'projet_id' => $projet1->id,
            'groupe_id' => $groupe->id,
            'annee_formation_id' => $annee->id,
            'date_debut' => now()->toDateString(),
            'date_fin' => now()->addDays(7)->toDateString(),
            'seuil_live_coding' => 50,
            'reference' => 'AFF-BM1-' . $uid,
        ]);

        $rp1A1 = RealisationProjet::firstOrCreate(
            ['affectation_projet_id' => $aff1->id, 'apprenant_id' => $apprenant1->id],
            ['reference' => 'RP-BM1A1-' . $uid]
        );
        $rp1A2 = RealisationProjet::firstOrCreate(
            ['affectation_projet_id' => $aff1->id, 'apprenant_id' => $apprenant2->id],
            ['reference' => 'RP-BM1A2-' . $uid]
        );

        $rt1A1 = RealisationTache::firstWhere(['tache_id' => $tache1->id, 'realisation_projet_id' => $rp1A1->id])
            ?? RealisationTache::create([
                'tache_id' => $tache1->id,
                'realisation_projet_id' => $rp1A1->id,
                'etat_realisation_tache_id' => $etatInProgressF1->id,
                'reference' => 'RT-BM1A1-' . $uid,
            ]);
        $rt1A1->update(['etat_realisation_tache_id' => $etatInProgressF1->id]);

        $rt1A2 = RealisationTache::firstWhere(['tache_id' => $tache1->id, 'realisation_projet_id' => $rp1A2->id])
            ?? RealisationTache::create([
                'tache_id' => $tache1->id,
                'realisation_projet_id' => $rp1A2->id,
                'etat_realisation_tache_id' => $etatApprovedF1->id,
                'reference' => 'RT-BM1A2-' . $uid,
            ]);
        $rt1A2->update(['etat_realisation_tache_id' => $etatApprovedF1->id]);

        // Projet appartenant au Formateur 2
        $projet2 = Projet::create([
            'ordre' => 2,
            'filiere_id' => $filiere->id,
            'formateur_id' => $formateur2->id,
            'groupe_id' => $groupe->id,
            'titre' => 'Projet BM2 ' . $uid,
            'travail_a_faire' => '<p>T2</p>',
            'critere_de_travail' => '<p>C2</p>',
            'reference' => 'PRJ-BM2-' . $uid,
        ]);
        $tache2 = Tache::create([
            'ordre' => 1,
            'titre' => 'Tâche BM2 ' . $uid,
            'projet_id' => $projet2->id,
            'is_live_coding_task' => false,
            'reference' => 'TCH-BM2-' . $uid,
        ]);
        $aff2 = AffectationProjet::create([
            'projet_id' => $projet2->id,
            'groupe_id' => $groupe->id,
            'annee_formation_id' => $annee->id,
            'date_debut' => now()->toDateString(),
            'date_fin' => now()->addDays(7)->toDateString(),
            'seuil_live_coding' => 50,
            'reference' => 'AFF-BM2-' . $uid,
        ]);
        $rp2A1 = RealisationProjet::firstOrCreate(
            ['affectation_projet_id' => $aff2->id, 'apprenant_id' => $apprenant1->id],
            ['reference' => 'RP-BM2A1-' . $uid]
        );
        $rtForeign = RealisationTache::firstWhere(['tache_id' => $tache2->id, 'realisation_projet_id' => $rp2A1->id])
            ?? RealisationTache::create([
                'tache_id' => $tache2->id,
                'realisation_projet_id' => $rp2A1->id,
                'etat_realisation_tache_id' => $etatInProgressF2->id,
                'reference' => 'RT-BM2A1-' . $uid,
            ]);

        return compact(
            'rootUser',
            'form1User',
            'form2User',
            'app1User',
            'app2User',
            'formateur1',
            'etatInProgressF1',
            'etatApprovedF1',
            'etatRevisionF1',
            'rt1A1',
            'rt1A2',
            'rtForeign'
        );
    }

    public function test_trainer_can_send_bulk_message_to_checked_tasks_with_notifications_and_optional_revision(): void
    {
        $fx = $this->createBulkMessageFixture();

        // 1. Envoi simple sans révision
        $res = $this->actingAs($fx['form1User'])
            ->postJson('/admin/PkgRealisationTache/realisationTaches/messages/bulk', [
                'realisationTache_ids' => [$fx['rt1A1']->id, $fx['rt1A2']->id],
                'commentaire' => 'Merci de vérifier votre dépôt GitHub avant 17h.',
                'set_revision_necessaire' => false,
            ]);

        $res->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('sent_tasks_count', 2)
            ->assertJsonPath('recipients_count', 2)
            ->assertJsonPath('revision_applied_count', 0);

        $this->assertDatabaseHas('commentaire_realisation_taches', [
            'realisation_tache_id' => $fx['rt1A1']->id,
            'formateur_id' => $fx['formateur1']->id,
            'commentaire' => 'Merci de vérifier votre dépôt GitHub avant 17h.',
        ]);
        $this->assertDatabaseHas('commentaire_realisation_taches', [
            'realisation_tache_id' => $fx['rt1A2']->id,
            'formateur_id' => $fx['formateur1']->id,
            'commentaire' => 'Merci de vérifier votre dépôt GitHub avant 17h.',
        ]);

        $this->assertTrue(Notification::where('user_id', $fx['app1User']->id)
            ->where('type', NotificationType::COMMENTAIRE_TACHE->value)
            ->exists());
        $this->assertTrue(Notification::where('user_id', $fx['app2User']->id)
            ->where('type', NotificationType::COMMENTAIRE_TACHE->value)
            ->exists());

        // 2. Envoi avec passage en Révision nécessaire (seule rt1A1 IN_PROGRESS bascule, rt1A2 APPROVED reste intacte)
        $resRev = $this->actingAs($fx['form1User'])
            ->postJson('/admin/PkgRealisationTache/realisationTaches/messages/bulk', [
                'realisationTache_ids' => [$fx['rt1A1']->id, $fx['rt1A2']->id],
                'commentaire' => 'Correction attendue sur les validations.',
                'set_revision_necessaire' => true,
            ]);

        $resRev->assertCreated()
            ->assertJsonPath('sent_tasks_count', 2)
            ->assertJsonPath('revision_applied_count', 1);

        $this->assertSame(
            WorkflowTacheEnum::REVISION_NECESSAIRE->value,
            $fx['rt1A1']->fresh('etatRealisationTache.workflowTache')->etatRealisationTache->workflowTache->code
        );
        $this->assertSame(
            WorkflowTacheEnum::APPROVED->value,
            $fx['rt1A2']->fresh('etatRealisationTache.workflowTache')->etatRealisationTache->workflowTache->code
        );
    }

    public function test_only_project_trainer_can_send_bulk_messages_and_ui_panel_is_restricted_to_trainers(): void
    {
        $fx = $this->createBulkMessageFixture();

        // Apprenant -> 403
        $this->actingAs($fx['app1User'])
            ->postJson('/admin/PkgRealisationTache/realisationTaches/messages/bulk', [
                'realisationTache_ids' => [$fx['rt1A1']->id],
                'commentaire' => 'Message interdit apprenant',
            ])
            ->assertStatus(403);

        // Root sans profil Formateur -> 403
        $this->actingAs($fx['rootUser'])
            ->postJson('/admin/PkgRealisationTache/realisationTaches/messages/bulk', [
                'realisationTache_ids' => [$fx['rt1A1']->id],
                'commentaire' => 'Message interdit root',
            ])
            ->assertStatus(403);

        // Formateur 1 sur tâche d'un projet du Formateur 2 -> 403 et aucun message créé
        $this->actingAs($fx['form1User'])
            ->postJson('/admin/PkgRealisationTache/realisationTaches/messages/bulk', [
                'realisationTache_ids' => [$fx['rt1A1']->id, $fx['rtForeign']->id],
                'commentaire' => 'Tentative hors périmètre',
            ])
            ->assertStatus(403);

        $this->assertSame(
            0,
            CommentaireRealisationTache::where('realisation_tache_id', $fx['rtForeign']->id)->count()
        );

        // Validation 422 si message vide
        $this->actingAs($fx['form1User'])
            ->postJson('/admin/PkgRealisationTache/realisationTaches/messages/bulk', [
                'realisationTache_ids' => [$fx['rt1A1']->id],
                'commentaire' => '   ',
            ])
            ->assertStatus(422);

        // Visibilité UI du panneau bulk chat : présent pour le Formateur, absent pour Apprenant et Root sans profil formateur
        $this->actingAs($fx['form1User'])
            ->get('/admin/PkgRealisationTache/realisationTaches')
            ->assertOk()
            ->assertSee('data-aui-bulk-chat-panel', false)
            ->assertSee('data-aui-bulk-chat-revision-switch', false)
            ->assertSee('data-aui-bulk-chat-edit', false)
            ->assertSee('data-aui-bulk-chat-delete', false);

        $this->actingAs($fx['app1User'])
            ->get('/admin/PkgRealisationTache/realisationTaches')
            ->assertOk()
            ->assertDontSee('data-aui-bulk-chat-panel', false);

        $this->actingAs($fx['rootUser'])
            ->get('/admin/PkgRealisationTache/realisationTaches')
            ->assertOk()
            ->assertDontSee('data-aui-bulk-chat-panel', false);
    }

    public function test_trainer_can_list_update_and_delete_bulk_messages_and_others_get_403(): void
    {
        $fx = $this->createBulkMessageFixture();

        // 1. Envoyer un message en masse et récupérer les message_ids créés
        $storeRes = $this->actingAs($fx['form1User'])
            ->postJson('/admin/PkgRealisationTache/realisationTaches/messages/bulk', [
                'realisationTache_ids' => [$fx['rt1A1']->id, $fx['rt1A2']->id],
                'commentaire' => 'Message initial de groupe',
            ]);

        $storeRes->assertCreated();
        $messageIds = $storeRes->json('message_ids');
        $this->assertCount(2, $messageIds);

        // 2. Recharger l'historique commun en réouvrant la modale bulk
        $listRes = $this->actingAs($fx['form1User'])
            ->postJson('/admin/PkgRealisationTache/realisationTaches/messages/bulk/list', [
                'realisationTache_ids' => [$fx['rt1A1']->id, $fx['rt1A2']->id],
            ]);

        $listRes->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.0.commentaire', 'Message initial de groupe')
            ->assertJsonPath('data.0.sent_tasks_count', 2)
            ->assertJsonPath('data.0.recipients_count', 2);

        // 3. Un autre formateur ou un apprenant ne peut ni modifier ni supprimer ces messages -> 403
        $this->actingAs($fx['form2User'])
            ->patchJson('/admin/PkgRealisationTache/realisationTaches/messages/bulk', [
                'message_ids' => $messageIds,
                'commentaire' => 'Piratage',
            ])
            ->assertStatus(403);

        $this->actingAs($fx['app1User'])
            ->deleteJson('/admin/PkgRealisationTache/realisationTaches/messages/bulk', [
                'message_ids' => $messageIds,
            ])
            ->assertStatus(403);

        // 4. Modification en masse par le formateur auteur -> met à jour les 2 lignes
        $updateRes = $this->actingAs($fx['form1User'])
            ->patchJson('/admin/PkgRealisationTache/realisationTaches/messages/bulk', [
                'message_ids' => $messageIds,
                'commentaire' => 'Message corrigé pour tout le groupe',
            ]);

        $updateRes->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('updated_count', 2)
            ->assertJsonPath('commentaire', 'Message corrigé pour tout le groupe')
            ->assertJsonPath('is_edited', true);

        $this->assertDatabaseHas('commentaire_realisation_taches', [
            'id' => $messageIds[0],
            'commentaire' => 'Message corrigé pour tout le groupe',
        ]);
        $this->assertDatabaseHas('commentaire_realisation_taches', [
            'id' => $messageIds[1],
            'commentaire' => 'Message corrigé pour tout le groupe',
        ]);

        // 5. Suppression en masse par le formateur auteur -> supprime les 2 lignes
        $deleteRes = $this->actingAs($fx['form1User'])
            ->deleteJson('/admin/PkgRealisationTache/realisationTaches/messages/bulk', [
                'message_ids' => $messageIds,
            ]);

        $deleteRes->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('deleted_count', 2);

        $this->assertDatabaseMissing('commentaire_realisation_taches', ['id' => $messageIds[0]]);
        $this->assertDatabaseMissing('commentaire_realisation_taches', ['id' => $messageIds[1]]);
    }
}
