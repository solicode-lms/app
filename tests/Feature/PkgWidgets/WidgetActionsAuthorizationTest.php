<?php

namespace Tests\Feature\PkgWidgets;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Modules\Core\Services\ActiveRoleService;
use Modules\PkgApprenants\Models\Apprenant;
use Modules\PkgAutorisation\Models\Permission;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgFormation\Models\Formateur;
use Modules\PkgSessions\Database\Seeders\SessionValidationPermissionSeeder;
use Modules\PkgWidgets\Enums\WidgetEtatEnum;
use Modules\PkgWidgets\Enums\WidgetTypeEnum;
use Modules\PkgWidgets\Models\Widget;
use Modules\PkgWidgets\Services\WidgetActionAuthorizer;
use Modules\PkgWidgets\Widgets\AbstractWidget;
use Modules\PkgWidgets\Widgets\SuiviTaches\ActiviteGroupeSeanceWidget;
use Modules\PkgWidgets\Widgets\SuiviTaches\LiveCodingTutorielWidget;
use Modules\PkgWidgets\Widgets\WidgetDataResult;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class WidgetActionsAuthorizationTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        WidgetActionAuthorizer::clearRouteMetaCache();
        app(SessionValidationPermissionSeeder::class)->run();
    }

    private function createUserWithRoles(array $roles): User
    {
        $suffix = Str::lower(Str::random(8));
        $user = User::create([
            'name' => 'Test ' . implode('-', $roles) . ' ' . $suffix,
            'email' => "widget_auth_{$suffix}@example.test",
            'password' => Hash::make('password123'),
            'must_change_password' => false,
        ]);

        foreach ($roles as $roleName) {
            Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'web']);
            $user->assignRole($roleName);
        }

        return $user->fresh('roles');
    }

    public function test_responsable_formation_is_strictly_read_only_on_all_widget_mutations(): void
    {
        $user = $this->createUserWithRoles([Role::RESPONSABLE_FORMATION_ROLE]);
        $authorizer = app(WidgetActionAuthorizer::class);

        $forbiddenMutationRoutes = [
            'seanceFormations.validerConfirmes',
            'seanceFormations.cloturer',
            'realisationTaches.validerDepuisWidget',
            'realisationTaches.marquerAccompagne',
            'realisationTaches.mettreEnCoursDepuisWidget',
            'realisationTaches.mettreEnPauseDepuisWidget',
            'realisationTaches.mettreEnNonValideDepuisWidget',
            'realisationTaches.validerLiveCodingTutoriel',
            'realisationTaches.autoriserParallele',
            'realisationTaches.demanderAideRemediation',
            'realisationTaches.changerEtatDepuisWidget',
            'tacheAffectations.updateSeuilLiveCoding',
            'tacheAffectations.liveCodingAction',
            'sessionFormations.toggleSessionValidation',
            'sessionFormations.setSeuilValidation',
            'workflowValidationSessions.proposer',
            'widgetUtilisateurs.groupeDashboard.index',
            'widgetUtilisateurs.groupeDashboard.projetActif',
            'widgetUtilisateurs.groupeDashboard.notificationSound',
            'widgetUtilisateurs.groupeDashboard.widgetRule',
            'realisationTaches.edit',
        ];

        foreach ($forbiddenMutationRoutes as $routeName) {
            $this->assertFalse(
                $authorizer->canAccessRoute($user, $routeName),
                "Le rôle responsable-formation ne doit pas être autorisé sur {$routeName}."
            );
        }

        // En revanche, la consultation reste autorisée là où Spatie/métier l'autorise
        $this->assertTrue($authorizer->canAccessRoute($user, 'realisationTaches.index'));
        $this->assertTrue($authorizer->canAccessRoute($user, 'seanceFormations.show'));
        $this->assertTrue($authorizer->canAccessRoute($user, 'sessionFormations.tutorielsValidation'));
        $this->assertTrue($authorizer->canAccessRoute($user, 'discussions.workspace'));
        $this->assertTrue($authorizer->canAccessRoute($user, 'suiviAccompagnements.index'));
    }

    public function test_formateur_authorization_checks_ownership_and_preview_mode(): void
    {
        $user = $this->createUserWithRoles([Role::FORMATEUR_ROLE]);
        $formateur = Formateur::create([
            'matricule' => 'MAT_AUTH_' . Str::random(6),
            'nom' => 'FormateurAuth',
            'prenom' => 'Test',
            'email' => $user->email,
            'user_id' => $user->id,
            'reference' => 'FORM_AUTH_' . Str::random(6),
        ]);
        $user = $user->fresh(['roles', 'formateur']);
        $otherFormateurId = $formateur->id + 9999;

        $authorizer = app(WidgetActionAuthorizer::class);

        $this->assertTrue($authorizer->canAccessRoute($user, 'realisationTaches.validerDepuisWidget', ['owner_formateur_id' => $formateur->id]));
        $this->assertTrue($authorizer->canAccessRoute($user, 'tacheAffectations.liveCodingAction', ['owner_formateur_id' => $formateur->id]));
        $this->assertTrue($authorizer->canAccessRoute($user, 'seanceFormations.cloturer', ['owner_formateur_id' => $formateur->id]));
        $this->assertTrue($authorizer->canAccessRoute($user, 'sessionFormations.setSeuilValidation'));
        $this->assertTrue($authorizer->canAccessRoute($user, 'widgetUtilisateurs.groupeDashboard.projetActif'));

        // Autre formateur propriétaire => refusé
        $this->assertFalse($authorizer->canAccessRoute($user, 'realisationTaches.validerDepuisWidget', ['owner_formateur_id' => $otherFormateurId]));
        $this->assertFalse($authorizer->canAccessRoute($user, 'tacheAffectations.liveCodingAction', ['owner_formateur_id' => $otherFormateurId]));
        $this->assertFalse($authorizer->canAccessRoute($user, 'seanceFormations.cloturer', ['owner_formateur_id' => $otherFormateurId]));

        // Mode Aperçu Apprenant => toutes les mutations bloquées
        $this->assertFalse($authorizer->canAccessRoute($user, 'realisationTaches.validerDepuisWidget', ['owner_formateur_id' => $formateur->id], true));
        $this->assertFalse($authorizer->canAccessRoute($user, 'tacheAffectations.liveCodingAction', ['owner_formateur_id' => $formateur->id], true));
        $this->assertFalse($authorizer->canAccessRoute($user, 'widgetUtilisateurs.groupeDashboard.index', [], true));
    }

    public function test_apprenant_chercheur_surveillant_and_multi_role_ui_isolation(): void
    {
        $apprenantUser = $this->createUserWithRoles([Role::APPRENANT_ROLE]);
        Apprenant::create([
            'nom' => 'ApprenantAuth',
            'prenom' => 'Test',
            'prenom_arab' => 'اسم',
            'nom_arab' => 'نسب',
            'tele_num' => '0600000011',
            'matricule' => 'MAT_APP_' . Str::random(6),
            'sexe' => 'M',
            'actif' => true,
            'user_id' => $apprenantUser->id,
            'reference' => 'APP_AUTH_' . Str::random(6),
        ]);
        $apprenantUser = $apprenantUser->fresh(['roles', 'apprenant']);

        $chercheurUser = $this->createUserWithRoles([Role::CHERCHEUR_ROLE]);
        $surveillantUser = $this->createUserWithRoles([Role::SURVEILLANT_GENERAL_ROLE]);
        $authorizer = app(WidgetActionAuthorizer::class);

        // Apprenant : autorisé sur sa propre tâche, refusé sur celle d'un autre et sur les actions formateur
        $this->assertTrue($authorizer->canAccessRoute($apprenantUser, 'realisationTaches.demanderAideRemediation', ['owner_apprenant_user_id' => $apprenantUser->id]));
        $this->assertFalse($authorizer->canAccessRoute($apprenantUser, 'realisationTaches.demanderAideRemediation', ['owner_apprenant_user_id' => $apprenantUser->id + 100]));
        $this->assertFalse($authorizer->canAccessRoute($apprenantUser, 'realisationTaches.demanderAideRemediation', ['owner_apprenant_user_id' => $apprenantUser->id], true));
        $this->assertFalse($authorizer->canAccessRoute($apprenantUser, 'realisationTaches.validerDepuisWidget'));

        // Chercheur : refusé sur CRUD non autorisés et toutes les mutations
        $this->assertFalse($authorizer->canAccessRoute($chercheurUser, 'realisationTaches.index'));
        $this->assertFalse($authorizer->canAccessRoute($chercheurUser, 'seanceFormations.index'));
        $this->assertFalse($authorizer->canAccessRoute($chercheurUser, 'seanceFormations.cloturer'));
        $this->assertFalse($authorizer->canAccessRoute($chercheurUser, 'realisationTaches.validerDepuisWidget'));

        // Surveillant général : autorisé sur séances, refusé sur validation de tâches
        $this->assertTrue($authorizer->canAccessRoute($surveillantUser, 'seanceFormations.cloturer'));
        $this->assertTrue($authorizer->canAccessRoute($surveillantUser, 'presences.index'));
        $this->assertFalse($authorizer->canAccessRoute($surveillantUser, 'realisationTaches.validerDepuisWidget'));
        $this->assertFalse($authorizer->canAccessRoute($surveillantUser, 'tacheAffectations.liveCodingAction'));

        // Multi-rôle (formateur + chercheur) basculé sur rôle actif UI "chercheur"
        $multiUser = $this->createUserWithRoles([Role::FORMATEUR_ROLE, Role::CHERCHEUR_ROLE]);
        Formateur::create([
            'matricule' => 'MAT_MULTI_' . Str::random(6),
            'nom' => 'MultiAuth',
            'prenom' => 'Test',
            'email' => $multiUser->email,
            'user_id' => $multiUser->id,
            'reference' => 'FORM_MULTI_' . Str::random(6),
        ]);
        $multiUser = $multiUser->fresh(['roles', 'formateur']);
        $this->actingAs($multiUser);

        $activeRoleService = app(ActiveRoleService::class);
        $activeRoleService->setActiveRole($multiUser, Role::CHERCHEUR_ROLE);

        $this->assertFalse($authorizer->canAccessRoute($multiUser, 'realisationTaches.validerDepuisWidget'));
        $this->assertFalse($authorizer->canAccessRoute($multiUser, 'tacheAffectations.liveCodingAction'));
        $this->assertFalse($authorizer->canAccessRoute($multiUser, 'seanceFormations.cloturer'));
        $this->assertFalse($authorizer->canAccessRoute($multiUser, 'realisationTaches.index'));
    }

    public function test_abstract_widget_prunes_unauthorized_links_and_empty_action_column_in_preview_and_readonly(): void
    {
        $chercheur = $this->createUserWithRoles([Role::CHERCHEUR_ROLE]);
        $widgetModel = new Widget([
            'reference' => 'DummyAuthTestWidget',
            'name' => 'Widget Test Auth',
            'type' => WidgetTypeEnum::TABLE,
        ]);

        $dummyWidget = new class extends AbstractWidget {
            public function defaultName(): string
            {
                return 'Widget Test Auth';
            }

            public function defaultType(): WidgetTypeEnum
            {
                return WidgetTypeEnum::TABLE;
            }

            public function defaultCrudRoute(): ?string
            {
                return $this->safeRoute('realisationTaches.index');
            }

            public function getData(User $user, ?\Modules\PkgWidgets\Models\WidgetUtilisateur $preference = null): WidgetDataResult
            {
                return WidgetDataResult::disponible([
                    'count' => 1,
                    'columns' => ['Apprenant', 'Actions'],
                    'rows' => [[
                        'Apprenant 1',
                        [
                            'type' => 'actions',
                            'items' => [
                                [
                                    'type' => 'action',
                                    'label' => 'Clôturer',
                                    'url' => route('seanceFormations.cloturer', ['id' => 1]),
                                ],
                                [
                                    'type' => 'link',
                                    'label' => 'Ouvrir tâches',
                                    'url' => route('realisationTaches.index'),
                                ],
                            ],
                        ],
                    ]],
                ]);
            }
        };

        // En mode Aperçu pour chercheur : action filtrée + lien CRUD interdit filtré + colonne Actions supprimée + pied de page "Voir tout" masqué
        $rendered = $dummyWidget->render($widgetModel, null, $chercheur, null, true);
        $html = $rendered['html'];

        $this->assertStringContainsString('Apprenant 1', $html);
        $this->assertStringNotContainsString('Clôturer', $html);
        $this->assertStringNotContainsString('Ouvrir tâches', $html);
        $this->assertStringNotContainsString('data-widget-action-url', $html);
        $this->assertStringNotContainsString('Voir tout', $html);
        $this->assertStringNotContainsString('<th>Actions</th>', $html);
    }

    public function test_custom_widget_blade_partials_hide_mutations_when_urls_are_null(): void
    {
        $summaryHtml = view('PkgWidgets::widget.types._encadrement_summaries', [
            'payload' => [
                'live_coding_summaries' => [[
                    'mode' => 'live_coding_n1',
                    'parcours_code' => 'N1',
                    'tache_affectation_id' => 10,
                    'tache_id' => 5,
                    'tache_titre' => 'Tutoriel Live Coding',
                    'projet_titre' => 'Projet Test',
                    'groupe_nom' => 'G1',
                    'progression' => 40,
                    'seuil' => 50,
                    'seuil_atteint' => false,
                    'manquants_pour_seuil' => 2,
                    'is_live_coding_task' => true,
                    'realisees_count' => 2,
                    'actives_count' => 5,
                    'is_running' => false,
                    'seuil_update_url' => null,
                    'live_coding_action_url' => null,
                ]],
            ],
            'isPreviewMode' => false,
        ])->render();

        $this->assertStringContainsString('Tutoriel Live Coding', $summaryHtml);
        $this->assertStringNotContainsString('data-seuil-url', $summaryHtml);
        $this->assertStringNotContainsString('data-lc-action-url', $summaryHtml);
        $this->assertStringNotContainsString('Lancer Live Coding', $summaryHtml);

        $headerHtml = view('PkgWidgets::widget.types._groupes_suivi_sessions_header', [
            'payload' => [
                'indicators' => [],
                'suivi_meta' => [
                    'active_steps' => [['code' => 'V1', 'titre' => 'Validation V1', 'is_obligatoire_affectation' => true]],
                    'required_step_code' => 'V1',
                    'is_global_viewer' => true,
                    'set_seuil_url' => null,
                    'propose_step_url' => null,
                    'workflow_crud_url' => null,
                ],
            ],
            'isPreviewMode' => false,
        ])->render();

        $this->assertStringNotContainsString('Mon seuil', $headerHtml);
        $this->assertStringNotContainsString('Proposer étape', $headerHtml);
    }

    public function test_backend_endpoints_reject_responsable_formation_with_403(): void
    {
        $responsable = $this->createUserWithRoles([Role::RESPONSABLE_FORMATION_ROLE]);
        $this->actingAs($responsable);

        $this->postJson(route('seanceFormations.cloturer', ['id' => 999999]))->assertStatus(403);
        $this->postJson(route('sessionFormations.setSeuilValidation'), ['etape_validation_requise' => 'V1'])->assertStatus(403);
        $this->get(route('widgetUtilisateurs.groupeDashboard.index'))->assertStatus(403);
        $this->postJson(route('widgetUtilisateurs.groupeDashboard.projetActif'), ['groupe_id' => 1, 'projet_id' => null])->assertStatus(403);
    }

    public function test_custom_role_is_100_percent_driven_by_crud_permissions_and_widget_role(): void
    {
        $customRole = Role::firstOrCreate(
            ['name' => 'coordinateur-test', 'guard_name' => 'web'],
            ['reference' => 'coordinateur-test']
        );
        $user = $this->createUserWithRoles(['coordinateur-test']);
        $authorizer = app(WidgetActionAuthorizer::class);

        // 1. Aucun droit CRUD => toutes les actions refusées (même en scope global)
        $this->assertFalse($authorizer->canAccessRoute($user, 'seanceFormations.cloturer'));
        $this->assertFalse($authorizer->canAccessRoute($user, 'tacheAffectations.liveCodingAction'));
        $this->assertFalse($authorizer->canAccessRoute($user, 'realisationTaches.validerDepuisWidget'));
        $this->assertFalse($authorizer->canAccessRoute($user, 'sessionFormations.setSeuilValidation'));

        // 2. Attribution dynamique des droits CRUD => les actions s'ouvrent immédiatement côté widget et backend
        foreach (['edit-seanceFormation', 'edit-tacheAffectation', 'edit-realisationTache', 'edit-etatRealisationTache', 'edit-sessionValidation', 'create-workflowValidationSession'] as $permName) {
            $perm = Permission::firstOrCreate(['name' => $permName, 'guard_name' => 'web'], ['reference' => $permName]);
            $customRole->givePermissionTo($perm);
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $user = $user->fresh('roles');

        $this->assertTrue($authorizer->canAccessRoute($user, 'seanceFormations.cloturer'));
        $this->assertTrue($authorizer->canAccessRoute($user, 'tacheAffectations.liveCodingAction'));
        $this->assertTrue($authorizer->canAccessRoute($user, 'tacheAffectations.updateSeuilLiveCoding'));
        $this->assertTrue($authorizer->canAccessRoute($user, 'realisationTaches.validerDepuisWidget'));
        $this->assertTrue($authorizer->canAccessRoute($user, 'sessionFormations.setSeuilValidation'));
        $this->assertTrue($authorizer->canAccessRoute($user, 'workflowValidationSessions.proposer'));

        // Vérification côté contrôleur (404 / 422 attendus car ID inexistant, mais JAMAIS 403)
        $this->actingAs($user);
        $this->assertNotSame(403, $this->postJson(route('seanceFormations.cloturer', ['id' => 999999]))->status());

        // 3. Retrait dynamique de edit-realisationTache => actions immédiatement masquées
        $customRole->revokePermissionTo('edit-realisationTache');
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $user = $user->fresh('roles');
        $this->assertFalse($authorizer->canAccessRoute($user, 'realisationTaches.validerDepuisWidget'));
        $this->assertFalse($authorizer->canAccessRoute($user, 'realisationTaches.mettreEnPauseDepuisWidget'));
        $this->assertFalse($authorizer->canAccessRoute($user, 'realisationTaches.mettreEnNonValideDepuisWidget'));

        // 4. Convergence widget_role + CRUD : affecter des widgets au rôle custom dans widget_role
        foreach (['LiveCodingTutorielWidget', 'ActiviteGroupeSeanceWidget'] as $ref) {
            $widget = Widget::where('reference', $ref)->first();
            if ($widget) {
                $widget->roles()->syncWithoutDetaching([$customRole->id]);
                $widgetClass = $ref === 'LiveCodingTutorielWidget'
                    ? LiveCodingTutorielWidget::class
                    : ActiviteGroupeSeanceWidget::class;
                $res = app($widgetClass)->getData($user);
                $this->assertNotSame(WidgetEtatEnum::ACCES_INTERDIT, $res->etat);
                $this->assertNotSame(WidgetEtatEnum::NON_CALCULABLE, $res->etat);
            }
        }
    }
}
