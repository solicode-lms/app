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
use Modules\PkgAbsences\Services\SeancePlanningService;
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
        $this->assertTrue($ctx['roleFormateur']->hasPermissionTo('index-presence'));
        $this->assertTrue($ctx['roleFormateur']->hasPermissionTo('show-presence'));
        $this->assertTrue($ctx['roleFormateur']->hasPermissionTo('export-presence'));
        $this->assertFalse($ctx['roleFormateur']->hasPermissionTo('create-presence'));
        $this->assertFalse($ctx['roleFormateur']->hasPermissionTo('edit-presence'));
        $this->assertFalse($ctx['roleFormateur']->hasPermissionTo('destroy-presence'));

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

        $expectedPresenceInterval = (string) app(PresenceService::class)->getTableRefreshInterval();
        $expectedSeanceInterval = (string) app(SeanceFormationService::class)->getTableRefreshInterval();

        // Formateur accède aux vues custom TableUI (3 colonnes + icônes d'appel + polling paramétré)
        $this->actingAs($ctx['userFormateur'])
            ->get(route('presences.index'))
            ->assertOk()
            ->assertSee('Apprenant')
            ->assertSee('Séance')
            ->assertSee('S2')
            ->assertSee('fa-user-check')
            ->assertSee('fa-user-times')
            ->assertDontSee('window.location.reload')
            ->assertSee($expectedPresenceInterval);

        $this->actingAs($ctx['userFormateur'])
            ->get(route('seanceFormations.index'))
            ->assertOk()
            ->assertSee('Répartition présences')
            ->assertSee('Présents :')
            ->assertSee('À vérifier :')
            ->assertSee('En attente :')
            ->assertSee('Absents :')
            ->assertSee('fa-clipboard-check')
            ->assertSee('Appel')
            ->assertSee('name="date_seance"', false)
            ->assertSee('name="date_debut"', false)
            ->assertSee('name="date_fin"', false)
            ->assertSee('filter-daterange-group')
            ->assertSee('js-daterange-preset')
            ->assertSee("afterCreateAction = 'show'", false)
            ->assertDontSee('window.location.reload')
            ->assertSee($expectedSeanceInterval);

        // Table partielle SeanceFormations (sans navbar) : palette sobre sans badges colorés saturés
        $this->actingAs($ctx['userFormateur'])
            ->get(route('seanceFormations.index'), ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()
            ->assertDontSee('badge-success', false)
            ->assertDontSee('badge-info', false)
            ->assertDontSee('badge-warning', false)
            ->assertDontSee('badge-danger', false);

        // Formulaire de création SeanceFormation : DataCalcul sur seance_planning_id sans saisie manuelle groupe_id / code_seance
        $this->actingAs($ctx['userFormateur'])
            ->get(route('seanceFormations.create'))
            ->assertOk()
            ->assertSee('seance_planning_id')
            ->assertSee('data-calcul="true"', false)
            ->assertSee('name="groupe_label"', false)
            ->assertSee('name="creneau_label"', false)
            ->assertSee('name="code_seance_calcule"', false)
            ->assertDontSee('name="groupe_id"', false)
            ->assertDontSee('name="code_seance"', false);

        $emploiTemp = app(EmploiTempService::class)->ensureEmploiTempPourFormateurEtDate(
            $ctx['formateur']->id,
            Carbon::parse('2026-12-03')
        );
        $planningS3 = app(SeancePlanningService::class)->findOrCreatePlanning(
            $emploiTemp->id,
            $ctx['groupe']->id,
            4,
            'S3',
            true
        );

        // Endpoint DataCalcul : calcule groupe_label, creneau_label et code_seance_calcule
        $resDataCalcul = $this->actingAs($ctx['userFormateur'])
            ->postJson(route('seanceFormations.dataCalcul'), [
                'seance_planning_id' => $planningS3->id,
            ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('entity.code_seance_calcule', 'S3');

        $this->assertStringContainsString($ctx['groupe']->nom, (string) $resDataCalcul->json('entity.groupe_label'));
        $this->assertStringContainsString('Séance 3', (string) $resDataCalcul->json('entity.creneau_label'));
        $this->assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2}$/', (string) $resDataCalcul->json('entity.date_seance'));

        // Endpoint DataCalcul avec sélection vide : réinitialise les champs calculés
        $this->actingAs($ctx['userFormateur'])
            ->postJson(route('seanceFormations.dataCalcul'), [
                'seance_planning_id' => '',
            ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('entity.groupe_label', '')
            ->assertJsonPath('entity.creneau_label', '')
            ->assertJsonPath('entity.code_seance_calcule', '');

        // Soumission sans seance_planning_id refusée par SeanceFormationRequest
        $this->actingAs($ctx['userFormateur'])
            ->post(route('seanceFormations.store'), [
                'groupe_id' => $ctx['groupe']->id,
                'code_seance' => 'S3',
                'date_seance' => '2026-12-03',
            ])
            ->assertSessionHasErrors('seance_planning_id');

        // Création non-AJAX d'une SeanceFormation avec seance_planning_id redirige vers Appel (show)
        $responseStore = $this->actingAs($ctx['userFormateur'])
            ->post(route('seanceFormations.store'), [
                'seance_planning_id' => $planningS3->id,
                'date_seance' => '2026-12-03',
            ]);
        $createdSeance = SeanceFormation::latest('id')->firstOrFail();
        $responseStore->assertRedirect(route('seanceFormations.show', ['seanceFormation' => $createdSeance->id]));

        // Formateur voit la vue condensée à 3 colonnes sur emploiTemps.index sans badges vifs
        $this->actingAs($ctx['userFormateur'])
            ->get(route('emploiTemps.index'))
            ->assertOk()
            ->assertSee('Emploi du temps')
            ->assertSee('Statut &amp; Automatisation', false)
            ->assertSee('Créneaux')
            ->assertSee('fa-clone')
            ->assertSee("afterCreateAction = 'show'", false);

        $this->actingAs($ctx['userFormateur'])
            ->get(route('emploiTemps.index'), ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()
            ->assertDontSee('badge-success', false)
            ->assertDontSee('badge-secondary', false)
            ->assertDontSee('btn-danger', false);

        // Formateur n'a plus accès au formulaire de création / édition directe de Presence
        $this->actingAs($ctx['userFormateur'])
            ->get(route('presences.create'))
            ->assertStatus(403);

        // Apprenant accède à presences.index en lecture, mais est refusé sur emploiTemps.index
        $this->actingAs($ctx['userApprenant1'])
            ->get(route('presences.index'))
            ->assertOk();

        $this->actingAs($ctx['userApprenant1'])
            ->get(route('emploiTemps.index'))
            ->assertStatus(403);
    }

    public function test_filtres_seance_formation_et_presence_plage_dates_formateur_apprenant_et_tri(): void
    {
        $ctx = $this->creerContexteComplet();
        $presenceService = app(PresenceService::class);
        $seanceFormationService = app(SeanceFormationService::class);
        $emploiTempService = app(EmploiTempService::class);
        $viewState = app(ViewStateService::class);

        // 1. Paramétrage polling Service : intervalle configuré (> 0) dans PkgAbsences et null par défaut sur les autres modules
        $this->assertGreaterThan(0, $seanceFormationService->getTableRefreshInterval());
        $this->assertGreaterThan(0, $presenceService->getTableRefreshInterval());
        $this->assertGreaterThan(0, $emploiTempService->getTableRefreshInterval());
        $this->assertNull(app(\Modules\PkgApprenants\Services\GroupeService::class)->getTableRefreshInterval());

        // 2. Filtres SeanceFormation : date exacte, plage DateRange (date_debut/date_fin), créneau, état, origine, et Groupe caché si 1 groupe
        $this->actingAs($ctx['userFormateur']);
        $sfFiltersRaw = collect($seanceFormationService->getFieldsFilterable());
        $sfFieldsSingle = $sfFiltersRaw->pluck('field')->all();
        $this->assertContains('date_seance', $sfFieldsSingle);
        $this->assertContains('date_debut', $sfFieldsSingle);
        $this->assertSame('DateRange', $sfFiltersRaw->firstWhere('field', 'date_debut')['type'] ?? null);
        $this->assertSame('date_fin', $sfFiltersRaw->firstWhere('field', 'date_debut')['options']['end_field'] ?? null);
        $this->assertContains('seancePlanning.code_seance', $sfFieldsSingle);
        $this->assertContains('etat_seance', $sfFieldsSingle);
        $this->assertContains('mode_creation', $sfFieldsSingle);
        $this->assertNotContains('seancePlanning.groupe_id', $sfFieldsSingle);

        $groupe2 = Groupe::create([
            'nom' => 'DEV-GR2-' . Str::random(4),
            'code' => 'G2-' . Str::random(3),
            'reference' => 'GRP-' . Str::uuid(),
            'annee_formation_id' => $ctx['groupe']->annee_formation_id,
        ]);
        $ctx['formateur']->groupes()->attach($groupe2->id);
        $ctx['userFormateur']->refresh();

        $sfFieldsMulti = collect($seanceFormationService->getFieldsFilterable())->pluck('field')->all();
        $this->assertContains('seancePlanning.groupe_id', $sfFieldsMulti);

        // Filtre par etat_seance (ouverte vs cloturee)
        $sfOuverte = $seanceFormationService->create([
            'formateur_id' => $ctx['formateur']->id,
            'groupe_id' => $ctx['groupe']->id,
            'code_seance' => 'S1',
            'date_seance' => '2026-12-01',
        ]);
        $sfCloturee = $seanceFormationService->create([
            'formateur_id' => $ctx['formateur']->id,
            'groupe_id' => $ctx['groupe']->id,
            'code_seance' => 'S2',
            'date_seance' => '2026-12-03',
        ]);
        $seanceFormationService->cloturerSeance($sfCloturee->id);

        $viewState->set('filter.seanceFormation.etat_seance', 'ouverte');
        $this->assertSame([$sfOuverte->id], $seanceFormationService->allQuery()->pluck('seance_formations.id')->all());
        $viewState->set('filter.seanceFormation.etat_seance', 'cloturee');
        $this->assertSame([$sfCloturee->id], $seanceFormationService->allQuery()->pluck('seance_formations.id')->all());
        $viewState->set('filter.seanceFormation.etat_seance', null);

        $viewState->set('filter.seanceFormation.date_seance', '2026-12-01');
        $this->assertSame([$sfOuverte->id], $seanceFormationService->allQuery()->pluck('seance_formations.id')->all());
        $viewState->set('filter.seanceFormation.date_seance', null);
        $viewState->set('filter.seanceFormation.date_debut', '2026-12-02');
        $this->assertSame([$sfCloturee->id], $seanceFormationService->allQuery()->pluck('seance_formations.id')->all());
        $viewState->set('filter.seanceFormation.date_debut', null);
        $viewState->set('filter.seanceFormation.date_fin', '2026-12-02');
        $this->assertSame([$sfOuverte->id], $seanceFormationService->allQuery()->pluck('seance_formations.id')->all());
        $viewState->set('filter.seanceFormation.date_fin', null);

        // 3. Filtres Presence Apprenant : pas de Groupe, Formateur caché si 1 formateur, visible si >= 2 formateurs
        $this->actingAs($ctx['userApprenant1']);
        $appFieldsSingle = collect($presenceService->getFieldsFilterable())->pluck('field')->all();
        $this->assertContains('date_debut', $appFieldsSingle);
        $this->assertContains('date_fin', $appFieldsSingle);
        $this->assertNotContains('seanceFormation.seancePlanning.groupe_id', $appFieldsSingle);
        $this->assertNotContains('seanceFormation.seancePlanning.emploiTemps.formateur_id', $appFieldsSingle);

        // Deuxième séance avec l'autre formateur
        $seanceFormationService->create([
            'formateur_id' => $ctx['autreFormateur']->id,
            'groupe_id' => $ctx['groupe']->id,
            'code_seance' => 'S3',
            'date_seance' => '2026-12-05',
        ]);

        $appFieldsMulti = collect($presenceService->getFieldsFilterable())->pluck('field')->all();
        $this->assertNotContains('seanceFormation.seancePlanning.groupe_id', $appFieldsMulti);
        $this->assertContains('seanceFormation.seancePlanning.emploiTemps.formateur_id', $appFieldsMulti);

        // Filtre plage de dates sur Presence
        $viewState->set('filter.presence.date_debut', '2026-12-02');
        $viewState->set('filter.presence.date_fin', '2026-12-04');
        $filteredIds = $presenceService->allQuery()->pluck('presences.seance_formation_id')->unique()->values()->all();
        $this->assertSame([$sfCloturee->id], $filteredIds);
        $viewState->set('filter.presence.date_debut', null);
        $viewState->set('filter.presence.date_fin', null);

        // 4. Tri par défaut : nom d'apprenant (nom, prénom ASC) puis date de séance DESC
        $this->actingAs($ctx['userFormateur']);
        $paginated = $presenceService->paginate([], 25);
        $orderedPairs = collect($paginated->items())
            ->map(fn (Presence $p) => $p->apprenant->nom . '|' . Carbon::parse($p->seanceFormation->date_seance)->toDateString())
            ->values()
            ->all();

        // Formateur possède sfOuverte (2026-12-01) et sfCloturee (2026-12-03) pour App1 et App2
        $this->assertSame([
            'App1|2026-12-03',
            'App1|2026-12-01',
            'App2|2026-12-03',
            'App2|2026-12-01',
        ], $orderedPairs);
    }

    public function test_actions_lot_appel_absence_et_cloture_valide_confirmes(): void
    {
        $ctx = $this->creerContexteComplet();
        $seanceFormationService = app(SeanceFormationService::class);
        $presenceService = app(PresenceService::class);

        $apprenant3 = Apprenant::create([
            'nom' => 'Tazi',
            'prenom' => 'Salma',
            'nom_arab' => 'تازي',
            'prenom_arab' => 'سلمى',
            'tele_num' => '0600000103',
            'matricule' => 'MAT-A3UI-' . Str::random(6),
            'sexe' => 'F',
            'reference' => 'APP3-' . Str::uuid(),
            'actif' => true,
        ]);
        $ctx['groupe']->apprenants()->attach($apprenant3->id);

        $seance = $seanceFormationService->create([
            'formateur_id' => $ctx['formateur']->id,
            'groupe_id' => $ctx['groupe']->id,
            'code_seance' => 'S2',
            'date_seance' => '2026-12-03',
        ]);

        $p1 = Presence::where('seance_formation_id', $seance->id)->where('apprenant_id', $ctx['apprenant1']->id)->firstOrFail();
        $p2 = Presence::where('seance_formation_id', $seance->id)->where('apprenant_id', $ctx['apprenant2']->id)->firstOrFail();
        $p3 = Presence::where('seance_formation_id', $seance->id)->where('apprenant_id', $apprenant3->id)->firstOrFail();

        // Apprenant 1 confirme (A_VERIFIER), Apprenant 2 et 3 sont EN_ATTENTE
        $presenceService->confirmerPresenceApprenant($p1->id, $ctx['apprenant1']->id);

        // Vue show présente une barre d'actions épurée et neutre sans couleurs vives ni bouton Exporter redondant
        $this->actingAs($ctx['userFormateur'])
            ->get(route('seanceFormations.show', ['seanceFormation' => $seance->id]))
            ->assertOk()
            ->assertSee('Valider confirmés')
            ->assertSee('Appel groupé')
            ->assertSee('Forcer confirmation apprenant')
            ->assertSee('Marquer les « En attente » Présents')
            ->assertSee('Marquer les « En attente » Absents')
            ->assertSee('Clôturer la séance')
            ->assertDontSee('Exporter (Excel)')
            ->assertDontSee('window.location.reload');

        // Marquer tous les "En attente" Absents sans clôturer
        $this->actingAs($ctx['userFormateur'])
            ->postJson(route('seanceFormations.marquerTousAbsents', ['id' => $seance->id]))
            ->assertOk()
            ->assertJsonPath('updated_count', 2);

        $this->assertFalse($seance->fresh()->est_cloturee);
        $this->assertFalse((bool) $p2->fresh()->est_present);
        $this->assertFalse((bool) $p3->fresh()->est_present);
        $this->assertNull($p1->fresh()->est_present); // Toujours À vérifier

        // Remettre p2 en En attente pour tester clôture (p1 À vérifier -> Présent, p2 En attente -> Absent)
        $presenceService->update($p2->fresh(), ['est_present' => null]);

        $this->actingAs($ctx['userFormateur'])
            ->postJson(route('seanceFormations.cloturer', ['id' => $seance->id]))
            ->assertOk();

        $this->assertTrue($seance->fresh()->est_cloturee);
        $this->assertTrue((bool) $p1->fresh()->est_present);
        $this->assertFalse((bool) $p2->fresh()->est_present);

        // Réouvrir la séance
        $this->actingAs($ctx['userFormateur'])
            ->postJson(route('seanceFormations.reouvrir', ['id' => $seance->id]))
            ->assertOk();
        $this->assertFalse($seance->fresh()->est_cloturee);

        // Remettre p2 en attente et tester marquerTousPresents
        $presenceService->update($p2->fresh(), ['est_present' => null]);
        $this->actingAs($ctx['userFormateur'])
            ->postJson(route('seanceFormations.marquerTousPresents', ['id' => $seance->id]))
            ->assertOk()
            ->assertJsonPath('updated_count', 1);
        $this->assertTrue((bool) $p2->fresh()->est_present);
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

        // Filtres & tri EmploiTemp pour formateur : formateur_id masqué, etat_actif + gestion_auto exposés
        $etFields = collect(app(EmploiTempService::class)->getFieldsFilterable())->pluck('field')->all();
        $this->assertNotContains('formateur_id', $etFields);
        $this->assertContains('etat_actif', $etFields);
        $this->assertContains('gestion_auto', $etFields);

        // Activation rapide en 1 clic sur un emploi inactif -> passe actif + vue show synthétique
        $this->actingAs($ctx['userFormateur'])
            ->postJson(route('emploiTemps.activer', ['id' => $created->id]))
            ->assertOk()
            ->assertJsonPath('success', true);
        $this->assertTrue($created->fresh()->est_actif);

        $this->actingAs($ctx['userFormateur'])
            ->get(route('emploiTemps.show', ['emploiTemp' => $created->id]))
            ->assertOk()
            ->assertSee('Emploi Test Formateur')
            ->assertSee('Absence auto :');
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
            base_path('modules/PkgAbsences/Services/Traits/EmploiTemp/EmploiTempFilterTrait.php'),
            base_path('modules/PkgAbsences/Services/Traits/SeancePlanning/SeancePlanningConfirmTrait.php'),
            base_path('modules/PkgAbsences/Services/Traits/Presence/PresenceStateTrait.php'),
            base_path('modules/PkgAbsences/Services/Traits/Presence/PresenceActionsTrait.php'),
            base_path('modules/PkgAbsences/Services/Traits/Presence/PresenceFilterTrait.php'),
            base_path('modules/PkgAbsences/Services/Traits/Presence/PresenceTacheSyncTrait.php'),
            base_path('modules/PkgAbsences/Services/Traits/Presence/PresenceWidgetStatsTrait.php'),
            base_path('modules/PkgAbsences/Services/Traits/SeanceFormation/SeanceFormationActionsTrait.php'),
            base_path('modules/PkgAbsences/Services/Traits/SeanceFormation/SeanceFormationAutoTrait.php'),
            base_path('modules/PkgAbsences/Services/Traits/SeanceFormation/SeanceFormationFilterTrait.php'),
            base_path('modules/PkgRealisationTache/Services/Traits/RealisationTache/RealisationTacheAbsenceTrait.php'),
        ];

        foreach ($files as $file) {
            $lineCount = count(file($file));
            $this->assertLessThan(300, $lineCount, "Le fichier {$file} dépasse 300 lignes ({$lineCount}).");
        }
    }
}
