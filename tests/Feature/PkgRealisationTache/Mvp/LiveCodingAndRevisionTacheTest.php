<?php

namespace Tests\Feature\PkgRealisationTache\Mvp;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\Core\Controllers\Base\CrudController;
use Modules\Core\Services\Base3Service;
use Modules\PkgCompetences\Models\PhaseEvaluation;
use Modules\PkgCreationTache\Models\Tache;
use Modules\PkgFormation\Models\AnneeFormation;
use Modules\PkgFormation\Models\Filiere;
use Modules\PkgRealisationProjets\Models\EtatsRealisationProjet;
use Modules\PkgRealisationProjets\Models\RealisationProjet;
use Modules\PkgRealisationTache\Controllers\LiveCodingController;
use Modules\PkgRealisationTache\Controllers\RevisionTacheController;
use Modules\PkgRealisationTache\Models\LiveCoding;
use Modules\PkgRealisationTache\Models\RealisationTache;
use Modules\PkgRealisationTache\Models\RevisionTache;
use Modules\PkgRealisationTache\Models\TacheAffectation;
use Modules\PkgRealisationTache\Services\LiveCodingService;
use Modules\PkgRealisationTache\Services\RevisionTacheService;
use Tests\Concerns\InteractsWithProjetFixtures;
use Tests\TestCase;

class LiveCodingAndRevisionTacheTest extends TestCase
{
    use DatabaseTransactions;
    use InteractsWithProjetFixtures;

    protected function setUp(): void
    {
        parent::setUp();
        $this->ensureProjetTestingTables([
            'realisation_taches',
            'realisation_projets',
            'live_codings',
            'revision_taches',
        ]);
    }

    private function createContext(): array
    {
        $filiere = Filiere::query()->first();
        $annee = AnneeFormation::query()->first();
        $etatRp = EtatsRealisationProjet::query()->first();
        if (!$filiere || !$annee || !$etatRp) {
            $this->markTestSkipped('Données Filiere/AnneeFormation/EtatsRealisationProjet absentes.');
        }

        $groupe = $this->createGroupeFixture($filiere, $annee, 'LCR');
        $formateurCtx = $this->createFormateurWithUser([
            'index-liveCoding', 'create-liveCoding', 'store-liveCoding', 'edit-liveCoding', 'update-liveCoding', 'destroy-liveCoding',
            'index-revisionTache', 'create-revisionTache', 'store-revisionTache', 'edit-revisionTache', 'update-revisionTache', 'destroy-revisionTache',
        ], $groupe);
        $appCtx = $this->createApprenantWithUser($groupe);

        $etatTodo = $this->resolveEtatByWorkflowCode('TODO', $formateurCtx['formateur']->id);
        if (!$etatTodo) {
            $this->markTestSkipped('État TODO introuvable.');
        }

        $phaseN2 = PhaseEvaluation::firstOrCreate(
            ['code' => 'N2'],
            ['ordre' => 2, 'libelle' => 'Prototype N2', 'coefficient' => 1, 'reference' => 'phase-n2']
        );
        $phaseN1 = PhaseEvaluation::firstOrCreate(
            ['code' => 'N1'],
            ['ordre' => 1, 'libelle' => 'Imitation N1', 'coefficient' => 1, 'reference' => 'phase-n1']
        );

        $projet = $this->createProjetFixture([
            'filiere_id' => $filiere->id,
            'groupe_id' => $groupe->id,
            'formateur_id' => $formateurCtx['formateur']->id,
        ]);
        $suffix = Str::lower(Str::random(5));

        $tacheProto = Tache::create([
            'ordre' => 1,
            'priorite' => 1,
            'titre' => 'Tâche Prototype ' . $suffix,
            'projet_id' => $projet->id,
            'phase_evaluation_id' => $phaseN2->id,
            'reference' => 'tache-proto-' . $suffix,
        ]);
        $tacheN1 = Tache::create([
            'ordre' => 2,
            'priorite' => 2,
            'titre' => 'Tâche N1 ' . $suffix,
            'projet_id' => $projet->id,
            'phase_evaluation_id' => $phaseN1->id,
            'reference' => 'tache-n1-' . $suffix,
        ]);

        $affectation = $this->createAffectationFixture($projet, $groupe, $annee);
        $taProto = TacheAffectation::create([
            'tache_id' => $tacheProto->id,
            'affectation_projet_id' => $affectation->id,
            'pourcentage_realisation_cache' => 0,
            'reference' => 'ta-proto-' . $suffix,
        ]);
        $taN1 = TacheAffectation::create([
            'tache_id' => $tacheN1->id,
            'affectation_projet_id' => $affectation->id,
            'pourcentage_realisation_cache' => 0,
            'reference' => 'ta-n1-' . $suffix,
        ]);
        $rp = RealisationProjet::create([
            'affectation_projet_id' => $affectation->id,
            'apprenant_id' => $appCtx['apprenant']->id,
            'etats_realisation_projet_id' => $etatRp->id,
            'date_debut' => now(),
            'date_fin' => now()->addDays(7),
            'reference' => 'rp-lcr-' . $suffix,
        ]);

        $rtProto = Model::withoutEvents(static fn () => RealisationTache::create([
            'tache_id' => $tacheProto->id,
            'etat_realisation_tache_id' => $etatTodo->id,
            'realisation_projet_id' => $rp->id,
            'tache_affectation_id' => $taProto->id,
            'dateDebut' => now(),
            'remarque_evaluateur' => 'Remarques - formateur : Corriger le contrôleur </br> Autre ligne',
            'cache_nombre_revisions' => 0,
            'reference' => 'rt-proto-' . $suffix,
        ]));

        $rtN1 = Model::withoutEvents(static fn () => RealisationTache::create([
            'tache_id' => $tacheN1->id,
            'etat_realisation_tache_id' => $etatTodo->id,
            'realisation_projet_id' => $rp->id,
            'tache_affectation_id' => $taN1->id,
            'dateDebut' => now(),
            'cache_nombre_revisions' => 0,
            'reference' => 'rt-n1-' . $suffix,
        ]));

        return [
            'formateurUser' => $formateurCtx['user'],
            'apprenantUser' => $appCtx['user'],
            'rp' => $rp,
            'rtProto' => $rtProto,
            'rtN1' => $rtN1,
        ];
    }

    public function test_architecture_v3_and_live_coding_index_has_no_guide_button(): void
    {
        $this->assertInstanceOf(Base3Service::class, app(LiveCodingService::class));
        $this->assertInstanceOf(CrudController::class, app(LiveCodingController::class));
        $this->assertInstanceOf(Base3Service::class, app(RevisionTacheService::class));
        $this->assertInstanceOf(CrudController::class, app(RevisionTacheController::class));

        $customIndex = file_get_contents(base_path('modules/PkgRealisationTache/resources/views/liveCoding/custom/_index.blade.php'));
        $this->assertStringNotContainsString('guide-aide-button', (string) $customIndex);
    }

    public function test_live_coding_service_and_crud_v3_sync_realisation_projet_gating_cache(): void
    {
        $ctx = $this->createContext();
        $service = app(LiveCodingService::class);
        $rp = $ctx['rp'];

        // Tâche non-prototype ignorée
        $this->assertNull($service->enregistrerTentativeLiveCoding($ctx['rtN1'], 'APPROVED'));

        // Tentative 1 échouée, puis tentative 2 validée via Service
        $lc1 = $service->enregistrerTentativeLiveCoding($ctx['rtProto'], 'NOT_VALIDATED');
        $this->assertNotNull($lc1);
        $this->assertSame(1, $lc1->tentative);
        $this->assertFalse($lc1->est_valide);

        $lc2 = $service->enregistrerTentativeLiveCoding($ctx['rtProto'], 'APPROVED');
        $this->assertNotNull($lc2);
        $this->assertSame(2, $lc2->tentative);
        $this->assertTrue($lc2->est_valide);

        $rpRow = DB::table('realisation_projets')->where('id', $rp->id)->first();
        $this->assertSame(2, (int) $rpRow->cache_nombre_tentatives_prototype);
        $this->assertSame(0, (int) $rpRow->cache_est_valide_prototype_premier_essai);
        $this->assertNotNull($rpRow->cache_date_validation_prototype);

        // CRUD HTTP V3 : création + mise à jour + suppression recalculent le cache
        $this->actingAs($ctx['apprenantUser'])
            ->getJson('/admin/PkgRealisationTache/liveCodings')
            ->assertStatus(403);

        $storeRes = $this->actingAs($ctx['formateurUser'])
            ->postJson('/admin/PkgRealisationTache/liveCodings', [
                'realisation_tache_id' => $ctx['rtProto']->id,
                'tentative' => 3,
                'est_valide' => false,
                'date_passage' => now()->format('Y-m-d H:i:s'),
                'commentaire' => 'Essai 3',
            ])
            ->assertStatus(201);
        $lc3Id = (int) $storeRes->json('item.id');

        $this->assertSame(3, (int) DB::table('realisation_projets')->where('id', $rp->id)->value('cache_nombre_tentatives_prototype'));

        // Suppression de toutes les tentatives -> cache remis à 0 / null
        foreach ([$lc1->id, $lc2->id, $lc3Id] as $id) {
            $this->actingAs($ctx['formateurUser'])
                ->deleteJson("/admin/PkgRealisationTache/liveCodings/{$id}")
                ->assertOk();
        }

        $rpReset = DB::table('realisation_projets')->where('id', $rp->id)->first();
        $this->assertSame(0, (int) $rpReset->cache_nombre_tentatives_prototype);
        $this->assertNull($rpReset->cache_est_valide_prototype_premier_essai);
        $this->assertNull($rpReset->cache_date_validation_prototype);
    }

    public function test_revision_tache_service_and_crud_v3_sync_realisation_tache_cache(): void
    {
        $ctx = $this->createContext();
        $service = app(RevisionTacheService::class);
        $rt = $ctx['rtProto'];

        $this->assertSame(
            'Corriger le contrôleur',
            $service->extraireMessageFormateur('<p>Remarques - formateur : Corriger le contrôleur </br> Suite</p>')
        );

        $rev1 = $service->enregistrerDemandeRevision($rt);
        $this->assertSame(1, $rev1->tentative);
        $this->assertSame('Corriger le contrôleur', $rev1->message_formateur);
        $this->assertSame(1, (int) DB::table('realisation_taches')->where('id', $rt->id)->value('cache_nombre_revisions'));

        // CRUD HTTP V3 : store, update, destroy synchronisent cache_nombre_revisions
        $storeRes = $this->actingAs($ctx['formateurUser'])
            ->postJson('/admin/PkgRealisationTache/revisionTaches', [
                'realisation_tache_id' => $rt->id,
                'tentative' => 2,
                'date_demande' => now()->format('Y-m-d H:i:s'),
                'message_formateur' => 'Deuxième révision',
                'est_valide' => false,
            ])
            ->assertStatus(201);
        $rev2Id = (int) $storeRes->json('item.id');

        $this->assertSame(2, (int) DB::table('realisation_taches')->where('id', $rt->id)->value('cache_nombre_revisions'));

        $this->actingAs($ctx['formateurUser'])
            ->putJson("/admin/PkgRealisationTache/revisionTaches/{$rev2Id}", [
                'realisation_tache_id' => $rt->id,
                'tentative' => 2,
                'date_demande' => now()->format('Y-m-d H:i:s'),
                'message_formateur' => 'Révision validée',
                'date_validation' => now()->format('Y-m-d H:i:s'),
                'est_valide' => true,
            ])
            ->assertOk()
            ->assertJsonPath('item.est_valide', true);

        $this->actingAs($ctx['formateurUser'])
            ->deleteJson("/admin/PkgRealisationTache/revisionTaches/{$rev2Id}")
            ->assertOk();

        $this->assertSame(1, (int) DB::table('realisation_taches')->where('id', $rt->id)->value('cache_nombre_revisions'));
    }
}
