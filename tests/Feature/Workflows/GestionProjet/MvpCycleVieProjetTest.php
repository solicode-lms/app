<?php

namespace Tests\Feature\Workflows\GestionProjet;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Modules\Core\App\Manager\JobManager;
use Modules\PkgCompetences\Models\Chapitre;
use Modules\PkgCompetences\Models\MicroCompetence;
use Modules\PkgCompetences\Models\UniteApprentissage;
use Modules\PkgCreationProjet\Models\Projet;
use Modules\PkgCreationTache\Models\Tache;
use Modules\PkgFormation\Models\AnneeFormation;
use Modules\PkgRealisationProjets\Models\AffectationProjet;
use Modules\PkgRealisationProjets\Models\LivrablesRealisation;
use Modules\PkgRealisationProjets\Models\RealisationProjet;
use Modules\PkgRealisationProjets\Services\AffectationProjetService;
use Modules\PkgRealisationProjets\Services\RealisationProjetService;
use Modules\PkgRealisationTache\Models\RealisationTache;
use Modules\PkgRealisationTache\Services\RealisationTacheService;
use Tests\Concerns\InteractsWithProjetFixtures;
use Tests\TestCase;

class MvpCycleVieProjetTest extends TestCase
{
    use DatabaseTransactions;
    use InteractsWithProjetFixtures;

    protected function setUp(): void
    {
        parent::setUp();
        $this->ensureProjetTestingTables([
            'projets', 'mobilisation_uas', 'taches', 'affectation_projets',
            'realisation_projets', 'realisation_taches', 'livrables_realisations',
        ]);
    }

    public function test_cycle_vie_complet_projet_mobilisation_affectation_livrable_validation_note(): void
    {
        $micro = MicroCompetence::with('competence.module.filiere')->first();
        $annee = AnneeFormation::query()->first();
        if (!$micro || !$micro->competence?->module?->filiere || !$annee) {
            $this->markTestSkipped('Données MicroCompetence/Filiere/AnneeFormation absentes.');
        }

        $filiere = $micro->competence->module->filiere;
        $groupe = $this->createGroupeFixture($filiere, $annee, 'E2E');
        $formateurCtx = $this->createFormateurWithUser([
            'index-projet', 'store-projet', 'store-mobilisationUa',
            'store-affectationProjet', 'update-realisationTache',
        ], $groupe);
        $apprenantCtx = $this->createApprenantWithUser($groupe, ['store-livrablesRealisation']);

        $etatTodo = $this->resolveEtatByWorkflowCode('TODO', $formateurCtx['formateur']->id);
        $etatApproved = $this->resolveEtatByWorkflowCode('APPROVED', $formateurCtx['formateur']->id);
        if (!$etatTodo || !$etatApproved) {
            $this->markTestSkipped('États workflow TODO/APPROVED absents.');
        }

        // 1. Création Projet V3 avec groupe
        $suffix = Str::lower(Str::random(5));
        $projetId = $this->actingAs($formateurCtx['user'])->postJson('/admin/PkgCreationProjet/projets', [
            'filiere_id' => $filiere->id,
            'groupe_id' => $groupe->id,
            'titre' => 'Projet Cycle MVP ' . $suffix,
            'travail_a_faire' => '<p>Cycle complet</p>',
            'critere_de_travail' => '<p>Critères cycle</p>',
            'is_auto_insert_chapitres' => true,
        ])->assertStatus(201)->json('item.id');
        $projet = Projet::with('livrables')->findOrFail($projetId);
        $this->assertGreaterThanOrEqual(4, $projet->livrables->count());

        // 2. MobilisationUa -> génère tâches N1, N2, N3
        $ua = UniteApprentissage::create([
            'ordre' => 666,
            'code' => 'UA-E2E-' . $suffix,
            'nom' => 'UA E2E ' . $suffix,
            'micro_competence_id' => $micro->id,
            'reference' => 'ua-e2e-' . $suffix,
        ]);
        Chapitre::create([
            'ordre' => 1,
            'code' => 'CH-E2E-' . $suffix,
            'nom' => 'Chapitre E2E ' . $suffix,
            'unite_apprentissage_id' => $ua->id,
            'reference' => 'ch-e2e-' . $suffix,
        ]);

        $this->actingAs($formateurCtx['user'])->postJson('/admin/PkgCreationProjet/mobilisationUas', [
            'projet_id' => $projet->id,
            'unite_apprentissage_id' => $ua->id,
            'bareme_evaluation_prototype' => 4,
            'bareme_evaluation_projet' => 2,
        ])->assertStatus(201);

        $tacheN2 = Tache::where('projet_id', $projet->id)
            ->whereHas('phaseEvaluation', static fn ($q) => $q->where('code', 'N2'))
            ->firstOrFail();

        // 3. AffectationProjet -> initialisation RealisationProjet & RealisationTache
        $affectation = $this->createAffectationFixture($projet, $groupe, $annee, [
            'echelle_note_cible' => 4,
        ], true);
        $jobManager = JobManager::initJob(
            'createdObserverJob',
            'AffectationProjet',
            'PkgRealisationProjets',
            $affectation->id
        );
        app(AffectationProjetService::class)->createdObserverJob($affectation->id, $jobManager->getToken());

        $rp = RealisationProjet::where('affectation_projet_id', $affectation->id)
            ->where('apprenant_id', $apprenantCtx['apprenant']->id)
            ->firstOrFail();
        $rtN2 = RealisationTache::where('realisation_projet_id', $rp->id)
            ->where('tache_id', $tacheN2->id)
            ->firstOrFail();

        // 4. Dépôt LivrablesRealisation par l'apprenant
        $livrable = $projet->livrables->first();
        $this->actingAs($apprenantCtx['user'])->postJson('/admin/PkgRealisationProjets/livrablesRealisations', [
            'livrable_id' => $livrable->id,
            'realisation_projet_id' => $rp->id,
            'titre' => 'Dépôt GitHub E2E',
            'lien' => 'https://github.com/solicode/e2e-' . $suffix,
        ])->assertStatus(201);

        $this->assertTrue(LivrablesRealisation::where('realisation_projet_id', $rp->id)->exists());

        // 5. Validation tâche N2 + note -> recalcul note_cache, bareme_cache et échelle sur 4
        $this->actingAs($formateurCtx['user']);
        $service = app(RealisationTacheService::class);
        $service->update($rtN2->id, [
            'etat_realisation_tache_id' => $etatApproved->id,
            'note' => 3.0,
        ]);

        // Si le Live Coding s'est déclenché automatiquement sur N2, finaliser la validation après Live Coding
        if ($rtN2->fresh()->is_live_coding) {
            $service->update($rtN2->id, [
                'etat_realisation_tache_id' => $etatApproved->id,
                'note' => 3.0,
            ]);
        }

        $this->assertSame(
            'APPROVED',
            $rtN2->fresh('etatRealisationTache.workflowTache')->etatRealisationTache?->workflowTache?->code
        );

        $rpFresh = $rp->fresh(['realisationTaches.tache', 'realisationTaches.etatRealisationTache.workflowTache', 'affectationProjet']);
        $rpService = app(RealisationProjetService::class);
        $rpService->calculerNoteEtBaremeDepuisTaches($rpFresh);
        $rpService->mettreAJourProgressionDepuisEtatDesTaches($rpFresh);

        $rpFresh->refresh();
        $this->assertEquals(3.0, (float) $rpFresh->note_cache);
        $this->assertEquals((float) $tacheN2->note, (float) $rpFresh->bareme_cache);
        $this->assertGreaterThan(0.0, (float) $rpFresh->progression_validation_cache);
        $this->assertSame(3.0, $rpFresh->calculerNoteAvecEchelle());
    }
}
