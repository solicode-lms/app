<?php

namespace Tests\Feature\PkgSessions;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Modules\Core\App\Exceptions\BlException;
use Modules\PkgApprenants\Models\Groupe;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgCompetences\Models\Chapitre;
use Modules\PkgCompetences\Models\Competence;
use Modules\PkgCompetences\Models\MicroCompetence;
use Modules\PkgCompetences\Models\UniteApprentissage;
use Modules\PkgCreationProjet\Models\Projet;
use Modules\PkgCreationProjet\Services\ProjetService;
use Modules\PkgFormation\Models\AnneeFormation;
use Modules\PkgFormation\Models\Filiere;
use Modules\PkgFormation\Models\Formateur;
use Modules\PkgFormation\Models\Module;
use Modules\PkgRealisationProjets\Models\AffectationProjet;
use Modules\PkgSessions\Models\AlignementUa;
use Modules\PkgSessions\Models\ChapitreValidation;
use Modules\PkgSessions\Models\SessionFormation;
use Modules\PkgSessions\Models\WorkflowValidationSession;
use Modules\PkgSessions\Services\GroupeSessionSuiviService;
use Modules\PkgSessions\Services\WorkflowValidationSessionService;
use Tests\TestCase;

class SessionValidationWorkflowTest extends TestCase
{
    use DatabaseTransactions;

    private function createWorkflowFixtures(): array
    {
        $uid = strtoupper(Str::random(5));

        foreach ([Role::FORMATEUR_ROLE, Role::ADMIN_FORMATEUR_ROLE, Role::RESPONSABLE_FORMATION_ROLE, 'root'] as $roleName) {
            Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'web'], ['reference' => 'ROLE-' . strtoupper($roleName)]);
        }

        $formateur1User = User::create([
            'name' => 'Formateur Alpha ' . $uid,
            'email' => 'fa-' . strtolower($uid) . '@solicode.test',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'reference' => 'U-FA-' . $uid,
        ]);
        $formateur1User->assignRole(Role::FORMATEUR_ROLE);

        $formateur2User = User::create([
            'name' => 'Formateur Beta ' . $uid,
            'email' => 'fb-' . strtolower($uid) . '@solicode.test',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'reference' => 'U-FB-' . $uid,
        ]);
        $formateur2User->assignRole(Role::FORMATEUR_ROLE);

        $adminFormateurUser = User::create([
            'name' => 'Admin Formateur ' . $uid,
            'email' => 'af-' . strtolower($uid) . '@solicode.test',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'reference' => 'U-AF-' . $uid,
        ]);
        $adminFormateurUser->assignRole(Role::ADMIN_FORMATEUR_ROLE);

        $formateur1 = Formateur::create([
            'matricule' => 'MAT-1-' . $uid,
            'nom' => 'Alpha',
            'prenom' => 'Formateur',
            'email' => $formateur1User->email,
            'user_id' => $formateur1User->id,
            'reference' => 'FRM-1-' . $uid,
        ]);
        Formateur::create([
            'matricule' => 'MAT-2-' . $uid,
            'nom' => 'Beta',
            'prenom' => 'Formateur',
            'email' => $formateur2User->email,
            'user_id' => $formateur2User->id,
            'reference' => 'FRM-2-' . $uid,
        ]);

        $annee = AnneeFormation::create([
            'titre' => '2030-2031-' . $uid,
            'date_debut' => '2030-09-01',
            'date_fin' => '2031-07-01',
            'reference' => 'ANN-W-' . $uid,
        ]);

        $filiere = Filiere::create([
            'code' => 'FIL-' . $uid,
            'nom' => 'Filière Test ' . $uid,
            'reference' => 'FIL-W-' . $uid,
        ]);

        $groupe = Groupe::create([
            'code' => 'GRP-' . $uid,
            'nom' => 'Groupe Test ' . $uid,
            'filiere_id' => $filiere->id,
            'annee_formation_id' => $annee->id,
            'reference' => 'GRP-W-' . $uid,
        ]);
        $formateur1->groupes()->attach($groupe->id);

        $session1 = SessionFormation::create([
            'code' => 'S1-' . $uid,
            'titre' => 'Session 1 ' . $uid,
            'ordre' => 1,
            'objectifs_pedagogique' => 'Obj S1',
            'titre_prototype' => 'Proto S1',
            'description_prototype' => 'Desc S1',
            'titre_projet' => 'Projet S1',
            'description_projet' => 'Desc Projet S1',
            'filiere_id' => $filiere->id,
            'annee_formation_id' => $annee->id,
            'reference' => 'S1-W-' . $uid,
        ]);

        $session2 = SessionFormation::create([
            'code' => 'S2-' . $uid,
            'titre' => 'Session 2 ' . $uid,
            'ordre' => 2,
            'objectifs_pedagogique' => 'Obj S2',
            'titre_prototype' => 'Proto S2',
            'description_prototype' => 'Desc S2',
            'titre_projet' => 'Projet S2',
            'description_projet' => 'Desc Projet S2',
            'filiere_id' => $filiere->id,
            'annee_formation_id' => $annee->id,
            'reference' => 'S2-W-' . $uid,
        ]);

        $module = Module::first() ?? Module::create([
            'code' => 'MOD-' . $uid,
            'nom' => 'Module ' . $uid,
            'masse_horaire' => '30',
            'filiere_id' => $filiere->id,
            'reference' => 'MOD-W-' . $uid,
        ]);
        $competence = Competence::first() ?? Competence::create([
            'code' => 'CMP-' . $uid,
            'nom' => 'Comp ' . $uid,
            'module_id' => $module->id,
            'reference' => 'CMP-W-' . $uid,
        ]);
        $micro = MicroCompetence::first() ?? MicroCompetence::create([
            'code' => 'MC-' . $uid,
            'titre' => 'Micro ' . $uid,
            'competence_id' => $competence->id,
            'reference' => 'MC-W-' . $uid,
        ]);
        $ua = UniteApprentissage::create([
            'code' => 'UA-' . $uid,
            'nom' => 'UA ' . $uid,
            'type_ua' => 'ua-tuto',
            'ordre' => 1,
            'micro_competence_id' => $micro->id,
            'reference' => 'UA-W-' . $uid,
        ]);
        AlignementUa::create([
            'ordre' => 1,
            'unite_apprentissage_id' => $ua->id,
            'session_formation_id' => $session2->id,
            'reference' => 'AL-W-' . $uid,
        ]);

        $chap1 = Chapitre::create([
            'code' => 'CH1-' . $uid,
            'nom' => 'Tuto 1 ' . $uid,
            'ordre' => 1,
            'duree_en_heure' => 2,
            'isOfficiel' => true,
            'unite_apprentissage_id' => $ua->id,
            'reference' => 'CH1-W-' . $uid,
        ]);
        $chap2 = Chapitre::create([
            'code' => 'CH2-' . $uid,
            'nom' => 'Tuto 2 ' . $uid,
            'ordre' => 2,
            'duree_en_heure' => 2,
            'isOfficiel' => true,
            'unite_apprentissage_id' => $ua->id,
            'reference' => 'CH2-W-' . $uid,
        ]);

        return compact(
            'uid',
            'formateur1User',
            'formateur2User',
            'adminFormateurUser',
            'formateur1',
            'annee',
            'filiere',
            'groupe',
            'session1',
            'session2',
            'ua',
            'chap1',
            'chap2'
        );
    }

    public function test_dynamic_workflow_tuto_by_tuto_multi_formateurs_and_assignment_guards(): void
    {
        $fx = $this->createWorkflowFixtures();
        $suiviService = app(GroupeSessionSuiviService::class);
        $workflowService = app(WorkflowValidationSessionService::class);

        // 1. Avant V1 : affectation / création de projet depuis Session 2 est bloquée
        $summaryBefore = $suiviService->getSessionValidationSummary($fx['session2'], null, $fx['formateur1User']);
        $this->assertFalse($summaryBefore['v1_validated']);
        $this->assertFalse($summaryBefore['peut_affecter_session']);

        $this->actingAs($fx['formateur1User']);
        try {
            app(ProjetService::class)->create([
                'titre' => 'Projet Bloqué ' . $fx['uid'],
                'filiere_id' => $fx['filiere']->id,
                'groupe_id' => $fx['groupe']->id,
                'formateur_id' => $fx['formateur1']->id,
                'session_formation_id' => $fx['session2']->id,
                'reference' => 'PRJ-BLK-' . $fx['uid'],
            ]);
            $this->fail('La création d’un projet avant V1 aurait dû lever une BlException.');
        } catch (BlException $e) {
            $this->assertStringContainsString('V1', $e->getMessage());
        }

        // 2. Un Formateur ne peut PAS valider V1 (réservé Admin-Formateur)
        $this->actingAs($fx['formateur1User'])
            ->postJson(route('sessionFormations.toggleSessionValidation', ['sessionFormation' => $fx['session2']->id]), [
                'step_code' => 'V1',
                'validated' => true,
            ])
            ->assertStatus(422);

        // 3. Impossible de valider V2 globalement sur la session (V2 est tuto par tuto !)
        $this->actingAs($fx['adminFormateurUser'])
            ->postJson(route('sessionFormations.toggleSessionValidation', ['sessionFormation' => $fx['session2']->id]), [
                'step_code' => 'V2',
                'validated' => true,
            ])
            ->assertStatus(422);

        // 4. Admin-Formateur valide V1 globalement sur Session 2
        $this->actingAs($fx['adminFormateurUser'])
            ->postJson(route('sessionFormations.toggleSessionValidation', ['sessionFormation' => $fx['session2']->id]), [
                'step_code' => 'V1',
                'validated' => true,
            ])
            ->assertOk()
            ->assertJsonPath('data.validated', true);

        // Dès V1, le Formateur (seuil par défaut = V1) peut déjà affecter Session 2 !
        $summaryAfterV1 = $suiviService->getSessionValidationSummary($fx['session2'], null, $fx['formateur1User']);
        $this->assertTrue($summaryAfterV1['v1_validated']);
        $this->assertTrue($summaryAfterV1['peut_affecter_session']);

        // 5. Le Formateur monte son seuil personnel à V2
        $this->actingAs($fx['formateur1User'])
            ->postJson(route('sessionFormations.setSeuilValidation'), [
                'etape_validation_requise' => 'V2',
            ])
            ->assertOk()
            ->assertJsonPath('data.etape_validation_requise', 'V2');

        $summaryThresholdV2 = $suiviService->getSessionValidationSummary($fx['session2'], null, $fx['formateur1User']);
        $this->assertFalse($summaryThresholdV2['peut_affecter_session']);
        $this->assertContains('V2', $summaryThresholdV2['missing_steps']);

        // 6. Admin-Formateur valide V2 tuto par tuto (chap1 puis chap2)
        $this->actingAs($fx['adminFormateurUser'])
            ->postJson(route('sessionFormations.toggleChapitreValidation', ['chapitre' => $fx['chap1']->id]), [
                'step_code' => 'V2',
                'validated' => true,
            ])
            ->assertOk();

        // Après 1/2 tutos : V2 encore partielle (1/2) donc seuil V2 non atteint
        $summaryPartialV2 = $suiviService->getSessionValidationSummary($fx['session2'], null, $fx['formateur1User']);
        $this->assertSame(1, $summaryPartialV2['steps']['V2']['validated_chapitres_count']);
        $this->assertSame(2, $summaryPartialV2['steps']['V2']['total_chapitres_count']);
        $this->assertFalse($summaryPartialV2['peut_affecter_session']);

        // Validation du 2e tuto -> V2 complète (2/2) -> seuil V2 atteint !
        $this->actingAs($fx['adminFormateurUser'])
            ->postJson(route('sessionFormations.toggleChapitreValidation', ['chapitre' => $fx['chap2']->id]), [
                'step_code' => 'V2',
                'validated' => true,
            ])
            ->assertOk();

        $summaryFullV2 = $suiviService->getSessionValidationSummary($fx['session2'], null, $fx['formateur1User']);
        $this->assertTrue($summaryFullV2['steps']['V2']['is_validated']);
        $this->assertTrue($summaryFullV2['peut_affecter_session']);

        // 7. V3 (Réalisation manuelle) multi-formateurs sur un même chapitre
        $this->actingAs($fx['formateur1User'])
            ->postJson(route('sessionFormations.toggleChapitreValidation', ['chapitre' => $fx['chap1']->id]), [
                'step_code' => 'V3',
                'validated' => true,
            ])
            ->assertOk();

        $this->actingAs($fx['formateur2User'])
            ->postJson(route('sessionFormations.toggleChapitreValidation', ['chapitre' => $fx['chap1']->id]), [
                'step_code' => 'V3',
                'validated' => true,
            ])
            ->assertOk();

        $v3Step = WorkflowValidationSession::where('code', 'V3')->firstOrFail();
        $v3CountOnChap1 = ChapitreValidation::query()
            ->where('chapitre_id', $fx['chap1']->id)
            ->where('workflow_validation_session_id', $v3Step->id)
            ->count();
        $this->assertSame(2, $v3CountOnChap1);

        // 8. Proposition d'une nouvelle étape V4 par Formateur -> proposee/inactive, puis activation par Admin-Formateur
        $proposeRes = $this->actingAs($fx['formateur1User'])
            ->postJson(route('workflowValidationSessions.proposer'), [
                'code' => 'V4_' . $fx['uid'],
                'titre' => 'Vérification environnement Docker',
                'cible' => 'chapitre',
                'roles_autorises' => 'formateur,admin-formateur,root',
            ])
            ->assertStatus(201)
            ->assertJsonPath('data.statut_proposition', 'proposee')
            ->assertJsonPath('data.is_active', false);

        $proposedStep = WorkflowValidationSession::findOrFail((int) $proposeRes->json('data.id'));

        // Formateur ne peut pas activer
        try {
            $workflowService->activateStep($proposedStep, $fx['formateur1User']);
            $this->fail('Un formateur ne doit pas pouvoir activer une étape proposée.');
        } catch (BlException $e) {
            $this->assertNotEmpty($e->getMessage());
        }

        // Admin-Formateur active V4
        $activated = $workflowService->activateStep($proposedStep, $fx['adminFormateurUser']);
        $this->assertTrue((bool) $activated->is_active);
        $this->assertSame('active', $activated->statut_proposition);

        // Impossible de supprimer V1 (obligatoire)
        $v1Step = WorkflowValidationSession::where('code', 'V1')->firstOrFail();
        $this->actingAs($fx['adminFormateurUser']);
        try {
            $workflowService->destroy($v1Step->id);
            $this->fail('V1 obligatoire ne doit pas pouvoir être supprimée.');
        } catch (BlException $e) {
            $this->assertStringContainsString('V1', $e->getMessage());
        }

        // 9. Suivi Groupes : strictement basé sur AffectationProjet lié à une SessionFormation
        $projetHorsSession = Projet::create([
            'titre' => 'Projet Hors Session ' . $fx['uid'],
            'travail_a_faire' => 'Travail test',
            'critere_de_travail' => 'Critères test',
            'description' => 'Description test',
            'filiere_id' => $fx['filiere']->id,
            'groupe_id' => $fx['groupe']->id,
            'formateur_id' => $fx['formateur1']->id,
            'session_formation_id' => null,
            'reference' => 'PRJ-HS-' . $fx['uid'],
        ]);
        AffectationProjet::create([
            'projet_id' => $projetHorsSession->id,
            'groupe_id' => $fx['groupe']->id,
            'annee_formation_id' => $fx['annee']->id,
            'date_debut' => '2030-10-01 09:00:00',
            'date_fin' => '2030-10-15 17:00:00',
            'reference' => 'AFF-HS-' . $fx['uid'],
        ]);

        // Le projet hors session est ignoré : projet_en_cours = null, session_suivante = Session 1
        $suiviBeforeS1 = $suiviService->getGroupesSuiviData($fx['formateur1User'], $fx['annee']->id);
        $this->assertCount(1, $suiviBeforeS1['rows']);
        $this->assertNull($suiviBeforeS1['rows'][0]['projet_en_cours']);
        $this->assertSame($fx['session1']->id, $suiviBeforeS1['rows'][0]['session_suivante']['id']);

        // Maintenant on affecte un Projet lié à Session 1 -> projet_en_cours = Projet S1, session_suivante = Session 2
        $projetS1 = Projet::create([
            'titre' => 'Projet Session 1 ' . $fx['uid'],
            'travail_a_faire' => 'Travail test',
            'critere_de_travail' => 'Critères test',
            'description' => 'Description test',
            'filiere_id' => $fx['filiere']->id,
            'groupe_id' => $fx['groupe']->id,
            'formateur_id' => $fx['formateur1']->id,
            'session_formation_id' => $fx['session1']->id,
            'reference' => 'PRJ-S1-' . $fx['uid'],
        ]);
        AffectationProjet::create([
            'projet_id' => $projetS1->id,
            'groupe_id' => $fx['groupe']->id,
            'annee_formation_id' => $fx['annee']->id,
            'date_debut' => '2030-10-20 09:00:00',
            'date_fin' => '2030-11-05 17:00:00',
            'reference' => 'AFF-S1-' . $fx['uid'],
        ]);

        $suiviAfterS1 = $suiviService->getGroupesSuiviData($fx['formateur1User'], $fx['annee']->id);
        $this->assertSame($projetS1->id, $suiviAfterS1['rows'][0]['projet_en_cours']['id']);
        $this->assertSame($fx['session1']->id, $suiviAfterS1['rows'][0]['session_en_cours']['id']);
        $this->assertSame($fx['session2']->id, $suiviAfterS1['rows'][0]['session_suivante']['id']);

        // 10. La vue ActiveUI tutoriels-validation répond 200
        $this->actingAs($fx['adminFormateurUser'])
            ->get(route('sessionFormations.tutorielsValidation', ['sessionFormation' => $fx['session2']->id]))
            ->assertOk()
            ->assertSee('sessionTutorielsValidationPanel')
            ->assertSee('gapp:open-discussions');
    }
}
