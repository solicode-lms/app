<?php

namespace Tests\Feature\PkgRealisationProjets\RealisationProjet;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Modules\PkgApprenants\Models\Apprenant;
use Modules\PkgApprenants\Models\Groupe;
use Modules\PkgAutorisation\Models\Permission;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgCreationProjet\Models\Livrable;
use Modules\PkgCreationProjet\Models\NatureLivrable;
use Modules\PkgCreationProjet\Models\Projet;
use Modules\PkgCreationProjet\Models\Resource;
use Modules\PkgFormation\Models\AnneeFormation;
use Modules\PkgFormation\Models\Filiere;
use Modules\PkgFormation\Models\Formateur;
use Modules\PkgRealisationProjets\Models\AffectationProjet;
use Modules\PkgRealisationProjets\Models\EtatsRealisationProjet;
use Modules\PkgRealisationProjets\Models\LivrablesRealisation;
use Modules\PkgRealisationProjets\Models\RealisationProjet;
use Modules\PkgRealisationProjets\Services\RealisationProjetService;
use Tests\TestCase;

class RealisationProjetV3CrudTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        $this->afterApplicationCreated(function () {
            try {
                if (
                    !Schema::hasTable('realisation_projets')
                    || !Schema::hasTable('affectation_projets')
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

        if (!Schema::hasTable('realisation_projets') || !Schema::hasTable('affectation_projets')) {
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
            if (!$role->hasPermissionTo($perm)) {
                $role->givePermissionTo($perm);
            }
        }

        $user = User::create([
            'name' => 'User RP V3 ' . $uid,
            'email' => "user_rp_v3_{$uid}@solicode.test",
            'password' => Hash::make('password'),
            'reference' => 'user_rp_v3_' . $uid,
            'must_change_password' => false,
        ]);
        $user->assignRole($role);

        return $user;
    }

    private function createRootUser(): User
    {
        return $this->createUserWithRole('root', [
            'index-realisationProjet', 'show-realisationProjet',
            'create-realisationProjet', 'store-realisationProjet',
            'edit-realisationProjet', 'update-realisationProjet',
            'destroy-realisationProjet',
            'index-livrablesRealisation', 'index-realisationTache',
            'show-apprenant',
        ]);
    }

    private function buildFixtures(): array
    {
        $filiere = Filiere::query()->first();
        $annee = AnneeFormation::query()->first();
        $nature = NatureLivrable::query()->first();
        $etatTodo = EtatsRealisationProjet::where('code', 'TODO')->first() ?? EtatsRealisationProjet::query()->first();
        $etatDone = EtatsRealisationProjet::where('code', 'DONE')->first() ?? EtatsRealisationProjet::where('id', '!=', $etatTodo?->id)->first();

        if (!$filiere || !$annee || !$nature || !$etatTodo || !$etatDone) {
            $this->markTestSkipped('Données de référence absentes pour RealisationProjet.');
        }

        $suffix = Str::lower(Str::random(6));

        $userFormateur1 = $this->createUserWithRole('formateur', [
            'index-realisationProjet', 'show-realisationProjet',
            'edit-realisationProjet', 'update-realisationProjet',
            'index-realisationTache',
        ]);
        $formateur1 = Formateur::create([
            'matricule' => 'MAT-RP1-' . $suffix,
            'nom' => 'Form1',
            'prenom' => 'RP',
            'user_id' => $userFormateur1->id,
            'reference' => 'form-rp1-' . $suffix,
        ]);

        $userFormateur2 = $this->createUserWithRole('formateur', [
            'index-realisationProjet', 'show-realisationProjet',
        ]);
        $formateur2 = Formateur::create([
            'matricule' => 'MAT-RP2-' . $suffix,
            'nom' => 'Form2',
            'prenom' => 'RP',
            'user_id' => $userFormateur2->id,
            'reference' => 'form-rp2-' . $suffix,
        ]);

        $groupe1 = Groupe::create([
            'code' => 'GRP-RP1-' . $suffix,
            'nom' => 'Groupe RP1 ' . $suffix,
            'filiere_id' => $filiere->id,
            'annee_formation_id' => $annee->id,
            'reference' => 'grp-rp1-' . $suffix,
        ]);
        $groupe2 = Groupe::create([
            'code' => 'GRP-RP2-' . $suffix,
            'nom' => 'Groupe RP2 ' . $suffix,
            'filiere_id' => $filiere->id,
            'annee_formation_id' => $annee->id,
            'reference' => 'grp-rp2-' . $suffix,
        ]);

        $userApp1 = $this->createUserWithRole('apprenant', [
            'index-realisationProjet', 'show-realisationProjet',
            'edit-realisationProjet', 'update-realisationProjet',
        ]);
        $apprenant1 = Apprenant::create([
            'nom' => 'App1',
            'prenom' => 'RP',
            'nom_arab' => 'أب1',
            'prenom_arab' => 'ر1',
            'tele_num' => '0600001001',
            'matricule' => 'APP-RP1-' . $suffix,
            'sexe' => 'M',
            'actif' => true,
            'user_id' => $userApp1->id,
            'reference' => 'app-rp1-' . $suffix,
        ]);
        $apprenant1->groupes()->attach($groupe1->id);

        $userAppPeer = $this->createUserWithRole('apprenant', [
            'index-realisationProjet',
        ]);
        $apprenantPeer = Apprenant::create([
            'nom' => 'AppPeer',
            'prenom' => 'RP',
            'nom_arab' => 'أب2',
            'prenom_arab' => 'ر2',
            'tele_num' => '0600001002',
            'matricule' => 'APP-RP2-' . $suffix,
            'sexe' => 'F',
            'actif' => true,
            'user_id' => $userAppPeer->id,
            'reference' => 'app-rp2-' . $suffix,
        ]);
        $apprenantPeer->groupes()->attach($groupe1->id);

        $userAppOther = $this->createUserWithRole('apprenant', [
            'index-realisationProjet',
        ]);
        $apprenantOther = Apprenant::create([
            'nom' => 'AppOther',
            'prenom' => 'RP',
            'nom_arab' => 'أب3',
            'prenom_arab' => 'ر3',
            'tele_num' => '0600001003',
            'matricule' => 'APP-RP3-' . $suffix,
            'sexe' => 'M',
            'actif' => true,
            'user_id' => $userAppOther->id,
            'reference' => 'app-rp3-' . $suffix,
        ]);
        $apprenantOther->groupes()->attach($groupe2->id);

        $projet1 = Projet::create([
            'ordre' => 1,
            'titre' => 'Projet RP1 ' . $suffix,
            'travail_a_faire' => '<p>Réaliser la maquette</p>',
            'critere_de_travail' => '<p>Respecter la charte</p>',
            'filiere_id' => $filiere->id,
            'groupe_id' => $groupe1->id,
            'formateur_id' => $formateur1->id,
            'reference' => 'proj-rp1-' . $suffix,
        ]);
        $projet2 = Projet::create([
            'ordre' => 2,
            'titre' => 'Projet RP2 ' . $suffix,
            'travail_a_faire' => '<p>Travail 2</p>',
            'critere_de_travail' => '<p>Critère 2</p>',
            'filiere_id' => $filiere->id,
            'groupe_id' => $groupe2->id,
            'formateur_id' => $formateur2->id,
            'reference' => 'proj-rp2-' . $suffix,
        ]);

        Resource::create([
            'nom' => 'Guide RP ' . $suffix,
            'lien' => 'https://example.test/guide',
            'projet_id' => $projet1->id,
            'reference' => 'res-rp1-' . $suffix,
        ]);

        $livrable1 = Livrable::create([
            'titre' => 'Repo GitHub ' . $suffix,
            'nature_livrable_id' => $nature->id,
            'projet_id' => $projet1->id,
            'is_affichable_seulement_par_formateur' => false,
            'reference' => 'liv-rp1-' . $suffix,
        ]);
        $livrable2 = Livrable::create([
            'titre' => 'Rapport PDF ' . $suffix,
            'nature_livrable_id' => $nature->id,
            'projet_id' => $projet1->id,
            'is_affichable_seulement_par_formateur' => false,
            'reference' => 'liv-rp2-' . $suffix,
        ]);

        $aff1 = AffectationProjet::withoutEvents(fn () => AffectationProjet::create([
            'projet_id' => $projet1->id,
            'groupe_id' => $groupe1->id,
            'annee_formation_id' => $annee->id,
            'date_debut' => now()->format('Y-m-d H:i:s'),
            'date_fin' => now()->addDays(5)->format('Y-m-d H:i:s'),
            'seuil_blocage_minutes' => 30,
            'seuil_live_coding' => 50,
            'echelle_note_cible' => 20,
            'reference' => 'aff-rp1-' . $suffix,
        ]));
        $aff2 = AffectationProjet::withoutEvents(fn () => AffectationProjet::create([
            'projet_id' => $projet2->id,
            'groupe_id' => $groupe2->id,
            'annee_formation_id' => $annee->id,
            'date_debut' => now()->format('Y-m-d H:i:s'),
            'date_fin' => now()->addDays(5)->format('Y-m-d H:i:s'),
            'seuil_blocage_minutes' => 30,
            'seuil_live_coding' => 50,
            'echelle_note_cible' => 20,
            'reference' => 'aff-rp2-' . $suffix,
        ]));

        $rp1 = RealisationProjet::withoutEvents(fn () => RealisationProjet::create([
            'affectation_projet_id' => $aff1->id,
            'apprenant_id' => $apprenant1->id,
            'etats_realisation_projet_id' => $etatTodo->id,
            'date_debut' => now()->format('Y-m-d H:i:s'),
            'note_cache' => 15,
            'bareme_cache' => 20,
            'progression_validation_cache' => 60,
            'progression_execution_cache' => 80,
            'cache_nombre_tentatives_prototype' => 0,
            'reference' => 'rp1-' . $suffix,
        ]));

        $rpPeer = RealisationProjet::withoutEvents(fn () => RealisationProjet::create([
            'affectation_projet_id' => $aff1->id,
            'apprenant_id' => $apprenantPeer->id,
            'etats_realisation_projet_id' => $etatDone->id,
            'date_debut' => now()->format('Y-m-d H:i:s'),
            'cache_nombre_tentatives_prototype' => 0,
            'reference' => 'rp-peer-' . $suffix,
        ]));

        $rpOther = RealisationProjet::withoutEvents(fn () => RealisationProjet::create([
            'affectation_projet_id' => $aff2->id,
            'apprenant_id' => $apprenantOther->id,
            'etats_realisation_projet_id' => $etatDone->id,
            'date_debut' => now()->format('Y-m-d H:i:s'),
            'cache_nombre_tentatives_prototype' => 0,
            'reference' => 'rp-other-' . $suffix,
        ]));

        LivrablesRealisation::create([
            'livrable_id' => $livrable1->id,
            'lien' => 'https://github.com/solicode/rp-' . $suffix,
            'titre' => 'Code source',
            'realisation_projet_id' => $rp1->id,
            'reference' => 'lr-rp1-' . $suffix,
        ]);

        return compact(
            'suffix', 'groupe1', 'groupe2', 'etatTodo', 'etatDone',
            'userFormateur1', 'userFormateur2', 'userApp1', 'userAppOther',
            'apprenant1', 'apprenantPeer', 'apprenantOther',
            'aff1', 'aff2', 'rp1', 'rpPeer', 'rpOther', 'livrable1', 'livrable2'
        );
    }

    public function test_realisation_projet_v3_index_html_json_cards_livrables_and_filters(): void
    {
        $root = $this->createRootUser();
        $fx = $this->buildFixtures();

        $html = $this->actingAs($root)
            ->get('/admin/PkgRealisationProjets/realisationProjets')
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('dataGrid', $html);
        $this->assertStringContainsString('data-guide-button="inline"', $html);
        $this->assertStringContainsString('realisationProjet.livrablesRealisations', $html);
        $this->assertMatchesRegularExpression('/<th>\s*' . preg_quote(ucfirst(__('PkgRealisationProjets::realisationProjet.livrables')), '/') . '\s*<\/th>/s', $html);

        // Filtre par AffectationProjet.Groupe_id
        $byGroup = $this->actingAs($root)
            ->getJson('/admin/PkgRealisationProjets/realisationProjets?filters[AffectationProjet.Groupe_id]=' . $fx['groupe1']->id)
            ->assertOk()
            ->json();

        $ids = collect($byGroup['data'])->pluck('id')->all();
        $this->assertContains($fx['rp1']->id, $ids);
        $this->assertContains($fx['rpPeer']->id, $ids);
        $this->assertNotContains($fx['rpOther']->id, $ids);

        $item1 = collect($byGroup['data'])->firstWhere('id', $fx['rp1']->id);
        $this->assertNotNull($item1);
        $this->assertArrayHasKey('projet_card', $item1);
        $this->assertSame(60.0, (float) ($item1['progression']['validation'] ?? 0));
        $this->assertSame(20.0, (float) ($item1['progression']['non_valide'] ?? 0));
        $this->assertSame(75.0, (float) ($item1['note_summary']['pourcentage'] ?? 0));
        $this->assertCount(1, $item1['livrables_realises']);
        $this->assertSame('https://github.dev/solicode/rp-' . $fx['suffix'], $item1['livrables_realises'][0]['dev_url'] ?? null);
        $this->assertCount(1, $item1['livrables_manquants']);
        $this->assertSame($fx['livrable2']->titre, $item1['livrables_manquants'][0]['titre'] ?? null);

        // Filtre par état et apprenant
        $byEtat = $this->actingAs($root)
            ->getJson('/admin/PkgRealisationProjets/realisationProjets?filters[etats_realisation_projet_id]=' . $fx['etatTodo']->id . '&filters[apprenant_id]=' . $fx['apprenant1']->id)
            ->assertOk()
            ->json('data');
        $etatIds = collect($byEtat)->pluck('id')->all();
        $this->assertContains($fx['rp1']->id, $etatIds);
        $this->assertNotContains($fx['rpPeer']->id, $etatIds);
    }

    public function test_realisation_projet_v3_role_scoping_formateur_vs_apprenant_group(): void
    {
        $fx = $this->buildFixtures();

        // Formateur 1 ne voit que les réalisations de ses projets
        $formItems = collect(
            $this->actingAs($fx['userFormateur1'])
                ->getJson('/admin/PkgRealisationProjets/realisationProjets')
                ->assertOk()
                ->json('data')
        )->pluck('id')->all();

        $this->assertContains($fx['rp1']->id, $formItems);
        $this->assertContains($fx['rpPeer']->id, $formItems);
        $this->assertNotContains($fx['rpOther']->id, $formItems);

        // Apprenant 1 voit les réalisations de son groupe (rp1 + rpPeer) mais pas celles d'un autre groupe
        $appItems = collect(
            $this->actingAs($fx['userApp1'])
                ->getJson('/admin/PkgRealisationProjets/realisationProjets')
                ->assertOk()
                ->json('data')
        )->pluck('id')->all();

        $this->assertContains($fx['rp1']->id, $appItems);
        $this->assertContains($fx['rpPeer']->id, $appItems);
        $this->assertNotContains($fx['rpOther']->id, $appItems);
    }

    public function test_realisation_projet_v3_inline_patch_rules_and_v1_apprenant_cohabitation(): void
    {
        $fx = $this->buildFixtures();
        $etatProtected = EtatsRealisationProjet::where('is_editable_by_formateur', true)->first();

        // Patch inline autorisé pour Formateur 1 avec ETag
        $meta = $this->actingAs($fx['userFormateur1'])
            ->getJson("/admin/PkgRealisationProjets/realisationProjets/{$fx['rp1']->id}/field/etats_realisation_projet_id/meta")
            ->assertOk()
            ->json();

        $this->actingAs($fx['userFormateur1'])
            ->withHeaders(['If-Match' => $meta['etag']])
            ->patchJson("/admin/PkgRealisationProjets/realisationProjets/{$fx['rp1']->id}/inline", [
                'changes' => ['etats_realisation_projet_id' => $fx['etatDone']->id],
            ])
            ->assertOk();

        // Blocage beforeUpdateRules pour apprenant sur état réservé formateur
        if ($etatProtected) {
            $this->actingAs($fx['userApp1']);
            $service = app(RealisationProjetService::class);
            $thrown = false;
            try {
                $data = ['etats_realisation_projet_id' => $etatProtected->id];
                $service->beforeUpdateRules($data, $fx['rpPeer']->id);
            } catch (ValidationException $e) {
                $thrown = array_key_exists('etats_realisation_projet_id', $e->errors());
            }
            $this->assertTrue($thrown, 'Un apprenant ne doit pas pouvoir affecter un état réservé au formateur.');
        }

        // Blocage cohérence date_debut > date_fin
        $this->actingAs($fx['userFormateur1']);
        $service = app(RealisationProjetService::class);
        $dateThrown = false;
        try {
            $badDates = [
                'date_debut' => '2026-12-30 10:00:00',
                'date_fin' => '2026-12-20 10:00:00',
            ];
            $service->beforeUpdateRules($badDates, $fx['rp1']->id);
        } catch (ValidationException $e) {
            $dateThrown = array_key_exists('date_fin', $e->errors());
        }
        $this->assertTrue($dateThrown);

        // Cohabitation parent V1 Apprenant (_show embarque realisationProjet._index V3)
        $root = $this->createRootUser();
        $apprenantHtml = $this->actingAs($root)
            ->get("/admin/PkgApprenants/apprenants/{$fx['apprenant1']->id}")
            ->assertOk()
            ->getContent();
        $this->assertStringContainsString("realisationprojet-apprenant-show-{$fx['apprenant1']->id}-crud", $apprenantHtml);
    }
}
