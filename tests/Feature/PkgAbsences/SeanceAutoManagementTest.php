<?php

namespace Tests\Feature\PkgAbsences;

use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Modules\PkgAbsences\Database\Seeders\PkgAbsencesPermissionsSeeder;
use Modules\PkgAbsences\Models\Presence;
use Modules\PkgAbsences\Models\SeanceFormation;
use Modules\PkgAbsences\Services\EmploiTempService;
use Modules\PkgAbsences\Services\PresenceService;
use Modules\PkgAbsences\Services\SeanceFormationService;
use Modules\PkgAbsences\Services\SeancePlanningService;
use Modules\PkgApprenants\Models\Apprenant;
use Modules\PkgApprenants\Models\Groupe;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgFormation\Models\Formateur;
use Modules\PkgFormation\Services\AnneeFormationService;
use Tests\TestCase;

class SeanceAutoManagementTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        $this->afterApplicationCreated(function () {
            if (!Schema::hasTable('seance_formations')) {
                config(['database.connections.mysql.database' => env('TEST_MIGRATED_DB', 'solicode_2026')]);
                DB::purge('mysql');
            }
        });

        parent::setUp();

        if (!Schema::hasTable('seance_formations')) {
            $this->markTestSkipped('Les tables PkgAbsences ne sont pas migrées sur la base de test.');
        }

        (new PkgAbsencesPermissionsSeeder())->run();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function creerActeurs(): array
    {
        $uid = Str::upper(Str::random(6));
        $annee = app(AnneeFormationService::class)->getCurrentAnneeFormation();

        $roleFormateur = Role::where('name', Role::FORMATEUR_ROLE)->firstOrFail();
        $roleApprenant = Role::where('name', Role::APPRENANT_ROLE)->firstOrFail();

        $userFormateur = User::create([
            'name' => 'Formateur Auto ' . $uid,
            'email' => 'form.auto.' . strtolower($uid) . '@example.test',
            'password' => Hash::make('password'),
            'reference' => 'USR-FA-' . $uid,
            'must_change_password' => false,
        ]);
        $userFormateur->assignRole($roleFormateur);

        $formateur = Formateur::create([
            'matricule' => 'MAT-FA-' . $uid,
            'nom' => 'FormateurAuto',
            'prenom' => $uid,
            'user_id' => $userFormateur->id,
            'reference' => 'REF-FA-' . $uid,
        ]);

        $groupe = Groupe::create([
            'code' => 'GA-' . $uid,
            'nom' => 'Groupe Auto ' . $uid,
            'annee_formation_id' => $annee->id,
            'reference' => 'REF-GA-' . $uid,
        ]);
        $formateur->groupes()->attach($groupe->id);

        $userApprenant = User::create([
            'name' => 'Apprenant Auto ' . $uid,
            'email' => 'app.auto.' . strtolower($uid) . '@example.test',
            'password' => Hash::make('password'),
            'reference' => 'USR-AA-' . $uid,
            'must_change_password' => false,
        ]);
        $userApprenant->assignRole($roleApprenant);

        $apprenant = Apprenant::create([
            'nom' => 'ApprenantAuto',
            'prenom' => $uid,
            'prenom_arab' => 'تلقائي',
            'nom_arab' => 'اختبار',
            'tele_num' => '0600000222',
            'matricule' => 'MAT-AA-' . $uid,
            'sexe' => 'M',
            'actif' => true,
            'user_id' => $userApprenant->id,
            'reference' => 'REF-AA-' . $uid,
        ]);
        $groupe->apprenants()->attach($apprenant->id);

        return compact('annee', 'userFormateur', 'formateur', 'groupe', 'userApprenant', 'apprenant');
    }

    public function test_parametre_service_par_defaut_true_et_desactivation_bloque_automatisation(): void
    {
        $ctx = $this->creerActeurs();
        $emploiTempService = app(EmploiTempService::class);
        $planningService = app(SeancePlanningService::class);

        $this->assertTrue($emploiTempService->getDefaultGestionAutomatiqueAbsence());

        Carbon::setTestNow(Carbon::parse('2026-12-03 09:30:00')); // Jeudi = 4, S1

        $emploiDefaut = $emploiTempService->create([
            'titre' => 'Emploi Defaut Auto',
            'date_debut' => '2026-12-01',
            'formateur_id' => $ctx['formateur']->id,
            'annee_formation_id' => $ctx['annee']->id,
            'est_actif' => true,
        ]);
        $this->assertTrue((bool) $emploiDefaut->gestion_automatique_absence);

        // Désactivation explicite -> aucune création automatique via checkActive
        $emploiDesactive = $emploiTempService->update($emploiDefaut, ['gestion_automatique_absence' => false]);
        $this->assertFalse((bool) $emploiDesactive->gestion_automatique_absence);

        $planningService->findOrCreatePlanning($emploiDesactive->id, $ctx['groupe']->id, 4, 'S1', true);

        $this->actingAs($ctx['userApprenant'])
            ->getJson(route('presences.checkActive'))
            ->assertOk()
            ->assertJsonPath('has_pending', false);

        $this->assertSame(0, SeanceFormation::where('seance_planning_id', '>', 0)->whereHas('seancePlanning', fn ($q) => $q->where('emploi_temps_id', $emploiDesactive->id))->count());
    }

    public function test_creation_auto_sur_check_active_et_cloture_auto_y_compris_seance_manuelle_en_cours_mais_pas_ancienne(): void
    {
        $ctx = $this->creerActeurs();
        $emploiTempService = app(EmploiTempService::class);
        $planningService = app(SeancePlanningService::class);
        $seanceService = app(SeanceFormationService::class);

        // Jeudi 2026-12-03 à 09:30 (créneau S1 : 09:00-11:30)
        Carbon::setTestNow(Carbon::parse('2026-12-03 09:30:00'));

        $emploi = $emploiTempService->create([
            'titre' => 'Emploi Auto Actif',
            'date_debut' => '2026-12-01',
            'formateur_id' => $ctx['formateur']->id,
            'annee_formation_id' => $ctx['annee']->id,
            'est_actif' => true,
            'gestion_automatique_absence' => true,
        ]);

        $planningS1 = $planningService->findOrCreatePlanning($emploi->id, $ctx['groupe']->id, 4, 'S1', true);
        $planningS2 = $planningService->findOrCreatePlanning($emploi->id, $ctx['groupe']->id, 4, 'S2', true);
        $planningS3 = $planningService->findOrCreatePlanning($emploi->id, $ctx['groupe']->id, 4, 'S3', true);

        // Création manuelle d'une ANCIENNE séance (mardi 2026-12-01 S1, créneau déjà passé à 2026-12-03 09:30)
        $planningMardi = $planningService->findOrCreatePlanning($emploi->id, $ctx['groupe']->id, 2, 'S1', true);
        $ancienneManuelle = $seanceService->create([
            'seance_planning_id' => $planningMardi->id,
            'date_seance' => '2026-12-01',
            'est_cloturee' => false,
        ]);
        $this->assertFalse((bool) $ancienneManuelle->est_creee_automatiquement);

        // 1. L'apprenant interroge checkActive en S1 -> S1 est créée automatiquement et proposée
        $resS1 = $this->actingAs($ctx['userApprenant'])
            ->getJson(route('presences.checkActive'))
            ->assertOk()
            ->assertJsonPath('has_pending', true)
            ->assertJsonPath('presence.code_seance', 'S1');

        $seanceS1 = SeanceFormation::where('seance_planning_id', $planningS1->id)
            ->whereDate('date_seance', '2026-12-03')
            ->firstOrFail();
        $this->assertTrue((bool) $seanceS1->est_creee_automatiquement);
        $this->assertFalse($seanceS1->est_cloturee);
        $this->assertFalse($ancienneManuelle->fresh()->est_cloturee);

        // 2. Passage à S2 (11:45) + synchronisation -> S1 auto clôturée (non confirmé -> ABSENT), S2 créée auto
        Carbon::setTestNow(Carbon::parse('2026-12-03 11:45:00'));

        $this->actingAs($ctx['userApprenant'])
            ->getJson(route('presences.checkActive'))
            ->assertOk()
            ->assertJsonPath('has_pending', true)
            ->assertJsonPath('presence.code_seance', 'S2');

        $this->assertTrue($seanceS1->fresh()->est_cloturee);
        $presenceS1 = Presence::where('seance_formation_id', $seanceS1->id)
            ->where('apprenant_id', $ctx['apprenant']->id)
            ->firstOrFail();
        $this->assertFalse($presenceS1->est_present);
        $this->assertFalse($ancienneManuelle->fresh()->est_cloturee);

        // 3. Le formateur crée MANUELLEMENT S3 pendant son créneau en cours (15:00 <= 17:00)
        Carbon::setTestNow(Carbon::parse('2026-12-03 15:00:00'));
        $seanceS3ManuelleEnCours = $seanceService->create([
            'seance_planning_id' => $planningS3->id,
            'date_seance' => '2026-12-03',
            'est_cloturee' => false,
        ]);
        $this->assertFalse((bool) $seanceS3ManuelleEnCours->est_creee_automatiquement);

        // La création de S3 clôture automatiquement S2 auto, mais laisse l'ancienne séance manuelle ouverte
        $seanceS2 = SeanceFormation::where('seance_planning_id', $planningS2->id)
            ->whereDate('date_seance', '2026-12-03')
            ->firstOrFail();
        $this->assertTrue($seanceS2->fresh()->est_cloturee);
        $this->assertFalse($ancienneManuelle->fresh()->est_cloturee);

        // 4. À 17:10 (S3 a dépassé son créneau 14:30-17:00), la commande Artisan ferme S3 (bien que créée manuellement pendant S3)
        // mais protège TOUJOURS l'ancienne séance manuelle de régularisation !
        Carbon::setTestNow(Carbon::parse('2026-12-03 17:10:00'));
        Artisan::call('pkg-absences:sync-seances');

        $this->assertTrue($seanceS3ManuelleEnCours->fresh()->est_cloturee);
        $this->assertFalse($ancienneManuelle->fresh()->est_cloturee);
    }

    public function test_activation_gestion_auto_sur_emploi_existant_ferme_seance_en_cours_depassee(): void
    {
        $ctx = $this->creerActeurs();
        $emploiTempService = app(EmploiTempService::class);
        $planningService = app(SeancePlanningService::class);
        $seanceService = app(SeanceFormationService::class);

        // Emploi créé avec gestion auto désactivée ; S2 créée manuellement pendant S2 (12:00 <= 14:00)
        Carbon::setTestNow(Carbon::parse('2026-12-03 12:00:00'));
        $emploi = $emploiTempService->create([
            'titre' => 'Emploi Manuel Temporaire',
            'date_debut' => '2026-12-01',
            'formateur_id' => $ctx['formateur']->id,
            'annee_formation_id' => $ctx['annee']->id,
            'est_actif' => true,
            'gestion_automatique_absence' => false,
        ]);
        $planningS2 = $planningService->findOrCreatePlanning($emploi->id, $ctx['groupe']->id, 4, 'S2', true);

        $seanceS2 = $seanceService->create([
            'seance_planning_id' => $planningS2->id,
            'date_seance' => '2026-12-03',
            'est_cloturee' => false,
        ]);

        // Après 14:00, le formateur active gestion_automatique_absence sur l'emploi du temps
        Carbon::setTestNow(Carbon::parse('2026-12-03 14:15:00'));
        $emploiTempService->update($emploi, ['gestion_automatique_absence' => true]);

        // S2 créée en cours a dépassé 14:00 et doit être fermée immédiatement à l'activation
        $this->assertTrue($seanceS2->fresh()->est_cloturee);
    }

    public function test_confirmation_demandee_une_seule_fois_puis_lancement_automatique_sans_modale(): void
    {
        $ctx = $this->creerActeurs();
        $emploiTempService = app(EmploiTempService::class);
        $planningService = app(SeancePlanningService::class);

        // Jeudi 2026-12-03 à 09:30 (S1)
        Carbon::setTestNow(Carbon::parse('2026-12-03 09:30:00'));

        $emploi = $emploiTempService->create([
            'titre' => 'Emploi Première Confirmation',
            'date_debut' => '2026-12-01',
            'formateur_id' => $ctx['formateur']->id,
            'annee_formation_id' => $ctx['annee']->id,
            'est_actif' => true,
            'gestion_automatique_absence' => true,
        ]);

        // 1. Créneau ajouté dans l'emploi du temps non encore confirmé (`est_confirmee = false`)
        $planning = $planningService->findOrCreatePlanning($emploi->id, $ctx['groupe']->id, 4, 'S1', false);

        // Aucune séance ne doit être auto-créée avant la première confirmation du formateur
        $this->actingAs($ctx['userFormateur'])
            ->getJson(route('seancePlannings.aConfirmer'))
            ->assertOk()
            ->assertJsonPath('mode', 'confirm')
            ->assertJsonPath('has_pending', true);

        $this->assertSame(0, SeanceFormation::where('seance_planning_id', $planning->id)->count());

        // 2. Le formateur confirme UNE seule fois -> `est_confirmee = true` et séance du 03/12 lancée
        $this->actingAs($ctx['userFormateur'])
            ->postJson(route('seancePlannings.confirmer', ['id' => $planning->id]))
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertTrue((bool) $planning->fresh()->est_confirmee);
        $this->assertSame(1, SeanceFormation::where('seance_planning_id', $planning->id)->whereDate('date_seance', '2026-12-03')->count());

        // 3. Semaine suivante : Jeudi 2026-12-10 à 09:30 (S1)
        // Le formateur ouvre l'application -> aucune modale de confirmation (`mode = null`),
        // la séance et la présence de l'apprenant actif sont créées automatiquement !
        Carbon::setTestNow(Carbon::parse('2026-12-10 09:30:00'));

        $this->actingAs($ctx['userFormateur'])
            ->getJson(route('seancePlannings.aConfirmer'))
            ->assertOk()
            ->assertJsonPath('mode', null)
            ->assertJsonPath('has_pending', false)
            ->assertJsonPath('needs_creation', false);

        $seanceSemaineSuivante = SeanceFormation::where('seance_planning_id', $planning->id)
            ->whereDate('date_seance', '2026-12-10')
            ->first();

        $this->assertNotNull($seanceSemaineSuivante, 'La séance de la semaine suivante doit être créée automatiquement.');
        $this->assertTrue((bool) $seanceSemaineSuivante->est_creee_automatiquement);
        $this->assertSame(
            1,
            Presence::where('seance_formation_id', $seanceSemaineSuivante->id)
                ->where('apprenant_id', $ctx['apprenant']->id)
                ->count()
        );
    }
}
