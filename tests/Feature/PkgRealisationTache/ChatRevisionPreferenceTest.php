<?php

namespace Tests\Feature\PkgRealisationTache;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Modules\Core\Models\UserPackageParametre;
use Modules\Core\Services\ActiveRoleService;
use Modules\PkgApprenants\Models\Apprenant;
use Modules\PkgApprenants\Models\Groupe;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgCreationProjet\Models\Projet;
use Modules\PkgCreationTache\Models\Tache;
use Modules\PkgFormation\Models\AnneeFormation;
use Modules\PkgFormation\Models\Filiere;
use Modules\PkgFormation\Models\Formateur;
use Modules\PkgRealisationProjets\Models\AffectationProjet;
use Modules\PkgRealisationProjets\Models\RealisationProjet;
use Modules\PkgRealisationTache\Models\EtatRealisationTache;
use Modules\PkgRealisationTache\Models\RealisationTache;
use Modules\PkgRealisationTache\Models\WorkflowTache;
use Modules\PkgRealisationTache\Services\CommentaireRealisationTacheService;
use Tests\TestCase;

class ChatRevisionPreferenceTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        app(ActiveRoleService::class)->clearCache();
    }

    private function createChatFixture(string $initialWorkflowCode = 'TO_APPROVE'): array
    {
        $uid = Str::upper(Str::random(5));

        $formRole = Role::firstOrCreate(['name' => Role::FORMATEUR_ROLE, 'guard_name' => 'web'], ['reference' => Role::FORMATEUR_ROLE]);
        $appRole = Role::firstOrCreate(['name' => Role::APPRENANT_ROLE, 'guard_name' => 'web'], ['reference' => Role::APPRENANT_ROLE]);

        $formUser = User::create([
            'name' => 'Form ' . $uid,
            'email' => 'form-cr-' . strtolower($uid) . '@example.test',
            'password' => Hash::make('password'),
            'reference' => 'USR-FCR-' . $uid,
            'must_change_password' => false,
        ]);
        $formUser->assignRole($formRole);
        Auth::login($formUser);

        $appUser = User::create([
            'name' => 'App ' . $uid,
            'email' => 'app-cr-' . strtolower($uid) . '@example.test',
            'password' => Hash::make('password'),
            'reference' => 'USR-ACR-' . $uid,
            'must_change_password' => false,
        ]);
        $appUser->assignRole($appRole);

        $annee = AnneeFormation::first() ?? AnneeFormation::create([
            'titre' => '2026-2027-' . $uid,
            'date_debut' => '2026-09-01',
            'date_fin' => '2027-07-01',
            'reference' => 'ANN-CR-' . $uid,
        ]);
        $filiere = Filiere::first() ?? Filiere::create([
            'code' => 'FL-' . $uid,
            'nom' => 'Filière ' . $uid,
            'reference' => 'FL-CR-' . $uid,
        ]);

        $formateur = Formateur::create([
            'matricule' => 'MAT-FCR-' . $uid,
            'nom' => 'Form',
            'prenom' => $uid,
            'email' => $formUser->email,
            'user_id' => $formUser->id,
            'reference' => 'FRM-CR-' . $uid,
        ]);

        $groupe = Groupe::create([
            'code' => 'GRP-' . $uid,
            'nom' => 'Groupe ' . $uid,
            'filiere_id' => $filiere->id,
            'annee_formation_id' => $annee->id,
            'reference' => 'GRP-CR-' . $uid,
        ]);
        $formateur->groupes()->sync([$groupe->id]);

        $apprenant = Apprenant::create([
            'nom' => 'App',
            'prenom' => $uid,
            'nom_arab' => 'طالب',
            'prenom_arab' => $uid,
            'tele_num' => '0600000000',
            'sexe' => 'M',
            'matricule' => 'MAT-ACR-' . $uid,
            'reference' => 'APP-CR-' . $uid,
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
            'reference' => 'PRJ-CR-' . $uid,
        ]);

        $tache = Tache::create([
            'ordre' => 1,
            'titre' => 'Tâche ' . $uid,
            'projet_id' => $projet->id,
            'reference' => 'TCH-CR-' . $uid,
        ]);

        $affectation = AffectationProjet::create([
            'projet_id' => $projet->id,
            'groupe_id' => $groupe->id,
            'annee_formation_id' => $annee->id,
            'date_debut' => now()->toDateString(),
            'date_fin' => now()->addDays(7)->toDateString(),
            'seuil_live_coding' => 50,
            'reference' => 'AFF-CR-' . $uid,
        ]);

        $rp = RealisationProjet::firstWhere([
            'affectation_projet_id' => $affectation->id,
            'apprenant_id' => $apprenant->id,
        ]) ?? RealisationProjet::create([
            'affectation_projet_id' => $affectation->id,
            'apprenant_id' => $apprenant->id,
            'reference' => 'RP-CR-' . $uid,
        ]);

        $wf = WorkflowTache::firstOrCreate(
            ['code' => $initialWorkflowCode],
            ['titre' => $initialWorkflowCode, 'reference' => 'WF-' . $initialWorkflowCode]
        );
        $etatInitial = EtatRealisationTache::firstOrCreate(
            ['workflow_tache_id' => $wf->id, 'formateur_id' => $formateur->id],
            ['nom' => $initialWorkflowCode, 'is_editable_only_by_formateur' => false, 'reference' => 'ET-' . $initialWorkflowCode . '-' . $formateur->id]
        );

        $rt = RealisationTache::firstWhere([
            'tache_id' => $tache->id,
            'realisation_projet_id' => $rp->id,
        ]) ?? RealisationTache::create([
            'tache_id' => $tache->id,
            'realisation_projet_id' => $rp->id,
            'etat_realisation_tache_id' => $etatInitial->id,
            'reference' => 'RT-CR-' . $uid,
        ]);
        $rt->forceFill(['etat_realisation_tache_id' => $etatInitial->id])->saveQuietly();

        return compact('formUser', 'appUser', 'formateur', 'rt', 'etatInitial');
    }

    public function test_trainer_can_persist_chat_auto_revision_preference_in_db_and_learner_is_forbidden(): void
    {
        $fx = $this->createChatFixture();

        // Apprenant refusé (403)
        $this->actingAs($fx['appUser'])
            ->postJson('/admin/PkgRealisationTache/realisationTaches/chat-revision-preference', ['enabled' => true])
            ->assertStatus(403);

        // Formateur active -> persisté en BDD
        $this->actingAs($fx['formUser'])
            ->postJson('/admin/PkgRealisationTache/realisationTaches/chat-revision-preference', ['enabled' => true])
            ->assertOk()
            ->assertJsonPath('enabled', true);

        $param = UserPackageParametre::where('user_id', $fx['formUser']->id)
            ->where('package', CommentaireRealisationTacheService::PARAM_PACKAGE)
            ->firstOrFail();
        $this->assertTrue((bool) ($param->parametres[CommentaireRealisationTacheService::CHAT_AUTO_REVISION_KEY] ?? false));

        // GET messages retourne la préférence persistée
        $this->actingAs($fx['formUser'])
            ->getJson("/admin/PkgRealisationTache/realisationTaches/{$fx['rt']->id}/messages")
            ->assertOk()
            ->assertJsonPath('can_manage_chat_revision', true)
            ->assertJsonPath('chat_auto_revision', true)
            ->assertJsonPath('can_propose_revision', true);

        // Formateur désactive -> mis à jour en BDD
        $this->actingAs($fx['formUser'])
            ->postJson('/admin/PkgRealisationTache/realisationTaches/chat-revision-preference', ['enabled' => false])
            ->assertOk()
            ->assertJsonPath('enabled', false);

        $this->assertFalse((bool) ($param->fresh()->parametres[CommentaireRealisationTacheService::CHAT_AUTO_REVISION_KEY] ?? true));
    }

    public function test_sending_chat_message_applies_or_proposes_revision_according_to_preference(): void
    {
        $fx = $this->createChatFixture('TO_APPROVE');

        // 1. Préférence désactivée -> message envoyé sans changer l'état, mais proposition autorisée
        $this->actingAs($fx['formUser'])
            ->postJson("/admin/PkgRealisationTache/realisationTaches/{$fx['rt']->id}/messages", [
                'commentaire' => 'Peux-tu vérifier le nommage ?',
                'set_revision_necessaire' => false,
            ])
            ->assertStatus(201)
            ->assertJsonPath('revision_applied', false)
            ->assertJsonPath('can_propose_revision', true);

        $this->assertSame('TO_APPROVE', $fx['rt']->fresh('etatRealisationTache.workflowTache')->etatRealisationTache?->workflowTache?->code);

        // 2. Préférence activée -> passage automatique à REVISION_NECESSAIRE
        $this->actingAs($fx['formUser'])
            ->postJson('/admin/PkgRealisationTache/realisationTaches/chat-revision-preference', ['enabled' => true])
            ->assertOk();

        $res = $this->actingAs($fx['formUser'])
            ->postJson("/admin/PkgRealisationTache/realisationTaches/{$fx['rt']->id}/messages", [
                'commentaire' => 'Il manque la gestion des erreurs.',
            ])
            ->assertStatus(201)
            ->assertJsonPath('revision_applied', true)
            ->assertJsonPath('workflow_code', 'REVISION_NECESSAIRE')
            ->assertJsonPath('can_propose_revision', false);

        $this->assertSame('REVISION_NECESSAIRE', $fx['rt']->fresh('etatRealisationTache.workflowTache')->etatRealisationTache?->workflowTache?->code);
    }

    public function test_proposal_endpoint_passes_task_to_revision_and_protects_approved_tasks(): void
    {
        $fxActive = $this->createChatFixture('IN_PROGRESS');

        $this->actingAs($fxActive['formUser'])
            ->postJson("/admin/PkgRealisationTache/realisationTaches/{$fxActive['rt']->id}/messages/passer-en-revision")
            ->assertOk()
            ->assertJsonPath('changed', true)
            ->assertJsonPath('workflow_code', 'REVISION_NECESSAIRE');

        $this->assertSame('REVISION_NECESSAIRE', $fxActive['rt']->fresh('etatRealisationTache.workflowTache')->etatRealisationTache?->workflowTache?->code);

        // Tâche déjà validée -> ne doit pas être écrasée
        $fxApproved = $this->createChatFixture('APPROVED');
        $this->actingAs($fxApproved['formUser'])
            ->postJson("/admin/PkgRealisationTache/realisationTaches/{$fxApproved['rt']->id}/messages", [
                'commentaire' => 'Bravo !',
                'set_revision_necessaire' => true,
            ])
            ->assertStatus(201)
            ->assertJsonPath('revision_applied', false)
            ->assertJsonPath('can_propose_revision', false);

        $this->assertSame('APPROVED', $fxApproved['rt']->fresh('etatRealisationTache.workflowTache')->etatRealisationTache?->workflowTache?->code);
    }
}
