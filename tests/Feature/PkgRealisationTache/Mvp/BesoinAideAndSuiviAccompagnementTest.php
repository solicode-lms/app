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
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgWidgets\Enums\WidgetEtatEnum;
use Modules\PkgWidgets\Models\Widget;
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

        // W-03 (activité séance) reste strictement découplé du suivi d'accompagnement : l'apprenant revenu en IN_PROGRESS est conforme en séance
        // W-06 (Besoin d'aide & Blocages) conserve exclusivement l'alerte active pour le Formateur
        $resW03 = $w03->getData($ctx['formateurUser']);
        $this->assertSame(WidgetEtatEnum::DISPONIBLE, $resW03->etat);
        $this->assertSame(0, $resW03->payload['grands_problemes_count']);
        $this->assertSame(100, $resW03->payload['conformite_pct']);

        $resW06 = $w06->getData($ctx['formateurUser']);
        $this->assertSame(WidgetEtatEnum::DISPONIBLE, $resW06->etat);
        $this->assertSame(1, $resW06->payload['count']);
        $voirUrl = collect($resW06->payload['rows'][0][2]['items'] ?? [])->firstWhere('label', 'Voir')['url'];
        $this->assertStringContainsString('contextKey=realisationTache.index', $voirUrl);
        $this->assertStringContainsString('RealisationProjet.Affectation_projet_id=' . $ctx['affectation']->id, $voirUrl);
        $this->assertStringContainsString('tache_id=' . $rt->tache_id, $voirUrl);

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

        // Alerte disparaît de W-03 Grands problèmes et bascule dans l'onglet Traités de W-06
        $resW03After = $w03->getData($ctx['formateurUser']);
        $this->assertSame(0, $resW03After->payload['grands_problemes_count']);

        $resW06After = $w06->getData($ctx['formateurUser']);
        $this->assertSame(WidgetEtatEnum::DISPONIBLE, $resW06After->etat);
        $this->assertSame(0, $resW06After->payload['count']);
        $this->assertSame(1, $resW06After->payload['treated_count']);
        $this->assertSame('treated', $resW06After->payload['default_tab']);

        $htmlTreated = $this->renderW06($w06, $ctx['formateurUser']);
        $this->assertStringContainsString('Traités (1)', $htmlTreated);
        $this->assertStringContainsString('Rouvrir', $htmlTreated);

        // Réouvrir depuis l'onglet Traités : refusé Apprenant, accepté Formateur
        $this->actingAs($ctx['app1User'])
            ->postJson(route('realisationTaches.reouvrirAccompagne', ['id' => $rt->id]))
            ->assertStatus(403);

        $this->actingAs($ctx['formateurUser'])
            ->postJson(route('realisationTaches.reouvrirAccompagne', ['id' => $rt->id]))
            ->assertOk()
            ->assertJsonPath('est_traite', false);

        $resW06Reopened = $w06->getData($ctx['formateurUser']);
        $this->assertSame(1, $resW06Reopened->payload['count']);
        $this->assertSame(0, $resW06Reopened->payload['treated_count']);
        $this->assertSame('active', $resW06Reopened->payload['default_tab']);
    }

    public function test_mettre_en_cours_depuis_widget_preserve_suivi_ouvert_et_bloque_tache_validee(): void
    {
        $ctx = $this->createContext();
        $rt = $ctx['rts1'][0];

        $this->actingAs($ctx['app1User'])
            ->postJson(route('realisationTaches.demanderAideRemediation', ['id' => $rt->id]))
            ->assertOk();

        $w06 = app(RemediationBlocageWidget::class);
        $htmlBefore = $this->renderW06($w06, $ctx['formateurUser']);
        $this->assertStringContainsString('À accompagner (1)', $htmlBefore);
        $this->assertStringContainsString('En cours', $htmlBefore);

        $this->actingAs($ctx['app1User'])
            ->postJson(route('realisationTaches.mettreEnCoursDepuisWidget', ['id' => $rt->id]))
            ->assertStatus(403);

        $this->actingAs($ctx['formateurUser'])
            ->postJson(route('realisationTaches.mettreEnCoursDepuisWidget', ['id' => $rt->id]))
            ->assertOk()
            ->assertJsonPath('workflow_code', 'IN_PROGRESS');

        $rtFresh = $rt->fresh('etatRealisationTache.workflowTache');
        $this->assertSame('IN_PROGRESS', $rtFresh->etatRealisationTache->workflowTache->code);

        $suivi = DB::table('suivi_accompagnements')->where('realisation_tache_id', $rt->id)->first();
        $this->assertNotNull($suivi);
        $this->assertSame(0, (int) $suivi->est_traite);

        $resW06After = $w06->getData($ctx['formateurUser']);
        $actionLabels = array_map(fn ($act) => $act['label'] ?? '', $resW06After->payload['rows'][0][2]['items'] ?? []);
        $this->assertNotContains('En cours', $actionLabels);
        $this->assertContains('Traité', $actionLabels);

        // Deuxième tâche en BESOIN_AIDE pour le même apprenant : W-06 compte les 2 tâches (et non 1 apprenant)
        $rt2 = $ctx['rts2'][0];
        $this->actingAs($ctx['app1User'])
            ->postJson(route('realisationTaches.demanderAideRemediation', ['id' => $rt2->id]))
            ->assertOk();

        $resW06Two = $w06->getData($ctx['formateurUser']);
        $this->assertSame(2, $resW06Two->payload['count']);
        $this->assertSame(route('suiviAccompagnements.index'), $resW06Two->payload['link'] ?? null);
        $this->assertSame(__('Suivi des accompagnements'), $resW06Two->payload['link_label'] ?? null);
        $htmlTwo = $this->renderW06($w06, $ctx['formateurUser']);
        $this->assertStringContainsString(route('suiviAccompagnements.index'), $htmlTwo);
        $this->assertStringContainsString('Suivi des accompagnements', $htmlTwo);
        $this->assertStringNotContainsString('Journal complet', $htmlTwo);
        $this->assertStringNotContainsString('/admin/PkgTableauBord/indicateurs/intervention', $htmlTwo);

        // Tâche passée en Validation partielle (VALIDE_INTERMEDIAIRE) : clôture automatique du suivi ouvert et exclusion de À accompagner
        $rt2->update(['etat_realisation_tache_id' => $ctx['etats']['VALIDE_INTERMEDIAIRE']->id]);
        $suiviRt2 = DB::table('suivi_accompagnements')->where('realisation_tache_id', $rt2->id)->first();
        $this->assertNotNull($suiviRt2);
        $this->assertSame(1, (int) $suiviRt2->est_traite);
        $this->assertSame(1, (int) $suiviRt2->est_resolu);
        $this->assertNotNull($suiviRt2->traite_le);
        $this->assertSame(1, $w06->getData($ctx['formateurUser'])->payload['count']);

        $this->actingAs($ctx['formateurUser'])
            ->postJson(route('realisationTaches.mettreEnCoursDepuisWidget', ['id' => $rt2->id]))
            ->assertStatus(422);

        // Vérifier que W-06 n'inclut jamais les inactivités séance (> 30 min) sans suivi ni BESOIN_AIDE
        $ctxInactif = $this->createContext();
        Carbon::setTestNow(Carbon::now()->addMinutes(90));
        $rtInactif = $ctxInactif['rts1'][0];
        DB::table('realisation_taches')->where('id', $rtInactif->id)->update(['updated_at' => Carbon::now()->subMinutes(90)]);
        $resInactifW06 = $w06->getData($ctxInactif['formateurUser']);
        $this->assertSame(WidgetEtatEnum::AUCUN_ENREGISTREMENT, $resInactifW06->etat);
    }

    private function renderW06(RemediationBlocageWidget $w06, $user): string
    {
        $roleFormateur = Role::firstOrCreate(['name' => Role::FORMATEUR_ROLE, 'guard_name' => 'web'], ['reference' => Role::FORMATEUR_ROLE]);
        $widgetModel = Widget::firstOrCreate(
            ['reference' => $w06->key()],
            [
                'name' => $w06->defaultName(),
                'label' => $w06->defaultLabel(),
                'type' => $w06->defaultType()->value,
                'section' => $w06->defaultSection()->value,
                'is_active' => true,
            ]
        );
        $widgetModel->update(['is_active' => true]);
        $widgetModel->roles()->syncWithoutDetaching([$roleFormateur->id]);

        return $w06->render($widgetModel, null, $user)['html'];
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

    public function test_synchroniser_remediation_sans_fallback_affectation_projet(): void
    {
        $ctx = $this->createContext();
        Carbon::setTestNow(Carbon::parse('2026-12-25 10:00:00'));
        [$rtInProgress] = $ctx['rts1'];
        Model::withoutEvents(static function () use ($ctx, $rtInProgress): void {
            $ctx['affectation']->update(['date_fin_live_coding_collectif' => Carbon::parse('2026-12-25 08:00:00')]);
            $ctx['ta1']->update(['date_fin_live_coding_collectif' => null]);
            $rtInProgress->update(['etat_realisation_tache_id' => $ctx['etats']['IN_PROGRESS']->id]);
        });
        $promoted = app(RealisationTacheService::class)->synchroniserRemediationPostLiveCoding($ctx['formateur']->id);
        $this->assertSame(0, $promoted);
        $this->assertSame($ctx['etats']['IN_PROGRESS']->id, $rtInProgress->fresh()->etat_realisation_tache_id);
    }

    public function test_migration_jalon_1_remet_faux_auto_post_lc_en_todo_de_facon_idempotente(): void
    {
        $ctx = $this->createContext(3);
        [$rtFaux, $rtDemande, $rtAvecLc] = $ctx['rts1'];
        $rtAvecLc->update(['tache_affectation_id' => $ctx['ta2']->id]);
        $ctx['ta1']->update(['date_fin_live_coding_collectif' => null]);
        $ctx['ta2']->update(['date_fin_live_coding_collectif' => now()->subHour()]);
        Model::withoutEvents(static function () use ($rtFaux, $rtDemande, $rtAvecLc, $ctx): void {
            foreach ([$rtFaux, $rtDemande, $rtAvecLc] as $rt) {
                $rt->update(['etat_realisation_tache_id' => $ctx['etats']['BESOIN_AIDE']->id]);
            }
        });
        foreach ([[$rtFaux, '[Auto post-Validation Live Coding] test'], [$rtDemande, '[Auto post-Validation Live Coding] test'], [$rtDemande, '[Demande Apprenant] test'], [$rtAvecLc, '[Auto post-Validation Live Coding] test']] as [$rt, $msg]) {
            DB::table('historique_realisation_taches')->insert([
                'realisation_tache_id' => $rt->id, 'dateModification' => now(), 'changement' => $msg,
                'user_id' => null, 'isFeedback' => 0, 'reference' => 'H-' . Str::random(8),
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }
        DB::table('suivi_accompagnements')->insert([
            'realisation_tache_id' => $rtFaux->id, 'formateur_id' => $ctx['formateur']->id,
            'type_remediation' => 'INDIVIDUELLE', 'diagnostic' => "Accompagnement requis (reprise état Besoin d'aide)",
            'constat_accompagnement' => null, 'est_resolu' => 0, 'est_traite' => 0, 'traite_le' => null,
            'reference' => 'SUIVI-FAUX-' . Str::random(6), 'created_at' => now(), 'updated_at' => now(),
        ]);

        $migration = require base_path('modules/PkgRealisationTache/Database/Migrations/2026_12_25_091500_reset_false_auto_post_lc_besoin_aide_to_todo.php');
        $migration->up();
        $migration->up();

        $this->assertSame($ctx['etats']['TODO']->id, $rtFaux->fresh()->etat_realisation_tache_id);
        $this->assertSame(0, DB::table('suivi_accompagnements')->where('realisation_tache_id', $rtFaux->id)->count());
        $this->assertSame(1, DB::table('historique_realisation_taches')->where('realisation_tache_id', $rtFaux->id)->where('changement', 'like', '%[Correction migration]%')->count());
        $this->assertSame($ctx['etats']['BESOIN_AIDE']->id, $rtDemande->fresh()->etat_realisation_tache_id);
        $this->assertSame($ctx['etats']['BESOIN_AIDE']->id, $rtAvecLc->fresh()->etat_realisation_tache_id);
    }

    public function test_index_realisation_taches_filtre_par_affectation_projet_et_tache_et_prefiltre_select(): void
    {
        $ctx = $this->createContext();
        [$rtProjet1] = $ctx['rts1'];
        [$rtTache2Projet1] = $ctx['rts2'];

        // Second projet pour le même formateur afin de vérifier l'isolation du <select name="tache_id">
        $projet2 = $this->createProjetFixture([
            'filiere_id' => $ctx['filiere']->id,
            'groupe_id' => $ctx['groupe']->id,
            'formateur_id' => $ctx['formateur']->id,
        ]);
        $tacheAutreProjet = Tache::create([
            'ordre' => 1,
            'priorite' => 1,
            'titre' => 'Tâche Autre Projet Isolée ' . Str::random(5),
            'projet_id' => $projet2->id,
            'reference' => 'tache-iso-' . Str::random(5),
        ]);
        $aff2 = $this->createAffectationFixture($projet2, $ctx['groupe'], AnneeFormation::query()->first());
        $taAutre = TacheAffectation::create([
            'tache_id' => $tacheAutreProjet->id,
            'affectation_projet_id' => $aff2->id,
            'reference' => 'ta-iso-' . Str::random(5),
        ]);
        $rpAutre = RealisationProjet::create([
            'affectation_projet_id' => $aff2->id,
            'apprenant_id' => $ctx['app1Model']->id,
            'etats_realisation_projet_id' => EtatsRealisationProjet::query()->first()->id,
            'date_debut' => now(),
            'date_fin' => now()->addDays(7),
            'reference' => 'rp-iso-' . Str::random(5),
        ]);
        Model::withoutEvents(static fn () => RealisationTache::create([
            'tache_id' => $tacheAutreProjet->id,
            'etat_realisation_tache_id' => $ctx['etats']['IN_PROGRESS']->id,
            'realisation_projet_id' => $rpAutre->id,
            'tache_affectation_id' => $taAutre->id,
            'reference' => 'rt-iso-' . Str::random(5),
        ]));

        $url = route('realisationTaches.index', [
            'contextKey' => 'realisationTache.index',
            'filter.realisationTache.RealisationProjet.Affectation_projet_id' => $ctx['affectation']->id,
            'filter.realisationTache.tache_id' => $rtProjet1->tache_id,
        ]);

        $response = $this->actingAs($ctx['formateurUser'])->get($url);
        $response->assertOk();
        $html = $response->getContent();

        $this->assertStringContainsString('<select id="filter_tache_id"', $html);
        if (preg_match('/<select id="filter_tache_id"[^>]*>(.*?)<\/select>/s', $html, $m)) {
            $this->assertStringContainsString('value="' . $rtProjet1->tache_id . '"', $m[1]);
            $this->assertStringContainsString('value="' . $rtTache2Projet1->tache_id . '"', $m[1]);
            $this->assertStringNotContainsString('value="' . $tacheAutreProjet->id . '"', $m[1]);
        } else {
            $this->fail('Select #filter_tache_id introuvable dans la réponse.');
        }
        $response->assertViewHas('realisationTaches_data', static function ($paginator) use ($rtProjet1, $rtTache2Projet1) {
            $ids = $paginator->getCollection()->pluck('id')->all();
            return in_array($rtProjet1->id, $ids, true) && !in_array($rtTache2Projet1->id, $ids, true);
        });

        $jsonDataIds = array_column($this->actingAs($ctx['formateurUser'])->getJson($url)->assertOk()->json('data'), 'id');
        $this->assertContains($rtProjet1->id, $jsonDataIds);
        $this->assertNotContains($rtTache2Projet1->id, $jsonDataIds);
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
            $wf = WorkflowTache::firstOrCreate(['code' => $code], ['titre' => $code === 'BESOIN_AIDE' ? "Besoin d'aide" : $code, 'ordre' => $idx + 1, 'reference' => $code, 'sys_color_id' => $sysColor->id, 'is_editable_only_by_formateur' => in_array($code, ['ABSENT', 'APPROVED', 'VALIDE_INTERMEDIAIRE'], true)]);
            $etats[$code] = EtatRealisationTache::withoutGlobalScopes()->where('workflow_tache_id', $wf->id)->where('formateur_id', $formateurCtx['formateur']->id)->first()
                ?? EtatRealisationTache::create(['nom' => $wf->titre ?? $code, 'workflow_tache_id' => $wf->id, 'formateur_id' => $formateurCtx['formateur']->id, 'sys_color_id' => $sysColor->id, 'is_editable_only_by_formateur' => in_array($code, ['ABSENT', 'APPROVED', 'VALIDE_INTERMEDIAIRE'], true), 'ordre' => $idx + 1, 'reference' => 'ERT-BA-' . $code . '-' . Str::random(5)]);
        }

        $projet = $this->createProjetFixture(['filiere_id' => $filiere->id, 'groupe_id' => $groupe->id, 'formateur_id' => $formateurCtx['formateur']->id]);
        $suffix = Str::lower(Str::random(5));
        $tache1 = Tache::create(['ordre' => 1, 'priorite' => 1, 'titre' => 'Tâche LC ' . $suffix, 'projet_id' => $projet->id, 'is_live_coding_task' => true, 'seuil_live_coding' => 50, 'reference' => 'tache-ba1-' . $suffix]);
        $tache2 = Tache::create(['ordre' => 2, 'priorite' => 2, 'titre' => 'Tâche Suivante ' . $suffix, 'projet_id' => $projet->id, 'is_live_coding_task' => false, 'reference' => 'tache-ba2-' . $suffix]);
        $affectation = $this->createAffectationFixture($projet, $groupe, $annee);
        $ta1 = TacheAffectation::create(['tache_id' => $tache1->id, 'affectation_projet_id' => $affectation->id, 'seuil_live_coding' => 50, 'reference' => 'ta-ba1-' . $suffix]);
        $ta2 = TacheAffectation::create(['tache_id' => $tache2->id, 'affectation_projet_id' => $affectation->id, 'reference' => 'ta-ba2-' . $suffix]);

        $rts1 = [];
        $rts2 = [];
        $appUsers = [];
        $app1Model = null;
        for ($i = 0; $i < $learnersCount; $i++) {
            $appCtx = $this->createApprenantWithUser($groupe, ['index-realisationTache', 'update-realisationTache']);
            $appUsers[] = $appCtx['user'];
            $app1Model ??= $appCtx['apprenant'];
            $rp = RealisationProjet::create(['affectation_projet_id' => $affectation->id, 'apprenant_id' => $appCtx['apprenant']->id, 'etats_realisation_projet_id' => $etatRp->id, 'date_debut' => now(), 'date_fin' => now()->addDays(7), 'reference' => 'rp-ba-' . $suffix . '-' . $i]);
            $rts1[] = Model::withoutEvents(static fn () => RealisationTache::create(['tache_id' => $tache1->id, 'etat_realisation_tache_id' => $etats['IN_PROGRESS']->id, 'realisation_projet_id' => $rp->id, 'tache_affectation_id' => $ta1->id, 'dateDebut' => now(), 'reference' => 'rt1-ba-' . $suffix . '-' . $i]));
            $rts2[] = Model::withoutEvents(static fn () => RealisationTache::create(['tache_id' => $tache2->id, 'etat_realisation_tache_id' => $etats['TODO']->id, 'realisation_projet_id' => $rp->id, 'tache_affectation_id' => $ta2->id, 'reference' => 'rt2-ba-' . $suffix . '-' . $i]));
        }

        return ['formateur' => $formateurCtx['formateur'], 'formateurUser' => $formateurCtx['user'], 'app1User' => $appUsers[0], 'app1Model' => $app1Model, 'filiere' => $filiere, 'groupe' => $groupe, 'affectation' => $affectation, 'ta1' => $ta1, 'ta2' => $ta2, 'etats' => $etats, 'rts1' => $rts1, 'rts2' => $rts2];
    }

    public function test_valide_intermediaire_cloture_suivi_et_w06_exclut_inactifs_seance(): void
    {
        $ctx = $this->createContext();
        [$rt1] = $ctx['rts1'];
        [$rt2] = $ctx['rts2'];

        $this->actingAs($ctx['app1User'])
            ->postJson(route('realisationTaches.demanderAideRemediation', ['id' => $rt1->id]))
            ->assertOk();

        $suivi = DB::table('suivi_accompagnements')->where('realisation_tache_id', $rt1->id)->first();
        $this->assertNotNull($suivi);
        $this->assertSame(0, (int) $suivi->est_traite);

        // Passage à Validation partielle (VALIDE_INTERMEDIAIRE) par le formateur : clôture automatique du suivi
        $this->actingAs($ctx['formateurUser']);
        app(RealisationTacheService::class)->update($rt1->id, [
            'etat_realisation_tache_id' => $ctx['etats']['VALIDE_INTERMEDIAIRE']->id,
        ]);

        $suiviClosed = DB::table('suivi_accompagnements')->where('realisation_tache_id', $rt1->id)->first();
        $this->assertSame(1, (int) $suiviClosed->est_traite);
        $this->assertSame(1, (int) $suiviClosed->est_resolu);
        $this->assertNotNull($suiviClosed->traite_le);

        // W-06 n'affiche ni le suivi clôturé, ni une tâche IN_PROGRESS inactive depuis > 90 min sans BESOIN_AIDE
        Carbon::setTestNow(Carbon::now()->addMinutes(90));
        DB::table('realisation_taches')->where('id', $rt2->id)->update([
            'etat_realisation_tache_id' => $ctx['etats']['IN_PROGRESS']->id,
            'updated_at' => Carbon::now()->subMinutes(90),
        ]);

        $w06 = app(RemediationBlocageWidget::class);
        $resW06 = $w06->getData($ctx['formateurUser']);
        $this->assertSame(WidgetEtatEnum::DISPONIBLE, $resW06->etat);
        $this->assertSame(0, $resW06->payload['count']);
        $this->assertSame(1, $resW06->payload['treated_count']);
    }

    public function test_marquer_traite_depuis_besoin_aide_remet_en_cours_et_invalide_console_immediatement(): void
    {
        $ctx = $this->createContext();
        [$rt] = $ctx['rts1'];
        foreach (['edit-suiviAccompagnement', 'edit-realisationTache'] as $perm) {
            \Modules\PkgAutorisation\Models\Permission::firstOrCreate(
                ['name' => $perm, 'guard_name' => 'web'],
                ['reference' => $perm]
            );
        }
        $ctx['formateurUser']->givePermissionTo(['edit-suiviAccompagnement', 'edit-realisationTache']);

        $this->actingAs($ctx['app1User'])
            ->postJson(route('realisationTaches.demanderAideRemediation', ['id' => $rt->id]))
            ->assertOk()
            ->assertJsonPath('workflow_code', 'BESOIN_AIDE');

        // Simuler aussi un Live Coding collectif validé depuis > 2h sur cette TacheAffectation :
        // vérifier que `synchroniserRemediationPostLiveCoding()` ne ré-écrase PAS le retour à IN_PROGRESS !
        $ctx['ta1']->update(['date_fin_live_coding_collectif' => now()->subHours(2)]);

        // Charger le snapshot Console (alimente le cache CACHE_COURT 60s de BlocageStatsProvider)
        $before = $this->actingAs($ctx['formateurUser'])
            ->getJson(route('consolePilotage.data', ['groupe_id' => $ctx['groupe']->id]))
            ->assertOk();
        $this->assertCount(1, $before->json('aide.rows'));

        // Cliquer Traité alors que la tâche est encore en BESOIN_AIDE (et post-Live Coding expiré) :
        // 1) clôture le suivi, 2) remet automatiquement la tâche en IN_PROGRESS sans être annulé par le hook auto, 3) invalide immédiatement le cache Console
        $treatRes = $this->actingAs($ctx['formateurUser'])
            ->postJson(route('realisationTaches.marquerAccompagne', ['id' => $rt->id]));
        $this->assertSame(200, $treatRes->status(), $treatRes->getContent());
        $treatRes->assertJsonPath('est_traite', true)
            ->assertJsonPath('workflow_code', 'IN_PROGRESS');

        $rtFresh = $rt->fresh('etatRealisationTache.workflowTache');
        $this->assertSame('IN_PROGRESS', $rtFresh->etatRealisationTache->workflowTache->code);
        $suiviAfter = DB::table('suivi_accompagnements')->where('realisation_tache_id', $rt->id)->first();
        $this->assertSame(1, (int) $suiviAfter->est_traite);

        $after = $this->actingAs($ctx['formateurUser'])
            ->getJson(route('consolePilotage.data', ['groupe_id' => $ctx['groupe']->id]))
            ->assertOk();
        $this->assertCount(0, $after->json('aide.rows'));
        $this->assertNotSame((string) $before->json('version'), (string) $after->json('version'));
    }
}
