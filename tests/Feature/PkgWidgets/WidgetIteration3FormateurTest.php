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
use Modules\PkgRealisationProjets\Models\EtatsRealisationProjet;
use Modules\PkgRealisationProjets\Models\RealisationProjet;
use Modules\PkgRealisationTache\Models\EtatRealisationTache;
use Modules\PkgRealisationTache\Models\HistoriqueRealisationTache;
use Modules\PkgRealisationTache\Models\RealisationTache;
use Modules\PkgRealisationTache\Models\TacheAffectation;
use Modules\PkgRealisationTache\Models\WorkflowTache;
use Modules\PkgWidgets\Enums\WidgetEtatEnum;
use Modules\PkgWidgets\Widgets\Kpi\EncadrementKpiWidget;
use Modules\PkgWidgets\Widgets\SuiviTaches\EncadrementTacheEnCoursWidget;
use Modules\PkgWidgets\Widgets\SuiviTaches\TachesAEvaluerWidget;
use Modules\PkgWidgets\Widgets\WidgetFilterContext;
use Modules\PkgWidgets\Widgets\WidgetRegistry;
use Tests\TestCase;

class WidgetIteration3FormateurTest extends TestCase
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
            $this->markTestSkipped('Base de test non migrée pour PkgWidgets Itération 3.');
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
        foreach ([Role::FORMATEUR_ROLE, Role::APPRENANT_ROLE, Role::RESPONSABLE_FORMATION_ROLE] as $roleName) {
            $roles[$roleName] = Role::firstOrCreate(
                ['name' => $roleName, 'guard_name' => 'web'],
                ['reference' => $roleName]
            );
        }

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
        $formateur1->groupes()->attach([$groupe1->id, $groupe2->id]);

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
                'tele_num' => '060000002' . $i,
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

        $etatRpInProgress = EtatsRealisationProjet::firstOrCreate(
            ['code' => 'IN_PROGRESS'],
            ['ordre' => 2, 'titre' => 'En cours', 'reference' => 'IN_PROGRESS', 'sys_color_id' => $sysColor->id]
        );
        $etatRpDone = EtatsRealisationProjet::firstOrCreate(
            ['code' => 'DONE'],
            ['ordre' => 6, 'titre' => 'Terminé', 'reference' => 'DONE', 'sys_color_id' => $sysColor->id]
        );

        $etats = [];
        foreach (['TODO', 'IN_PROGRESS', 'PAUSED', 'ABSENT', 'TO_APPROVE', 'EN_EVALUATION', 'APPROVED', 'VALIDE_INTERMEDIAIRE'] as $code) {
            $wf = WorkflowTache::firstOrCreate(
                ['code' => $code],
                ['titre' => $code, 'ordre' => 1, 'reference' => $code, 'sys_color_id' => $sysColor->id]
            );
            $etats[$code] = EtatRealisationTache::where('workflow_tache_id', $wf->id)
                ->where('formateur_id', $formateur1->id)
                ->first() ?? EtatRealisationTache::create([
                    'nom' => $code,
                    'workflow_tache_id' => $wf->id,
                    'formateur_id' => $formateur1->id,
                    'sys_color_id' => $sysColor->id,
                    'reference' => $code . '-F1-' . $uid,
                ]);
        }

        Auth::login($userFormateur1);

        $projet1 = Projet::create([
            'titre' => 'Projet Actif ' . $uid,
            'travail_a_faire' => 'Travail à faire ' . $uid,
            'critere_de_travail' => 'Critères test',
            'nombre_jour' => 5,
            'formateur_id' => $formateur1->id,
            'filiere_id' => $filiere->id,
            'groupe_id' => $groupe1->id,
            'reference' => 'PRJ1-' . $uid,
        ]);
        $projet2 = Projet::create([
            'titre' => 'Projet Terminé ' . $uid,
            'travail_a_faire' => 'Travail à faire 2 ' . $uid,
            'critere_de_travail' => 'Critères test',
            'nombre_jour' => 5,
            'formateur_id' => $formateur1->id,
            'filiere_id' => $filiere->id,
            'groupe_id' => $groupe2->id,
            'reference' => 'PRJ2-' . $uid,
        ]);

        // Affectation active même avec date_fin passée car RealisationProjet != DONE
        $affActif = AffectationProjet::create([
            'projet_id' => $projet1->id,
            'groupe_id' => $groupe1->id,
            'annee_formation_id' => $annee->id,
            'date_debut' => now()->subDays(10)->toDateString(),
            'date_fin' => now()->subDays(1)->toDateString(),
            'seuil_live_coding' => 50,
            'reference' => 'AFF1-' . $uid,
        ]);
        $affTermine = AffectationProjet::create([
            'projet_id' => $projet2->id,
            'groupe_id' => $groupe2->id,
            'annee_formation_id' => $annee->id,
            'date_debut' => now()->subDays(10)->toDateString(),
            'date_fin' => now()->addDays(10)->toDateString(),
            'seuil_live_coding' => 50,
            'reference' => 'AFF2-' . $uid,
        ]);

        $rp1 = RealisationProjet::create([
            'affectation_projet_id' => $affActif->id,
            'apprenant_id' => $apprenants[1]['model']->id,
            'etats_realisation_projet_id' => $etatRpInProgress->id,
            'date_debut' => now()->subDays(5)->toDateString(),
            'reference' => 'RP1-' . $uid,
        ]);
        $rp2 = RealisationProjet::create([
            'affectation_projet_id' => $affActif->id,
            'apprenant_id' => $apprenants[2]['model']->id,
            'etats_realisation_projet_id' => $etatRpInProgress->id,
            'date_debut' => now()->subDays(5)->toDateString(),
            'reference' => 'RP2-' . $uid,
        ]);
        $rpDone = RealisationProjet::create([
            'affectation_projet_id' => $affTermine->id,
            'apprenant_id' => $apprenants[3]['model']->id,
            'etats_realisation_projet_id' => $etatRpDone->id,
            'date_debut' => now()->subDays(5)->toDateString(),
            'reference' => 'RP3-' . $uid,
        ]);
        DB::table('realisation_projets')
            ->where('affectation_projet_id', $affTermine->id)
            ->update(['etats_realisation_projet_id' => $etatRpDone->id]);

        return compact(
            'uid', 'userFormateur1', 'formateur1', 'userFormateur2', 'formateur2',
            'groupe1', 'groupe2', 'apprenants', 'etats', 'projet1', 'projet2',
            'affActif', 'affTermine', 'rp1', 'rp2', 'rpDone'
        );
    }

    public function test_registry_contient_nouveaux_widgets_et_exclut_w03_w05(): void
    {
        WidgetRegistry::flush();
        $all = WidgetRegistry::all();

        $this->assertArrayNotHasKey('ProjetsActifsFormateurWidget', $all);
        $this->assertArrayHasKey('ActiviteGroupeSeanceWidget', $all);
        $this->assertArrayNotHasKey('DebutSeanceTachesActivesWidget', $all);
        $this->assertArrayHasKey('EncadrementKpiWidget', $all);
        $this->assertArrayNotHasKey('EncadrementTacheKpiWidget', $all);
        $this->assertArrayHasKey('EncadrementTacheEnCoursWidget', $all);
        $this->assertArrayHasKey('LiveCodingTutorielWidget', $all);
        $this->assertArrayNotHasKey('ApprenantsSansTacheEnCoursWidget', $all);
    }

    public function test_encadrement_tache_en_cours_et_kpi_incluent_zero_pct_tri_et_pause_widget(): void
    {
        $ctx = $this->seedContext();
        Carbon::setTestNow(Carbon::parse('2026-12-15 10:00:00'));

        $tache = Tache::create([
            'titre' => 'Tâche LC ' . $ctx['uid'],
            'projet_id' => $ctx['projet1']->id,
            'ordre' => 1,
            'is_live_coding_task' => true,
            'reference' => 'TCH-LC-' . $ctx['uid'],
        ]);
        $ta = TacheAffectation::create([
            'tache_id' => $tache->id,
            'affectation_projet_id' => $ctx['affActif']->id,
            'seuil_live_coding' => 50,
            'reference' => 'TA-LC-' . $ctx['uid'],
        ]);

        // App2 a commencé plus tôt que App1 -> doit apparaître en premier
        $rt1 = RealisationTache::create([
            'tache_id' => $tache->id,
            'tache_affectation_id' => $ta->id,
            'realisation_projet_id' => $ctx['rp1']->id,
            'etat_realisation_tache_id' => $ctx['etats']['IN_PROGRESS']->id,
            'dateDebut' => now()->subMinutes(10),
            'reference' => 'RT1-' . $ctx['uid'],
        ]);
        $rt2 = RealisationTache::create([
            'tache_id' => $tache->id,
            'tache_affectation_id' => $ta->id,
            'realisation_projet_id' => $ctx['rp2']->id,
            'etat_realisation_tache_id' => $ctx['etats']['IN_PROGRESS']->id,
            'dateDebut' => now()->subMinutes(45),
            'reference' => 'RT2-' . $ctx['uid'],
        ]);

        $wEnc = app(EncadrementTacheEnCoursWidget::class);
        $resEnc = $wEnc->getData($ctx['userFormateur1']);
        $this->assertSame(WidgetEtatEnum::DISPONIBLE, $resEnc->etat);
        $this->assertCount(2, $resEnc->payload['columns']);
        $this->assertSame(2, $resEnc->payload['count']);
        $this->assertStringContainsString('N2', $resEnc->payload['rows'][0][0]['title']);
        $this->assertStringContainsString('N1', $resEnc->payload['rows'][1][0]['title']);

        $wKpi = app(EncadrementKpiWidget::class);
        $resKpi = $wKpi->getData($ctx['userFormateur1']);
        $this->assertSame(WidgetEtatEnum::DISPONIBLE, $resKpi->etat);
        $this->assertNotEmpty($resKpi->payload['display_value']);

        // Mettre rt1 en PAUSED via la route POST -> recalcule cache & exclut rt1 de la liste
        $this->actingAs($ctx['userFormateur1'])
            ->postJson(route('realisationTaches.mettreEnPauseDepuisWidget', ['id' => $rt1->id]))
            ->assertOk()
            ->assertJsonPath('workflow_code', 'PAUSED');

        $this->assertSame('PAUSED', $rt1->fresh('etatRealisationTache.workflowTache')->etatRealisationTache->workflowTache->code);
        $this->assertTrue(HistoriqueRealisationTache::where('realisation_tache_id', $rt1->id)->exists());

        // Après pause de rt1, les 2 apprenants restent visibles (N2 IN_PROGRESS en premier, N1 PAUSED ensuite)
        $resEncAfter = $wEnc->getData($ctx['userFormateur1']);
        $this->assertSame(2, $resEncAfter->payload['count']);
        $this->assertStringContainsString('N2', $resEncAfter->payload['rows'][0][0]['title']);
        $this->assertSame('PAUSED', $resEncAfter->payload['rows'][1][0]['badges'][0]['value']);
    }

    public function test_encadrement_exclut_taches_sans_in_progress_et_taches_post_live_coding(): void
    {
        $ctx = $this->seedContext();

        // Tâche 1 : 100 % terminée (APPROVED pour tous) -> doit être exclue
        $tacheDone = Tache::create([
            'titre' => 'Tâche Terminée ' . $ctx['uid'],
            'projet_id' => $ctx['projet1']->id,
            'ordre' => 1,
            'is_live_coding_task' => true,
            'reference' => 'TCH-DONE-' . $ctx['uid'],
        ]);
        $taDone = TacheAffectation::create([
            'tache_id' => $tacheDone->id,
            'affectation_projet_id' => $ctx['affActif']->id,
            'seuil_live_coding' => 50,
            'reference' => 'TA-DONE-' . $ctx['uid'],
        ]);
        RealisationTache::create([
            'tache_id' => $tacheDone->id,
            'tache_affectation_id' => $taDone->id,
            'realisation_projet_id' => $ctx['rp1']->id,
            'etat_realisation_tache_id' => $ctx['etats']['APPROVED']->id,
            'reference' => 'RT-DONE-' . $ctx['uid'],
        ]);

        // Tâche 2 : Live Coding déjà soumis/validé (is_live_coding=true & TO_APPROVE) -> doit être exclue
        $tachePostLc = Tache::create([
            'titre' => 'Tâche Post LC ' . $ctx['uid'],
            'projet_id' => $ctx['projet1']->id,
            'ordre' => 2,
            'is_live_coding_task' => true,
            'reference' => 'TCH-POSTLC-' . $ctx['uid'],
        ]);
        $taPostLc = TacheAffectation::create([
            'tache_id' => $tachePostLc->id,
            'affectation_projet_id' => $ctx['affActif']->id,
            'seuil_live_coding' => 50,
            'reference' => 'TA-POSTLC-' . $ctx['uid'],
        ]);
        RealisationTache::create([
            'tache_id' => $tachePostLc->id,
            'tache_affectation_id' => $taPostLc->id,
            'realisation_projet_id' => $ctx['rp1']->id,
            'etat_realisation_tache_id' => $ctx['etats']['TO_APPROVE']->id,
            'is_live_coding' => true,
            'reference' => 'RT-POSTLC-1-' . $ctx['uid'],
        ]);
        RealisationTache::create([
            'tache_id' => $tachePostLc->id,
            'tache_affectation_id' => $taPostLc->id,
            'realisation_projet_id' => $ctx['rp2']->id,
            'etat_realisation_tache_id' => $ctx['etats']['IN_PROGRESS']->id,
            'reference' => 'RT-POSTLC-2-' . $ctx['uid'],
        ]);

        // Tâche 3 : Sans Live Coding, même à TODO (0 IN_PROGRESS) -> doit être retenue en Slot 2
        $tacheTodo = Tache::create([
            'titre' => 'Tâche Sans LC TODO ' . $ctx['uid'],
            'projet_id' => $ctx['projet1']->id,
            'ordre' => 3,
            'is_live_coding_task' => true,
            'reference' => 'TCH-TODO-' . $ctx['uid'],
        ]);
        $taTodo = TacheAffectation::create([
            'tache_id' => $tacheTodo->id,
            'affectation_projet_id' => $ctx['affActif']->id,
            'seuil_live_coding' => 50,
            'reference' => 'TA-TODO-' . $ctx['uid'],
        ]);
        RealisationTache::create([
            'tache_id' => $tacheTodo->id,
            'tache_affectation_id' => $taTodo->id,
            'realisation_projet_id' => $ctx['rp1']->id,
            'etat_realisation_tache_id' => $ctx['etats']['TODO']->id,
            'reference' => 'RT-TODO-1-' . $ctx['uid'],
        ]);
        RealisationTache::create([
            'tache_id' => $tacheTodo->id,
            'tache_affectation_id' => $taTodo->id,
            'realisation_projet_id' => $ctx['rp2']->id,
            'etat_realisation_tache_id' => $ctx['etats']['APPROVED']->id,
            'reference' => 'RT-TODO-2-' . $ctx['uid'],
        ]);

        // Tâche 4 : En cours de Live Coding (IN_LIVE_CODING) -> reste prioritaire et verrouille l'affectation sans passer à Tâche 3
        $tacheRunning = Tache::create([
            'titre' => 'Tâche En Live Coding ' . $ctx['uid'],
            'projet_id' => $ctx['projet1']->id,
            'ordre' => 0,
            'is_live_coding_task' => true,
            'reference' => 'TCH-RUN-' . $ctx['uid'],
        ]);
        $taRunning = TacheAffectation::create([
            'tache_id' => $tacheRunning->id,
            'affectation_projet_id' => $ctx['affActif']->id,
            'seuil_live_coding' => 50,
            'reference' => 'TA-RUN-' . $ctx['uid'],
        ]);
        $wfRunning = WorkflowTache::firstOrCreate(
            ['code' => 'IN_LIVE_CODING'],
            ['titre' => 'IN_LIVE_CODING', 'ordre' => 5, 'reference' => 'IN_LIVE_CODING', 'sys_color_id' => $ctx['etats']['IN_PROGRESS']->sys_color_id]
        );
        $etatRunning = EtatRealisationTache::firstOrCreate(
            ['workflow_tache_id' => $wfRunning->id, 'formateur_id' => $ctx['formateur1']->id],
            ['nom' => 'IN_LIVE_CODING', 'sys_color_id' => $wfRunning->sys_color_id, 'reference' => 'IN_LC-' . $ctx['uid']]
        );
        RealisationTache::create([
            'tache_id' => $tacheRunning->id,
            'tache_affectation_id' => $taRunning->id,
            'realisation_projet_id' => $ctx['rp1']->id,
            'etat_realisation_tache_id' => $etatRunning->id,
            'is_live_coding' => true,
            'reference' => 'RT-RUN-' . $ctx['uid'],
        ]);
        RealisationTache::create([
            'tache_id' => $tacheRunning->id,
            'tache_affectation_id' => $taRunning->id,
            'realisation_projet_id' => $ctx['rp2']->id,
            'etat_realisation_tache_id' => $ctx['etats']['IN_PROGRESS']->id,
            'reference' => 'RT-RUN-FOLLOW-' . $ctx['uid'],
        ]);

        $res = app(EncadrementTacheEnCoursWidget::class)->getData($ctx['userFormateur1']);
        $this->assertSame(WidgetEtatEnum::DISPONIBLE, $res->etat);
        $this->assertCount(1, $res->payload['live_coding_summaries']);
        $this->assertSame($tacheRunning->titre, $res->payload['live_coding_summaries'][0]['tache_titre']);
        $this->assertSame(2, $res->payload['count']); // Présentateur IN_LIVE_CODING + apprenant IN_PROGRESS qui suit
        $this->assertSame('Présentateur LC', $res->payload['rows'][0][0]['badges'][1]['value']);
        $this->assertSame('Suit le Live Coding', $res->payload['rows'][1][0]['badges'][1]['value']);
        $this->assertStringContainsString('Tâches :', $res->payload['rows'][0][0]['badges'][2]['value']);
    }

    public function test_encadrement_retourne_une_seule_tache_par_projet_selon_priorite(): void
    {
        $ctx = $this->seedContext();

        $tacheOrdre2 = Tache::create([
            'titre' => 'Tâche Ordre 2 ' . $ctx['uid'],
            'projet_id' => $ctx['projet1']->id,
            'ordre' => 2,
            'is_live_coding_task' => true,
            'reference' => 'TCH-ORD2-' . $ctx['uid'],
        ]);
        $ta2 = TacheAffectation::create([
            'tache_id' => $tacheOrdre2->id,
            'affectation_projet_id' => $ctx['affActif']->id,
            'seuil_live_coding' => 50,
            'reference' => 'TA-ORD2-' . $ctx['uid'],
        ]);
        RealisationTache::create([
            'tache_id' => $tacheOrdre2->id,
            'tache_affectation_id' => $ta2->id,
            'realisation_projet_id' => $ctx['rp1']->id,
            'etat_realisation_tache_id' => $ctx['etats']['IN_PROGRESS']->id,
            'reference' => 'RT-ORD2-' . $ctx['uid'],
        ]);

        $tacheOrdre1 = Tache::create([
            'titre' => 'Tâche Ordre 1 ' . $ctx['uid'],
            'projet_id' => $ctx['projet1']->id,
            'ordre' => 1,
            'is_live_coding_task' => true,
            'reference' => 'TCH-ORD1-' . $ctx['uid'],
        ]);
        $ta1 = TacheAffectation::create([
            'tache_id' => $tacheOrdre1->id,
            'affectation_projet_id' => $ctx['affActif']->id,
            'seuil_live_coding' => 50,
            'reference' => 'TA-ORD1-' . $ctx['uid'],
        ]);
        RealisationTache::create([
            'tache_id' => $tacheOrdre1->id,
            'tache_affectation_id' => $ta1->id,
            'realisation_projet_id' => $ctx['rp2']->id,
            'etat_realisation_tache_id' => $ctx['etats']['IN_PROGRESS']->id,
            'reference' => 'RT-ORD1-' . $ctx['uid'],
        ]);

        $res = app(EncadrementTacheEnCoursWidget::class)->getData($ctx['userFormateur1']);
        $this->assertSame(WidgetEtatEnum::DISPONIBLE, $res->etat);
        $this->assertCount(1, $res->payload['live_coding_summaries']);
        $this->assertSame($tacheOrdre1->titre, $res->payload['live_coding_summaries'][0]['tache_titre']);
        $this->assertSame(1, $res->payload['count']);
    }

    public function test_taches_a_evaluer_p1_p2_et_valide_intermediaire_meme_tache_groupe(): void
    {
        $ctx = $this->seedContext();

        $tache = Tache::create([
            'titre' => 'Tâche Eval ' . $ctx['uid'],
            'projet_id' => $ctx['projet1']->id,
            'ordre' => 1,
            'is_live_coding_task' => true,
            'reference' => 'TCH-EV-' . $ctx['uid'],
        ]);
        $ta = TacheAffectation::create([
            'tache_id' => $tache->id,
            'affectation_projet_id' => $ctx['affActif']->id,
            'seuil_live_coding' => 50,
            'reference' => 'TA-EV-' . $ctx['uid'],
        ]);

        // rt1 en TO_APPROVE (pas de LC -> P2), rt2 en TO_APPROVE ayant fait le LiveCoding -> P1
        $rt1 = RealisationTache::create([
            'tache_id' => $tache->id,
            'tache_affectation_id' => $ta->id,
            'realisation_projet_id' => $ctx['rp1']->id,
            'etat_realisation_tache_id' => $ctx['etats']['TO_APPROVE']->id,
            'is_live_coding' => false,
            'reference' => 'RT-EV1-' . $ctx['uid'],
        ]);
        $rt2 = RealisationTache::create([
            'tache_id' => $tache->id,
            'tache_affectation_id' => $ta->id,
            'realisation_projet_id' => $ctx['rp2']->id,
            'etat_realisation_tache_id' => $ctx['etats']['TO_APPROVE']->id,
            'is_live_coding' => true,
            'reference' => 'RT-EV2-' . $ctx['uid'],
        ]);

        $w04 = app(TachesAEvaluerWidget::class);
        $res = $w04->getData($ctx['userFormateur1']);
        $this->assertSame(WidgetEtatEnum::DISPONIBLE, $res->etat);
        $this->assertCount(2, $res->payload['columns']);
        // P1 (rt2) en premier, P2 (rt1) en second
        $this->assertSame('Live Coding · Tuto', $res->payload['rows'][0][0]['badges'][0]['value']);
        $this->assertSame('Tâche normale', $res->payload['rows'][1][0]['badges'][0]['value']);

        // Refus 403 si un autre formateur tente passerPairsEnValideIntermediaire
        $this->actingAs($ctx['userFormateur2'])
            ->postJson(route('realisationTaches.passerPairsEnValideIntermediaire'), [
                'tache_id' => $tache->id,
                'groupe_id' => $ctx['groupe1']->id,
            ])
            ->assertStatus(403);

        // Succès pour formateur1 -> passe les 2 tâches TO_APPROVE du groupe1 à VALIDE_INTERMEDIAIRE
        $this->actingAs($ctx['userFormateur1'])
            ->postJson(route('realisationTaches.passerPairsEnValideIntermediaire'), [
                'tache_id' => $tache->id,
                'groupe_id' => $ctx['groupe1']->id,
            ])
            ->assertOk()
            ->assertJsonPath('updated_count', 2);

        $this->assertSame('VALIDE_INTERMEDIAIRE', $rt1->fresh('etatRealisationTache.workflowTache')->etatRealisationTache->workflowTache->code);
        $this->assertSame(WidgetEtatEnum::AUCUN_ENREGISTREMENT, $w04->getData($ctx['userFormateur1'])->etat);
    }

    public function test_taches_a_evaluer_valider_avec_pairs_et_livrables_et_context(): void
    {
        $ctx = $this->seedContext();

        $tache = Tache::create([
            'titre' => 'Tâche Livrables ' . $ctx['uid'],
            'projet_id' => $ctx['projet1']->id,
            'ordre' => 1,
            'is_live_coding_task' => true,
            'reference' => 'TCH-LIV-' . $ctx['uid'],
        ]);
        $ta = TacheAffectation::create([
            'tache_id' => $tache->id,
            'affectation_projet_id' => $ctx['affActif']->id,
            'seuil_live_coding' => 50,
            'reference' => 'TA-LIV-' . $ctx['uid'],
        ]);

        $rt1 = RealisationTache::create([
            'tache_id' => $tache->id,
            'tache_affectation_id' => $ta->id,
            'realisation_projet_id' => $ctx['rp1']->id,
            'etat_realisation_tache_id' => $ctx['etats']['TO_APPROVE']->id,
            'is_live_coding' => true,
            'reference' => 'RT-LIV1-' . $ctx['uid'],
        ]);
        $rt2 = RealisationTache::create([
            'tache_id' => $tache->id,
            'tache_affectation_id' => $ta->id,
            'realisation_projet_id' => $ctx['rp2']->id,
            'etat_realisation_tache_id' => $ctx['etats']['TO_APPROVE']->id,
            'is_live_coding' => false,
            'reference' => 'RT-LIV2-' . $ctx['uid'],
        ]);

        $contextProjet = new WidgetFilterContext(
            filiereId: null,
            groupeId: $ctx['groupe1']->id,
            projetId: $ctx['projet1']->id,
            resolvedGroupeIds: [$ctx['groupe1']->id],
            resolvedProjetIds: [$ctx['projet1']->id],
            roleScope: 'formateur',
            hasActiveFilter: true
        );

        $w04 = app(TachesAEvaluerWidget::class);
        $res = $w04->getData($ctx['userFormateur1'], null, $contextProjet);
        $this->assertSame(WidgetEtatEnum::DISPONIBLE, $res->etat);
        $this->assertSame('#1', $res->payload['rows'][0][0]['meta_items'][0]['prefix']);
        $this->assertSame($tache->titre, $res->payload['rows'][0][0]['meta_items'][0]['label']);
        $this->assertCount(1, $res->payload['rows'][0][0]['meta_items']); // Sans Projet/Groupe quand filtré sur Projet
        $this->assertSame('action_dropdown', $res->payload['rows'][0][1]['items'][0]['type']);
        $this->assertSame('Val. intermédiaire + Pairs (1)', $res->payload['rows'][0][1]['items'][0]['primary']['label']);
        $this->assertCount(4, $res->payload['rows'][0][1]['items'][0]['items']); // 4 choix dropdown
        $this->assertTrue($res->payload['rows'][0][1]['items'][1]['external']); // Éditer nouvel onglet
        $this->assertTrue($res->payload['rows'][0][1]['items'][2]['external']); // Afficher nouvel onglet
        $this->assertTrue($res->payload['rows'][0][1]['items'][3]['external']); // Liste du groupe nouvel onglet

        // Valider rt1 avec ses pairs en APPROVED -> rt1 APPROVED, rt2 APPROVED -> file vide
        $this->actingAs($ctx['userFormateur1'])
            ->postJson(route('realisationTaches.validerDepuisWidget', ['id' => $rt1->id]), [
                'target_code' => 'APPROVED',
                'avec_pairs' => true,
                'pairs_target_code' => 'APPROVED',
            ])
            ->assertOk()
            ->assertJsonPath('workflow_code', 'APPROVED')
            ->assertJsonPath('pairs_updated', 1);

        $this->assertSame('APPROVED', $rt1->fresh('etatRealisationTache.workflowTache')->etatRealisationTache->workflowTache->code);
        $this->assertSame('APPROVED', $rt2->fresh('etatRealisationTache.workflowTache')->etatRealisationTache->workflowTache->code);
        $this->assertSame(WidgetEtatEnum::AUCUN_ENREGISTREMENT, $w04->getData($ctx['userFormateur1'], null, $contextProjet)->etat);
    }

    public function test_widget_parametres_json_col_span_et_is_collapsed_et_duree_min(): void
    {
        $ctx = $this->seedContext();

        $w04 = app(TachesAEvaluerWidget::class);
        $this->assertSame('Tâches à valider', $w04->defaultName());

        // Enregistrement des préférences JSON (col_span + is_collapsed fusionnés)
        $widgetModel = \Modules\PkgWidgets\Models\Widget::where('reference', $w04->key())->first();
        if (!$widgetModel) {
            app(\Modules\PkgWidgets\Services\WidgetService::class)->syncFromRegistry();
            $widgetModel = \Modules\PkgWidgets\Models\Widget::where('reference', $w04->key())->firstOrFail();
        }
        $widgetModel->update(['is_active' => true]);

        $this->actingAs($ctx['userFormateur1'])
            ->postJson(route('widgetUtilisateurs.savePreference'), [
                'widget_id' => $widgetModel->id,
                'parametres' => ['col_span' => 2],
            ])
            ->assertOk();

        $this->actingAs($ctx['userFormateur1'])
            ->postJson(route('widgetUtilisateurs.savePreference'), [
                'widget_id' => $widgetModel->id,
                'parametres' => ['is_collapsed' => true],
            ])
            ->assertOk();

        $pref = \Modules\PkgWidgets\Models\WidgetUtilisateur::where('user_id', $ctx['userFormateur1']->id)
            ->where('widget_id', $widgetModel->id)
            ->firstOrFail();

        $this->assertSame(2, $pref->getParametre('col_span'));
        $this->assertTrue($pref->getParametre('is_collapsed'));

        $rendered = app(\Modules\PkgWidgets\Services\WidgetService::class)->renderWidget($widgetModel, $pref, $ctx['userFormateur1']);
        $this->assertStringContainsString('lg:col-span-2', $rendered['col_class']);
        $this->assertStringContainsString('data-display-mode="title"', $rendered['html']);
        $this->assertStringNotContainsString('fa-search-plus', $rendered['html']);

        // Enregistrement display_mode ('indicators') via save-preference + rejet 422 si invalide
        $this->actingAs($ctx['userFormateur1'])
            ->postJson(route('widgetUtilisateurs.savePreference'), [
                'widget_id' => $widgetModel->id,
                'parametres' => ['display_mode' => 'invalid_mode'],
            ])
            ->assertStatus(422);

        $this->actingAs($ctx['userFormateur1'])
            ->postJson(route('widgetUtilisateurs.savePreference'), [
                'widget_id' => $widgetModel->id,
                'parametres' => ['display_mode' => 'indicators', 'is_collapsed' => false],
            ])
            ->assertOk();

        $pref->refresh();
        $this->assertSame('indicators', $pref->getParametre('display_mode'));
        $this->assertFalse($pref->getParametre('is_collapsed'));

        $renderedIndicators = app(\Modules\PkgWidgets\Services\WidgetService::class)->renderWidget($widgetModel, $pref, $ctx['userFormateur1']);
        $this->assertStringContainsString('data-display-mode="indicators"', $renderedIndicators['html']);
        $this->assertStringNotContainsString('collapsed-card', $renderedIndicators['html']);

        // Enregistrement display_mode ('actions') via save-preference (Actions seules sans Indicateurs)
        $this->actingAs($ctx['userFormateur1'])
            ->postJson(route('widgetUtilisateurs.savePreference'), [
                'widget_id' => $widgetModel->id,
                'parametres' => ['display_mode' => 'actions', 'is_collapsed' => false],
            ])
            ->assertOk();

        $pref->refresh();
        $this->assertSame('actions', $pref->getParametre('display_mode'));
        $this->assertFalse($pref->getParametre('is_collapsed'));

        $renderedActions = app(\Modules\PkgWidgets\Services\WidgetService::class)->renderWidget($widgetModel, $pref, $ctx['userFormateur1']);
        $this->assertStringContainsString('data-display-mode="actions"', $renderedActions['html']);
        $this->assertStringNotContainsString('collapsed-card', $renderedActions['html']);
    }

    public function test_display_mode_controls_rendus_sur_widgets_table_liste_et_activite_groupe_seance(): void
    {
        $ctx = $this->seedContext();

        $tache = Tache::create([
            'titre' => 'Tâche Controls ' . $ctx['uid'],
            'projet_id' => $ctx['projet1']->id,
            'ordre' => 1,
            'is_live_coding_task' => true,
            'reference' => 'TCH-CTL-' . $ctx['uid'],
        ]);
        $ta = TacheAffectation::create([
            'tache_id' => $tache->id,
            'affectation_projet_id' => $ctx['affActif']->id,
            'seuil_live_coding' => 50,
            'reference' => 'TA-CTL-' . $ctx['uid'],
        ]);

        RealisationTache::create([
            'tache_id' => $tache->id,
            'tache_affectation_id' => $ta->id,
            'realisation_projet_id' => $ctx['rp1']->id,
            'etat_realisation_tache_id' => $ctx['etats']['IN_PROGRESS']->id,
            'reference' => 'RT-CTL-1-' . $ctx['uid'],
        ]);
        RealisationTache::create([
            'tache_id' => $tache->id,
            'tache_affectation_id' => $ta->id,
            'realisation_projet_id' => $ctx['rp2']->id,
            'etat_realisation_tache_id' => $ctx['etats']['TO_APPROVE']->id,
            'reference' => 'RT-CTL-2-' . $ctx['uid'],
        ]);

        $roleFormateur = Role::firstOrCreate(
            ['name' => Role::FORMATEUR_ROLE, 'guard_name' => 'web'],
            ['reference' => Role::FORMATEUR_ROLE]
        );

        $widgetsToTest = [
            EncadrementTacheEnCoursWidget::class,
            TachesAEvaluerWidget::class,
            \Modules\PkgWidgets\Widgets\SuiviTaches\ActiviteGroupeSeanceWidget::class,
        ];

        $renderedHtmls = [];
        foreach ($widgetsToTest as $widgetClass) {
            $handler = app($widgetClass);
            $widgetModel = \Modules\PkgWidgets\Models\Widget::firstOrCreate(
                ['reference' => $handler->key()],
                [
                    'name' => $handler->defaultName(),
                    'label' => $handler->defaultLabel(),
                    'type' => $handler->defaultType()->value,
                    'section' => $handler->defaultSection()->value,
                    'is_active' => true,
                ]
            );
            $widgetModel->update(['is_active' => true]);
            $widgetModel->roles()->syncWithoutDetaching([$roleFormateur->id]);

            $renderedHtmls[$handler->key()] = $handler->render($widgetModel, null, $ctx['userFormateur1'])['html'];
        }

        // Widget de type LISTE
        $listeHandler = new class extends \Modules\PkgWidgets\Widgets\AbstractWidget {
            public function key(): string
            {
                return 'DemoListeControlsWidget';
            }

            public function defaultName(): string
            {
                return 'Démo Liste';
            }

            public function defaultType(): \Modules\PkgWidgets\Enums\WidgetTypeEnum
            {
                return \Modules\PkgWidgets\Enums\WidgetTypeEnum::LISTE;
            }

            public function getData(User $user, ?\Modules\PkgWidgets\Models\WidgetUtilisateur $preference = null): \Modules\PkgWidgets\Widgets\WidgetDataResult
            {
                return \Modules\PkgWidgets\Widgets\WidgetDataResult::disponible([
                    'items' => [['text' => 'Élément test']],
                ]);
            }
        };
        $listeModel = new \Modules\PkgWidgets\Models\Widget([
            'reference' => $listeHandler->key(),
            'name' => $listeHandler->defaultName(),
            'label' => $listeHandler->defaultLabel(),
            'type' => \Modules\PkgWidgets\Enums\WidgetTypeEnum::LISTE->value,
        ]);
        $renderedHtmls['LISTE'] = $listeHandler->render($listeModel, null, $ctx['userFormateur1'])['html'];

        foreach ($renderedHtmls as $label => $html) {
            $this->assertStringContainsString('data-widget-display-mode-controls="1"', $html, "Missing controls on {$label}");
            $this->assertStringContainsString('data-widget-zone-toggle="indicators"', $html, "Missing indicators toggle on {$label}");
            $this->assertStringContainsString('data-widget-zone-toggle="actions"', $html, "Missing actions toggle on {$label}");
            $this->assertStringContainsString('data-widget-collapse-toggle="1"', $html, "Missing collapse toggle on {$label}");
            $this->assertStringContainsString('x-show="showIndicators"', $html, "Missing showIndicators on {$label}");
            $this->assertStringContainsString('x-show="showActions"', $html, "Missing showActions on {$label}");
            $this->assertStringNotContainsString('data-widget-cycle-mode-btn="1"', $html, "Legacy cycle button still present on {$label}");
        }
    }

    public function test_dashboard_ui_scale_persiste_dans_user_package_parametres_avec_bornes(): void
    {
        $ctx = $this->seedContext();

        // Rejet hors bornes (< 0.8 ou > 1.3)
        $this->actingAs($ctx['userFormateur1'])
            ->postJson(route('widgetUtilisateurs.saveDashboardSettings'), ['ui_scale' => 0.5])
            ->assertStatus(422);

        $this->actingAs($ctx['userFormateur1'])
            ->postJson(route('widgetUtilisateurs.saveDashboardSettings'), ['ui_scale' => 1.5])
            ->assertStatus(422);

        // Enregistrement valide dans user_package_parametres (package = PkgWidgets)
        $this->actingAs($ctx['userFormateur1'])
            ->postJson(route('widgetUtilisateurs.saveDashboardSettings'), ['ui_scale' => 1.2])
            ->assertOk()
            ->assertJsonPath('ui_scale', 1.2);

        $stored = app(\Modules\Core\Services\UserPackageParametreService::class)
            ->getParametre($ctx['userFormateur1']->id, 'PkgWidgets', 'ui_scale');
        $this->assertSame(1.2, (float) $stored);

        // Reset remet ui_scale à 1.0
        $this->actingAs($ctx['userFormateur1'])
            ->postJson(route('widgetUtilisateurs.resetPreferences'))
            ->assertOk()
            ->assertJsonPath('ui_scale', 1);

        $resetVal = app(\Modules\Core\Services\UserPackageParametreService::class)
            ->getParametre($ctx['userFormateur1']->id, 'PkgWidgets', 'ui_scale');
        $this->assertSame(1.0, (float) $resetVal);
    }

    public function test_encadrement_tache_en_cours_et_kpi_couvrent_n2_prototype_sans_is_live_coding_task(): void
    {
        $ctx = $this->seedContext();

        // Simuler le cas réel S0 : date_fin passée, tâches N1 terminées, et tâche Prototype / Live Coding N2 active avec is_live_coding_task = false
        $ctx['affActif']->update(['date_fin' => now()->subDays(2)->toDateString()]);

        $peN2 = \Modules\PkgCompetences\Models\PhaseEvaluation::firstOrCreate(
            ['code' => 'N2'],
            ['libelle' => 'Adapter', 'ordre' => 2, 'coefficient' => 1, 'reference' => 'PE-N2-' . $ctx['uid']]
        );
        $tacheProto = Tache::create([
            'titre' => 'Prototype N2 ' . $ctx['uid'],
            'projet_id' => $ctx['projet1']->id,
            'phase_evaluation_id' => $peN2->id,
            'ordre' => 27,
            'is_live_coding_task' => false,
            'reference' => 'TCH-PRO-' . $ctx['uid'],
        ]);
        $taProto = TacheAffectation::create([
            'tache_id' => $tacheProto->id,
            'affectation_projet_id' => $ctx['affActif']->id,
            'reference' => 'TA-PRO-' . $ctx['uid'],
        ]);

        RealisationTache::create([
            'tache_id' => $tacheProto->id,
            'tache_affectation_id' => $taProto->id,
            'realisation_projet_id' => $ctx['rp1']->id,
            'etat_realisation_tache_id' => $ctx['etats']['IN_PROGRESS']->id,
            'reference' => 'RT-PRO-1-' . $ctx['uid'],
        ]);
        RealisationTache::create([
            'tache_id' => $tacheProto->id,
            'tache_affectation_id' => $taProto->id,
            'realisation_projet_id' => $ctx['rp2']->id,
            'etat_realisation_tache_id' => $ctx['etats']['TO_APPROVE']->id,
            'reference' => 'RT-PRO-2-' . $ctx['uid'],
        ]);

        $filterCtx = new WidgetFilterContext(
            filiereId: null,
            groupeId: $ctx['groupe1']->id,
            projetId: $ctx['projet1']->id,
            resolvedGroupeIds: [$ctx['groupe1']->id],
            resolvedProjetIds: [$ctx['projet1']->id],
            roleScope: 'formateur',
            hasActiveFilter: true
        );

        $wEnc = app(EncadrementTacheEnCoursWidget::class);
        $resEnc = $wEnc->getData($ctx['userFormateur1'], null, $filterCtx);
        $this->assertSame(WidgetEtatEnum::DISPONIBLE, $resEnc->etat);
        $this->assertSame(1, $resEnc->payload['count']);
        $this->assertSame('encadrement_actif', $resEnc->payload['live_coding_summaries'][0]['mode']);
        $this->assertSame($tacheProto->titre, $resEnc->payload['live_coding_summaries'][0]['tache_titre']);

        // Vérifier que la barre de progression porte la couleur du niveau (N1=#17a2b8, N2=#6f42c1, N3=#28a745)
        $widgetEncModel = \Modules\PkgWidgets\Models\Widget::firstOrCreate(
            ['reference' => 'EncadrementTacheEnCoursWidget'],
            ['name' => $wEnc->defaultName(), 'label' => $wEnc->defaultLabel(), 'type' => 'table', 'section' => 'suivi_taches', 'is_active' => true]
        );
        $roleFormateur = Role::firstOrCreate(['name' => Role::FORMATEUR_ROLE, 'guard_name' => 'web'], ['reference' => Role::FORMATEUR_ROLE]);
        $widgetEncModel->roles()->syncWithoutDetaching([$roleFormateur->id]);
        $htmlEnc = $wEnc->render($widgetEncModel, null, $ctx['userFormateur1'], $filterCtx)['html'];
        $this->assertStringContainsString('background-color: var(--aui-brand);', $htmlEnc);
        $this->assertStringNotContainsString('bg-purple', $htmlEnc);

        $wKpi = app(EncadrementKpiWidget::class);
        $resKpi = $wKpi->getData($ctx['userFormateur1'], null, $filterCtx);
        $this->assertSame(WidgetEtatEnum::DISPONIBLE, $resKpi->etat);
        $this->assertNotEmpty($resKpi->payload['display_value']);
    }

    public function test_seuil_live_coding_widget_action_et_edition_tache_declenchent_live_coding(): void
    {
        $ctx = $this->seedContext();

        $sysColorId = $ctx['etats']['TO_APPROVE']->sys_color_id;
        $wfReadyLc = WorkflowTache::firstOrCreate(
            ['code' => 'READY_FOR_LIVE_CODING'],
            ['titre' => 'READY_FOR_LIVE_CODING', 'ordre' => 5, 'reference' => 'READY_FOR_LIVE_CODING', 'sys_color_id' => $sysColorId]
        );
        EtatRealisationTache::firstOrCreate(
            ['workflow_tache_id' => $wfReadyLc->id, 'formateur_id' => $ctx['formateur1']->id],
            ['nom' => 'Prêt pour Live Coding', 'sys_color_id' => $sysColorId, 'reference' => 'READY_FOR_LIVE_CODING-F1-' . $ctx['uid']]
        );

        // 1. Endpoint depuis le widget encadrement-tache-en-cours (1/2 = 50%, seuil initial 60% -> abaissé à 50%)
        $tache1 = Tache::create([
            'titre' => 'Tâche LC Widget ' . $ctx['uid'],
            'projet_id' => $ctx['projet1']->id,
            'ordre' => 1,
            'is_live_coding_task' => true,
            'seuil_live_coding' => 60,
            'reference' => 'TCH-LCW-' . $ctx['uid'],
        ]);
        $ta1 = TacheAffectation::create([
            'tache_id' => $tache1->id,
            'affectation_projet_id' => $ctx['affActif']->id,
            'seuil_live_coding' => 60,
            'pourcentage_realisation_cache' => 50,
            'reference' => 'TA-LCW-' . $ctx['uid'],
        ]);
        $rt1A = RealisationTache::create([
            'tache_id' => $tache1->id,
            'tache_affectation_id' => $ta1->id,
            'realisation_projet_id' => $ctx['rp1']->id,
            'etat_realisation_tache_id' => $ctx['etats']['TO_APPROVE']->id,
            'reference' => 'RT-LCW-1-' . $ctx['uid'],
        ]);
        RealisationTache::create([
            'tache_id' => $tache1->id,
            'tache_affectation_id' => $ta1->id,
            'realisation_projet_id' => $ctx['rp2']->id,
            'etat_realisation_tache_id' => $ctx['etats']['IN_PROGRESS']->id,
            'reference' => 'RT-LCW-2-' . $ctx['uid'],
        ]);

        // Refus 403 pour un formateur d'un autre projet
        $this->actingAs($ctx['userFormateur2'])
            ->postJson(route('tacheAffectations.updateSeuilLiveCoding', ['id' => $ta1->id]), [
                'seuil_live_coding' => 50,
            ])
            ->assertStatus(403);

        // Succès formateur1 -> priorité TacheAffectation sur Tache + lancement immédiat READY_FOR_LIVE_CODING
        $this->actingAs($ctx['userFormateur1'])
            ->postJson(route('tacheAffectations.updateSeuilLiveCoding', ['id' => $ta1->id]), [
                'seuil_live_coding' => 50,
            ])
            ->assertOk()
            ->assertJsonPath('seuil', 50)
            ->assertJsonPath('live_coding_lance', true);

        $this->assertSame(50, $ta1->fresh(['tache', 'affectationProjet'])->getSeuilLiveCoding());
        $this->assertTrue((bool) $rt1A->fresh()->is_live_coding);
        $this->assertSame('READY_FOR_LIVE_CODING', $rt1A->fresh('etatRealisationTache.workflowTache')->etatRealisationTache->workflowTache->code);

        // 2. Changement de seuil_live_coding directement sur la Tâche via TacheService::update -> lance le Live Coding
        $tache2 = Tache::create([
            'titre' => 'Tâche LC Form ' . $ctx['uid'],
            'projet_id' => $ctx['projet1']->id,
            'ordre' => 2,
            'is_live_coding_task' => true,
            'seuil_live_coding' => 70,
            'reference' => 'TCH-LCF-' . $ctx['uid'],
        ]);
        $ta2 = app(\Modules\PkgRealisationTache\Services\TacheAffectationService::class)
            ->getOrCreateTacheAffectation($tache2, $ctx['affActif']);
        $rt2A = RealisationTache::create([
            'tache_id' => $tache2->id,
            'tache_affectation_id' => $ta2->id,
            'realisation_projet_id' => $ctx['rp1']->id,
            'etat_realisation_tache_id' => $ctx['etats']['TO_APPROVE']->id,
            'reference' => 'RT-LCF-1-' . $ctx['uid'],
        ]);
        RealisationTache::create([
            'tache_id' => $tache2->id,
            'tache_affectation_id' => $ta2->id,
            'realisation_projet_id' => $ctx['rp2']->id,
            'etat_realisation_tache_id' => $ctx['etats']['IN_PROGRESS']->id,
            'reference' => 'RT-LCF-2-' . $ctx['uid'],
        ]);

        app(\Modules\PkgCreationTache\Services\TacheService::class)->update($tache2->id, [
            'seuil_live_coding' => 40,
        ]);

        $this->assertSame(40, $ta2->fresh(['tache', 'affectationProjet'])->getSeuilLiveCoding());
        $this->assertTrue((bool) $rt2A->fresh()->is_live_coding);
        $this->assertSame('READY_FOR_LIVE_CODING', $rt2A->fresh('etatRealisationTache.workflowTache')->etatRealisationTache->workflowTache->code);
    }

    public function test_widgets_liens_realisation_taches_portent_affectation_projet_id_et_tache_id(): void
    {
        $ctx = $this->seedContext();

        $tache = Tache::create([
            'titre' => 'Tâche Liens ' . $ctx['uid'],
            'projet_id' => $ctx['projet1']->id,
            'ordre' => 1,
            'is_live_coding_task' => true,
            'seuil_live_coding' => 50,
            'reference' => 'TCH-LNK-' . $ctx['uid'],
        ]);
        $ta = TacheAffectation::create([
            'tache_id' => $tache->id,
            'affectation_projet_id' => $ctx['affActif']->id,
            'seuil_live_coding' => 50,
            'reference' => 'TA-LNK-' . $ctx['uid'],
        ]);
        RealisationTache::create([
            'tache_id' => $tache->id,
            'tache_affectation_id' => $ta->id,
            'realisation_projet_id' => $ctx['rp1']->id,
            'etat_realisation_tache_id' => $ctx['etats']['IN_PROGRESS']->id,
            'reference' => 'RT-LNK1-' . $ctx['uid'],
        ]);
        RealisationTache::create([
            'tache_id' => $tache->id,
            'tache_affectation_id' => $ta->id,
            'realisation_projet_id' => $ctx['rp2']->id,
            'etat_realisation_tache_id' => $ctx['etats']['TO_APPROVE']->id,
            'reference' => 'RT-LNK2-' . $ctx['uid'],
        ]);

        // 1. EncadrementTacheEnCoursWidget : Consulter
        $resEnc = app(EncadrementTacheEnCoursWidget::class)->getData($ctx['userFormateur1']);
        $urlConsulter = $resEnc->payload['rows'][0][1]['items'][0]['url'];
        $this->assertStringContainsString('contextKey=realisationTache.index', $urlConsulter);
        $this->assertStringContainsString('RealisationProjet.Affectation_projet_id=' . $ctx['affActif']->id, $urlConsulter);
        $this->assertStringContainsString('tache_id=' . $tache->id, $urlConsulter);
        $this->assertStringNotContainsString('affectationProjet.projet_id', $urlConsulter);

        // 3. TachesAEvaluerWidget : Éditer, Afficher, Liste du groupe
        $resEval = app(TachesAEvaluerWidget::class)->getData($ctx['userFormateur1']);
        $evalActions = $resEval->payload['rows'][0][1]['items'];
        foreach ([1, 2, 3] as $actionIdx) {
            $u = $evalActions[$actionIdx]['url'];
            $this->assertStringContainsString('contextKey=realisationTache.index', $u);
            $this->assertStringContainsString('RealisationProjet.Affectation_projet_id=' . $ctx['affActif']->id, $u);
            $this->assertStringContainsString('tache_id=' . $tache->id, $u);
            $this->assertStringNotContainsString('affectationProjet.projet_id', $u);
        }
        $this->assertStringContainsString('RealisationProjet.AffectationProjet.Groupe_id=' . $ctx['groupe1']->id, $evalActions[3]['url']);
    }

    public function test_encadrement_live_coding_non_valide_action_tooltip_and_alert_countdown(): void
    {
        $ctx = $this->seedContext();
        Carbon::setTestNow(Carbon::parse('2026-12-31 10:00:00'));

        foreach (['edit-realisationTache', 'edit-etatRealisationTache', 'edit-tacheAffectation'] as $permName) {
            $perm = \Modules\PkgAutorisation\Models\Permission::firstOrCreate(
                ['name' => $permName, 'guard_name' => 'web'],
                ['reference' => $permName]
            );
            $roleF = Role::where('name', Role::FORMATEUR_ROLE)->first();
            if ($roleF && !$roleF->hasPermissionTo($perm)) {
                $roleF->givePermissionTo($perm);
            }
        }
        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();

        $sysColorId = $ctx['etats']['IN_PROGRESS']->sys_color_id;
        $wfReady = WorkflowTache::firstOrCreate(
            ['code' => 'READY_FOR_LIVE_CODING'],
            ['titre' => 'Prêt pour Live Coding', 'ordre' => 5, 'reference' => 'READY_FOR_LIVE_CODING', 'sys_color_id' => $sysColorId]
        );
        $etatReady = EtatRealisationTache::firstOrCreate(
            ['workflow_tache_id' => $wfReady->id, 'formateur_id' => $ctx['formateur1']->id],
            ['nom' => 'Prêt pour Live Coding', 'sys_color_id' => $sysColorId, 'reference' => 'READY-NV-' . $ctx['uid']]
        );
        $wfNotVal = WorkflowTache::firstOrCreate(
            ['code' => 'NOT_VALIDATED'],
            ['titre' => 'Non validée', 'ordre' => 9, 'reference' => 'NOT_VALIDATED', 'sys_color_id' => $sysColorId]
        );
        EtatRealisationTache::firstOrCreate(
            ['workflow_tache_id' => $wfNotVal->id, 'formateur_id' => $ctx['formateur1']->id],
            ['nom' => 'Non validée', 'sys_color_id' => $sysColorId, 'reference' => 'NV-ERT-' . $ctx['uid']]
        );

        $tache = Tache::create([
            'titre' => 'Tuto Live Coding N1 ' . $ctx['uid'],
            'projet_id' => $ctx['projet1']->id,
            'ordre' => 1,
            'is_live_coding_task' => true,
            'seuil_live_coding' => 50,
            'reference' => 'TCH-NV-' . $ctx['uid'],
        ]);
        $ta = TacheAffectation::create([
            'tache_id' => $tache->id,
            'affectation_projet_id' => $ctx['affActif']->id,
            'seuil_live_coding' => 50,
            'reference' => 'TA-NV-' . $ctx['uid'],
        ]);

        $rtPresenter = RealisationTache::create([
            'tache_id' => $tache->id,
            'tache_affectation_id' => $ta->id,
            'realisation_projet_id' => $ctx['rp1']->id,
            'etat_realisation_tache_id' => $etatReady->id,
            'is_live_coding' => true,
            'reference' => 'RT-NV-P-' . $ctx['uid'],
        ]);
        $rtFollower = RealisationTache::create([
            'tache_id' => $tache->id,
            'tache_affectation_id' => $ta->id,
            'realisation_projet_id' => $ctx['rp2']->id,
            'etat_realisation_tache_id' => $ctx['etats']['IN_PROGRESS']->id,
            'reference' => 'RT-NV-F-' . $ctx['uid'],
        ]);

        // Présentateur sélectionné il y a 2 minutes => 3 minutes (180 s) restantes avant notification formateur
        $ta->update([
            'apprenant_live_coding_cache' => [
                'apprenant' => 'Apprenant N1',
                'realisation_tache_id' => $rtPresenter->id,
                'date' => now()->subMinutes(2)->toDateTimeString(),
            ],
        ]);

        $widgetModel = \Modules\PkgWidgets\Models\Widget::where('reference', 'EncadrementTacheEnCoursWidget')->first()
            ?? new \Modules\PkgWidgets\Models\Widget([
                'reference' => 'EncadrementTacheEnCoursWidget',
                'name' => 'Encadrement tâche en cours',
                'type' => 'table',
            ]);
        if ($widgetModel->exists) {
            $widgetModel->roles()->syncWithoutDetaching(Role::where('name', Role::FORMATEUR_ROLE)->pluck('id')->all());
        }

        \Illuminate\Support\Facades\Cache::flush();
        \Modules\PkgRealisationTache\Services\TacheAffectationService::flushWidgetMemoCache();
        app(\Modules\PkgStatistiques\Services\StatEngine::class)->resetRequestMemo();

        $wEnc = app(EncadrementTacheEnCoursWidget::class);
        $userF1 = $ctx['userFormateur1']->fresh('roles', 'formateur');
        $res = $wEnc->getData($userF1);

        $this->assertSame(WidgetEtatEnum::DISPONIBLE, $res->etat);
        $summary = $res->payload['live_coding_summaries'][0];
        $this->assertSame(5, $summary['live_coding_alert_delay_minutes']);
        $this->assertSame(180, $summary['live_coding_alert_remaining_seconds']);
        $this->assertNotEmpty($summary['live_coding_alert_deadline_iso']);
        $this->assertNull($summary['live_coding_alert_sent_at']);

        // Vérification rendu HTML : compte à rebours + action Non valide + infobulle au survol
        $rendered = $wEnc->render($widgetModel, null, $userF1);
        $html = $rendered['html'];
        $this->assertStringContainsString('data-lc-alert-countdown="1"', $html);
        $this->assertStringContainsString('03:00', $html);
        $this->assertStringContainsString('Non valide', $html);
        $this->assertStringContainsString('data-widget-action-tooltip="1"', $html);
        $this->assertStringContainsString('assis avec le présentateur de Live Coding devant l’écran', $html);

        // Un autre formateur ne peut pas mettre la tâche en Non valide (403)
        $this->actingAs($ctx['userFormateur2']->fresh('roles', 'formateur'))
            ->postJson(route('realisationTaches.mettreEnNonValideDepuisWidget', ['id' => $rtFollower->id]))
            ->assertStatus(403);

        // Le formateur propriétaire met la tâche du suiveur en Non valide (NOT_VALIDATED)
        $this->actingAs($userF1)
            ->postJson(route('realisationTaches.mettreEnNonValideDepuisWidget', ['id' => $rtFollower->id]))
            ->assertOk()
            ->assertJson([
                'success' => true,
                'workflow_code' => 'NOT_VALIDATED',
            ]);

        $this->assertSame('NOT_VALIDATED', $rtFollower->fresh('etatRealisationTache.workflowTache')->etatRealisationTache->workflowTache->code);
        $this->assertTrue(
            HistoriqueRealisationTache::where('realisation_tache_id', $rtFollower->id)
                ->where('changement', 'like', '%présentateur de Live Coding devant%')
                ->exists()
        );

        // Impossible sur une tâche déjà validée (422)
        $rtFollower->update(['etat_realisation_tache_id' => $ctx['etats']['APPROVED']->id]);
        $this->actingAs($userF1)
            ->postJson(route('realisationTaches.mettreEnNonValideDepuisWidget', ['id' => $rtFollower->id]))
            ->assertStatus(422);

        // Après dépassement des 5 minutes -> notification formateur envoyée et badge "sent" affiché
        Carbon::setTestNow(Carbon::parse('2026-12-31 10:05:00'));
        \Illuminate\Support\Facades\Cache::flush();
        \Modules\PkgRealisationTache\Services\TacheAffectationService::flushWidgetMemoCache();
        app(\Modules\PkgStatistiques\Services\StatEngine::class)->resetRequestMemo();

        $renderedAfter = $wEnc->render($widgetModel, null, $userF1);
        $this->assertStringContainsString('data-lc-alert-status="sent"', $renderedAfter['html']);
        $this->assertNotEmpty($ta->fresh()->apprenant_live_coding_cache['trainer_delay_alert_sent_at'] ?? null);
    }
}
