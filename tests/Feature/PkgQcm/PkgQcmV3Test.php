<?php

namespace Tests\Feature\PkgQcm;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Modules\Core\Controllers\Base\CrudController;
use Modules\Core\Menus\MenuRegistry;
use Modules\Core\Services\Base3Service;
use Modules\PkgApprenants\Models\Apprenant;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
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

        // 1. Prompt IA + comptage + import JSON
        $this->actingAs($root)
            ->get(route('affectationQcmProjets.prompt', ['id' => $affectationQcmProjet->id]))
            ->assertOk()
            ->assertSee('iaPromptWorkspace', false);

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

        $this->actingAs($root)
            ->postJson(route('affectationQcmProjets.importIaProcess', ['id' => $affectationQcmProjet->id]), [
                'json_payload' => $jsonPayload,
            ])
            ->assertOk()
            ->assertJson([
                'success' => true,
                'count' => 1,
            ]);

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
