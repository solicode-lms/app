<?php

namespace Tests\Feature\PkgCreationProjet\Projet;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Modules\Core\App\Exceptions\BlException;
use Modules\PkgApprenants\Models\Apprenant;
use Modules\PkgApprenants\Models\Groupe;
use Modules\PkgAutorisation\Models\Permission;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgCompetences\Models\CritereEvaluation;
use Modules\PkgCompetences\Models\MicroCompetence;
use Modules\PkgCompetences\Models\PhaseEvaluation;
use Modules\PkgCompetences\Models\UniteApprentissage;
use Modules\PkgCreationProjet\Models\Livrable;
use Modules\PkgCreationProjet\Models\MobilisationUa;
use Modules\PkgCreationProjet\Models\NatureLivrable;
use Modules\PkgCreationProjet\Models\Projet;
use Modules\PkgCreationProjet\Services\EquipeProjetService;
use Modules\PkgCreationProjet\Services\MobilisationUaService;
use Modules\PkgCreationTache\Models\Tache;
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

class ProjetJalon2V3CrudTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        $this->afterApplicationCreated(function () {
            try {
                if (
                    !Schema::hasTable('projets')
                    || !Schema::hasTable('livrables')
                    || !Schema::hasTable('mobilisation_uas')
                    || !Schema::hasTable('equipe_projets')
                ) {
                    config(['database.connections.mysql.database' => env('TEST_MIGRATED_DB', 'solicode_2026')]);
                    DB::purge('mysql');
                }
            } catch (\Throwable $e) {
                config(['database.connections.mysql.database' => env('TEST_MIGRATED_DB', 'solicode_2026')]);
                DB::purge('mysql');
            }
        });

        parent::setUp();

        try {
            if (
                !Schema::hasTable('projets')
                || !Schema::hasTable('livrables')
                || !Schema::hasTable('mobilisation_uas')
                || !Schema::hasTable('equipe_projets')
            ) {
                $this->markTestSkipped('Les tables PkgCreationProjet ne sont pas migrées sur la base de test.');
            }
        } catch (\Throwable $e) {
            $this->markTestSkipped('Base de test indisponible : ' . $e->getMessage());
        }
    }

    private function createRootUser(): User
    {
        $uid = Str::lower(Str::random(8));
        $rootRole = Role::firstOrCreate(
            ['name' => 'root', 'guard_name' => 'web'],
            ['reference' => 'root']
        );

        $permissions = [
            'index-projet', 'show-projet', 'edit-projet', 'update-projet',
            'index-livrable', 'show-livrable', 'create-livrable', 'store-livrable',
            'edit-livrable', 'update-livrable', 'destroy-livrable',
            'index-mobilisationUa', 'show-mobilisationUa', 'create-mobilisationUa', 'store-mobilisationUa',
            'edit-mobilisationUa', 'update-mobilisationUa', 'destroy-mobilisationUa',
            'index-equipeProjet', 'show-equipeProjet', 'create-equipeProjet', 'store-equipeProjet',
            'edit-equipeProjet', 'update-equipeProjet', 'destroy-equipeProjet',
            'index-resource', 'show-resource',
            'index-tache', 'show-tache',
            'index-sysColor', 'show-sysColor',
        ];

        foreach ($permissions as $permName) {
            $perm = Permission::firstOrCreate(
                ['name' => $permName, 'guard_name' => 'web'],
                ['reference' => $permName]
            );
            if (!$rootRole->hasPermissionTo($perm)) {
                $rootRole->givePermissionTo($perm);
            }
        }

        $user = User::create([
            'name' => 'Root Jalon2 ' . $uid,
            'email' => "root_jalon2_{$uid}@solicode.test",
            'password' => Hash::make('password'),
            'reference' => 'root_jalon2_' . $uid,
            'must_change_password' => false,
        ]);
        $user->assignRole($rootRole);

        return $user;
    }

    private function createTestProjet(?Filiere $filiere = null, ?Groupe $groupe = null): Projet
    {
        $suffix = Str::lower(Str::random(6));
        $filiere = $filiere ?? Filiere::query()->first();
        $groupe = $groupe ?? Groupe::query()->first();
        $formateur = Formateur::query()->first();

        if (!$filiere || !$groupe || !$formateur) {
            $this->markTestSkipped('Données de référence Filiere/Groupe/Formateur absentes pour ce test.');
        }

        return Projet::create([
            'titre' => 'Projet Jalon2 ' . $suffix,
            'travail_a_faire' => '<p>Travail Jalon 2</p>',
            'critere_de_travail' => '<p>Critère Jalon 2</p>',
            'filiere_id' => $filiere->id,
            'groupe_id' => $groupe->id,
            'formateur_id' => $formateur->id,
            'reference' => 'proj-jalon2-' . $suffix,
        ]);
    }

    public function test_v3_index_html_and_json_stateless_for_livrable_mobilisation_ua_and_equipe_projet(): void
    {
        $user = $this->createRootUser();

        foreach (['livrables', 'mobilisationUas', 'equipeProjets'] as $slug) {
            $this->actingAs($user)
                ->get("/admin/PkgCreationProjet/{$slug}")
                ->assertOk()
                ->assertSee('dataGrid', false);

            $this->actingAs($user)
                ->getJson("/admin/PkgCreationProjet/{$slug}")
                ->assertOk()
                ->assertJsonStructure([
                    'data',
                    'meta',
                    'stats',
                    'permissions',
                    'permissionsByItem',
                    'inlineFields',
                    'editableFields',
                ]);
        }
    }

    public function test_livrable_v3_crud_touches_parent_projet_and_generates_reference(): void
    {
        $user = $this->createRootUser();
        $projet = $this->createTestProjet();
        $nature = NatureLivrable::query()->first();

        if (!$nature) {
            $this->markTestSkipped('Aucune NatureLivrable disponible pour ce test.');
        }

        $oldDate = Carbon::now()->subDays(2)->startOfSecond();
        DB::table('projets')->where('id', $projet->id)->update(['updated_at' => $oldDate]);

        $titre = 'Livrable V3 ' . Str::lower(Str::random(5));

        // Store V3
        $storeResponse = $this->actingAs($user)
            ->postJson('/admin/PkgCreationProjet/livrables', [
                'nature_livrable_id' => $nature->id,
                'titre' => $titre,
                'projet_id' => $projet->id,
                'description' => '<p>Description livrable</p>',
                'is_affichable_seulement_par_formateur' => true,
            ])
            ->assertStatus(201)
            ->assertJson(['success' => true]);

        $livrableId = $storeResponse->json('item.id');
        $livrable = Livrable::findOrFail($livrableId);

        $this->assertSame("{$projet->reference}-{$titre}", $livrable->generateReference());
        $this->assertTrue($projet->fresh()->updated_at->gt($oldDate));

        // Update V3
        DB::table('projets')->where('id', $projet->id)->update(['updated_at' => $oldDate]);

        $this->actingAs($user)
            ->putJson("/admin/PkgCreationProjet/livrables/{$livrableId}", [
                'nature_livrable_id' => $nature->id,
                'titre' => $titre . ' Modifié',
                'projet_id' => $projet->id,
                'description' => '<p>Description modifiée</p>',
                'is_affichable_seulement_par_formateur' => false,
            ])
            ->assertOk()
            ->assertJson(['success' => true]);

        $this->assertTrue($projet->fresh()->updated_at->gt($oldDate));

        // Destroy V3
        DB::table('projets')->where('id', $projet->id)->update(['updated_at' => $oldDate]);

        $this->actingAs($user)
            ->deleteJson("/admin/PkgCreationProjet/livrables/{$livrableId}")
            ->assertOk()
            ->assertJson(['success' => true]);

        $this->assertNull(Livrable::find($livrableId));
        $this->assertTrue($projet->fresh()->updated_at->gt($oldDate));
    }

    public function test_mobilisation_ua_data_calcul_filtering_by_filiere_and_uniqueness(): void
    {
        $user = $this->createRootUser();

        $microCompetence = MicroCompetence::with('competence.module.filiere')->first();
        if (!$microCompetence || !$microCompetence->competence?->module?->filiere) {
            $this->markTestSkipped('Données de référence MicroCompetence/Filiere absentes.');
        }

        $filiere = $microCompetence->competence->module->filiere;
        $projet = $this->createTestProjet($filiere);

        $suffix = Str::lower(Str::random(5));
        $ua = UniteApprentissage::create([
            'ordre' => 999,
            'code' => 'UA-J2-' . $suffix,
            'nom' => 'UA Test Jalon 2 ' . $suffix,
            'micro_competence_id' => $microCompetence->id,
            'reference' => 'ua-j2-' . $suffix,
        ]);

        // 1. dataCalcul sans critères : repli barèmes 4 / 2
        $this->actingAs($user)
            ->postJson('/admin/PkgCreationProjet/mobilisationUas/data-calcul', [
                'unite_apprentissage_id' => $ua->id,
                'projet_id' => $projet->id,
            ])
            ->assertOk()
            ->assertJson([
                'success' => true,
            ])
            ->assertJsonPath('entity.bareme_evaluation_prototype', 4)
            ->assertJsonPath('entity.bareme_evaluation_projet', 2)
            ->assertJsonStructure([
                'success',
                'entity' => [
                    'unite_apprentissage_id',
                    'bareme_evaluation_prototype',
                    'bareme_evaluation_projet',
                    'criteres_evaluation_prototype',
                    'criteres_evaluation_projet',
                ],
            ]);

        // 1bis. dataCalcul avec critères N2 : enrichissement HTML + somme barème
        $phaseN2 = PhaseEvaluation::where('code', 'N2')->first();
        if ($phaseN2) {
            CritereEvaluation::create([
                'ordre' => 1,
                'reference' => 'crit-j2-' . $suffix,
                'intitule' => 'Critère Prototype Jalon 2',
                'bareme' => 5,
                'phase_evaluation_id' => $phaseN2->id,
                'unite_apprentissage_id' => $ua->id,
            ]);

            $calcWithCriteria = $this->actingAs($user)
                ->postJson('/admin/PkgCreationProjet/mobilisationUas/data-calcul', [
                    'unite_apprentissage_id' => $ua->id,
                    'projet_id' => $projet->id,
                ])
                ->assertOk()
                ->assertJson(['success' => true]);

            $this->assertStringContainsString('<ul><li>Critère Prototype Jalon 2</li></ul>', (string) $calcWithCriteria->json('entity.criteres_evaluation_prototype'));
            $this->assertEquals(5, $calcWithCriteria->json('entity.bareme_evaluation_prototype'));

            // 1ter. Endpoint V3 direct unite-apprentissages-by-projet (sans DataCalcul) retourne aussi les notes/critères
            $uaList = collect(
                $this->actingAs($user)
                    ->getJson("/admin/PkgCreationProjet/mobilisationUas/unite-apprentissages-by-projet?projet_id={$projet->id}")
                    ->assertOk()
                    ->json('uniteApprentissages')
            );
            $uaItem = $uaList->firstWhere('id', $ua->id);
            $this->assertNotNull($uaItem);
            $this->assertEquals(5, $uaItem['bareme_evaluation_prototype'] ?? null);
            $this->assertStringContainsString('Critère Prototype Jalon 2', (string) ($uaItem['criteres_evaluation_prototype'] ?? ''));
        }

        // 2. Endpoint custom unite-apprentissages-by-projet (filtrage par filiere_id)
        $uaResponse = $this->actingAs($user)
            ->getJson("/admin/PkgCreationProjet/mobilisationUas/unite-apprentissages-by-projet?projet_id={$projet->id}")
            ->assertOk()
            ->assertJsonStructure(['uniteApprentissages']);

        $returnedUaIds = collect($uaResponse->json('uniteApprentissages'))->pluck('id')->all();
        $this->assertContains($ua->id, $returnedUaIds);

        $otherUa = UniteApprentissage::whereHas('microCompetence.competence.module', static function ($q) use ($filiere) {
            $q->where('filiere_id', '!=', $filiere->id);
        })->first();
        if ($otherUa) {
            $this->assertNotContains($otherUa->id, $returnedUaIds);
        }

        // 3. Unicité UA / Projet : double mobilisation bloquée (HTTP 400 + BlException)
        MobilisationUa::create([
            'projet_id' => $projet->id,
            'unite_apprentissage_id' => $ua->id,
            'bareme_evaluation_prototype' => 4,
            'bareme_evaluation_projet' => 2,
            'reference' => 'mob-j2-' . $suffix,
        ]);

        $this->actingAs($user)
            ->postJson('/admin/PkgCreationProjet/mobilisationUas', [
                'projet_id' => $projet->id,
                'unite_apprentissage_id' => $ua->id,
            ])
            ->assertStatus(400)
            ->assertJson(['success' => false]);

        $this->actingAs($user);
        $this->expectException(BlException::class);
        app(MobilisationUaService::class)->create([
            'projet_id' => $projet->id,
            'unite_apprentissage_id' => $ua->id,
        ]);
    }

    public function test_equipe_projet_apprenants_by_projet_and_before_update_rules_blocking(): void
    {
        $user = $this->createRootUser();

        $groupeA = Groupe::whereHas('apprenants', static function ($q) {
            $q->where('actif', true);
        })->first();

        if (!$groupeA) {
            $this->markTestSkipped('Aucun groupe avec apprenants actifs disponible.');
        }

        $projetA = $this->createTestProjet($groupeA->filiere ?? null, $groupeA);
        $apprenantA = $groupeA->apprenants()->where('actif', true)->first();

        // 1. Endpoint custom apprenants-by-projet : assertions positive et négative
        $response = $this->actingAs($user)
            ->getJson("/admin/PkgCreationProjet/equipeProjets/apprenants-by-projet?projet_id={$projetA->id}")
            ->assertOk()
            ->assertJsonStructure(['apprenants']);

        $returnedIds = collect($response->json('apprenants'))->pluck('id')->all();
        $this->assertContains($apprenantA->id, $returnedIds);

        $apprenantHorsGroupe = Apprenant::where('actif', true)
            ->whereDoesntHave('groupes', static function ($q) use ($groupeA) {
                $q->where('groupes.id', $groupeA->id);
            })
            ->first();
        if ($apprenantHorsGroupe) {
            $this->assertNotContains($apprenantHorsGroupe->id, $returnedIds);
        }

        // 2. Création et mise à jour V3 via HTTP
        $suffix = Str::lower(Str::random(5));
        $storeResp = $this->actingAs($user)
            ->postJson('/admin/PkgCreationProjet/equipeProjets', [
                'nom' => 'Équipe Jalon 2 ' . $suffix,
                'projet_id' => $projetA->id,
                'apprenants' => [$apprenantA->id],
                'description' => '<p>Description équipe</p>',
            ])
            ->assertStatus(201)
            ->assertJson(['success' => true]);

        $equipeId = $storeResp->json('item.id');

        $this->actingAs($user)
            ->putJson("/admin/PkgCreationProjet/equipeProjets/{$equipeId}", [
                'nom' => 'Équipe Jalon 2 Modifiée ' . $suffix,
                'projet_id' => $projetA->id,
                'apprenants' => [$apprenantA->id],
                'description' => '<p>Description modifiée</p>',
            ])
            ->assertOk()
            ->assertJson(['success' => true]);

        // 3. beforeUpdateRules : blocage BlException si retrait avec réalisation hors TODO
        $nonTodoEtat = EtatRealisationTache::withoutGlobalScopes()
            ->whereHas('workflowTache', static fn ($q) => $q->where('code', '!=', 'TODO'))
            ->first();
        $annee = AnneeFormation::query()->first();
        $etatRp = EtatsRealisationProjet::query()->first();

        if ($nonTodoEtat && $annee && $etatRp) {
            Model::withoutEvents(function () use ($projetA, $groupeA, $equipeId, $apprenantA, $nonTodoEtat, $annee, $etatRp, $suffix): void {
                $tache = Tache::create([
                    'ordre' => 1,
                    'priorite' => 1,
                    'titre' => 'Tâche Équipe J2 ' . $suffix,
                    'projet_id' => $projetA->id,
                    'equipe_projet_id' => $equipeId,
                    'reference' => 'tache-eq-j2-' . $suffix,
                ]);

                $affectation = AffectationProjet::create([
                    'projet_id' => $projetA->id,
                    'groupe_id' => $groupeA->id,
                    'annee_formation_id' => $annee->id,
                    'date_debut' => now(),
                    'date_fin' => now()->addDays(7),
                    'reference' => 'aff-eq-j2-' . $suffix,
                ]);

                $realisationProjet = RealisationProjet::create([
                    'affectation_projet_id' => $affectation->id,
                    'apprenant_id' => $apprenantA->id,
                    'etats_realisation_projet_id' => $etatRp->id,
                    'date_debut' => now(),
                    'date_fin' => now()->addDays(7),
                    'reference' => 'rp-eq-j2-' . $suffix,
                ]);

                $tacheAffectation = TacheAffectation::create([
                    'tache_id' => $tache->id,
                    'affectation_projet_id' => $affectation->id,
                    'pourcentage_realisation_cache' => 0,
                    'reference' => 'ta-eq-j2-' . $suffix,
                ]);

                RealisationTache::create([
                    'tache_id' => $tache->id,
                    'etat_realisation_tache_id' => $nonTodoEtat->id,
                    'realisation_projet_id' => $realisationProjet->id,
                    'tache_affectation_id' => $tacheAffectation->id,
                    'dateDebut' => now(),
                    'cache_nombre_revisions' => 0,
                    'reference' => 'rt-eq-j2-' . $suffix,
                ]);
            });

            $this->actingAs($user);
            $this->expectException(BlException::class);
            app(EquipeProjetService::class)->update($equipeId, [
                'nom' => 'Équipe Jalon 2 Modifiée ' . $suffix,
                'projet_id' => $projetA->id,
                'apprenants' => [],
            ]);
        }
    }

    public function test_projet_v3_cohabitation_with_v3_children_and_no_label_projet_references(): void
    {
        $user = $this->createRootUser();
        $projet = $this->createTestProjet();

        // Index Projet V3 embarque Livrable, MobilisationUa, EquipeProjet V3 sans LabelProjet
        $indexHtml = $this->actingAs($user)
            ->get('/admin/PkgCreationProjet/projets')
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('projet.livrables', $indexHtml);
        $this->assertStringContainsString('projet.mobilisationUas', $indexHtml);
        $this->assertStringContainsString('projet.equipeProjets', $indexHtml);
        $this->assertStringNotContainsString('labelProjet', $indexHtml);
        $this->assertStringNotContainsString('LabelProjet', $indexHtml);

        // Show Projet V3 JSON expose les compteurs enfants V3 sans LabelProjet
        $showResp = $this->actingAs($user)
            ->getJson("/admin/PkgCreationProjet/projets/{$projet->id}")
            ->assertOk();

        $showJson = $showResp->getContent();
        $this->assertStringContainsString('livrables_count', $showJson);
        $this->assertStringContainsString('mobilisationUas_count', $showJson);
        $this->assertStringContainsString('equipeProjets_count', $showJson);
        $this->assertStringNotContainsString('labelProjet', $showJson);
        $this->assertStringNotContainsString('LabelProjet', $showJson);

        // SysColors (V3) et Taches (V1) sans erreur liée à LabelProjet
        $this->actingAs($user)
            ->get('/admin/Core/sysColors')
            ->assertOk()
            ->assertDontSee('LabelProjet', false);

        $this->actingAs($user)
            ->get('/admin/PkgCreationTache/taches')
            ->assertOk()
            ->assertDontSee('labelProjet', false);
    }
}
