<?php

namespace Tests\Feature\PkgRealisationTache\Collaboration;

use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Modules\PkgApprenants\Models\Apprenant;
use Modules\PkgApprenants\Models\Groupe;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgCreationProjet\Models\Projet;
use Modules\PkgCreationTache\Models\Tache;
use Modules\PkgFormation\Models\Filiere;
use Modules\PkgFormation\Models\Formateur;
use Modules\PkgFormation\Services\AnneeFormationService;
use Modules\PkgNotification\Models\Notification;
use Modules\PkgRealisationProjets\Models\AffectationProjet;
use Modules\PkgRealisationProjets\Models\EtatsRealisationProjet;
use Modules\PkgRealisationProjets\Models\RealisationProjet;
use Modules\PkgRealisationTache\Models\EtatRealisationTache;
use Modules\PkgRealisationTache\Models\RealisationTache;
use Modules\PkgRealisationTache\Models\TacheAffectation;
use Modules\PkgRealisationTache\Models\WorkflowTache;
use Modules\PkgRealisationTache\Services\TacheAffectationService;
use Tests\TestCase;

class LiveCodingScheduleSelectionAndDelayAlertTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        if (!Schema::hasColumn('tache_affectations', 'date_live_coding_planifiee')) {
            $this->markTestSkipped('Migration date_live_coding_planifiee non exécutée.');
        }
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function seedScenario(): array
    {
        $uid = Str::upper(Str::random(5));
        $annee = app(AnneeFormationService::class)->getCurrentAnneeFormation();
        $filiere = Filiere::firstOrCreate(['code' => 'FIL-LCS-' . $uid], ['nom' => 'Filière ' . $uid, 'reference' => 'FIL-LCS-' . $uid]);
        $roleFormateur = Role::firstOrCreate(['name' => Role::FORMATEUR_ROLE, 'guard_name' => 'web'], ['reference' => Role::FORMATEUR_ROLE]);
        $roleApprenant = Role::firstOrCreate(['name' => Role::APPRENANT_ROLE, 'guard_name' => 'web'], ['reference' => Role::APPRENANT_ROLE]);

        $userForm = User::create([
            'name' => 'Formateur ' . $uid,
            'email' => 'form.lcs.' . strtolower($uid) . '@example.test',
            'password' => Hash::make('password'),
            'reference' => 'USR-FLCS-' . $uid,
            'must_change_password' => false,
        ]);
        $userForm->assignRole($roleFormateur);
        $formateur = Formateur::create(['nom' => 'Form', 'prenom' => $uid, 'email' => $userForm->email, 'user_id' => $userForm->id, 'reference' => 'FRM-LCS-' . $uid]);

        $groupe = Groupe::create(['code' => 'GLCS-' . $uid, 'nom' => 'Groupe ' . $uid, 'filiere_id' => $filiere->id, 'annee_formation_id' => $annee->id, 'reference' => 'GLCS-' . $uid]);
        $projet = Projet::create(['titre' => 'Projet LCS ' . $uid, 'ordre' => 1, 'filiere_id' => $filiere->id, 'formateur_id' => $formateur->id, 'reference' => 'PRJ-LCS-' . $uid]);
        $aff = AffectationProjet::create(['projet_id' => $projet->id, 'groupe_id' => $groupe->id, 'annee_formation_id' => $annee->id, 'date_debut' => now()->subDay(), 'date_fin' => now()->addDays(4), 'reference' => 'AFF-LCS-' . $uid]);

        $tache = Tache::create(['ordre' => 1, 'titre' => 'Tache LCS ' . $uid, 'projet_id' => $projet->id, 'is_live_coding_task' => true, 'reference' => 'TCH-LCS-' . $uid]);
        $ta = TacheAffectation::create(['tache_id' => $tache->id, 'affectation_projet_id' => $aff->id, 'pourcentage_realisation_live_coding' => 80, 'reference' => 'TA-LCS-' . $uid]);

        $wfIp = WorkflowTache::where('code', 'IN_PROGRESS')->first();
        $wfReady = WorkflowTache::where('code', 'READY_FOR_LIVE_CODING')->first();
        $wfValideInter = WorkflowTache::where('code', 'VALIDE_INTERMEDIAIRE')->first() ?? WorkflowTache::where('code', 'APPROVED')->first();
        $etatRp = EtatsRealisationProjet::first();
        if (!$wfIp || !$wfReady || !$wfValideInter || !$etatRp) {
            $this->markTestSkipped('Workflows requis (IN_PROGRESS, READY_FOR_LIVE_CODING, APPROVED/VALIDE_INTERMEDIAIRE) absents.');
        }

        $etatIp = EtatRealisationTache::firstOrCreate(['workflow_tache_id' => $wfIp->id, 'formateur_id' => $formateur->id], ['nom' => 'En cours', 'reference' => 'ERT-IP-' . $uid]);
        $etatValide = EtatRealisationTache::firstOrCreate(['workflow_tache_id' => $wfValideInter->id, 'formateur_id' => $formateur->id], ['nom' => 'Validée intermédiaire', 'reference' => 'ERT-VI-' . $uid]);

        $u1 = User::create(['name' => 'Apprenant Un', 'email' => 'a1.' . strtolower($uid) . '@example.test', 'password' => Hash::make('password'), 'reference' => 'UA1-' . $uid, 'must_change_password' => false]);
        $u1->assignRole($roleApprenant);
        $a1 = Apprenant::create(['nom' => 'Candidat', 'prenom' => 'Un', 'user_id' => $u1->id, 'groupe_id' => $groupe->id, 'reference' => 'A1-' . $uid]);
        $a1->groupes()->syncWithoutDetaching([$groupe->id]);

        $u2 = User::create(['name' => 'Apprenant Deux', 'email' => 'a2.' . strtolower($uid) . '@example.test', 'password' => Hash::make('password'), 'reference' => 'UA2-' . $uid, 'must_change_password' => false]);
        $u2->assignRole($roleApprenant);
        $a2 = Apprenant::create(['nom' => 'EnCours', 'prenom' => 'Deux', 'user_id' => $u2->id, 'groupe_id' => $groupe->id, 'reference' => 'A2-' . $uid]);
        $a2->groupes()->syncWithoutDetaching([$groupe->id]);

        $rp1 = RealisationProjet::create(['affectation_projet_id' => $aff->id, 'apprenant_id' => $a1->id, 'etats_realisation_projet_id' => $etatRp->id, 'reference' => 'RP1-' . $uid]);
        $rp2 = RealisationProjet::create(['affectation_projet_id' => $aff->id, 'apprenant_id' => $a2->id, 'etats_realisation_projet_id' => $etatRp->id, 'reference' => 'RP2-' . $uid]);

        $rt1 = RealisationTache::create(['tache_id' => $tache->id, 'tache_affectation_id' => $ta->id, 'realisation_projet_id' => $rp1->id, 'etat_realisation_tache_id' => $etatValide->id, 'reference' => 'RT1-' . $uid]);
        $rt2 = RealisationTache::create(['tache_id' => $tache->id, 'tache_affectation_id' => $ta->id, 'realisation_projet_id' => $rp2->id, 'etat_realisation_tache_id' => $etatIp->id, 'reference' => 'RT2-' . $uid]);

        $unauthorized = User::create(['name' => 'Apprenant Sans Droit', 'email' => 'unauth.' . strtolower($uid) . '@example.test', 'password' => Hash::make('password'), 'reference' => 'UUN-' . $uid, 'must_change_password' => false]);
        $unauthorized->assignRole($roleApprenant);

        return compact('userForm', 'formateur', 'ta', 'rt1', 'rt2', 'unauthorized', 'tache');
    }

    public function test_decreasing_threshold_below_current_progress_selects_learner_and_launches_live_coding(): void
    {
        $ctx = $this->seedScenario();

        // 1/2 = 50% validé : abaisser le seuil à 50% doit sélectionner automatiquement rt1
        $this->actingAs($ctx['userForm'])
            ->postJson(route('tacheAffectations.updateSeuilLiveCoding', ['id' => $ctx['ta']->id]), [
                'seuil_live_coding' => 50,
            ])
            ->assertOk()
            ->assertJson(['success' => true]);

        $ctx['rt1']->refresh();
        $this->assertTrue((bool) $ctx['rt1']->is_live_coding);
        $this->assertSame('READY_FOR_LIVE_CODING', optional($ctx['rt1']->etatRealisationTache?->workflowTache)->code);
    }

    public function test_schedule_hhmm_forbids_learner_and_auto_launches_when_time_arrives_plus_5min_delay_alert(): void
    {
        $ctx = $this->seedScenario();
        $t0 = Carbon::create(2026, 12, 29, 14, 10, 0);
        Carbon::setTestNow($t0);

        $this->actingAs($ctx['unauthorized'])
            ->postJson(route('tacheAffectations.liveCodingAction', ['id' => $ctx['ta']->id]), [
                'heure_minute' => '14:15',
            ])
            ->assertForbidden();

        // Même si seulement 50% < seuil 80%, le formateur planifie à 14:15
        $this->actingAs($ctx['userForm'])
            ->postJson(route('tacheAffectations.liveCodingAction', ['id' => $ctx['ta']->id]), [
                'heure_minute' => '14:15',
            ])
            ->assertOk()
            ->assertJson([
                'success' => true,
                'date_live_coding_planifiee_hhmm' => '14:15',
            ]);

        // Avant 14:15 -> pas encore lancé
        Carbon::setTestNow(Carbon::create(2026, 12, 29, 14, 14, 0));
        $service = app(TacheAffectationService::class);
        $service->traiterPlanificationEtAlertesLiveCodingFormateur($ctx['userForm'], $ctx['formateur']->id);
        $ctx['rt1']->refresh();
        $this->assertFalse((bool) $ctx['rt1']->is_live_coding);

        // À 14:15 -> lancement automatique + notification apprenant
        Carbon::setTestNow(Carbon::create(2026, 12, 29, 14, 15, 5));
        $service->traiterPlanificationEtAlertesLiveCodingFormateur($ctx['userForm'], $ctx['formateur']->id);
        $ctx['rt1']->refresh();
        $this->assertTrue((bool) $ctx['rt1']->is_live_coding);
        $this->assertSame('READY_FOR_LIVE_CODING', optional($ctx['rt1']->etatRealisationTache?->workflowTache)->code);

        // À +3 min -> aucune alerte formateur avant 5 min
        Carbon::setTestNow(Carbon::create(2026, 12, 29, 14, 18, 5));
        $service->traiterPlanificationEtAlertesLiveCodingFormateur($ctx['userForm'], $ctx['formateur']->id);
        $this->assertSame(0, Notification::where('user_id', $ctx['userForm']->id)->where('is_sound_alert', true)->count());

        // À +5 min 10 sec -> alerte sonore formateur unique (idempotente)
        Carbon::setTestNow(Carbon::create(2026, 12, 29, 14, 20, 15));
        $service->traiterPlanificationEtAlertesLiveCodingFormateur($ctx['userForm'], $ctx['formateur']->id);
        $service->traiterPlanificationEtAlertesLiveCodingFormateur($ctx['userForm'], $ctx['formateur']->id);

        $alerts = Notification::where('user_id', $ctx['userForm']->id)
            ->where('is_sound_alert', true)
            ->get();

        $this->assertCount(1, $alerts, 'Une seule alerte sonore doit être envoyée au formateur après 5 min d’attente.');
    }
}
