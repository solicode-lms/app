<?php

namespace Tests\Feature\PkgCreationProjet\Mvp;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Modules\Core\Services\ActiveAnneeFormationService;
use Modules\PkgCompetences\Models\Chapitre;
use Modules\PkgCompetences\Models\MicroCompetence;
use Modules\PkgCompetences\Models\UniteApprentissage;
use Modules\PkgCreationProjet\Models\NatureLivrable;
use Modules\PkgCreationProjet\Models\Projet;
use Modules\PkgCreationProjet\Services\MobilisationUaService;
use Modules\PkgCreationProjet\Services\ProjetService;
use Modules\PkgCreationTache\Models\PhaseProjet;
use Modules\PkgCreationTache\Models\Tache;
use Modules\PkgFormation\Models\AnneeFormation;
use Modules\PkgFormation\Models\Filiere;
use Modules\PkgFormation\Models\Formateur;
use Modules\PkgSessions\Models\AlignementUa;
use Modules\PkgSessions\Models\LivrableSession;
use Tests\Concerns\InteractsWithProjetFixtures;
use Tests\TestCase;

class ProjetFiltersAndOrderTest extends TestCase
{
    use DatabaseTransactions;
    use InteractsWithProjetFixtures;

    protected function setUp(): void
    {
        parent::setUp();
        $this->ensureProjetTestingTables(['projets', 'mobilisation_uas', 'taches', 'phase_projets', 'session_formations']);
    }

    private function activeAnneeFormation(): AnneeFormation
    {
        $activeId = ActiveAnneeFormationService::resolveActiveId();
        $annee = $activeId ? AnneeFormation::find($activeId) : AnneeFormation::query()->first();
        if (!$annee) {
            $this->markTestSkipped('Aucune année de formation active disponible.');
        }

        return $annee;
    }

    public function test_projet_create_and_index_have_ordre_1_by_default(): void
    {
        $filiere = Filiere::query()->first();
        $annee = $this->activeAnneeFormation();
        if (!$filiere) {
            $this->markTestSkipped('Aucune filière disponible.');
        }

        $groupe = $this->createGroupeFixture($filiere, $annee, 'ORD');
        $owner = $this->createFormateurWithUser(['index-projet', 'create-projet', 'store-projet'], $groupe);

        $this->actingAs($owner['user'])
            ->getJson('/admin/PkgCreationProjet/projets/create')
            ->assertOk()
            ->assertJsonPath('item.ordre', 1);

        $indexHtml = $this->actingAs($owner['user'])
            ->get('/admin/PkgCreationProjet/projets')
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('"ordre":1', $indexHtml);
    }

    public function test_creating_new_projet_sets_ordre_1_shifts_existing_and_returns_first_in_json(): void
    {
        $filiere = Filiere::query()->first();
        $annee = $this->activeAnneeFormation();
        if (!$filiere) {
            $this->markTestSkipped('Aucune filière disponible.');
        }

        $groupe = $this->createGroupeFixture($filiere, $annee, 'SHF');
        $owner = $this->createFormateurWithUser(['index-projet', 'create-projet', 'store-projet'], $groupe);

        $p1 = $this->createProjetFixture([
            'ordre' => 1,
            'filiere_id' => $filiere->id,
            'groupe_id' => $groupe->id,
            'formateur_id' => $owner['formateur']->id,
        ]);
        $p2 = $this->createProjetFixture([
            'ordre' => 2,
            'filiere_id' => $filiere->id,
            'groupe_id' => $groupe->id,
            'formateur_id' => $owner['formateur']->id,
        ]);

        $resp = $this->actingAs($owner['user'])
            ->postJson('/admin/PkgCreationProjet/projets', [
                'filiere_id' => $filiere->id,
                'groupe_id' => $groupe->id,
                'titre' => 'Nouveau Projet En Tête ' . Str::random(5),
                'travail_a_faire' => '<p>Travail</p>',
                'critere_de_travail' => '<p>Critère</p>',
            ])
            ->assertStatus(201)
            ->assertJsonPath('item.ordre', 1);

        $newId = (int) $resp->json('item.id');
        $this->assertSame(1, (int) Projet::findOrFail($newId)->ordre);
        $this->assertGreaterThanOrEqual(2, (int) $p1->fresh()->ordre);
        $this->assertGreaterThan((int) $p1->fresh()->ordre, (int) $p2->fresh()->ordre);

        $json = $this->actingAs($owner['user'])
            ->getJson('/admin/PkgCreationProjet/projets')
            ->assertOk()
            ->json();

        $this->assertSame($newId, (int) ($json['data'][0]['id'] ?? 0));
        $this->assertSame(1, (int) ($json['data'][0]['ordre'] ?? 0));
    }

    public function test_filters_visibility_for_single_filiere_multi_filiere_admin_and_root(): void
    {
        $filiere1 = Filiere::query()->first();
        $annee = $this->activeAnneeFormation();
        if (!$filiere1) {
            $this->markTestSkipped('Aucune filière disponible.');
        }

        $filiere2 = $this->createFiliereFixture('MF2');
        $filiere3 = $this->createFiliereFixture('MF3');

        $groupe1 = $this->createGroupeFixture($filiere1, $annee, 'F1G');
        $groupe2 = $this->createGroupeFixture($filiere2, $annee, 'F2G');

        // 1. Formateur mono-groupe / mono-filière : ni filiere_id ni formateur_id
        $mono = $this->createFormateurWithUser(['index-projet'], $groupe1);
        $this->createProjetFixture([
            'filiere_id' => $filiere1->id,
            'groupe_id' => $groupe1->id,
            'formateur_id' => $mono['formateur']->id,
        ]);

        $monoHtml = $this->actingAs($mono['user'])
            ->get('/admin/PkgCreationProjet/projets')
            ->assertOk()
            ->getContent();

        $monoFields = collect(app(ProjetService::class)->getFieldsFilterable())->pluck('field')->all();
        $this->assertNotContains('filiere_id', $monoFields);
        $this->assertNotContains('formateur_id', $monoFields);
        $this->assertStringNotContainsString('data-gapp-filter="filiere_id"', $monoHtml);
        $this->assertStringNotContainsString('data-gapp-filter="formateur_id"', $monoHtml);

        // 2. Formateur multi-filières sur l'année active : filiere_id présent (limité à ses filières), aucun formateur_id
        $multi = $this->createFormateurWithUser(['index-projet'], $groupe1);
        $multi['formateur']->groupes()->attach($groupe2->id);
        $this->createProjetFixture([
            'filiere_id' => $filiere1->id,
            'groupe_id' => $groupe1->id,
            'formateur_id' => $multi['formateur']->id,
        ]);
        $this->createProjetFixture([
            'filiere_id' => $filiere2->id,
            'groupe_id' => $groupe2->id,
            'formateur_id' => $multi['formateur']->id,
        ]);

        $multiHtml = $this->actingAs($multi['user'])
            ->get('/admin/PkgCreationProjet/projets')
            ->assertOk()
            ->getContent();

        $multiFilters = collect(app(ProjetService::class)->getFieldsFilterable());
        $multiFields = $multiFilters->pluck('field')->all();
        $this->assertContains('filiere_id', $multiFields);
        $this->assertNotContains('formateur_id', $multiFields);
        $this->assertStringContainsString('data-gapp-filter="filiere_id"', $multiHtml);
        $this->assertStringNotContainsString('data-gapp-filter="formateur_id"', $multiHtml);

        $filiereOptions = collect($multiFilters->firstWhere('field', 'filiere_id')['options'] ?? [])->pluck('id')->map('intval')->all();
        $this->assertContains($filiere1->id, $filiereOptions);
        $this->assertContains($filiere2->id, $filiereOptions);
        $this->assertNotContains($filiere3->id, $filiereOptions);

        // 3. Admin et Root : filiere_id et formateur_id présents
        foreach (['admin', 'root'] as $roleName) {
            $privileged = $this->createUserWithRole($roleName, ['index-projet']);
            $privHtml = $this->actingAs($privileged)
                ->get('/admin/PkgCreationProjet/projets')
                ->assertOk()
                ->getContent();

            $privFields = collect(app(ProjetService::class)->getFieldsFilterable())->pluck('field')->all();
            $this->assertContains('filiere_id', $privFields);
            $this->assertContains('formateur_id', $privFields);
            $this->assertStringContainsString('data-gapp-filter="filiere_id"', $privHtml);
            $this->assertStringContainsString('data-gapp-filter="formateur_id"', $privHtml);
        }
    }

    public function test_mobilisation_ua_fields_view_excludes_taches_has_many_tab(): void
    {
        $user = $this->createUserWithRole('root', ['index-mobilisationUa']);
        $html = $this->actingAs($user)
            ->get('/admin/PkgCreationProjet/mobilisationUas')
            ->assertOk()
            ->getContent();

        $this->assertStringNotContainsString('mobilisationUa.taches', $html);
        $this->assertStringNotContainsString("activeTab === 'taches'", $html);

        $renderedFields = view('PkgCreationProjet::mobilisationUa._fields', [
            'uniteApprentissages' => collect(),
            'projets' => collect(),
        ])->render();

        $this->assertStringNotContainsString('mobilisationUa.taches', $renderedFields);
        $this->assertStringNotContainsString("activeTab === 'taches'", $renderedFields);
    }

    public function test_mobilisation_ua_create_and_delete_reorders_taches_consecutively_by_phase(): void
    {
        $micro = MicroCompetence::with('competence.module.filiere')->first();
        $annee = $this->activeAnneeFormation();
        if (!$micro || !$micro->competence?->module?->filiere) {
            $this->markTestSkipped('Données MicroCompetence/Filiere absentes.');
        }

        $filiere = $micro->competence->module->filiere;
        $groupe = $this->createGroupeFixture($filiere, $annee, 'REO');
        $owner = $this->createFormateurWithUser(['index-projet', 'create-projet', 'store-projet'], $groupe);

        $suffix = Str::lower(Str::random(5));
        $ua = UniteApprentissage::create([
            'ordre' => 887,
            'code' => 'UA-REO-' . $suffix,
            'nom' => 'UA Réordre ' . $suffix,
            'micro_competence_id' => $micro->id,
            'reference' => 'ua-reo-' . $suffix,
        ]);
        Chapitre::create([
            'ordre' => 1,
            'code' => 'CH-REO-' . $suffix,
            'nom' => 'Chapitre Réordre ' . $suffix,
            'unite_apprentissage_id' => $ua->id,
            'reference' => 'ch-reo-' . $suffix,
        ]);

        $projet = $this->createProjetFixture([
            'filiere_id' => $filiere->id,
            'groupe_id' => $groupe->id,
            'formateur_id' => $owner['formateur']->id,
            'is_auto_insert_chapitres' => true,
        ]);

        foreach (PhaseProjet::orderBy('ordre')->get() as $phase) {
            Tache::create([
                'ordre' => 99,
                'priorite' => 99,
                'titre' => 'Tâche ' . $phase->reference,
                'projet_id' => $projet->id,
                'phase_projet_id' => $phase->id,
                'reference' => 'tch-' . $phase->reference . '-' . $suffix,
            ]);
        }

        $mobService = app(MobilisationUaService::class);
        $mob = $mobService->create([
            'projet_id' => $projet->id,
            'unite_apprentissage_id' => $ua->id,
        ]);

        $assertOrderedByPhase = function (int $projetId): void {
            $taches = Tache::where('projet_id', $projetId)
                ->with('phaseProjet')
                ->orderBy('ordre')
                ->get();

            $this->assertGreaterThan(0, $taches->count());
            $this->assertSame(range(1, $taches->count()), $taches->pluck('ordre')->map('intval')->all());

            $prevPhaseOrdre = -1;
            foreach ($taches as $tache) {
                $phaseOrdre = (int) ($tache->phaseProjet?->ordre ?? 0);
                $this->assertGreaterThanOrEqual($prevPhaseOrdre, $phaseOrdre);
                $prevPhaseOrdre = $phaseOrdre;
            }
        };

        $assertOrderedByPhase($projet->id);

        $mobService->destroy($mob->id);

        $assertOrderedByPhase($projet->id);
    }

    public function test_scenario_2_complete_flow_data_calcul_and_store_from_session(): void
    {
        $micro = MicroCompetence::with('competence.module.filiere')->first();
        $annee = $this->activeAnneeFormation();
        if (!$micro || !$micro->competence?->module?->filiere) {
            $this->markTestSkipped('Données MicroCompetence/Filiere absentes.');
        }

        $filiere = $micro->competence->module->filiere;
        $otherFiliere = $this->createFiliereFixture('SC2');
        $groupe = $this->createGroupeFixture($filiere, $annee, 'SC2');
        $owner = $this->createFormateurWithUser(['index-projet', 'create-projet', 'store-projet'], $groupe);

        $existingProjet = $this->createProjetFixture([
            'ordre' => 1,
            'filiere_id' => $filiere->id,
            'groupe_id' => $groupe->id,
            'formateur_id' => $owner['formateur']->id,
        ]);

        $suffix = Str::lower(Str::random(5));
        $ua = UniteApprentissage::create([
            'ordre' => 889,
            'code' => 'UA-SC2-' . $suffix,
            'nom' => 'UA Scénario 2 ' . $suffix,
            'micro_competence_id' => $micro->id,
            'reference' => 'ua-sc2-' . $suffix,
        ]);
        Chapitre::create([
            'ordre' => 1,
            'code' => 'CH-SC2-' . $suffix,
            'nom' => 'Chapitre Scénario 2 ' . $suffix,
            'unite_apprentissage_id' => $ua->id,
            'reference' => 'ch-sc2-' . $suffix,
        ]);

        $session = $this->createSessionFormationFixture($filiere, $annee);
        AlignementUa::create([
            'ordre' => 1,
            'unite_apprentissage_id' => $ua->id,
            'session_formation_id' => $session->id,
            'description' => 'Alignement Scénario 2',
            'reference' => 'al-sc2-' . $suffix,
        ]);

        $nature = NatureLivrable::query()->first();
        if ($nature) {
            LivrableSession::create([
                'ordre' => 1,
                'titre' => 'Livrable Scénario 2 ' . $suffix,
                'description' => '<p>Livrable attendu</p>',
                'session_formation_id' => $session->id,
                'nature_livrable_id' => $nature->id,
                'reference' => 'ls-sc2-' . $suffix,
            ]);
        }

        // 1. dataCalcul avec filiere_id vide -> auto-remplit depuis la session
        $this->actingAs($owner['user'])
            ->postJson('/admin/PkgCreationProjet/projets/data-calcul', [
                'session_formation_id' => $session->id,
                'filiere_id' => '',
            ])
            ->assertOk()
            ->assertJsonPath('entity.filiere_id', $filiere->id)
            ->assertJsonPath('entity.titre', $session->titre)
            ->assertJsonPath('entity.travail_a_faire', $session->description_projet)
            ->assertJsonPath('entity.critere_de_travail', $session->contraintes_projet);

        // 2. dataCalcul avec filiere_id déjà renseignée -> ne l'écrase pas
        $this->actingAs($owner['user'])
            ->postJson('/admin/PkgCreationProjet/projets/data-calcul', [
                'session_formation_id' => $session->id,
                'filiere_id' => $otherFiliere->id,
            ])
            ->assertOk()
            ->assertJsonPath('entity.filiere_id', $otherFiliere->id);

        // 3. Store à l'ordre 1 -> initialise MobilisationUa, Taches ordonnées et Livrables
        $storeResp = $this->actingAs($owner['user'])
            ->postJson('/admin/PkgCreationProjet/projets', [
                'filiere_id' => $filiere->id,
                'groupe_id' => $groupe->id,
                'session_formation_id' => $session->id,
                'titre' => $session->titre,
                'travail_a_faire' => $session->description_projet,
                'critere_de_travail' => $session->contraintes_projet,
                'is_auto_insert_chapitres' => true,
            ])
            ->assertStatus(201)
            ->assertJsonPath('item.ordre', 1);

        $projet = Projet::with(['mobilisationUas', 'taches.phaseProjet', 'livrables'])
            ->findOrFail($storeResp->json('item.id'));

        $this->assertSame(1, (int) $projet->ordre);
        $this->assertGreaterThanOrEqual(2, (int) $existingProjet->fresh()->ordre);
        $this->assertCount(1, $projet->mobilisationUas);
        $this->assertSame($ua->id, (int) $projet->mobilisationUas->first()->unite_apprentissage_id);

        $taches = $projet->taches->sortBy('ordre')->values();
        $this->assertGreaterThanOrEqual(4, $taches->count());
        $this->assertSame(range(1, $taches->count()), $taches->pluck('ordre')->map('intval')->all());

        if ($nature) {
            $this->assertTrue($projet->livrables->contains('titre', 'Livrable Scénario 2 ' . $suffix));
        }
    }
}
