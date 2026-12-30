<?php

namespace Tests\Feature\PkgWidgets;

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
use Modules\PkgRealisationTache\Models\HistoriqueRealisationTache;
use Modules\PkgRealisationTache\Models\RealisationTache;
use Modules\PkgRealisationTache\Models\TacheAffectation;
use Modules\PkgRealisationTache\Models\WorkflowTache;
use Modules\PkgWidgets\Enums\WidgetEtatEnum;
use Modules\PkgWidgets\Models\Widget;
use Modules\PkgWidgets\Services\WidgetService;
use Modules\PkgWidgets\Widgets\Planning\AbsentsJourWidget;
use Modules\PkgWidgets\Widgets\SuiviTaches\ActiviteGroupeSeanceWidget;
use Modules\PkgWidgets\Widgets\SuiviTaches\LiveCodingTutorielWidget;
use Modules\PkgWidgets\Widgets\SuiviTaches\RemediationBlocageWidget;
use Modules\PkgWidgets\Widgets\Planning\SeancesNonFermeesWidget;
use Modules\PkgWidgets\Widgets\SuiviTaches\TachesAEvaluerWidget;
use Modules\PkgWidgets\Widgets\WidgetDataResult;
use Modules\PkgWidgets\Widgets\WidgetRegistry;
use Tests\TestCase;

class WidgetIteration1Test extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        $this->afterApplicationCreated(function () {
            if (!Schema::hasTable('widgets') || !Schema::hasColumn('widgets', 'definition_metier')) {
                config(['database.connections.mysql.database' => env('TEST_MIGRATED_DB', 'solicode_2026')]);
                DB::purge('mysql');
            }
        });

        parent::setUp();

        if (!Schema::hasTable('widgets') || !Schema::hasTable('workflow_taches')) {
            $this->markTestSkipped('Base de test non migrée pour PkgWidgets Itération 1.');
        }

        if (!Schema::hasColumn('widgets', 'definition_metier')) {
            $this->markTestSkipped('Colonnes Data Literacy absentes de widgets.');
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

        $roles = [];
        foreach ([Role::FORMATEUR_ROLE, Role::APPRENANT_ROLE, Role::SURVEILLANT_GENERAL_ROLE, Role::RESPONSABLE_FORMATION_ROLE] as $roleName) {
            $roles[$roleName] = Role::firstOrCreate(
                ['name' => $roleName, 'guard_name' => 'web'],
                ['reference' => $roleName]
            );
        }

        $userSurveillant = User::create([
            'name' => 'SG ' . $uid,
            'email' => 'sg.' . strtolower($uid) . '@example.test',
            'password' => Hash::make('password'),
            'reference' => 'USR-SG-' . $uid,
            'must_change_password' => false,
        ]);
        $userSurveillant->assignRole($roles[Role::SURVEILLANT_GENERAL_ROLE]);

        $userFormateur1 = User::create([
            'name' => 'Formateur1 ' . $uid,
            'email' => 'f1.' . strtolower($uid) . '@example.test',
            'password' => Hash::make('password'),
            'reference' => 'USR-F1-' . $uid,
            'must_change_password' => false,
        ]);
        $userFormateur1->assignRole($roles[Role::FORMATEUR_ROLE]);
        $formateur1 = Formateur::create([
            'matricule' => 'MAT-F1-' . $uid,
            'nom' => 'Formateur',
            'prenom' => 'Un ' . $uid,
            'user_id' => $userFormateur1->id,
            'reference' => 'REF-F1-' . $uid,
        ]);

        $userFormateur2 = User::create([
            'name' => 'Formateur2 ' . $uid,
            'email' => 'f2.' . strtolower($uid) . '@example.test',
            'password' => Hash::make('password'),
            'reference' => 'USR-F2-' . $uid,
            'must_change_password' => false,
        ]);
        $userFormateur2->assignRole($roles[Role::FORMATEUR_ROLE]);
        $formateur2 = Formateur::create([
            'matricule' => 'MAT-F2-' . $uid,
            'nom' => 'Formateur',
            'prenom' => 'Deux ' . $uid,
            'user_id' => $userFormateur2->id,
            'reference' => 'REF-F2-' . $uid,
        ]);

        $groupe1 = Groupe::create([
            'code' => 'GRP1-' . $uid,
            'nom' => 'Groupe Alpha ' . $uid,
            'annee_formation_id' => $annee->id,
            'reference' => 'REF-G1-' . $uid,
        ]);
        $groupe2 = Groupe::create([
            'code' => 'GRP2-' . $uid,
            'nom' => 'Groupe Beta ' . $uid,
            'annee_formation_id' => $annee->id,
            'reference' => 'REF-G2-' . $uid,
        ]);
        $formateur1->groupes()->attach($groupe1->id);
        $formateur2->groupes()->attach($groupe2->id);

        $apprenants = [];
        foreach ([1, 2, 3] as $i) {
            $u = User::create([
                'name' => "App{$i} {$uid}",
                'email' => "app{$i}." . strtolower($uid) . '@example.test',
                'password' => Hash::make('password'),
                'reference' => "USR-A{$i}-" . $uid,
                'must_change_password' => false,
            ]);
            $u->assignRole($roles[Role::APPRENANT_ROLE]);

            $a = Apprenant::create([
                'nom' => 'Apprenant',
                'prenom' => "N{$i} " . $uid,
                'prenom_arab' => 'اسم',
                'nom_arab' => 'نسب',
                'tele_num' => '060000001' . $i,
                'matricule' => "MAT-A{$i}-" . $uid,
                'sexe' => 'M',
                'actif' => true,
                'user_id' => $u->id,
                'reference' => "REF-A{$i}-" . $uid,
            ]);

            $apprenants[$i] = ['user' => $u, 'model' => $a];
        }

        $groupe1->apprenants()->attach([$apprenants[1]['model']->id, $apprenants[2]['model']->id]);
        $groupe2->apprenants()->attach([$apprenants[3]['model']->id]);

        $workflowCodes = [
            'TODO', 'IN_PROGRESS', 'PAUSED', 'REVISION_NECESSAIRE',
            'READY_FOR_LIVE_CODING', 'IN_LIVE_CODING', 'TO_APPROVE',
            'EN_EVALUATION', 'VALIDE_INTERMEDIAIRE', 'APPROVED',
            'NOT_VALIDATED', 'BESOIN_AIDE', 'ABSENT',
        ];
        $etats = [];
        foreach ($workflowCodes as $idx => $code) {
            $wf = WorkflowTache::firstOrCreate(
                ['code' => $code],
                ['titre' => $code, 'ordre' => $idx + 1, 'reference' => $code]
            );
            $etats[$code] = EtatRealisationTache::firstOrCreate(
                ['workflow_tache_id' => $wf->id, 'formateur_id' => $formateur1->id],
                [
                    'nom' => $code,
                    'sys_color_id' => $sysColor->id,
                    'is_editable_by_formateur' => true,
                    'is_editable_only_by_formateur' => in_array($code, ['APPROVED', 'VALIDE_INTERMEDIAIRE', 'EN_EVALUATION', 'ABSENT'], true),
                    'ordre' => $idx + 1,
                    'reference' => 'ERT-' . $code . '-' . $formateur1->id . '-' . $uid,
                ]
            );
        }

        Auth::login($userFormateur1);

        $projet = Projet::create([
            'titre' => 'Projet Pilotage ' . $uid,
            'travail_a_faire' => 'Travail test',
            'critere_de_travail' => 'Critères test',
            'nombre_jour' => 5,
            'formateur_id' => $formateur1->id,
            'groupe_id' => $groupe1->id,
            'filiere_id' => $filiere->id,
            'reference' => 'PRJ-' . $uid,
        ]);

        $affectation = AffectationProjet::create([
            'projet_id' => $projet->id,
            'groupe_id' => $groupe1->id,
            'annee_formation_id' => $annee->id,
            'date_debut' => Carbon::today()->toDateString(),
            'date_fin' => Carbon::today()->addDays(7)->toDateString(),
            'seuil_live_coding' => 50,
            'seuil_blocage_minutes' => 30,
            'reference' => 'AFF-' . $uid,
        ]);

        $rp1 = RealisationProjet::create([
            'date_debut' => Carbon::today()->toDateString(),
            'affectation_projet_id' => $affectation->id,
            'apprenant_id' => $apprenants[1]['model']->id,
            'reference' => 'RP1-' . $uid,
        ]);
        $rp2 = RealisationProjet::create([
            'date_debut' => Carbon::today()->toDateString(),
            'affectation_projet_id' => $affectation->id,
            'apprenant_id' => $apprenants[2]['model']->id,
            'reference' => 'RP2-' . $uid,
        ]);

        Auth::logout();

        return compact(
            'uid', 'annee', 'sysColor', 'userSurveillant',
            'userFormateur1', 'formateur1', 'userFormateur2', 'formateur2',
            'groupe1', 'groupe2', 'apprenants', 'etats',
            'projet', 'affectation', 'rp1', 'rp2'
        );
    }

    public function test_widget_data_result_states_and_sync_from_registry(): void
    {
        $r1 = WidgetDataResult::disponible(['count' => 1]);
        $r2 = WidgetDataResult::aucunEnregistrement('Vide');
        $r3 = WidgetDataResult::donneeIncomplete('Partiel', ['rows' => [['a']]]);
        $r4 = WidgetDataResult::nonCalculable('Manquant');
        $r5 = WidgetDataResult::sourceEnErreur('Crash');
        $r6 = WidgetDataResult::donneeAncienne(['count' => 2], 'Cache');
        $r7 = WidgetDataResult::accesInterdit();

        $this->assertTrue($r1->canRenderData());
        $this->assertFalse($r2->canRenderData());
        $this->assertTrue($r3->canRenderData());
        $this->assertFalse($r4->canRenderData());
        $this->assertFalse($r5->canRenderData());
        $this->assertTrue($r6->canRenderData());
        $this->assertFalse($r7->canRenderData());
        $this->assertTrue($r6->isCacheAncien);

        $sync = app(WidgetService::class)->syncFromRegistry();
        $this->assertArrayHasKey('created', $sync);

        foreach ([
            'AbsentsJourWidget',
            'SeancesNonFermeesWidget',
            'ProjetsActifsFormateurWidget',
            'EncadrementTacheKpiWidget',
            'EncadrementTacheEnCoursWidget',
            'TachesAEvaluerWidget',
            'RemediationBlocageWidget',
        ] as $key) {
            $this->assertNotNull(WidgetRegistry::find($key), "Widget manquant dans WidgetRegistry: {$key}");
            $model = Widget::where('reference', $key)->first();
            $this->assertNotNull($model, "Widget absent en BDD: {$key}");
            $this->assertNotEmpty($model->definition_metier);
            $this->assertNotEmpty($model->formule_label);
        }
    }

    public function test_w01_absents_jour_and_w02_seances_non_fermees_with_surveillant_general(): void
    {
        $ctx = $this->seedContext();
        Carbon::setTestNow(Carbon::parse('2026-12-07 10:30:00'));

        $w01 = app(AbsentsJourWidget::class);
        $w02 = app(SeancesNonFermeesWidget::class);

        $this->assertSame(WidgetEtatEnum::AUCUN_ENREGISTREMENT, $w01->getData($ctx['apprenants'][1]['user'])->etat);
        $this->assertSame(WidgetEtatEnum::ACCES_INTERDIT, $w02->getData($ctx['apprenants'][1]['user'])->etat);

        $seanceService = app(SeanceFormationService::class);
        $seanceAujourdHuiF1 = $seanceService->create([
            'formateur_id' => $ctx['formateur1']->id,
            'groupe_id' => $ctx['groupe1']->id,
            'code_seance' => 'S1',
            'date_seance' => '2026-12-07',
        ]);
        $seanceAujourdHuiF2 = $seanceService->create([
            'formateur_id' => $ctx['formateur2']->id,
            'groupe_id' => $ctx['groupe2']->id,
            'code_seance' => 'S1',
            'date_seance' => '2026-12-07',
        ]);

        // Une séance ouverte sans absent validé -> DONNEE_INCOMPLETE
        $resInit = $w01->getData($ctx['userFormateur1']);
        $this->assertSame(WidgetEtatEnum::DONNEE_INCOMPLETE, $resInit->etat);

        // Marquer apprenant 1 absent et clôturer F1 uniquement
        $p1 = Presence::where('seance_formation_id', $seanceAujourdHuiF1->id)
            ->where('apprenant_id', $ctx['apprenants'][1]['model']->id)
            ->firstOrFail();
        $p2 = Presence::where('seance_formation_id', $seanceAujourdHuiF1->id)
            ->where('apprenant_id', $ctx['apprenants'][2]['model']->id)
            ->firstOrFail();
        $p2->update(['est_present' => true]);
        $p1->update(['est_present' => false]);

        // Surveillant général peut clôturer via route HTTP
        $this->actingAs($ctx['userSurveillant'])
            ->postJson(route('seanceFormations.cloturer', ['id' => $seanceAujourdHuiF1->id]))
            ->assertOk()
            ->assertJsonPath('success', true);
        $this->assertTrue((bool) $seanceAujourdHuiF1->fresh()->est_cloturee);

        // Formateur 1 ne voit QUE ses séances (toutes clôturées) -> DISPONIBLE
        $resF1 = $w01->getData($ctx['userFormateur1']);
        $this->assertSame(WidgetEtatEnum::DISPONIBLE, $resF1->etat);
        $this->assertSame(1, $resF1->payload['count']);

        // Surveillant général voit F1 (clôturée, 1 absent) + F2 (ouverte) -> DONNEE_INCOMPLETE avec données partielles
        $resSg = $w01->getData($ctx['userSurveillant']);
        $this->assertSame(WidgetEtatEnum::DONNEE_INCOMPLETE, $resSg->etat);
        $this->assertTrue($resSg->canRenderData());

        // HTML Data Literacy (bouton ? et box définition)
        $widgetModel = Widget::where('reference', 'AbsentsJourWidget')->first() ?? new Widget([
            'reference' => 'AbsentsJourWidget',
            'name' => $w01->defaultName(),
            'label' => $w01->defaultLabel(),
            'type' => 'table',
        ]);
        $rendered = $w01->render($widgetModel, null, $ctx['userFormateur1']);
        $this->assertStringContainsString('data-widget-literacy-btn="1"', $rendered['html']);
        $this->assertStringContainsString('data-widget-literacy-box="1"', $rendered['html']);

        // W-02 : une séance d'hier non clôturée -> retard > 24h en table-danger
        $seanceService->create([
            'formateur_id' => $ctx['formateur1']->id,
            'groupe_id' => $ctx['groupe1']->id,
            'code_seance' => 'S1',
            'date_seance' => '2026-12-05',
        ]);
        $resW02 = $w02->getData($ctx['userFormateur1']);
        $this->assertSame(WidgetEtatEnum::DISPONIBLE, $resW02->etat);
        $this->assertContains('aui-table-row-danger', $resW02->payload['row_classes']);
    }

    public function test_w03_taches_actives_and_reprise_depuis_absent(): void
    {
        $ctx = $this->seedContext();
        Carbon::setTestNow(Carbon::parse('2026-12-07 10:30:00'));

        $tache = Tache::create([
            'titre' => 'Maquetter Dashboard',
            'projet_id' => $ctx['projet']->id,
            'ordre' => 1,
            'reference' => 'TCH-W03-' . $ctx['uid'],
        ]);
        $ta1 = TacheAffectation::create([
            'tache_id' => $tache->id,
            'affectation_projet_id' => $ctx['affectation']->id,
            'reference' => 'TA1-W03-' . $ctx['uid'],
        ]);
        $tache2 = Tache::create([
            'titre' => 'Coder Contrôleur',
            'projet_id' => $ctx['projet']->id,
            'ordre' => 2,
            'reference' => 'TCH2-W03-' . $ctx['uid'],
        ]);
        $ta2 = TacheAffectation::create([
            'tache_id' => $tache2->id,
            'affectation_projet_id' => $ctx['affectation']->id,
            'reference' => 'TA2-W03-' . $ctx['uid'],
        ]);

        // Apprenant 1 = ABSENT (0 IN_PROGRESS) : dernière action apprenant il y a 45 min (>= 30 min), modif formateur il y a 1 min (ignorée)
        $rtAbs = RealisationTache::create([
            'tache_id' => $tache->id,
            'tache_affectation_id' => $ta1->id,
            'realisation_projet_id' => $ctx['rp1']->id,
            'etat_realisation_tache_id' => $ctx['etats']['ABSENT']->id,
            'reference' => 'RT-A1-' . $ctx['uid'],
        ]);
        HistoriqueRealisationTache::create([
            'realisation_tache_id' => $rtAbs->id,
            'dateModification' => Carbon::now()->subMinutes(45),
            'changement' => 'Modification par apprenant',
            'user_id' => $ctx['apprenants'][1]['user']->id,
            'isFeedback' => false,
            'reference' => 'HIST-A1-APP-' . $ctx['uid'],
        ]);
        HistoriqueRealisationTache::create([
            'realisation_tache_id' => $rtAbs->id,
            'dateModification' => Carbon::now()->subMinutes(1),
            'changement' => 'Modification récente par formateur (doit être ignorée)',
            'user_id' => $ctx['userFormateur1']->id,
            'isFeedback' => false,
            'reference' => 'HIST-A1-FORM-' . $ctx['uid'],
        ]);

        // Apprenant 2 = 2 IN_PROGRESS (doublon)
        RealisationTache::create([
            'tache_id' => $tache->id,
            'tache_affectation_id' => $ta1->id,
            'realisation_projet_id' => $ctx['rp2']->id,
            'etat_realisation_tache_id' => $ctx['etats']['IN_PROGRESS']->id,
            'reference' => 'RT-A2-1-' . $ctx['uid'],
        ]);
        RealisationTache::create([
            'tache_id' => $tache2->id,
            'tache_affectation_id' => $ta2->id,
            'realisation_projet_id' => $ctx['rp2']->id,
            'etat_realisation_tache_id' => $ctx['etats']['IN_PROGRESS']->id,
            'reference' => 'RT-A2-2-' . $ctx['uid'],
        ]);

        // Apprenant 3 = TODO (0 IN_PROGRESS) : dernière action apprenant il y a 5 min (<= 10 min)
        $rp3 = RealisationProjet::create([
            'date_debut' => '2026-12-01',
            'affectation_projet_id' => $ctx['affectation']->id,
            'apprenant_id' => $ctx['apprenants'][3]['model']->id,
            'reference' => 'RP3-W03-' . $ctx['uid'],
        ]);
        $rtTodo = RealisationTache::create([
            'tache_id' => $tache->id,
            'tache_affectation_id' => $ta1->id,
            'realisation_projet_id' => $rp3->id,
            'etat_realisation_tache_id' => $ctx['etats']['TODO']->id,
            'reference' => 'RT-A3-' . $ctx['uid'],
        ]);
        HistoriqueRealisationTache::create([
            'realisation_tache_id' => $rtTodo->id,
            'dateModification' => Carbon::now()->subMinutes(5),
            'changement' => 'Modification récente par apprenant',
            'user_id' => $ctx['apprenants'][3]['user']->id,
            'isFeedback' => false,
            'reference' => 'HIST-A3-APP-' . $ctx['uid'],
        ]);

        // Apprenant 4 = OK (1 tâche IN_PROGRESS)
        $u4 = User::create([
            'name' => 'App4 ' . $ctx['uid'],
            'email' => 'app4.' . strtolower($ctx['uid']) . '@example.test',
            'password' => Hash::make('password'),
            'reference' => 'USR-A4-' . $ctx['uid'],
            'must_change_password' => false,
        ]);
        $a4 = Apprenant::create([
            'nom' => 'Apprenant',
            'prenom' => 'N4 ' . $ctx['uid'],
            'prenom_arab' => 'اسم',
            'nom_arab' => 'نسب',
            'tele_num' => '0600000014',
            'matricule' => 'MAT-A4-' . $ctx['uid'],
            'sexe' => 'M',
            'actif' => true,
            'user_id' => $u4->id,
            'reference' => 'REF-A4-' . $ctx['uid'],
        ]);
        $ctx['groupe1']->apprenants()->attach($a4->id);
        $rp4 = RealisationProjet::create([
            'date_debut' => '2026-12-01',
            'affectation_projet_id' => $ctx['affectation']->id,
            'apprenant_id' => $a4->id,
            'reference' => 'RP4-W03-' . $ctx['uid'],
        ]);
        RealisationTache::create([
            'tache_id' => $tache2->id,
            'tache_affectation_id' => $ta2->id,
            'realisation_projet_id' => $rp4->id,
            'etat_realisation_tache_id' => $ctx['etats']['IN_PROGRESS']->id,
            'reference' => 'RT-A4-' . $ctx['uid'],
        ]);

        // Apprenant 5 = ZERO + ABSENT depuis gestion d'absence (PkgAbsences) aujourd'hui
        $u5 = User::create([
            'name' => 'App5 ' . $ctx['uid'],
            'email' => 'app5.' . strtolower($ctx['uid']) . '@example.test',
            'password' => Hash::make('password'),
            'reference' => 'USR-A5-' . $ctx['uid'],
            'must_change_password' => false,
        ]);
        $a5 = Apprenant::create([
            'nom' => 'Apprenant',
            'prenom' => 'N5 ' . $ctx['uid'],
            'prenom_arab' => 'اسم',
            'nom_arab' => 'نسب',
            'tele_num' => '0600000015',
            'matricule' => 'MAT-A5-' . $ctx['uid'],
            'sexe' => 'M',
            'actif' => true,
            'user_id' => $u5->id,
            'reference' => 'REF-A5-' . $ctx['uid'],
        ]);
        $ctx['groupe1']->apprenants()->attach($a5->id);
        $rp5 = RealisationProjet::create([
            'date_debut' => '2026-12-01',
            'affectation_projet_id' => $ctx['affectation']->id,
            'apprenant_id' => $a5->id,
            'reference' => 'RP5-W03-' . $ctx['uid'],
        ]);
        RealisationTache::create([
            'tache_id' => $tache->id,
            'tache_affectation_id' => $ta1->id,
            'realisation_projet_id' => $rp5->id,
            'etat_realisation_tache_id' => $ctx['etats']['TODO']->id,
            'reference' => 'RT-A5-' . $ctx['uid'],
        ]);

        $seanceJour = app(SeanceFormationService::class)->create([
            'formateur_id' => $ctx['formateur1']->id,
            'groupe_id' => $ctx['groupe1']->id,
            'code_seance' => 'S1',
            'date_seance' => '2026-12-07',
        ]);
        $presenceA5 = Presence::where('seance_formation_id', $seanceJour->id)
            ->where('apprenant_id', $a5->id)
            ->firstOrFail();
        app(PresenceService::class)->validerPresence($presenceA5->id, false, $ctx['formateur1']->id);

        $w03 = app(ActiviteGroupeSeanceWidget::class);

        // Titre refondu, route globale filtrée sur IN_PROGRESS, rôles stricts Admin/Formateur/Admin-Formateur/root
        $this->assertSame('Activité du groupe en séance', $w03->defaultName());
        $this->assertStringContainsString('WorkflowTache.Code=IN_PROGRESS', (string) $w03->defaultCrudRoute());
        $this->assertSame([Role::RESPONSABLE_FORMATION_ROLE, Role::FORMATEUR_ROLE, Role::ADMIN_FORMATEUR_ROLE, 'root'], $w03->defaultRoles());
        $this->assertSame(WidgetEtatEnum::ACCES_INTERDIT, $w03->getData($ctx['apprenants'][1]['user'])->etat);
        $this->assertSame(WidgetEtatEnum::ACCES_INTERDIT, $w03->getData($ctx['userSurveillant'])->etat);

        // Vue Formateur : groupes exclusifs (Grands problèmes, Sans tâche >= 30 min, En cours par niveau, Transition < 30 min, Absents)
        $res = $w03->getData($ctx['userFormateur1']);
        $this->assertSame(WidgetEtatEnum::DISPONIBLE, $res->etat);
        $this->assertSame(5, $res->payload['count']);
        $this->assertSame(4, $res->payload['presents_count']);
        $this->assertSame(25, $res->payload['conformite_pct']);
        $this->assertFalse($res->payload['is_admin_summary_mode']);

        $groups = $res->payload['groups'];

        // Grands problèmes : Apprenant 2 (2 tâches IN_PROGRESS)
        $this->assertCount(1, $groups['grands_problemes']);
        $gpItem = $groups['grands_problemes'][0];
        $this->assertSame($ctx['apprenants'][2]['model']->id, $gpItem['apprenant_id']);
        $this->assertSame(2, $gpItem['in_progress_count']);
        $this->assertStringContainsString('Apprenant_id=' . $ctx['apprenants'][2]['model']->id, $gpItem['url_taches_en_cours']);
        $this->assertStringContainsString('WorkflowTache.Code=IN_PROGRESS', $gpItem['url_taches_en_cours']);
        $this->assertNull($gpItem['url_toutes_taches']);

        // Sans tâche >= 30 min : Apprenant 1 (45 min, modif formateur 1 min ignorée)
        $this->assertCount(1, $groups['sans_tache_30min']);
        $st30Item = $groups['sans_tache_30min'][0];
        $this->assertSame($ctx['apprenants'][1]['model']->id, $st30Item['apprenant_id']);
        $this->assertSame('45min', $st30Item['sans_tache_label']);
        $this->assertStringContainsString('Apprenant_id=' . $ctx['apprenants'][1]['model']->id, $st30Item['url_taches_en_cours']);
        $this->assertStringContainsString('WorkflowTache.Code=IN_PROGRESS', $st30Item['url_taches_en_cours']);
        $this->assertNotNull($st30Item['url_toutes_taches']);
        $this->assertStringNotContainsString('IN_PROGRESS', $st30Item['url_toutes_taches']);

        // En cours par niveau : Apprenant 4 (1 tâche IN_PROGRESS)
        $enCoursApprenants = collect($groups['en_cours_par_niveau'])
            ->flatMap(fn ($lvl) => collect($lvl['taches'])->flatMap(fn ($t) => $t['apprenants']));
        $this->assertCount(1, $enCoursApprenants);
        $okItem = $enCoursApprenants->first();
        $this->assertSame($a4->id, $okItem['apprenant_id']);
        $this->assertStringContainsString('Apprenant_id=' . $a4->id, $okItem['url_taches_en_cours']);

        // Transition (< 30 min) : Apprenant 3 (5 min)
        $this->assertCount(1, $groups['transition_moins_30min']);
        $this->assertSame($ctx['apprenants'][3]['model']->id, $groups['transition_moins_30min'][0]['apprenant_id']);
        $this->assertSame('5min', $groups['transition_moins_30min'][0]['sans_tache_label']);

        // Absents du jour : Apprenant 5 (isolé dans absents)
        $this->assertCount(1, $groups['absents']);
        $this->assertSame($a5->id, $groups['absents'][0]['apprenant_id']);

        // Vérification HTTP réelle des liens filtrés vers realisationTaches.index (OK affiche sa tâche, ZERO liste vide)
        $this->actingAs($ctx['userFormateur1'])
            ->get($okItem['url_taches_en_cours'])
            ->assertOk()
            ->assertViewHas('realisationTaches_data', fn ($items) => $items->count() === 1 && $items->first()->tache?->titre === 'Coder Contrôleur');

        $this->actingAs($ctx['userFormateur1'])
            ->get($st30Item['url_taches_en_cours'])
            ->assertOk()
            ->assertViewHas('realisationTaches_data', fn ($items) => $items->count() === 0);

        // Vue Admin sans filtre Groupe/Projet : mode synthèse par groupe avec lien Ouvrir ce groupe
        $adminRole = Role::firstOrCreate(['name' => Role::RESPONSABLE_FORMATION_ROLE, 'guard_name' => 'web'], ['reference' => Role::RESPONSABLE_FORMATION_ROLE]);
        $userAdmin = User::create([
            'name' => 'Admin W03 ' . $ctx['uid'],
            'email' => 'admin.w03.' . strtolower($ctx['uid']) . '@example.test',
            'password' => Hash::make('password'),
            'reference' => 'USR-ADM-W03-' . $ctx['uid'],
            'must_change_password' => false,
        ]);
        $userAdmin->assignRole($adminRole);

        $resAdmin = $w03->getData($userAdmin);
        $this->assertSame(WidgetEtatEnum::DISPONIBLE, $resAdmin->etat);
        $this->assertTrue($resAdmin->payload['is_admin_summary_mode']);
        $adminGroupe = collect($resAdmin->payload['groups']['par_groupe'])->firstWhere('groupe_id', $ctx['groupe1']->id);
        $this->assertNotNull($adminGroupe);
        $this->assertSame($ctx['groupe1']->code, $adminGroupe['groupe_nom']);
        $this->assertStringContainsString('groupe_id=' . $ctx['groupe1']->id, $adminGroupe['url_ouvrir_groupe']);

        // Non-régression : reprise directe ABSENT -> IN_PROGRESS par l'apprenant lui-même
        $this->actingAs($ctx['apprenants'][1]['user'])
            ->postJson(route('realisationTaches.reprendreDepuisAbsent', ['id' => $rtAbs->id]))
            ->assertOk()
            ->assertJsonPath('workflow_code', 'IN_PROGRESS');

        $this->assertSame($ctx['etats']['IN_PROGRESS']->id, $rtAbs->fresh()->etat_realisation_tache_id);
    }

    public function test_w04_taches_a_evaluer_excludes_valide_intermediaire_and_passes_en_evaluation(): void
    {
        $ctx = $this->seedContext();
        Carbon::setTestNow(Carbon::parse('2026-12-07 12:00:00'));

        $t1 = Tache::create(['titre' => 'Tâche Soumise', 'projet_id' => $ctx['projet']->id, 'ordre' => 1, 'reference' => 'T1-' . $ctx['uid']]);
        $ta1 = TacheAffectation::create(['tache_id' => $t1->id, 'affectation_projet_id' => $ctx['affectation']->id, 'reference' => 'TA1-W04-' . $ctx['uid']]);
        $t2 = Tache::create(['titre' => 'Tâche Pair Intermédiaire', 'projet_id' => $ctx['projet']->id, 'ordre' => 2, 'reference' => 'T2-' . $ctx['uid']]);
        $ta2 = TacheAffectation::create(['tache_id' => $t2->id, 'affectation_projet_id' => $ctx['affectation']->id, 'reference' => 'TA2-W04-' . $ctx['uid']]);

        $rtToApprove = RealisationTache::create([
            'tache_id' => $t1->id,
            'tache_affectation_id' => $ta1->id,
            'realisation_projet_id' => $ctx['rp1']->id,
            'etat_realisation_tache_id' => $ctx['etats']['TO_APPROVE']->id,
            'reference' => 'RT-TOAPP-' . $ctx['uid'],
        ]);
        DB::table('realisation_taches')->where('id', $rtToApprove->id)->update(['updated_at' => Carbon::now()->subHours(52)]);

        // Cette tâche VALIDE_INTERMEDIAIRE doit être STRICTEMENT exclue de W-04
        RealisationTache::create([
            'tache_id' => $t2->id,
            'tache_affectation_id' => $ta2->id,
            'realisation_projet_id' => $ctx['rp2']->id,
            'etat_realisation_tache_id' => $ctx['etats']['VALIDE_INTERMEDIAIRE']->id,
            'reference' => 'RT-VALINT-' . $ctx['uid'],
        ]);

        $w04 = app(TachesAEvaluerWidget::class);
        $res = $w04->getData($ctx['userFormateur1']);
        $this->assertSame(WidgetEtatEnum::DISPONIBLE, $res->etat);
        $this->assertSame(1, $res->payload['count']);
        $this->assertSame(['aui-table-row-danger'], $res->payload['row_classes']);

        // Un apprenant ne peut pas appeler passerEnEvaluation
        $this->actingAs($ctx['apprenants'][1]['user'])
            ->postJson(route('realisationTaches.passerEnEvaluation', ['id' => $rtToApprove->id]))
            ->assertStatus(403);

        // Formateur passe TO_APPROVE -> EN_EVALUATION, la tâche reste dans la file W-04
        $this->actingAs($ctx['userFormateur1'])
            ->postJson(route('realisationTaches.passerEnEvaluation', ['id' => $rtToApprove->id]))
            ->assertOk()
            ->assertJsonPath('workflow_code', 'EN_EVALUATION');

        $resAfter = $w04->getData($ctx['userFormateur1']);
        $this->assertSame(1, $resAfter->payload['count']);
        $this->assertSame($ctx['etats']['EN_EVALUATION']->nom, $resAfter->payload['rows'][0][0]['badges'][1]['value']);
    }

    public function test_w05_live_coding_validation_and_w06_remediation_without_reverting_voluntary_help(): void
    {
        $ctx = $this->seedContext();
        Carbon::setTestNow(Carbon::parse('2026-12-07 09:00:00'));

        $tacheLc = Tache::create([
            'titre' => 'Prototype API',
            'projet_id' => $ctx['projet']->id,
            'ordre' => 1,
            'is_live_coding_task' => true,
            'seuil_live_coding' => 50,
            'reference' => 'TLC-' . $ctx['uid'],
        ]);
        $ta = TacheAffectation::create([
            'tache_id' => $tacheLc->id,
            'affectation_projet_id' => $ctx['affectation']->id,
            'seuil_live_coding' => 50,
            'reference' => 'TA-LC-' . $ctx['uid'],
        ]);

        // 3ème apprenant rattaché pour simuler : A1 choisi Live Coding, A2 soumis (TO_APPROVE), A3 non soumis (IN_PROGRESS)
        $rp3 = RealisationProjet::create([
            'date_debut' => Carbon::today()->toDateString(),
            'affectation_projet_id' => $ctx['affectation']->id,
            'apprenant_id' => $ctx['apprenants'][3]['model']->id,
            'reference' => 'RP3-' . $ctx['uid'],
        ]);

        $rtChoisi = RealisationTache::create([
            'tache_id' => $tacheLc->id,
            'tache_affectation_id' => $ta->id,
            'realisation_projet_id' => $ctx['rp1']->id,
            'etat_realisation_tache_id' => $ctx['etats']['READY_FOR_LIVE_CODING']->id,
            'is_live_coding' => true,
            'reference' => 'RT-LC1-' . $ctx['uid'],
        ]);
        $rtPairSoumis = RealisationTache::create([
            'tache_id' => $tacheLc->id,
            'tache_affectation_id' => $ta->id,
            'realisation_projet_id' => $ctx['rp2']->id,
            'etat_realisation_tache_id' => $ctx['etats']['TO_APPROVE']->id,
            'reference' => 'RT-LC2-' . $ctx['uid'],
        ]);
        $rtRetardataire = RealisationTache::create([
            'tache_id' => $tacheLc->id,
            'tache_affectation_id' => $ta->id,
            'realisation_projet_id' => $rp3->id,
            'etat_realisation_tache_id' => $ctx['etats']['IN_PROGRESS']->id,
            'reference' => 'RT-LC3-' . $ctx['uid'],
        ]);

        // Tâche volontaire en remédiation par demande apprenant (sur une autre tâche non live-coding)
        $tacheAutre = Tache::create([
            'titre' => 'Tests Unitaires',
            'projet_id' => $ctx['projet']->id,
            'ordre' => 2,
            'is_live_coding_task' => false,
            'reference' => 'TAUTRE-' . $ctx['uid'],
        ]);
        $taAutre = TacheAffectation::create([
            'tache_id' => $tacheAutre->id,
            'affectation_projet_id' => $ctx['affectation']->id,
            'reference' => 'TA-AUTRE-' . $ctx['uid'],
        ]);
        $rtVolontaire = RealisationTache::create([
            'tache_id' => $tacheAutre->id,
            'tache_affectation_id' => $taAutre->id,
            'realisation_projet_id' => $ctx['rp2']->id,
            'etat_realisation_tache_id' => $ctx['etats']['IN_PROGRESS']->id,
            'reference' => 'RT-VOL-' . $ctx['uid'],
        ]);

        // Apprenant 2 demande volontairement l'aide BESOIN_AIDE
        $this->actingAs($ctx['apprenants'][2]['user'])
            ->postJson(route('realisationTaches.demanderAideRemediation', ['id' => $rtVolontaire->id]))
            ->assertOk()
            ->assertJsonPath('workflow_code', 'BESOIN_AIDE');

        // W-05 montre le Live Coding prêt à valider pour le formateur
        $w05 = app(LiveCodingTutorielWidget::class);
        $resW05 = $w05->getData($ctx['userFormateur1']);
        $this->assertSame(WidgetEtatEnum::DISPONIBLE, $resW05->etat);

        // Formateur valide Live Coding -> rtChoisi APPROVED, rtPairSoumis VALIDE_INTERMEDIAIRE, timer démarré
        $this->actingAs($ctx['userFormateur1'])
            ->postJson(route('realisationTaches.validerLiveCodingTutoriel', ['id' => $rtChoisi->id]))
            ->assertOk()
            ->assertJsonPath('valides_intermediaires_count', 1);

        $this->assertSame($ctx['etats']['APPROVED']->id, $rtChoisi->fresh()->etat_realisation_tache_id);
        $this->assertSame($ctx['etats']['VALIDE_INTERMEDIAIRE']->id, $rtPairSoumis->fresh()->etat_realisation_tache_id);
        $this->assertNotNull($ctx['affectation']->fresh()->date_fin_live_coding_collectif);
        $this->assertNotNull($ta->fresh()->date_fin_live_coding_collectif);

        // Après 35 min (> 30 min), W-06 promeut rtRetardataire en BESOIN_AIDE sans jamais annuler rtVolontaire
        Carbon::setTestNow(Carbon::parse('2026-12-07 09:35:00'));

        $w06 = app(RemediationBlocageWidget::class);
        $resW06 = $w06->getData($ctx['userFormateur1']);
        $this->assertSame(WidgetEtatEnum::DISPONIBLE, $resW06->etat);
        $this->assertSame($ctx['etats']['BESOIN_AIDE']->id, $rtRetardataire->fresh()->etat_realisation_tache_id);
        $this->assertSame($ctx['etats']['BESOIN_AIDE']->id, $rtVolontaire->fresh()->etat_realisation_tache_id);

        $sources = array_map(fn ($row) => $row[0]['badges'][0]['value'], $resW06->payload['rows']);
        $this->assertContains('Auto post-Validation Live Coding', $sources);
        $this->assertContains('Demande Apprenant', $sources);
    }

    public function test_widget_table_scroll_filter_and_server_cap_at_50_items(): void
    {
        $ctx = $this->seedContext();
        $rows = [];
        for ($i = 1; $i <= 60; $i++) {
            $rows[] = ["Ligne {$i}", 'Detail'];
        }

        $fakeWidget = new class($rows) extends \Modules\PkgWidgets\Widgets\AbstractWidget {
            public function __construct(private array $fakeRows) {}
            public function defaultName(): string { return 'Test Long Widget'; }
            public function defaultType(): \Modules\PkgWidgets\Enums\WidgetTypeEnum { return \Modules\PkgWidgets\Enums\WidgetTypeEnum::TABLE; }
            public function defaultCrudRoute(): ?string { return '/admin/PkgRealisationTache/realisationTaches'; }
            public function getData(User $user, ?\Modules\PkgWidgets\Models\WidgetUtilisateur $preference = null): WidgetDataResult
            {
                return WidgetDataResult::disponible([
                    'count' => count($this->fakeRows),
                    'columns' => ['Nom', 'Info'],
                    'rows' => $this->fakeRows,
                ]);
            }
        };

        $widgetModel = new Widget(['reference' => 'FakeLong', 'name' => 'Test Long Widget', 'type' => 'table']);
        $rendered = $fakeWidget->render($widgetModel, null, $ctx['userFormateur1']);
        $html = $rendered['html'];

        $this->assertStringContainsString('gapp-widget-scroll-body', $html);
        $this->assertStringContainsString('data-widget-filter-input="1"', $html);
        $this->assertStringContainsString('Ligne 50', $html);
        $this->assertStringNotContainsString('Ligne 51', $html);
        $this->assertStringContainsString('/admin/PkgRealisationTache/realisationTaches', $html);
        $this->assertStringContainsString('>60<', $html);
    }

    public function test_w01_absents_jour_affiche_suivi_presences_seance_ouverte(): void
    {
        $ctx = $this->seedContext();
        Carbon::setTestNow(Carbon::parse('2026-12-07 09:30:00'));

        $seanceService = app(SeanceFormationService::class);
        $presenceService = app(PresenceService::class);
        $w01 = app(AbsentsJourWidget::class);

        $seance = $seanceService->create([
            'formateur_id' => $ctx['formateur1']->id,
            'groupe_id' => $ctx['groupe1']->id,
            'code_seance' => 'S1',
            'date_seance' => '2026-12-07',
        ]);

        $app1 = $ctx['apprenants'][1]['model'];
        $app2 = $ctx['apprenants'][2]['model'];
        $nom1 = trim($app1->nom . ' ' . $app1->prenom);
        $nom2 = trim($app2->nom . ' ' . $app2->prenom);

        $p1 = Presence::where('seance_formation_id', $seance->id)->where('apprenant_id', $app1->id)->firstOrFail();
        $p2 = Presence::where('seance_formation_id', $seance->id)->where('apprenant_id', $app2->id)->firstOrFail();

        // 1. Séance ouverte : 3 colonnes (Séance | Non validés / Absents | Action), 0 validé, 2 non validés groupés
        $res0 = $w01->getData($ctx['userFormateur1']);
        $this->assertSame(WidgetEtatEnum::DONNEE_INCOMPLETE, $res0->etat);
        $this->assertTrue($res0->canRenderData());
        $this->assertSame(2, $res0->payload['count']);
        $this->assertCount(3, $res0->payload['columns']);
        $this->assertCount(1, $res0->payload['rows']);

        $row0 = $res0->payload['rows'][0];
        $this->assertCount(3, $row0);
        $this->assertSame('stack', $row0[0]['type']);
        $this->assertSame('S1 · Ouverte', $row0[0]['badges'][0]['value']);
        $this->assertStringContainsString((string) $seance->id, (string) ($row0[0]['badges'][0]['url'] ?? ''));
        $this->assertSame('Validés : 0 / 2', $row0[0]['badges'][1]['value']);

        $this->assertSame('stack', $row0[1]['type']);
        $this->assertCount(1, $row0[1]['sections']);
        $this->assertSame('Non validés : 2', $row0[1]['sections'][0]['badge']['value']);
        $this->assertStringContainsString($nom1, $row0[1]['sections'][0]['text']);
        $this->assertStringContainsString($nom2, $row0[1]['sections'][0]['text']);

        $this->assertSame('actions', $row0[2]['type']);
        $actionLabels0 = array_column($row0[2]['items'], 'label');
        $this->assertSame(['Appel', 'Clôturer'], $actionLabels0);
        $this->assertSame('aui-table-row-warning', $res0->payload['row_classes'][0]);

        // Rendu HTML : lien Appel + bouton Clôturer + noms des non validés + compteur Validés : 0 / 2
        $widgetModel = Widget::where('reference', 'AbsentsJourWidget')->first() ?? new Widget([
            'reference' => 'AbsentsJourWidget',
            'name' => $w01->defaultName(),
            'label' => $w01->defaultLabel(),
            'type' => 'table',
        ]);
        $html0 = $w01->render($widgetModel, null, $ctx['userFormateur1'])['html'];
        $this->assertStringContainsString('S1 · Ouverte', $html0);
        $this->assertStringContainsString('Validés : 0 / 2', $html0);
        $this->assertStringContainsString('Non validés : 2', $html0);
        $this->assertStringContainsString($nom1, $html0);
        $this->assertStringContainsString($nom2, $html0);
        $this->assertStringContainsString(route('seanceFormations.show', ['seanceFormation' => $seance->id]), $html0);
        $this->assertStringContainsString(route('seanceFormations.cloturer', ['id' => $seance->id]), $html0);
        $this->assertStringContainsString('data-widget-action-method="POST"', $html0);
        $this->assertStringContainsString('fa-angle-double-down', $html0);
        $this->assertStringNotContainsString('fetch("', $html0);

        // 2. Apprenant 1 valide sa présence (A_VERIFIER) -> Validés : 1 / 2, action "Valider confirmés" apparaît
        $presenceService->confirmerPresenceApprenant($p1->id, $app1->id);
        $res1 = $w01->getData($ctx['userFormateur1']);
        $this->assertSame(WidgetEtatEnum::DONNEE_INCOMPLETE, $res1->etat);
        $this->assertTrue($res1->canRenderData());
        $this->assertSame(1, $res1->payload['count']);
        $row1 = $res1->payload['rows'][0];
        $this->assertSame('Validés : 1 / 2', $row1[0]['badges'][1]['value']);
        $this->assertSame('Non validés : 1', $row1[1]['sections'][0]['badge']['value']);
        $this->assertStringNotContainsString($nom1, $row1[1]['sections'][0]['text']);
        $this->assertStringContainsString($nom2, $row1[1]['sections'][0]['text']);
        $this->assertSame(['Appel', 'Valider confirmés', 'Clôturer'], array_column($row1[2]['items'], 'label'));

        // 3. Apprenant 2 marqué ABSENT pendant séance ouverte -> bloc "Absents : 1" sans répéter "(Absent)"
        $presenceService->validerPresence($p2->id, false, $ctx['formateur1']->id);
        $resAbs = $w01->getData($ctx['userFormateur1']);
        $rowAbs = $resAbs->payload['rows'][0];
        $this->assertSame('Validés : 1 / 2', $rowAbs[0]['badges'][1]['value']);
        $this->assertCount(1, $rowAbs[1]['sections']);
        $this->assertSame('Absents : 1', $rowAbs[1]['sections'][0]['badge']['value']);
        $this->assertSame($nom2, $rowAbs[1]['sections'][0]['text']);
        $this->assertStringNotContainsString('(Absent)', $rowAbs[1]['sections'][0]['text']);

        // 4. Apprenant 2 corrigé en PRESENT -> Validés : 2 / 2 + badge "Tous validés (0)"
        $presenceService->validerPresence($p2->id, true, $ctx['formateur1']->id);
        $resAll = $w01->getData($ctx['userFormateur1']);
        $this->assertSame(WidgetEtatEnum::DONNEE_INCOMPLETE, $resAll->etat);
        $this->assertTrue($resAll->canRenderData());
        $rowAll = $resAll->payload['rows'][0];
        $this->assertSame('Validés : 2 / 2', $rowAll[0]['badges'][1]['value']);
        $this->assertSame('Tous validés (0)', $rowAll[1]['badges'][0]['value']);

        // 5. Après clôture avec 1 absent -> état DISPONIBLE, section "Absents : 1", action "Appel" uniquement
        $presenceService->validerPresence($p2->id, false, $ctx['formateur1']->id);
        $seanceService->cloturerSeance($seance->id);
        $resClosedAbs = $w01->getData($ctx['userFormateur1']);
        $this->assertSame(WidgetEtatEnum::DISPONIBLE, $resClosedAbs->etat);
        $rowClosed = $resClosedAbs->payload['rows'][0];
        $this->assertSame('S1 · Clôturée', $rowClosed[0]['badges'][0]['value']);
        $this->assertSame('Présents : 1 / 2', $rowClosed[0]['badges'][1]['value']);
        $this->assertSame('Absents : 1', $rowClosed[1]['sections'][0]['badge']['value']);
        $this->assertSame($nom2, $rowClosed[1]['sections'][0]['text']);
        $this->assertSame(['Appel'], array_column($rowClosed[2]['items'], 'label'));

        // 6. Correction en PRESENT sur séance clôturée -> AUCUN_ENREGISTREMENT
        $presenceService->validerPresence($p2->id, true, $ctx['formateur1']->id);
        $resClosed = $w01->getData($ctx['userFormateur1']);
        $this->assertSame(WidgetEtatEnum::AUCUN_ENREGISTREMENT, $resClosed->etat);
    }

    public function test_w01_absents_jour_separe_non_valides_deja_absents_seance_passee_ou_hier(): void
    {
        $ctx = $this->seedContext();
        Carbon::setTestNow(Carbon::parse('2026-12-07 09:30:00'));

        $seanceService = app(SeanceFormationService::class);
        $presenceService = app(PresenceService::class);
        $w01 = app(AbsentsJourWidget::class);

        $app1 = $ctx['apprenants'][1]['model'];
        $app2 = $ctx['apprenants'][2]['model'];
        $nom1 = trim($app1->nom . ' ' . $app1->prenom);
        $nom2 = trim($app2->nom . ' ' . $app2->prenom);

        // Séance d'hier (2026-12-06 S3) clôturée : A1 absent, A2 présent
        $seanceHier = $seanceService->create([
            'formateur_id' => $ctx['formateur1']->id,
            'groupe_id' => $ctx['groupe1']->id,
            'code_seance' => 'S3',
            'date_seance' => '2026-12-06',
        ]);
        $pHier1 = Presence::where('seance_formation_id', $seanceHier->id)->where('apprenant_id', $app1->id)->firstOrFail();
        $pHier2 = Presence::where('seance_formation_id', $seanceHier->id)->where('apprenant_id', $app2->id)->firstOrFail();
        $presenceService->validerPresence($pHier1->id, false, $ctx['formateur1']->id);
        $presenceService->validerPresence($pHier2->id, true, $ctx['formateur1']->id);
        $seanceService->cloturerSeance($seanceHier->id);

        // Cas 1 : Matin en S1 ouverte — A1 et A2 sont EN_ATTENTE -> 2 groupes séparés (A2 en haut, A1 déjà absent hier en bas)
        $seanceS1 = $seanceService->create([
            'formateur_id' => $ctx['formateur1']->id,
            'groupe_id' => $ctx['groupe1']->id,
            'code_seance' => 'S1',
            'date_seance' => '2026-12-07',
        ]);
        $pS1App1 = Presence::where('seance_formation_id', $seanceS1->id)->where('apprenant_id', $app1->id)->firstOrFail();

        $res1 = $w01->getData($ctx['userFormateur1']);
        $this->assertSame(WidgetEtatEnum::DONNEE_INCOMPLETE, $res1->etat);
        $this->assertSame(2, $res1->payload['count']);
        $sections1 = $res1->payload['rows'][0][1]['sections'];
        $this->assertCount(2, $sections1);
        $this->assertSame('Non validés : 1', $sections1[0]['badge']['value']);
        $this->assertSame($nom2, $sections1[0]['text']);
        $this->assertSame('Non validés · Absents hier (S3) : 1', $sections1[1]['badge']['value']);
        $this->assertSame('#6c757d', $sections1[1]['badge']['bg']);
        $this->assertSame($nom1, $sections1[1]['text']);

        // Cas 2 : A1 valide sa présence aujourd'hui en S1 -> A1 disparaît totalement du groupe du bas
        $presenceService->confirmerPresenceApprenant($pS1App1->id, $app1->id);
        $res2 = $w01->getData($ctx['userFormateur1']);
        $this->assertSame(1, $res2->payload['count']);
        $sections2 = $res2->payload['rows'][0][1]['sections'];
        $this->assertCount(1, $sections2);
        $this->assertSame('Non validés : 1', $sections2[0]['badge']['value']);
        $this->assertSame($nom2, $sections2[0]['text']);

        // Cas 3 : Clôture de S1 (A1 présent, A2 absent), puis ouverture de S2 -> S2 privilégie S1 (A2 en bas) plutôt qu'hier (A1)
        $seanceService->cloturerSeance($seanceS1->id);
        $seanceService->create([
            'formateur_id' => $ctx['formateur1']->id,
            'groupe_id' => $ctx['groupe1']->id,
            'code_seance' => 'S2',
            'date_seance' => '2026-12-07',
        ]);

        $res3 = $w01->getData($ctx['userFormateur1']);
        $rowS2 = $res3->payload['rows'][0];
        $this->assertSame('S2 · Ouverte', $rowS2[0]['badges'][0]['value']);
        $sections3 = $rowS2[1]['sections'];
        $this->assertCount(2, $sections3);
        $this->assertSame('Non validés : 1', $sections3[0]['badge']['value']);
        $this->assertSame($nom1, $sections3[0]['text']);
        $this->assertSame('Non validés · Absents séance passée (S1) : 1', $sections3[1]['badge']['value']);
        $this->assertSame($nom2, $sections3[1]['text']);

        // Cas 4 : Ordre d'affichage de la dernière séance vers la première (S3 -> S2 -> S1)
        $seanceS2Model = \Modules\PkgAbsences\Models\SeanceFormation::whereDate('date_seance', '2026-12-07')
            ->whereHas('seancePlanning', fn ($q) => $q->where('code_seance', 'S2')->where('groupe_id', $ctx['groupe1']->id))
            ->firstOrFail();
        $seanceService->cloturerSeance($seanceS2Model->id);
        $seanceService->create([
            'formateur_id' => $ctx['formateur1']->id,
            'groupe_id' => $ctx['groupe1']->id,
            'code_seance' => 'S3',
            'date_seance' => '2026-12-07',
        ]);

        $resOrder = $w01->getData($ctx['userFormateur1']);
        $codesOrder = array_map(fn ($r) => $r[0]['badges'][0]['value'], $resOrder->payload['rows']);
        $this->assertSame(['S3 · Ouverte', 'S2 · Clôturée', 'S1 · Clôturée'], $codesOrder);
    }

    public function test_widget_expanded_state_is_persisted_per_user(): void
    {
        $ctx = $this->seedContext();
        Carbon::setTestNow(Carbon::parse('2026-12-07 09:30:00'));

        $tache = Tache::create([
            'titre' => 'Tâche Test Expand',
            'projet_id' => $ctx['projet']->id,
            'ordre' => 1,
            'reference' => 'TCH-EXP-' . $ctx['uid'],
        ]);
        $ta = TacheAffectation::create([
            'tache_id' => $tache->id,
            'affectation_projet_id' => $ctx['affectation']->id,
            'reference' => 'TA-EXP-' . $ctx['uid'],
        ]);
        RealisationTache::create([
            'tache_id' => $tache->id,
            'tache_affectation_id' => $ta->id,
            'realisation_projet_id' => $ctx['rp1']->id,
            'etat_realisation_tache_id' => $ctx['etats']['IN_PROGRESS']->id,
            'reference' => 'RT-EXP-' . $ctx['uid'],
        ]);

        $w03 = app(ActiviteGroupeSeanceWidget::class);
        $widgetModel = Widget::firstOrCreate(
            ['reference' => 'ActiviteGroupeSeanceWidget'],
            [
                'name' => $w03->defaultName(),
                'label' => $w03->defaultLabel(),
                'type' => 'table',
                'section' => 'suivi_taches',
                'is_active' => true,
            ]
        );
        if (!$widgetModel->is_active) {
            $widgetModel->update(['is_active' => true]);
        }
        $roleFormateur = Role::firstOrCreate(['name' => Role::FORMATEUR_ROLE, 'guard_name' => 'web'], ['reference' => Role::FORMATEUR_ROLE]);
        $widgetModel->roles()->syncWithoutDetaching([$roleFormateur->id]);

        // Enregistrement is_expanded = true via la route savePreference
        $this->actingAs($ctx['userFormateur1'])
            ->postJson(route('widgetUtilisateurs.savePreference'), [
                'widget_id' => $widgetModel->id,
                'is_expanded' => true,
            ])
            ->assertOk()
            ->assertJsonPath('success', true);

        $pref = \Modules\PkgWidgets\Models\WidgetUtilisateur::where('user_id', $ctx['userFormateur1']->id)
            ->where('widget_id', $widgetModel->id)
            ->firstOrFail();
        $this->assertTrue((bool) $pref->is_expanded);

        // Le rendu suivant démarre directement agrandi (expanded: true + classe is-expanded + lecture via $root.dataset)
        $htmlExpanded = $w03->render($widgetModel, $pref, $ctx['userFormateur1'])['html'];
        $this->assertStringContainsString('expanded: true', $htmlExpanded);
        $this->assertStringContainsString('gapp-widget-scroll-body is-expanded', $htmlExpanded);
        $this->assertStringContainsString('data-expand-widget-id="' . $widgetModel->id . '"', $htmlExpanded);
        $this->assertStringContainsString('this.$root.dataset', $htmlExpanded);
        $this->assertStringNotContainsString('this.$el.dataset', $htmlExpanded);

        // Réduction is_expanded = false -> le rendu suivant démarre réduit
        $this->actingAs($ctx['userFormateur1'])
            ->postJson(route('widgetUtilisateurs.savePreference'), [
                'widget_id' => $widgetModel->id,
                'is_expanded' => false,
            ])
            ->assertOk();

        $pref->refresh();
        $this->assertFalse((bool) $pref->is_expanded);
        $htmlCollapsed = $w03->render($widgetModel, $pref, $ctx['userFormateur1'])['html'];
        $this->assertStringContainsString('expanded: false', $htmlCollapsed);
        $this->assertStringNotContainsString('gapp-widget-scroll-body is-expanded', $htmlCollapsed);
    }

    public function test_w06_apprenant_affiche_uniquement_besoin_aide_et_remediation_sans_taches_en_cours(): void
    {
        $ctx = $this->seedContext();
        $appUser1 = $ctx['apprenants'][1]['user'];
        $appUser2 = $ctx['apprenants'][2]['user'];
        $rp1 = $ctx['rp1'];
        $suiviTable = \Illuminate\Support\Facades\Schema::hasTable('suivi_accompagnements') ? 'suivi_accompagnements' : 'remediations';
        $hasEstTraite = \Illuminate\Support\Facades\Schema::hasColumn($suiviTable, 'est_traite');

        $makeTask = function (string $label, string $wfCode, int $ordre) use ($ctx, $rp1): RealisationTache {
            $tache = Tache::create([
                'titre' => "{$label} {$ctx['uid']}",
                'ordre' => $ordre,
                'projet_id' => $ctx['projet']->id,
                'reference' => "TCH-W06A-{$ordre}-{$ctx['uid']}",
            ]);
            $ta = TacheAffectation::create([
                'tache_id' => $tache->id,
                'affectation_projet_id' => $ctx['affectation']->id,
                'reference' => "TA-W06A-{$ordre}-{$ctx['uid']}",
            ]);

            return RealisationTache::create([
                'tache_id' => $tache->id,
                'tache_affectation_id' => $ta->id,
                'realisation_projet_id' => $rp1->id,
                'etat_realisation_tache_id' => $ctx['etats'][$wfCode]->id,
                'reference' => "RT-W06A-{$ordre}-{$ctx['uid']}",
            ]);
        };

        $rtTodo = $makeTask('Tâche TODO', 'TODO', 1);
        $rtInProgress = $makeTask('Tâche EnCours Normale', 'IN_PROGRESS', 2);
        $rtPaused = $makeTask('Tâche Paused', 'PAUSED', 3);
        $rtAbsent = $makeTask('Tâche Absent', 'ABSENT', 4);
        $rtBesoinAide = $makeTask('Tâche BesoinAide Active', 'BESOIN_AIDE', 5);
        $rtBesoinAideTraitee = $makeTask('Tâche BesoinAide Traitée', 'BESOIN_AIDE', 6);
        $rtSuiviOuvertRepris = $makeTask('Tâche Suivi Ouvert Repris', 'IN_PROGRESS', 7);

        // Suivi déjà traité -> doit être EXCLU même si l'état est encore BESOIN_AIDE
        $treatedPayload = [
            'realisation_tache_id' => $rtBesoinAideTraitee->id,
            'formateur_id' => $ctx['formateur1']->id,
            'type_remediation' => 'INDIVIDUELLE',
            'diagnostic' => 'Déjà réglé',
            'est_resolu' => 1,
            'reference' => 'SUIVI-TR-' . $ctx['uid'],
            'created_at' => now(),
            'updated_at' => now(),
        ];
        if ($hasEstTraite) {
            $treatedPayload['est_traite'] = 1;
            $treatedPayload['traite_le'] = now();
        }
        DB::table($suiviTable)->insert($treatedPayload);

        // Suivi ouvert sur tâche reprise en IN_PROGRESS -> doit apparaître
        $openPayload = [
            'realisation_tache_id' => $rtSuiviOuvertRepris->id,
            'formateur_id' => $ctx['formateur1']->id,
            'type_remediation' => 'INDIVIDUELLE',
            'diagnostic' => 'Blocage CSS Flexbox',
            'est_resolu' => 0,
            'reference' => 'SUIVI-OP-' . $ctx['uid'],
            'created_at' => now(),
            'updated_at' => now(),
        ];
        if ($hasEstTraite) {
            $openPayload['est_traite'] = 0;
        }
        DB::table($suiviTable)->insert($openPayload);

        $w06 = app(RemediationBlocageWidget::class);
        $w06Model = Widget::firstOrCreate(
            ['reference' => 'RemediationBlocageWidget'],
            [
                'name' => $w06->defaultName(),
                'label' => $w06->defaultLabel(),
                'type' => 'table',
                'section' => 'suivi_taches',
                'is_active' => true,
            ]
        );
        $roleApprenant = Role::firstOrCreate(['name' => Role::APPRENANT_ROLE, 'guard_name' => 'web'], ['reference' => Role::APPRENANT_ROLE]);
        $w06Model->roles()->syncWithoutDetaching([$roleApprenant->id]);

        $result = $w06->getData($appUser1);

        $this->assertSame(WidgetEtatEnum::DISPONIBLE, $result->etat);
        $this->assertCount(2, $result->payload['columns']);
        $this->assertSame(2, $result->payload['count']);

        $titles = array_map(static fn (array $row): string => $row[0]['title'], $result->payload['rows']);
        $joinedTitles = implode(' | ', $titles);

        $this->assertStringContainsString('Tâche BesoinAide Active', $joinedTitles);
        $this->assertStringContainsString('Tâche Suivi Ouvert Repris', $joinedTitles);
        $this->assertStringNotContainsString('Tâche TODO', $joinedTitles);
        $this->assertStringNotContainsString('Tâche EnCours Normale', $joinedTitles);
        $this->assertStringNotContainsString('Tâche Paused', $joinedTitles);
        $this->assertStringNotContainsString('Tâche Absent', $joinedTitles);
        $this->assertStringNotContainsString('Tâche BesoinAide Traitée', $joinedTitles);

        // Vérifier le combo action_dropdown + lien Modifier filtré sur Projet et Tâche
        $firstRowActions = $result->payload['rows'][0][1]['items'];
        $this->assertSame('action_dropdown', $firstRowActions[0]['type']);
        $this->assertSame('En cours', $firstRowActions[0]['primary']['label']);
        $comboLabels = array_column($firstRowActions[0]['items'], 'label');
        $this->assertContains('En pause', $comboLabels);
        $this->assertContains('À faire', $comboLabels);

        $editLink = $firstRowActions[1];
        $this->assertSame('link', $editLink['type']);
        $this->assertSame('Modifier', $editLink['label']);
        $this->assertStringContainsString('filter.realisationTache.RealisationProjet.Affectation_projet_id=' . $ctx['affectation']->id, $editLink['url']);
        $this->assertStringContainsString('filter.realisationTache.tache_id=' . $rtBesoinAide->tache_id, $editLink['url']);
        $this->assertStringContainsString('action=edit', $editLink['url']);
        $this->assertStringContainsString('id=' . $rtBesoinAide->id, $editLink['url']);

        // Endpoint changerEtatDepuisWidget : transition vers PAUSED puis TODO sans clôturer le suivi
        $this->actingAs($appUser1)
            ->postJson(route('realisationTaches.changerEtatDepuisWidget', ['id' => $rtSuiviOuvertRepris->id]), [
                'etat_code' => 'PAUSED',
            ])
            ->assertOk()
            ->assertJsonPath('workflow_code', 'PAUSED');

        $stillOpen = DB::table($suiviTable)
            ->where('realisation_tache_id', $rtSuiviOuvertRepris->id)
            ->value($hasEstTraite ? 'est_traite' : 'est_resolu');
        $this->assertSame(0, (int) $stillOpen);

        $this->actingAs($appUser1)
            ->postJson(route('realisationTaches.changerEtatDepuisWidget', ['id' => $rtSuiviOuvertRepris->id]), [
                'etat_code' => 'TODO',
            ])
            ->assertOk()
            ->assertJsonPath('workflow_code', 'TODO');

        // Refus état interdit (422) et refus autre apprenant (403)
        $this->actingAs($appUser1)
            ->postJson(route('realisationTaches.changerEtatDepuisWidget', ['id' => $rtBesoinAide->id]), [
                'etat_code' => 'APPROVED',
            ])
            ->assertStatus(422);

        $this->actingAs($appUser2)
            ->postJson(route('realisationTaches.changerEtatDepuisWidget', ['id' => $rtBesoinAide->id]), [
                'etat_code' => 'IN_PROGRESS',
            ])
            ->assertForbidden();

        // Aucun élément -> AUCUN_ENREGISTREMENT
        $emptyResult = $w06->getData($appUser2);
        $this->assertSame(WidgetEtatEnum::AUCUN_ENREGISTREMENT, $emptyResult->etat);
    }
}
