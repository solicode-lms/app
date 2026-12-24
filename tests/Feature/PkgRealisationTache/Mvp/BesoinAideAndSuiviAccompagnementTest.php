<?php

namespace Tests\Feature\PkgRealisationTache\Mvp;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Modules\Core\Models\SysColor;
use Modules\PkgCreationTache\Models\Tache;
use Modules\PkgFormation\Models\AnneeFormation;
use Modules\PkgFormation\Models\Filiere;
use Modules\PkgRealisationProjets\Models\EtatsRealisationProjet;
use Modules\PkgRealisationProjets\Models\RealisationProjet;
use Modules\PkgRealisationTache\Models\EtatRealisationTache;
use Modules\PkgRealisationTache\Models\RealisationTache;
use Modules\PkgRealisationTache\Models\TacheAffectation;
use Modules\PkgRealisationTache\Models\WorkflowTache;
use Modules\PkgRealisationTache\Services\RealisationTacheService;
use Modules\PkgWidgets\Enums\WidgetEtatEnum;
use Modules\PkgWidgets\Widgets\SuiviTaches\ActiviteGroupeSeanceWidget;
use Modules\PkgWidgets\Widgets\SuiviTaches\RemediationBlocageWidget;
use Tests\Concerns\InteractsWithProjetFixtures;
use Tests\TestCase;

class BesoinAideAndSuiviAccompagnementTest extends TestCase
{
    use DatabaseTransactions;
    use InteractsWithProjetFixtures;

    protected function setUp(): void
    {
        parent::setUp();
        $this->ensureProjetTestingTables([
            'realisation_taches',
            'tache_affectations',
            'suivi_accompagnements',
            'workflow_taches',
            'etat_realisation_taches',
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_besoin_aide_reprise_libre_in_progress_et_cloture_explicite_formateur(): void
    {
        $ctx = $this->createContext();
        [$rt] = $ctx['rts1'];
        $w03 = app(ActiviteGroupeSeanceWidget::class);
        $w06 = app(RemediationBlocageWidget::class);

        // 1. Apprenant passe IN_PROGRESS -> BESOIN_AIDE via endpoint
        $this->actingAs($ctx['app1User'])
            ->postJson(route('realisationTaches.demanderAideRemediation', ['id' => $rt->id]))
            ->assertOk()
            ->assertJsonPath('workflow_code', 'BESOIN_AIDE');

        $suivi = DB::table('suivi_accompagnements')->where('realisation_tache_id', $rt->id)->first();
        $this->assertNotNull($suivi);
        $this->assertSame(0, (int) $suivi->est_traite);
        $this->assertNull($suivi->traite_le);

        // 2. Apprenant reprend librement vers IN_PROGRESS : suivi reste ouvert (`est_traite = false`)
        $this->actingAs($ctx['app1User'])
            ->postJson(route('realisationTaches.reprendreDepuisBesoinAide', ['id' => $rt->id]))
            ->assertOk()
            ->assertJsonPath('workflow_code', 'IN_PROGRESS');

        $suiviAfterReturn = DB::table('suivi_accompagnements')->where('realisation_tache_id', $rt->id)->first();
        $this->assertSame(0, (int) $suiviAfterReturn->est_traite);

        // W-03 et W-06 gardent l'alerte active malgré le retour en IN_PROGRESS
        $resW03 = $w03->getData($ctx['formateurUser']);
        $this->assertSame(WidgetEtatEnum::DISPONIBLE, $resW03->etat);
        $this->assertSame(1, $resW03->payload['grands_problemes_count']);
        $this->assertSame($rt->id, $resW03->payload['groups']['grands_problemes'][0]['remediation_taches'][0]['id']);

        $resW06 = $w06->getData($ctx['formateurUser']);
        $this->assertSame(WidgetEtatEnum::DISPONIBLE, $resW06->etat);
        $this->assertSame(1, $resW06->payload['count']);

        // 3. Apprenant interdit (403) de marquer Traité ; Formateur autorisé (200)
        $this->actingAs($ctx['app1User'])
            ->postJson(route('realisationTaches.marquerAccompagne', ['id' => $rt->id]))
            ->assertStatus(403);

        $this->actingAs($ctx['formateurUser'])
            ->postJson(route('realisationTaches.marquerAccompagne', ['id' => $rt->id]))
            ->assertOk()
            ->assertJsonPath('est_traite', true)
            ->assertJsonPath('workflow_code', 'IN_PROGRESS');

        $suiviClosed = DB::table('suivi_accompagnements')->where('realisation_tache_id', $rt->id)->first();
        $this->assertSame(1, (int) $suiviClosed->est_traite);
        $this->assertSame(1, (int) $suiviClosed->est_resolu);
        $this->assertNotNull($suiviClosed->traite_le);

        // Alerte disparaît de W-03 Grands problèmes et de W-06
        $resW03After = $w03->getData($ctx['formateurUser']);
        $this->assertSame(0, $resW03After->payload['grands_problemes_count']);
        $this->assertSame(WidgetEtatEnum::AUCUN_ENREGISTREMENT, $w06->getData($ctx['formateurUser'])->etat);
    }

    public function test_reprise_depuis_absent_ne_bloque_plus_vers_besoin_aide(): void
    {
        $ctx = $this->createContext();
        [$rt] = $ctx['rts1'];
        $service = app(RealisationTacheService::class);

        // Suivi ouvert + tâche marquée ABSENT par le formateur
        $this->actingAs($ctx['app1User'])
            ->postJson(route('realisationTaches.demanderAideRemediation', ['id' => $rt->id]))
            ->assertOk();

        $this->actingAs($ctx['formateurUser']);
        $service->update($rt->id, ['etat_realisation_tache_id' => $ctx['etats']['ABSENT']->id]);
        $this->assertSame('ABSENT', $rt->fresh('etatRealisationTache.workflowTache')->etatRealisationTache->workflowTache->code);

        // Reprise par l'apprenant vers IN_PROGRESS (update CRUD + route widget) non bloquée
        $this->actingAs($ctx['app1User']);
        $service->update($rt->id, ['etat_realisation_tache_id' => $ctx['etats']['IN_PROGRESS']->id]);
        $this->assertSame('IN_PROGRESS', $rt->fresh('etatRealisationTache.workflowTache')->etatRealisationTache->workflowTache->code);

        $this->actingAs($ctx['formateurUser']);
        $service->update($rt->id, ['etat_realisation_tache_id' => $ctx['etats']['ABSENT']->id]);

        $this->actingAs($ctx['app1User'])
            ->postJson(route('realisationTaches.reprendreDepuisAbsent', ['id' => $rt->id]))
            ->assertOk()
            ->assertJsonPath('workflow_code', 'IN_PROGRESS');

        $suivi = DB::table('suivi_accompagnements')->where('realisation_tache_id', $rt->id)->first();
        $this->assertSame(0, (int) $suivi->est_traite);
    }

    public function test_synchroniser_remediation_post_live_coding_borne_a_tache_affectation_et_ignore_todo(): void
    {
        $ctx = $this->createContext(3);
        Carbon::setTestNow(Carbon::parse('2026-12-24 10:00:00'));

        [$rtLcChoisi, $rtLcInProgress, $rtLcTodo] = $ctx['rts1'];
        [$rtAutreTacheInProgress] = $ctx['rts2'];

        Model::withoutEvents(static function () use ($rtLcChoisi, $rtLcInProgress, $rtLcTodo, $rtAutreTacheInProgress, $ctx): void {
            $rtLcChoisi->update([
                'etat_realisation_tache_id' => $ctx['etats']['READY_FOR_LIVE_CODING']->id,
                'is_live_coding' => true,
            ]);
            $rtLcInProgress->update(['etat_realisation_tache_id' => $ctx['etats']['IN_PROGRESS']->id]);
            $rtLcTodo->update(['etat_realisation_tache_id' => $ctx['etats']['TODO']->id]);
            $rtAutreTacheInProgress->update(['etat_realisation_tache_id' => $ctx['etats']['IN_PROGRESS']->id]);
        });

        // Formateur valide le Live Coding de Tache 1 (TacheAffectation 1)
        $this->actingAs($ctx['formateurUser'])
            ->postJson(route('realisationTaches.validerLiveCodingTutoriel', ['id' => $rtLcChoisi->id]))
            ->assertOk();

        $this->assertTrue(Schema::hasColumn('tache_affectations', 'date_fin_live_coding_collectif'));
        $this->assertNotNull($ctx['ta1']->fresh()->date_fin_live_coding_collectif);
        $this->assertNull($ctx['ta2']->fresh()->date_fin_live_coding_collectif);

        // +35 min (> 30 min) : seule rtLcInProgress (IN_PROGRESS sur ta1) passe en BESOIN_AIDE avec suivi ouvert
        Carbon::setTestNow(Carbon::parse('2026-12-24 10:35:00'));
        $promoted = app(RealisationTacheService::class)->synchroniserRemediationPostLiveCoding($ctx['formateur']->id);

        $this->assertSame(1, $promoted);
        $this->assertSame($ctx['etats']['BESOIN_AIDE']->id, $rtLcInProgress->fresh()->etat_realisation_tache_id);
        $this->assertSame($ctx['etats']['TODO']->id, $rtLcTodo->fresh()->etat_realisation_tache_id);
        $this->assertSame($ctx['etats']['IN_PROGRESS']->id, $rtAutreTacheInProgress->fresh()->etat_realisation_tache_id);

        $suivi = DB::table('suivi_accompagnements')->where('realisation_tache_id', $rtLcInProgress->id)->first();
        $this->assertNotNull($suivi);
        $this->assertSame(0, (int) $suivi->est_traite);
    }

    private function createContext(int $learnersCount = 1): array
    {
        $filiere = Filiere::query()->first() ?? $this->createFiliereFixture('BA');
        $annee = AnneeFormation::query()->first();
        $etatRp = EtatsRealisationProjet::query()->first();
        if (!$annee || !$etatRp) {
            $this->markTestSkipped('Données AnneeFormation/EtatsRealisationProjet absentes.');
        }

        $sysColor = SysColor::first() ?? SysColor::create(['name' => 'info', 'hex' => '#17a2b8', 'reference' => 'info-ba']);
        $groupe = $this->createGroupeFixture($filiere, $annee, 'BA');
        $formateurCtx = $this->createFormateurWithUser(['index-realisationTache', 'update-realisationTache'], $groupe);

        $etats = [];
        foreach (['TODO', 'IN_PROGRESS', 'PAUSED', 'BESOIN_AIDE', 'ABSENT', 'READY_FOR_LIVE_CODING', 'APPROVED', 'VALIDE_INTERMEDIAIRE'] as $idx => $code) {
            $wf = WorkflowTache::firstOrCreate(
                ['code' => $code],
                [
                    'titre' => $code === 'BESOIN_AIDE' ? "Besoin d'aide" : $code,
                    'ordre' => $idx + 1,
                    'reference' => $code,
                    'sys_color_id' => $sysColor->id,
                    'is_editable_only_by_formateur' => in_array($code, ['ABSENT', 'APPROVED', 'VALIDE_INTERMEDIAIRE'], true),
                ]
            );
            $etats[$code] = EtatRealisationTache::withoutGlobalScopes()
                ->where('workflow_tache_id', $wf->id)
                ->where('formateur_id', $formateurCtx['formateur']->id)
                ->first()
                ?? EtatRealisationTache::create([
                    'nom' => $wf->titre ?? $code,
                    'workflow_tache_id' => $wf->id,
                    'formateur_id' => $formateurCtx['formateur']->id,
                    'sys_color_id' => $sysColor->id,
                    'is_editable_only_by_formateur' => in_array($code, ['ABSENT', 'APPROVED', 'VALIDE_INTERMEDIAIRE'], true),
                    'ordre' => $idx + 1,
                    'reference' => 'ERT-BA-' . $code . '-' . Str::random(5),
                ]);
        }

        $projet = $this->createProjetFixture([
            'filiere_id' => $filiere->id,
            'groupe_id' => $groupe->id,
            'formateur_id' => $formateurCtx['formateur']->id,
        ]);
        $suffix = Str::lower(Str::random(5));
        $tache1 = Tache::create([
            'ordre' => 1,
            'priorite' => 1,
            'titre' => 'Tâche LC ' . $suffix,
            'projet_id' => $projet->id,
            'is_live_coding_task' => true,
            'seuil_live_coding' => 50,
            'reference' => 'tache-ba1-' . $suffix,
        ]);
        $tache2 = Tache::create([
            'ordre' => 2,
            'priorite' => 2,
            'titre' => 'Tâche Suivante ' . $suffix,
            'projet_id' => $projet->id,
            'is_live_coding_task' => false,
            'reference' => 'tache-ba2-' . $suffix,
        ]);

        $affectation = $this->createAffectationFixture($projet, $groupe, $annee);
        $ta1 = TacheAffectation::create([
            'tache_id' => $tache1->id,
            'affectation_projet_id' => $affectation->id,
            'seuil_live_coding' => 50,
            'reference' => 'ta-ba1-' . $suffix,
        ]);
        $ta2 = TacheAffectation::create([
            'tache_id' => $tache2->id,
            'affectation_projet_id' => $affectation->id,
            'reference' => 'ta-ba2-' . $suffix,
        ]);

        $rts1 = [];
        $rts2 = [];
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
                'reference' => 'rp-ba-' . $suffix . '-' . $i,
            ]);
            $rts1[] = Model::withoutEvents(static fn () => RealisationTache::create([
                'tache_id' => $tache1->id,
                'etat_realisation_tache_id' => $etats['IN_PROGRESS']->id,
                'realisation_projet_id' => $rp->id,
                'tache_affectation_id' => $ta1->id,
                'dateDebut' => now(),
                'reference' => 'rt1-ba-' . $suffix . '-' . $i,
            ]));
            $rts2[] = Model::withoutEvents(static fn () => RealisationTache::create([
                'tache_id' => $tache2->id,
                'etat_realisation_tache_id' => $etats['TODO']->id,
                'realisation_projet_id' => $rp->id,
                'tache_affectation_id' => $ta2->id,
                'reference' => 'rt2-ba-' . $suffix . '-' . $i,
            ]));
        }

        return [
            'formateur' => $formateurCtx['formateur'],
            'formateurUser' => $formateurCtx['user'],
            'app1User' => $appUsers[0],
            'ta1' => $ta1,
            'ta2' => $ta2,
            'etats' => $etats,
            'rts1' => $rts1,
            'rts2' => $rts2,
        ];
    }
}
