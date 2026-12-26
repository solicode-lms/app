<?php

namespace Tests\Feature\PkgEvaluateurs\Mvp;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Modules\Core\Menus\MenuRegistry;
use Modules\PkgApprenants\Models\Apprenant;
use Modules\PkgApprenants\Models\Groupe;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgCreationProjet\Models\Projet;
use Modules\PkgCreationTache\Models\Tache;
use Modules\PkgEvaluateurs\Models\EtatEvaluationProjet;
use Modules\PkgEvaluateurs\Models\Evaluateur;
use Modules\PkgEvaluateurs\Models\EvaluationRealisationProjet;
use Modules\PkgEvaluateurs\Models\EvaluationRealisationTache;
use Modules\PkgEvaluateurs\Services\EvaluateurService;
use Modules\PkgEvaluateurs\Services\EvaluationRealisationProjetService;
use Modules\PkgEvaluateurs\Services\EvaluationRealisationTacheService;
use Modules\PkgFormation\Models\AnneeFormation;
use Modules\PkgFormation\Models\Filiere;
use Modules\PkgFormation\Models\Formateur;
use Modules\PkgRealisationProjets\Models\AffectationProjet;
use Modules\PkgRealisationProjets\Models\EtatsRealisationProjet;
use Modules\PkgRealisationProjets\Models\RealisationProjet;
use Modules\PkgRealisationTache\Models\EtatRealisationTache;
use Modules\PkgRealisationTache\Models\RealisationTache;
use Modules\PkgRealisationTache\Models\TacheAffectation;
use Tests\TestCase;

class EvaluationProjetEtTacheTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        $this->afterApplicationCreated(function () {
            try {
                if (
                    !Schema::hasTable('evaluation_realisation_projets')
                    || !Schema::hasTable('evaluation_realisation_taches')
                    || !Filiere::query()->exists()
                ) {
                    config(['database.connections.mysql.database' => env('TEST_MIGRATED_DB', 'solicode_2026')]);
                    DB::purge('mysql');
                }
            } catch (\Throwable) {
                config(['database.connections.mysql.database' => env('TEST_MIGRATED_DB', 'solicode_2026')]);
                DB::purge('mysql');
            }
        });

        parent::setUp();

        if (!Schema::hasTable('evaluation_realisation_projets') || !Schema::hasTable('evaluateurs')) {
            $this->markTestSkipped('Les tables PkgEvaluateurs ne sont pas migrées.');
        }
    }

    private function createRootUser(): User
    {
        $uid = Str::lower(Str::random(8));
        $role = Role::firstOrCreate(['name' => 'root', 'guard_name' => 'web'], ['reference' => 'root']);
        $user = User::create([
            'name' => 'Root Eval ' . $uid,
            'email' => "root_eval_{$uid}@solicode.test",
            'password' => Hash::make('password'),
            'reference' => 'root_eval_' . $uid,
            'must_change_password' => false,
        ]);
        $user->assignRole($role);

        return $user;
    }

    public function test_evaluateur_create_auto_provisions_user_and_init_password_returns_json(): void
    {
        Role::firstOrCreate(['name' => Role::EVALUATEUR_ROLE, 'guard_name' => 'web'], ['reference' => Role::EVALUATEUR_ROLE]);
        $root = $this->createRootUser();
        $uid = Str::lower(Str::random(8));

        $service = app(EvaluateurService::class);
        $evaluateur = $service->create([
            'nom' => 'Benali',
            'prenom' => 'Karim',
            'email' => "eval_{$uid}@solicode.test",
            'organism' => 'SoliCode',
            'telephone' => '0600000000',
            'reference' => 'EVAL-TEST-' . $uid,
        ]);

        $this->assertNotNull($evaluateur->user_id);
        $user = User::find($evaluateur->user_id);
        $this->assertNotNull($user);
        $this->assertTrue($user->hasRole(Role::EVALUATEUR_ROLE));

        $response = $this->actingAs($root)
            ->getJson(route('evaluateurs.initPassword', ['id' => $evaluateur->id]));

        $response->assertOk()->assertJson(['success' => true]);
        $this->assertTrue(Hash::check('12345678', $user->fresh()->password));
    }

    public function test_sync_evaluation_creates_tache_evaluations_and_note_update_transitions_state(): void
    {
        $uid = Str::lower(Str::random(8));
        $root = $this->createRootUser();
        $this->actingAs($root);

        $etatAFaire = EtatEvaluationProjet::firstOrCreate(
            ['code' => 'A_FAIRE'],
            ['titre' => 'À faire', 'ordre' => 1, 'reference' => 'A_FAIRE']
        );
        $etatEnValidation = EtatEvaluationProjet::firstOrCreate(
            ['code' => 'EN_VALIDATION'],
            ['titre' => 'En validation', 'ordre' => 2, 'reference' => 'EN_VALIDATION']
        );
        $etatTerminee = EtatEvaluationProjet::firstOrCreate(
            ['code' => 'TERMINEE'],
            ['titre' => 'Terminée', 'ordre' => 3, 'reference' => 'TERMINEE']
        );

        $filiere = Filiere::query()->first();
        $annee = AnneeFormation::query()->first();
        $formateur = Formateur::query()->first();
        $groupe = Groupe::query()->first();
        $apprenant = Apprenant::query()->first();
        $etatRp = EtatsRealisationProjet::query()->first();
        $etatRt = EtatRealisationTache::query()->first();

        if (!$filiere || !$annee || !$formateur || !$groupe || !$apprenant || !$etatRp || !$etatRt) {
            $this->markTestSkipped('Données de référence insuffisantes pour ce test.');
        }

        $projet = Projet::create([
            'ordre' => 1,
            'titre' => 'Projet Eval ' . $uid,
            'travail_a_faire' => '<p>Travail de test évaluation</p>',
            'critere_de_travail' => '<p>Critères de test</p>',
            'filiere_id' => $filiere->id,
            'formateur_id' => $formateur->id,
            'groupe_id' => $groupe->id,
            'reference' => 'PRJ-EVAL-' . $uid,
        ]);

        $tache1 = Tache::create([
            'titre' => 'Tâche 1 ' . $uid,
            'projet_id' => $projet->id,
            'ordre' => 1,
            'note' => 10,
            'reference' => 'T1-EVAL-' . $uid,
        ]);
        $tache2 = Tache::create([
            'titre' => 'Tâche 2 ' . $uid,
            'projet_id' => $projet->id,
            'ordre' => 2,
            'note' => 10,
            'reference' => 'T2-EVAL-' . $uid,
        ]);

        $affectation = AffectationProjet::withoutEvents(fn () => AffectationProjet::create([
            'projet_id' => $projet->id,
            'groupe_id' => $groupe->id,
            'annee_formation_id' => $annee->id,
            'date_debut' => now()->format('Y-m-d H:i:s'),
            'date_fin' => now()->addDays(7)->format('Y-m-d H:i:s'),
            'seuil_blocage_minutes' => 30,
            'seuil_live_coding' => 50,
            'echelle_note_cible' => 20,
            'reference' => 'AFF-EVAL-' . $uid,
        ]));

        $rp = RealisationProjet::create([
            'affectation_projet_id' => $affectation->id,
            'apprenant_id' => $apprenant->id,
            'etats_realisation_projet_id' => $etatRp->id,
            'date_debut' => now(),
            'reference' => 'RP-EVAL-' . $uid,
        ]);

        $ta1 = TacheAffectation::create([
            'tache_id' => $tache1->id,
            'affectation_projet_id' => $affectation->id,
            'pourcentage_realisation_cache' => 0,
            'apprenant_live_coding_cache' => 0,
            'reference' => 'TA1-EVAL-' . $uid,
        ]);
        $ta2 = TacheAffectation::create([
            'tache_id' => $tache2->id,
            'affectation_projet_id' => $affectation->id,
            'pourcentage_realisation_cache' => 0,
            'apprenant_live_coding_cache' => 0,
            'reference' => 'TA2-EVAL-' . $uid,
        ]);

        $rt1 = RealisationTache::create([
            'tache_id' => $tache1->id,
            'tache_affectation_id' => $ta1->id,
            'realisation_projet_id' => $rp->id,
            'etat_realisation_tache_id' => $etatRt->id,
            'reference' => 'RT1-EVAL-' . $uid,
        ]);
        $rt2 = RealisationTache::create([
            'tache_id' => $tache2->id,
            'tache_affectation_id' => $ta2->id,
            'realisation_projet_id' => $rp->id,
            'etat_realisation_tache_id' => $etatRt->id,
            'reference' => 'RT2-EVAL-' . $uid,
        ]);

        Role::firstOrCreate(['name' => Role::EVALUATEUR_ROLE, 'guard_name' => 'web'], ['reference' => Role::EVALUATEUR_ROLE]);
        $evaluateur = app(EvaluateurService::class)->create([
            'nom' => 'Tazi',
            'prenom' => 'Nadia',
            'email' => "eval_sync_{$uid}@solicode.test",
            'reference' => 'EVAL-SYNC-' . $uid,
        ]);
        $affectation->evaluateurs()->sync([$evaluateur->id]);

        app(EvaluationRealisationProjetService::class)->SyncEvaluationRealisationProjet($affectation);

        $evalProjet = EvaluationRealisationProjet::where('realisation_projet_id', $rp->id)
            ->where('evaluateur_id', $evaluateur->id)
            ->first();

        $this->assertNotNull($evalProjet);
        $this->assertSame($etatAFaire->id, $evalProjet->etat_evaluation_projet_id);

        $evalTaches = EvaluationRealisationTache::where('evaluation_realisation_projet_id', $evalProjet->id)
            ->orderBy('id')
            ->get();
        $this->assertCount(2, $evalTaches);

        $evalTacheService = app(EvaluationRealisationTacheService::class);
        $evalTacheService->update($evalTaches[0]->id, ['note' => 8.5]);

        $this->assertEquals(8.5, (float) $rt1->fresh()->note);
        $this->assertSame($etatEnValidation->id, $evalProjet->fresh()->etat_evaluation_projet_id);

        $evalTacheService->update($evalTaches[1]->id, ['note' => 9.0]);

        $this->assertEquals(9.0, (float) $rt2->fresh()->note);
        $this->assertSame($etatTerminee->id, $evalProjet->fresh()->etat_evaluation_projet_id);

        $serialized = app(EvaluationRealisationProjetService::class)->serializeItem($evalProjet->fresh());
        $this->assertSame('17.50', $serialized['note_fmt']);
        $this->assertSame('20.00', $serialized['bareme_note_fmt']);
    }

    public function test_pkg_evaluateurs_routes_and_evaluateur_menu_option_a(): void
    {
        $root = $this->createRootUser();

        $this->assertSame(
            "@extends('PkgEvaluateurs::evaluationRealisationProjet._table')",
            trim(file_get_contents(base_path('modules/PkgEvaluateurs/resources/views/evaluationRealisationProjet/custom/_table.blade.php')) ?: '')
        );
        $this->assertSame(
            "@extends('PkgEvaluateurs::evaluationRealisationTache._table')",
            trim(file_get_contents(base_path('modules/PkgEvaluateurs/resources/views/evaluationRealisationTache/custom/_table.blade.php')) ?: '')
        );

        $evalProjHtml = $this->actingAs($root)->get(route('evaluationRealisationProjets.index'))->assertOk()->getContent();
        $this->assertStringContainsString('note_fmt', $evalProjHtml);
        $this->assertStringContainsString('projet_note_moyenne_fmt', $evalProjHtml);

        $evalTacheHtml = $this->actingAs($root)->get(route('evaluationRealisationTaches.index'))->assertOk()->getContent();
        $this->assertStringContainsString('note_fmt', $evalTacheHtml);
        $this->assertStringContainsString('livrables_realises', $evalTacheHtml);
        $this->assertStringContainsString('livrables_manquants', $evalTacheHtml);

        foreach ([
            route('evaluateurs.index'),
            route('evaluationRealisationProjets.index'),
            route('evaluationRealisationTaches.index'),
        ] as $url) {
            $this->actingAs($root)->get($url)->assertOk();
            $this->actingAs($root)->getJson($url)->assertOk()->assertJsonStructure(['data', 'meta']);
        }

        $menu = MenuRegistry::evaluateurMenu();
        $routes = array_column($menu, 'route_name');

        $this->assertContains('widgetUtilisateurs.index', $routes);
        $this->assertContains('realisationProjets.index', $routes);
        $this->assertContains('profiles.index', $routes);
        $this->assertNotContains('evaluationRealisationProjets.index', $routes);
        $this->assertNotContains('evaluationRealisationTaches.index', $routes);
    }
}
