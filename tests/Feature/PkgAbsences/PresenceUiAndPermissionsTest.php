<?php

namespace Tests\Feature\PkgAbsences;

use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Modules\Core\Services\ViewStateService;
use Modules\PkgAbsences\Database\Seeders\PkgAbsencesPermissionsSeeder;
use Modules\PkgAbsences\Models\EmploiTemp;
use Modules\PkgAbsences\Models\Presence;
use Modules\PkgAbsences\Models\SeanceFormation;
use Modules\PkgAbsences\Models\SeancePlanning;
use Modules\PkgAbsences\Services\EmploiTempService;
use Modules\PkgAbsences\Services\PresenceService;
use Modules\PkgAbsences\Services\SeanceFormationService;
use Modules\PkgApprenants\Models\Apprenant;
use Modules\PkgApprenants\Models\Groupe;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgFormation\Models\Formateur;
use Modules\PkgFormation\Services\AnneeFormationService;
use Tests\TestCase;

class PresenceUiAndPermissionsTest extends TestCase
{
    use DatabaseTransactions;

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
    }

    private function creerContexteComplet(): array
    {
        $uid = Str::upper(Str::random(6));
        $annee = app(AnneeFormationService::class)->getCurrentAnneeFormation();

        $roleFormateur = Role::firstOrCreate(['name' => Role::FORMATEUR_ROLE, 'guard_name' => 'web'], ['reference' => Role::FORMATEUR_ROLE]);
        $roleApprenant = Role::firstOrCreate(['name' => Role::APPRENANT_ROLE, 'guard_name' => 'web'], ['reference' => Role::APPRENANT_ROLE]);
        $roleAdmin = Role::firstOrCreate(['name' => Role::ADMIN_ROLE, 'guard_name' => 'web'], ['reference' => Role::ADMIN_ROLE]);
        $roleAdminFormateur = Role::firstOrCreate(['name' => Role::ADMIN_FORMATEUR_ROLE, 'guard_name' => 'web'], ['reference' => Role::ADMIN_FORMATEUR_ROLE]);

        (new PkgAbsencesPermissionsSeeder())->run();

        $userFormateur = User::create([
            'name' => 'Formateur ' . $uid,
            'email' => 'f.ui.' . strtolower($uid) . '@example.test',
            'password' => Hash::make('password'),
            'reference' => 'USR-FUI-' . $uid,
            'must_change_password' => false,
        ]);
        $userFormateur->assignRole($roleFormateur);

        $formateur = Formateur::create([
            'matricule' => 'MAT-FUI-' . $uid,
            'nom' => 'Formateur',
            'prenom' => $uid,
            'user_id' => $userFormateur->id,
            'reference' => 'REF-FUI-' . $uid,
        ]);

        $userAutreFormateur = User::create([
            'name' => 'Autre Formateur ' . $uid,
            'email' => 'f2.ui.' . strtolower($uid) . '@example.test',
            'password' => Hash::make('password'),
            'reference' => 'USR-F2UI-' . $uid,
            'must_change_password' => false,
        ]);
        $userAutreFormateur->assignRole($roleFormateur);

        $autreFormateur = Formateur::create([
            'matricule' => 'MAT-F2UI-' . $uid,
            'nom' => 'Autre',
            'prenom' => $uid,
            'user_id' => $userAutreFormateur->id,
            'reference' => 'REF-F2UI-' . $uid,
        ]);

        $groupe = Groupe::create([
            'code' => 'GRPUI-' . $uid,
            'nom' => 'Groupe UI ' . $uid,
            'annee_formation_id' => $annee->id,
            'reference' => 'REF-GUI-' . $uid,
        ]);
        $formateur->groupes()->attach($groupe->id);

        $userApprenant1 = User::create([
            'name' => 'Apprenant 1 ' . $uid,
            'email' => 'a1.ui.' . strtolower($uid) . '@example.test',
            'password' => Hash::make('password'),
            'reference' => 'USR-A1UI-' . $uid,
            'must_change_password' => false,
        ]);
        $userApprenant1->assignRole($roleApprenant);

        $apprenant1 = Apprenant::create([
            'nom' => 'App1',
            'prenom' => $uid,
            'prenom_arab' => 'أ',
            'nom_arab' => 'ب',
            'tele_num' => '0600000101',
            'matricule' => 'MAT-A1UI-' . $uid,
            'sexe' => 'M',
            'actif' => true,
            'user_id' => $userApprenant1->id,
            'reference' => 'REF-A1UI-' . $uid,
        ]);

        $userApprenant2 = User::create([
            'name' => 'Apprenant 2 ' . $uid,
            'email' => 'a2.ui.' . strtolower($uid) . '@example.test',
            'password' => Hash::make('password'),
            'reference' => 'USR-A2UI-' . $uid,
            'must_change_password' => false,
        ]);
        $userApprenant2->assignRole($roleApprenant);

        $apprenant2 = Apprenant::create([
            'nom' => 'App2',
            'prenom' => $uid,
            'prenom_arab' => 'ج',
            'nom_arab' => 'د',
            'tele_num' => '0600000102',
            'matricule' => 'MAT-A2UI-' . $uid,
            'sexe' => 'F',
            'actif' => true,
            'user_id' => $userApprenant2->id,
            'reference' => 'REF-A2UI-' . $uid,
        ]);

        $groupe->apprenants()->attach([$apprenant1->id, $apprenant2->id]);

        return compact(
            'formateur',
            'userFormateur',
            'autreFormateur',
            'userAutreFormateur',
            'groupe',
            'apprenant1',
            'userApprenant1',
            'apprenant2',
            'userApprenant2',
            'roleAdmin',
            'roleAdminFormateur',
            'roleFormateur',
            'roleApprenant'
        );
    }

    public function test_seeder_permissions_accorde_droits_formateur_et_apprenant_uniquement(): void
    {
        $ctx = $this->creerContexteComplet();

        $this->assertTrue($ctx['roleFormateur']->hasPermissionTo('index-emploiTemp'));
        $this->assertTrue($ctx['roleFormateur']->hasPermissionTo('create-seanceFormation'));
        $this->assertTrue($ctx['roleFormateur']->hasPermissionTo('edit-presence'));
        $this->assertTrue($ctx['roleFormateur']->hasPermissionTo('export-presence'));

        $this->assertTrue($ctx['roleApprenant']->hasPermissionTo('index-presence'));
        $this->assertTrue($ctx['roleApprenant']->hasPermissionTo('show-presence'));
        $this->assertFalse($ctx['roleApprenant']->hasPermissionTo('edit-presence'));
        $this->assertFalse($ctx['roleApprenant']->hasPermissionTo('index-emploiTemp'));

        // Vérification stricte : ni admin ni admin-formateur ne reçoivent de droits via le seeder
        $this->assertFalse($ctx['roleAdmin']->hasPermissionTo('index-presence'));
        $this->assertFalse($ctx['roleAdminFormateur']->hasPermissionTo('index-presence'));
        $this->assertFalse($ctx['roleAdmin']->hasPermissionTo('index-emploiTemp'));
        $this->assertFalse($ctx['roleAdminFormateur']->hasPermissionTo('index-emploiTemp'));
    }

    public function test_filtres_statut_calcule_et_cloisonnement_par_role(): void
    {
        $ctx = $this->creerContexteComplet();
        $presenceService = app(PresenceService::class);
        $seanceFormationService = app(SeanceFormationService::class);
        $viewState = app(ViewStateService::class);

        $seance = $seanceFormationService->create([
            'formateur_id' => $ctx['formateur']->id,
            'groupe_id' => $ctx['groupe']->id,
            'code_seance' => 'S1',
            'date_seance' => '2026-12-03',
        ]);

        $p1 = Presence::where('seance_formation_id', $seance->id)
            ->where('apprenant_id', $ctx['apprenant1']->id)
            ->firstOrFail();
        $p2 = Presence::where('seance_formation_id', $seance->id)
            ->where('apprenant_id', $ctx['apprenant2']->id)
            ->firstOrFail();

        $presenceService->confirmerPresenceApprenant($p1->id, $ctx['apprenant1']->id); // A_VERIFIER
        $presenceService->validerPresence($p2->id, false, $ctx['formateur']->id);     // ABSENT

        // Filtre statut_calcule = A_VERIFIER en tant que formateur propriétaire
        $this->actingAs($ctx['userFormateur']);
        $viewState->set('filter.presence.seance_formation_id', $seance->id);
        $viewState->set('filter.presence.statut_calcule', PresenceService::STATUT_A_VERIFIER);

        $resultAVerifier = $presenceService->allQuery()->pluck('presences.id')->all();
        $this->assertSame([$p1->id], $resultAVerifier);

        // Un autre formateur ne doit rien voir
        $this->actingAs($ctx['userAutreFormateur']);
        $viewState->set('filter.presence.statut_calcule', null);
        $this->assertCount(0, $presenceService->allQuery()->get());

        // Apprenant 1 ne voit que sa propre présence
        $this->actingAs($ctx['userApprenant1']);
        $this->assertSame([$p1->id], $presenceService->allQuery()->pluck('presences.id')->all());
    }

    public function test_rendu_vues_custom_et_controle_acces_routes(): void
    {
        $ctx = $this->creerContexteComplet();

        app(SeanceFormationService::class)->create([
            'formateur_id' => $ctx['formateur']->id,
            'groupe_id' => $ctx['groupe']->id,
            'code_seance' => 'S2',
            'date_seance' => '2026-12-03',
        ]);

        // Formateur accède aux vues custom TableUI
        $this->actingAs($ctx['userFormateur'])
            ->get(route('presences.index'))
            ->assertOk()
            ->assertSee('Date séance')
            ->assertSee('S2');

        $this->actingAs($ctx['userFormateur'])
            ->get(route('seanceFormations.index'))
            ->assertOk()
            ->assertSee('Répartition présences');

        // Apprenant accède à presences.index en lecture, mais est refusé sur emploiTemps.index
        $this->actingAs($ctx['userApprenant1'])
            ->get(route('presences.index'))
            ->assertOk();

        $this->actingAs($ctx['userApprenant1'])
            ->get(route('emploiTemps.index'))
            ->assertStatus(403);
    }

    public function test_creation_emploi_temp_propose_uniquement_formateur_connecte_et_verrouille_cote_serveur(): void
    {
        $ctx = $this->creerContexteComplet();

        $resCreate = $this->actingAs($ctx['userFormateur'])
            ->get(route('emploiTemps.create'))
            ->assertOk();

        $resCreate->assertSee((string) $ctx['formateur'])
            ->assertDontSee((string) $ctx['autreFormateur'])
            ->assertSee('<input type="hidden" name="formateur_id" value="' . $ctx['formateur']->id . '">', false)
            ->assertSee('disabled', false);

        $this->assertDoesNotMatchRegularExpression('/id="est_actif"[^>]*required|required[^>]*id="est_actif"/', $resCreate->getContent());

        // Tentative de soumission avec l'ID d'un autre formateur -> forcé au formateur connecté (et est_actif = 0 accepté)
        $resStore = $this->actingAs($ctx['userFormateur'])
            ->postJson(route('emploiTemps.store'), [
                'titre' => 'Emploi Test Formateur',
                'date_debut' => '2026-12-03',
                'date_fin' => '2027-07-31',
                'formateur_id' => $ctx['autreFormateur']->id,
                'est_actif' => 0,
            ], ['X-Requested-With' => 'XMLHttpRequest']);

        $resStore->assertOk()->assertJsonPath('success', true);
        $createdId = $resStore->json('data.entity_id');
        $created = EmploiTemp::findOrFail($createdId);
        $this->assertSame($ctx['formateur']->id, $created->formateur_id);
        $this->assertFalse($created->est_actif);
    }

    public function test_creation_seance_planning_groupes_formateur_et_est_confirmee_optionnel(): void
    {
        $ctx = $this->creerContexteComplet();
        $annee = app(AnneeFormationService::class)->getCurrentAnneeFormation();
        $uid = Str::upper(Str::random(5));

        $autreGroupe = Groupe::create([
            'code' => 'AUTRE-' . $uid,
            'nom' => 'Autre Groupe ' . $uid,
            'annee_formation_id' => $annee->id,
            'reference' => 'REF-AG-' . $uid,
        ]);

        // 1. Formateur avec 1 seul groupe -> seul son groupe est proposé, sélectionné par défaut, sans * sur est_confirmee
        $resCreate = $this->actingAs($ctx['userFormateur'])
            ->get(route('seancePlannings.create'))
            ->assertOk();

        $resCreate->assertSee((string) $ctx['groupe'])
            ->assertDontSee((string) $autreGroupe);

        $this->assertMatchesRegularExpression(
            '/<option value="' . $ctx['groupe']->id . '"[^>]*selected/s',
            $resCreate->getContent()
        );
        $this->assertDoesNotMatchRegularExpression(
            '/<label for="est_confirmee">(?:(?!<\/label>).)*<span class="text-danger">\*<\/span>(?:(?!<\/label>).)*<\/label>/s',
            $resCreate->getContent()
        );

        // 2. Soumission sans est_confirmee (optionnel) -> succès avec est_confirmee = false
        $emploiTemp = app(EmploiTempService::class)->create([
            'titre' => 'Emploi Test Planning',
            'date_debut' => '2026-12-03',
            'formateur_id' => $ctx['formateur']->id,
            'est_actif' => true,
        ]);

        $resStore = $this->actingAs($ctx['userFormateur'])
            ->postJson(route('seancePlannings.store'), [
                'emploi_temps_id' => $emploiTemp->id,
                'groupe_id' => $ctx['groupe']->id,
                'jour_semaine' => 4,
                'code_seance' => 'S1',
            ], ['X-Requested-With' => 'XMLHttpRequest']);

        $resStore->assertOk()->assertJsonPath('success', true);
        $planning = SeancePlanning::findOrFail($resStore->json('data.entity_id'));
        $this->assertFalse($planning->est_confirmee);

        // 3. Formateur avec 2 groupes -> les 2 groupes sont visibles sans auto-sélection, et un groupe non rattaché reste refusé
        $deuxiemeGroupe = Groupe::create([
            'code' => 'GRP2-' . $uid,
            'nom' => 'Groupe Deux ' . $uid,
            'annee_formation_id' => $annee->id,
            'reference' => 'REF-G2-' . $uid,
        ]);
        $ctx['formateur']->groupes()->attach($deuxiemeGroupe->id);

        $resDeuxGroupes = $this->actingAs($ctx['userFormateur'])
            ->get(route('seancePlannings.create'))
            ->assertOk();
        $resDeuxGroupes->assertSee((string) $ctx['groupe'])
            ->assertSee((string) $deuxiemeGroupe)
            ->assertDontSee((string) $autreGroupe);

        $this->actingAs($ctx['userFormateur'])
            ->postJson(route('seancePlannings.store'), [
                'emploi_temps_id' => $emploiTemp->id,
                'groupe_id' => $autreGroupe->id,
                'jour_semaine' => 5,
                'code_seance' => 'S2',
            ], ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertStatus(400);
    }

    public function test_modale_confirm_se_reaffiche_sur_seance_plannings_et_presences_sans_creer_en_bdd(): void
    {
        $ctx = $this->creerContexteComplet();
        Carbon::setTestNow(Carbon::parse('2026-12-03 10:00:00'));

        try {
            $nbEmploisAvant = EmploiTemp::where('formateur_id', $ctx['formateur']->id)->count();
            $nbPlanningsAvant = SeancePlanning::count();
            $nbFormationsAvant = SeanceFormation::count();
            $nbPresencesAvant = Presence::count();

            $this->actingAs($ctx['userFormateur'])
                ->get(route('presences.index'))
                ->assertOk()
                ->assertSee('seancePlanningConfirmModal')
                ->assertSee('const isForceShowPage = true', false);

            $this->actingAs($ctx['userFormateur'])
                ->get(route('seancePlannings.index'))
                ->assertOk()
                ->assertSee('seancePlanningConfirmModal')
                ->assertSee('const isForceShowPage = true', false);

            $this->actingAs($ctx['userFormateur'])
                ->get(route('seanceFormations.index'))
                ->assertOk()
                ->assertSee('seancePlanningConfirmModal')
                ->assertSee('const isForceShowPage = true', false);

            $this->actingAs($ctx['userFormateur'])
                ->get(route('emploiTemps.index'))
                ->assertOk()
                ->assertSee('seancePlanningConfirmModal')
                ->assertSee('const isForceShowPage = false', false);

            // Aucun enregistrement créé en base tant que le formateur n'a pas confirmé
            $this->assertSame($nbEmploisAvant, EmploiTemp::where('formateur_id', $ctx['formateur']->id)->count());
            $this->assertSame($nbPlanningsAvant, SeancePlanning::count());
            $this->assertSame($nbFormationsAvant, SeanceFormation::count());
            $this->assertSame($nbPresencesAvant, Presence::count());
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_presence_service_et_traits_respectent_limite_300_lignes(): void
    {
        $files = [
            base_path('modules/PkgAbsences/Services/PresenceService.php'),
            base_path('modules/PkgAbsences/Services/EmploiTempService.php'),
            base_path('modules/PkgAbsences/Services/SeancePlanningService.php'),
            base_path('modules/PkgAbsences/Services/SeanceFormationService.php'),
            base_path('modules/PkgAbsences/Services/Traits/EmploiTemp/EmploiTempActionsTrait.php'),
            base_path('modules/PkgAbsences/Services/Traits/SeancePlanning/SeancePlanningConfirmTrait.php'),
            base_path('modules/PkgAbsences/Services/Traits/Presence/PresenceStateTrait.php'),
            base_path('modules/PkgAbsences/Services/Traits/Presence/PresenceActionsTrait.php'),
            base_path('modules/PkgAbsences/Services/Traits/Presence/PresenceFilterTrait.php'),
        ];

        foreach ($files as $file) {
            $lineCount = count(file($file));
            $this->assertLessThan(300, $lineCount, "Le fichier {$file} dépasse 300 lignes ({$lineCount}).");
        }
    }
}
