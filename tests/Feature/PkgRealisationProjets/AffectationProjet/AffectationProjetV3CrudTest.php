<?php

namespace Tests\Feature\PkgRealisationProjets\AffectationProjet;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Modules\PkgApprenants\Models\Groupe;
use Modules\PkgAutorisation\Models\Permission;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgCreationProjet\Models\Projet;
use Modules\PkgFormation\Models\AnneeFormation;
use Modules\PkgFormation\Models\Filiere;
use Modules\PkgFormation\Models\Formateur;
use Modules\PkgRealisationProjets\Models\AffectationProjet;
use Tests\TestCase;

class AffectationProjetV3CrudTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        $this->afterApplicationCreated(function () {
            try {
                if (
                    !Schema::hasTable('affectation_projets')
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
            if (!Schema::hasTable('affectation_projets') || !Schema::hasTable('projets')) {
                $this->markTestSkipped('Les tables PkgRealisationProjets ne sont pas migrées.');
            }
        } catch (\Throwable $e) {
            $this->markTestSkipped('Base de test indisponible : ' . $e->getMessage());
        }
    }

    private function createUserWithPermissions(array $permissions): User
    {
        $uid = Str::lower(Str::random(8));
        $role = Role::firstOrCreate(
            ['name' => 'role_aff_j3_' . $uid, 'guard_name' => 'web'],
            ['reference' => 'role_aff_j3_' . $uid]
        );

        foreach ($permissions as $permName) {
            $perm = Permission::firstOrCreate(
                ['name' => $permName, 'guard_name' => 'web'],
                ['reference' => $permName]
            );
            $role->givePermissionTo($perm);
        }

        $user = User::create([
            'name' => 'User Aff J3 ' . $uid,
            'email' => "user_aff_j3_{$uid}@solicode.test",
            'password' => Hash::make('password'),
            'reference' => 'user_aff_j3_' . $uid,
            'must_change_password' => false,
        ]);
        $user->assignRole($role);

        return $user;
    }

    private function createRootUser(): User
    {
        $uid = Str::lower(Str::random(8));
        $rootRole = Role::firstOrCreate(
            ['name' => 'root', 'guard_name' => 'web'],
            ['reference' => 'root']
        );

        $permissions = [
            'index-affectationProjet', 'show-affectationProjet',
            'create-affectationProjet', 'store-affectationProjet',
            'edit-affectationProjet', 'update-affectationProjet',
            'destroy-affectationProjet', 'exportPV-affectationProjet',
            'getData-affectationProjet',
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
            'name' => 'Root Aff J3 ' . $uid,
            'email' => "root_aff_j3_{$uid}@solicode.test",
            'password' => Hash::make('password'),
            'reference' => 'root_aff_j3_' . $uid,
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
            $this->markTestSkipped('Données de référence Filiere/Groupe/Formateur absentes.');
        }

        return Projet::create([
            'titre' => 'Projet Aff V3 ' . $suffix,
            'travail_a_faire' => '<p>Travail</p>',
            'critere_de_travail' => '<p>Critère</p>',
            'filiere_id' => $filiere->id,
            'groupe_id' => $groupe->id,
            'formateur_id' => $formateur->id,
            'reference' => 'proj-aff-v3-' . $suffix,
        ]);
    }

    public function test_affectation_projet_v3_index_html_json_and_export_pv_permission(): void
    {
        $root = $this->createRootUser();
        $restrictedUser = $this->createUserWithPermissions([
            'index-affectationProjet',
            'edit-affectationProjet',
        ]);

        $html = $this->actingAs($root)
            ->get('/admin/PkgRealisationProjets/affectationProjets')
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('dataGrid', $html);
        $this->assertStringContainsString('permissions.exportPV', $html);
        $this->assertStringContainsString('gappAffectationInit', $html);
        $this->assertStringContainsString('affectationProjet.realisationProjets', $html);

        $rootJson = $this->actingAs($root)
            ->getJson('/admin/PkgRealisationProjets/affectationProjets')
            ->assertOk()
            ->json();
        $this->assertTrue($rootJson['permissions']['exportPV']);

        $currentAnneeId = app(\Modules\PkgFormation\Services\AnneeFormationService::class)->getCurrentAnneeFormation()->id;
        $this->assertEquals($currentAnneeId, $rootJson['ownedDefaults']['annee_formation_id'] ?? null);
        $this->assertContains('annee_formation_id', $rootJson['lockedFields'] ?? []);

        $restrictedJson = $this->actingAs($restrictedUser)
            ->getJson('/admin/PkgRealisationProjets/affectationProjets')
            ->assertOk()
            ->json();
        $this->assertFalse($restrictedJson['permissions']['exportPV']);
    }

    public function test_affectation_projet_v3_create_defaults_and_groupes_by_projet_filter(): void
    {
        $root = $this->createRootUser();
        $filiere = Filiere::query()->first();
        $annee = AnneeFormation::query()->first();

        if (!$filiere || !$annee) {
            $this->markTestSkipped('Données Filiere/AnneeFormation absentes.');
        }

        $suffix = Str::lower(Str::random(5));
        $groupeSameFiliere1 = Groupe::create([
            'code' => 'GRP-A-' . $suffix,
            'nom' => 'Groupe A ' . $suffix,
            'filiere_id' => $filiere->id,
            'annee_formation_id' => $annee->id,
            'reference' => 'grp-a-' . $suffix,
        ]);
        $groupeSameFiliere2 = Groupe::create([
            'code' => 'GRP-B-' . $suffix,
            'nom' => 'Groupe B ' . $suffix,
            'filiere_id' => $filiere->id,
            'annee_formation_id' => $annee->id,
            'reference' => 'grp-b-' . $suffix,
        ]);

        $otherFiliere = Filiere::create([
            'code' => 'FIL-OTH-' . $suffix,
            'nom' => 'Autre Filière ' . $suffix,
            'reference' => 'fil-oth-' . $suffix,
        ]);
        $groupeOtherFiliere = Groupe::create([
            'code' => 'GRP-C-' . $suffix,
            'nom' => 'Groupe C ' . $suffix,
            'filiere_id' => $otherFiliere->id,
            'annee_formation_id' => $annee->id,
            'reference' => 'grp-c-' . $suffix,
        ]);

        $projet = $this->createTestProjet($filiere, $groupeSameFiliere1);

        $indexHtml = $this->actingAs($root)
            ->get('/admin/PkgRealisationProjets/affectationProjets')
            ->assertOk()
            ->getContent();
        $this->assertMatchesRegularExpression('/id="affectationprojet-form-modal".*?"afterCreateAction":"close"/s', $indexHtml);

        // create() defaults
        $createJson = $this->actingAs($root)
            ->getJson('/admin/PkgRealisationProjets/affectationProjets/create')
            ->assertOk()
            ->json();

        $this->assertNotEmpty($createJson['item']['seuil_blocage_minutes']);
        $this->assertEquals(50, $createJson['item']['seuil_live_coding']);
        $this->assertEquals(40, $createJson['item']['echelle_note_cible']);

        // Créer une affectation existante sans déclencher les Observers lourds pour isoler le filtre groupesByProjet
        $existingAff = AffectationProjet::withoutEvents(function () use ($projet, $groupeSameFiliere1, $annee) {
            return AffectationProjet::create([
                'projet_id' => $projet->id,
                'groupe_id' => $groupeSameFiliere1->id,
                'annee_formation_id' => $annee->id,
                'date_debut' => now()->format('Y-m-d H:i:s'),
                'date_fin' => now()->addDays(7)->format('Y-m-d H:i:s'),
                'seuil_blocage_minutes' => 30,
                'seuil_live_coding' => 50,
                'reference' => 'aff-filt-' . Str::lower(Str::random(5)),
            ]);
        });

        // Mode création : exclut groupeSameFiliere1 (déjà affecté) et groupeOtherFiliere (autre filière), garde groupeSameFiliere2
        $createPayload = $this->actingAs($root)
            ->getJson("/admin/PkgRealisationProjets/affectationProjets/groupes-by-projet?projet_id={$projet->id}")
            ->assertOk();
        $createPayload->assertJsonPath('default_groupe_id', $groupeSameFiliere1->id);
        $createGroupes = $createPayload->json('items');

        $idsCreate = collect($createGroupes)->pluck('id')->all();
        $this->assertContains($groupeSameFiliere2->id, $idsCreate);
        $this->assertNotContains($groupeSameFiliere1->id, $idsCreate);
        $this->assertNotContains($groupeOtherFiliere->id, $idsCreate);

        // Mode édition : conserve aussi groupeSameFiliere1 quand affectation_id est fourni
        $editGroupes = $this->actingAs($root)
            ->getJson("/admin/PkgRealisationProjets/affectationProjets/groupes-by-projet?projet_id={$projet->id}&affectation_id={$existingAff->id}")
            ->assertOk()
            ->json('items');

        $idsEdit = collect($editGroupes)->pluck('id')->all();
        $this->assertContains($groupeSameFiliere1->id, $idsEdit);
        $this->assertContains($groupeSameFiliere2->id, $idsEdit);
        $this->assertNotContains($groupeOtherFiliere->id, $idsEdit);
    }

    public function test_affectation_projet_v3_store_update_export_pv_and_destroy(): void
    {
        $root = $this->createRootUser();
        $filiere = Filiere::query()->first();
        $annee = AnneeFormation::query()->first();

        if (!$filiere || !$annee) {
            $this->markTestSkipped('Données Filiere/AnneeFormation absentes.');
        }

        $suffix = Str::lower(Str::random(5));
        $groupe = Groupe::create([
            'code' => 'GRP-CRUD-' . $suffix,
            'nom' => 'Groupe CRUD ' . $suffix,
            'filiere_id' => $filiere->id,
            'annee_formation_id' => $annee->id,
            'reference' => 'grp-crud-' . $suffix,
        ]);

        $projet = $this->createTestProjet($filiere, $groupe);

        $storeResp = $this->actingAs($root)
            ->postJson('/admin/PkgRealisationProjets/affectationProjets', [
                'projet_id' => $projet->id,
                'groupe_id' => $groupe->id,
                'annee_formation_id' => $annee->id,
                'date_debut' => now()->format('Y-m-d H:i:s'),
                'date_fin' => now()->addDays(10)->format('Y-m-d H:i:s'),
                'seuil_blocage_minutes' => 35,
                'seuil_live_coding' => 55,
                'echelle_note_cible' => 40,
                'description' => '<p>Affectation V3 test</p>',
            ])
            ->assertStatus(201)
            ->assertJson(['success' => true]);

        $affId = $storeResp->json('item.id');
        $this->assertNotNull(AffectationProjet::find($affId));
        $this->assertFalse(Schema::hasColumn('affectation_projets', 'sous_groupe_id'));

        $indexHtml = $this->actingAs($root)
            ->get('/admin/PkgRealisationProjets/affectationProjets')
            ->assertOk()
            ->getContent();
        $this->assertStringNotContainsString('sous_groupe_id', $indexHtml);
        $this->assertStringNotContainsString('sousGroupes.getData', $indexHtml);
        $this->assertSame(
            "@extends('PkgRealisationProjets::affectationProjet._table')",
            trim(file_get_contents(base_path('modules/PkgRealisationProjets/resources/views/affectationProjet/custom/_table.blade.php')) ?: '')
        );
        $this->assertStringContainsString('permissions.exportPV', $indexHtml);
        $this->assertStringContainsString('/exportPV/', $indexHtml);

        // Doublon (projet_id, groupe_id) bloqué sans sous_groupe_id
        $this->actingAs($root)
            ->postJson('/admin/PkgRealisationProjets/affectationProjets', [
                'projet_id' => $projet->id,
                'groupe_id' => $groupe->id,
                'annee_formation_id' => $annee->id,
                'date_debut' => now()->format('Y-m-d H:i:s'),
                'date_fin' => now()->addDays(10)->format('Y-m-d H:i:s'),
                'seuil_blocage_minutes' => 35,
                'seuil_live_coding' => 55,
                'echelle_note_cible' => 40,
            ])
            ->assertStatus(400);

        // Update V3
        $this->actingAs($root)
            ->putJson("/admin/PkgRealisationProjets/affectationProjets/{$affId}", [
                'projet_id' => $projet->id,
                'groupe_id' => $groupe->id,
                'annee_formation_id' => $annee->id,
                'date_debut' => now()->format('Y-m-d H:i:s'),
                'date_fin' => now()->addDays(12)->format('Y-m-d H:i:s'),
                'seuil_blocage_minutes' => 45,
                'seuil_live_coding' => 60,
                'echelle_note_cible' => 40,
                'description' => '<p>Affectation V3 modifiée</p>',
            ])
            ->assertOk()
            ->assertJson(['success' => true]);

        // exportPV XLSX
        $exportResp = $this->actingAs($root)
            ->get("/admin/PkgRealisationProjets/affectationProjets/exportPV/{$affId}")
            ->assertOk();
        $this->assertStringContainsString('.xlsx', (string) $exportResp->headers->get('content-disposition'));

        // Destroy V3
        $this->actingAs($root)
            ->deleteJson("/admin/PkgRealisationProjets/affectationProjets/{$affId}")
            ->assertOk()
            ->assertJson(['success' => true]);

        $this->assertNull(AffectationProjet::find($affId));
    }
}
