<?php

namespace Tests\Feature\PkgAbsences;

use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Modules\Core\App\Exceptions\BlException;
use Modules\PkgAbsences\Models\EmploiTemp;
use Modules\PkgAbsences\Models\Presence;
use Modules\PkgAbsences\Models\SeanceFormation;
use Modules\PkgAbsences\Models\SeancePlanning;
use Modules\PkgAbsences\Services\EmploiTempService;
use Modules\PkgAbsences\Services\PresenceService;
use Modules\PkgAbsences\Services\SeanceFormationService;
use Modules\PkgAbsences\Services\SeancePlanningService;
use Modules\PkgApprenants\Models\Apprenant;
use Modules\PkgApprenants\Models\Groupe;
use Modules\PkgFormation\Models\AnneeFormation;
use Modules\PkgFormation\Models\Formateur;
use Modules\PkgFormation\Services\AnneeFormationService;
use Tests\TestCase;

class PlanningAutomationTest extends TestCase
{
    use DatabaseTransactions;

    protected EmploiTempService $emploiTempService;
    protected SeancePlanningService $seancePlanningService;
    protected SeanceFormationService $seanceFormationService;
    protected PresenceService $presenceService;

    protected function setUp(): void
    {
        $this->afterApplicationCreated(function () {
            if (!Schema::hasTable('emploi_temps')) {
                config(['database.connections.mysql.database' => env('TEST_MIGRATED_DB', 'solicode_2026')]);
                DB::purge('mysql');
            }
        });

        parent::setUp();

        if (!Schema::hasTable('emploi_temps')) {
            $this->markTestSkipped('Les tables PkgAbsences ne sont pas migrées sur la base de test.');
        }

        $this->emploiTempService = app(EmploiTempService::class);
        $this->seancePlanningService = app(SeancePlanningService::class);
        $this->seanceFormationService = app(SeanceFormationService::class);
        $this->presenceService = app(PresenceService::class);
    }

    private function creerContexteTest(): array
    {
        $uid = Str::upper(Str::random(6));
        $annee = app(AnneeFormationService::class)->getCurrentAnneeFormation();

        $formateur = Formateur::create([
            'matricule' => 'MAT-F-' . $uid,
            'nom' => 'Formateur',
            'prenom' => 'Test ' . $uid,
            'reference' => 'REF-F-' . $uid,
        ]);

        $groupe = Groupe::create([
            'code' => 'GRP-' . $uid,
            'nom' => 'Groupe Test ' . $uid,
            'annee_formation_id' => $annee->id,
            'reference' => 'REF-G-' . $uid,
        ]);

        $formateur->groupes()->attach($groupe->id);

        $apprenantActif1 = Apprenant::create([
            'nom' => 'Apprenant',
            'prenom' => 'Actif 1 ' . $uid,
            'prenom_arab' => 'متدرب 1',
            'nom_arab' => 'اختبار',
            'tele_num' => '0600000001',
            'matricule' => 'MAT-A1-' . $uid,
            'sexe' => 'M',
            'actif' => true,
            'reference' => 'REF-A1-' . $uid,
        ]);

        $apprenantActif2 = Apprenant::create([
            'nom' => 'Apprenant',
            'prenom' => 'Actif 2 ' . $uid,
            'prenom_arab' => 'متدرب 2',
            'nom_arab' => 'اختبار',
            'tele_num' => '0600000002',
            'matricule' => 'MAT-A2-' . $uid,
            'sexe' => 'F',
            'actif' => true,
            'reference' => 'REF-A2-' . $uid,
        ]);

        $apprenantInactif = Apprenant::create([
            'nom' => 'Apprenant',
            'prenom' => 'Inactif ' . $uid,
            'prenom_arab' => 'متدرب 3',
            'nom_arab' => 'اختبار',
            'tele_num' => '0600000003',
            'matricule' => 'MAT-A3-' . $uid,
            'sexe' => 'M',
            'actif' => false,
            'reference' => 'REF-A3-' . $uid,
        ]);

        $groupe->apprenants()->attach([$apprenantActif1->id, $apprenantActif2->id, $apprenantInactif->id]);

        return compact('formateur', 'groupe', 'annee', 'apprenantActif1', 'apprenantActif2', 'apprenantInactif');
    }

    public function test_creation_emploi_temps_ne_genere_pas_tous_les_creneaux_et_cloture_ancien_actif(): void
    {
        $ctx = $this->creerContexteTest();

        $premierEmploi = $this->emploiTempService->create([
            'titre' => 'Emploi Initial',
            'date_debut' => '2026-12-03',
            'formateur_id' => $ctx['formateur']->id,
            'annee_formation_id' => $ctx['annee']->id,
            'est_actif' => true,
        ]);

        $this->assertInstanceOf(EmploiTemp::class, $premierEmploi);
        $this->assertSame('2027-07-31', $premierEmploi->date_fin->toDateString());
        $this->assertCount(0, SeancePlanning::where('emploi_temps_id', $premierEmploi->id)->get());

        $deuxiemeEmploi = $this->emploiTempService->create([
            'titre' => 'Nouvel Emploi Actif',
            'date_debut' => '2026-12-10',
            'formateur_id' => $ctx['formateur']->id,
            'annee_formation_id' => $ctx['annee']->id,
            'est_actif' => true,
        ]);

        $this->assertSame('2027-07-31', $deuxiemeEmploi->date_fin->toDateString());
        $this->assertTrue($deuxiemeEmploi->est_actif);

        $premierEmploi->refresh();
        $this->assertFalse($premierEmploi->est_actif);
        $this->assertSame('2026-12-09', $premierEmploi->date_fin->toDateString());
    }

    public function test_ensure_emploi_temps_cree_periode_jusqu_au_31_juillet_sans_creneaux(): void
    {
        $ctx = $this->creerContexteTest();
        $mercredi = Carbon::parse('2026-12-02 10:00:00');

        $emploiTemp = $this->emploiTempService->ensureEmploiTempPourFormateurEtDate($ctx['formateur']->id, $mercredi);

        $this->assertSame('2026-12-02', $emploiTemp->date_debut->toDateString());
        $this->assertSame('2027-07-31', $emploiTemp->date_fin->toDateString());
        $this->assertSame(0, SeancePlanning::where('emploi_temps_id', $emploiTemp->id)->count());

        // Second appel idempotent : retourne le même emploi du temps
        $memeEmploiTemp = $this->emploiTempService->ensureEmploiTempPourFormateurEtDate($ctx['formateur']->id, $mercredi);
        $this->assertSame($emploiTemp->id, $memeEmploiTemp->id);
    }

    public function test_clonage_emploi_temps_est_inactif_et_cloture_ancien_apres_activation(): void
    {
        $ctx = $this->creerContexteTest();

        $source = $this->emploiTempService->create([
            'titre' => 'Emploi Source',
            'date_debut' => '2026-12-01',
            'formateur_id' => $ctx['formateur']->id,
            'annee_formation_id' => $ctx['annee']->id,
            'est_actif' => true,
        ]);

        $this->seancePlanningService->findOrCreatePlanning($source->id, $ctx['groupe']->id, 1, 'S1', false);
        $this->seancePlanningService->findOrCreatePlanning($source->id, $ctx['groupe']->id, 2, 'S2', false);

        // Clonage -> inactif par défaut, l'ancien emploi actif reste inchangé
        $clone = $this->emploiTempService->clonerEmploiTemp($source->id, Carbon::parse('2026-12-15'));

        $this->assertFalse($clone->est_actif);
        $this->assertSame('2026-12-15', $clone->date_debut->toDateString());
        $this->assertSame('2027-07-31', $clone->date_fin->toDateString());
        $this->assertCount(2, $clone->seancePlannings);
        $this->assertTrue($clone->seancePlannings->every(fn ($sp) => $sp->est_confirmee === true));

        $source->refresh();
        $this->assertTrue($source->est_actif);
        $this->assertSame('2027-07-31', $source->date_fin->toDateString());

        // Activation du clone -> clôture l'ancien emploi actif à la veille du début du clone
        $this->emploiTempService->update($clone, ['est_actif' => true]);

        $clone->refresh();
        $source->refresh();
        $this->assertTrue($clone->est_actif);
        $this->assertFalse($source->est_actif);
        $this->assertSame('2026-12-14', $source->date_fin->toDateString());
    }

    public function test_proposition_creation_et_confirmation_seance_planning_courante(): void
    {
        $ctx = $this->creerContexteTest();
        $mercrediMatin = Carbon::parse('2026-12-02 09:30:00'); // Mercredi = J3, S1

        // 1. Aucun emploi du temps ni planning -> propose création sans rien insérer en BDD
        $etatAvant = $this->seancePlanningService->getEtatConfirmationCourante($ctx['formateur']->id, $mercrediMatin);
        $this->assertSame('create', $etatAvant['mode']);
        $this->assertFalse($etatAvant['has_emploi_temp']);
        $this->assertSame(0, EmploiTemp::where('formateur_id', $ctx['formateur']->id)->count());

        // 2. Création et confirmation à la volée du seul créneau courant
        $result = $this->seancePlanningService->creerEtConfirmerSeanceCourante(
            $ctx['formateur']->id,
            $ctx['groupe']->id,
            $mercrediMatin
        );

        $emploiTemp = $result['emploi_temp'];
        $planning = $result['seance_planning'];
        $seanceFormation = $result['seance_formation'];

        $this->assertSame('2027-07-31', $emploiTemp->date_fin->toDateString());
        $this->assertSame(1, SeancePlanning::where('emploi_temps_id', $emploiTemp->id)->count());
        $this->assertSame(3, $planning->jour_semaine);
        $this->assertSame('S1', $planning->code_seance);
        $this->assertTrue($planning->est_confirmee);
        $this->assertInstanceOf(SeanceFormation::class, $seanceFormation);

        // Plus rien à confirmer ni à créer pour ce même créneau après lancement
        $etatApres = $this->seancePlanningService->getEtatConfirmationCourante($ctx['formateur']->id, $mercrediMatin);
        $this->assertNull($etatApres['mode']);
        $this->assertTrue($etatApres['already_launched']);

        // 2 apprenants actifs générés en attente (l'inactif est exclu)
        $presences = Presence::where('seance_formation_id', $seanceFormation->id)->get();
        $this->assertCount(2, $presences);
        $this->assertTrue($presences->every(fn ($p) => $p->est_present === null && $p->confirme_apprenant_at === null));

        // 3. Si une séance planning existe pour S2 (créneau suivant) + une autre pour J4 S2 -> seul J3 S2 est retourné
        $planningJ3S2 = $this->seancePlanningService->findOrCreatePlanning($emploiTemp->id, $ctx['groupe']->id, 3, 'S2', false);
        $this->seancePlanningService->findOrCreatePlanning($emploiTemp->id, $ctx['groupe']->id, 4, 'S2', false);

        $mercrediS2 = Carbon::parse('2026-12-02 12:00:00');
        $etatS2 = $this->seancePlanningService->getEtatConfirmationCourante($ctx['formateur']->id, $mercrediS2);
        $this->assertSame('confirm', $etatS2['mode']);
        $this->assertCount(1, $etatS2['plannings']);
        $this->assertSame($planningJ3S2->id, $etatS2['plannings']->first()->id);
    }

    public function test_creation_manuelle_seance_formation_cree_seance_planning_automatiquement_et_bloque_doublon(): void
    {
        $ctx = $this->creerContexteTest();
        $samedi = '2026-12-05'; // Samedi = J6 (hors jours ouvrés standard)

        $seanceFormation = $this->seanceFormationService->create([
            'formateur_id' => $ctx['formateur']->id,
            'groupe_id' => $ctx['groupe']->id,
            'code_seance' => 'S2',
            'date_seance' => $samedi,
            'remarque' => 'Séance de rattrapage',
        ]);

        $this->assertNotNull($seanceFormation->seance_planning_id);
        $planning = $seanceFormation->seancePlanning;
        $this->assertSame(6, $planning->jour_semaine);
        $this->assertSame('S2', $planning->code_seance);
        $this->assertTrue($planning->est_confirmee);
        $this->assertSame(2, Presence::where('seance_formation_id', $seanceFormation->id)->count());

        // Tentative de doublon sur le même créneau et la même date => BlException
        $this->expectException(BlException::class);
        $this->seanceFormationService->create([
            'seance_planning_id' => $planning->id,
            'date_seance' => $samedi,
        ]);
    }

    public function test_cloturer_seance_passe_les_non_confirmes_a_absent(): void
    {
        $ctx = $this->creerContexteTest();

        $seanceFormation = $this->seanceFormationService->create([
            'formateur_id' => $ctx['formateur']->id,
            'groupe_id' => $ctx['groupe']->id,
            'code_seance' => 'S3',
            'date_seance' => '2026-12-02',
        ]);

        $presenceConfirmee = Presence::where('seance_formation_id', $seanceFormation->id)
            ->where('apprenant_id', $ctx['apprenantActif1']->id)
            ->firstOrFail();
        $presenceConfirmee->update(['confirme_apprenant_at' => now()]);

        $seanceCloturee = $this->seanceFormationService->cloturerSeance($seanceFormation->id);
        $this->assertTrue($seanceCloturee->est_cloturee);

        // Apprenant 1 a confirmé => automatiquement validé présent (est_present === true) à la clôture
        $this->assertTrue((bool) $presenceConfirmee->fresh()->est_present);

        // Apprenant 2 n'a pas confirmé => marqué absent (est_present === false)
        $presenceNonConfirmee = Presence::where('seance_formation_id', $seanceFormation->id)
            ->where('apprenant_id', $ctx['apprenantActif2']->id)
            ->firstOrFail();
        $this->assertFalse($presenceNonConfirmee->est_present);
    }

    public function test_suppression_emploi_ou_planning_avec_seance_formation_bloquee_par_bll_et_fk(): void
    {
        $ctx = $this->creerContexteTest();

        $seanceFormation = $this->seanceFormationService->create([
            'formateur_id' => $ctx['formateur']->id,
            'groupe_id' => $ctx['groupe']->id,
            'code_seance' => 'S1',
            'date_seance' => '2026-12-03',
        ]);

        $planning = $seanceFormation->seancePlanning;
        $emploiTemp = $planning->emploiTemps;

        // 1. BLL bloque la suppression de la SeancePlanning tant que SeanceFormation existe
        try {
            $this->seancePlanningService->destroy($planning->id);
            $this->fail('Une BlException était attendue lors de la suppression de SeancePlanning.');
        } catch (BlException $e) {
            $this->assertStringContainsString('séance(s) de formation', $e->getMessage());
        }

        // 2. BLL bloque la suppression de l'EmploiTemp tant que SeanceFormation existe
        try {
            $this->emploiTempService->destroy($emploiTemp->id);
            $this->fail('Une BlException était attendue lors de la suppression de EmploiTemp.');
        } catch (BlException $e) {
            $this->assertStringContainsString('séance(s) de formation', $e->getMessage());
        }

        // 3. Contrainte SQL onDelete('restrict') bloque la suppression directe en base
        try {
            DB::table('seance_plannings')->where('id', $planning->id)->delete();
            $this->fail('Une QueryException FK restrict était attendue.');
        } catch (QueryException $e) {
            $this->assertNotEmpty($e->getMessage());
        }

        // 4. Après suppression des séances de formation, la suppression de l'emploi du temps réussit
        $this->seanceFormationService->destroy($seanceFormation->id);
        $this->emploiTempService->destroy($emploiTemp->id);
        $this->assertNull(EmploiTemp::find($emploiTemp->id));
    }
}
