<?php

namespace Tests\Feature\PkgQcm;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Modules\Core\App\Exceptions\BlException;
use Modules\Core\Controllers\Base\CrudController;
use Modules\Core\Menus\MenuRegistry;
use Modules\Core\Services\Base3Service;
use Modules\PkgApprenants\Models\Apprenant;
use Modules\PkgApprenants\Models\Groupe;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgCreationProjet\Models\Projet;
use Modules\PkgFormation\Models\AnneeFormation;
use Modules\PkgFormation\Models\Filiere;
use Modules\PkgFormation\Models\Formateur;
use Modules\PkgQcm\Controllers\AffectationQcmProjetController;
use Modules\PkgQcm\Controllers\PropositionReponseController;
use Modules\PkgQcm\Controllers\QcmController;
use Modules\PkgQcm\Controllers\QuestionController;
use Modules\PkgQcm\Controllers\RealisationQcmController;
use Modules\PkgQcm\Controllers\ReponseQcmController;
use Modules\PkgQcm\Models\AffectationQcmProjet;
use Modules\PkgQcm\Models\Enums\QuestionTypeEnum;
use Modules\PkgQcm\Models\EtatRealisationQcm;
use Modules\PkgQcm\Models\PropositionReponse;
use Modules\PkgQcm\Models\Qcm;
use Modules\PkgQcm\Models\Question;
use Modules\PkgQcm\Models\RealisationQcm;
use Modules\PkgQcm\Services\AffectationQcmProjetService;
use Modules\PkgQcm\Services\PropositionReponseService;
use Modules\PkgQcm\Services\QcmService;
use Modules\PkgQcm\Services\QuestionService;
use Modules\PkgQcm\Services\RealisationQcmService;
use Modules\PkgQcm\Services\ReponseQcmService;
use Modules\PkgRealisationProjets\Models\AffectationProjet;
use Modules\PkgRealisationProjets\Services\AffectationProjetService;
use Tests\TestCase;

class PkgQcmV3Test extends TestCase
{
    use DatabaseTransactions;

    public function createApplication()
    {
        $app = parent::createApplication();

        if (!Schema::hasTable('qcms') || !Schema::hasTable('users')) {
            config(['database.connections.mysql.database' => env('TEST_MIGRATED_DB', 'solicode_2026')]);
            DB::purge('mysql');
        }

        return $app;
    }

    public function test_architecture_v3_and_business_only_etat(): void
    {
        $controllers = [
            PropositionReponseController::class => 'embedded_crud',
            ReponseQcmController::class => 'embedded_crud',
            AffectationQcmProjetController::class => 'embedded_crud',
            QuestionController::class => 'full_crud',
            RealisationQcmController::class => 'full_crud',
            QcmController::class => 'full_crud',
        ];

        foreach ($controllers as $controllerClass => $expectedMode) {
            $this->assertTrue(is_subclass_of($controllerClass, CrudController::class), "{$controllerClass} doit étendre CrudController");
            $this->assertSame($expectedMode, $controllerClass::GAPP_GENERATION_MODE);
        }

        foreach ([
            PropositionReponseService::class,
            ReponseQcmService::class,
            AffectationQcmProjetService::class,
            QuestionService::class,
            RealisationQcmService::class,
            QcmService::class,
        ] as $serviceClass) {
            $this->assertTrue(is_subclass_of($serviceClass, Base3Service::class), "{$serviceClass} doit étendre Base3Service");
        }

        $this->assertFalse(Route::has('etatRealisationQcms.index'), 'etatRealisationQcms.index doit être supprimée (business_only)');
        $this->assertTrue(Route::has('affectationQcmProjets.prompt'));
        $this->assertTrue(Route::has('affectationQcmProjets.importIaProcess'));
        $this->assertTrue(Route::has('affectationQcmProjets.getQuestionsCount'));
        $this->assertTrue(Route::has('realisationQcms.initQcm'));
        $this->assertTrue(Route::has('passerQcm.index'));

        $serviceFiles = glob(base_path('modules/PkgQcm/Services/*.php')) ?: [];
        $traitFiles = glob(base_path('modules/PkgQcm/Services/Traits/*/*.php')) ?: [];
        foreach (array_merge($serviceFiles, $traitFiles) as $file) {
            $content = file_get_contents($file) ?: '';
            $lines = count(file($file) ?: []);
            $this->assertLessThan(300, $lines, "{$file} dépasse 300 lignes ({$lines})");
            $this->assertDoesNotMatchRegularExpression('/\$this->(viewState|sessionState)/', $content, "{$file} ne doit plus utiliser *State");
        }

        // Vérification MenuRegistry Formateur & Apprenant
        $formateurRoutes = collect(MenuRegistry::formateurMenu())->pluck('route_name')->all();
        $apprenantRoutes = collect(MenuRegistry::apprenantMenu())->pluck('route_name')->all();
        $this->assertContains('qcms.index', $formateurRoutes);
        $this->assertContains('questions.index', $formateurRoutes);
        $this->assertContains('realisationQcms.index', $formateurRoutes);
        $this->assertContains('realisationQcms.index', $apprenantRoutes);
    }

    public function test_all_v3_routes_and_parents_render_active_ui_and_json_for_root(): void
    {
        if (!Schema::hasTable('qcms') || !Schema::hasTable('users')) {
            $this->markTestSkipped('Base de test non migrée pour PkgQcm.');
        }

        $root = $this->createUserWithRole('root');

        foreach ([
            'qcms.index',
            'questions.index',
            'realisationQcms.index',
            'propositionReponses.index',
            'affectationQcmProjets.index',
            'reponseQcms.index',
            'apprenants.index',
            'affectationProjets.index',
            'formateurs.index',
            'uniteApprentissages.index',
            'sysColors.index',
        ] as $routeName) {
            $response = $this->actingAs($root)->get(route($routeName));
            $response->assertOk();
            $response->assertSee('gapp-ui-context', false);

            $this->actingAs($root)
                ->getJson(route($routeName))
                ->assertOk()
                ->assertJsonStructure(['data', 'meta']);
        }
    }

    public function test_qcm_ia_prompt_import_passation_and_init_qcm_workflow(): void
    {
        if (!Schema::hasTable('qcms') || !Schema::hasTable('realisation_qcms')) {
            $this->markTestSkipped('Tables PkgQcm absentes.');
        }

        $root = $this->createUserWithRole('root');
        $formateur = Formateur::first();
        $affectationProjet = AffectationProjet::first();
        $apprenant = Apprenant::whereNotNull('user_id')->first() ?? Apprenant::first();

        if (!$formateur || !$affectationProjet || !$apprenant) {
            $this->markTestSkipped('Données minimales Formateur/AffectationProjet/Apprenant absentes.');
        }

        $qcm = Qcm::create([
            'reference' => 'QCM-TEST-' . Str::upper(Str::random(6)),
            'titre' => 'QCM Test V3',
            'duree_minutes' => 15,
            'is_duree_limitee' => true,
            'is_publie' => true,
            'formateur_id' => $formateur->id,
        ]);

        $affectationQcmProjet = AffectationQcmProjet::create([
            'reference' => 'AQP-TEST-' . Str::upper(Str::random(6)),
            'qcm_id' => $qcm->id,
            'affectation_projet_id' => $affectationProjet->id,
            'date_affectation' => now()->subMinute(),
            'saise_automatique_note_qcm' => false,
        ]);

        // 1. Prompt IA en modale (index AffectationQcmProjet + Edit QCM + promptData JSON + import JSON + questions modal endpoint)
        $indexAffHtml = $this->actingAs($root)
            ->get(route('affectationQcmProjets.index'))
            ->assertOk()
            ->getContent();
        $this->assertStringContainsString('pkgqcm-open-ia-prompt', $indexAffHtml);
        $this->assertStringContainsString('ia-prompt-modal', $indexAffHtml);
        $this->assertStringContainsString('ia-questions-preview', $indexAffHtml);

        $indexQcmHtml = $this->actingAs($root)
            ->get(route('qcms.index'))
            ->assertOk()
            ->getContent();
        $this->assertStringContainsString('pkgqcm-open-ia-prompt', $indexQcmHtml);
        $this->assertStringContainsString('ia-prompt-modal', $indexQcmHtml);

        $this->actingAs($root)
            ->get(route('affectationQcmProjets.prompt', ['id' => $affectationQcmProjet->id]))
            ->assertOk()
            ->assertSee('iaPromptWorkspace', false);

        $this->actingAs($root)
            ->getJson(route('affectationQcmProjets.promptData', ['id' => $affectationQcmProjet->id]))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('affectation.id', $affectationQcmProjet->id)
            ->assertJsonStructure(['affectation', 'uas', 'counts', 'total_questions', 'questions_by_ua', 'urls']);

        $this->actingAs($root)
            ->getJson(route('affectationQcmProjets.getQuestionsCount', ['id' => $affectationQcmProjet->id]))
            ->assertOk();

        $jsonPayload = json_encode([
            [
                'question' => 'Combien font 2 + 2 ?',
                'reponses' => ['3', '4', '5', '6'],
                'bonneReponse' => 2,
                'points' => 2,
            ],
        ]);

        $importRes = $this->actingAs($root)
            ->postJson(route('affectationQcmProjets.importIaProcess', ['id' => $affectationQcmProjet->id]), [
                'json_payload' => $jsonPayload,
            ])
            ->assertOk()
            ->assertJson([
                'success' => true,
                'count' => 1,
            ]);
        $this->assertNotEmpty($importRes->json('created_question_ids'));
        $this->assertSame(1, $importRes->json('total_questions'));

        // Consultation en modale des questions déjà posées par JSON
        $questionsRes = $this->actingAs($root)
            ->getJson(route('affectationQcmProjets.questions', ['id' => $affectationQcmProjet->id]))
            ->assertOk()
            ->assertJsonPath('success', true);
        $this->assertCount(1, $questionsRes->json('questions'));
        $this->assertSame('Combien font 2 + 2 ?', $questionsRes->json('questions.0.enonce'));
        $this->assertCount(4, $questionsRes->json('questions.0.proposition_reponses'));

        $question = Question::where('qcm_id', $qcm->id)->first();
        $this->assertNotNull($question);
        $this->assertSame(QuestionTypeEnum::CHOIX_UNIQUE, $question->type);
        $bonneProp = PropositionReponse::where('question_id', $question->id)
            ->where('is_correcte', true)
            ->first();
        $this->assertNotNull($bonneProp);

        // 2. Passation PkgPasserQcm & calcul note + initQcm
        $etatAFaire = EtatRealisationQcm::where('reference', 'A_FAIRE')->first();
        $realisationQcm = RealisationQcm::create([
            'reference' => 'RQCM-TEST-' . Str::upper(Str::random(6)),
            'affectation_qcm_projet_id' => $affectationQcmProjet->id,
            'qcm_id' => $qcm->id,
            'apprenant_id' => $apprenant->id,
            'etat_realisation_qcm_id' => $etatAFaire?->id,
        ]);

        /** @var RealisationQcmService $realisationService */
        $realisationService = app(RealisationQcmService::class);
        $realisationService->demarrerQcm($realisationQcm);
        $realisationService->sauvegarderReponses($realisationQcm, [
            $question->id => [$bonneProp->id],
        ]);
        $realisationService->soumettreQcm($realisationQcm);

        $realisationQcm->refresh();
        $this->assertSame(2.0, (float) $realisationQcm->note_obtenu);
        $this->assertNotNull($realisationQcm->date_soumission);

        // Réinitialisation AJAX
        $this->actingAs($root)
            ->getJson(route('realisationQcms.initQcm', ['id' => $realisationQcm->id]), [
                'X-Requested-With' => 'XMLHttpRequest',
            ])
            ->assertOk();

        $realisationQcm->refresh();
        $this->assertNull($realisationQcm->note_obtenu);
        $this->assertNull($realisationQcm->date_soumission);
        $this->assertCount(0, $realisationQcm->reponseQcms);

        // 3. Passation HTTP PkgPasserQcm côté apprenant + allQuery scope
        if ($apprenant->user) {
            $apprenant->user->givePermissionTo(['passer-qcm', 'index-realisationQcm']);
            $this->actingAs($apprenant->user)
                ->get(route('passerQcm.index', ['realisation_qcm_id' => $realisationQcm->id]))
                ->assertOk();

            $this->actingAs($apprenant->user)
                ->post(route('passerQcm.start', ['realisation_qcm_id' => $realisationQcm->id]))
                ->assertRedirect(route('passerQcm.index', $realisationQcm->id));

            $visibleIds = $realisationService->allQuery()->pluck('id')->all();
            $this->assertContains($realisationQcm->id, $visibleIds);
        }
    }

    public function test_question_enum_serialization_and_formateur_ownership_and_realisation_metadata(): void
    {
        if (!Schema::hasTable('qcms') || !Schema::hasTable('questions') || !Schema::hasTable('realisation_qcms')) {
            $this->markTestSkipped('Tables PkgQcm absentes.');
        }

        $root = $this->createUserWithRole('root');
        $formateurUserA = $this->createUserWithRole(Role::FORMATEUR_ROLE);
        $formateurUserB = $this->createUserWithRole(Role::FORMATEUR_ROLE);
        $formateurUserA->givePermissionTo(['index-question', 'index-affectationQcmProjet', 'index-reponseQcm', 'index-realisationQcm']);
        $formateurUserB->givePermissionTo(['index-question', 'index-affectationQcmProjet', 'index-reponseQcm', 'index-realisationQcm']);

        $suffix = Str::upper(Str::random(6));
        $formateurA = Formateur::create([
            'nom' => 'FormA',
            'prenom' => 'Test',
            'matricule' => 'MAT-A-' . $suffix,
            'user_id' => $formateurUserA->id,
            'reference' => 'FRM-A-' . $suffix,
        ]);
        $formateurB = Formateur::create([
            'nom' => 'FormB',
            'prenom' => 'Test',
            'matricule' => 'MAT-B-' . $suffix,
            'user_id' => $formateurUserB->id,
            'reference' => 'FRM-B-' . $suffix,
        ]);

        $qcmA = Qcm::create([
            'reference' => 'QCM-A-' . $suffix,
            'titre' => 'QCM Formateur A ' . $suffix,
            'is_publie' => true,
            'formateur_id' => $formateurA->id,
        ]);
        $qcmB = Qcm::create([
            'reference' => 'QCM-B-' . $suffix,
            'titre' => 'QCM Formateur B ' . $suffix,
            'is_publie' => true,
            'formateur_id' => $formateurB->id,
        ]);

        $questionA = Question::create([
            'reference' => 'QST-A-' . $suffix,
            'ordre' => 1,
            'enonce' => 'Question Vrai/Faux A',
            'type' => QuestionTypeEnum::VRAI_FAUX,
            'is_actif' => true,
            'bareme' => 2,
            'qcm_id' => $qcmA->id,
        ]);
        $questionA->propositionReponses()->create([
            'libelle' => 'Vrai',
            'is_correcte' => true,
        ]);

        $questionB = Question::create([
            'reference' => 'QST-B-' . $suffix,
            'ordre' => 1,
            'enonce' => 'Question B isolée',
            'type' => QuestionTypeEnum::CHOIX_UNIQUE,
            'is_actif' => true,
            'bareme' => 1,
            'qcm_id' => $qcmB->id,
        ]);

        // 1. Aucune erreur 500 Enum QuestionTypeEnum sur HTML + JSON
        $this->actingAs($root)->get(route('questions.index'))->assertOk();
        $this->actingAs($formateurUserA)->get(route('questions.index'))->assertOk();

        $jsonFormateurA = $this->actingAs($formateurUserA)
            ->getJson(route('questions.index'))
            ->assertOk();
        $itemsA = collect($jsonFormateurA->json('data'));
        $this->assertTrue($itemsA->contains('id', $questionA->id));
        $this->assertFalse($itemsA->contains('id', $questionB->id), 'Question d un autre formateur doit être masquée');

        $serializedA = $itemsA->firstWhere('id', $questionA->id);
        $this->assertSame('Vrai/Faux', $serializedA['type']);
        $this->assertSame('Vrai / Faux', $serializedA['label']);
        $this->assertSame('Vrai / Faux', $serializedA['type_label']);
        $this->assertSame(1, $serializedA['proposition_reponses_count']);

        // 2. AffectationQcmProjet cloisonnée par formateur
        $affectationProjet = AffectationProjet::with(['projet', 'groupe'])->first();
        if ($affectationProjet) {
            $affA = AffectationQcmProjet::create([
                'reference' => 'AQP-A-' . $suffix,
                'qcm_id' => $qcmA->id,
                'affectation_projet_id' => $affectationProjet->id,
                'date_affectation' => now()->subMinute(),
            ]);
            $affB = AffectationQcmProjet::create([
                'reference' => 'AQP-B-' . $suffix,
                'qcm_id' => $qcmB->id,
                'affectation_projet_id' => $affectationProjet->id,
                'date_affectation' => now()->subMinute(),
            ]);

            $affIdsA = collect($this->actingAs($formateurUserA)->getJson(route('affectationQcmProjets.index'))->assertOk()->json('data'))
                ->pluck('id')
                ->all();
            $this->assertContains($affA->id, $affIdsA);
            $this->assertNotContains($affB->id, $affIdsA);

            // 3. RealisationQcm sans questions en base => note_bareme=0, nom complet + affectation_label exposés
            $qcmHistorique = Qcm::create([
                'reference' => 'QCM-HIST-' . $suffix,
                'titre' => 'QCM Historique ' . $suffix,
                'is_publie' => true,
                'formateur_id' => $formateurA->id,
            ]);
            $affHist = AffectationQcmProjet::create([
                'reference' => 'AQP-HIST-' . $suffix,
                'qcm_id' => $qcmHistorique->id,
                'affectation_projet_id' => $affectationProjet->id,
                'date_affectation' => now()->subMinute(),
            ]);
            $apprenant = Apprenant::first();
            if ($apprenant) {
                $realHist = RealisationQcm::create([
                    'reference' => 'RQCM-HIST-' . $suffix,
                    'affectation_qcm_projet_id' => $affHist->id,
                    'qcm_id' => $qcmHistorique->id,
                    'apprenant_id' => $apprenant->id,
                    'note_obtenu' => 35,
                ]);
                $serializedHist = app(RealisationQcmService::class)->serializeItem(
                    $realHist->fresh(['affectationQcmProjet.affectationProjet.projet', 'affectationQcmProjet.affectationProjet.groupe', 'qcm.questions', 'apprenant', 'etatRealisationQcm'])
                );
                $this->assertSame(0.0, (float) $serializedHist['note_bareme']);
                $this->assertSame(35.0, (float) $serializedHist['note_obtenu']);
                $this->assertSame(
                    trim(($apprenant->nom ?? '') . ' ' . ($apprenant->prenom ?? '')),
                    $serializedHist['apprenant_nom_complet']
                );
                $this->assertNotEmpty($serializedHist['affectation_label']);
            }
        }
    }

    public function test_qcm_integrity_guards_preserve_historical_notes_and_block_cascade_deletes(): void
    {
        if (!Schema::hasTable('qcms') || !Schema::hasTable('questions') || !Schema::hasTable('reponse_qcms')) {
            $this->markTestSkipped('Tables PkgQcm absentes.');
        }

        $root = $this->createUserWithRole('root');
        $formateurUserA = $this->createUserWithRole(Role::FORMATEUR_ROLE);
        $formateurUserB = $this->createUserWithRole(Role::FORMATEUR_ROLE);
        $formateurUserA->givePermissionTo(['index-propositionReponse', 'destroy-question']);
        $formateurUserB->givePermissionTo(['index-propositionReponse', 'destroy-question']);

        $suffix = Str::upper(Str::random(6));
        $formateurA = Formateur::create([
            'nom' => 'IntegA',
            'prenom' => 'Test',
            'matricule' => 'MAT-IA-' . $suffix,
            'user_id' => $formateurUserA->id,
            'reference' => 'FRM-IA-' . $suffix,
        ]);
        $formateurB = Formateur::create([
            'nom' => 'IntegB',
            'prenom' => 'Test',
            'matricule' => 'MAT-IB-' . $suffix,
            'user_id' => $formateurUserB->id,
            'reference' => 'FRM-IB-' . $suffix,
        ]);

        $qcmVide = Qcm::create([
            'reference' => 'QCM-VIDE-' . $suffix,
            'titre' => 'QCM Vide ' . $suffix,
            'is_publie' => false,
            'formateur_id' => $formateurA->id,
        ]);

        // 1. Impossible de publier un QCM sans question active
        try {
            $this->actingAs($formateurUserA);
            app(QcmService::class)->update($qcmVide->id, ['is_publie' => true]);
            $this->fail('Publication d un QCM vide doit lever BlException');
        } catch (BlException $e) {
            $this->assertStringContainsString('aucune question active', $e->getMessage());
        }

        // 2. Conservation de la note historique quand QCM sans question passe à VALIDE
        $affectationProjet = AffectationProjet::first();
        $apprenant = Apprenant::first();
        if ($affectationProjet && $apprenant) {
            $affVide = AffectationQcmProjet::create([
                'reference' => 'AQP-V-' . $suffix,
                'qcm_id' => $qcmVide->id,
                'affectation_projet_id' => $affectationProjet->id,
                'date_affectation' => now()->subMinute(),
            ]);
            $etatSoumis = EtatRealisationQcm::where('reference', 'SOUMIS')->first();
            $etatValide = EtatRealisationQcm::where('reference', 'VALIDE')->first();

            $realHist = RealisationQcm::create([
                'reference' => 'RQ-H-' . $suffix,
                'affectation_qcm_projet_id' => $affVide->id,
                'qcm_id' => $qcmVide->id,
                'apprenant_id' => $apprenant->id,
                'etat_realisation_qcm_id' => $etatSoumis?->id,
                'note_obtenu' => 35,
            ]);

            // 2a. demarrerQcm bloqué si 0 question active
            $realNeuve = RealisationQcm::create([
                'reference' => 'RQ-N-' . $suffix,
                'affectation_qcm_projet_id' => $affVide->id,
                'qcm_id' => $qcmVide->id,
                'apprenant_id' => $apprenant->id,
            ]);
            try {
                app(RealisationQcmService::class)->demarrerQcm($realNeuve);
                $this->fail('demarrerQcm sur QCM sans question doit lever BlException');
            } catch (BlException $e) {
                $this->assertStringContainsString('aucune question active', $e->getMessage());
            }

            // 2b. Validation préserve note_obtenu = 35 au lieu d'écraser par 0
            if ($etatValide) {
                $this->actingAs($root);
                app(RealisationQcmService::class)->update($realHist->id, [
                    'etat_realisation_qcm_id' => $etatValide->id,
                ]);
                $this->assertSame(35.0, (float) $realHist->fresh()->note_obtenu);
            }
        }

        // 3. Question / Proposition / QCM avec réponses : suppression bloquée + PropositionReponse cloisonnée
        $qcmActif = Qcm::create([
            'reference' => 'QCM-ACT-' . $suffix,
            'titre' => 'QCM Actif ' . $suffix,
            'is_publie' => true,
            'formateur_id' => $formateurA->id,
        ]);
        $qcmAutre = Qcm::create([
            'reference' => 'QCM-AUT-' . $suffix,
            'titre' => 'QCM Autre ' . $suffix,
            'is_publie' => true,
            'formateur_id' => $formateurB->id,
        ]);

        $questionA = Question::create([
            'reference' => 'QST-IA-' . $suffix,
            'ordre' => 1,
            'enonce' => 'Question verrouillée A',
            'type' => QuestionTypeEnum::CHOIX_UNIQUE,
            'is_actif' => true,
            'bareme' => 2,
            'qcm_id' => $qcmActif->id,
        ]);
        $propA = $questionA->propositionReponses()->create([
            'libelle' => 'Prop A',
            'is_correcte' => true,
        ]);

        $questionB = Question::create([
            'reference' => 'QST-IB-' . $suffix,
            'ordre' => 1,
            'enonce' => 'Question B cloisonnée',
            'type' => QuestionTypeEnum::CHOIX_UNIQUE,
            'is_actif' => true,
            'bareme' => 1,
            'qcm_id' => $qcmAutre->id,
        ]);
        $propB = $questionB->propositionReponses()->create([
            'libelle' => 'Prop B',
            'is_correcte' => true,
        ]);

        // Formateur A ne voit que propA et pas propB
        $propIdsA = collect($this->actingAs($formateurUserA)->getJson(route('propositionReponses.index'))->assertOk()->json('data'))
            ->pluck('id')
            ->all();
        $this->assertContains($propA->id, $propIdsA);
        $this->assertNotContains($propB->id, $propIdsA);

        if ($affectationProjet && $apprenant) {
            $affActif = AffectationQcmProjet::create([
                'reference' => 'AQP-ACT-' . $suffix,
                'qcm_id' => $qcmActif->id,
                'affectation_projet_id' => $affectationProjet->id,
                'date_affectation' => now()->subMinute(),
            ]);
            $realAvecRep = RealisationQcm::create([
                'reference' => 'RQ-REP-' . $suffix,
                'affectation_qcm_projet_id' => $affActif->id,
                'qcm_id' => $qcmActif->id,
                'apprenant_id' => $apprenant->id,
                'date_debut' => now(),
            ]);

            $realService = app(RealisationQcmService::class);
            $realService->sauvegarderReponses($realAvecRep, [$questionA->id => [$propA->id]]);

            $this->actingAs($root);
            foreach ([
                [QuestionService::class, $questionA->id],
                [PropositionReponseService::class, $propA->id],
                [QcmService::class, $qcmActif->id],
            ] as [$svcClass, $targetId]) {
                try {
                    app($svcClass)->destroy($targetId);
                    $this->fail("{$svcClass}::destroy doit lever BlException quand des réponses existent");
                } catch (BlException) {
                    $this->assertTrue(true);
                }
            }

            // initQcm continue de fonctionner normalement
            $realService->initQcm($realAvecRep->id);
            $this->assertCount(0, $realAvecRep->fresh()->reponseQcms);
        }
    }

    public function test_scope_data_in_edit_context_filters_affectation_projets_by_qcm_formateur(): void
    {
        if (!Schema::hasTable('qcms') || !Schema::hasTable('affectation_projets')) {
            $this->markTestSkipped('Tables PkgQcm/PkgRealisationProjets absentes.');
        }

        // 1. Attributs scopeDataInEditContext générés nativement par gapp3 dans affectationQcmProjet/_fields.blade.php
        $fieldsSource = file_get_contents(base_path('modules/PkgQcm/resources/views/affectationQcmProjet/_fields.blade.php')) ?: '';
        $this->assertStringContainsString('data-scope-edit-source-field="qcm_id"', $fieldsSource);
        $this->assertStringContainsString("route('affectationProjets.getData')", $fieldsSource);
        $this->assertStringContainsString('data-scope-edit-filter="qcm_id"', $fieldsSource);

        // 2. Créer deux formateurs distincts avec chacun son Projet + AffectationProjet (autonome)
        $suffix = Str::upper(Str::random(6));
        $formateurUserA = $this->createUserWithRole(Role::FORMATEUR_ROLE);
        $formateurUserB = $this->createUserWithRole(Role::FORMATEUR_ROLE);
        $formateurA = Formateur::create([
            'nom' => 'ScopeA',
            'prenom' => 'Test',
            'matricule' => 'MAT-SA-' . $suffix,
            'user_id' => $formateurUserA->id,
            'reference' => 'FRM-SA-' . $suffix,
        ]);
        $formateurB = Formateur::create([
            'nom' => 'ScopeB',
            'prenom' => 'Test',
            'matricule' => 'MAT-SB-' . $suffix,
            'user_id' => $formateurUserB->id,
            'reference' => 'FRM-SB-' . $suffix,
        ]);

        $filiere = Filiere::first() ?? Filiere::create([
            'code' => 'FIL-SCP-' . $suffix,
            'nom' => 'Filière Scope ' . $suffix,
            'reference' => 'fil-scp-' . $suffix,
        ]);
        $annee = AnneeFormation::first() ?? AnneeFormation::create([
            'titre' => '2026-2027-' . $suffix,
            'date_debut' => now()->startOfYear(),
            'date_fin' => now()->endOfYear(),
            'reference' => 'af-scp-' . $suffix,
        ]);
        $groupe = Groupe::first() ?? Groupe::create([
            'code' => 'GRP-SCP-' . $suffix,
            'nom' => 'Groupe Scope ' . $suffix,
            'filiere_id' => $filiere->id,
            'annee_formation_id' => $annee->id,
            'reference' => 'grp-scp-' . $suffix,
        ]);

        $projetA = Projet::withoutEvents(static fn () => Projet::create([
            'titre' => 'Projet Scope A ' . $suffix,
            'travail_a_faire' => '<p>A</p>',
            'critere_de_travail' => '<p>A</p>',
            'filiere_id' => $filiere->id,
            'groupe_id' => $groupe->id,
            'formateur_id' => $formateurA->id,
            'reference' => 'proj-sa-' . $suffix,
        ]));
        $projetB = Projet::withoutEvents(static fn () => Projet::create([
            'titre' => 'Projet Scope B ' . $suffix,
            'travail_a_faire' => '<p>B</p>',
            'critere_de_travail' => '<p>B</p>',
            'filiere_id' => $filiere->id,
            'groupe_id' => $groupe->id,
            'formateur_id' => $formateurB->id,
            'reference' => 'proj-sb-' . $suffix,
        ]));

        $affA = AffectationProjet::withoutEvents(static fn () => AffectationProjet::create([
            'projet_id' => $projetA->id,
            'groupe_id' => $groupe->id,
            'annee_formation_id' => $annee->id,
            'date_debut' => now()->format('Y-m-d H:i:s'),
            'date_fin' => now()->addDays(7)->format('Y-m-d H:i:s'),
            'seuil_blocage_minutes' => 30,
            'seuil_live_coding' => 50,
            'reference' => 'aff-sa-' . $suffix,
        ]));
        $affB = AffectationProjet::withoutEvents(static fn () => AffectationProjet::create([
            'projet_id' => $projetB->id,
            'groupe_id' => $groupe->id,
            'annee_formation_id' => $annee->id,
            'date_debut' => now()->format('Y-m-d H:i:s'),
            'date_fin' => now()->addDays(7)->format('Y-m-d H:i:s'),
            'seuil_blocage_minutes' => 30,
            'seuil_live_coding' => 50,
            'reference' => 'aff-sb-' . $suffix,
        ]));

        $qcmA = Qcm::create([
            'reference' => 'QCM-SCP-' . $suffix,
            'titre' => 'QCM Scope ' . $suffix,
            'is_publie' => true,
            'formateur_id' => $formateurA->id,
        ]);

        // 3. allForSelect() cloisonne AffectationProjet au formateur connecté
        $this->actingAs($formateurUserA);
        $selectIdsA = app(AffectationProjetService::class)->allForSelect()->pluck('id')->all();
        $this->assertContains($affA->id, $selectIdsA);
        $this->assertNotContains($affB->id, $selectIdsA);

        // 4. GET /affectationProjets/getData?filter=qcm_id&value=<qcmA> filtre même en tant que root
        $root = $this->createUserWithRole('root');
        $getDataIds = collect($this->actingAs($root)
            ->getJson(route('affectationProjets.getData', ['filter' => 'qcm_id', 'value' => $qcmA->id]))
            ->assertOk()
            ->json())
            ->pluck('id')
            ->all();
        $this->assertContains($affA->id, $getDataIds);
        $this->assertNotContains($affB->id, $getDataIds);

        // 5. Validation serveur BlException si QCM formateur A lié à AffectationProjet formateur B
        try {
            app(AffectationQcmProjetService::class)->create([
                'reference' => 'AQP-X-' . $suffix,
                'qcm_id' => $qcmA->id,
                'affectation_projet_id' => $affB->id,
                'date_affectation' => now(),
            ]);
            $this->fail('AffectationQcmProjet inter-formateurs doit lever BlException');
        } catch (BlException $e) {
            $this->assertStringContainsString('formateur de ce QCM', $e->getMessage());
        }

        // 6. Création valide pour le même formateur
        $created = app(AffectationQcmProjetService::class)->create([
            'reference' => 'AQP-OK-' . $suffix,
            'qcm_id' => $qcmA->id,
            'affectation_projet_id' => $affA->id,
            'date_affectation' => now(),
        ]);
        $this->assertNotNull($created->id);

        // 7. Sérialisation toString et formatDisplayValues pour affectationProjet (displayField = id)
        $service = app(AffectationQcmProjetService::class);
        $serialized = $service->serializeItem($created->fresh(['qcm', 'affectationProjet.projet', 'affectationProjet.groupe']));
        $this->assertSame(trim((string) $affA), $serialized['affectationProjet_toString'] ?? null);
        $display = $service->formatDisplayValues($created, ['affectation_projet_id']);
        $this->assertSame(trim((string) $affA), $display['affectation_projet_id']['text'] ?? null);

        // 8. Options inline de affectation_projet_id affichent le libellé métier et non l'ID brut
        $metaResp = $this->actingAs($root)
            ->getJson(route('affectationQcmProjets.field.meta', ['id' => $created->id, 'field' => 'affectation_projet_id']))
            ->assertOk()
            ->json();
        $optionA = collect($metaResp['options'] ?? [])->firstWhere('value', (string) $affA->id);
        $this->assertNotNull($optionA);
        $this->assertSame(trim((string) $affA), $optionA['label'] ?? null);
    }

    public function test_realisation_qcm_table_uses_native_gapp_with_note_obtenu_partial_and_actions(): void
    {
        if (!Schema::hasTable('realisation_qcms') || !Schema::hasTable('users')) {
            $this->markTestSkipped('Tables PkgQcm absentes.');
        }

        $customTablePath = base_path('modules/PkgQcm/resources/views/realisationQcm/custom/_table.blade.php');
        $affCustomTablePath = base_path('modules/PkgQcm/resources/views/affectationQcmProjet/custom/_table.blade.php');
        $notePartialPath = base_path('modules/PkgQcm/resources/views/realisationQcm/custom/columns/note_obtenu.blade.php');

        $this->assertFileExists($customTablePath);
        $this->assertFileExists($affCustomTablePath);
        $this->assertFileExists($notePartialPath);

        $customTableContent = trim(file_get_contents($customTablePath) ?: '');
        $this->assertSame("@extends('PkgQcm::realisationQcm._table')", $customTableContent);

        $affCustomTableContent = trim(file_get_contents($affCustomTablePath) ?: '');
        $this->assertStringStartsWith("@extends('PkgQcm::affectationQcmProjet._table')", $affCustomTableContent);
        $this->assertStringContainsString("@section('affectationQcmProjet-actions-secondary')", $affCustomTableContent);
        $this->assertStringContainsString('pkgqcm-open-ia-prompt', $affCustomTableContent);

        $notePartialContent = file_get_contents($notePartialPath) ?: '';
        $this->assertStringContainsString('auto_note_details', $notePartialContent);
        $this->assertStringContainsString('note_bareme', $notePartialContent);

        $root = $this->createUserWithRole('root');
        $html = $this->actingAs($root)
            ->get(route('realisationQcms.index'))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('auto_note_details', $html);
        $this->assertStringContainsString('note_bareme', $html);
        $this->assertStringContainsString('Passer le QCM', $html);
        $this->assertStringContainsString('Initialiser le QCM', $html);

        $affHtml = $this->actingAs($root)
            ->get(route('affectationQcmProjets.index'))
            ->assertOk()
            ->getContent();
        $this->assertStringContainsString('Générer un prompt IA', $affHtml);
        $this->assertStringContainsString('pkgqcm-open-ia-prompt', $affHtml);
        $this->assertStringContainsString('ia-prompt-modal', $affHtml);
        $this->assertStringContainsString('ia-questions-preview', $affHtml);
        $this->assertStringContainsString('/prompt-data', $affHtml);

        $qcmHtml = $this->actingAs($root)
            ->get(route('qcms.index'))
            ->assertOk()
            ->getContent();
        $this->assertStringContainsString('Générer un prompt IA', $qcmHtml);
        $this->assertStringContainsString('pkgqcm-open-ia-prompt', $qcmHtml);

        $questionCustomPath = base_path('modules/PkgQcm/resources/views/question/custom/_table.blade.php');
        $this->assertSame("@extends('PkgQcm::question._table')", trim(file_get_contents($questionCustomPath) ?: ''));

        $questionHtml = $this->actingAs($root)
            ->get(route('questions.index'))
            ->assertOk()
            ->getContent();
        $this->assertStringContainsString('proposition_reponses_count', $questionHtml);
        $this->assertStringContainsString('type_label', $questionHtml);
    }

    private function createUserWithRole(string $roleName): User
    {
        $uid = Str::lower(Str::random(6));
        $role = Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'web'], ['reference' => $roleName]);
        $user = User::create([
            'name' => 'Test ' . ucfirst($roleName) . ' ' . $uid,
            'email' => "test-qcm-{$roleName}-{$uid}@example.test",
            'password' => Hash::make('password'),
            'reference' => 'USR-QCM-' . strtoupper($uid),
            'must_change_password' => false,
        ]);
        $user->assignRole($role);

        return $user;
    }
}
