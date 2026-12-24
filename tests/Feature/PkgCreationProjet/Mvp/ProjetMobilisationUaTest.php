<?php

namespace Tests\Feature\PkgCreationProjet\Mvp;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Modules\Core\App\Exceptions\BlException;
use Modules\PkgCompetences\Models\Chapitre;
use Modules\PkgCompetences\Models\CritereEvaluation;
use Modules\PkgCompetences\Models\MicroCompetence;
use Modules\PkgCompetences\Models\PhaseEvaluation;
use Modules\PkgCompetences\Models\UniteApprentissage;
use Modules\PkgCreationProjet\Models\MobilisationUa;
use Modules\PkgCreationProjet\Services\MobilisationUaService;
use Modules\PkgCreationTache\Models\Tache;
use Tests\Concerns\InteractsWithProjetFixtures;
use Tests\TestCase;

class ProjetMobilisationUaTest extends TestCase
{
    use DatabaseTransactions;
    use InteractsWithProjetFixtures;

    protected function setUp(): void
    {
        parent::setUp();
        $this->ensureProjetTestingTables(['projets', 'mobilisation_uas', 'taches', 'chapitres']);
    }

    public function test_mobilisation_ua_data_calcul_filiere_filter_and_uniqueness(): void
    {
        $user = $this->createUserWithRole('root', [
            'index-mobilisationUa', 'show-mobilisationUa', 'create-mobilisationUa',
            'store-mobilisationUa', 'edit-mobilisationUa', 'update-mobilisationUa', 'destroy-mobilisationUa',
        ]);

        $micro = MicroCompetence::with('competence.module.filiere')->first();
        if (!$micro || !$micro->competence?->module?->filiere) {
            $this->markTestSkipped('Données MicroCompetence/Filiere absentes.');
        }

        $filiere = $micro->competence->module->filiere;
        $projet = $this->createProjetFixture(['filiere_id' => $filiere->id, 'is_auto_insert_chapitres' => true]);
        $suffix = Str::lower(Str::random(5));

        $ua = UniteApprentissage::create([
            'ordre' => 999,
            'code' => 'UA-M-' . $suffix,
            'nom' => 'UA Test MVP ' . $suffix,
            'micro_competence_id' => $micro->id,
            'reference' => 'ua-m-' . $suffix,
        ]);

        $this->actingAs($user)->get('/admin/PkgCreationProjet/mobilisationUas')->assertOk()->assertSee('dataGrid', false);

        // Repli 4 / 2 sans critères
        $this->actingAs($user)->postJson('/admin/PkgCreationProjet/mobilisationUas/data-calcul', [
            'unite_apprentissage_id' => $ua->id,
            'projet_id' => $projet->id,
        ])->assertOk()
            ->assertJson(['success' => true])
            ->assertJsonPath('entity.bareme_evaluation_prototype', 4)
            ->assertJsonPath('entity.bareme_evaluation_projet', 2);

        // Enrichissement critères N2 + endpoint custom filtré par filière
        $phaseN2 = PhaseEvaluation::where('code', 'N2')->first();
        if ($phaseN2) {
            CritereEvaluation::create([
                'ordre' => 1,
                'reference' => 'crit-m-' . $suffix,
                'intitule' => 'Critère Prototype MVP',
                'bareme' => 5,
                'phase_evaluation_id' => $phaseN2->id,
                'unite_apprentissage_id' => $ua->id,
            ]);

            $calc = $this->actingAs($user)->postJson('/admin/PkgCreationProjet/mobilisationUas/data-calcul', [
                'unite_apprentissage_id' => $ua->id,
                'projet_id' => $projet->id,
            ])->assertOk();
            $this->assertStringContainsString('<ul><li>Critère Prototype MVP</li></ul>', (string) $calc->json('entity.criteres_evaluation_prototype'));
            $this->assertEquals(5, $calc->json('entity.bareme_evaluation_prototype'));
        }

        $uaResp = $this->actingAs($user)
            ->getJson("/admin/PkgCreationProjet/mobilisationUas/unite-apprentissages-by-projet?projet_id={$projet->id}")
            ->assertOk()
            ->assertJsonStructure(['uniteApprentissages']);

        $returnedIds = collect($uaResp->json('uniteApprentissages'))->pluck('id')->all();
        $this->assertContains($ua->id, $returnedIds);

        $otherUa = UniteApprentissage::whereHas('microCompetence.competence.module', static fn ($q) => $q->where('filiere_id', '!=', $filiere->id))->first();
        if ($otherUa) {
            $this->assertNotContains($otherUa->id, $returnedIds);
        }

        // Création via POST avec tentative d'altération des barèmes -> barèmes UA forcés, critères personnalisés conservés
        $chapitre = Chapitre::create([
            'ordre' => 1,
            'code' => 'CHAP-' . $suffix,
            'nom' => 'Chapitre Tuto ' . $suffix,
            'unite_apprentissage_id' => $ua->id,
            'reference' => 'chap-' . $suffix,
        ]);

        $expectedProtoBareme = $phaseN2 ? 5 : 4;
        $expectedProjBareme = $phaseN2 ? 0 : 2;
        $storeResp = $this->actingAs($user)->postJson('/admin/PkgCreationProjet/mobilisationUas', [
            'projet_id' => $projet->id,
            'unite_apprentissage_id' => $ua->id,
            'bareme_evaluation_prototype' => 99,
            'bareme_evaluation_projet' => 88,
            'criteres_evaluation_prototype' => '<p>Critère personnalisé</p>',
        ])->assertStatus(201)->assertJson(['success' => true]);
        $mobId = $storeResp->json('item.id');

        $savedMob = MobilisationUa::findOrFail($mobId);
        $this->assertEquals($expectedProtoBareme, (float) $savedMob->bareme_evaluation_prototype);
        $this->assertEquals($expectedProjBareme, (float) $savedMob->bareme_evaluation_projet);
        $this->assertSame('<p>Critère personnalisé</p>', $savedMob->criteres_evaluation_prototype);

        // serializeItem expose Nom + Code-Nom + barèmes, et initFieldsFilterable expose __toString()
        $mobService = app(MobilisationUaService::class);
        $serialized = $mobService->serializeItem($savedMob);
        $this->assertSame($ua->nom, $serialized['uniteApprentissage_nom']);
        $this->assertSame((string) $ua, $serialized['uniteApprentissage_toString']);
        $this->assertEquals($expectedProtoBareme, (float) $serialized['bareme_evaluation_prototype']);
        $this->assertEquals($expectedProjBareme, (float) $serialized['bareme_evaluation_projet']);

        $mobService->initFieldsFilterable();
        $uaFilter = collect($mobService->getFieldsFilterable())->firstWhere('field', 'unite_apprentissage_id');
        $uaLabels = collect($uaFilter['options'] ?? [])->pluck('label')->map(static fn ($l) => (string) $l)->all();
        $this->assertContains((string) $ua, $uaLabels);

        $indexHtml = $this->actingAs($user)->get('/admin/PkgCreationProjet/mobilisationUas')->assertOk();
        $indexHtml->assertSee('uniteApprentissage_nom', false);
        $indexHtml->assertSee((string) $ua, false);

        // PUT ne peut pas altérer les barèmes readOnly
        $this->actingAs($user)->putJson("/admin/PkgCreationProjet/mobilisationUas/{$mobId}", [
            'projet_id' => $projet->id,
            'unite_apprentissage_id' => $ua->id,
            'bareme_evaluation_prototype' => 77,
            'bareme_evaluation_projet' => 66,
            'criteres_evaluation_prototype' => '<p>Critère mis à jour</p>',
        ])->assertOk()->assertJson(['success' => true]);

        $savedMob->refresh();
        $this->assertEquals($expectedProtoBareme, (float) $savedMob->bareme_evaluation_prototype);
        $this->assertEquals($expectedProjBareme, (float) $savedMob->bareme_evaluation_projet);
        $this->assertSame('<p>Critère mis à jour</p>', $savedMob->criteres_evaluation_prototype);

        // immutableOnEdit : unite_apprentissage_id exclu de l'édition inline et bloqué en PATCH / PUT
        $this->actingAs($user)->getJson("/admin/PkgCreationProjet/mobilisationUas/{$mobId}/field/unite_apprentissage_id/meta")
            ->assertOk()
            ->assertJsonPath('writable', false);

        $altUa = UniteApprentissage::where('id', '!=', $ua->id)->first();
        if ($altUa) {
            $this->actingAs($user)->patchJson("/admin/PkgCreationProjet/mobilisationUas/{$mobId}/inline", [
                'changes' => ['unite_apprentissage_id' => $altUa->id],
            ])->assertStatus(422);

            $this->actingAs($user)->putJson("/admin/PkgCreationProjet/mobilisationUas/{$mobId}", [
                'projet_id' => $projet->id,
                'unite_apprentissage_id' => $altUa->id,
            ])->assertStatus(400)->assertJson(['success' => false]);
        }

        $this->assertTrue(Tache::where('projet_id', $projet->id)->where('chapitre_id', $chapitre->id)->exists());
        $this->assertTrue(Tache::where('projet_id', $projet->id)->whereHas('phaseEvaluation', static fn ($q) => $q->where('code', 'N2'))->exists());
        $this->assertTrue(Tache::where('projet_id', $projet->id)->whereHas('phaseEvaluation', static fn ($q) => $q->where('code', 'N3'))->exists());

        // Double mobilisation bloquée (400 + BlException)
        $this->actingAs($user)->postJson('/admin/PkgCreationProjet/mobilisationUas', [
            'projet_id' => $projet->id,
            'unite_apprentissage_id' => $ua->id,
        ])->assertStatus(400)->assertJson(['success' => false]);

        $blocked = false;
        try {
            app(MobilisationUaService::class)->create(['projet_id' => $projet->id, 'unite_apprentissage_id' => $ua->id]);
        } catch (BlException) {
            $blocked = true;
        }
        $this->assertTrue($blocked);

        // Suppression DELETE -> supprime les tâches N1 associées au chapitre
        $this->actingAs($user)->deleteJson("/admin/PkgCreationProjet/mobilisationUas/{$mobId}")
            ->assertOk()->assertJson(['success' => true]);
        $this->assertFalse(Tache::where('projet_id', $projet->id)->where('chapitre_id', $chapitre->id)->exists());
    }
}
