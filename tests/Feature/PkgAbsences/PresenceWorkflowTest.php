<?php

namespace Tests\Feature\PkgAbsences;

use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Mockery;
use Modules\Core\App\Exceptions\BlException;
use Modules\Core\Models\SysColor;
use Modules\PkgAbsences\Models\EmploiTemp;
use Modules\PkgAbsences\Models\Presence;
use Modules\PkgAbsences\Models\PresenceTacheAbsence;
use Modules\PkgAbsences\Models\SeancePlanning;
use Modules\PkgAbsences\Services\EmploiTempService;
use Modules\PkgAbsences\Services\PresenceService;
use Modules\PkgAbsences\Services\SeanceFormationService;
use Modules\PkgAbsences\Services\SeancePlanningService;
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
use Modules\PkgRealisationTache\Models\RealisationTache;
use Modules\PkgRealisationTache\Models\TacheAffectation;
use Modules\PkgRealisationTache\Models\WorkflowTache;
use Modules\PkgRealisationTache\Services\HistoriqueRealisationTacheService;
use Tests\TestCase;

class PresenceWorkflowTest extends TestCase
{
    use DatabaseTransactions;

    protected PresenceService $presenceService;
    protected SeanceFormationService $seanceFormationService;
    protected SeancePlanningService $seancePlanningService;

    protected function setUp(): void
    {
        $this->afterApplicationCreated(function () {
            if (!Schema::hasTable('presences')) {
                config(['database.connections.mysql.database' => env('TEST_MIGRATED_DB', 'solicode_2026')]);
                DB::purge('mysql');
            }
        });

        parent::setUp();

        if (!Schema::hasTable('presences')) {
            $this->markTestSkipped('Les tables PkgAbsences ne sont pas migrées sur la base de test.');
        }

        $this->presenceService = app(PresenceService::class);
        $this->seanceFormationService = app(SeanceFormationService::class);
        $this->seancePlanningService = app(SeancePlanningService::class);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function creerActeursTest(): array
    {
        $uid = Str::upper(Str::random(6));
        $annee = app(AnneeFormationService::class)->getCurrentAnneeFormation();

        $roleFormateur = Role::firstOrCreate(
            ['name' => Role::FORMATEUR_ROLE, 'guard_name' => 'web'],
            ['reference' => Role::FORMATEUR_ROLE]
        );
        $roleApprenant = Role::firstOrCreate(
            ['name' => Role::APPRENANT_ROLE, 'guard_name' => 'web'],
            ['reference' => Role::APPRENANT_ROLE]
        );

        $userFormateur = User::create([
            'name' => 'Formateur ' . $uid,
            'email' => 'formateur.' . strtolower($uid) . '@example.test',
            'password' => Hash::make('password'),
            'reference' => 'USR-F-' . $uid,
            'must_change_password' => false,
        ]);
        $userFormateur->assignRole($roleFormateur);

        $formateur = Formateur::create([
            'matricule' => 'MAT-F-' . $uid,
            'nom' => 'Formateur',
            'prenom' => $uid,
            'user_id' => $userFormateur->id,
            'reference' => 'REF-F-' . $uid,
        ]);

        $groupe = Groupe::create([
            'code' => 'GRP-' . $uid,
            'nom' => 'Groupe ' . $uid,
            'annee_formation_id' => $annee->id,
            'reference' => 'REF-G-' . $uid,
        ]);
        $formateur->groupes()->attach($groupe->id);

        $userApprenant1 = User::create([
            'name' => 'Apprenant 1 ' . $uid,
            'email' => 'app1.' . strtolower($uid) . '@example.test',
            'password' => Hash::make('password'),
            'reference' => 'USR-A1-' . $uid,
            'must_change_password' => false,
        ]);
        $userApprenant1->assignRole($roleApprenant);

        $apprenant1 = Apprenant::create([
            'nom' => 'Apprenant',
            'prenom' => 'Un ' . $uid,
            'prenom_arab' => 'واحد',
            'nom_arab' => 'اختبار',
            'tele_num' => '0600000011',
            'matricule' => 'MAT-A1-' . $uid,
            'sexe' => 'M',
            'actif' => true,
            'user_id' => $userApprenant1->id,
            'reference' => 'REF-A1-' . $uid,
        ]);

        $userApprenant2 = User::create([
            'name' => 'Apprenant 2 ' . $uid,
            'email' => 'app2.' . strtolower($uid) . '@example.test',
            'password' => Hash::make('password'),
            'reference' => 'USR-A2-' . $uid,
            'must_change_password' => false,
        ]);
        $userApprenant2->assignRole($roleApprenant);

        $apprenant2 = Apprenant::create([
            'nom' => 'Apprenant',
            'prenom' => 'Deux ' . $uid,
            'prenom_arab' => 'اثنان',
            'nom_arab' => 'اختبار',
            'tele_num' => '0600000012',
            'matricule' => 'MAT-A2-' . $uid,
            'sexe' => 'F',
            'actif' => true,
            'user_id' => $userApprenant2->id,
            'reference' => 'REF-A2-' . $uid,
        ]);

        $groupe->apprenants()->attach([$apprenant1->id, $apprenant2->id]);

        return compact('formateur', 'userFormateur', 'groupe', 'apprenant1', 'userApprenant1', 'apprenant2', 'userApprenant2');
    }

    public function test_calcul_des_quatre_etats_sans_table_bdd(): void
    {
        $ctx = $this->creerActeursTest();
        $seance = $this->seanceFormationService->create([
            'formateur_id' => $ctx['formateur']->id,
            'groupe_id' => $ctx['groupe']->id,
            'code_seance' => 'S1',
            'date_seance' => '2026-12-03',
        ]);

        $p1 = Presence::where('seance_formation_id', $seance->id)
            ->where('apprenant_id', $ctx['apprenant1']->id)
            ->firstOrFail();

        // 1. EN_ATTENTE
        $this->assertSame(PresenceService::STATUT_EN_ATTENTE, $p1->statut['code']);

        // 2. A_VERIFIER (après confirmation apprenant)
        $p1 = $this->presenceService->confirmerPresenceApprenant($p1->id, $ctx['apprenant1']->id);
        $this->assertSame(PresenceService::STATUT_A_VERIFIER, $p1->statut['code']);

        // 3. PRESENT (après validation formateur)
        $p1 = $this->presenceService->validerPresence($p1->id, true, $ctx['formateur']->id);
        $this->assertSame(PresenceService::STATUT_PRESENT, $p1->statut['code']);

        // 4. ABSENT (si invalidé ou à la clôture sans confirmation)
        $p1 = $this->presenceService->validerPresence($p1->id, false, $ctx['formateur']->id);
        $this->assertSame(PresenceService::STATUT_ABSENT, $p1->statut['code']);
    }

    public function test_isolation_entre_seances_s1_et_s2_pour_apprenant(): void
    {
        $ctx = $this->creerActeursTest();
        Carbon::setTestNow(Carbon::parse('2026-12-03 09:30:00'));

        $s1 = $this->seanceFormationService->create([
            'formateur_id' => $ctx['formateur']->id,
            'groupe_id' => $ctx['groupe']->id,
            'code_seance' => 'S1',
            'date_seance' => '2026-12-03',
        ]);

        $pendingS1 = $this->presenceService->getPresenceAConfirmerPourApprenant($ctx['apprenant1']->id);
        $this->assertNotNull($pendingS1);
        $this->assertSame($s1->id, $pendingS1->seance_formation_id);

        $this->presenceService->confirmerPresenceApprenant($pendingS1->id, $ctx['apprenant1']->id);
        $this->assertNull($this->presenceService->getPresenceAConfirmerPourApprenant($ctx['apprenant1']->id));

        // Passage à S2 à 11h45 -> l'apprenant doit de nouveau confirmer pour S2
        Carbon::setTestNow(Carbon::parse('2026-12-03 11:45:00'));
        $s2 = $this->seanceFormationService->create([
            'formateur_id' => $ctx['formateur']->id,
            'groupe_id' => $ctx['groupe']->id,
            'code_seance' => 'S2',
            'date_seance' => '2026-12-03',
        ]);

        $pendingS2 = $this->presenceService->getPresenceAConfirmerPourApprenant($ctx['apprenant1']->id);
        $this->assertNotNull($pendingS2);
        $this->assertSame($s2->id, $pendingS2->seance_formation_id);
    }

    public function test_endpoints_http_apprenant_et_securite(): void
    {
        $ctx = $this->creerActeursTest();
        Carbon::setTestNow(Carbon::parse('2026-12-03 10:00:00'));

        $seance = $this->seanceFormationService->create([
            'formateur_id' => $ctx['formateur']->id,
            'groupe_id' => $ctx['groupe']->id,
            'code_seance' => 'S1',
            'date_seance' => '2026-12-03',
        ]);

        $pAutreApprenant = Presence::where('seance_formation_id', $seance->id)
            ->where('apprenant_id', $ctx['apprenant2']->id)
            ->firstOrFail();

        // Apprenant 1 vérifie sa séance active
        $resCheck = $this->actingAs($ctx['userApprenant1'])
            ->getJson(route('presences.checkActive'));

        $resCheck->assertOk()
            ->assertJsonPath('has_pending', true)
            ->assertJsonPath('presence.code_seance', 'S1');

        $presenceId = $resCheck->json('presence.id');

        // Interdit de confirmer la présence d'un autre apprenant
        $this->actingAs($ctx['userApprenant1'])
            ->postJson(route('presences.confirmerMaPresence'), ['presence_id' => $pAutreApprenant->id])
            ->assertStatus(422);

        // Interdit d'appeler l'endpoint formateur
        $this->actingAs($ctx['userApprenant1'])
            ->patchJson(route('presences.changerStatut', ['id' => $presenceId]), ['est_present' => true])
            ->assertStatus(403);

        // Confirmation légitime
        $this->actingAs($ctx['userApprenant1'])
            ->postJson(route('presences.confirmerMaPresence'), ['presence_id' => $presenceId])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('statut.code', PresenceService::STATUT_A_VERIFIER);

        // Plus rien en attente pour cette séance
        $this->actingAs($ctx['userApprenant1'])
            ->getJson(route('presences.checkActive'))
            ->assertOk()
            ->assertJsonPath('has_pending', false);
    }

    public function test_endpoints_http_formateur_confirmation_validation_et_cloture(): void
    {
        $ctx = $this->creerActeursTest();
        Carbon::setTestNow(Carbon::parse('2026-12-03 15:00:00')); // Jeudi (J4) S3

        // 1. Premier démarrage sans emploi du temps -> propose la création sans rien créer en BDD
        $resCheck = $this->actingAs($ctx['userFormateur'])
            ->getJson(route('seancePlannings.aConfirmer'));

        $resCheck->assertOk()
            ->assertJsonPath('has_pending', false)
            ->assertJsonPath('needs_creation', true)
            ->assertJsonPath('mode', 'create')
            ->assertJsonPath('seance.code_seance', 'S3');

        $this->assertSame(0, EmploiTemp::where('formateur_id', $ctx['formateur']->id)->count());

        // 2. Formateur crée et confirme la séance planning du créneau courant -> crée EmploiTemp (fin 31/07) + 1 SeancePlanning + SeanceFormation
        $resCreer = $this->actingAs($ctx['userFormateur'])
            ->postJson(route('seancePlannings.creerEtConfirmer'), ['groupe_id' => $ctx['groupe']->id]);

        $resCreer->assertOk()->assertJsonPath('success', true);
        $emploiTempId = $resCreer->json('emploi_temp_id');
        $seanceFormationId = $resCreer->json('seance_formation_id');

        $emploiTemp = EmploiTemp::findOrFail($emploiTempId);
        $this->assertSame('2027-07-31', $emploiTemp->date_fin->toDateString());
        $this->assertSame(1, SeancePlanning::where('emploi_temps_id', $emploiTempId)->count());

        // 3. Apprenant 1 confirme sa présence (-> A_VERIFIER)
        $p1 = Presence::where('seance_formation_id', $seanceFormationId)
            ->where('apprenant_id', $ctx['apprenant1']->id)
            ->firstOrFail();
        $this->presenceService->confirmerPresenceApprenant($p1->id, $ctx['apprenant1']->id);

        // 4. Formateur valide en lot les confirmations A_VERIFIER -> PRESENT
        $this->actingAs($ctx['userFormateur'])
            ->postJson(route('seanceFormations.validerConfirmes', ['id' => $seanceFormationId]))
            ->assertOk()
            ->assertJsonPath('validated_count', 1);

        $this->assertSame(PresenceService::STATUT_PRESENT, $p1->fresh()->statut['code']);

        // 5. Formateur clôture la séance -> Apprenant 2 passe en ABSENT
        $this->actingAs($ctx['userFormateur'])
            ->postJson(route('seanceFormations.cloturer', ['id' => $seanceFormationId]))
            ->assertOk()
            ->assertJsonPath('success', true);

        $p2 = Presence::where('seance_formation_id', $seanceFormationId)
            ->where('apprenant_id', $ctx['apprenant2']->id)
            ->firstOrFail();
        $this->assertSame(PresenceService::STATUT_ABSENT, $p2->fresh()->statut['code']);
    }

    public function test_endpoints_http_formateur_confirmation_planning_existant_et_clonage(): void
    {
        $ctx = $this->creerActeursTest();
        Carbon::setTestNow(Carbon::parse('2026-12-03 10:00:00')); // Jeudi (J4) S1

        $emploiTemp = app(EmploiTempService::class)->create([
            'titre' => 'Emploi Actif',
            'date_debut' => '2026-12-01',
            'formateur_id' => $ctx['formateur']->id,
            'est_actif' => true,
        ]);
        $planning = $this->seancePlanningService->findOrCreatePlanning($emploiTemp->id, $ctx['groupe']->id, 4, 'S1', false);

        // 1. Planning existant pour J4 S1 -> mode confirm
        $resPlannings = $this->actingAs($ctx['userFormateur'])
            ->getJson(route('seancePlannings.aConfirmer'));

        $resPlannings->assertOk()
            ->assertJsonPath('has_pending', true)
            ->assertJsonPath('mode', 'confirm')
            ->assertJsonPath('plannings.0.id', $planning->id);

        // 2. Confirmation du planning existant -> crée SeanceFormation
        $this->actingAs($ctx['userFormateur'])
            ->postJson(route('seancePlannings.confirmer', ['id' => $planning->id]))
            ->assertOk()
            ->assertJsonPath('success', true);

        // 3. Clonage HTTP (nécessite permission create-emploiTemp) -> crée un nouvel EmploiTemp inactif
        $ctx['userFormateur']->givePermissionTo('create-emploiTemp');
        $resClone = $this->actingAs($ctx['userFormateur'])
            ->getJson(route('emploiTemps.cloner', ['id' => $emploiTemp->id]), ['X-Requested-With' => 'XMLHttpRequest']);

        $resClone->assertOk()->assertJsonPath('success', true);
        $cloneId = $resClone->json('data.entity_id');
        $clone = EmploiTemp::findOrFail($cloneId);

        $this->assertFalse($clone->est_actif);
        $this->assertTrue($emploiTemp->fresh()->est_actif);
        $this->assertSame(1, SeancePlanning::where('emploi_temps_id', $cloneId)->where('est_confirmee', true)->count());
    }

    public function test_indicateur_activite_pedagogique_pendant_seance(): void
    {
        $ctx = $this->creerActeursTest();
        $seance = $this->seanceFormationService->create([
            'formateur_id' => $ctx['formateur']->id,
            'groupe_id' => $ctx['groupe']->id,
            'code_seance' => 'S2',
            'date_seance' => '2026-12-03',
        ]);

        $p1 = Presence::where('seance_formation_id', $seance->id)
            ->where('apprenant_id', $ctx['apprenant1']->id)
            ->firstOrFail();

        $mockHist = Mockery::mock(HistoriqueRealisationTacheService::class);
        $mockHist->shouldReceive('hasUserActivityBetween')
            ->once()
            ->withArgs(function (int $userId, Carbon $start, Carbon $end) use ($ctx) {
                return $userId === $ctx['userApprenant1']->id
                    && $start->format('H:i') === '11:30'
                    && $end->format('H:i') === '14:00';
            })
            ->andReturn(true);

        $this->app->instance(HistoriqueRealisationTacheService::class, $mockHist);

        $this->assertTrue($this->presenceService->hasActivitePedagogiquePendantSeance($p1));
    }

    public function test_seance_passee_ne_demande_pas_confirmation_apprenant_et_informe_formateur(): void
    {
        $ctx = $this->creerActeursTest();
        Carbon::setTestNow(Carbon::parse('2026-12-03 15:00:00')); // Pendant S3

        // Création d'une séance S1 du jour même (déjà terminée à 11:30)
        $seanceS1Passee = $this->seanceFormationService->create([
            'formateur_id' => $ctx['formateur']->id,
            'groupe_id' => $ctx['groupe']->id,
            'code_seance' => 'S1',
            'date_seance' => '2026-12-03',
        ]);

        // Un message warning doit informer le formateur
        $serviceMessages = session()->get('service_messages', []);
        $this->assertNotEmpty($serviceMessages);
        $this->assertSame('warning', end($serviceMessages)['type']);

        // L'apprenant ne reçoit aucune demande de confirmation pour une séance passée non forcée
        $this->assertNull($this->presenceService->getPresenceAConfirmerPourApprenant($ctx['apprenant1']->id));
        $this->actingAs($ctx['userApprenant1'])
            ->getJson(route('presences.checkActive'))
            ->assertOk()
            ->assertJsonPath('has_pending', false);

        // Même constat pour une séance créée sur une date antérieure
        $this->seanceFormationService->create([
            'formateur_id' => $ctx['formateur']->id,
            'groupe_id' => $ctx['groupe']->id,
            'code_seance' => 'S2',
            'date_seance' => '2026-12-02',
        ]);
        $this->assertNull($this->presenceService->getPresenceAConfirmerPourApprenant($ctx['apprenant1']->id));
        $this->assertTrue($this->seanceFormationService->estSeancePassee($seanceS1Passee));
    }

    public function test_forcer_confirmation_sur_seance_passee_active_demande_apprenant(): void
    {
        if (!Schema::hasColumn('seance_formations', 'forcer_confirmation_apprenant')) {
            $this->markTestSkipped('La colonne forcer_confirmation_apprenant requiert php artisan migrate.');
        }

        $ctx = $this->creerActeursTest();
        Carbon::setTestNow(Carbon::parse('2026-12-03 15:00:00')); // Pendant S3

        // 1. Création d'une séance d'hier sans forçage -> pas de demande apprenant
        $seanceHier = $this->seanceFormationService->create([
            'formateur_id' => $ctx['formateur']->id,
            'groupe_id' => $ctx['groupe']->id,
            'code_seance' => 'S1',
            'date_seance' => '2026-12-02',
        ]);
        $this->assertNull($this->presenceService->getPresenceAConfirmerPourApprenant($ctx['apprenant1']->id));

        // 2. Le formateur force la demande via l'endpoint HTTP -> l'apprenant reçoit la modale
        $this->actingAs($ctx['userFormateur'])
            ->postJson(route('seanceFormations.forcerConfirmation', ['id' => $seanceHier->id, 'forcer' => 1]))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('forcer_confirmation_apprenant', true);

        $this->actingAs($ctx['userApprenant1'])
            ->getJson(route('presences.checkActive'))
            ->assertOk()
            ->assertJsonPath('has_pending', true)
            ->assertJsonPath('presence.code_seance', 'S1');

        // 3. Après clôture, la demande disparaît
        $this->seanceFormationService->cloturerSeance($seanceHier->id);
        $this->assertNull($this->presenceService->getPresenceAConfirmerPourApprenant($ctx['apprenant1']->id));

        // 4. Création directe avec forcer_confirmation_apprenant = true sur créneau S1 passé du jour
        $seanceForcee = $this->seanceFormationService->create([
            'formateur_id' => $ctx['formateur']->id,
            'groupe_id' => $ctx['groupe']->id,
            'code_seance' => 'S1',
            'date_seance' => '2026-12-03',
            'forcer_confirmation_apprenant' => true,
        ]);
        $this->assertTrue((bool) $seanceForcee->forcer_confirmation_apprenant);
        $this->assertNotNull($this->presenceService->getPresenceAConfirmerPourApprenant($ctx['apprenant1']->id));
    }

    public function test_synchronisation_taches_sur_absence_et_restauration_sans_toucher_anciennes_absences(): void
    {
        if (!Schema::hasTable('presence_tache_absences')) {
            $this->markTestSkipped('La table presence_tache_absences requiert php artisan migrate.');
        }

        $ctx = $this->creerActeursTest();
        $this->actingAs($ctx['userFormateur']);

        $color = SysColor::first() ?? SysColor::create([
            'name' => 'Slate ' . Str::random(4),
            'hex' => '#6c757d',
            'reference' => 'CLR-' . Str::uuid(),
        ]);

        $wfInProgress = WorkflowTache::where('code', 'IN_PROGRESS')->firstOrFail();
        $wfAbsent = WorkflowTache::where('code', 'ABSENT')->firstOrFail();
        $wfToApprove = WorkflowTache::where('code', 'TO_APPROVE')->firstOrFail();
        $wfRemediation = WorkflowTache::where('code', 'EN_REMEDIATION')->firstOrFail();

        $creerEtat = function (int $formateurId, WorkflowTache $wf, string $nom) use ($color): EtatRealisationTache {
            return EtatRealisationTache::create([
                'nom' => $nom,
                'workflow_tache_id' => $wf->id,
                'formateur_id' => $formateurId,
                'sys_color_id' => $color->id,
                'reference' => 'ERT-' . Str::uuid(),
            ]);
        };

        $etatInProgress = $creerEtat($ctx['formateur']->id, $wfInProgress, 'En cours test');
        $etatAbsent = $creerEtat($ctx['formateur']->id, $wfAbsent, 'Absent test');
        $etatToApprove = $creerEtat($ctx['formateur']->id, $wfToApprove, 'À valider test');
        $etatRemediation = $creerEtat($ctx['formateur']->id, $wfRemediation, 'En remédiation test');

        $autreFormateur = Formateur::create([
            'matricule' => 'MAT-F2-' . Str::random(6),
            'nom' => 'Autre',
            'prenom' => 'Formateur',
            'reference' => 'F2-' . Str::uuid(),
        ]);
        $etatInProgressAutre = $creerEtat($autreFormateur->id, $wfInProgress, 'En cours autre');
        $creerEtat($autreFormateur->id, $wfAbsent, 'Absent autre');

        $anneeId = $ctx['groupe']->annee_formation_id;
        $filiere = Filiere::first() ?? Filiere::create([
            'code' => 'FIL-' . Str::random(4),
            'nom' => 'Filiere test',
            'reference' => 'FIL-' . Str::uuid(),
        ]);

        $creerProjetAvecAffectation = function (int $formateurId, string $titre) use ($ctx, $anneeId, $filiere): array {
            $projet = Projet::create([
                'titre' => $titre,
                'travail_a_faire' => 'Travail test',
                'critere_de_travail' => 'Critères test',
                'nombre_jour' => 5,
                'formateur_id' => $formateurId,
                'groupe_id' => $ctx['groupe']->id,
                'filiere_id' => $filiere->id,
                'reference' => 'PRJ-' . Str::uuid(),
            ]);
            $affectation = AffectationProjet::create([
                'date_debut' => '2026-12-01',
                'annee_formation_id' => $anneeId,
                'groupe_id' => $ctx['groupe']->id,
                'projet_id' => $projet->id,
                'reference' => 'AFF-' . Str::uuid(),
            ]);
            $rp = RealisationProjet::create([
                'date_debut' => '2026-12-01',
                'affectation_projet_id' => $affectation->id,
                'apprenant_id' => $ctx['apprenant1']->id,
                'reference' => 'RP-' . Str::uuid(),
            ]);
            return [$projet, $affectation, $rp];
        };

        [$projet1, $aff1, $rp1] = $creerProjetAvecAffectation($ctx['formateur']->id, 'Projet 1 Formateur');
        [$projet2, $aff2, $rp2] = $creerProjetAvecAffectation($ctx['formateur']->id, 'Projet 2 Formateur');
        [$projetAutre, $affAutre, $rpAutre] = $creerProjetAvecAffectation($autreFormateur->id, 'Projet Autre Formateur');

        $creerTacheRealisation = function (Projet $projet, AffectationProjet $aff, RealisationProjet $rp, EtatRealisationTache $etat, string $titre): RealisationTache {
            $tache = Tache::create([
                'titre' => $titre,
                'projet_id' => $projet->id,
                'reference' => 'TCH-' . Str::uuid(),
            ]);
            $ta = TacheAffectation::create([
                'tache_id' => $tache->id,
                'affectation_projet_id' => $aff->id,
                'reference' => 'TA-' . Str::uuid(),
            ]);
            return RealisationTache::create([
                'tache_id' => $tache->id,
                'tache_affectation_id' => $ta->id,
                'realisation_projet_id' => $rp->id,
                'etat_realisation_tache_id' => $etat->id,
                'reference' => 'RT-' . Str::uuid(),
            ]);
        };

        $rtEnCours1 = $creerTacheRealisation($projet1, $aff1, $rp1, $etatInProgress, 'Tâche en cours P1');
        $rtEnCours2 = $creerTacheRealisation($projet2, $aff2, $rp2, $etatInProgress, 'Tâche en cours P2');
        $rtDejaAbsente = $creerTacheRealisation($projet1, $aff1, $rp1, $etatAbsent, 'Ancienne tâche déjà absente');
        $rtEnAttenteVal = $creerTacheRealisation($projet1, $aff1, $rp1, $etatToApprove, 'Tâche à valider');
        $rtEnRemediation = $creerTacheRealisation($projet2, $aff2, $rp2, $etatRemediation, 'Tâche en remédiation');
        $rtAutreFormateur = $creerTacheRealisation($projetAutre, $affAutre, $rpAutre, $etatInProgressAutre, 'Tâche autre formateur');

        $seance = $this->seanceFormationService->create([
            'formateur_id' => $ctx['formateur']->id,
            'groupe_id' => $ctx['groupe']->id,
            'code_seance' => 'S2',
            'date_seance' => '2026-12-03',
        ]);
        $presence = Presence::where('seance_formation_id', $seance->id)
            ->where('apprenant_id', $ctx['apprenant1']->id)
            ->firstOrFail();

        // 1. Marquer l'apprenant ABSENT -> seules les tâches IN_PROGRESS du formateur basculent à ABSENT
        $this->actingAs($ctx['userFormateur'])
            ->patchJson(route('presences.changerStatut', ['id' => $presence->id]), ['est_present' => false])
            ->assertOk();

        $this->assertSame($etatAbsent->id, $rtEnCours1->fresh()->etat_realisation_tache_id);
        $this->assertSame($etatAbsent->id, $rtEnCours2->fresh()->etat_realisation_tache_id);
        $this->assertSame($etatAbsent->id, $rtDejaAbsente->fresh()->etat_realisation_tache_id);
        $this->assertSame($etatToApprove->id, $rtEnAttenteVal->fresh()->etat_realisation_tache_id);
        $this->assertSame($etatRemediation->id, $rtEnRemediation->fresh()->etat_realisation_tache_id);
        $this->assertSame($etatInProgressAutre->id, $rtAutreFormateur->fresh()->etat_realisation_tache_id);

        $tracesIds = PresenceTacheAbsence::where('presence_id', $presence->id)
            ->pluck('realisation_tache_id')
            ->sort()
            ->values()
            ->all();
        $this->assertSame([$rtEnCours1->id, $rtEnCours2->id], $tracesIds);

        // 2. Si rtEnCours2 évolue manuellement entre temps (ex: TO_APPROVE), la restauration ne l'écrase pas
        $rtEnCours2->update(['etat_realisation_tache_id' => $etatToApprove->id]);
        $etatAvantCorrection = $rtEnCours2->fresh()->etat_realisation_tache_id;
        $this->assertNotSame($etatAbsent->id, $etatAvantCorrection);
        $this->assertNotSame($etatInProgress->id, $etatAvantCorrection);

        // 3. Formateur corrige l'erreur : Absent -> Présent
        $this->actingAs($ctx['userFormateur'])
            ->patchJson(route('presences.changerStatut', ['id' => $presence->id]), ['est_present' => true])
            ->assertOk();

        $this->assertSame($etatInProgress->id, $rtEnCours1->fresh()->etat_realisation_tache_id);
        $this->assertSame($etatAvantCorrection, $rtEnCours2->fresh()->etat_realisation_tache_id);
        $this->assertSame($etatAbsent->id, $rtDejaAbsente->fresh()->etat_realisation_tache_id);
        $this->assertSame(0, PresenceTacheAbsence::where('presence_id', $presence->id)->count());

        // 4. Test du paramétrage sur PresenceService ($workflowCodesTachesABasculerSurAbsence)
        $this->presenceService->setWorkflowCodesTachesABasculerSurAbsence(['IN_PROGRESS', 'EN_REMEDIATION']);
        try {
            $this->presenceService->validerPresence($presence->id, false, $ctx['formateur']->id);
            $this->assertSame($etatAbsent->id, $rtEnCours1->fresh()->etat_realisation_tache_id);
            $this->assertSame($etatAbsent->id, $rtEnRemediation->fresh()->etat_realisation_tache_id);

            $this->presenceService->validerPresence($presence->id, true, $ctx['formateur']->id);
            $this->assertSame($etatInProgress->id, $rtEnCours1->fresh()->etat_realisation_tache_id);
            $this->assertSame($etatRemediation->id, $rtEnRemediation->fresh()->etat_realisation_tache_id);
        } finally {
            $this->presenceService->setWorkflowCodesTachesABasculerSurAbsence(['IN_PROGRESS']);
        }
    }
}
