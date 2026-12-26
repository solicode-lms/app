<?php

namespace Tests\Feature\PkgRealisationProjets\LivrablesRealisation;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Modules\PkgApprenants\Models\Apprenant;
use Modules\PkgApprenants\Models\Groupe;
use Modules\PkgAutorisation\Models\Permission;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgCreationProjet\Models\Livrable;
use Modules\PkgCreationProjet\Models\NatureLivrable;
use Modules\PkgCreationProjet\Models\Projet;
use Modules\PkgFormation\Models\AnneeFormation;
use Modules\PkgFormation\Models\Filiere;
use Modules\PkgFormation\Models\Formateur;
use Modules\PkgRealisationProjets\Models\AffectationProjet;
use Modules\PkgRealisationProjets\Models\EtatsRealisationProjet;
use Modules\PkgRealisationProjets\Models\LivrablesRealisation;
use Modules\PkgRealisationProjets\Models\RealisationProjet;
use Tests\TestCase;

class LivrablesRealisationV3CrudTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        $this->afterApplicationCreated(function () {
            try {
                if (
                    !Schema::hasTable('livrables_realisations')
                    || !Schema::hasTable('realisation_projets')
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

        if (!Schema::hasTable('livrables_realisations') || !Schema::hasTable('realisation_projets')) {
            $this->markTestSkipped('Les tables PkgRealisationProjets ne sont pas migrées.');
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
            $role->givePermissionTo($perm);
        }

        $user = User::create([
            'name' => 'User LR ' . $uid,
            'email' => "user_lr_{$uid}@solicode.test",
            'password' => Hash::make('password'),
            'reference' => 'user_lr_' . $uid,
            'must_change_password' => false,
        ]);
        $user->assignRole($role);

        return $user;
    }

    private function createAdminUser(): User
    {
        return $this->createUserWithRole('root', [
            'index-livrablesRealisation', 'show-livrablesRealisation',
            'create-livrablesRealisation', 'store-livrablesRealisation',
            'edit-livrablesRealisation', 'update-livrablesRealisation',
            'destroy-livrablesRealisation',
            'index-realisationProjet', 'show-realisationProjet',
            'edit-realisationProjet', 'update-realisationProjet',
            'index-realisationTache', 'index-evaluationRealisationProjet',
        ]);
    }

    private function buildFixtures(): array
    {
        $filiere = Filiere::query()->first();
        $annee = AnneeFormation::query()->first();
        $nature = NatureLivrable::query()->first();
        $etat = EtatsRealisationProjet::query()->first();
        if (!$filiere || !$annee || !$nature || !$etat) {
            $this->markTestSkipped('Données de référence absentes pour LivrablesRealisation.');
        }

        $suffix = Str::lower(Str::random(6));

        $userFormateur1 = $this->createUserWithRole('formateur', [
            'index-livrablesRealisation', 'show-livrablesRealisation',
            'create-livrablesRealisation', 'store-livrablesRealisation',
            'edit-livrablesRealisation', 'update-livrablesRealisation',
            'destroy-livrablesRealisation',
        ]);
        $formateur1 = Formateur::create([
            'matricule' => 'MAT-LR1-' . $suffix,
            'nom' => 'Form1',
            'prenom' => 'LR',
            'user_id' => $userFormateur1->id,
            'reference' => 'form-lr1-' . $suffix,
        ]);

        $userFormateur2 = $this->createUserWithRole('formateur', [
            'index-livrablesRealisation', 'show-livrablesRealisation',
        ]);
        $formateur2 = Formateur::create([
            'matricule' => 'MAT-LR2-' . $suffix,
            'nom' => 'Form2',
            'prenom' => 'LR',
            'user_id' => $userFormateur2->id,
            'reference' => 'form-lr2-' . $suffix,
        ]);

        $groupe = Groupe::create([
            'code' => 'GRP-LR-' . $suffix,
            'nom' => 'Groupe LR ' . $suffix,
            'filiere_id' => $filiere->id,
            'annee_formation_id' => $annee->id,
            'reference' => 'grp-lr-' . $suffix,
        ]);

        $userApp1 = $this->createUserWithRole('apprenant', [
            'index-livrablesRealisation', 'show-livrablesRealisation',
            'create-livrablesRealisation', 'store-livrablesRealisation',
            'edit-livrablesRealisation', 'update-livrablesRealisation',
        ]);
        $apprenant1 = Apprenant::create([
            'nom' => 'App1',
            'prenom' => 'LR',
            'nom_arab' => 'أب1',
            'prenom_arab' => 'ت1',
            'tele_num' => '0600000001',
            'matricule' => 'APP-LR1-' . $suffix,
            'sexe' => 'M',
            'actif' => true,
            'user_id' => $userApp1->id,
            'reference' => 'app-lr1-' . $suffix,
        ]);

        $userApp2 = $this->createUserWithRole('apprenant', [
            'index-livrablesRealisation', 'show-livrablesRealisation',
        ]);
        $apprenant2 = Apprenant::create([
            'nom' => 'App2',
            'prenom' => 'LR',
            'nom_arab' => 'أب2',
            'prenom_arab' => 'ت2',
            'tele_num' => '0600000002',
            'matricule' => 'APP-LR2-' . $suffix,
            'sexe' => 'F',
            'actif' => true,
            'user_id' => $userApp2->id,
            'reference' => 'app-lr2-' . $suffix,
        ]);

        $projet1 = Projet::create([
            'ordre' => 1,
            'titre' => 'Projet LR1 ' . $suffix,
            'travail_a_faire' => '<p>Travail 1</p>',
            'critere_de_travail' => '<p>Critère 1</p>',
            'filiere_id' => $filiere->id,
            'groupe_id' => $groupe->id,
            'formateur_id' => $formateur1->id,
            'reference' => 'proj-lr1-' . $suffix,
        ]);
        $projet2 = Projet::create([
            'ordre' => 2,
            'titre' => 'Projet LR2 ' . $suffix,
            'travail_a_faire' => '<p>Travail 2</p>',
            'critere_de_travail' => '<p>Critère 2</p>',
            'filiere_id' => $filiere->id,
            'groupe_id' => $groupe->id,
            'formateur_id' => $formateur2->id,
            'reference' => 'proj-lr2-' . $suffix,
        ]);

        $livrable1 = Livrable::create([
            'titre' => 'Dépôt GitHub ' . $suffix,
            'nature_livrable_id' => $nature->id,
            'projet_id' => $projet1->id,
            'is_affichable_seulement_par_formateur' => false,
            'reference' => 'liv-lr1-' . $suffix,
        ]);
        $livrable2 = Livrable::create([
            'titre' => 'Présentation ' . $suffix,
            'nature_livrable_id' => $nature->id,
            'projet_id' => $projet1->id,
            'is_affichable_seulement_par_formateur' => false,
            'reference' => 'liv-lr2-' . $suffix,
        ]);

        $aff1 = AffectationProjet::withoutEvents(fn () => AffectationProjet::create([
            'projet_id' => $projet1->id,
            'groupe_id' => $groupe->id,
            'annee_formation_id' => $annee->id,
            'date_debut' => now()->format('Y-m-d H:i:s'),
            'date_fin' => now()->addDays(7)->format('Y-m-d H:i:s'),
            'seuil_blocage_minutes' => 30,
            'seuil_live_coding' => 50,
            'reference' => 'aff-lr1-' . $suffix,
        ]));
        $aff2 = AffectationProjet::withoutEvents(fn () => AffectationProjet::create([
            'projet_id' => $projet2->id,
            'groupe_id' => $groupe->id,
            'annee_formation_id' => $annee->id,
            'date_debut' => now()->format('Y-m-d H:i:s'),
            'date_fin' => now()->addDays(7)->format('Y-m-d H:i:s'),
            'seuil_blocage_minutes' => 30,
            'seuil_live_coding' => 50,
            'reference' => 'aff-lr2-' . $suffix,
        ]));

        $rpApp1 = RealisationProjet::withoutEvents(fn () => RealisationProjet::create([
            'affectation_projet_id' => $aff1->id,
            'apprenant_id' => $apprenant1->id,
            'etats_realisation_projet_id' => $etat->id,
            'date_debut' => now()->format('Y-m-d H:i:s'),
            'cache_nombre_tentatives_prototype' => 0,
            'reference' => 'rp-lr1-' . $suffix,
        ]));
        $rpApp2 = RealisationProjet::withoutEvents(fn () => RealisationProjet::create([
            'affectation_projet_id' => $aff1->id,
            'apprenant_id' => $apprenant2->id,
            'etats_realisation_projet_id' => $etat->id,
            'date_debut' => now()->format('Y-m-d H:i:s'),
            'cache_nombre_tentatives_prototype' => 0,
            'reference' => 'rp-lr2-' . $suffix,
        ]));
        $rpOtherForm = RealisationProjet::withoutEvents(fn () => RealisationProjet::create([
            'affectation_projet_id' => $aff2->id,
            'apprenant_id' => $apprenant2->id,
            'etats_realisation_projet_id' => $etat->id,
            'date_debut' => now()->format('Y-m-d H:i:s'),
            'cache_nombre_tentatives_prototype' => 0,
            'reference' => 'rp-lr3-' . $suffix,
        ]));

        $lrGithub = LivrablesRealisation::create([
            'livrable_id' => $livrable1->id,
            'lien' => 'https://github.com/solicode/repo-' . $suffix,
            'titre' => 'Repo GitHub ' . $suffix,
            'realisation_projet_id' => $rpApp1->id,
            'reference' => 'lr-gh-' . $suffix,
        ]);
        $lrSlides = LivrablesRealisation::create([
            'livrable_id' => $livrable2->id,
            'lien' => 'https://docs.google.com/presentation/' . $suffix,
            'titre' => 'Slides ' . $suffix,
            'realisation_projet_id' => $rpApp2->id,
            'reference' => 'lr-sl-' . $suffix,
        ]);
        $lrOtherForm = LivrablesRealisation::create([
            'livrable_id' => $livrable1->id,
            'lien' => 'https://github.com/other/repo-' . $suffix,
            'titre' => 'Autre Formateur ' . $suffix,
            'realisation_projet_id' => $rpOtherForm->id,
            'reference' => 'lr-of-' . $suffix,
        ]);

        return compact(
            'suffix', 'userFormateur1', 'userFormateur2', 'userApp1', 'userApp2',
            'livrable1', 'livrable2', 'rpApp1', 'rpApp2', 'rpOtherForm',
            'lrGithub', 'lrSlides', 'lrOtherForm'
        );
    }

    public function test_livrables_realisation_v3_index_html_json_filters_and_github_dev_url(): void
    {
        $admin = $this->createAdminUser();
        $fx = $this->buildFixtures();

        $htmlResp = $this->actingAs($admin)
            ->get('/admin/PkgRealisationProjets/livrablesRealisations')
            ->assertOk();
        $html = $htmlResp->getContent();
        $this->assertStringContainsString('dataGrid(', $html);
        $this->assertStringContainsString('item.github_dev_url', $html);

        $jsonResp = $this->actingAs($admin)
            ->getJson('/admin/PkgRealisationProjets/livrablesRealisations?filters[livrable_id]=' . $fx['livrable1']->id)
            ->assertOk();

        $items = collect($jsonResp->json('data'));
        $ghItem = $items->firstWhere('id', $fx['lrGithub']->id);
        $this->assertNotNull($ghItem);
        $this->assertTrue((bool) ($ghItem['is_github_link'] ?? false));
        $this->assertSame(
            'https://github.dev/solicode/repo-' . $fx['suffix'],
            $ghItem['github_dev_url'] ?? null
        );
        $this->assertNull($items->firstWhere('id', $fx['lrSlides']->id));

        $jsonByRp = $this->actingAs($admin)
            ->getJson('/admin/PkgRealisationProjets/livrablesRealisations?filters[realisation_projet_id]=' . $fx['rpApp2']->id)
            ->assertOk();
        $itemsByRp = collect($jsonByRp->json('data'));
        $slItem = $itemsByRp->firstWhere('id', $fx['lrSlides']->id);
        $this->assertNotNull($slItem);
        $this->assertFalse((bool) ($slItem['is_github_link'] ?? true));
        $this->assertNull($slItem['github_dev_url'] ?? null);
        $this->assertNull($itemsByRp->firstWhere('id', $fx['lrGithub']->id));
    }

    public function test_livrables_realisation_v3_role_scoping_apprenant_vs_formateur(): void
    {
        $fx = $this->buildFixtures();

        // Apprenant 1 ne voit que son propre livrable
        $appItems = collect(
            $this->actingAs($fx['userApp1'])
                ->getJson('/admin/PkgRealisationProjets/livrablesRealisations')
                ->assertOk()
                ->json('data')
        )->pluck('id')->all();

        $this->assertContains($fx['lrGithub']->id, $appItems);
        $this->assertNotContains($fx['lrSlides']->id, $appItems);
        $this->assertNotContains($fx['lrOtherForm']->id, $appItems);

        // Formateur 1 voit les livrables de ses apprenants (rpApp1 & rpApp2) mais pas ceux d'un autre formateur
        $formItems = collect(
            $this->actingAs($fx['userFormateur1'])
                ->getJson('/admin/PkgRealisationProjets/livrablesRealisations')
                ->assertOk()
                ->json('data')
        )->pluck('id')->all();

        $this->assertContains($fx['lrGithub']->id, $formItems);
        $this->assertContains($fx['lrSlides']->id, $formItems);
        $this->assertNotContains($fx['lrOtherForm']->id, $formItems);
    }

    public function test_livrables_realisation_v3_crud_validation_inline_and_v1_parent_cohabitation(): void
    {
        $admin = $this->createAdminUser();
        $fx = $this->buildFixtures();

        // Validation URL invalide -> 422
        $this->actingAs($admin)
            ->postJson('/admin/PkgRealisationProjets/livrablesRealisations', [
                'livrable_id' => $fx['livrable1']->id,
                'lien' => 'pas-une-url',
                'titre' => 'Invalide',
                'realisation_projet_id' => $fx['rpApp1']->id,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['lien']);

        // Store valide -> 201
        $storeResp = $this->actingAs($admin)
            ->postJson('/admin/PkgRealisationProjets/livrablesRealisations', [
                'livrable_id' => $fx['livrable2']->id,
                'lien' => 'https://github.com/solicode/new-' . $fx['suffix'],
                'titre' => 'Nouveau Livrable ' . $fx['suffix'],
                'description' => '<p>Description</p>',
                'realisation_projet_id' => $fx['rpApp1']->id,
            ])
            ->assertStatus(201)
            ->assertJsonPath('item.is_github_link', true)
            ->assertJsonPath('item.github_dev_url', 'https://github.dev/solicode/new-' . $fx['suffix']);

        $createdId = $storeResp->json('item.id');
        $this->assertNotNull($createdId);

        // Update -> 200
        $this->actingAs($admin)
            ->putJson("/admin/PkgRealisationProjets/livrablesRealisations/{$createdId}", [
                'livrable_id' => $fx['livrable2']->id,
                'lien' => 'https://github.com/solicode/upd-' . $fx['suffix'],
                'titre' => 'Titre Modifié ' . $fx['suffix'],
                'description' => '<p>Description maj</p>',
                'realisation_projet_id' => $fx['rpApp1']->id,
            ])
            ->assertOk()
            ->assertJsonPath('item.titre', 'Titre Modifié ' . $fx['suffix']);

        // Inline patch + ETag -> 200
        $metaResp = $this->actingAs($admin)
            ->getJson("/admin/PkgRealisationProjets/livrablesRealisations/{$createdId}/field/titre/meta")
            ->assertOk();
        $etag = $metaResp->json('etag');

        $this->actingAs($admin)
            ->withHeaders(['If-Match' => $etag])
            ->patchJson("/admin/PkgRealisationProjets/livrablesRealisations/{$createdId}/inline", [
                'changes' => ['titre' => 'Titre Inline ' . $fx['suffix']],
            ])
            ->assertOk()
            ->assertJsonPath('item.titre', 'Titre Inline ' . $fx['suffix']);

        // Destroy -> 200
        $this->actingAs($admin)
            ->deleteJson("/admin/PkgRealisationProjets/livrablesRealisations/{$createdId}")
            ->assertOk();
        $this->assertNull(LivrablesRealisation::find($createdId));

        // Cohabitation parent V3 RealisationProjet (index embarque l'onglet EditHasMany livrablesRealisations + show JSON)
        $this->assertSame(
            "@extends('PkgRealisationProjets::livrablesRealisation._table')",
            trim(file_get_contents(base_path('modules/PkgRealisationProjets/resources/views/livrablesRealisation/custom/_table.blade.php')) ?: '')
        );
        $lrIndexHtml = $this->actingAs($admin)
            ->get('/admin/PkgRealisationProjets/livrablesRealisations')
            ->assertOk()
            ->getContent();
        $this->assertStringContainsString('github_dev_url', $lrIndexHtml);

        $rpIndexHtml = $this->actingAs($admin)
            ->get('/admin/PkgRealisationProjets/realisationProjets')
            ->assertOk()
            ->getContent();
        $this->assertStringContainsString('realisationProjet.livrablesRealisations', $rpIndexHtml);

        $showJson = $this->actingAs($admin)
            ->getJson("/admin/PkgRealisationProjets/realisationProjets/{$fx['rpApp1']->id}")
            ->assertOk()
            ->json();
        $this->assertArrayHasKey('livrablesRealisations_count', $showJson['relations'] ?? []);
    }
}
