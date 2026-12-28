<?php

namespace Tests\Feature\PkgWidgets\Widget;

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
use Modules\PkgAutorisation\Models\Permission;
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
use Modules\PkgRealisationTache\Services\RealisationTacheService;
use Modules\PkgTableauBord\Services\Traits\DashboardIndicateur01Trait;
use Modules\PkgWidgets\Enums\WidgetEtatEnum;
use Modules\PkgWidgets\Models\Widget;
use Modules\PkgWidgets\Widgets\AbstractWidget;
use Modules\PkgWidgets\Widgets\SuiviTaches\ActiviteGroupeSeanceWidget;
use Modules\PkgWidgets\Widgets\SuiviTaches\EncadrementTacheEnCoursWidget;
use Modules\PkgWidgets\Widgets\SuiviTaches\RemediationBlocageWidget;
use Modules\PkgWidgets\Widgets\SuiviTaches\TachesAEvaluerWidget;
use Modules\PkgWidgets\Widgets\WidgetFilterContext;
use Tests\TestCase;

class DashboardWidgetsUxEnhancementsTest extends TestCase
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
        Carbon::setTestNow(Carbon::parse('2026-12-28 12:00:00'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function seedContext(): array
    {
        $uid = strtoupper(Str::random(6));
        $annee = app(AnneeFormationService::class)->getCurrentAnneeFormation();
        $filiere = Filiere::first() ?? Filiere::create(['code' => 'FIL-' . $uid, 'nom' => 'Filière ' . $uid, 'reference' => 'FIL-' . $uid]);
        $sysColor = SysColor::first() ?? SysColor::create(['name' => 'info', 'hex' => '#17a2b8', 'reference' => 'info-' . $uid]);

        $roleFormateur = Role::firstOrCreate(['name' => Role::FORMATEUR_ROLE, 'guard_name' => 'web'], ['reference' => Role::FORMATEUR_ROLE]);
        $roleApprenant = Role::firstOrCreate(['name' => Role::APPRENANT_ROLE, 'guard_name' => 'web'], ['reference' => Role::APPRENANT_ROLE]);
        $permSuivi = Permission::firstOrCreate(['name' => 'index-suiviAccompagnement', 'guard_name' => 'web']);
        $roleFormateur->givePermissionTo($permSuivi);

        $userFormateur = User::create([
            'name' => 'Formateur UX ' . $uid,
            'email' => 'form.ux.' . strtolower($uid) . '@example.test',
            'password' => Hash::make('password'),
            'reference' => 'USR-UXF-' . $uid,
            'must_change_password' => false,
        ]);
        $userFormateur->assignRole($roleFormateur);

        $formateur = Formateur::create([
            'matricule' => 'MAT-UXF-' . $uid,
            'nom' => 'Formateur',
            'prenom' => 'UX ' . $uid,
            'user_id' => $userFormateur->id,
            'reference' => 'FRM-UXF-' . $uid,
        ]);

        $groupe = Groupe::create([
            'code' => 'DMB101-' . $uid,
            'nom' => 'Groupe ' . $uid,
            'annee_formation_id' => $annee->id,
            'reference' => 'GRP-UX-' . $uid,
        ]);
        $formateur->groupes()->attach([$groupe->id]);

        $userApp = User::create([
            'name' => 'App UX ' . $uid,
            'email' => 'app.ux.' . strtolower($uid) . '@example.test',
            'password' => Hash::make('password'),
            'reference' => 'USR-UXA-' . $uid,
            'must_change_password' => false,
        ]);
        $userApp->assignRole($roleApprenant);
        $apprenant = Apprenant::create([
            'nom' => 'Amaghouch',
            'prenom' => 'Ayoub ' . $uid,
            'prenom_arab' => 'اسم',
            'nom_arab' => 'نسب',
            'tele_num' => '0600000099',
            'matricule' => 'MAT-UXA-' . $uid,
            'sexe' => 'M',
            'actif' => true,
            'user_id' => $userApp->id,
            'reference' => 'APP-UX-' . $uid,
        ]);
        $groupe->apprenants()->attach([$apprenant->id]);

        $etatRp = EtatsRealisationProjet::firstOrCreate(
            ['code' => 'IN_PROGRESS'],
            ['ordre' => 2, 'titre' => 'En cours', 'reference' => 'IN_PROGRESS', 'sys_color_id' => $sysColor->id]
        );

        $etats = [];
        foreach (['IN_PROGRESS', 'TO_APPROVE', 'BESOIN_AIDE'] as $code) {
            $wf = WorkflowTache::firstOrCreate(
                ['code' => $code],
                ['titre' => $code, 'ordre' => 1, 'reference' => $code, 'sys_color_id' => $sysColor->id]
            );
            $etats[$code] = EtatRealisationTache::firstOrCreate(
                ['workflow_tache_id' => $wf->id, 'formateur_id' => $formateur->id],
                ['nom' => $code, 'sys_color_id' => $sysColor->id, 'reference' => $code . '-UX-' . $uid]
            );
        }

        Auth::login($userFormateur);

        $projet = Projet::create([
            'titre' => 'S1-N3 Création Page Accueil ' . $uid,
            'travail_a_faire' => 'Travail test',
            'critere_de_travail' => 'Critères test',
            'nombre_jour' => 5,
            'formateur_id' => $formateur->id,
            'filiere_id' => $filiere->id,
            'groupe_id' => $groupe->id,
            'reference' => 'PRJ-UX-' . $uid,
        ]);

        $affectation = AffectationProjet::create([
            'projet_id' => $projet->id,
            'groupe_id' => $groupe->id,
            'annee_formation_id' => $annee->id,
            'date_debut' => now()->subDays(5)->toDateString(),
            'date_fin' => now()->addDays(5)->toDateString(),
            'seuil_live_coding' => 50,
            'reference' => 'AFF-UX-' . $uid,
        ]);

        $rp = RealisationProjet::create([
            'affectation_projet_id' => $affectation->id,
            'apprenant_id' => $apprenant->id,
            'etats_realisation_projet_id' => $etatRp->id,
            'date_debut' => now()->subDays(4)->toDateString(),
            'reference' => 'RP-UX-' . $uid,
        ]);

        return compact('uid', 'userFormateur', 'formateur', 'groupe', 'apprenant', 'projet', 'affectation', 'rp', 'etats', 'sysColor');
    }

    public function test_format_duree_conversion_en_jours_des_24h(): void
    {
        $this->assertSame('45 min', AbstractWidget::formatDureeMinutes(45));
        $this->assertSame('5h 30min', AbstractWidget::formatDureeMinutes(330));
        $this->assertSame('1j', AbstractWidget::formatDureeMinutes(1440));
        $this->assertSame('2j 22h', AbstractWidget::formatDureeMinutes(4234));
        $this->assertSame('3j', AbstractWidget::formatDureeHeures(72));
        $traitObj = new class {
            use DashboardIndicateur01Trait;
        };
        $this->assertSame('2j 22h', $traitObj->formaterDureeMinutes(4234));
    }

    public function test_taches_a_evaluer_affiche_jours_et_structure_ui_tache_projet(): void
    {
        $ctx = $this->seedContext();

        $tache = Tache::create([
            'titre' => 'Tuto Séquence Diagramme ' . $ctx['uid'],
            'projet_id' => $ctx['projet']->id,
            'ordre' => 6,
            'reference' => 'TCH-UX6-' . $ctx['uid'],
        ]);
        $ta = TacheAffectation::create([
            'tache_id' => $tache->id,
            'affectation_projet_id' => $ctx['affectation']->id,
            'reference' => 'TA-UX6-' . $ctx['uid'],
        ]);

        $submittedAt = now()->subMinutes(4234); // 70h 34min -> 2j 22h
        $rt = RealisationTache::create([
            'tache_id' => $tache->id,
            'tache_affectation_id' => $ta->id,
            'realisation_projet_id' => $ctx['rp']->id,
            'etat_realisation_tache_id' => $ctx['etats']['TO_APPROVE']->id,
            'reference' => 'RT-UX6-' . $ctx['uid'],
        ]);
        DB::table('realisation_taches')->where('id', $rt->id)->update(['updated_at' => $submittedAt]);
        HistoriqueRealisationTache::create([
            'realisation_tache_id' => $rt->id,
            'changement' => 'État : À évaluer',
            'user_id' => $ctx['userFormateur']->id,
            'dateModification' => $submittedAt,
            'is_live_coding' => false,
            'reference' => 'HIST-UX6-' . $ctx['uid'],
        ]);

        $res = app(TachesAEvaluerWidget::class)->getData($ctx['userFormateur']);
        $this->assertSame(WidgetEtatEnum::DISPONIBLE, $res->etat);

        $stackCell = $res->payload['rows'][0][0];
        $badgeValues = array_column($stackCell['badges'], 'value');
        $this->assertContains('2j 22h (> 48h)', $badgeValues);
        $this->assertArrayNotHasKey('subtitle', $stackCell);
        $this->assertSame('#6', $stackCell['meta_items'][0]['prefix']);
        $this->assertSame($tache->titre, $stackCell['meta_items'][0]['label']);
        $this->assertSame($ctx['projet']->titre, $stackCell['meta_items'][1]['label']);
        $this->assertSame($ctx['groupe']->code, $stackCell['meta_items'][1]['badge']);
    }

    public function test_remediation_blocage_exclut_traites_et_ouvre_modal_footer(): void
    {
        $ctx = $this->seedContext();

        $tache = Tache::create([
            'titre' => 'Tuto W06 ' . $ctx['uid'],
            'projet_id' => $ctx['projet']->id,
            'ordre' => 1,
            'reference' => 'TCH-W06-' . $ctx['uid'],
        ]);
        $ta = TacheAffectation::create([
            'tache_id' => $tache->id,
            'affectation_projet_id' => $ctx['affectation']->id,
            'reference' => 'TA-W06-' . $ctx['uid'],
        ]);
        $rt = RealisationTache::create([
            'tache_id' => $tache->id,
            'tache_affectation_id' => $ta->id,
            'realisation_projet_id' => $ctx['rp']->id,
            'etat_realisation_tache_id' => $ctx['etats']['IN_PROGRESS']->id,
            'reference' => 'RT-W06-' . $ctx['uid'],
        ]);

        if (Schema::hasTable('suivi_accompagnements')) {
            DB::table('suivi_accompagnements')->insert([
                'realisation_tache_id' => $rt->id,
                'formateur_id' => $ctx['formateur']->id,
                'type_remediation' => 'INDIVIDUELLE',
                'diagnostic' => 'Déjà traité',
                'est_resolu' => 1,
                'est_traite' => 1,
                'traite_le' => now(),
                'reference' => 'SUIVI-TR-' . $ctx['uid'],
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $filterCtx = new WidgetFilterContext(
            filiereId: null,
            groupeId: $ctx['groupe']->id,
            projetId: $ctx['projet']->id,
            resolvedGroupeIds: [$ctx['groupe']->id],
            resolvedProjetIds: [$ctx['projet']->id],
            roleScope: 'formateur',
            hasActiveFilter: true
        );

        $res = app(RemediationBlocageWidget::class)->getData($ctx['userFormateur'], null, $filterCtx);
        $this->assertSame(WidgetEtatEnum::DISPONIBLE, $res->etat);
        $this->assertSame(0, $res->payload['count']);
        $this->assertArrayNotHasKey('treated_rows', $res->payload);
        $this->assertTrue($res->payload['link_modal']);
        $this->assertStringContainsString('embedded=1', $res->payload['link_modal_url']);

        $widgetModel = Widget::firstOrCreate(
            ['reference' => 'RemediationBlocageWidget'],
            ['name' => "Besoin d'aide & Blocages", 'label' => 'Blocages', 'type' => 'table', 'section' => 'suivi_taches', 'is_active' => true]
        );
        $widgetModel->roles()->syncWithoutDetaching(Role::where('name', Role::FORMATEUR_ROLE)->pluck('id')->all());
        $html = app(RemediationBlocageWidget::class)->render($widgetModel, null, $ctx['userFormateur'], $filterCtx)['html'];
        $this->assertStringContainsString('data-w06-suivi-modal-btn="1"', $html);
        $this->assertStringContainsString('Suivi des accompagnements', $html);
        $this->assertStringNotContainsString('data-w06-tab="treated"', $html);

        $this->actingAs($ctx['userFormateur'])
            ->get(route('suiviAccompagnements.index', ['embedded' => 1]))
            ->assertOk()
            ->assertDontSee('layouts-sidebar-nav');
    }

    public function test_activite_groupe_seance_affiche_aucun_probleme_et_garde_accordions_n1_fermes(): void
    {
        $ctx = $this->seedContext();

        $tache = Tache::create([
            'titre' => 'Lab Conforme ' . $ctx['uid'],
            'projet_id' => $ctx['projet']->id,
            'ordre' => 1,
            'reference' => 'TCH-W03-' . $ctx['uid'],
        ]);
        $ta = TacheAffectation::create([
            'tache_id' => $tache->id,
            'affectation_projet_id' => $ctx['affectation']->id,
            'reference' => 'TA-W03-' . $ctx['uid'],
        ]);
        RealisationTache::create([
            'tache_id' => $tache->id,
            'tache_affectation_id' => $ta->id,
            'realisation_projet_id' => $ctx['rp']->id,
            'etat_realisation_tache_id' => $ctx['etats']['IN_PROGRESS']->id,
            'reference' => 'RT-W03-' . $ctx['uid'],
        ]);

        $filterCtx = new WidgetFilterContext(
            filiereId: null,
            groupeId: $ctx['groupe']->id,
            projetId: $ctx['projet']->id,
            resolvedGroupeIds: [$ctx['groupe']->id],
            resolvedProjetIds: [$ctx['projet']->id],
            roleScope: 'formateur',
            hasActiveFilter: true
        );

        $widgetModel = Widget::firstOrCreate(
            ['reference' => 'ActiviteGroupeSeanceWidget'],
            ['name' => 'Activité du groupe en séance', 'label' => 'Alertes', 'type' => 'table', 'section' => 'suivi_taches', 'is_active' => true]
        );
        $widgetModel->roles()->syncWithoutDetaching(Role::where('name', Role::FORMATEUR_ROLE)->pluck('id')->all());

        $rendered = app(ActiviteGroupeSeanceWidget::class)->render($widgetModel, null, $ctx['userFormateur'], $filterCtx);
        $html = $rendered['html'];
        $this->assertStringContainsString("activeFilter: 'grands_problemes'", $html);
        $this->assertStringContainsString('data-w03-no-problem="1"', $html);
        $this->assertStringContainsString('Aucun élément pour ce filtre', $html);
        $this->assertStringContainsString('Aucune action à faire', $html);
        $this->assertStringNotContainsString('"niveau_N1":true', $html);
        $this->assertStringContainsString('this.openTasks[k] = false;', $html);
    }

    public function test_filtre_projet_formateur_exclut_projets_autres_formateurs(): void
    {
        $ctx = $this->seedContext();
        $uid = $ctx['uid'];

        $userAutreForm = User::create([
            'name' => 'Autre Form ' . $uid,
            'email' => 'autre.form.' . strtolower($uid) . '@example.test',
            'password' => Hash::make('password'),
            'reference' => 'USR-AF-' . $uid,
            'must_change_password' => false,
        ]);
        $autreForm = Formateur::create([
            'matricule' => 'MAT-AF-' . $uid,
            'nom' => 'Autre',
            'prenom' => 'Formateur ' . $uid,
            'user_id' => $userAutreForm->id,
            'reference' => 'FRM-AF-' . $uid,
        ]);

        $projetAutre = Projet::create([
            'titre' => 'Projet Autre Formateur ' . $uid,
            'travail_a_faire' => 'Travail autre',
            'critere_de_travail' => 'Critères',
            'nombre_jour' => 3,
            'formateur_id' => $autreForm->id,
            'filiere_id' => $ctx['projet']->filiere_id,
            'groupe_id' => $ctx['groupe']->id,
            'reference' => 'PRJ-AF-' . $uid,
        ]);
        AffectationProjet::create([
            'projet_id' => $projetAutre->id,
            'groupe_id' => $ctx['groupe']->id,
            'annee_formation_id' => $ctx['affectation']->annee_formation_id,
            'date_debut' => now()->subDays(2)->toDateString(),
            'date_fin' => now()->addDays(4)->toDateString(),
            'reference' => 'AFF-AF-' . $uid,
        ]);

        $opts = WidgetFilterContext::optionsForUser($ctx['userFormateur']);
        $projetIds = array_column($opts['projets'], 'id');
        $this->assertContains((string) $ctx['projet']->id, $projetIds);
        $this->assertNotContains((string) $projetAutre->id, $projetIds);

        $filterCtx = WidgetFilterContext::fromRequest($ctx['userFormateur'], ['projet_id' => $projetAutre->id]);
        $this->assertNull($filterCtx->projetId);
        $this->assertNotContains($projetAutre->id, $filterCtx->resolvedProjetIds);
    }

    public function test_w05_auto_lance_live_coding_au_seuil_et_filtre_situations(): void
    {
        $ctx = $this->seedContext();
        $rtService = app(RealisationTacheService::class);

        $wfReady = WorkflowTache::firstOrCreate(
            ['code' => 'READY_FOR_LIVE_CODING'],
            ['titre' => 'Prêt pour Live Coding', 'ordre' => 4, 'reference' => 'READY_FOR_LIVE_CODING', 'sys_color_id' => $ctx['sysColor']->id]
        );
        EtatRealisationTache::firstOrCreate(
            ['workflow_tache_id' => $wfReady->id, 'formateur_id' => $ctx['formateur']->id],
            ['nom' => 'Prêt LC', 'sys_color_id' => $ctx['sysColor']->id, 'reference' => 'READY-LC-' . $ctx['uid']]
        );

        $tache1 = Tache::create([
            'titre' => 'Tuto Auto LC ' . $ctx['uid'],
            'projet_id' => $ctx['projet']->id,
            'ordre' => 1,
            'is_live_coding_task' => true,
            'seuil_live_coding' => 50,
            'reference' => 'TCH-ALC1-' . $ctx['uid'],
        ]);
        $ta1 = TacheAffectation::create([
            'tache_id' => $tache1->id,
            'affectation_projet_id' => $ctx['affectation']->id,
            'seuil_live_coding' => 50,
            'reference' => 'TA-ALC1-' . $ctx['uid'],
        ]);

        $rt = RealisationTache::create([
            'tache_id' => $tache1->id,
            'tache_affectation_id' => $ta1->id,
            'realisation_projet_id' => $ctx['rp']->id,
            'etat_realisation_tache_id' => $ctx['etats']['IN_PROGRESS']->id,
            'reference' => 'RT-ALC1-' . $ctx['uid'],
        ]);

        // Passage à TO_APPROVE (100% >= 50%) déclenche automatiquement READY_FOR_LIVE_CODING
        $rtService->update($rt->id, [
            'etat_realisation_tache_id' => $ctx['etats']['TO_APPROVE']->id,
        ]);

        $freshRt = $rt->fresh('etatRealisationTache.workflowTache');
        $this->assertTrue((bool) $freshRt->is_live_coding);
        $this->assertSame('READY_FOR_LIVE_CODING', $freshRt->etatRealisationTache->workflowTache->code);

        $res = app(EncadrementTacheEnCoursWidget::class)->getData($ctx['userFormateur']);
        $this->assertSame(WidgetEtatEnum::DISPONIBLE, $res->etat);
        $this->assertSame($tache1->titre, $res->payload['live_coding_summaries'][0]['tache_titre']);
        $this->assertSame(['all', 'live_coding'], array_column($res->payload['indicators'], 'filter_key'));
    }

    public function test_w06_conserve_cause_entree_apres_retour_en_cours(): void
    {
        $ctx = $this->seedContext();
        $rtService = app(RealisationTacheService::class);

        $tache = Tache::create([
            'titre' => 'Tuto Cause W06 ' . $ctx['uid'],
            'projet_id' => $ctx['projet']->id,
            'ordre' => 1,
            'reference' => 'TCH-CW06-' . $ctx['uid'],
        ]);
        $ta = TacheAffectation::create([
            'tache_id' => $tache->id,
            'affectation_projet_id' => $ctx['affectation']->id,
            'reference' => 'TA-CW06-' . $ctx['uid'],
        ]);
        $rt = RealisationTache::create([
            'tache_id' => $tache->id,
            'tache_affectation_id' => $ta->id,
            'realisation_projet_id' => $ctx['rp']->id,
            'etat_realisation_tache_id' => $ctx['etats']['IN_PROGRESS']->id,
            'reference' => 'RT-CW06-' . $ctx['uid'],
        ]);

        $rtService->demanderAideRemediation($rt->id, $ctx['userFormateur']);
        $rtService->reprendreDepuisBesoinAide($rt->id, $ctx['userFormateur']);

        $res = app(RemediationBlocageWidget::class)->getData($ctx['userFormateur']);
        $this->assertSame(WidgetEtatEnum::DISPONIBLE, $res->etat);
        $this->assertSame(1, $res->payload['count']);
        $this->assertStringContainsString('Cause :', (string) ($res->payload['rows'][0][1]['subtitle'] ?? ''));
        $this->assertStringContainsString('Demande d’aide volontaire', (string) ($res->payload['rows'][0][1]['subtitle'] ?? ''));
    }

    public function test_w03_autoriser_parallele_retire_grand_probleme_et_w04_est_renomme_en_bdd(): void
    {
        $this->assertTrue(Schema::hasColumn('realisation_taches', 'is_parallel_allowed'));
        $this->assertSame(
            'Tâches à valider',
            DB::table('widgets')->where('reference', 'TachesAEvaluerWidget')->value('name')
        );

        $ctx = $this->seedContext();

        $t1 = Tache::create([
            'titre' => 'Tâche Principale ' . $ctx['uid'],
            'projet_id' => $ctx['projet']->id,
            'ordre' => 1,
            'reference' => 'TCH-PAR1-' . $ctx['uid'],
        ]);
        $t2 = Tache::create([
            'titre' => 'Tâche Parallèle ' . $ctx['uid'],
            'projet_id' => $ctx['projet']->id,
            'ordre' => 2,
            'reference' => 'TCH-PAR2-' . $ctx['uid'],
        ]);
        $ta1 = TacheAffectation::create(['tache_id' => $t1->id, 'affectation_projet_id' => $ctx['affectation']->id, 'reference' => 'TA-PAR1-' . $ctx['uid']]);
        $ta2 = TacheAffectation::create(['tache_id' => $t2->id, 'affectation_projet_id' => $ctx['affectation']->id, 'reference' => 'TA-PAR2-' . $ctx['uid']]);

        RealisationTache::create([
            'tache_id' => $t1->id,
            'tache_affectation_id' => $ta1->id,
            'realisation_projet_id' => $ctx['rp']->id,
            'etat_realisation_tache_id' => $ctx['etats']['IN_PROGRESS']->id,
            'reference' => 'RT-PAR1-' . $ctx['uid'],
        ]);
        $rtParallel = RealisationTache::create([
            'tache_id' => $t2->id,
            'tache_affectation_id' => $ta2->id,
            'realisation_projet_id' => $ctx['rp']->id,
            'etat_realisation_tache_id' => $ctx['etats']['IN_PROGRESS']->id,
            'reference' => 'RT-PAR2-' . $ctx['uid'],
        ]);

        $filterCtx = new WidgetFilterContext(
            filiereId: null,
            groupeId: $ctx['groupe']->id,
            projetId: $ctx['projet']->id,
            resolvedGroupeIds: [$ctx['groupe']->id],
            resolvedProjetIds: [$ctx['projet']->id],
            roleScope: 'formateur',
            hasActiveFilter: true
        );

        $before = app(ActiviteGroupeSeanceWidget::class)->getData($ctx['userFormateur'], null, $filterCtx);
        $this->assertSame(1, $before->payload['grands_problemes_count']);

        $this->actingAs($ctx['userFormateur'])
            ->postJson(route('realisationTaches.autoriserParallele', ['id' => $rtParallel->id]))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('is_parallel_allowed', true);

        $this->assertTrue((bool) $rtParallel->fresh()->is_parallel_allowed);

        $after = app(ActiviteGroupeSeanceWidget::class)->getData($ctx['userFormateur'], null, $filterCtx);
        $this->assertSame(0, $after->payload['grands_problemes_count']);
        $this->assertSame(100, $after->payload['conformite_pct']);
    }
}
