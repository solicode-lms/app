<?php

namespace Tests\Feature\PkgCreationTache\Tache;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Modules\PkgAutorisation\Models\Permission;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgCompetences\Models\PhaseEvaluation;
use Modules\PkgCreationProjet\Models\EquipeProjet;
use Modules\PkgCreationProjet\Models\Projet;
use Modules\PkgCreationTache\Models\Tache;
use Modules\PkgCreationTache\Services\TacheService;
use Modules\PkgFormation\Models\Filiere;
use Modules\PkgFormation\Models\Formateur;
use Modules\PkgApprenants\Models\Groupe;
use Tests\TestCase;

class TacheV3CrudTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        $this->afterApplicationCreated(function () {
            try {
                if (
                    !Schema::hasTable('taches')
                    || !Schema::hasTable('projets')
                    || !Schema::hasTable('seance_formations')
                    || !Filiere::query()->exists()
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
            if (!Schema::hasTable('taches') || !Schema::hasTable('projets')) {
                $this->markTestSkipped('Les tables PkgCreationTache / PkgCreationProjet ne sont pas migrées.');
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
            'index-tache', 'show-tache', 'create-tache', 'store-tache',
            'edit-tache', 'update-tache', 'destroy-tache', 'updateAttributes-tache',
            'index-mobilisationUa', 'index-equipeProjet',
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
            'name' => 'Root Tache J3 ' . $uid,
            'email' => "root_tache_j3_{$uid}@solicode.test",
            'password' => Hash::make('password'),
            'reference' => 'root_tache_j3_' . $uid,
            'must_change_password' => false,
        ]);
        $user->assignRole($rootRole);

        return $user;
    }

    private function createTestProjet(): Projet
    {
        $suffix = Str::lower(Str::random(6));
        $filiere = Filiere::query()->first();
        $groupe = Groupe::query()->first();
        $formateur = Formateur::query()->first();

        if (!$filiere || !$groupe || !$formateur) {
            $this->markTestSkipped('Données de référence Filiere/Groupe/Formateur absentes.');
        }

        return Projet::create([
            'titre' => 'Projet Tache V3 ' . $suffix,
            'travail_a_faire' => '<p>Travail</p>',
            'critere_de_travail' => '<p>Critère</p>',
            'filiere_id' => $filiere->id,
            'groupe_id' => $groupe->id,
            'formateur_id' => $formateur->id,
            'reference' => 'proj-tache-v3-' . $suffix,
        ]);
    }

    public function test_tache_v3_index_html_json_card_serialization_and_lang_labels(): void
    {
        $user = $this->createRootUser();
        $projet = $this->createTestProjet();
        $phaseN1 = PhaseEvaluation::where('code', 'N1')->first();

        $tache = Tache::create([
            'ordre' => 1,
            'priorite' => 2,
            'titre' => 'Tâche Carte V3 ' . Str::lower(Str::random(5)),
            'projet_id' => $projet->id,
            'description' => '<p>Description détaillée de la carte tâche V3.</p>',
            'note' => 8,
            'is_live_coding_task' => true,
            'seuil_live_coding' => 65,
            'phase_evaluation_id' => $phaseN1?->id,
            'reference' => 'tache-card-v3-' . Str::lower(Str::random(6)),
        ]);

        $this->assertSame("Unité d'apprentissage", __('PkgCreationTache::tache.mobilisation_ua_id'));

        $html = $this->actingAs($user)
            ->get('/admin/PkgCreationTache/taches')
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('dataGrid', $html);
        $this->assertStringContainsString('tache-card', $html);
        $this->assertStringContainsString('gappTacheLiveCodingInit', $html);

        $json = $this->actingAs($user)
            ->getJson('/admin/PkgCreationTache/taches?filters[projet_id]=' . $projet->id)
            ->assertOk()
            ->assertJsonStructure([
                'data',
                'meta',
                'stats',
                'permissions',
                'permissionsByItem',
                'inlineFields',
                'editableFields',
            ])
            ->json();

        $item = collect($json['data'])->firstWhere('id', $tache->id);
        $this->assertNotNull($item);
        $this->assertArrayHasKey('projet_total_notes', $item);
        $this->assertArrayHasKey('description_excerpt', $item);
        $this->assertArrayHasKey('phaseEvaluation_label', $item);
        $this->assertTrue($item['is_live_coding_task']);
        $this->assertEquals(65, $item['seuil_live_coding']);
    }

    public function test_tache_v3_crud_lifecycle_business_rules_and_get_data_filter(): void
    {
        $user = $this->createRootUser();
        $projet = $this->createTestProjet();

        $equipe = EquipeProjet::create([
            'nom' => 'Équipe Test ' . Str::lower(Str::random(4)),
            'projet_id' => $projet->id,
            'reference' => 'eq-tache-' . Str::lower(Str::random(5)),
        ]);

        $oldDate = Carbon::now()->subDays(2)->startOfSecond();
        DB::table('projets')->where('id', $projet->id)->update(['updated_at' => $oldDate]);

        $titre = 'Tâche V3 ' . Str::lower(Str::random(5));

        $storeResp = $this->actingAs($user)
            ->postJson('/admin/PkgCreationTache/taches', [
                'titre' => $titre,
                'projet_id' => $projet->id,
                'priorite' => 1,
                'ordre' => 1,
                'note' => 10,
                'is_live_coding_task' => true,
                'seuil_live_coding' => 70,
                'equipe_projet_id' => $equipe->id,
            ])
            ->assertStatus(201)
            ->assertJson(['success' => true]);

        $tacheId = $storeResp->json('item.id');
        $tache = Tache::findOrFail($tacheId);
        $this->assertSame("{$projet->reference}-{$titre}", $tache->generateReference());
        $this->assertTrue($projet->fresh()->updated_at->gt($oldDate));

        $commune = Tache::create([
            'ordre' => 2,
            'priorite' => 2,
            'titre' => 'Tâche Commune ' . Str::lower(Str::random(5)),
            'projet_id' => $projet->id,
            'equipe_projet_id' => null,
            'reference' => 'tache-commune-' . Str::lower(Str::random(5)),
        ]);

        $tacheService = app(TacheService::class);
        $scopedForTeam = $tacheService->getData('equipe_projet_id', $equipe->id);
        $this->assertTrue($scopedForTeam->contains('id', $tache->id));
        $this->assertTrue($scopedForTeam->contains('id', $commune->id));

        // Update V3
        $this->actingAs($user)
            ->putJson("/admin/PkgCreationTache/taches/{$tacheId}", [
                'titre' => $titre . ' Modifiée',
                'projet_id' => $projet->id,
                'priorite' => 2,
                'ordre' => 1,
                'note' => 12,
                'is_live_coding_task' => false,
                'seuil_live_coding' => '',
            ])
            ->assertOk()
            ->assertJson(['success' => true]);

        $this->assertNull(Tache::findOrFail($tacheId)->seuil_live_coding);

        // Delete V3
        $this->actingAs($user)
            ->deleteJson("/admin/PkgCreationTache/taches/{$tacheId}")
            ->assertOk()
            ->assertJson(['success' => true]);

        $this->assertNull(Tache::find($tacheId));
    }

    public function test_parent_v3_mobilisation_ua_and_equipe_projet_reactivated_taches_tabs(): void
    {
        $user = $this->createRootUser();

        $mobHtml = $this->actingAs($user)
            ->get('/admin/PkgCreationProjet/mobilisationUas')
            ->assertOk()
            ->getContent();
        $this->assertStringNotContainsString('mobilisationUa.taches', $mobHtml);

        $eqHtml = $this->actingAs($user)
            ->get('/admin/PkgCreationProjet/equipeProjets')
            ->assertOk()
            ->getContent();
        $this->assertStringContainsString('equipeProjet.taches', $eqHtml);
    }
}
