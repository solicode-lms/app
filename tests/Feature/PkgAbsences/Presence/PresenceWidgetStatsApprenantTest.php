<?php

namespace Tests\Feature\PkgAbsences\Presence;

use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Modules\PkgAbsences\Models\Presence;
use Modules\PkgAbsences\Services\PresenceService;
use Modules\PkgAbsences\Services\SeanceFormationService;
use Modules\PkgApprenants\Models\Apprenant;
use Modules\PkgApprenants\Models\Groupe;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgFormation\Models\Formateur;
use Modules\PkgFormation\Services\AnneeFormationService;
use Tests\TestCase;

class PresenceWidgetStatsApprenantTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        $this->afterApplicationCreated(function () {
            if (!Schema::hasTable('seance_formations') || !Schema::hasTable('presences')) {
                config(['database.connections.mysql.database' => env('TEST_MIGRATED_DB', 'solicode_2026')]);
                DB::purge('mysql');
            }
        });

        parent::setUp();

        if (!Schema::hasTable('seance_formations') || !Schema::hasTable('presences')) {
            $this->markTestSkipped('Base de test non migrée pour PkgAbsences.');
        }
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function seedAbsencesContext(): array
    {
        $uid = Str::upper(Str::random(6));
        $annee = app(AnneeFormationService::class)->getCurrentAnneeFormation();

        $roleFormateur = Role::firstOrCreate(['name' => Role::FORMATEUR_ROLE, 'guard_name' => 'web'], ['reference' => Role::FORMATEUR_ROLE]);
        $roleApprenant = Role::firstOrCreate(['name' => Role::APPRENANT_ROLE, 'guard_name' => 'web'], ['reference' => Role::APPRENANT_ROLE]);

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
            'nom' => 'Prof',
            'prenom' => 'Test ' . $uid,
            'user_id' => $userFormateur->id,
            'reference' => 'REF-F-' . $uid,
        ]);

        $groupe1 = Groupe::create([
            'code' => 'GRP1-' . $uid,
            'nom' => 'Groupe Un ' . $uid,
            'annee_formation_id' => $annee->id,
            'reference' => 'REF-G1-' . $uid,
        ]);
        $groupe2 = Groupe::create([
            'code' => 'GRP2-' . $uid,
            'nom' => 'Groupe Deux ' . $uid,
            'annee_formation_id' => $annee->id,
            'reference' => 'REF-G2-' . $uid,
        ]);

        $formateur->groupes()->attach([$groupe1->id, $groupe2->id]);

        $apprenants = [];
        foreach ([1, 2, 3, 4] as $i) {
            $u = User::create([
                'name' => "App{$i} {$uid}",
                'email' => "app{$i}." . strtolower($uid) . '@example.test',
                'password' => Hash::make('password'),
                'reference' => "USR-A{$i}-" . $uid,
                'must_change_password' => false,
            ]);
            $u->assignRole($roleApprenant);

            $apprenants[$i] = Apprenant::create([
                'nom' => 'Eleve',
                'prenom' => "P{$i} " . $uid,
                'prenom_arab' => 'اسم',
                'nom_arab' => 'نسب',
                'tele_num' => '060000002' . $i,
                'matricule' => "MAT-A{$i}-" . $uid,
                'sexe' => 'M',
                'actif' => true,
                'user_id' => $u->id,
                'reference' => "REF-A{$i}-" . $uid,
            ]);
        }

        $groupe1->apprenants()->attach([
            $apprenants[1]->id,
            $apprenants[2]->id,
            $apprenants[3]->id,
        ]);
        $groupe2->apprenants()->attach([$apprenants[4]->id]);

        return compact('uid', 'formateur', 'groupe1', 'groupe2', 'apprenants');
    }

    public function test_include_all_statuts_false_preserves_legacy_behavior(): void
    {
        $ctx = $this->seedAbsencesContext();
        Carbon::setTestNow(Carbon::parse('2026-12-07 10:00:00'));

        $seanceService = app(SeanceFormationService::class);
        $presenceService = app(PresenceService::class);

        $seanceOuverte = $seanceService->create([
            'formateur_id' => $ctx['formateur']->id,
            'groupe_id' => $ctx['groupe1']->id,
            'code_seance' => 'S1',
            'date_seance' => '2026-12-07',
        ]);
        $p1 = Presence::where('seance_formation_id', $seanceOuverte->id)->where('apprenant_id', $ctx['apprenants'][1]->id)->firstOrFail();
        $p2 = Presence::where('seance_formation_id', $seanceOuverte->id)->where('apprenant_id', $ctx['apprenants'][2]->id)->firstOrFail();
        $presenceService->validerPresence($p1->id, true, $ctx['formateur']->id);
        $presenceService->confirmerPresenceApprenant($p2->id, $ctx['apprenants'][2]->id);

        // Séance clôturée sans aucun absent : doit être ignorée quand $includeAllStatuts === false
        $seanceClotureeSansAbsent = $seanceService->create([
            'formateur_id' => $ctx['formateur']->id,
            'groupe_id' => $ctx['groupe1']->id,
            'code_seance' => 'S2',
            'date_seance' => '2026-12-07',
        ]);
        foreach (Presence::where('seance_formation_id', $seanceClotureeSansAbsent->id)->get() as $presence) {
            $presenceService->validerPresence($presence->id, true, $ctx['formateur']->id);
        }
        $seanceService->cloturerSeance($seanceClotureeSansAbsent->id);

        $stats = $presenceService->getAbsentsDuJourParGroupeEtSeance($ctx['formateur']->id, '2026-12-07', null, false);

        $this->assertSame(2, $stats['total_seances']);
        $this->assertCount(1, $stats['items']);
        $item = $stats['items'][0];
        $this->assertSame($seanceOuverte->id, $item['seance_formation_id']);
        $this->assertSame(1, $item['presents_count']);
        $this->assertSame(1, $item['a_verifier_count']);
        $this->assertSame(1, $item['non_valides_count']);
        $this->assertSame([], $item['presents']);
        $this->assertSame([], $item['presents_labels']);
        $this->assertSame([], $item['a_verifier']);
        $this->assertSame([], $item['a_verifier_labels']);
    }

    public function test_include_all_statuts_true_collects_all_statuts_and_keeps_closed_sessions_without_absents(): void
    {
        $ctx = $this->seedAbsencesContext();
        Carbon::setTestNow(Carbon::parse('2026-12-07 11:00:00'));

        $seanceService = app(SeanceFormationService::class);
        $presenceService = app(PresenceService::class);

        // Séance d'hier avec A3 absent : doit être ignorée pour le suivi apprenant (pas de split precedent)
        $seanceHier = $seanceService->create([
            'formateur_id' => $ctx['formateur']->id,
            'groupe_id' => $ctx['groupe1']->id,
            'code_seance' => 'S3',
            'date_seance' => '2026-12-06',
        ]);
        $pHier3 = Presence::where('seance_formation_id', $seanceHier->id)->where('apprenant_id', $ctx['apprenants'][3]->id)->firstOrFail();
        $presenceService->validerPresence($pHier3->id, false, $ctx['formateur']->id);
        $seanceService->cloturerSeance($seanceHier->id);

        // S1 ouverte : A1 PRESENT, A2 A_VERIFIER, A3 EN_ATTENTE
        $seanceS1 = $seanceService->create([
            'formateur_id' => $ctx['formateur']->id,
            'groupe_id' => $ctx['groupe1']->id,
            'code_seance' => 'S1',
            'date_seance' => '2026-12-07',
        ]);
        $p1 = Presence::where('seance_formation_id', $seanceS1->id)->where('apprenant_id', $ctx['apprenants'][1]->id)->firstOrFail();
        $p2 = Presence::where('seance_formation_id', $seanceS1->id)->where('apprenant_id', $ctx['apprenants'][2]->id)->firstOrFail();
        $presenceService->validerPresence($p1->id, true, $ctx['formateur']->id);
        $presenceService->confirmerPresenceApprenant($p2->id, $ctx['apprenants'][2]->id);

        // S2 clôturée sans absent : doit être conservée quand $includeAllStatuts === true
        $seanceS2 = $seanceService->create([
            'formateur_id' => $ctx['formateur']->id,
            'groupe_id' => $ctx['groupe1']->id,
            'code_seance' => 'S2',
            'date_seance' => '2026-12-07',
        ]);
        foreach (Presence::where('seance_formation_id', $seanceS2->id)->get() as $presence) {
            $presenceService->validerPresence($presence->id, true, $ctx['formateur']->id);
        }
        $seanceService->cloturerSeance($seanceS2->id);

        // Séance groupe2 à exclure via $groupeIds
        $seanceGroupe2 = $seanceService->create([
            'formateur_id' => $ctx['formateur']->id,
            'groupe_id' => $ctx['groupe2']->id,
            'code_seance' => 'S1',
            'date_seance' => '2026-12-07',
        ]);

        $stats = $presenceService->getAbsentsDuJourParGroupeEtSeance(null, '2026-12-07', [$ctx['groupe1']->id], true);

        $this->assertSame(2, $stats['total_seances']);
        $this->assertCount(2, $stats['items']);

        $seanceIds = array_column($stats['items'], 'seance_formation_id');
        $this->assertContains($seanceS1->id, $seanceIds);
        $this->assertContains($seanceS2->id, $seanceIds);
        $this->assertNotContains($seanceGroupe2->id, $seanceIds);

        $s1Item = collect($stats['items'])->firstWhere('seance_formation_id', $seanceS1->id);
        $nom1 = trim($ctx['apprenants'][1]->nom . ' ' . $ctx['apprenants'][1]->prenom);
        $nom2 = trim($ctx['apprenants'][2]->nom . ' ' . $ctx['apprenants'][2]->prenom);
        $nom3 = trim($ctx['apprenants'][3]->nom . ' ' . $ctx['apprenants'][3]->prenom);

        $this->assertSame([$nom1], $s1Item['presents_labels']);
        $this->assertSame($ctx['apprenants'][1]->id, $s1Item['presents'][0]['apprenant_id']);
        $this->assertSame($p1->id, $s1Item['presents'][0]['presence_id']);

        $this->assertSame([$nom2], $s1Item['a_verifier_labels']);
        $this->assertSame($ctx['apprenants'][2]->id, $s1Item['a_verifier'][0]['apprenant_id']);
        $this->assertSame($p2->id, $s1Item['a_verifier'][0]['presence_id']);

        $this->assertSame([$nom3], $s1Item['non_valides_labels']);
        $this->assertNull($s1Item['precedent_source']);
        $this->assertSame(0, $s1Item['non_valides_deja_absents_count']);

        $s2Item = collect($stats['items'])->firstWhere('seance_formation_id', $seanceS2->id);
        $this->assertTrue($s2Item['est_cloturee']);
        $this->assertSame(3, $s2Item['presents_count']);
        $this->assertCount(3, $s2Item['presents_labels']);
        $this->assertSame(0, $s2Item['absents_count']);
    }
}
