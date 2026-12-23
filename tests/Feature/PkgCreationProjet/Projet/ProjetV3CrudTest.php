<?php

namespace Tests\Feature\PkgCreationProjet\Projet;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Modules\Core\App\Exceptions\BlException;
use Modules\PkgApprenants\Models\Groupe;
use Modules\PkgAutorisation\Models\Permission;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgCreationProjet\Models\Projet;
use Modules\PkgCreationProjet\Models\Resource;
use Modules\PkgCreationProjet\Services\ProjetService;
use Modules\PkgCreationTache\Models\Tache;
use Modules\PkgFormation\Models\AnneeFormation;
use Modules\PkgFormation\Models\Filiere;
use Modules\PkgFormation\Models\Formateur;
use Modules\PkgRealisationProjets\Models\AffectationProjet;
use Modules\PkgSessions\Models\SessionFormation;
use Tests\TestCase;

class ProjetV3CrudTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        $this->afterApplicationCreated(function () {
            try {
                if (
                    !Schema::hasTable('projets')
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
            if (!Schema::hasTable('projets') || !Schema::hasTable('seance_formations')) {
                $this->markTestSkipped('Les tables PkgCreationProjet ne sont pas migrées.');
            }
        } catch (\Throwable $e) {
            $this->markTestSkipped('Base de test indisponible : ' . $e->getMessage());
        }
    }

    private function createUserWithRole(string $roleName, array $permissions): User
    {
        $uid = Str::lower(Str::random(8));
        $role = Role::firstOrCreate(
            ['name' => $roleName, 'guard_name' => 'web'],
            ['reference' => $roleName]
        );

        foreach ($permissions as $permName) {
            $perm = Permission::firstOrCreate(
                ['name' => $permName, 'guard_name' => 'web'],
                ['reference' => $permName]
            );
            if (!$role->hasPermissionTo($perm)) {
                $role->givePermissionTo($perm);
            }
        }

        $user = User::create([
            'name' => 'User Projet J4 ' . $uid,
            'email' => "user_projet_j4_{$uid}@solicode.test",
            'password' => Hash::make('password'),
            'reference' => 'user_projet_j4_' . $uid,
            'must_change_password' => false,
        ]);
        $user->assignRole($role);

        return $user;
    }

    public function test_projet_v3_index_html_json_cards_permissions_filters_and_tabs(): void
    {
        $admin = $this->createUserWithRole('admin', [
            'index-projet', 'show-projet', 'create-projet', 'store-projet',
            'edit-projet', 'update-projet', 'destroy-projet', 'clonerProjet-projet',
            'index-tache', 'index-livrable', 'index-resource', 'index-mobilisationUa',
            'index-equipeProjet', 'index-affectationProjet',
        ]);

        $filiere1 = Filiere::query()->first();
        $annee = AnneeFormation::query()->first();
        $formateur = Formateur::query()->first();

        if (!$filiere1 || !$annee || !$formateur) {
            $this->markTestSkipped('Données Filiere/AnneeFormation/Formateur absentes.');
        }

        $suffix = Str::lower(Str::random(5));
        $filiere2 = Filiere::create([
            'code' => 'FIL-P2-' . $suffix,
            'nom' => 'Filière P2 ' . $suffix,
            'reference' => 'fil-p2-' . $suffix,
        ]);
        $groupe1 = Groupe::create([
            'code' => 'GRP-P1-' . $suffix,
            'nom' => 'Groupe P1 ' . $suffix,
            'filiere_id' => $filiere1->id,
            'annee_formation_id' => $annee->id,
            'reference' => 'grp-p1-' . $suffix,
        ]);
        $groupe2 = Groupe::create([
            'code' => 'GRP-P2-' . $suffix,
            'nom' => 'Groupe P2 ' . $suffix,
            'filiere_id' => $filiere2->id,
            'annee_formation_id' => $annee->id,
            'reference' => 'grp-p2-' . $suffix,
        ]);

        $projet1 = Projet::create([
            'ordre' => 1,
            'titre' => 'Projet J4 Alpha ' . $suffix,
            'travail_a_faire' => '<p>Travail 1</p>',
            'critere_de_travail' => '<p>Critère 1</p>',
            'filiere_id' => $filiere1->id,
            'groupe_id' => $groupe1->id,
            'formateur_id' => $formateur->id,
            'reference' => 'proj-j4-a-' . $suffix,
        ]);
        $projet2 = Projet::create([
            'ordre' => 2,
            'titre' => 'Projet J4 Beta ' . $suffix,
            'travail_a_faire' => '<p>Travail 2</p>',
            'critere_de_travail' => '<p>Critère 2</p>',
            'filiere_id' => $filiere2->id,
            'groupe_id' => $groupe2->id,
            'formateur_id' => $formateur->id,
            'reference' => 'proj-j4-b-' . $suffix,
        ]);

        AffectationProjet::withoutEvents(function () use ($projet1, $groupe1, $annee, $suffix) {
            AffectationProjet::create([
                'projet_id' => $projet1->id,
                'groupe_id' => $groupe1->id,
                'annee_formation_id' => $annee->id,
                'date_debut' => now()->format('Y-m-d H:i:s'),
                'date_fin' => now()->addDays(5)->format('Y-m-d H:i:s'),
                'seuil_blocage_minutes' => 30,
                'seuil_live_coding' => 50,
                'reference' => 'aff-p1-' . $suffix,
            ]);
        });

        Resource::create([
            'nom' => 'Doc J4 ' . $suffix,
            'lien' => 'https://example.test/doc',
            'projet_id' => $projet1->id,
            'reference' => 'res-j4-' . $suffix,
        ]);

        $html = $this->actingAs($admin)
            ->get('/admin/PkgCreationProjet/projets')
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('dataGrid', $html);
        $this->assertStringContainsString('gappProjetInit', $html);
        $this->assertMatchesRegularExpression('/<thead>.*?<th>\s*' . preg_quote(ucfirst(__('PkgCreationProjet::livrable.plural')), '/') . '\s*<\/th>/s', $html);
        $this->assertDoesNotMatchRegularExpression('/<div id="projet-data-container"[^>]*>.*?<thead>.*?<th>\s*' . preg_quote(ucfirst(__('PkgCreationProjet::projet.plural')), '/') . '\s*<\/th>/s', $html);
        foreach ([
            'projet.affectationProjets',
            'projet.mobilisationUas',
            'projet.equipeProjets',
            'projet.taches',
            'projet.livrables',
            'projet.resources',
        ] as $childChannel) {
            $this->assertStringContainsString($childChannel, $html);
        }

        // JSON & permissions & card fields
        $json = $this->actingAs($admin)
            ->getJson("/admin/PkgCreationProjet/projets?filters[filiere_id]={$filiere1->id}&filters[affectationProjets.groupe_id]={$groupe1->id}")
            ->assertOk()
            ->assertJsonStructure([
                'data',
                'meta',
                'stats',
                'permissions' => ['clonerProjet', 'voirTaches'],
            ])
            ->json();

        $this->assertTrue($json['permissions']['clonerProjet']);
        $this->assertTrue($json['permissions']['voirTaches']);

        $ids = collect($json['data'])->pluck('id')->all();
        $this->assertContains($projet1->id, $ids);
        $this->assertNotContains($projet2->id, $ids);

        $item1 = collect($json['data'])->firstWhere('id', $projet1->id);
        $this->assertArrayHasKey('affectationProjets_items', $item1);
        $this->assertArrayHasKey('mobilisationUas_items', $item1);
        $this->assertArrayHasKey('resources_items', $item1);
        $this->assertArrayHasKey('livrables_items', $item1);
        $this->assertCount(1, $item1['resources_items']);

        // Vérifie que le filtre session_formation_id est retiré et que les 4 stats Projet sont exposées
        $filterFields = collect(app(ProjetService::class)->getFieldsFilterable())->pluck('field')->all();
        $this->assertNotContains('session_formation_id', $filterFields);
        $statCodes = collect($json['stats'])->pluck('code')->all();
        $this->assertSame(['total', 'affected', 'unassigned', 'evaluated'], $statCodes);

        // Vérifie que EditHasMany AffectationProjet filtré sur un projet sans affectations renvoie Total = 0 (et non 11)
        $affJson = $this->actingAs($admin)
            ->getJson("/admin/PkgRealisationProjets/affectationProjets?filters[projet_id]={$projet2->id}")
            ->assertOk()
            ->json();
        $this->assertSame([], $affJson['data']);
        $this->assertSame(0, $affJson['stats'][0]['value'] ?? -1);

        // Vérifie que le formateur ne reçoit que ses propres groupes dans getFormateurSelectCollections()
        $otherFormateur = Formateur::create([
            'matricule' => 'MAT-OWN-' . $suffix,
            'nom' => 'OwnerF',
            'prenom' => 'Test',
            'user_id' => $this->createUserWithRole('formateur', ['index-projet'])->id,
            'reference' => 'form-own-' . $suffix,
        ]);
        $userScoped = User::findOrFail($otherFormateur->user_id);
        $otherFormateur->groupes()->attach($groupe1->id);

        $this->actingAs($userScoped);
        $collections = app(ProjetService::class)->getFormateurSelectCollections();
        $scopedGroupeIds = $collections['groupes']->pluck('id')->all();
        $this->assertContains($groupe1->id, $scopedGroupeIds);
        $this->assertNotContains($groupe2->id, $scopedGroupeIds);
    }

    public function test_projet_v3_create_defaults_data_calcul_and_business_rules(): void
    {
        $filiere = Filiere::query()->first();
        $annee = AnneeFormation::query()->first();
        if (!$filiere || !$annee) {
            $this->markTestSkipped('Données Filiere/AnneeFormation absentes.');
        }

        $suffix = Str::lower(Str::random(5));
        $userFormateur = $this->createUserWithRole('formateur', [
            'index-projet', 'show-projet', 'create-projet', 'store-projet',
            'edit-projet', 'update-projet', 'destroy-projet', 'clonerProjet-projet',
        ]);
        $formateur = Formateur::create([
            'matricule' => 'MAT-J4-' . $suffix,
            'nom' => 'NomJ4',
            'prenom' => 'PrenomJ4',
            'user_id' => $userFormateur->id,
            'reference' => 'form-j4-' . $suffix,
        ]);
        $groupe = Groupe::create([
            'code' => 'GRP-F4-' . $suffix,
            'nom' => 'Groupe F4 ' . $suffix,
            'filiere_id' => $filiere->id,
            'annee_formation_id' => $annee->id,
            'reference' => 'grp-f4-' . $suffix,
        ]);
        $formateur->groupes()->attach($groupe->id);

        $otherFiliere = Filiere::create([
            'code' => 'FIL-CHG-' . $suffix,
            'nom' => 'Filière Change ' . $suffix,
            'reference' => 'fil-chg-' . $suffix,
        ]);

        // 1. Pré-remplissage create()
        $createResp = $this->actingAs($userFormateur)
            ->getJson('/admin/PkgCreationProjet/projets/create')
            ->assertOk()
            ->json('item');
        $this->assertEquals($filiere->id, $createResp['filiere_id']);
        $this->assertEquals($groupe->id, $createResp['groupe_id']);

        // 2. dataCalcul depuis SessionFormation
        $session = SessionFormation::create([
            'titre' => 'Session Test J4 ' . $suffix,
            'code' => 'SES-J4-' . $suffix,
            'filiere_id' => $filiere->id,
            'annee_formation_id' => $annee->id,
            'objectifs_pedagogique' => '<p>Objectifs J4</p>',
            'titre_prototype' => 'Prototype J4 ' . $suffix,
            'description_prototype' => '<p>Description prototype J4</p>',
            'titre_projet' => 'Projet J4 ' . $suffix,
            'description_projet' => '<p>Description session J4</p>',
            'contraintes_projet' => '<p>Contraintes session J4</p>',
            'reference' => 'ses-j4-' . $suffix,
        ]);

        $this->actingAs($userFormateur)
            ->postJson('/admin/PkgCreationProjet/projets/data-calcul', [
                'session_formation_id' => $session->id,
                'is_auto_insert_chapitres' => false,
                'is_auto_calcule_note_realisation' => false,
            ])
            ->assertOk()
            ->assertJsonPath('entity.titre', 'Session Test J4 ' . $suffix)
            ->assertJsonPath('entity.travail_a_faire', '<p>Description session J4</p>')
            ->assertJsonPath('entity.critere_de_travail', '<p>Contraintes session J4</p>')
            ->assertJsonPath('entity.is_auto_insert_chapitres', false)
            ->assertJsonPath('entity.is_auto_calcule_note_realisation', false)
            ->assertJsonPath('entity.filiere_id', $filiere->id);

        // 3. Store V3 (sans session_formation_id pour test rapide des livrables par défaut)
        $storeResp = $this->actingAs($userFormateur)
            ->postJson('/admin/PkgCreationProjet/projets', [
                'filiere_id' => $filiere->id,
                'groupe_id' => $groupe->id,
                'titre' => 'Projet Créé V3 ' . $suffix,
                'travail_a_faire' => '<p>Travail créé</p>',
                'critere_de_travail' => '<p>Critère créé</p>',
                'is_auto_insert_chapitres' => true,
                'is_auto_calcule_note_realisation' => false,
            ])
            ->assertStatus(201)
            ->assertJson(['success' => true]);

        // Vérifie l'enregistrement dans UserPackageParametre pour PkgCreationProjet et la réutilisation au create suivant
        $createAfterStore = $this->actingAs($userFormateur)
            ->getJson('/admin/PkgCreationProjet/projets/create')
            ->assertOk()
            ->json('item');
        $this->assertTrue((bool) ($createAfterStore['is_auto_insert_chapitres'] ?? false));
        $this->assertFalse((bool) ($createAfterStore['is_auto_calcule_note_realisation'] ?? true));

        $savedPrefs = app(\Modules\Core\Services\UserPackageParametreService::class)
            ->getParametres($userFormateur->id, 'PkgCreationProjet');
        $this->assertTrue((bool) ($savedPrefs['is_auto_insert_chapitres'] ?? false));
        $this->assertFalse((bool) ($savedPrefs['is_auto_calcule_note_realisation'] ?? true));

        $projetId = $storeResp->json('item.id');
        $projet = Projet::findOrFail($projetId);
        $this->assertSame(1, (int) $projet->ordre);
        $this->assertSame(4, $projet->livrables()->count());

        // 4. beforeUpdateRules bloque la modification de filiere_id
        $projetService = app(ProjetService::class);
        $thrownUpdate = false;
        try {
            $projetService->update($projetId, [
                'filiere_id' => $otherFiliere->id,
                'groupe_id' => $groupe->id,
                'titre' => $projet->titre,
                'travail_a_faire' => $projet->travail_a_faire,
                'critere_de_travail' => $projet->critere_de_travail,
            ]);
        } catch (BlException $e) {
            $thrownUpdate = true;
        }
        $this->assertTrue($thrownUpdate);

        // 5. beforeDeleteRules bloque la suppression quand une affectation existe
        $aff = AffectationProjet::withoutEvents(function () use ($projet, $groupe, $annee, $suffix) {
            return AffectationProjet::create([
                'projet_id' => $projet->id,
                'groupe_id' => $groupe->id,
                'annee_formation_id' => $annee->id,
                'date_debut' => now()->format('Y-m-d H:i:s'),
                'date_fin' => now()->addDays(5)->format('Y-m-d H:i:s'),
                'seuil_blocage_minutes' => 30,
                'seuil_live_coding' => 50,
                'reference' => 'aff-del-' . $suffix,
            ]);
        });

        $thrownDelete = false;
        try {
            $projetService->destroy($projetId);
        } catch (BlException $e) {
            $thrownDelete = true;
        }
        $this->assertTrue($thrownDelete);

        // Nettoyage affectation puis suppression V3 réussie
        AffectationProjet::withoutEvents(fn () => $aff->delete());
        $this->actingAs($userFormateur)
            ->deleteJson("/admin/PkgCreationProjet/projets/{$projetId}")
            ->assertOk()
            ->assertJson(['success' => true]);
        $this->assertNull(Projet::find($projetId));
    }

    public function test_projet_v3_cloner_projet_stateless_and_v1_groupe_cohabitation(): void
    {
        $filiere = Filiere::query()->first();
        $annee = AnneeFormation::query()->first();
        if (!$filiere || !$annee) {
            $this->markTestSkipped('Données Filiere/AnneeFormation absentes.');
        }

        $suffix = Str::lower(Str::random(5));
        $userFormateur = $this->createUserWithRole('formateur', [
            'index-projet', 'clonerProjet-projet', 'edit-groupe', 'index-groupe',
        ]);
        $formateur = Formateur::create([
            'matricule' => 'MAT-CLN-' . $suffix,
            'nom' => 'NomCln',
            'prenom' => 'PrenomCln',
            'user_id' => $userFormateur->id,
            'reference' => 'form-cln-' . $suffix,
        ]);
        $groupe = Groupe::create([
            'code' => 'GRP-CLN-' . $suffix,
            'nom' => 'Groupe CLN ' . $suffix,
            'filiere_id' => $filiere->id,
            'annee_formation_id' => $annee->id,
            'reference' => 'grp-cln-' . $suffix,
        ]);

        $projet = Projet::create([
            'ordre' => 2,
            'titre' => 'Projet Source ' . $suffix,
            'travail_a_faire' => '<p>Travail</p>',
            'critere_de_travail' => '<p>Critère</p>',
            'filiere_id' => $filiere->id,
            'groupe_id' => $groupe->id,
            'formateur_id' => $formateur->id,
            'reference' => 'proj-src-' . $suffix,
        ]);

        Tache::create([
            'ordre' => 1,
            'priorite' => 1,
            'titre' => 'Tâche à Cloner ' . $suffix,
            'projet_id' => $projet->id,
            'reference' => 'tache-cln-' . $suffix,
        ]);
        Resource::create([
            'nom' => 'Ressource Clone ' . $suffix,
            'lien' => 'https://example.test/res',
            'projet_id' => $projet->id,
            'reference' => 'res-cln-' . $suffix,
        ]);

        $cloneResp = $this->actingAs($userFormateur)
            ->getJson("/admin/PkgCreationProjet/projets/clonerProjet/{$projet->id}")
            ->assertOk()
            ->assertJson(['success' => true]);

        $cloneId = $cloneResp->json('data.item.id');
        $clone = Projet::with(['taches', 'resources'])->findOrFail($cloneId);
        $this->assertSame("Projet Source {$suffix} (Cloné)", $clone->titre);
        $this->assertSame($formateur->id, (int) $clone->formateur_id);
        $this->assertCount(1, $clone->taches);
        $this->assertCount(1, $clone->resources);

        // Cohabitation parent V1 Groupe -> projet._index V3
        $admin = $this->createUserWithRole('admin', ['edit-groupe', 'index-groupe', 'index-projet']);
        $this->actingAs($admin)
            ->get("/admin/PkgApprenants/groupes/{$groupe->id}/edit")
            ->assertOk();
    }

    public function test_projet_v3_owned_defaults_single_vs_multiple_groupes(): void
    {
        $filiere = Filiere::query()->first();
        $annee = AnneeFormation::query()->first();
        if (!$filiere || !$annee) {
            $this->markTestSkipped('Données Filiere/AnneeFormation absentes.');
        }

        $suffix = Str::lower(Str::random(5));

        // Cas 1 : Formateur avec 1 seul groupe -> ownedDefaults + create() pré-sélectionnent filiere_id et groupe_id
        $userSingle = $this->createUserWithRole('formateur', ['index-projet', 'create-projet']);
        $formSingle = Formateur::create([
            'matricule' => 'MAT-1G-' . $suffix,
            'nom' => 'SingleG',
            'prenom' => 'Form',
            'user_id' => $userSingle->id,
            'reference' => 'form-1g-' . $suffix,
        ]);
        $groupe1 = Groupe::create([
            'code' => 'GRP-1G-' . $suffix,
            'nom' => 'Groupe 1G ' . $suffix,
            'filiere_id' => $filiere->id,
            'annee_formation_id' => $annee->id,
            'reference' => 'grp-1g-' . $suffix,
        ]);
        $formSingle->groupes()->attach($groupe1->id);

        $indexSingle = $this->actingAs($userSingle)
            ->getJson('/admin/PkgCreationProjet/projets')
            ->assertOk()
            ->json('ownedDefaults');

        $this->assertEquals($formSingle->id, $indexSingle['formateur_id'] ?? null);
        $this->assertEquals($groupe1->id, $indexSingle['groupe_id'] ?? null);
        $this->assertEquals($filiere->id, $indexSingle['filiere_id'] ?? null);

        // Cas 2 : Formateur avec plusieurs groupes (même filière ou différente) -> filiere_id et groupe_id restent à choisir
        $userMulti = $this->createUserWithRole('formateur', ['index-projet', 'create-projet', 'store-projet']);
        $formMulti = Formateur::create([
            'matricule' => 'MAT-2G-' . $suffix,
            'nom' => 'MultiG',
            'prenom' => 'Form',
            'user_id' => $userMulti->id,
            'reference' => 'form-2g-' . $suffix,
        ]);
        $otherFiliere = Filiere::create([
            'code' => 'FIL-2G-' . $suffix,
            'nom' => 'Filiere 2G ' . $suffix,
            'reference' => 'fil-2g-' . $suffix,
        ]);
        $groupe2a = Groupe::create([
            'code' => 'GRP-2A-' . $suffix,
            'nom' => 'Groupe 2A ' . $suffix,
            'filiere_id' => $filiere->id,
            'annee_formation_id' => $annee->id,
            'reference' => 'grp-2a-' . $suffix,
        ]);
        $groupe2b = Groupe::create([
            'code' => 'GRP-2B-' . $suffix,
            'nom' => 'Groupe 2B ' . $suffix,
            'filiere_id' => $otherFiliere->id,
            'annee_formation_id' => $annee->id,
            'reference' => 'grp-2b-' . $suffix,
        ]);
        $formMulti->groupes()->attach([$groupe2a->id, $groupe2b->id]);

        $indexMulti = $this->actingAs($userMulti)
            ->getJson('/admin/PkgCreationProjet/projets')
            ->assertOk()
            ->json('ownedDefaults');

        $this->assertEquals($formMulti->id, $indexMulti['formateur_id'] ?? null);
        $this->assertArrayNotHasKey('groupe_id', $indexMulti);
        $this->assertArrayNotHasKey('filiere_id', $indexMulti);

        $createMulti = $this->actingAs($userMulti)
            ->getJson('/admin/PkgCreationProjet/projets/create')
            ->assertOk()
            ->json('item');

        $this->assertSame('', (string) ($createMulti['groupe_id'] ?? ''));
        $this->assertSame('', (string) ($createMulti['filiere_id'] ?? ''));
    }
}
