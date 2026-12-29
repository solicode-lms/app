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
use Modules\Core\Models\UserModelFilter;
use Modules\PkgApprenants\Models\Apprenant;
use Modules\PkgApprenants\Models\Groupe;
use Modules\PkgApprentissage\Models\EtatRealisationMicroCompetence;
use Modules\PkgApprentissage\Models\RealisationCompetence;
use Modules\PkgApprentissage\Models\RealisationMicroCompetence;
use Modules\PkgApprentissage\Models\RealisationModule;
use Modules\PkgAutorisation\Models\Permission;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgCompetences\Models\Competence;
use Modules\PkgCompetences\Models\MicroCompetence;
use Modules\PkgCompetences\Models\PhaseEvaluation;
use Modules\PkgCompetences\Models\UniteApprentissage;
use Modules\PkgCreationProjet\Models\Projet;
use Modules\PkgCreationTache\Models\Tache;
use Modules\PkgFormation\Models\Filiere;
use Modules\PkgFormation\Models\Formateur;
use Modules\PkgFormation\Models\Module;
use Modules\PkgFormation\Services\AnneeFormationService;
use Modules\PkgRealisationProjets\Models\AffectationProjet;
use Modules\PkgRealisationProjets\Models\EtatsRealisationProjet;
use Modules\PkgRealisationProjets\Models\RealisationProjet;
use Modules\PkgRealisationTache\Models\EtatRealisationTache;
use Modules\PkgRealisationTache\Models\RealisationTache;
use Modules\PkgRealisationTache\Models\TacheAffectation;
use Modules\PkgRealisationTache\Models\WorkflowTache;
use Modules\PkgSessions\Models\AlignementUa;
use Modules\PkgSessions\Models\SessionFormation;
use Modules\PkgWidgets\Enums\WidgetEtatEnum;
use Modules\PkgWidgets\Models\Widget;
use Modules\PkgWidgets\Services\WidgetService;
use Modules\PkgWidgets\Widgets\Kpi\TachesAFaireApprenantsWidget;
use Modules\PkgWidgets\Widgets\Recherche\AmorcageRechercheWidget;
use Modules\PkgWidgets\Widgets\Recherche\ChargeLogistiqueRechercheWidget;
use Modules\PkgWidgets\Widgets\Recherche\CouvertureCompetencesRechercheWidget;
use Modules\PkgWidgets\Widgets\Recherche\FileAttenteRechercheWidget;
use Modules\PkgWidgets\Widgets\Recherche\GatingRechercheWidget;
use Modules\PkgWidgets\Widgets\Recherche\InterventionRemediationRechercheWidget;
use Modules\PkgWidgets\Widgets\Recherche\PlanificationUaRechercheWidget;
use Modules\PkgWidgets\Widgets\Recherche\RevisionRechercheWidget;
use Modules\PkgWidgets\Widgets\Recherche\TrvsRechercheWidget;
use Modules\PkgWidgets\Widgets\SuiviTaches\LiveCodingTutorielWidget;
use Modules\PkgWidgets\Widgets\SuiviTaches\ProjetsEnCoursWidget;
use Modules\PkgWidgets\Widgets\SuiviTaches\TachesAEvaluerWidget;
use Modules\PkgWidgets\Widgets\SuiviTaches\TachesEnCoursWidget;
use Modules\PkgWidgets\Widgets\WidgetFilterContext;
use Modules\PkgWidgets\Widgets\WidgetRegistry;
use Tests\TestCase;

class WidgetIteration2RechercheTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        $this->afterApplicationCreated(function () {
            if (!Schema::hasTable('widgets')) {
                config(['database.connections.mysql.database' => env('TEST_MIGRATED_DB', 'solicode_2026')]);
                DB::purge('mysql');
            }
        });

        parent::setUp();

        if (!Schema::hasTable('widgets')) {
            $this->markTestSkipped('Base de test non migrée pour PkgWidgets Itération 2.');
        }
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function ensureRoleWithWidgetPermissions(string $roleName): Role
    {
        $role = Role::firstOrCreate(
            ['name' => $roleName, 'guard_name' => 'web'],
            ['reference' => $roleName]
        );

        foreach (['index-widgetUtilisateur', 'show-widgetUtilisateur', 'edit-widgetUtilisateur', 'update-widgetUtilisateur'] as $permName) {
            $perm = Permission::firstOrCreate(['name' => $permName, 'guard_name' => 'web'], ['reference' => $permName]);
            if (!$role->hasPermissionTo($perm)) {
                $role->givePermissionTo($perm);
            }
        }

        return $role;
    }

    private function grantChercheurRoleToRechercheWidgets(Role $roleChercheur): void
    {
        WidgetRegistry::flush();
        app(WidgetService::class)->syncFromRegistry();
        Widget::where('section', 'recherche')->get()->each(
            static fn (Widget $widget) => $widget->roles()->syncWithoutDetaching([$roleChercheur->id])
        );
    }

    private function seedCompleteScenario(): array
    {
        $uid = Str::upper(Str::random(6));
        $annee = app(AnneeFormationService::class)->getCurrentAnneeFormation();
        $sysColor = SysColor::first() ?? SysColor::create(['name' => 'indigo', 'hex' => '#6610f2', 'reference' => 'indigo']);

        $roleChercheur = $this->ensureRoleWithWidgetPermissions(Role::CHERCHEUR_ROLE);
        $roleFormateur = $this->ensureRoleWithWidgetPermissions(Role::FORMATEUR_ROLE);
        $roleApprenant = $this->ensureRoleWithWidgetPermissions(Role::APPRENANT_ROLE);
        $roleAdmin = $this->ensureRoleWithWidgetPermissions(Role::ADMIN_ROLE);

        $userChercheur = User::create([
            'name' => 'Chercheur ' . $uid,
            'email' => 'chercheur.' . strtolower($uid) . '@example.test',
            'password' => Hash::make('password'),
            'reference' => 'USR-CH-' . $uid,
            'must_change_password' => false,
        ]);
        $userChercheur->assignRole($roleChercheur);

        $userAdmin = User::create([
            'name' => 'Admin ' . $uid,
            'email' => 'admin.' . strtolower($uid) . '@example.test',
            'password' => Hash::make('password'),
            'reference' => 'USR-AD-' . $uid,
            'must_change_password' => false,
        ]);
        $userAdmin->assignRole($roleAdmin);
        Auth::setUser($userAdmin);

        $userFormateur = User::create([
            'name' => 'Formateur ' . $uid,
            'email' => 'form.' . strtolower($uid) . '@example.test',
            'password' => Hash::make('password'),
            'reference' => 'USR-FO-' . $uid,
            'must_change_password' => false,
        ]);
        $userFormateur->assignRole($roleFormateur);
        $formateur = Formateur::create([
            'matricule' => 'MAT-FO-' . $uid,
            'nom' => 'Coach',
            'prenom' => 'Ali',
            'user_id' => $userFormateur->id,
            'reference' => 'REF-FO-' . $uid,
        ]);

        $filiere1 = Filiere::create(['code' => 'F1-' . $uid, 'nom' => 'Filière Un ' . $uid, 'reference' => 'F1-' . $uid]);
        $filiere2 = Filiere::create(['code' => 'F2-' . $uid, 'nom' => 'Filière Deux ' . $uid, 'reference' => 'F2-' . $uid]);

        $groupe1 = Groupe::create([
            'code' => 'G1-' . $uid,
            'nom' => 'Groupe 1 ' . $uid,
            'filiere_id' => $filiere1->id,
            'annee_formation_id' => $annee->id,
            'reference' => 'G1-' . $uid,
        ]);
        $groupe1->formateurs()->attach($formateur->id);

        $groupe2 = Groupe::create([
            'code' => 'G2-' . $uid,
            'nom' => 'Groupe 2 ' . $uid,
            'filiere_id' => $filiere2->id,
            'annee_formation_id' => $annee->id,
            'reference' => 'G2-' . $uid,
        ]);

        $userAppr = User::create([
            'name' => 'Zineb SecretUser',
            'email' => 'secret.zineb.' . strtolower($uid) . '@example.test',
            'password' => Hash::make('password'),
            'reference' => 'USR-AP-' . $uid,
            'must_change_password' => false,
        ]);
        $userAppr->assignRole($roleApprenant);
        $apprenant = Apprenant::create([
            'nom' => 'ElAlamiSecret',
            'prenom' => 'ZinebSecret',
            'prenom_arab' => 'زينب',
            'nom_arab' => 'العلمي',
            'tele_num' => '0600000099',
            'sexe' => 'F',
            'actif' => true,
            'matricule' => 'MAT-SECRET-' . $uid,
            'user_id' => $userAppr->id,
            'groupe_id' => $groupe1->id,
            'reference' => 'REF-AP-' . $uid,
        ]);
        $apprenant->groupes()->attach($groupe1->id);

        $session1 = SessionFormation::create([
            'code' => 'SF1-' . $uid,
            'titre' => 'Session F1 ' . $uid,
            'objectifs_pedagogique' => 'Objectifs ' . $uid,
            'titre_prototype' => 'Proto ' . $uid,
            'description_prototype' => 'Desc proto ' . $uid,
            'titre_projet' => 'Projet ' . $uid,
            'description_projet' => 'Desc projet ' . $uid,
            'filiere_id' => $filiere1->id,
            'ordre' => 1,
            'reference' => 'SF1-' . $uid,
        ]);

        $projet1 = Projet::create([
            'titre' => 'Projet F1 ' . $uid,
            'travail_a_faire' => 'Travail F1',
            'critere_de_travail' => 'Critères F1',
            'groupe_id' => $groupe1->id,
            'formateur_id' => $formateur->id,
            'filiere_id' => $filiere1->id,
            'session_formation_id' => $session1->id,
            'is_session_formation' => true,
            'reference' => 'PR1-' . $uid,
        ]);

        $projet2 = Projet::create([
            'titre' => 'Projet F2 ' . $uid,
            'travail_a_faire' => 'Travail F2',
            'critere_de_travail' => 'Critères F2',
            'groupe_id' => $groupe2->id,
            'formateur_id' => $formateur->id,
            'filiere_id' => $filiere2->id,
            'is_session_formation' => true,
            'reference' => 'PR2-' . $uid,
        ]);

        $aff1 = AffectationProjet::create([
            'projet_id' => $projet1->id,
            'groupe_id' => $groupe1->id,
            'annee_formation_id' => $annee->id,
            'date_debut' => now()->subDays(3)->setTime(9, 0),
            'date_fin' => now()->addDays(10),
            'cache_date_lancement' => now()->subDays(3)->setTime(9, 0),
            'reference' => 'AFF1-' . $uid,
        ]);

        $etatDoneProjet = EtatsRealisationProjet::firstOrCreate(
            ['code' => 'DONE'],
            ['titre' => 'Validé', 'reference' => 'DONE']
        );
        $rp1 = RealisationProjet::create([
            'affectation_projet_id' => $aff1->id,
            'apprenant_id' => $apprenant->id,
            'etats_realisation_projet_id' => $etatDoneProjet->id,
            'date_debut' => now()->subDays(3)->setTime(9, 0),
            'cache_date_lancement' => now()->subDays(3)->setTime(9, 0),
            'cache_date_premiere_soumission' => now()->subDays(3)->setTime(9, 45),
            'cache_est_valide_prototype_premier_essai' => true,
            'cache_nombre_tentatives_prototype' => 1,
            'cache_date_validation_prototype' => now()->subDays(2),
            'reference' => 'RP1-' . $uid,
        ]);

        $phaseN2 = PhaseEvaluation::firstOrCreate(['code' => 'N2'], ['libelle' => 'Prototype N2', 'reference' => 'N2']);
        $tacheN2 = Tache::create([
            'titre' => 'Tâche Prototype ' . $uid,
            'projet_id' => $projet1->id,
            'phase_evaluation_id' => $phaseN2->id,
            'is_live_coding_task' => true,
            'reference' => 'T1-' . $uid,
        ]);

        $ta1 = TacheAffectation::create([
            'tache_id' => $tacheN2->id,
            'affectation_projet_id' => $aff1->id,
            'reference' => 'TA1-' . $uid,
        ]);

        $wfReady = WorkflowTache::firstOrCreate(['code' => 'READY_FOR_LIVE_CODING'], ['titre' => 'Prêt LC', 'reference' => 'READY_FOR_LIVE_CODING']);
        $etatReady = EtatRealisationTache::firstOrCreate(
            ['workflow_tache_id' => $wfReady->id, 'formateur_id' => $formateur->id],
            ['nom' => 'Prêt LC', 'sys_color_id' => $sysColor->id, 'reference' => 'ERT-READY-' . $uid]
        );
        RealisationTache::create([
            'realisation_projet_id' => $rp1->id,
            'tache_id' => $tacheN2->id,
            'tache_affectation_id' => $ta1->id,
            'etat_realisation_tache_id' => $etatReady->id,
            'cache_nombre_revisions' => 1,
            'cache_date_entree_file' => now()->subMinutes(15),
            'cache_delai_attente_minutes' => 15,
            'is_live_coding' => true,
            'reference' => 'RT1-' . $uid,
        ]);

        $module1 = Module::create([
            'code' => 'MOD-' . $uid,
            'nom' => 'Module ' . $uid,
            'masse_horaire' => 60,
            'filiere_id' => $filiere1->id,
            'reference' => 'MOD-' . $uid,
        ]);
        $comp1 = Competence::create([
            'code' => 'C1-' . $uid,
            'nom' => 'Compétence ' . $uid,
            'module_id' => $module1->id,
            'reference' => 'C1-' . $uid,
        ]);
        $mc1 = MicroCompetence::create([
            'code' => 'MC1-' . $uid,
            'titre' => 'Micro Compétence ' . $uid,
            'competence_id' => $comp1->id,
            'ordre' => 1,
            'reference' => 'MC1-' . $uid,
        ]);
        $ua1 = UniteApprentissage::create([
            'code' => 'UA1-' . $uid,
            'nom' => 'UA 1 ' . $uid,
            'micro_competence_id' => $mc1->id,
            'ordre' => 1,
            'reference' => 'UA1-' . $uid,
        ]);
        AlignementUa::create([
            'session_formation_id' => $session1->id,
            'unite_apprentissage_id' => $ua1->id,
            'ordre' => 1,
            'reference' => 'AL-' . $uid,
        ]);

        $etatMcDone = EtatRealisationMicroCompetence::firstOrCreate(['code' => 'DONE'], ['nom' => 'Validé', 'reference' => 'DONE']);
        $rm1 = RealisationModule::create([
            'apprenant_id' => $apprenant->id,
            'module_id' => $module1->id,
            'reference' => 'RM1-' . $uid,
        ]);
        $rc1 = RealisationCompetence::create([
            'apprenant_id' => $apprenant->id,
            'realisation_module_id' => $rm1->id,
            'competence_id' => $comp1->id,
            'reference' => 'RC1-' . $uid,
        ]);
        RealisationMicroCompetence::create([
            'apprenant_id' => $apprenant->id,
            'micro_competence_id' => $mc1->id,
            'realisation_competence_id' => $rc1->id,
            'etat_realisation_micro_competence_id' => $etatMcDone->id,
            'reference' => 'RMC1-' . $uid,
        ]);

        return compact(
            'uid',
            'userChercheur',
            'userAdmin',
            'userFormateur',
            'userAppr',
            'formateur',
            'apprenant',
            'filiere1',
            'filiere2',
            'groupe1',
            'groupe2',
            'projet1',
            'projet2'
        );
    }

    public function test_traits_respect_strict_line_limit_under_300(): void
    {
        $traits = [
            'modules/PkgRealisationProjets/Services/Traits/RealisationProjet/RealisationProjetWidgetAmorcageTrait.php',
            'modules/PkgRealisationProjets/Services/Traits/RealisationProjet/RealisationProjetWidgetGatingTrait.php',
            'modules/PkgRealisationProjets/Services/Traits/RealisationProjet/RealisationProjetWidgetTrvsTrait.php',
            'modules/PkgRealisationTache/Services/Traits/RealisationTache/RealisationTacheWidgetRevisionTrait.php',
            'modules/PkgRealisationTache/Services/Traits/RealisationTache/RealisationTacheWidgetFileAttenteTrait.php',
            'modules/PkgTableauBord/Services/Traits/LogActiviteFormateur/LogActiviteFormateurWidgetChargeTrait.php',
            'modules/PkgTableauBord/Services/Traits/SuiviAccompagnement/SuiviAccompagnementWidgetInterventionTrait.php',
            'modules/PkgApprentissage/Services/Traits/RealisationMicroCompetence/RealisationMicroCompetenceWidgetCouvertureTrait.php',
            'modules/PkgSessions/Services/Traits/AlignementUa/AlignementUaWidgetPlanificationTrait.php',
        ];

        foreach ($traits as $relativePath) {
            $fullPath = base_path($relativePath);
            $this->assertFileExists($fullPath);
            $lines = count(file($fullPath));
            $this->assertLessThan(300, $lines, "{$relativePath} dépasse la limite de 300 lignes ({$lines}).");
        }
    }

    public function test_no_fake_fallbacks_when_scope_has_no_data(): void
    {
        $ctx = $this->seedCompleteScenario();
        $roleChercheur = Role::where('name', Role::CHERCHEUR_ROLE)->firstOrFail();
        $this->grantChercheurRoleToRechercheWidgets($roleChercheur);
        $emptyScopeContext = WidgetFilterContext::fromRequest($ctx['userChercheur'], [
            'filiere_id' => $ctx['filiere2']->id,
            'groupe_id' => $ctx['groupe2']->id,
        ]);

        $widgetClasses = [
            AmorcageRechercheWidget::class,
            GatingRechercheWidget::class,
            RevisionRechercheWidget::class,
            ChargeLogistiqueRechercheWidget::class,
            FileAttenteRechercheWidget::class,
            InterventionRemediationRechercheWidget::class,
            TrvsRechercheWidget::class,
            CouvertureCompetencesRechercheWidget::class,
            PlanificationUaRechercheWidget::class,
        ];

        foreach ($widgetClasses as $class) {
            $widget = app($class);
            $widget->setFilterContext($emptyScopeContext);
            $result = $widget->getData($ctx['userChercheur']);
            $widget->setFilterContext(null);

            $this->assertContains(
                $result->etat,
                [WidgetEtatEnum::AUCUN_ENREGISTREMENT, WidgetEtatEnum::NON_CALCULABLE],
                "{$class} doit retourner AUCUN_ENREGISTREMENT ou NON_CALCULABLE sur un périmètre vide."
            );
            $this->assertNotSame('71.4%', $result->payload['display'] ?? null);
            $this->assertNotSame('91.2%', $result->payload['display'] ?? null);
            $this->assertNotSame('55.3%', $result->payload['display'] ?? null);
        }
    }

    public function test_sync_from_registry_and_role_filtering_and_anonymization(): void
    {
        $ctx = $this->seedCompleteScenario();
        $roleChercheur = Role::where('name', Role::CHERCHEUR_ROLE)->firstOrFail();
        Widget::where('reference', 'AmorcageRechercheWidget')->delete();
        $this->grantChercheurRoleToRechercheWidgets($roleChercheur);
        $sync = app(WidgetService::class)->syncFromRegistry();
        $this->assertGreaterThanOrEqual(28, $sync['total']);

        $amorcageWidget = Widget::where('reference', 'AmorcageRechercheWidget')->first();
        $this->assertNotNull($amorcageWidget);
        $this->assertSame('recherche', $amorcageWidget->section->value ?? $amorcageWidget->section);
        $this->assertTrue($amorcageWidget->roles()->where('name', Role::CHERCHEUR_ROLE)->exists());

        // Filtre Filiere sur Chercheur : agrège G1 et P1 mais exclut G2
        $filiereContext = WidgetFilterContext::fromRequest($ctx['userChercheur'], ['filiere_id' => $ctx['filiere1']->id]);
        $this->assertTrue($filiereContext->isAnonymized);
        $this->assertContains($ctx['groupe1']->id, $filiereContext->resolvedGroupeIds);
        $this->assertNotContains($ctx['groupe2']->id, $filiereContext->resolvedGroupeIds);
        $this->assertContains($ctx['projet1']->id, $filiereContext->resolvedProjetIds);
        $this->assertNotContains($ctx['projet2']->id, $filiereContext->resolvedProjetIds);

        // Filtre Apprenant : ignore filiere_id et groupe_id, reste borné à ses projets
        $apprenantContext = WidgetFilterContext::fromRequest($ctx['userAppr'], [
            'filiere_id' => $ctx['filiere2']->id,
            'groupe_id' => $ctx['groupe2']->id,
            'projet_id' => $ctx['projet2']->id,
        ]);
        $this->assertNull($apprenantContext->filiereId);
        $this->assertNull($apprenantContext->groupeId);
        $this->assertSame([-1], $apprenantContext->resolvedProjetIds);

        // Vérification calcul réel des 9 widgets sur Filiere 1 + anonymisation stricte
        $dashboardResponse = $this->actingAs($ctx['userChercheur'])
            ->get(route('widgetUtilisateurs.index', ['filiere_id' => $ctx['filiere1']->id]));
        $dashboardResponse->assertOk();
        $html = $dashboardResponse->getContent();
        $this->assertStringContainsString('Périmètre d&#039;analyse', $html);
        $this->assertStringContainsString('Temps d&#039;amorçage', $html);
        $this->assertStringNotContainsString('IND-100', $html);
        $this->assertStringNotContainsString('ElAlamiSecret', $html);
        $this->assertStringNotContainsString('ZinebSecret', $html);
        $this->assertStringNotContainsString('MAT-SECRET-', $html);

        $availableWidgets = [
            AmorcageRechercheWidget::class,
            GatingRechercheWidget::class,
            RevisionRechercheWidget::class,
            ChargeLogistiqueRechercheWidget::class,
            FileAttenteRechercheWidget::class,
            TrvsRechercheWidget::class,
            CouvertureCompetencesRechercheWidget::class,
            PlanificationUaRechercheWidget::class,
        ];
        foreach ($availableWidgets as $wClass) {
            $w = app($wClass);
            $w->setFilterContext($filiereContext);
            $res = $w->getData($ctx['userChercheur']);
            $w->setFilterContext(null);
            $this->assertSame(WidgetEtatEnum::DISPONIBLE, $res->etat, "{$wClass} doit être DISPONIBLE sur filiere1.");
            $detailUrl = $w->defaultDetailRoute($ctx['userChercheur'], $filiereContext);
            $this->assertNotEmpty($detailUrl, "{$wClass} doit exposer un lien de détail.");
            $this->assertStringContainsString('from=chercheur', (string) $detailUrl);
        }
    }

    public function test_sync_from_registry_initializes_only_missing_widgets_and_preserves_db_config(): void
    {
        $ctx = $this->seedCompleteScenario();
        WidgetRegistry::flush();
        $widgetService = app(WidgetService::class);
        $widgetService->syncFromRegistry();

        /** @var Widget $amorcage */
        $amorcage = Widget::where('reference', 'AmorcageRechercheWidget')->firstOrFail();
        $amorcage->update([
            'name' => 'Titre Personnalisé BDD',
            'definition_metier' => 'Définition BDD prioritaire',
            'formule_label' => 'Formule BDD prioritaire',
        ]);
        // Retire le rôle chercheur en BDD : role_widget doit primer sur defaultRoles()
        $roleChercheur = Role::where('name', Role::CHERCHEUR_ROLE)->firstOrFail();
        $amorcage->roles()->detach($roleChercheur->id);

        // Supprime un widget pour vérifier que l'initialisation ne recrée que les absents
        Widget::where('reference', 'GatingRechercheWidget')->delete();

        $resync = $widgetService->syncFromRegistry();
        $this->assertSame(1, $resync['created']);
        $this->assertGreaterThanOrEqual(27, $resync['existing']);
        $this->assertNotNull(Widget::where('reference', 'GatingRechercheWidget')->first());

        $amorcageFresh = $amorcage->fresh('roles');
        $this->assertSame('Titre Personnalisé BDD', $amorcageFresh->name);
        $this->assertSame('Définition BDD prioritaire', $amorcageFresh->definition_metier);
        $this->assertSame('Formule BDD prioritaire', $amorcageFresh->formule_label);
        $this->assertFalse($amorcageFresh->roles->contains('id', $roleChercheur->id));

        // Accès au détail piloté dynamiquement par role_widget en BDD
        $this->assertFalse(app(AmorcageRechercheWidget::class)->canAccessDetail($ctx['userChercheur']));
        $this->assertTrue(app(GatingRechercheWidget::class)->canAccessDetail($ctx['userChercheur']));
    }

    public function test_filter_context_bar_enabled_for_all_users_and_formateur_groupe_threshold(): void
    {
        $ctx = $this->seedCompleteScenario();
        WidgetRegistry::flush();
        app(WidgetService::class)->syncFromRegistry();

        // 1. Apprenant voit toujours le bandeau avec uniquement le filtre Projet
        $apprenantOptions = WidgetFilterContext::optionsForUser($ctx['userAppr']);
        $this->assertTrue($apprenantOptions['enabled']);
        $this->assertFalse($apprenantOptions['canFilterFiliere']);
        $this->assertFalse($apprenantOptions['canFilterGroupe']);
        $this->assertTrue($apprenantOptions['canFilterProjet']);

        $responseAppr = $this->actingAs($ctx['userAppr'])
            ->get(route('widgetUtilisateurs.index'));
        $responseAppr->assertOk();
        $this->assertStringContainsString("Périmètre d&#039;analyse", $responseAppr->getContent());

        // 2. Formateur avec 1 groupe : Filière et Groupe masqués, Projet visible
        $formateurOptSingle = WidgetFilterContext::optionsForUser($ctx['userFormateur']);
        $this->assertTrue($formateurOptSingle['enabled']);
        $this->assertFalse($formateurOptSingle['canFilterFiliere']);
        $this->assertFalse($formateurOptSingle['canFilterGroupe']);
        $this->assertTrue($formateurOptSingle['canFilterProjet']);
        $this->assertContains((string) $ctx['filiere1']->id, array_column($formateurOptSingle['filieres'], 'id'));

        // 3. Formateur avec 2 groupes : Filière + Groupe + Projet visibles
        $ctx['groupe2']->formateurs()->attach($ctx['formateur']->id);
        $formateurOptMulti = WidgetFilterContext::optionsForUser($ctx['userFormateur']);
        $this->assertTrue($formateurOptMulti['canFilterFiliere']);
        $this->assertTrue($formateurOptMulti['canFilterGroupe']);
        $this->assertTrue($formateurOptMulti['canFilterProjet']);

        // 4. Formateur filtre par filiere1 : ne reçoit que groupe1/projet1
        $filiereContext = WidgetFilterContext::fromRequest($ctx['userFormateur'], ['filiere_id' => $ctx['filiere1']->id]);
        $this->assertSame($ctx['filiere1']->id, $filiereContext->filiereId);
        $this->assertContains($ctx['groupe1']->id, $filiereContext->resolvedGroupeIds);
        $this->assertNotContains($ctx['groupe2']->id, $filiereContext->resolvedGroupeIds);
    }

    public function test_existing_operational_widgets_adapt_to_widget_filter_context(): void
    {
        $ctx = $this->seedCompleteScenario();
        WidgetRegistry::flush();
        app(WidgetService::class)->syncFromRegistry();

        $rp1 = RealisationProjet::where('reference', 'RP1-' . $ctx['uid'])->firstOrFail();
        $ta1 = TacheAffectation::where('reference', 'TA1-' . $ctx['uid'])->firstOrFail();
        $sysColor = SysColor::firstOrFail();

        $wfTodo = WorkflowTache::firstOrCreate(['code' => 'TODO'], ['titre' => 'À faire', 'reference' => 'TODO']);
        $etatTodo = EtatRealisationTache::firstOrCreate(
            ['workflow_tache_id' => $wfTodo->id, 'formateur_id' => $ctx['formateur']->id],
            ['nom' => 'À faire', 'sys_color_id' => $sysColor->id, 'reference' => 'ERT-TD-' . $ctx['uid']]
        );
        $wfApprove = WorkflowTache::firstOrCreate(['code' => 'TO_APPROVE'], ['titre' => 'À valider', 'reference' => 'TO_APPROVE']);
        $etatApprove = EtatRealisationTache::firstOrCreate(
            ['workflow_tache_id' => $wfApprove->id, 'formateur_id' => $ctx['formateur']->id],
            ['nom' => 'À valider', 'sys_color_id' => $sysColor->id, 'reference' => 'ERT-AP-' . $ctx['uid']]
        );
        $wfInProgress = WorkflowTache::firstOrCreate(['code' => 'IN_PROGRESS'], ['titre' => 'En cours', 'reference' => 'IN_PROGRESS']);
        $etatInProgress = EtatRealisationTache::firstOrCreate(
            ['workflow_tache_id' => $wfInProgress->id, 'formateur_id' => $ctx['formateur']->id],
            ['nom' => 'En cours', 'sys_color_id' => $sysColor->id, 'reference' => 'ERT-IP-' . $ctx['uid']]
        );

        foreach ([$etatTodo, $etatApprove, $etatInProgress] as $idx => $etat) {
            RealisationTache::create([
                'realisation_projet_id' => $rp1->id,
                'tache_id' => $ta1->tache_id,
                'tache_affectation_id' => $ta1->id,
                'etat_realisation_tache_id' => $etat->id,
                'reference' => 'RT-EX-' . $idx . '-' . $ctx['uid'],
            ]);
        }

        // Côté Apprenant (filtré par projet_id)
        $apprMatch = WidgetFilterContext::fromRequest($ctx['userAppr'], ['projet_id' => $ctx['projet1']->id]);
        $apprEmpty = WidgetFilterContext::fromRequest($ctx['userAppr'], ['projet_id' => $ctx['projet2']->id]);
        foreach ([ProjetsEnCoursWidget::class, TachesEnCoursWidget::class] as $widgetClass) {
            /** @var \Modules\PkgWidgets\Widgets\AbstractWidget $w */
            $w = app($widgetClass);
            $w->setFilterContext($apprMatch);
            $matched = $w->getData($ctx['userAppr']);
            $w->setFilterContext($apprEmpty);
            $empty = $w->getData($ctx['userAppr']);
            $w->setFilterContext(null);

            $this->assertGreaterThan(
                (int) ($empty->payload['count'] ?? 0),
                (int) ($matched->payload['count'] ?? 0),
                "{$widgetClass} doit adapter son compteur au filtre Projet de l'apprenant."
            );
        }

        // Côté Formateur (filtré par filiere_id / groupe_id / projet_id)
        $formMatch = WidgetFilterContext::fromRequest($ctx['userFormateur'], [
            'filiere_id' => $ctx['filiere1']->id,
            'groupe_id' => $ctx['groupe1']->id,
            'projet_id' => $ctx['projet1']->id,
        ]);
        $formEmpty = WidgetFilterContext::fromRequest($ctx['userFormateur'], [
            'filiere_id' => $ctx['filiere2']->id,
            'projet_id' => $ctx['projet2']->id,
        ]);
        foreach ([
            LiveCodingTutorielWidget::class,
            TachesAEvaluerWidget::class,
            TachesAFaireApprenantsWidget::class,
        ] as $widgetClass) {
            /** @var \Modules\PkgWidgets\Widgets\AbstractWidget $w */
            $w = app($widgetClass);
            $w->setFilterContext($formMatch);
            $matched = $w->getData($ctx['userFormateur']);
            $w->setFilterContext($formEmpty);
            $empty = $w->getData($ctx['userFormateur']);
            $w->setFilterContext(null);

            $this->assertGreaterThan(
                (int) ($empty->payload['count'] ?? 0),
                (int) ($matched->payload['count'] ?? 0),
                "{$widgetClass} doit adapter son compteur au filtre du formateur."
            );
        }
    }

    public function test_user_model_filter_auto_pin_and_unpin_across_crud_and_dashboard(): void
    {
        $ctx = $this->seedCompleteScenario();
        WidgetRegistry::flush();
        app(WidgetService::class)->syncFromRegistry();

        // Enregistre (attache) le filtre pour widgetUtilisateur
        $this->actingAs($ctx['userChercheur'])
            ->postJson(route('userModelFilters.pin'), [
                'model_name' => 'widgetUtilisateur',
                'context_key' => 'widgetUtilisateur',
                'filters' => [
                    'section' => 'recherche',
                    'filiere_id' => (string) $ctx['filiere1']->id,
                ],
            ])
            ->assertOk()
            ->assertJsonPath('pinned', true);

        $this->assertDatabaseHas('user_model_filters', [
            'user_id' => $ctx['userChercheur']->id,
            'model_name' => 'widgetUtilisateur',
            'context_key' => 'widgetUtilisateur',
        ]);

        // Au chargement suivant sans query string, le serveur pré-applique le filtre fixé
        $pageResponse = $this->actingAs($ctx['userChercheur'])
            ->get(route('widgetUtilisateurs.index'));
        $pageResponse->assertOk();
        $html = $pageResponse->getContent();
        $this->assertStringContainsString('"isFilterPinned":true', $html);
        $this->assertStringContainsString('"section":"recherche"', $html);
        $this->assertStringContainsString('cliquer pour supprimer le filtre', strtolower($html));

        // Détache le filtre (équivalent au clic sur "Filtre actif ×")
        $this->actingAs($ctx['userChercheur'])
            ->deleteJson(route('userModelFilters.unpin'), [
                'model_name' => 'widgetUtilisateur',
                'context_key' => 'widgetUtilisateur',
            ])
            ->assertOk()
            ->assertJsonPath('pinned', false);

        $this->assertNull(UserModelFilter::where('user_id', $ctx['userChercheur']->id)->where('model_name', 'widgetUtilisateur')->first());
    }
}
