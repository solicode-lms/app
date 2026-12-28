<?php

namespace Tests\Feature\PkgWidgets\Mvp;

use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Modules\Core\Models\SysColor;
use Modules\PkgAbsences\Models\Presence;
use Modules\PkgAbsences\Services\PresenceService;
use Modules\PkgAbsences\Services\SeanceFormationService;
use Modules\PkgApprenants\Models\Apprenant;
use Modules\PkgApprenants\Models\Groupe;
use Modules\PkgAutorisation\Models\Permission;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgCreationProjet\Models\Projet;
use Modules\PkgCreationTache\Models\Tache;
use Modules\PkgFormation\Models\Filiere;
use Modules\PkgFormation\Models\Formateur;
use Modules\PkgFormation\Services\AnneeFormationService;
use Modules\PkgRealisationProjets\Models\AffectationProjet;
use Modules\PkgRealisationProjets\Models\RealisationProjet;
use Modules\PkgRealisationTache\Models\EtatRealisationTache;
use Modules\PkgRealisationTache\Models\RealisationTache;
use Modules\PkgRealisationTache\Models\TacheAffectation;
use Modules\PkgRealisationTache\Models\WorkflowTache;
use Modules\PkgWidgets\Enums\WidgetEtatEnum;
use Modules\PkgWidgets\Enums\WidgetTypeEnum;
use Modules\PkgWidgets\Models\Widget;
use Modules\PkgWidgets\Models\WidgetUtilisateur;
use Modules\PkgWidgets\Services\WidgetService;
use Modules\PkgWidgets\Services\WidgetUtilisateurService;
use Modules\PkgWidgets\Widgets\AbstractWidget;
use Modules\PkgWidgets\Widgets\Planning\AbsentsJourWidget;
use Modules\PkgWidgets\Widgets\Planning\SeancesNonFermeesWidget;
use Modules\PkgWidgets\Widgets\SuiviTaches\RemediationBlocageWidget;
use Modules\PkgWidgets\Widgets\SuiviTaches\TachesAEvaluerWidget;
use Modules\PkgWidgets\Widgets\WidgetDataResult;
use Tests\TestCase;

class WidgetReorderAndIndicatorFilterTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        if (!Schema::hasTable('widgets') || !Schema::hasTable('widget_utilisateurs')) {
            $this->markTestSkipped('Base de test non migrée pour PkgWidgets.');
        }
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function seedContext(): array
    {
        $uid = Str::upper(Str::random(6));
        $annee = app(AnneeFormationService::class)->getCurrentAnneeFormation();
        $filiere = Filiere::first() ?? Filiere::create(['code' => 'FIL-' . $uid, 'nom' => 'Filière ' . $uid, 'reference' => 'FIL-' . $uid]);
        $sysColor = SysColor::first() ?? SysColor::create(['name' => 'info', 'hex' => '#17a2b8', 'reference' => 'info-' . $uid]);

        $roleFormateur = Role::firstOrCreate(['name' => Role::FORMATEUR_ROLE, 'guard_name' => 'web'], ['reference' => Role::FORMATEUR_ROLE]);
        $roleApprenant = Role::firstOrCreate(['name' => Role::APPRENANT_ROLE, 'guard_name' => 'web'], ['reference' => Role::APPRENANT_ROLE]);

        foreach (['index-widgetUtilisateur', 'edit-widgetUtilisateur', 'update-widgetUtilisateur'] as $permName) {
            $perm = Permission::firstOrCreate(['name' => $permName, 'guard_name' => 'web'], ['reference' => $permName]);
            if (!$roleFormateur->hasPermissionTo($perm)) {
                $roleFormateur->givePermissionTo($perm);
            }
        }

        $userFormateur = User::create([
            'name' => 'Formateur ' . $uid,
            'email' => 'form.ind.' . strtolower($uid) . '@example.test',
            'password' => Hash::make('password'),
            'reference' => 'USR-FI-' . $uid,
            'must_change_password' => false,
        ]);
        $userFormateur->assignRole($roleFormateur);

        $formateur = Formateur::create([
            'matricule' => 'MAT-FI-' . $uid,
            'nom' => 'Formateur',
            'prenom' => $uid,
            'user_id' => $userFormateur->id,
            'reference' => 'REF-FI-' . $uid,
        ]);

        $groupe = Groupe::create([
            'code' => 'GRPI-' . $uid,
            'nom' => 'Groupe Ind ' . $uid,
            'filiere_id' => $filiere->id,
            'annee_formation_id' => $annee->id,
            'reference' => 'REF-GI-' . $uid,
        ]);
        $formateur->groupes()->attach($groupe->id);

        $apprenants = [];
        foreach ([1, 2] as $i) {
            $u = User::create([
                'name' => "AppI{$i} {$uid}",
                'email' => "appi{$i}." . strtolower($uid) . '@example.test',
                'password' => Hash::make('password'),
                'reference' => "USR-AI{$i}-" . $uid,
                'must_change_password' => false,
            ]);
            $u->assignRole($roleApprenant);
            $a = Apprenant::create([
                'nom' => 'Apprenant',
                'prenom' => "Ind{$i} " . $uid,
                'prenom_arab' => 'اسم',
                'nom_arab' => 'نسب',
                'tele_num' => '060000008' . $i,
                'matricule' => "MAT-AI{$i}-" . $uid,
                'sexe' => 'M',
                'actif' => true,
                'user_id' => $u->id,
                'reference' => "REF-AI{$i}-" . $uid,
            ]);
            $groupe->apprenants()->attach($a->id);
            $apprenants[$i] = ['user' => $u, 'model' => $a];
        }

        $etats = [];
        foreach (['IN_PROGRESS', 'TO_APPROVE', 'BESOIN_AIDE'] as $idx => $code) {
            $wf = WorkflowTache::firstOrCreate(['code' => $code], ['titre' => $code, 'ordre' => $idx + 1, 'reference' => $code]);
            $etats[$code] = EtatRealisationTache::firstOrCreate(
                ['workflow_tache_id' => $wf->id, 'formateur_id' => $formateur->id],
                ['nom' => $code, 'sys_color_id' => $sysColor->id, 'ordre' => $idx + 1, 'reference' => 'ERT-I-' . $code . '-' . $uid]
            );
        }

        Auth::login($userFormateur);
        $projet = Projet::create([
            'titre' => 'Projet Ind ' . $uid,
            'travail_a_faire' => 'Travail',
            'critere_de_travail' => 'Critères',
            'nombre_jour' => 5,
            'formateur_id' => $formateur->id,
            'groupe_id' => $groupe->id,
            'filiere_id' => $filiere->id,
            'reference' => 'PRJ-I-' . $uid,
        ]);
        $affectation = AffectationProjet::create([
            'projet_id' => $projet->id,
            'groupe_id' => $groupe->id,
            'annee_formation_id' => $annee->id,
            'date_debut' => Carbon::today()->toDateString(),
            'date_fin' => Carbon::today()->addDays(7)->toDateString(),
            'reference' => 'AFF-I-' . $uid,
        ]);
        $rp1 = RealisationProjet::create([
            'date_debut' => Carbon::today()->toDateString(),
            'affectation_projet_id' => $affectation->id,
            'apprenant_id' => $apprenants[1]['model']->id,
            'reference' => 'RP1-I-' . $uid,
        ]);
        $rp2 = RealisationProjet::create([
            'date_debut' => Carbon::today()->toDateString(),
            'affectation_projet_id' => $affectation->id,
            'apprenant_id' => $apprenants[2]['model']->id,
            'reference' => 'RP2-I-' . $uid,
        ]);
        Auth::logout();

        return compact('uid', 'userFormateur', 'formateur', 'groupe', 'apprenants', 'etats', 'projet', 'affectation', 'rp1', 'rp2');
    }

    public function test_reorder_changes_refresh_version_hash_within_same_second(): void
    {
        app(WidgetService::class)->syncFromRegistry();
        $ctx = $this->seedContext();
        Carbon::setTestNow(Carbon::parse('2026-12-20 10:00:00'));

        $wuService = app(WidgetUtilisateurService::class);
        $this->actingAs($ctx['userFormateur']);

        $initialRes = $this->getJson('/admin/PkgWidgets/widgetUtilisateurs')->assertOk();
        $items = $initialRes->json('data');
        $this->assertGreaterThanOrEqual(2, count($items));

        $w1 = (int) $items[0]['widget_id'];
        $w2 = (int) $items[1]['widget_id'];

        $wuService->reorderForUser($ctx['userFormateur'], [$w1, $w2]);
        $hashOrder12 = $wuService->getRefreshVersionHash([]);

        // Reorder inverse dans la MÊME seconde exacte (updated_at identique en MySQL)
        $wuService->reorderForUser($ctx['userFormateur'], [$w2, $w1]);
        $hashOrder21 = $wuService->getRefreshVersionHash([]);

        $this->assertNotSame($hashOrder12, $hashOrder21);

        // L'endpoint JSON avec l'ancienne version ne court-circuite pas et renvoie le nouvel ordre
        $afterReorder = $this->getJson('/admin/PkgWidgets/widgetUtilisateurs?_known_version=' . urlencode($hashOrder12))
            ->assertOk();
        $this->assertNull($afterReorder->json('unchanged'));
        $this->assertSame([$w2, $w1], collect($afterReorder->json('data'))->pluck('widget_id')->take(2)->all());
    }

    public function test_taches_a_evaluer_emits_clickable_indicator_filters_and_row_filters(): void
    {
        $ctx = $this->seedContext();
        Carbon::setTestNow(Carbon::parse('2026-12-20 12:00:00'));

        $t1 = Tache::create(['titre' => 'Tuto LC', 'projet_id' => $ctx['projet']->id, 'ordre' => 1, 'reference' => 'TI1-' . $ctx['uid']]);
        $t2 = Tache::create(['titre' => 'Tâche Normale 60h', 'projet_id' => $ctx['projet']->id, 'ordre' => 2, 'reference' => 'TI2-' . $ctx['uid']]);
        $t3 = Tache::create(['titre' => 'Tâche Normale Récente', 'projet_id' => $ctx['projet']->id, 'ordre' => 3, 'reference' => 'TI3-' . $ctx['uid']]);
        $ta1 = TacheAffectation::create(['tache_id' => $t1->id, 'affectation_projet_id' => $ctx['affectation']->id, 'reference' => 'TAI1-' . $ctx['uid']]);
        $ta2 = TacheAffectation::create(['tache_id' => $t2->id, 'affectation_projet_id' => $ctx['affectation']->id, 'reference' => 'TAI2-' . $ctx['uid']]);
        $ta3 = TacheAffectation::create(['tache_id' => $t3->id, 'affectation_projet_id' => $ctx['affectation']->id, 'reference' => 'TAI3-' . $ctx['uid']]);

        $rtP1 = RealisationTache::create([
            'tache_id' => $t1->id, 'tache_affectation_id' => $ta1->id, 'realisation_projet_id' => $ctx['rp1']->id,
            'etat_realisation_tache_id' => $ctx['etats']['TO_APPROVE']->id, 'is_live_coding' => true, 'reference' => 'RTI1-' . $ctx['uid'],
        ]);
        $rtP2Old = RealisationTache::create([
            'tache_id' => $t2->id, 'tache_affectation_id' => $ta2->id, 'realisation_projet_id' => $ctx['rp1']->id,
            'etat_realisation_tache_id' => $ctx['etats']['TO_APPROVE']->id, 'is_live_coding' => false, 'reference' => 'RTI2-' . $ctx['uid'],
        ]);
        $rtP2New = RealisationTache::create([
            'tache_id' => $t3->id, 'tache_affectation_id' => $ta3->id, 'realisation_projet_id' => $ctx['rp2']->id,
            'etat_realisation_tache_id' => $ctx['etats']['TO_APPROVE']->id, 'is_live_coding' => false, 'reference' => 'RTI3-' . $ctx['uid'],
        ]);
        DB::table('realisation_taches')->where('id', $rtP1->id)->update(['updated_at' => Carbon::now()->subHours(2)]);
        DB::table('realisation_taches')->where('id', $rtP2Old->id)->update(['updated_at' => Carbon::now()->subHours(60)]);
        DB::table('realisation_taches')->where('id', $rtP2New->id)->update(['updated_at' => Carbon::now()->subHours(3)]);

        $w04 = app(TachesAEvaluerWidget::class);
        $res = $w04->getData($ctx['userFormateur']);
        $this->assertSame(WidgetEtatEnum::DISPONIBLE, $res->etat);

        $keys = array_column($res->payload['indicators'], 'filter_key');
        $this->assertSame(['all', 'p1', 'p2', 'over_48h'], $keys);
        $this->assertSame([['p1'], ['p2', 'over_48h'], ['p2']], $res->payload['row_filters']);

        $widgetModel = Widget::firstOrCreate(
            ['reference' => 'TachesAEvaluerWidget'],
            ['name' => $w04->defaultName(), 'label' => $w04->defaultLabel(), 'type' => 'table', 'section' => 'suivi_taches', 'is_active' => true]
        );
        $html = $w04->render($widgetModel, null, $ctx['userFormateur'])['html'];

        $this->assertStringContainsString('data-widget-indicator-filter="all"', $html);
        $this->assertStringContainsString('data-widget-indicator-filter="p1"', $html);
        $this->assertStringContainsString('data-widget-indicator-filter="p2"', $html);
        $this->assertStringContainsString('data-widget-indicator-filter="over_48h"', $html);
        $this->assertStringContainsString('data-indicator-keys="p1"', $html);
        $this->assertStringContainsString('data-indicator-keys="p2,over_48h"', $html);
        $this->assertStringContainsString('toggleIndicatorFilter(', $html);
        $this->assertStringContainsString('matchesRow($el)', $html);
        $this->assertStringContainsString('Afficher tout', $html);
    }

    public function test_absents_seances_remediation_and_server_cap_row_filters(): void
    {
        $ctx = $this->seedContext();
        Carbon::setTestNow(Carbon::parse('2026-12-20 10:30:00'));

        $seanceService = app(SeanceFormationService::class);
        $presenceService = app(PresenceService::class);

        $s1 = $seanceService->create([
            'formateur_id' => $ctx['formateur']->id, 'groupe_id' => $ctx['groupe']->id,
            'code_seance' => 'S1', 'date_seance' => '2026-12-20',
        ]);
        $p1 = Presence::where('seance_formation_id', $s1->id)->where('apprenant_id', $ctx['apprenants'][1]['model']->id)->firstOrFail();
        $presenceService->validerPresence($p1->id, false, $ctx['formateur']->id);
        $seanceService->cloturerSeance($s1->id);

        $s2 = $seanceService->create([
            'formateur_id' => $ctx['formateur']->id, 'groupe_id' => $ctx['groupe']->id,
            'code_seance' => 'S2', 'date_seance' => '2026-12-20',
        ]);
        $p2 = Presence::where('seance_formation_id', $s2->id)->where('apprenant_id', $ctx['apprenants'][2]['model']->id)->firstOrFail();
        $presenceService->confirmerPresenceApprenant($p2->id, $ctx['apprenants'][2]['model']->id);

        // Séance d'avant-hier non clôturée (> 24h)
        $seanceService->create([
            'formateur_id' => $ctx['formateur']->id, 'groupe_id' => $ctx['groupe']->id,
            'code_seance' => 'S1', 'date_seance' => '2026-12-18',
        ]);

        // W-01 AbsentsJourWidget
        $resW01 = app(AbsentsJourWidget::class)->getData($ctx['userFormateur']);
        $this->assertSame(['all', 'ouvertes', 'absents'], array_column($resW01->payload['indicators'], 'filter_key'));
        $this->assertSame([['ouvertes'], ['absents']], $resW01->payload['row_filters']);

        // W-02 SeancesNonFermeesWidget
        $resW02 = app(SeancesNonFermeesWidget::class)->getData($ctx['userFormateur']);
        $this->assertSame(['all', 'over_24h', 'a_verifier'], array_column($resW02->payload['indicators'], 'filter_key'));
        $this->assertCount(2, $resW02->payload['row_filters']);
        $this->assertContains('over_24h', $resW02->payload['row_filters'][0]);
        $this->assertContains('a_verifier', $resW02->payload['row_filters'][1]);

        // W-06 RemediationBlocageWidget (Formateur tab_key + Apprenant filter_key)
        $tache = Tache::create(['titre' => 'Tâche Bloc', 'projet_id' => $ctx['projet']->id, 'ordre' => 1, 'reference' => 'TBLK-' . $ctx['uid']]);
        $ta = TacheAffectation::create(['tache_id' => $tache->id, 'affectation_projet_id' => $ctx['affectation']->id, 'reference' => 'TABLK-' . $ctx['uid']]);
        RealisationTache::create([
            'tache_id' => $tache->id, 'tache_affectation_id' => $ta->id, 'realisation_projet_id' => $ctx['rp1']->id,
            'etat_realisation_tache_id' => $ctx['etats']['BESOIN_AIDE']->id, 'reference' => 'RTBLK-' . $ctx['uid'],
        ]);

        $w06 = app(RemediationBlocageWidget::class);
        $resW06Form = $w06->getData($ctx['userFormateur']);
        $this->assertTrue($resW06Form->payload['w06_formateur_mode']);
        $this->assertArrayNotHasKey('treated_rows', $resW06Form->payload);
        $this->assertSame(['À accompagner'], array_column($resW06Form->payload['indicators'], 'label'));
        $w06Model = Widget::firstOrCreate(
            ['reference' => 'RemediationBlocageWidget'],
            ['name' => $w06->defaultName(), 'label' => $w06->defaultLabel(), 'type' => 'table', 'section' => 'suivi_taches', 'is_active' => true]
        );
        $w06Html = $w06->render($w06Model, null, $ctx['userFormateur'])['html'];
        $this->assertStringNotContainsString('data-widget-indicator-tab="treated"', $w06Html);
        $this->assertStringContainsString('À accompagner', $w06Html);

        $resW06App = $w06->getData($ctx['apprenants'][1]['user']);
        $this->assertSame(['all', 'besoin_aide', 'suivi_ouvert'], array_column($resW06App->payload['indicators'], 'filter_key'));
        $this->assertSame([['besoin_aide']], $resW06App->payload['row_filters']);

        // AbstractWidget cap à 50 éléments découpe aussi row_filters
        $rows = [];
        $rowFilters = [];
        for ($i = 1; $i <= 55; $i++) {
            $rows[] = ["Ligne {$i}"];
            $rowFilters[] = [$i % 2 === 0 ? 'even' : 'odd'];
        }
        $fake = new class($rows, $rowFilters) extends AbstractWidget {
            public function __construct(private array $r, private array $rf) {}
            public function defaultName(): string { return 'Fake Cap'; }
            public function defaultType(): WidgetTypeEnum { return WidgetTypeEnum::TABLE; }
            public function getData(User $user, ?WidgetUtilisateur $preference = null): WidgetDataResult
            {
                return WidgetDataResult::disponible([
                    'count' => count($this->r),
                    'columns' => ['Col'],
                    'rows' => $this->r,
                    'row_filters' => $this->rf,
                    'indicators' => [
                        ['label' => 'Total', 'value' => count($this->r), 'filter_key' => 'all'],
                        ['label' => 'Pairs', 'value' => 27, 'filter_key' => 'even'],
                    ],
                ]);
            }
        };
        $fakeHtml = $fake->render(new Widget(['reference' => 'FakeCap', 'name' => 'Fake Cap', 'type' => 'table']), null, $ctx['userFormateur'])['html'];
        $this->assertSame(50, substr_count($fakeHtml, 'data-indicator-keys="'));
    }

    public function test_dashboard_ui_scale_saves_renders_and_css_scales_widget_typography(): void
    {
        app(WidgetService::class)->syncFromRegistry();
        $ctx = $this->seedContext();
        $this->actingAs($ctx['userFormateur']);

        $this->postJson(route('widgetUtilisateurs.saveDashboardSettings'), ['ui_scale' => 1.2])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('ui_scale', 1.2);

        $html = $this->get('/admin/PkgWidgets/widgetUtilisateurs')
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('--aui-widget-scale', $html);
        $this->assertStringContainsString('uiScale: 1.2', $html);

        $componentsCss = file_get_contents(base_path('resources/css/design-system/components.css'));
        $this->assertNotFalse($componentsCss);
        $this->assertStringContainsString('.aui-widget-scaled .text-xs', $componentsCss);
        $this->assertStringContainsString('.aui-widget-scaled .aui-badge', $componentsCss);
        $this->assertStringContainsString('.aui-widget-scaled .aui-btn-xs', $componentsCss);
    }
}
