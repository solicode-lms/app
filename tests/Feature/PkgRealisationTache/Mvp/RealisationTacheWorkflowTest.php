<?php

namespace Tests\Feature\PkgRealisationTache\Mvp;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Modules\PkgCreationTache\Models\Tache;
use Modules\PkgFormation\Models\AnneeFormation;
use Modules\PkgFormation\Models\Filiere;
use Modules\PkgRealisationProjets\Models\EtatsRealisationProjet;
use Modules\PkgRealisationProjets\Models\RealisationProjet;
use Modules\PkgRealisationTache\Models\HistoriqueRealisationTache;
use Modules\PkgRealisationTache\Models\RealisationTache;
use Modules\PkgRealisationTache\Models\TacheAffectation;
use Modules\PkgRealisationTache\Services\InactivitePedagogiqueService;
use Modules\PkgRealisationTache\Services\RealisationTacheService;
use Modules\PkgRealisationTache\Services\SeanceService;
use Tests\Concerns\InteractsWithProjetFixtures;
use Tests\TestCase;

class RealisationTacheWorkflowTest extends TestCase
{
    use DatabaseTransactions;
    use InteractsWithProjetFixtures;

    protected function setUp(): void
    {
        parent::setUp();
        $this->ensureProjetTestingTables(['realisation_taches', 'historique_realisation_taches', 'etat_realisation_taches']);
    }

    public function test_transitions_mvp_and_historique_and_apprenant_403(): void
    {
        $ctx = $this->createWorkflowContext();
        [$rt] = $ctx['rts'];

        $etatTodo = $this->resolveEtatByWorkflowCode('TODO', $ctx['formateur']->id);
        $etatInProgress = $this->resolveEtatByWorkflowCode('IN_PROGRESS', $ctx['formateur']->id);
        $etatToApprove = $this->resolveEtatByWorkflowCode('TO_APPROVE', $ctx['formateur']->id);
        $etatApproved = $this->resolveEtatByWorkflowCode('APPROVED', $ctx['formateur']->id);
        $etatAbsent = $this->resolveEtatByWorkflowCode('ABSENT', $ctx['formateur']->id);
        if (!$etatTodo || !$etatInProgress || !$etatToApprove || !$etatApproved || !$etatAbsent) {
            $this->markTestSkipped('États workflow TODO/IN_PROGRESS/TO_APPROVE/APPROVED/ABSENT absents.');
        }

        $service = app(RealisationTacheService::class);
        $this->actingAs($ctx['apprenantUser']);

        // Apprenant : TODO -> IN_PROGRESS -> TO_APPROVE
        $service->update($rt->id, ['etat_realisation_tache_id' => $etatInProgress->id]);
        $this->assertSame('IN_PROGRESS', $rt->fresh('etatRealisationTache.workflowTache')->etatRealisationTache->workflowTache->code);

        $service->update($rt->id, ['etat_realisation_tache_id' => $etatToApprove->id]);
        $this->assertSame('TO_APPROVE', $rt->fresh('etatRealisationTache.workflowTache')->etatRealisationTache->workflowTache->code);
        $this->assertTrue(HistoriqueRealisationTache::where('realisation_tache_id', $rt->id)->exists());

        // Apprenant interdit de marquer ABSENT et 403 sur routes formateur
        $blockedAbsent = false;
        try {
            $service->update($rt->id, ['etat_realisation_tache_id' => $etatAbsent->id]);
        } catch (ValidationException) {
            $blockedAbsent = true;
        }
        $this->assertTrue($blockedAbsent);

        $this->actingAs($ctx['apprenantUser'])
            ->postJson("/admin/PkgRealisationTache/realisationTaches/{$rt->id}/passer-en-evaluation")
            ->assertStatus(403);
        $this->actingAs($ctx['apprenantUser'])
            ->postJson("/admin/PkgRealisationTache/realisationTaches/{$rt->id}/valider-widget")
            ->assertStatus(403);
        $this->actingAs($ctx['apprenantUser'])
            ->postJson("/admin/PkgRealisationTache/realisationTaches/{$rt->id}/mettre-en-pause-widget")
            ->assertStatus(403);

        // Formateur : TO_APPROVE -> APPROVED
        $this->actingAs($ctx['formateurUser']);
        $service->update($rt->id, ['etat_realisation_tache_id' => $etatApproved->id]);
        $this->assertSame('APPROVED', $rt->fresh('etatRealisationTache.workflowTache')->etatRealisationTache->workflowTache->code);
    }

    public function test_custom_widget_routes_and_inactivite_pedagogique_service(): void
    {
        $ctx = $this->createWorkflowContext(2);
        [$rt1, $rt2] = $ctx['rts'];

        $etatToApprove = $this->resolveEtatByWorkflowCode('TO_APPROVE', $ctx['formateur']->id);
        $etatAbsent = $this->resolveEtatByWorkflowCode('ABSENT', $ctx['formateur']->id);
        if (!$etatToApprove || !$etatAbsent) {
            $this->markTestSkipped('États TO_APPROVE/ABSENT absents.');
        }

        Model::withoutEvents(static function () use ($rt1, $rt2, $etatToApprove, $etatAbsent): void {
            $rt1->update(['etat_realisation_tache_id' => $etatToApprove->id]);
            $rt2->update(['etat_realisation_tache_id' => $etatAbsent->id]);
        });

        // Routes custom formateur : passerEnEvaluation -> mettreEnPauseDepuisWidget -> validerDepuisWidget
        $this->actingAs($ctx['formateurUser'])
            ->postJson("/admin/PkgRealisationTache/realisationTaches/{$rt1->id}/passer-en-evaluation")
            ->assertOk()
            ->assertJsonPath('workflow_code', 'EN_EVALUATION');

        $this->actingAs($ctx['formateurUser'])
            ->postJson("/admin/PkgRealisationTache/realisationTaches/{$rt1->id}/mettre-en-pause-widget")
            ->assertOk()
            ->assertJsonPath('workflow_code', 'PAUSED');

        $this->actingAs($ctx['formateurUser'])
            ->postJson("/admin/PkgRealisationTache/realisationTaches/{$rt1->id}/valider-widget", ['target_code' => 'APPROVED'])
            ->assertOk()
            ->assertJsonPath('workflow_code', 'APPROVED');

        // Route custom apprenant : reprendreDepuisAbsent -> IN_PROGRESS (et 403 si autre apprenant)
        $this->actingAs($ctx['apprenantUser'])
            ->postJson("/admin/PkgRealisationTache/realisationTaches/{$rt2->id}/reprendre-depuis-absent")
            ->assertStatus(403);

        $this->actingAs($ctx['secondApprenantUser'])
            ->postJson("/admin/PkgRealisationTache/realisationTaches/{$rt2->id}/reprendre-depuis-absent")
            ->assertOk()
            ->assertJsonPath('workflow_code', 'IN_PROGRESS');

        // InactivitePedagogiqueService : apprenant 1 inactif vs apprenant 2 actif dans la séance courante
        $seanceService = new SeanceService();
        [$start] = $seanceService->getSeanceTimeRange($seanceService->getLastOrCurrentSeance());
        HistoriqueRealisationTache::where('realisation_tache_id', $rt1->id)->delete();
        HistoriqueRealisationTache::create([
            'realisation_tache_id' => $rt2->id,
            'dateModification' => $start->copy()->addMinutes(5),
            'changement' => 'Activité séance',
            'user_id' => $ctx['secondApprenantUser']->id,
            'isFeedback' => false,
        ]);

        $inactivite = app(InactivitePedagogiqueService::class)->getInactiviteData('seance', [
            'formateur_id' => $ctx['formateur']->id,
            'groupe_ids' => [$ctx['groupe']->id],
            'projet_ids' => [$ctx['projet']->id],
        ]);

        $this->assertContains($rt1->id, $inactivite['target_tache_ids']);
        $this->assertNotContains($rt2->id, $inactivite['target_tache_ids']);
    }

    private function createWorkflowContext(int $learnersCount = 1): array
    {
        $filiere = Filiere::query()->first();
        $annee = AnneeFormation::query()->first();
        $etatRp = EtatsRealisationProjet::query()->first();
        if (!$filiere || !$annee || !$etatRp) {
            $this->markTestSkipped('Données Filiere/AnneeFormation/EtatsRealisationProjet absentes.');
        }

        $groupe = $this->createGroupeFixture($filiere, $annee, 'RTW');
        $formateurCtx = $this->createFormateurWithUser(['index-realisationTache', 'update-realisationTache'], $groupe);
        $etatTodo = $this->resolveEtatByWorkflowCode('TODO', $formateurCtx['formateur']->id);
        if (!$etatTodo) {
            $this->markTestSkipped('État TODO introuvable.');
        }

        $projet = $this->createProjetFixture([
            'filiere_id' => $filiere->id,
            'groupe_id' => $groupe->id,
            'formateur_id' => $formateurCtx['formateur']->id,
        ]);
        $suffix = Str::lower(Str::random(5));
        $tache = Tache::create([
            'ordre' => 1,
            'priorite' => 1,
            'titre' => 'Tâche Workflow ' . $suffix,
            'projet_id' => $projet->id,
            'reference' => 'tache-wf-' . $suffix,
        ]);
        $affectation = $this->createAffectationFixture($projet, $groupe, $annee);
        $ta = TacheAffectation::create([
            'tache_id' => $tache->id,
            'affectation_projet_id' => $affectation->id,
            'pourcentage_realisation_cache' => 0,
            'reference' => 'ta-wf-' . $suffix,
        ]);

        $rts = [];
        $appUsers = [];
        for ($i = 0; $i < $learnersCount; $i++) {
            $appCtx = $this->createApprenantWithUser($groupe, ['index-realisationTache', 'update-realisationTache']);
            $appUsers[] = $appCtx['user'];
            $rp = RealisationProjet::create([
                'affectation_projet_id' => $affectation->id,
                'apprenant_id' => $appCtx['apprenant']->id,
                'etats_realisation_projet_id' => $etatRp->id,
                'date_debut' => now(),
                'date_fin' => now()->addDays(7),
                'reference' => 'rp-wf-' . $suffix . '-' . $i,
            ]);
            $rts[] = Model::withoutEvents(static fn () => RealisationTache::create([
                'tache_id' => $tache->id,
                'etat_realisation_tache_id' => $etatTodo->id,
                'realisation_projet_id' => $rp->id,
                'tache_affectation_id' => $ta->id,
                'dateDebut' => now(),
                'cache_nombre_revisions' => 0,
                'reference' => 'rt-wf-' . $suffix . '-' . $i,
            ]));
        }

        return [
            'formateur' => $formateurCtx['formateur'],
            'formateurUser' => $formateurCtx['user'],
            'apprenantUser' => $appUsers[0],
            'secondApprenantUser' => $appUsers[1] ?? $appUsers[0],
            'groupe' => $groupe,
            'projet' => $projet,
            'rts' => $rts,
        ];
    }
}
