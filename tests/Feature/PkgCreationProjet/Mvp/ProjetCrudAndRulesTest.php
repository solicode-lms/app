<?php

namespace Tests\Feature\PkgCreationProjet\Mvp;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Modules\Core\App\Exceptions\BlException;
use Modules\Core\Services\UserPackageParametreService;
use Modules\PkgCreationProjet\Models\Projet;
use Modules\PkgCreationProjet\Models\Resource;
use Modules\PkgCreationProjet\Services\ProjetService;
use Modules\PkgFormation\Models\AnneeFormation;
use Modules\PkgFormation\Models\Filiere;
use Modules\PkgFormation\Models\Formateur;
use Modules\PkgRealisationProjets\Models\AffectationProjet;
use Tests\Concerns\InteractsWithProjetFixtures;
use Tests\TestCase;

class ProjetCrudAndRulesTest extends TestCase
{
    use DatabaseTransactions;
    use InteractsWithProjetFixtures;

    protected function setUp(): void
    {
        parent::setUp();
        $this->ensureProjetTestingTables(['projets', 'affectation_projets', 'livrables', 'resources']);
    }

    public function test_projet_index_html_json_cards_filters_stats_and_hasmany_tabs(): void
    {
        $admin = $this->createUserWithRole('admin', [
            'index-projet', 'show-projet', 'create-projet', 'store-projet',
            'edit-projet', 'update-projet', 'destroy-projet', 'clonerProjet-projet',
            'index-tache', 'index-livrable', 'index-resource', 'index-mobilisationUa',
            'index-equipeProjet', 'index-affectationProjet', 'edit-groupe', 'index-groupe',
        ]);
        $filiere1 = Filiere::query()->first();
        $annee = AnneeFormation::query()->first();
        $formateur = Formateur::query()->first();
        if (!$filiere1 || !$annee || !$formateur) {
            $this->markTestSkipped('Données Filiere/AnneeFormation/Formateur absentes.');
        }

        $filiere2 = $this->createFiliereFixture('P2');
        $groupe1 = $this->createGroupeFixture($filiere1, $annee, 'G1');
        $groupe2 = $this->createGroupeFixture($filiere2, $annee, 'G2');

        $projet1 = $this->createProjetFixture(['ordre' => 1, 'filiere_id' => $filiere1->id, 'groupe_id' => $groupe1->id, 'formateur_id' => $formateur->id]);
        $projet2 = $this->createProjetFixture(['ordre' => 2, 'filiere_id' => $filiere2->id, 'groupe_id' => $groupe2->id, 'formateur_id' => $formateur->id]);
        $this->createAffectationFixture($projet1, $groupe1, $annee);
        Resource::create(['nom' => 'Doc Alpha', 'lien' => 'https://example.test/doc', 'projet_id' => $projet1->id, 'reference' => 'res-' . Str::random(5)]);

        $html = $this->actingAs($admin)->get('/admin/PkgCreationProjet/projets')->assertOk()->getContent();
        $this->assertStringContainsString('dataGrid', $html);
        $this->assertStringContainsString('data-target-dynamic-dropdown="#session_formation_id, #groupe_id"', $html);
        $this->assertStringNotContainsString('gappProjetInit', $html);
        $this->assertMatchesRegularExpression('/<thead>.*?<th>\s*' . preg_quote(ucfirst(__('PkgCreationProjet::livrable.plural')), '/') . '\s*<\/th>/s', $html);
        $this->assertDoesNotMatchRegularExpression('/<div id="projet-data-container"[^>]*>.*?<thead>.*?<th>\s*' . preg_quote(ucfirst(__('PkgCreationProjet::projet.plural')), '/') . '\s*<\/th>/s', $html);
        $this->assertStringNotContainsString('labelProjet', $html);
        foreach (['projet.affectationProjets', 'projet.mobilisationUas', 'projet.equipeProjets', 'projet.taches', 'projet.livrables', 'projet.resources'] as $ch) {
            $this->assertStringContainsString($ch, $html);
        }

        $json = $this->actingAs($admin)
            ->getJson("/admin/PkgCreationProjet/projets?filters[filiere_id]={$filiere1->id}&filters[affectationProjets.groupe_id]={$groupe1->id}")
            ->assertOk()
            ->assertJsonStructure(['data', 'meta', 'stats', 'permissions' => ['clonerProjet', 'voirTaches']])
            ->json();

        $this->assertTrue($json['permissions']['clonerProjet']);
        $this->assertTrue($json['permissions']['voirTaches']);
        $ids = collect($json['data'])->pluck('id')->all();
        $this->assertContains($projet1->id, $ids);
        $this->assertNotContains($projet2->id, $ids);

        $item1 = collect($json['data'])->firstWhere('id', $projet1->id);
        $this->assertCount(1, $item1['resources_items']);
        $this->assertArrayHasKey('affectationProjets_items', $item1);
        $this->assertArrayHasKey('mobilisationUas_items', $item1);
        $this->assertArrayHasKey('livrables_items', $item1);
        $this->assertNotContains('session_formation_id', collect(app(ProjetService::class)->getFieldsFilterable())->pluck('field')->all());
        $this->assertSame(['total', 'affected', 'unassigned', 'evaluated'], collect($json['stats'])->pluck('code')->all());

        $affJson = $this->actingAs($admin)->getJson("/admin/PkgRealisationProjets/affectationProjets?filters[projet_id]={$projet2->id}")->assertOk()->json();
        $this->assertSame([], $affJson['data']);
        $this->assertSame(0, $affJson['stats'][0]['value'] ?? -1);

        $showJson = $this->actingAs($admin)->getJson("/admin/PkgCreationProjet/projets/{$projet1->id}")->assertOk()->getContent();
        $this->assertStringContainsString('livrables_count', $showJson);
        $this->assertStringNotContainsString('LabelProjet', $showJson);
        $this->actingAs($admin)->get("/admin/PkgApprenants/groupes/{$groupe1->id}/edit")->assertOk();
    }

    public function test_projet_validation_422_and_permissions_403_apprenant_and_other_formateur(): void
    {
        $filiere = Filiere::query()->first();
        $annee = AnneeFormation::query()->first();
        if (!$filiere || !$annee) {
            $this->markTestSkipped('Données Filiere/AnneeFormation absentes.');
        }

        $groupe = $this->createGroupeFixture($filiere, $annee, 'SEC');
        $owner = $this->createFormateurWithUser(['index-projet', 'store-projet', 'edit-projet', 'update-projet', 'destroy-projet'], $groupe);
        $otherFormateur = $this->createFormateurWithUser(['index-projet', 'edit-projet', 'update-projet', 'destroy-projet'], $groupe);
        $apprenant = $this->createApprenantWithUser($groupe);

        // 422 champs obligatoires manquants
        $this->actingAs($owner['user'])
            ->postJson('/admin/PkgCreationProjet/projets', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['titre', 'groupe_id', 'filiere_id', 'travail_a_faire', 'critere_de_travail']);

        // 403 Apprenant sur index/store
        $this->actingAs($apprenant['user'])->getJson('/admin/PkgCreationProjet/projets')->assertStatus(403);
        $this->actingAs($apprenant['user'])->postJson('/admin/PkgCreationProjet/projets', ['titre' => 'Interdit'])->assertStatus(403);

        // 403 Autre formateur non propriétaire sur update/destroy
        $projet = $this->createProjetFixture([
            'filiere_id' => $filiere->id,
            'groupe_id' => $groupe->id,
            'formateur_id' => $owner['formateur']->id,
        ]);

        $this->actingAs($otherFormateur['user'])
            ->putJson("/admin/PkgCreationProjet/projets/{$projet->id}", [
                'filiere_id' => $filiere->id,
                'groupe_id' => $groupe->id,
                'titre' => 'Piratage',
                'travail_a_faire' => '<p>X</p>',
                'critere_de_travail' => '<p>Y</p>',
            ])
            ->assertStatus(403);

        $this->actingAs($otherFormateur['user'])
            ->deleteJson("/admin/PkgCreationProjet/projets/{$projet->id}")
            ->assertStatus(403);
    }

    public function test_projet_store_preferences_immutable_fields_and_delete_guard(): void
    {
        $filiere = Filiere::query()->first();
        $annee = AnneeFormation::query()->first();
        if (!$filiere || !$annee) {
            $this->markTestSkipped('Données Filiere/AnneeFormation absentes.');
        }

        $groupe = $this->createGroupeFixture($filiere, $annee, 'F4');
        $otherFiliere = $this->createFiliereFixture('CHG');
        $otherGroupe = $this->createGroupeFixture($filiere, $annee, 'GCHG');
        $otherSession = $this->createSessionFormationFixture($filiere, $annee);
        $owner = $this->createFormateurWithUser([
            'index-projet', 'create-projet', 'store-projet', 'edit-projet', 'update-projet', 'destroy-projet',
        ], $groupe);

        $storeResp = $this->actingAs($owner['user'])->postJson('/admin/PkgCreationProjet/projets', [
            'filiere_id' => $filiere->id,
            'groupe_id' => $groupe->id,
            'titre' => 'Projet Règles ' . Str::random(5),
            'travail_a_faire' => '<p>Travail</p>',
            'critere_de_travail' => '<p>Critère</p>',
            'is_auto_insert_chapitres' => true,
            'is_auto_calcule_note_realisation' => false,
        ])->assertStatus(201)->assertJson(['success' => true]);

        $projetId = $storeResp->json('item.id');
        $projet = Projet::findOrFail($projetId);
        $this->assertSame(1, (int) $projet->ordre);
        $this->assertSame(4, $projet->livrables()->count());

        $prefs = app(UserPackageParametreService::class)->getParametres($owner['user']->id, 'PkgCreationProjet');
        $this->assertTrue((bool) ($prefs['is_auto_insert_chapitres'] ?? false));
        $this->assertFalse((bool) ($prefs['is_auto_calcule_note_realisation'] ?? true));

        $owner['formateur']->groupes()->attach($otherGroupe->id);
        $service = app(ProjetService::class);
        foreach ([
            ['filiere_id' => $otherFiliere->id],
            ['groupe_id' => $otherGroupe->id],
            ['session_formation_id' => $otherSession->id],
        ] as $immutableChange) {
            $basePayload = [
                'filiere_id' => $filiere->id,
                'groupe_id' => $groupe->id,
                'titre' => $projet->titre,
                'travail_a_faire' => $projet->travail_a_faire,
                'critere_de_travail' => $projet->critere_de_travail,
            ];
            $this->actingAs($owner['user'])
                ->putJson("/admin/PkgCreationProjet/projets/{$projetId}", array_merge($basePayload, $immutableChange))
                ->assertStatus(400)
                ->assertJson(['success' => false]);

            $blocked = false;
            try {
                $service->update($projetId, array_merge($basePayload, $immutableChange));
            } catch (BlException) {
                $blocked = true;
            }
            $this->assertTrue($blocked);
        }

        $aff = $this->createAffectationFixture($projet, $groupe, $annee);
        $blockedDelete = false;
        try {
            $service->destroy($projetId);
        } catch (BlException) {
            $blockedDelete = true;
        }
        $this->assertTrue($blockedDelete);

        AffectationProjet::withoutEvents(static fn () => $aff->delete());
        $this->actingAs($owner['user'])->deleteJson("/admin/PkgCreationProjet/projets/{$projetId}")->assertOk()->assertJson(['success' => true]);
        $this->assertNull(Projet::find($projetId));
    }

    public function test_projet_owned_defaults_single_vs_multiple_groupes_and_scoped_collections(): void
    {
        $filiere = Filiere::query()->first();
        $annee = AnneeFormation::query()->first();
        if (!$filiere || !$annee) {
            $this->markTestSkipped('Données Filiere/AnneeFormation absentes.');
        }

        $groupe1 = $this->createGroupeFixture($filiere, $annee, '1G');
        $single = $this->createFormateurWithUser(['index-projet', 'create-projet'], $groupe1);

        $indexSingle = $this->actingAs($single['user'])->getJson('/admin/PkgCreationProjet/projets')->assertOk();
        $ownedSingle = $indexSingle->json('ownedDefaults');
        $lockedSingle = $indexSingle->json('lockedFields') ?? [];
        $this->assertEquals($single['formateur']->id, $ownedSingle['formateur_id'] ?? null);
        $this->assertEquals($groupe1->id, $ownedSingle['groupe_id'] ?? null);
        $this->assertEquals($filiere->id, $ownedSingle['filiere_id'] ?? null);
        $this->assertContains('filiere_id', $lockedSingle);
        $this->assertContains('groupe_id', $lockedSingle);

        $groupe1b = $this->createGroupeFixture($filiere, $annee, '1B');
        $sameFiliereMulti = $this->createFormateurWithUser(['index-projet', 'create-projet'], $groupe1);
        $sameFiliereMulti['formateur']->groupes()->attach($groupe1b->id);
        $indexSameFiliere = $this->actingAs($sameFiliereMulti['user'])->getJson('/admin/PkgCreationProjet/projets')->assertOk();
        $this->assertEquals($filiere->id, $indexSameFiliere->json('ownedDefaults.filiere_id'));
        $this->assertArrayNotHasKey('groupe_id', $indexSameFiliere->json('ownedDefaults') ?? []);
        $this->assertContains('filiere_id', $indexSameFiliere->json('lockedFields') ?? []);
        $this->assertNotContains('groupe_id', $indexSameFiliere->json('lockedFields') ?? []);

        $otherFiliere = $this->createFiliereFixture('2G');
        $groupe2a = $this->createGroupeFixture($filiere, $annee, '2A');
        $groupe2b = $this->createGroupeFixture($otherFiliere, $annee, '2B');
        $multi = $this->createFormateurWithUser(['index-projet', 'create-projet'], $groupe2a);
        $multi['formateur']->groupes()->attach($groupe2b->id);

        $ownedMulti = $this->actingAs($multi['user'])->getJson('/admin/PkgCreationProjet/projets')->assertOk()->json('ownedDefaults');
        $this->assertEquals($multi['formateur']->id, $ownedMulti['formateur_id'] ?? null);
        $this->assertArrayNotHasKey('groupe_id', $ownedMulti);
        $this->assertArrayNotHasKey('filiere_id', $ownedMulti);

        $createMulti = $this->actingAs($multi['user'])->getJson('/admin/PkgCreationProjet/projets/create')->assertOk()->json('item');
        $this->assertSame('', (string) ($createMulti['groupe_id'] ?? ''));
        $this->assertSame('', (string) ($createMulti['filiere_id'] ?? ''));

        $sessionFil1 = $this->createSessionFormationFixture($filiere, $annee);
        $sessionFil2 = $this->createSessionFormationFixture($otherFiliere, $annee);

        $this->actingAs($single['user']);
        $collectionsSingle = app(ProjetService::class)->getFormateurSelectCollections();
        $scopedGroupes = $collectionsSingle['groupes']->pluck('id')->all();
        $this->assertContains($groupe1->id, $scopedGroupes);
        $this->assertNotContains($groupe2b->id, $scopedGroupes);

        $preloadedSessions = $collectionsSingle['sessionFormations']->pluck('id')->all();
        $this->assertContains($sessionFil1->id, $preloadedSessions);
        $this->assertNotContains($sessionFil2->id, $preloadedSessions);

        $sessResp = $this->actingAs($single['user'])
            ->getJson("/admin/PkgSessions/sessionFormations/getData?filter=filiere_id&value={$filiere->id}")
            ->assertOk();
        $returnedSessionIds = collect($sessResp->json())->pluck('id')->all();
        $this->assertContains($sessionFil1->id, $returnedSessionIds);
        $this->assertNotContains($sessionFil2->id, $returnedSessionIds);

        $grpResp = $this->actingAs($single['user'])
            ->getJson("/admin/PkgApprenants/groupes/getData?filter=filiere_id&value={$filiere->id}")
            ->assertOk();
        $returnedGroupeIds = collect($grpResp->json())->pluck('id')->all();
        $this->assertContains($groupe1->id, $returnedGroupeIds);
        $this->assertNotContains($groupe1b->id, $returnedGroupeIds);

        $calcResp = $this->actingAs($single['user'])
            ->postJson('/admin/PkgCreationProjet/projets/data-calcul', [
                'session_formation_id' => $sessionFil1->id,
            ])
            ->assertOk();
        $this->assertSame($sessionFil1->titre, $calcResp->json('entity.titre'));

        $htmlResp = $this->actingAs($single['user'])->get('/admin/PkgCreationProjet/projets')->assertOk();
        $htmlResp->assertSee('localStorageFields', false);
        $htmlResp->assertSee('data-target-dynamic-dropdown="#session_formation_id, #groupe_id"', false);
        $htmlResp->assertSee('session_formation_id', false);
        $htmlResp->assertSee('projet-affectationProjets-realisationProjets-form-modal', false);

        $renderedHtml = $htmlResp->getContent();
        foreach ([
            'projettaches-crud',
            'projetequipeprojetstaches-crud',
            'projet-taches-form-modal',
            'projet-taches-show-modal',
            'projet-equipeProjets-taches-form-modal',
            'projet-equipeProjets-taches-show-modal',
        ] as $uniqueId) {
            $this->assertSame(1, substr_count($renderedHtml, 'id="' . $uniqueId . '"'), "L'ID {$uniqueId} doit apparaître exactement 1 fois.");
        }
        foreach ([
            'mobilisationuataches-crud',
            'mobilisationUa-taches-form-modal',
            'mobilisationUa-taches-show-modal',
            'tache-realisationTaches-form-modal',
            'tache-tacheAffectations-form-modal',
        ] as $removedId) {
            $this->assertSame(0, substr_count($renderedHtml, 'id="' . $removedId . '"'), "L'ID {$removedId} ne doit plus apparaître.");
        }
        $this->assertMatchesRegularExpression('/id="projet-affectationProjets-form-modal".*?"afterCreateAction":"close"/s', $renderedHtml);
    }
}
