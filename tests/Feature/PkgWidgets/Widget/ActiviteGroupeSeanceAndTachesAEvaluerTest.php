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
use Modules\PkgAbsences\Models\Presence;
use Modules\PkgAbsences\Services\PresenceService;
use Modules\PkgAbsences\Services\SeanceFormationService;
use Modules\PkgApprenants\Models\Apprenant;
use Modules\PkgApprenants\Models\Groupe;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgCompetences\Models\Chapitre;
use Modules\PkgCompetences\Models\PhaseEvaluation;
use Modules\PkgCreationProjet\Models\Projet;
use Modules\PkgCreationTache\Models\PhaseProjet;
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
use Modules\PkgRealisationTache\Services\RealisationTacheService;
use Modules\PkgWidgets\Enums\WidgetEtatEnum;
use Modules\PkgWidgets\Models\Widget;
use Modules\PkgWidgets\Models\WidgetUtilisateur;
use Modules\PkgWidgets\Widgets\SuiviTaches\ActiviteGroupeSeanceWidget;
use Modules\PkgWidgets\Widgets\SuiviTaches\TachesAEvaluerWidget;
use Modules\PkgWidgets\Widgets\WidgetFilterContext;
use Modules\PkgWidgets\Widgets\WidgetRegistry;
use Tests\TestCase;

class ActiviteGroupeSeanceAndTachesAEvaluerTest extends TestCase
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
        Carbon::setTestNow(Carbon::parse('2026-12-18 11:00:00'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function seedBaseContext(int $apprenantCount = 6): array
    {
        $uid = strtoupper(Str::random(6));
        $annee = app(AnneeFormationService::class)->getCurrentAnneeFormation();
        $filiere = Filiere::firstOrCreate(
            ['reference' => 'FIL-W34-' . $uid],
            ['code' => 'FW' . substr($uid, 0, 3), 'nom' => 'Filière ' . $uid]
        );

        $roleFormateur = Role::firstOrCreate(['name' => Role::FORMATEUR_ROLE, 'guard_name' => 'web'], ['reference' => Role::FORMATEUR_ROLE]);
        $roleAdmin = Role::firstOrCreate(['name' => Role::RESPONSABLE_FORMATION_ROLE, 'guard_name' => 'web'], ['reference' => Role::RESPONSABLE_FORMATION_ROLE]);
        $roleAdminFormateur = Role::firstOrCreate(['name' => Role::ADMIN_FORMATEUR_ROLE, 'guard_name' => 'web'], ['reference' => Role::ADMIN_FORMATEUR_ROLE]);
        $roleRoot = Role::firstOrCreate(['name' => 'root', 'guard_name' => 'web'], ['reference' => 'root']);
        $roleApprenant = Role::firstOrCreate(['name' => Role::APPRENANT_ROLE, 'guard_name' => 'web'], ['reference' => Role::APPRENANT_ROLE]);

        $userFormateur = User::create([
            'name' => 'Formateur ' . $uid,
            'email' => 'form.w34.' . strtolower($uid) . '@example.test',
            'password' => Hash::make('password'),
            'reference' => 'USR-F-' . $uid,
            'must_change_password' => false,
        ]);
        $userFormateur->assignRole($roleFormateur);

        $formateur = Formateur::create([
            'matricule' => 'MF-' . $uid,
            'nom' => 'Formateur',
            'prenom' => $uid,
            'email' => $userFormateur->email,
            'user_id' => $userFormateur->id,
            'reference' => 'FRM-' . $uid,
        ]);

        $userAdmin = User::create([
            'name' => 'Admin ' . $uid,
            'email' => 'adm.w34.' . strtolower($uid) . '@example.test',
            'password' => Hash::make('password'),
            'reference' => 'USR-ADM-' . $uid,
            'must_change_password' => false,
        ]);
        $userAdmin->assignRole($roleAdmin);

        $userAdminFormateur = User::create([
            'name' => 'AdminForm ' . $uid,
            'email' => 'admf.w34.' . strtolower($uid) . '@example.test',
            'password' => Hash::make('password'),
            'reference' => 'USR-ADMF-' . $uid,
            'must_change_password' => false,
        ]);
        $userAdminFormateur->assignRole($roleAdminFormateur);
        $formateurAf = Formateur::create([
            'matricule' => 'MAF-' . $uid,
            'nom' => 'AdminForm',
            'prenom' => $uid,
            'email' => $userAdminFormateur->email,
            'user_id' => $userAdminFormateur->id,
            'reference' => 'FRMAF-' . $uid,
        ]);

        $userRoot = User::create([
            'name' => 'Root ' . $uid,
            'email' => 'root.w34.' . strtolower($uid) . '@example.test',
            'password' => Hash::make('password'),
            'reference' => 'USR-RT-' . $uid,
            'must_change_password' => false,
        ]);
        $userRoot->assignRole($roleRoot);

        $groupe1 = Groupe::create([
            'code' => 'G1-' . $uid,
            'nom' => 'Groupe 1 ' . $uid,
            'filiere_id' => $filiere->id,
            'annee_formation_id' => $annee->id,
            'reference' => 'GRP1-' . $uid,
        ]);
        $groupe1->formateurs()->attach($formateur->id);

        $groupe2 = Groupe::create([
            'code' => 'G2-' . $uid,
            'nom' => 'Groupe 2 ' . $uid,
            'filiere_id' => $filiere->id,
            'annee_formation_id' => $annee->id,
            'reference' => 'GRP2-' . $uid,
        ]);
        $groupe2->formateurs()->attach($formateur->id);

        Auth::login($userFormateur);

        $projet = Projet::create([
            'titre' => 'Projet W34 ' . $uid,
            'travail_a_faire' => 'Travail W34 ' . $uid,
            'critere_de_travail' => 'Critères W34',
            'nombre_jour' => 5,
            'formateur_id' => $formateur->id,
            'groupe_id' => $groupe1->id,
            'filiere_id' => $filiere->id,
            'reference' => 'PRJ-' . $uid,
        ]);

        $affectation1 = AffectationProjet::create([
            'projet_id' => $projet->id,
            'groupe_id' => $groupe1->id,
            'annee_formation_id' => $annee->id,
            'date_debut' => now()->subDays(5)->toDateString(),
            'date_fin' => now()->addDays(15)->toDateString(),
            'reference' => 'AFF1-' . $uid,
        ]);

        $affectation2 = AffectationProjet::create([
            'projet_id' => $projet->id,
            'groupe_id' => $groupe2->id,
            'annee_formation_id' => $annee->id,
            'date_debut' => now()->subDays(5)->toDateString(),
            'date_fin' => now()->addDays(15)->toDateString(),
            'reference' => 'AFF2-' . $uid,
        ]);

        $sysColor = SysColor::first() ?? SysColor::create(['name' => 'info', 'hex' => '#17a2b8', 'reference' => 'info-' . $uid]);
        $workflowCodes = ['TODO', 'IN_PROGRESS', 'TO_APPROVE', 'EN_EVALUATION', 'BESOIN_AIDE', 'VALIDE_INTERMEDIAIRE', 'APPROVED'];
        $etats = [];
        foreach ($workflowCodes as $idx => $code) {
            $wf = WorkflowTache::firstOrCreate(
                ['code' => $code],
                ['titre' => $code, 'ordre' => $idx + 1, 'reference' => 'WF-' . $code]
            );
            $etats[$code] = EtatRealisationTache::firstOrCreate(
                ['formateur_id' => $formateur->id, 'workflow_tache_id' => $wf->id],
                ['nom' => $code, 'sys_color_id' => $sysColor->id, 'ordre' => $idx + 1, 'reference' => 'ERT-' . $code . '-' . $uid]
            );
        }

        $apprenants = [];
        $rps = [];
        for ($i = 1; $i <= $apprenantCount; $i++) {
            $u = User::create([
                'name' => "App{$i} {$uid}",
                'email' => "app{$i}.w34." . strtolower($uid) . '@example.test',
                'password' => Hash::make('password'),
                'reference' => "USR-A{$i}-{$uid}",
                'must_change_password' => false,
            ]);
            $u->assignRole($roleApprenant);
            $app = Apprenant::create([
                'nom' => 'Apprenant',
                'prenom' => "N{$i} {$uid}",
                'prenom_arab' => 'اسم',
                'nom_arab' => 'نسب',
                'tele_num' => '06000000' . str_pad((string) $i, 2, '0', STR_PAD_LEFT),
                'matricule' => "MAT-A{$i}-{$uid}",
                'sexe' => 'M',
                'actif' => true,
                'user_id' => $u->id,
                'reference' => "REF-A{$i}-{$uid}",
            ]);
            $groupe1->apprenants()->attach($app->id);
            $rp = RealisationProjet::create([
                'date_debut' => now()->subDays(3)->toDateString(),
                'affectation_projet_id' => $affectation1->id,
                'apprenant_id' => $app->id,
                'reference' => "RP-A{$i}-{$uid}",
            ]);
            $apprenants[$i] = ['user' => $u, 'model' => $app];
            $rps[$i] = $rp;
        }

        return compact(
            'uid',
            'annee',
            'filiere',
            'userFormateur',
            'formateur',
            'userAdmin',
            'userAdminFormateur',
            'formateurAf',
            'userRoot',
            'groupe1',
            'groupe2',
            'projet',
            'affectation1',
            'affectation2',
            'etats',
            'apprenants',
            'rps'
        );
    }

    public function test_w04_tri_strict_4_niveaux_badge_pairs_et_formule_label(): void
    {
        $ctx = $this->seedBaseContext(6);

        $tacheA = Tache::create(['titre' => 'Tâche A (3 soumis => 2 pairs)', 'projet_id' => $ctx['projet']->id, 'ordre' => 1, 'reference' => 'TA-' . $ctx['uid']]);
        $tacheB = Tache::create(['titre' => 'Tâche B (1 soumis => 0 pair)', 'projet_id' => $ctx['projet']->id, 'ordre' => 2, 'reference' => 'TB-' . $ctx['uid']]);
        $tacheC = Tache::create(['titre' => 'Tâche C (2 soumis => 1 pair)', 'projet_id' => $ctx['projet']->id, 'ordre' => 3, 'reference' => 'TC-' . $ctx['uid']]);

        $taA = TacheAffectation::create(['tache_id' => $tacheA->id, 'affectation_projet_id' => $ctx['affectation1']->id, 'reference' => 'TAA-' . $ctx['uid']]);
        $taB = TacheAffectation::create(['tache_id' => $tacheB->id, 'affectation_projet_id' => $ctx['affectation1']->id, 'reference' => 'TAB-' . $ctx['uid']]);
        $taC = TacheAffectation::create(['tache_id' => $tacheC->id, 'affectation_projet_id' => $ctx['affectation1']->id, 'reference' => 'TAC-' . $ctx['uid']]);

        // P1 avec 0 pair (plus récente mais P1 => doit passer avant toutes les P2)
        $rtP1Solo = RealisationTache::create([
            'tache_id' => $tacheB->id,
            'tache_affectation_id' => $taB->id,
            'realisation_projet_id' => $ctx['rps'][1]->id,
            'etat_realisation_tache_id' => $ctx['etats']['TO_APPROVE']->id,
            'is_live_coding' => true,
            'reference' => 'RT-P1-SOLO-' . $ctx['uid'],
        ]);

        // P2 sur Tâche A (3 soumis => 2 pairs chacune) : deux avec même timestamp exact (tie-break id), une plus ancienne de 15 min dans la même heure
        $rtP2A_Recent1 = RealisationTache::create([
            'tache_id' => $tacheA->id,
            'tache_affectation_id' => $taA->id,
            'realisation_projet_id' => $ctx['rps'][2]->id,
            'etat_realisation_tache_id' => $ctx['etats']['TO_APPROVE']->id,
            'is_live_coding' => false,
            'reference' => 'RT-P2A-R1-' . $ctx['uid'],
        ]);
        $rtP2A_Recent2 = RealisationTache::create([
            'tache_id' => $tacheA->id,
            'tache_affectation_id' => $taA->id,
            'realisation_projet_id' => $ctx['rps'][3]->id,
            'etat_realisation_tache_id' => $ctx['etats']['TO_APPROVE']->id,
            'is_live_coding' => false,
            'reference' => 'RT-P2A-R2-' . $ctx['uid'],
        ]);
        $rtP2A_OldestSameHour = RealisationTache::create([
            'tache_id' => $tacheA->id,
            'tache_affectation_id' => $taA->id,
            'realisation_projet_id' => $ctx['rps'][4]->id,
            'etat_realisation_tache_id' => $ctx['etats']['EN_EVALUATION']->id,
            'is_live_coding' => false,
            'reference' => 'RT-P2A-OLD-' . $ctx['uid'],
        ]);

        // P2 sur Tâche C (2 soumis => 1 pair chacune, très anciennes > 50h mais moins de pairs que Tâche A => après Tâche A)
        $rtP2C_1 = RealisationTache::create([
            'tache_id' => $tacheC->id,
            'tache_affectation_id' => $taC->id,
            'realisation_projet_id' => $ctx['rps'][5]->id,
            'etat_realisation_tache_id' => $ctx['etats']['TO_APPROVE']->id,
            'is_live_coding' => false,
            'reference' => 'RT-P2C-1-' . $ctx['uid'],
        ]);
        $rtP2C_2 = RealisationTache::create([
            'tache_id' => $tacheC->id,
            'tache_affectation_id' => $taC->id,
            'realisation_projet_id' => $ctx['rps'][6]->id,
            'etat_realisation_tache_id' => $ctx['etats']['TO_APPROVE']->id,
            'is_live_coding' => false,
            'reference' => 'RT-P2C-2-' . $ctx['uid'],
        ]);

        $sameRecentTs = Carbon::now()->subMinutes(10);
        DB::table('realisation_taches')->where('id', $rtP1Solo->id)->update(['updated_at' => Carbon::now()->subMinutes(2)]);
        DB::table('realisation_taches')->where('id', $rtP2A_Recent1->id)->update(['updated_at' => $sameRecentTs]);
        DB::table('realisation_taches')->where('id', $rtP2A_Recent2->id)->update(['updated_at' => $sameRecentTs]);
        DB::table('realisation_taches')->where('id', $rtP2A_OldestSameHour->id)->update(['updated_at' => Carbon::now()->subMinutes(40)]);
        DB::table('realisation_taches')->where('id', $rtP2C_1->id)->update(['updated_at' => Carbon::now()->subHours(60)]);
        DB::table('realisation_taches')->where('id', $rtP2C_2->id)->update(['updated_at' => Carbon::now()->subHours(55)]);

        $service = app(RealisationTacheService::class);
        $stats = $service->getTachesAEvaluer($ctx['formateur']->id);

        $orderedIds = array_column($stats['items'], 'id');
        $this->assertSame([
            $rtP1Solo->id,             // 1. P1 avant P2
            $rtP2A_OldestSameHour->id, // 2. P2, 2 pairs, plus ancienne (40 min vs 10 min dans la même heure !)
            $rtP2A_Recent1->id,        // 3. P2, 2 pairs, même wait_ts, id plus petit
            $rtP2A_Recent2->id,        // 4. P2, 2 pairs, même wait_ts, id plus grand
            $rtP2C_1->id,              // 5. P2, 1 pair, plus ancienne (60h)
            $rtP2C_2->id,              // 6. P2, 1 pair, 55h
        ], $orderedIds);

        $w04 = app(TachesAEvaluerWidget::class);
        $this->assertSame(
            'Tâches en TO_APPROVE ou EN_EVALUATION triées par état (Live Coding · Tuto avant Tâche normale), nb de pairs décroissant, puis plus ancienne en premier (alerte >= 48h)',
            $w04->defaultFormuleLabel()
        );

        $res = $w04->getData($ctx['userFormateur']);
        $this->assertSame(WidgetEtatEnum::DISPONIBLE, $res->etat);
        $this->assertSame('Live Coding · Tuto', $res->payload['rows'][0][0]['badges'][0]['value']);
        $this->assertSame('Tâche normale', $res->payload['rows'][1][0]['badges'][0]['value']);
        $this->assertSame('#2', $res->payload['rows'][0][0]['meta_items'][0]['prefix']);
        $this->assertSame($tacheB->titre, $res->payload['rows'][0][0]['meta_items'][0]['label']);

        // Ligne 0 (0 pair) : aucun badge "Pairs :"
        $row0Badges = collect($res->payload['rows'][0][0]['badges']);
        $this->assertNull($row0Badges->first(fn ($b) => str_starts_with((string) ($b['value'] ?? ''), 'Pairs :')));

        // Ligne 1 (2 pairs) : badge "Pairs : 2" (#20c997 / #ffffff)
        $row1Badges = collect($res->payload['rows'][1][0]['badges']);
        $pairsBadge = $row1Badges->first(fn ($b) => ($b['value'] ?? '') === 'Pairs : 2');
        $this->assertNotNull($pairsBadge);
        $this->assertSame('#20c997', $pairsBadge['bg']);
        $this->assertSame('#ffffff', $pairsBadge['color']);

        // Tous les liens realisationTaches rendus via table.blade.php (actions + pied Voir tout) ouvrent en nouvel onglet
        $w04Model = Widget::firstOrCreate(
            ['reference' => 'TachesAEvaluerWidget'],
            ['name' => $w04->defaultName(), 'label' => $w04->defaultLabel(), 'type' => 'table', 'section' => 'suivi_taches', 'is_active' => true]
        );
        $w04Model->roles()->syncWithoutDetaching(Role::whereIn('name', $w04->defaultRoles())->pluck('id')->all());
        $w04Html = $w04->render($w04Model, null, $ctx['userFormateur'])['html'];
        preg_match_all('/<a\b[^>]*href="[^"]*realisationTaches[^"]*"[^>]*>/is', $w04Html, $w04Anchors);
        $this->assertNotEmpty($w04Anchors[0] ?? []);
        foreach ($w04Anchors[0] as $anchor) {
            $this->assertStringContainsString('target="_blank"', $anchor);
            $this->assertStringContainsString('rel="noopener"', $anchor);
        }
    }

    public function test_w03_resolve_parcours_niveau_priorite_phase_evaluation_et_fallback_phase_projet(): void
    {
        $service = app(RealisationTacheService::class);
        $uid = strtoupper(Str::random(5));

        $peN1 = PhaseEvaluation::firstOrCreate(['code' => 'N1'], ['libelle' => 'Imiter', 'ordre' => 1, 'coefficient' => 1, 'reference' => 'PE-N1-' . $uid]);
        $peN2 = PhaseEvaluation::firstOrCreate(['code' => 'N2'], ['libelle' => 'Adapter', 'ordre' => 2, 'coefficient' => 1, 'reference' => 'PE-N2-' . $uid]);
        $peN3 = PhaseEvaluation::firstOrCreate(['code' => 'N3'], ['libelle' => 'Transposer', 'ordre' => 3, 'coefficient' => 1, 'reference' => 'PE-N3-' . $uid]);

        $ppApp = PhaseProjet::firstOrCreate(['code' => 'APPRENTISSAGE'], ['nom' => 'Apprentissage', 'ordre' => 1, 'reference' => 'PP-APP-' . $uid]);
        $ppProto = PhaseProjet::firstOrCreate(['code' => 'PROTOTYPE'], ['nom' => 'Prototype', 'ordre' => 2, 'reference' => 'PP-PRO-' . $uid]);
        $ppLc = PhaseProjet::firstOrCreate(['code' => 'LIVE_CODING'], ['nom' => 'Live Coding', 'ordre' => 3, 'reference' => 'PP-LC-' . $uid]);
        $ppReal = PhaseProjet::firstOrCreate(['code' => 'REALISATION'], ['nom' => 'Réalisation', 'ordre' => 4, 'reference' => 'PP-REA-' . $uid]);

        // Priorité 1 : phaseEvaluation prime même si phaseProjet diffère
        $t1 = new Tache(['titre' => 'T1', 'is_live_coding_task' => false]);
        $t1->setRelation('phaseEvaluation', $peN1);
        $t1->setRelation('phaseProjet', $ppReal);
        $r1 = $service->resolveParcoursNiveau($t1);
        $this->assertSame('N1', $r1['parcours_code']);
        $this->assertFalse($r1['is_live_coding_prototype']);

        // N2 + is_live_coding_task => is_live_coding_prototype = true
        $t2 = new Tache(['titre' => 'T2', 'is_live_coding_task' => true]);
        $t2->setRelation('phaseEvaluation', $peN2);
        $t2->setRelation('phaseProjet', $ppProto);
        $r2 = $service->resolveParcoursNiveau($t2);
        $this->assertSame('N2', $r2['parcours_code']);
        $this->assertTrue($r2['is_live_coding_prototype']);

        // N3
        $t3 = new Tache(['titre' => 'T3', 'is_live_coding_task' => true]);
        $t3->setRelation('phaseEvaluation', $peN3);
        $t3->setRelation('phaseProjet', $ppReal);
        $r3 = $service->resolveParcoursNiveau($t3);
        $this->assertSame('N3', $r3['parcours_code']);
        $this->assertFalse($r3['is_live_coding_prototype']);

        // Fallback phaseProjet LIVE_CODING -> N2 + is_live_coding_prototype = true
        $t4 = new Tache(['titre' => 'T4', 'is_live_coding_task' => false]);
        $t4->setRelation('phaseEvaluation', null);
        $t4->setRelation('phaseProjet', $ppLc);
        $r4 = $service->resolveParcoursNiveau($t4);
        $this->assertSame('N2', $r4['parcours_code']);
        $this->assertTrue($r4['is_live_coding_prototype']);

        // Fallback chapitre_id non nul -> N1
        $t5 = new Tache(['titre' => 'T5', 'chapitre_id' => 999]);
        $t5->setRelation('phaseEvaluation', null);
        $t5->setRelation('phaseProjet', null);
        $this->assertSame('N1', $service->resolveParcoursNiveau($t5)['parcours_code']);

        // Fallback phaseProjet APPRENTISSAGE -> N1
        $t6 = new Tache(['titre' => 'T6']);
        $t6->setRelation('phaseEvaluation', null);
        $t6->setRelation('phaseProjet', $ppApp);
        $this->assertSame('N1', $service->resolveParcoursNiveau($t6)['parcours_code']);

        // Fallback phaseProjet REALISATION -> N3
        $t7 = new Tache(['titre' => 'T7']);
        $t7->setRelation('phaseEvaluation', null);
        $t7->setRelation('phaseProjet', $ppReal);
        $this->assertSame('N3', $service->resolveParcoursNiveau($t7)['parcours_code']);

        // Fallback aucune phase -> AUTRE
        $t8 = new Tache(['titre' => 'T8']);
        $t8->setRelation('phaseEvaluation', null);
        $t8->setRelation('phaseProjet', null);
        $r8 = $service->resolveParcoursNiveau($t8);
        $this->assertSame('AUTRE', $r8['parcours_code']);
        $this->assertSame('Phase non définie', $r8['parcours_label']);
    }

    public function test_w03_groupes_seuils_parcours_actions_admin_et_rendu_blade(): void
    {
        $ctx = $this->seedBaseContext(8);
        $uid = $ctx['uid'];

        $peN1 = PhaseEvaluation::firstOrCreate(['code' => 'N1'], ['libelle' => 'Imiter', 'ordre' => 1, 'coefficient' => 1, 'reference' => 'PE-N1-' . $uid]);
        $peN2 = PhaseEvaluation::firstOrCreate(['code' => 'N2'], ['libelle' => 'Adapter', 'ordre' => 2, 'coefficient' => 1, 'reference' => 'PE-N2-' . $uid]);
        $peN3 = PhaseEvaluation::firstOrCreate(['code' => 'N3'], ['libelle' => 'Transposer', 'ordre' => 3, 'coefficient' => 1, 'reference' => 'PE-N3-' . $uid]);
        $ppLc = PhaseProjet::firstOrCreate(['code' => 'LIVE_CODING'], ['nom' => 'Live Coding', 'ordre' => 3, 'reference' => 'PP-LC-' . $uid]);

        $chapitre = Chapitre::first();
        if ($chapitre) {
            $chapitre->update(['lien' => 'https://tuto.solicode.test/n1-' . strtolower($uid)]);
        }

        $tN1 = Tache::create([
            'titre' => 'Tuto HTML ' . $uid,
            'projet_id' => $ctx['projet']->id,
            'phase_evaluation_id' => $peN1->id,
            'chapitre_id' => $chapitre?->id,
            'ordre' => 1,
            'reference' => 'TN1-' . $uid,
        ]);
        $tN2Lc = Tache::create([
            'titre' => 'Prototype API ' . $uid,
            'projet_id' => $ctx['projet']->id,
            'phase_evaluation_id' => $peN2->id,
            'phase_projet_id' => $ppLc->id,
            'is_live_coding_task' => true,
            'ordre' => 2,
            'reference' => 'TN2-' . $uid,
        ]);
        $tN3 = Tache::create([
            'titre' => 'Réalisation Finale ' . $uid,
            'projet_id' => $ctx['projet']->id,
            'phase_evaluation_id' => $peN3->id,
            'ordre' => 3,
            'reference' => 'TN3-' . $uid,
        ]);

        $ta1 = TacheAffectation::create(['tache_id' => $tN1->id, 'affectation_projet_id' => $ctx['affectation1']->id, 'reference' => 'TA1-' . $uid]);
        $ta2 = TacheAffectation::create(['tache_id' => $tN2Lc->id, 'affectation_projet_id' => $ctx['affectation1']->id, 'reference' => 'TA2-' . $uid]);
        $ta3 = TacheAffectation::create(['tache_id' => $tN3->id, 'affectation_projet_id' => $ctx['affectation1']->id, 'reference' => 'TA3-' . $uid]);

        // A1 : Grand problème (BESOIN_AIDE)
        RealisationTache::create([
            'tache_id' => $tN1->id,
            'tache_affectation_id' => $ta1->id,
            'realisation_projet_id' => $ctx['rps'][1]->id,
            'etat_realisation_tache_id' => $ctx['etats']['BESOIN_AIDE']->id,
            'reference' => 'RT-A1-' . $uid,
        ]);

        // A2 : Grand problème (doublon 2 tâches IN_PROGRESS : N1 + N3)
        RealisationTache::create([
            'tache_id' => $tN1->id,
            'tache_affectation_id' => $ta1->id,
            'realisation_projet_id' => $ctx['rps'][2]->id,
            'etat_realisation_tache_id' => $ctx['etats']['IN_PROGRESS']->id,
            'reference' => 'RT-A2-1-' . $uid,
        ]);
        RealisationTache::create([
            'tache_id' => $tN3->id,
            'tache_affectation_id' => $ta3->id,
            'realisation_projet_id' => $ctx['rps'][2]->id,
            'etat_realisation_tache_id' => $ctx['etats']['IN_PROGRESS']->id,
            'reference' => 'RT-A2-2-' . $uid,
        ]);

        // A3 : Grand problème (0 tâche > 60 min : 61 min)
        $rtA3 = RealisationTache::create([
            'tache_id' => $tN1->id,
            'tache_affectation_id' => $ta1->id,
            'realisation_projet_id' => $ctx['rps'][3]->id,
            'etat_realisation_tache_id' => $ctx['etats']['TODO']->id,
            'reference' => 'RT-A3-' . $uid,
        ]);
        HistoriqueRealisationTache::create([
            'realisation_tache_id' => $rtA3->id,
            'dateModification' => Carbon::now()->subMinutes(61),
            'changement' => 'Activité A3',
            'user_id' => $ctx['apprenants'][3]['user']->id,
            'isFeedback' => false,
            'reference' => 'HIST-A3-' . $uid,
        ]);

        // A4 : Sans tâche >= 30 min (exactement 60 min => reste dans sans_tache_30min, pas grand problème)
        $rtA4 = RealisationTache::create([
            'tache_id' => $tN1->id,
            'tache_affectation_id' => $ta1->id,
            'realisation_projet_id' => $ctx['rps'][4]->id,
            'etat_realisation_tache_id' => $ctx['etats']['TODO']->id,
            'reference' => 'RT-A4-' . $uid,
        ]);
        HistoriqueRealisationTache::create([
            'realisation_tache_id' => $rtA4->id,
            'dateModification' => Carbon::now()->subMinutes(60),
            'changement' => 'Activité A4',
            'user_id' => $ctx['apprenants'][4]['user']->id,
            'isFeedback' => false,
            'reference' => 'HIST-A4-' . $uid,
        ]);

        // A5 : En cours N1 (Tuto)
        RealisationTache::create([
            'tache_id' => $tN1->id,
            'tache_affectation_id' => $ta1->id,
            'realisation_projet_id' => $ctx['rps'][5]->id,
            'etat_realisation_tache_id' => $ctx['etats']['IN_PROGRESS']->id,
            'reference' => 'RT-A5-' . $uid,
        ]);

        // A6 : En cours N2 (Live Coding Prototype)
        RealisationTache::create([
            'tache_id' => $tN2Lc->id,
            'tache_affectation_id' => $ta2->id,
            'realisation_projet_id' => $ctx['rps'][6]->id,
            'etat_realisation_tache_id' => $ctx['etats']['IN_PROGRESS']->id,
            'reference' => 'RT-A6-' . $uid,
        ]);

        // A7 : Transition (< 30 min : 29 min)
        $rtA7 = RealisationTache::create([
            'tache_id' => $tN3->id,
            'tache_affectation_id' => $ta3->id,
            'realisation_projet_id' => $ctx['rps'][7]->id,
            'etat_realisation_tache_id' => $ctx['etats']['TODO']->id,
            'reference' => 'RT-A7-' . $uid,
        ]);
        HistoriqueRealisationTache::create([
            'realisation_tache_id' => $rtA7->id,
            'dateModification' => Carbon::now()->subMinutes(29),
            'changement' => 'Activité A7',
            'user_id' => $ctx['apprenants'][7]['user']->id,
            'isFeedback' => false,
            'reference' => 'HIST-A7-' . $uid,
        ]);

        // A8 : Absent du jour (PkgAbsences)
        RealisationTache::create([
            'tache_id' => $tN1->id,
            'tache_affectation_id' => $ta1->id,
            'realisation_projet_id' => $ctx['rps'][8]->id,
            'etat_realisation_tache_id' => $ctx['etats']['TODO']->id,
            'reference' => 'RT-A8-' . $uid,
        ]);
        $seance = app(SeanceFormationService::class)->create([
            'formateur_id' => $ctx['formateur']->id,
            'groupe_id' => $ctx['groupe1']->id,
            'code_seance' => 'S1',
            'date_seance' => now()->toDateString(),
        ]);
        $presenceA8 = Presence::where('seance_formation_id', $seance->id)
            ->where('apprenant_id', $ctx['apprenants'][8]['model']->id)
            ->firstOrFail();
        app(PresenceService::class)->validerPresence($presenceA8->id, false, $ctx['formateur']->id);

        WidgetRegistry::flush();
        $this->assertArrayHasKey('ActiviteGroupeSeanceWidget', WidgetRegistry::all());
        $this->assertArrayNotHasKey('DebutSeanceTachesActivesWidget', WidgetRegistry::all());

        $widget = app(ActiviteGroupeSeanceWidget::class);
        $this->assertSame('Activité du groupe en séance', $widget->defaultName());
        $this->assertSame('Alertes actives et répartition par parcours (N1 / N2 / N3)', $widget->defaultLabel());
        $this->assertSame([Role::RESPONSABLE_FORMATION_ROLE, Role::FORMATEUR_ROLE, Role::ADMIN_FORMATEUR_ROLE, 'root'], $widget->defaultRoles());

        // Apprenant strictement interdit ; Admin-Formateur et Root autorisés
        $this->assertSame(WidgetEtatEnum::ACCES_INTERDIT, $widget->getData($ctx['apprenants'][1]['user'])->etat);
        $this->assertNotSame(WidgetEtatEnum::ACCES_INTERDIT, $widget->getData($ctx['userAdminFormateur'])->etat);
        $this->assertNotSame(WidgetEtatEnum::ACCES_INTERDIT, $widget->getData($ctx['userRoot'])->etat);

        // Résultat Formateur : 8 total, 7 présents, 2 conformes => round(2/7 * 100) = 29%
        $res = $widget->getData($ctx['userFormateur']);
        $this->assertSame(WidgetEtatEnum::DISPONIBLE, $res->etat);
        $this->assertSame(8, $res->payload['count']);
        $this->assertSame(7, $res->payload['presents_count']);
        $this->assertSame(29, $res->payload['conformite_pct']);
        $this->assertSame(['N1' => 1, 'N2' => 1, 'N3' => 0, 'AUTRE' => 0], $res->payload['parcours_counts']);

        $groups = $res->payload['groups'];
        // W-03 strictement découplé de BESOIN_AIDE : seuls A2 (doublon) et A3 (> 60 min) sont Grands problèmes ; A1 (BESOIN_AIDE, 0 tâche < 30 min) est en transition
        $this->assertCount(2, $groups['grands_problemes']);
        $this->assertSame(
            [$ctx['apprenants'][2]['model']->id, $ctx['apprenants'][3]['model']->id],
            array_column($groups['grands_problemes'], 'apprenant_id')
        );
        // Doublon A2 porte parcours_code sur ses tâches
        $this->assertSame(['N1', 'N3'], array_column($groups['grands_problemes'][0]['in_progress_taches'], 'parcours_code'));
        // A3 (0 tâche) a Tâches en cours + Toutes ses tâches (filtré Affectation_projet_id unique + contextKey)
        $this->assertStringContainsString('contextKey=realisationTache.index', (string) $groups['grands_problemes'][1]['url_toutes_taches']);
        $this->assertStringContainsString('RealisationProjet.Affectation_projet_id=' . $ctx['affectation1']->id, (string) $groups['grands_problemes'][1]['url_toutes_taches']);
        $this->assertStringNotContainsString('affectationProjet.projet_id', (string) $groups['grands_problemes'][1]['url_toutes_taches']);
        $this->assertStringContainsString('RealisationProjet.Affectation_projet_id=' . $ctx['affectation1']->id, (string) $groups['grands_problemes'][1]['url_taches_en_cours']);

        // A4 (60 min) dans sans_tache_30min
        $this->assertCount(1, $groups['sans_tache_30min']);
        $this->assertSame($ctx['apprenants'][4]['model']->id, $groups['sans_tache_30min'][0]['apprenant_id']);

        // En cours par niveau : N1 puis N2 (avec Live Coding Prototype)
        $this->assertSame(['N1', 'N2'], array_column($groups['en_cours_par_niveau'], 'code'));
        $this->assertTrue($groups['en_cours_par_niveau'][1]['taches'][0]['is_live_coding_prototype']);
        $this->assertStringContainsString('contextKey=realisationTache.index', $groups['en_cours_par_niveau'][1]['taches'][0]['url_liste_groupe']);
        $this->assertStringContainsString('tache_id=' . $tN2Lc->id, $groups['en_cours_par_niveau'][1]['taches'][0]['url_liste_groupe']);
        $this->assertStringContainsString('RealisationProjet.Affectation_projet_id=' . $ctx['affectation1']->id, $groups['en_cours_par_niveau'][1]['taches'][0]['url_liste_groupe']);

        // Transition (A7 = 29 min, A1 = BESOIN_AIDE récent sans tâche IN_PROGRESS) et Absents (A8)
        $this->assertCount(2, $groups['transition_moins_30min']);
        $this->assertSame(
            [$ctx['apprenants'][7]['model']->id, $ctx['apprenants'][1]['model']->id],
            array_column($groups['transition_moins_30min'], 'apprenant_id')
        );
        $this->assertCount(1, $groups['absents']);
        $this->assertSame($ctx['apprenants'][8]['model']->id, $groups['absents'][0]['apprenant_id']);

        // Rendu Blade Formateur
        $widgetModel = Widget::firstOrCreate(
            ['reference' => 'ActiviteGroupeSeanceWidget'],
            ['name' => $widget->defaultName(), 'label' => $widget->defaultLabel(), 'type' => 'table', 'section' => 'suivi_taches', 'is_active' => true]
        );
        $roleIds = Role::whereIn('name', $widget->defaultRoles())->pluck('id')->all();
        $widgetModel->roles()->syncWithoutDetaching($roleIds);
        $htmlFormateur = $widget->render($widgetModel, null, $ctx['userFormateur'])['html'];
        $this->assertStringContainsString('29 % conformes', $htmlFormateur);
        $this->assertStringContainsString('data-widget-pilotage-bar="1"', $htmlFormateur);
        $this->assertStringContainsString('Grands problèmes', $htmlFormateur);
        $this->assertStringContainsString('Sans tâche &gt;= 30 min', $htmlFormateur);
        $this->assertStringContainsString('Live Coding Prototype', $htmlFormateur);
        $this->assertStringContainsString('Liste groupe', $htmlFormateur);
        $this->assertStringContainsString('Tâches en cours', $htmlFormateur);
        $this->assertStringContainsString('Toutes ses tâches', $htmlFormateur);
        $this->assertStringNotContainsString('data-marquer-accompagne-btn="1"', $htmlFormateur);

        // Persistance UI (sessionStorage) contre auto-refresh 3s, clés tâches stables et repli Inbox Zero
        $this->assertStringContainsString('data-ui-state-key="gapp_widget_ui_state_', $htmlFormateur);
        $this->assertStringContainsString('_ActiviteGroupeSeanceWidget"', $htmlFormateur);
        $this->assertStringContainsString('sessionStorage.setItem', $htmlFormateur);
        $this->assertStringContainsString('sessionStorage.getItem', $htmlFormateur);
        $this->assertStringContainsString('restoreUiState()', $htmlFormateur);
        $this->assertStringContainsString('data-task-subgroup="task_N1_' . $tN1->id . '_' . $ctx['projet']->id . '"', $htmlFormateur);
        $this->assertStringContainsString('data-task-subgroup="task_N2_' . $tN2Lc->id . '_' . $ctx['projet']->id . '"', $htmlFormateur);
        $this->assertStringContainsString('data-widget-empty-filter="1"', $htmlFormateur);
        $this->assertStringContainsString('Aucun élément pour ce filtre', $htmlFormateur);
        $this->assertStringContainsString('resetFilter()', $htmlFormateur);
        $this->assertStringContainsString('pillStyle(', $htmlFormateur);

        // Tous les liens vers realisationTaches (Tâches en cours, Toutes ses tâches, Liste groupe, Voir tout) ouvrent en nouvel onglet
        preg_match_all('/<a\b[^>]*>/is', $htmlFormateur, $anchorMatches);
        $realisationTacheAnchors = array_values(array_filter(
            $anchorMatches[0] ?? [],
            static fn (string $tag): bool => str_contains($tag, 'realisationTaches')
        ));
        $this->assertNotEmpty($realisationTacheAnchors);
        foreach ($realisationTacheAnchors as $anchorTag) {
            $this->assertStringContainsString('target="_blank"', $anchorTag);
            $this->assertStringContainsString('rel="noopener"', $anchorTag);
        }

        // Mode Admin sans filtre => synthèse par groupe + bouton Ouvrir ce groupe (même onglet)
        $htmlAdminSummary = $widget->render($widgetModel, null, $ctx['userAdmin'])['html'];
        $this->assertStringContainsString('data-admin-summary-table="1"', $htmlAdminSummary);
        $this->assertStringContainsString('Ouvrir ce groupe', $htmlAdminSummary);
        $this->assertStringContainsString('groupe_id=' . $ctx['groupe1']->id, $htmlAdminSummary);
        preg_match_all('/<a\b[^>]*widgetUtilisateurs[^>]*>/is', $htmlAdminSummary, $adminGroupAnchors);
        $this->assertNotEmpty($adminGroupAnchors[0] ?? []);
        foreach ($adminGroupAnchors[0] as $adminAnchor) {
            $this->assertStringNotContainsString('target="_blank"', $adminAnchor);
        }

        // Mode Admin AVEC filtre groupe => vue détaillée (pas synthèse)
        $ctxGroupe = new WidgetFilterContext(
            filiereId: null,
            groupeId: $ctx['groupe1']->id,
            projetId: null,
            resolvedGroupeIds: [$ctx['groupe1']->id],
            resolvedProjetIds: [],
            roleScope: 'global',
            hasActiveFilter: true
        );
        $resAdminFiltered = $widget->getData($ctx['userAdmin'], null, $ctxGroupe);
        $this->assertFalse($resAdminFiltered->payload['is_admin_summary_mode']);
    }

    public function test_w03_conformite_null_si_zero_present(): void
    {
        $ctx = $this->seedBaseContext(1);
        $tache = Tache::create(['titre' => 'T1', 'projet_id' => $ctx['projet']->id, 'ordre' => 1, 'reference' => 'T0P-' . $ctx['uid']]);
        $ta = TacheAffectation::create(['tache_id' => $tache->id, 'affectation_projet_id' => $ctx['affectation1']->id, 'reference' => 'TA0P-' . $ctx['uid']]);
        RealisationTache::create([
            'tache_id' => $tache->id,
            'tache_affectation_id' => $ta->id,
            'realisation_projet_id' => $ctx['rps'][1]->id,
            'etat_realisation_tache_id' => $ctx['etats']['TODO']->id,
            'reference' => 'RT0P-' . $ctx['uid'],
        ]);

        $seance = app(SeanceFormationService::class)->create([
            'formateur_id' => $ctx['formateur']->id,
            'groupe_id' => $ctx['groupe1']->id,
            'code_seance' => 'S1',
            'date_seance' => now()->toDateString(),
        ]);
        $presence = Presence::where('seance_formation_id', $seance->id)
            ->where('apprenant_id', $ctx['apprenants'][1]['model']->id)
            ->firstOrFail();
        app(PresenceService::class)->validerPresence($presence->id, false, $ctx['formateur']->id);

        $widget = app(ActiviteGroupeSeanceWidget::class);
        $res = $widget->getData($ctx['userFormateur']);
        $this->assertSame(0, $res->payload['presents_count']);
        $this->assertNull($res->payload['conformite_pct']);

        $widgetModel = Widget::firstOrCreate(
            ['reference' => 'ActiviteGroupeSeanceWidget'],
            ['name' => $widget->defaultName(), 'label' => $widget->defaultLabel(), 'type' => 'table', 'section' => 'suivi_taches', 'is_active' => true]
        );
        $roleIds = Role::whereIn('name', $widget->defaultRoles())->pluck('id')->all();
        $widgetModel->roles()->syncWithoutDetaching($roleIds);
        $html = $widget->render($widgetModel, null, $ctx['userFormateur'])['html'];
        $this->assertStringContainsString('data-widget-conformite-badge="1"', $html);
        $this->assertStringNotContainsString('0 % conformes', $html);
    }

    public function test_migration_renommage_widget_est_idempotente_et_preserve_relations(): void
    {
        $uid = strtoupper(Str::random(5));
        $role = Role::firstOrCreate(['name' => Role::FORMATEUR_ROLE, 'guard_name' => 'web'], ['reference' => Role::FORMATEUR_ROLE]);
        $user = User::create([
            'name' => 'MigUser ' . $uid,
            'email' => 'mig.' . strtolower($uid) . '@example.test',
            'password' => Hash::make('password'),
            'reference' => 'USR-MIG-' . $uid,
            'must_change_password' => false,
        ]);

        // Préparer un état propre dans la transaction : aucun ActiviteGroupeSeanceWidget, 1 DebutSeanceTachesActivesWidget
        DB::table('widgets')->where('reference', 'ActiviteGroupeSeanceWidget')->delete();
        $existing = Widget::where('reference', 'DebutSeanceTachesActivesWidget')->first();
        if (!$existing) {
            $existing = Widget::create([
                'reference' => 'DebutSeanceTachesActivesWidget',
                'name' => 'Tâches actives',
                'label' => 'Tâches actives par apprenant',
                'type' => 'table',
                'section' => 'suivi_taches',
                'is_active' => true,
            ]);
        }
        $existing->roles()->syncWithoutDetaching([$role->id]);
        $pref = WidgetUtilisateur::create([
            'user_id' => $user->id,
            'widget_id' => $existing->id,
            'ordre' => 3,
            'visible' => true,
            'reference' => 'WU-MIG-' . $uid,
        ]);

        $migration = require base_path('modules/PkgWidgets/Database/Migrations/2026_12_18_000001_rename_debut_seance_widget_to_activite_groupe_seance.php');
        $migration->up();

        $updated = Widget::findOrFail($existing->id);
        $this->assertSame('ActiviteGroupeSeanceWidget', $updated->reference);
        $this->assertSame('Activité du groupe en séance', $updated->name);
        $this->assertSame('Alertes actives et répartition par parcours (N1 / N2 / N3)', $updated->label);
        $this->assertTrue($updated->roles()->where('roles.id', $role->id)->exists());
        $this->assertSame($existing->id, $pref->fresh()->widget_id);

        // Idempotence : un second up() ne génère aucune erreur et préserve l'enregistrement
        $migration->up();
        $this->assertSame(1, DB::table('widgets')->where('reference', 'ActiviteGroupeSeanceWidget')->count());

        // Rollback down()
        $migration->down();
        $this->assertSame('DebutSeanceTachesActivesWidget', Widget::findOrFail($existing->id)->reference);
    }

    public function test_w03_inclut_projet_date_fin_depassee_non_done_et_3_zones_display_mode(): void
    {
        $ctx = $this->seedBaseContext(2);
        $uid = $ctx['uid'];

        // Simuler un projet comme S0 : date_fin passée mais RealisationProjet != DONE
        $ctx['affectation1']->update(['date_fin' => now()->subDays(3)->toDateString()]);

        $peN2 = PhaseEvaluation::firstOrCreate(['code' => 'N2'], ['libelle' => 'Adapter', 'ordre' => 2, 'coefficient' => 1, 'reference' => 'PE-N2-EX-' . $uid]);
        $ppLc = PhaseProjet::firstOrCreate(['code' => 'LIVE_CODING'], ['nom' => 'Live Coding', 'ordre' => 3, 'reference' => 'PP-LC-EX-' . $uid]);
        $tN2 = Tache::create([
            'titre' => 'Live Coding (Prototype) ' . $uid,
            'projet_id' => $ctx['projet']->id,
            'phase_evaluation_id' => $peN2->id,
            'phase_projet_id' => $ppLc->id,
            'ordre' => 1,
            'reference' => 'TN2-EXP-' . $uid,
        ]);
        $ta = TacheAffectation::create([
            'tache_id' => $tN2->id,
            'affectation_projet_id' => $ctx['affectation1']->id,
            'reference' => 'TA-EXP-' . $uid,
        ]);

        $wfInLc = WorkflowTache::firstOrCreate(
            ['code' => 'IN_LIVE_CODING'],
            ['titre' => 'IN_LIVE_CODING', 'ordre' => 6, 'reference' => 'WF-IN_LIVE_CODING']
        );
        $etatInLc = EtatRealisationTache::firstOrCreate(
            ['formateur_id' => $ctx['formateur']->id, 'workflow_tache_id' => $wfInLc->id],
            ['nom' => 'En Live Coding', 'sys_color_id' => $ctx['etats']['IN_PROGRESS']->sys_color_id, 'ordre' => 6, 'reference' => 'ERT-INLC-' . $uid]
        );

        RealisationTache::create([
            'tache_id' => $tN2->id,
            'tache_affectation_id' => $ta->id,
            'realisation_projet_id' => $ctx['rps'][1]->id,
            'etat_realisation_tache_id' => $etatInLc->id,
            'reference' => 'RT-INLC-' . $uid,
        ]);
        RealisationTache::create([
            'tache_id' => $tN2->id,
            'tache_affectation_id' => $ta->id,
            'realisation_projet_id' => $ctx['rps'][2]->id,
            'etat_realisation_tache_id' => $ctx['etats']['IN_PROGRESS']->id,
            'reference' => 'RT-IP-' . $uid,
        ]);

        $w03 = app(ActiviteGroupeSeanceWidget::class);
        $filterCtx = new WidgetFilterContext(
            filiereId: null,
            groupeId: $ctx['groupe1']->id,
            projetId: $ctx['projet']->id,
            resolvedGroupeIds: [$ctx['groupe1']->id],
            resolvedProjetIds: [$ctx['projet']->id],
            roleScope: 'formateur',
            hasActiveFilter: true
        );

        $res = $w03->getData($ctx['userFormateur'], null, $filterCtx);
        $this->assertSame(WidgetEtatEnum::DISPONIBLE, $res->etat);
        $this->assertSame(2, $res->payload['count']);
        $this->assertSame(100, $res->payload['conformite_pct']);
        $this->assertSame(2, $res->payload['parcours_counts']['N2']);

        $widgetModel = Widget::firstOrCreate(
            ['reference' => 'ActiviteGroupeSeanceWidget'],
            ['name' => $w03->defaultName(), 'label' => $w03->defaultLabel(), 'type' => 'table', 'section' => 'suivi_taches', 'is_active' => true]
        );
        $roleIds = Role::whereIn('name', $w03->defaultRoles())->pluck('id')->all();
        $widgetModel->roles()->syncWithoutDetaching($roleIds);
        $prefIndicators = new WidgetUtilisateur([
            'user_id' => $ctx['userFormateur']->id,
            'widget_id' => $widgetModel->id,
        ]);
        $prefIndicators->parametres = ['display_mode' => 'indicators'];

        $html = $w03->render($widgetModel, $prefIndicators, $ctx['userFormateur'], $filterCtx)['html'];
        $this->assertStringContainsString('data-widget-zone-title="1"', $html);
        $this->assertStringContainsString('data-widget-zone-indicators="1"', $html);
        $this->assertStringContainsString('data-widget-zone-actions="1"', $html);
        $this->assertStringContainsString('data-widget-display-mode-controls="1"', $html);
        $this->assertStringContainsString('data-widget-zone-toggle="indicators"', $html);
        $this->assertStringContainsString('data-widget-zone-toggle="actions"', $html);
        $this->assertStringContainsString('data-widget-collapse-toggle="1"', $html);
        $this->assertStringNotContainsString('data-widget-cycle-mode-btn="1"', $html);
        $this->assertStringContainsString('data-display-mode="indicators"', $html);
        $this->assertStringContainsString('100 % conformes', $html);
        $this->assertStringContainsString('En Live Coding', $html);
    }

    public function test_w03_apprenant_en_live_coding_avec_tache_normale_nest_pas_grand_probleme(): void
    {
        $ctx = $this->seedBaseContext(2);
        $uid = $ctx['uid'];

        $peN1 = PhaseEvaluation::firstOrCreate(['code' => 'N1'], ['libelle' => 'Imiter', 'ordre' => 1, 'coefficient' => 1, 'reference' => 'PE-N1-LCGP-' . $uid]);
        $peN2 = PhaseEvaluation::firstOrCreate(['code' => 'N2'], ['libelle' => 'Adapter', 'ordre' => 2, 'coefficient' => 1, 'reference' => 'PE-N2-LCGP-' . $uid]);
        $peN3 = PhaseEvaluation::firstOrCreate(['code' => 'N3'], ['libelle' => 'Transposer', 'ordre' => 3, 'coefficient' => 1, 'reference' => 'PE-N3-LCGP-' . $uid]);
        $ppApp = PhaseProjet::firstOrCreate(['code' => 'APPRENTISSAGE'], ['nom' => 'Apprentissage', 'ordre' => 1, 'reference' => 'PP-APP-LCGP-' . $uid]);
        $ppProto = PhaseProjet::firstOrCreate(['code' => 'PROTOTYPE'], ['nom' => 'Prototype', 'ordre' => 2, 'reference' => 'PP-PRO-LCGP-' . $uid]);
        $ppReal = PhaseProjet::firstOrCreate(['code' => 'REALISATION'], ['nom' => 'Réalisation', 'ordre' => 4, 'reference' => 'PP-REA-LCGP-' . $uid]);

        $tN1 = Tache::create([
            'titre' => 'Tâche N1 Normale ' . $uid,
            'projet_id' => $ctx['projet']->id,
            'ordre' => 1,
            'phase_evaluation_id' => $peN1->id,
            'phase_projet_id' => $ppApp->id,
            'reference' => 'TCH-LCGP-1-' . $uid,
        ]);
        $tN2Lc = Tache::create([
            'titre' => 'Tâche N2 LiveCoding ' . $uid,
            'projet_id' => $ctx['projet']->id,
            'ordre' => 2,
            'phase_evaluation_id' => $peN2->id,
            'phase_projet_id' => $ppProto->id,
            'is_live_coding_task' => true,
            'reference' => 'TCH-LCGP-2-' . $uid,
        ]);
        $tN3 = Tache::create([
            'titre' => 'Tâche N3 Parallèle ' . $uid,
            'projet_id' => $ctx['projet']->id,
            'ordre' => 3,
            'phase_evaluation_id' => $peN3->id,
            'phase_projet_id' => $ppReal->id,
            'reference' => 'TCH-LCGP-3-' . $uid,
        ]);

        $ta1 = TacheAffectation::create(['tache_id' => $tN1->id, 'affectation_projet_id' => $ctx['affectation1']->id, 'reference' => 'TA-LCGP-1-' . $uid]);
        $ta2 = TacheAffectation::create(['tache_id' => $tN2Lc->id, 'affectation_projet_id' => $ctx['affectation1']->id, 'reference' => 'TA-LCGP-2-' . $uid]);
        $ta3 = TacheAffectation::create(['tache_id' => $tN3->id, 'affectation_projet_id' => $ctx['affectation1']->id, 'reference' => 'TA-LCGP-3-' . $uid]);

        $sysColorId = $ctx['etats']['IN_PROGRESS']->sys_color_id;
        $wfInLc = WorkflowTache::firstOrCreate(['code' => 'IN_LIVE_CODING'], ['titre' => 'En Live Coding', 'sys_color_id' => $sysColorId, 'reference' => 'WF-INLC2-' . $uid]);
        $etatInLc = EtatRealisationTache::firstOrCreate(
            ['workflow_tache_id' => $wfInLc->id, 'formateur_id' => $ctx['formateur']->id],
            ['nom' => 'En Live Coding', 'sys_color_id' => $sysColorId, 'reference' => 'ET-INLC2-' . $uid]
        );

        // Apprenant 1 : 1 IN_LIVE_CODING + 1 IN_PROGRESS normale -> NE doit PAS être dans Grands problèmes
        RealisationTache::create([
            'tache_id' => $tN2Lc->id,
            'tache_affectation_id' => $ta2->id,
            'realisation_projet_id' => $ctx['rps'][1]->id,
            'etat_realisation_tache_id' => $etatInLc->id,
            'reference' => 'RT-A1-LC-' . $uid,
        ]);
        RealisationTache::create([
            'tache_id' => $tN1->id,
            'tache_affectation_id' => $ta1->id,
            'realisation_projet_id' => $ctx['rps'][1]->id,
            'etat_realisation_tache_id' => $ctx['etats']['IN_PROGRESS']->id,
            'reference' => 'RT-A1-IP-' . $uid,
        ]);

        // Apprenant 2 : 2 tâches normales IN_PROGRESS -> DOIT rester dans Grands problèmes
        RealisationTache::create([
            'tache_id' => $tN1->id,
            'tache_affectation_id' => $ta1->id,
            'realisation_projet_id' => $ctx['rps'][2]->id,
            'etat_realisation_tache_id' => $ctx['etats']['IN_PROGRESS']->id,
            'reference' => 'RT-A2-IP1-' . $uid,
        ]);
        RealisationTache::create([
            'tache_id' => $tN3->id,
            'tache_affectation_id' => $ta3->id,
            'realisation_projet_id' => $ctx['rps'][2]->id,
            'etat_realisation_tache_id' => $ctx['etats']['IN_PROGRESS']->id,
            'reference' => 'RT-A2-IP2-' . $uid,
        ]);

        $filterCtx = new WidgetFilterContext(
            filiereId: null,
            groupeId: $ctx['groupe1']->id,
            projetId: $ctx['projet']->id,
            resolvedGroupeIds: [$ctx['groupe1']->id],
            resolvedProjetIds: [$ctx['projet']->id],
            roleScope: 'formateur',
            hasActiveFilter: true
        );

        $res = app(ActiviteGroupeSeanceWidget::class)->getData($ctx['userFormateur'], null, $filterCtx);
        $this->assertSame(WidgetEtatEnum::DISPONIBLE, $res->etat);

        $gpIds = array_column($res->payload['groups']['grands_problemes'], 'apprenant_id');
        $this->assertNotContains($ctx['apprenants'][1]['model']->id, $gpIds);
        $this->assertContains($ctx['apprenants'][2]['model']->id, $gpIds);
    }

    public function test_w03_separe_strictement_besoin_aide_et_suivi_accompagnement(): void
    {
        $ctx = $this->seedBaseContext(3);
        $uid = $ctx['uid'];

        $t1 = Tache::create(['titre' => 'Lab Markdown ' . $uid, 'projet_id' => $ctx['projet']->id, 'ordre' => 1, 'reference' => 'TSEP1-' . $uid]);
        $ta1 = TacheAffectation::create(['tache_id' => $t1->id, 'affectation_projet_id' => $ctx['affectation1']->id, 'reference' => 'TASEP1-' . $uid]);

        // Apprenant 1 : tâche VALIDE_INTERMEDIAIRE avec suivi ouvert historique -> NE doit PAS être dans W-03 Grands problèmes
        $rtValInt = RealisationTache::create([
            'tache_id' => $t1->id,
            'tache_affectation_id' => $ta1->id,
            'realisation_projet_id' => $ctx['rps'][1]->id,
            'etat_realisation_tache_id' => $ctx['etats']['VALIDE_INTERMEDIAIRE']->id,
            'reference' => 'RT-SEP1-' . $uid,
        ]);
        if (Schema::hasTable('suivi_accompagnements')) {
            DB::table('suivi_accompagnements')->insert([
                'realisation_tache_id' => $rtValInt->id,
                'formateur_id' => $ctx['formateur']->id,
                'type_remediation' => 'INDIVIDUELLE',
                'diagnostic' => 'Historique test',
                'est_resolu' => 0,
                'est_traite' => 0,
                'reference' => 'SUIVI-SEP1-' . $uid,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // Apprenant 2 : tâche BESOIN_AIDE -> NE doit PAS être dans W-03 Grands problèmes
        RealisationTache::create([
            'tache_id' => $t1->id,
            'tache_affectation_id' => $ta1->id,
            'realisation_projet_id' => $ctx['rps'][2]->id,
            'etat_realisation_tache_id' => $ctx['etats']['BESOIN_AIDE']->id,
            'reference' => 'RT-SEP2-' . $uid,
        ]);

        // Apprenant 3 : tâche IN_PROGRESS avec suivi ouvert -> reste conforme en séance dans W-03
        $rtInProg = RealisationTache::create([
            'tache_id' => $t1->id,
            'tache_affectation_id' => $ta1->id,
            'realisation_projet_id' => $ctx['rps'][3]->id,
            'etat_realisation_tache_id' => $ctx['etats']['IN_PROGRESS']->id,
            'reference' => 'RT-SEP3-' . $uid,
        ]);
        if (Schema::hasTable('suivi_accompagnements')) {
            DB::table('suivi_accompagnements')->insert([
                'realisation_tache_id' => $rtInProg->id,
                'formateur_id' => $ctx['formateur']->id,
                'type_remediation' => 'INDIVIDUELLE',
                'diagnostic' => 'Suivi ouvert test',
                'est_resolu' => 0,
                'est_traite' => 0,
                'reference' => 'SUIVI-SEP3-' . $uid,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $filterCtx = new WidgetFilterContext(
            filiereId: null,
            groupeId: $ctx['groupe1']->id,
            projetId: $ctx['projet']->id,
            resolvedGroupeIds: [$ctx['groupe1']->id],
            resolvedProjetIds: [$ctx['projet']->id],
            roleScope: 'formateur',
            hasActiveFilter: true
        );

        $res = app(ActiviteGroupeSeanceWidget::class)->getData($ctx['userFormateur'], null, $filterCtx);
        $this->assertSame(WidgetEtatEnum::DISPONIBLE, $res->etat);
        $this->assertSame(0, $res->payload['grands_problemes_count']);
        $this->assertSame(33, $res->payload['conformite_pct']); // 1 conforme (Apprenant 3) sur 3 présents

        $widgetModel = Widget::firstOrCreate(
            ['reference' => 'ActiviteGroupeSeanceWidget'],
            ['name' => 'Activité du groupe en séance', 'label' => 'Alertes', 'type' => 'table', 'section' => 'suivi_taches', 'is_active' => true]
        );
        $widgetModel->roles()->syncWithoutDetaching(Role::where('name', Role::FORMATEUR_ROLE)->pluck('id')->all());
        $html = app(ActiviteGroupeSeanceWidget::class)->render($widgetModel, null, $ctx['userFormateur'], $filterCtx)['html'];
        $this->assertStringNotContainsString('data-marquer-accompagne-btn="1"', $html);
    }
}
