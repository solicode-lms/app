<?php

namespace Tests\Feature\Core;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Modules\Core\Services\ActiveRoleService;
use Modules\Core\Services\GuideService;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgWidgets\Models\Widget;
use Tests\TestCase;

class GuideAideAccessTest extends TestCase
{
    use DatabaseTransactions;

    protected ActiveRoleService $activeRoleService;

    protected function setUp(): void
    {
        $this->afterApplicationCreated(function () {
            if (!Schema::hasTable('user_package_parametres') || !Schema::hasTable('roles')) {
                config(['database.connections.mysql.database' => env('TEST_MIGRATED_DB', 'solicode_2026')]);
                DB::purge('mysql');
            }
        });

        parent::setUp();

        if (!Schema::hasTable('user_package_parametres') || !Schema::hasTable('roles')) {
            $this->markTestSkipped('Base de test non migrée pour Core / PkgAutorisation.');
        }

        $this->activeRoleService = app(ActiveRoleService::class);
        $this->activeRoleService->clearCache();
    }

    private function createUserWithRoles(string $suffix, array $roleNames): User
    {
        $user = User::create([
            'name' => 'Guide User ' . $suffix,
            'email' => 'guide-' . strtolower($suffix) . '@example.test',
            'password' => Hash::make('password'),
            'reference' => 'USR-GD-' . $suffix,
            'must_change_password' => false,
        ]);

        foreach ($roleNames as $roleName) {
            $role = Role::firstOrCreate(
                ['name' => $roleName, 'guard_name' => 'web'],
                ['reference' => $roleName]
            );
            $user->assignRole($role);
        }

        return $user->fresh('roles');
    }

    public function test_guest_cannot_access_guide_endpoints(): void
    {
        $this->get(route('core.guides.index'))->assertRedirect(route('login'));
        $this->get(route('core.guides.show'))->assertRedirect(route('login'));
    }

    public function test_apprenant_and_evaluateur_have_strict_rbac(): void
    {
        $uid = Str::upper(Str::random(6));
        $apprenant = $this->createUserWithRoles('APP-' . $uid, [Role::APPRENANT_ROLE]);
        $evaluateur = $this->createUserWithRoles('EVL-' . $uid, [Role::EVALUATEUR_ROLE]);
        $noRoleUser = $this->createUserWithRoles('NONE-' . $uid, []);

        $resApp = $this->actingAs($apprenant)
            ->getJson(route('core.guides.show', ['slug' => 'apprenant']));

        $resApp->assertOk()
            ->assertJsonStructure([
                'slug',
                'title',
                'html',
                'steps',
                'toc',
                'accessibleGuides',
                'activeAnchor',
                'activeStepSlug',
                'contextLabel',
            ])
            ->assertJsonPath('slug', 'apprenant')
            ->assertJsonCount(1, 'accessibleGuides')
            ->assertJsonCount(6, 'steps');

        $this->assertStringContainsString('id="besoin-aide-libre"', $resApp->json('html'));

        foreach (['formateur', 'admin-formateur', 'surveillant-general', 'chercheur', 'admin', 'evaluateur'] as $forbiddenSlug) {
            $this->actingAs($apprenant)
                ->getJson(route('core.guides.show', ['slug' => $forbiddenSlug]))
                ->assertForbidden();
        }

        $resEvl = $this->actingAs($evaluateur)
            ->getJson(route('core.guides.show', ['slug' => 'evaluateur']));

        $resEvl->assertOk()
            ->assertJsonPath('slug', 'evaluateur')
            ->assertJsonCount(1, 'accessibleGuides')
            ->assertJsonCount(2, 'steps');

        foreach (['formateur', 'admin'] as $forbiddenSlug) {
            $this->actingAs($evaluateur)
                ->getJson(route('core.guides.show', ['slug' => $forbiddenSlug]))
                ->assertForbidden();
        }

        $this->actingAs($noRoleUser)
            ->getJson(route('core.guides.show'))
            ->assertForbidden();
    }

    public function test_formateur_can_only_access_formateur_guide(): void
    {
        $uid = Str::upper(Str::random(6));
        $formateur = $this->createUserWithRoles('FRM-' . $uid, [Role::FORMATEUR_ROLE]);

        $response = $this->actingAs($formateur)
            ->getJson(route('core.guides.show', ['slug' => 'formateur']));

        $response->assertOk()
            ->assertJsonPath('slug', 'formateur')
            ->assertJsonCount(1, 'accessibleGuides')
            ->assertJsonCount(8, 'steps');

        $this->assertStringContainsString('id="affectation-projet-groupe"', $response->json('html'));

        foreach (['admin', 'chercheur', 'apprenant', 'evaluateur'] as $forbiddenSlug) {
            $this->actingAs($formateur)
                ->getJson(route('core.guides.show', ['slug' => $forbiddenSlug]))
                ->assertForbidden();
        }
    }

    public function test_multi_role_and_contextual_json_resolution_scenarios(): void
    {
        $uid = Str::upper(Str::random(6));
        $user = $this->createUserWithRoles('MUL-' . $uid, [Role::ADMIN_FORMATEUR_ROLE, Role::FORMATEUR_ROLE]);

        // Mode "Tous mes rôles" : accès aux 2 guides + priorité écran métier
        $resAll = $this->actingAs($user)
            ->getJson(route('core.guides.show', ['slug' => 'admin-formateur']));

        $resAll->assertOk()
            ->assertJsonPath('slug', 'admin-formateur')
            ->assertJsonCount(2, 'accessibleGuides');

        $resContextual = $this->actingAs($user)
            ->getJson(route('core.guides.show', ['route' => 'realisationTaches.index']));

        $resContextual->assertOk()
            ->assertJsonPath('slug', 'formateur')
            ->assertJsonPath('activeAnchor', 'regle-non-valide-tutoriel')
            ->assertJsonPath('activeStepSlug', 'regle-non-valide-tutoriel')
            ->assertJsonCount(2, 'accessibleGuides');

        // Bascule Vue Tableau sur Tableau de bord
        $resTableView = $this->actingAs($user)
            ->getJson(route('core.guides.show', [
                'route' => 'widgetUtilisateurs.index',
                'viewType' => 'table',
            ]));

        $resTableView->assertOk()
            ->assertJsonPath('activeAnchor', 'personnaliser-tableau-bord')
            ->assertJsonPath('contextLabel', 'Tableau de bord — Personnalisation (Vue Tableau)');

        // Isolation sur le rôle formateur : admin-formateur devient 403
        $this->actingAs($user);
        $this->activeRoleService->setActiveRole($user, Role::FORMATEUR_ROLE);

        $this->actingAs($user)
            ->getJson(route('core.guides.show', ['slug' => 'admin-formateur']))
            ->assertForbidden();

        $resIsolated = $this->actingAs($user)
            ->getJson(route('core.guides.show', ['route' => 'projets.index']));

        $resIsolated->assertOk()
            ->assertJsonPath('slug', 'formateur')
            ->assertJsonPath('activeAnchor', 'affectation-projet-groupe')
            ->assertJsonPath('activeStepSlug', 'affectation-projet-groupe')
            ->assertJsonCount(1, 'accessibleGuides');
    }

    public function test_admin_and_root_can_access_all_seven_guides_widget_anchors_and_404(): void
    {
        $uid = Str::upper(Str::random(6));
        $admin = $this->createUserWithRoles('ADM-' . $uid, [Role::RESPONSABLE_FORMATION_ROLE]);
        $root = $this->createUserWithRoles('ROOT-' . $uid, ['root']);

        foreach (array_keys(GuideService::AVAILABLE_GUIDES) as $slug) {
            $this->actingAs($admin)
                ->getJson(route('core.guides.show', ['slug' => $slug]))
                ->assertOk()
                ->assertJsonPath('slug', $slug);

            $this->actingAs($root)
                ->getJson(route('core.guides.show', ['slug' => $slug]))
                ->assertOk()
                ->assertJsonPath('slug', $slug);
        }

        // Ouverture d'une ancre widget depuis le tableau de bord en tant qu'Admin
        $resWidgetAnchor = $this->actingAs($admin)
            ->getJson(route('core.guides.show', [
                'route' => 'dashboard.index',
                'anchor' => 'validation-pairs-n1',
            ]));

        $resWidgetAnchor->assertOk()
            ->assertJsonPath('slug', 'formateur')
            ->assertJsonPath('activeAnchor', 'validation-pairs-n1')
            ->assertJsonPath('activeStepSlug', 'validation-pairs-n1');

        // Résolution contextuelle sur Core::menuItem -> admin / gestion-menus
        $resMenuItems = $this->actingAs($admin)
            ->getJson(route('core.guides.show', [
                'route' => 'menuItems.index',
            ]));

        $resMenuItems->assertOk()
            ->assertJsonPath('slug', 'admin')
            ->assertJsonPath('activeAnchor', 'gestion-menus')
            ->assertJsonPath('activeStepSlug', 'gestion-menus');

        $this->actingAs($admin)
            ->getJson(route('core.guides.show', ['slug' => 'guide-inexistant']))
            ->assertNotFound();

        $this->actingAs($admin)
            ->get(route('core.guides.index'))
            ->assertOk()
            ->assertSee('Guide Pilotage')
            ->assertSee('Workflow')
            ->assertSee('data-guide-mode="single"', false)
            ->assertSee('solilms-guide-workspace', false)
            ->assertSee('enhanceSoliLmsGuideCards', false);
    }

    public function test_layouts_components_and_literacy_box_render_guide_aide_controls(): void
    {
        $uid = Str::upper(Str::random(6));
        $formateur = $this->createUserWithRoles('LAY-FRM-' . $uid, [Role::FORMATEUR_ROLE]);
        $apprenant = $this->createUserWithRoles('LAY-APP-' . $uid, [Role::APPRENANT_ROLE]);
        $evaluateur = $this->createUserWithRoles('LAY-EV-' . $uid, [Role::EVALUATEUR_ROLE]);
        $noRoleUser = $this->createUserWithRoles('LAY-NO-' . $uid, []);

        Auth::login($formateur);
        $htmlV3 = $this->activeRoleService->withUiScope(static fn () => view('layouts.admin-tw')->render());
        $this->assertStringContainsString('data-guide-button="navbar"', $htmlV3);
        $this->assertStringContainsString('<i class="far fa-question-circle"></i>', $htmlV3);
        $this->assertStringContainsString('aria-label="Aide"', $htmlV3);
        $this->assertStringNotContainsString('<span>Aide</span>', $htmlV3);
        $this->assertStringContainsString('aui-guide-modal', $htmlV3);
        $this->assertStringContainsString('aui-guide-fullpage-link', $htmlV3);
        $this->assertStringContainsString('aui-guide-prev-step', $htmlV3);
        $this->assertStringContainsString('aui-guide-next-step', $htmlV3);
        $this->assertStringContainsString('aui-guide-mode-toggle', $htmlV3);
        $this->assertStringNotContainsString('/admin/guides/show/', $htmlV3);
        $this->assertStringContainsString('solilms-guide-cards-grid', $htmlV3);
        $this->assertStringContainsString('window.enhanceSoliLmsGuideCards', $htmlV3);
        $this->assertStringContainsString('window.openSoliLmsGuide', $htmlV3);

        // Évaluateur voit le bouton ? avec son propre guide
        Auth::login($evaluateur);
        $htmlEvaluateur = $this->activeRoleService->withUiScope(static fn () => view('layouts.admin-tw')->render());
        $this->assertStringContainsString('data-guide-button="navbar"', $htmlEvaluateur);
        $this->assertStringContainsString('data-guide-slug="evaluateur"', $htmlEvaluateur);

        // Composant inline migré ActiveUI (zéro classe Bootstrap)
        Auth::login($formateur);
        $formateurBtn = Blade::render('<x-guide-aide-button guide="formateur" section="affectation-projet-groupe" />');
        $this->assertStringContainsString('data-guide-slug="formateur"', $formateurBtn);
        $this->assertStringContainsString('data-guide-section="affectation-projet-groupe"', $formateurBtn);
        $this->assertStringContainsString('aui-btn', $formateurBtn);
        $this->assertStringNotContainsString('btn-outline-info', $formateurBtn);
        $this->assertStringContainsString('<i class="far fa-question-circle"></i>', $formateurBtn);
        $this->assertStringContainsString('aria-label="Aide"', $formateurBtn);
        $this->assertStringContainsString('title="Aide"', $formateurBtn);
        $this->assertStringNotContainsString('<span>Aide</span>', $formateurBtn);

        // Variante bouton avec libellé (ActiveUI)
        $guideButton = Blade::render('<x-guide-aide-button variant="button" label="Guide utilisateur" />');
        $this->assertStringContainsString('aui-btn-soft', $guideButton);
        $this->assertStringContainsString('<span>Guide utilisateur</span>', $guideButton);

        // Aucun bouton Guide utilisateur custom dans les CRUD métier
        foreach ([
            base_path('modules/PkgCreationProjet/resources/views/projet/custom/_secondary_actions.blade.php'),
            base_path('modules/PkgRealisationProjets/resources/views/affectationProjet/custom/_secondary_actions.blade.php'),
            base_path('modules/PkgRealisationProjets/resources/views/livrablesRealisation/custom/_secondary_actions.blade.php'),
            base_path('modules/PkgRealisationProjets/resources/views/realisationProjet/custom/_secondary_actions.blade.php'),
        ] as $crudSecondaryPath) {
            $this->assertFileDoesNotExist($crudSecondaryPath);
        }

        Auth::login($apprenant);
        $hiddenBtn = Blade::render('<x-guide-aide-button guide="formateur" section="affectation-projet-groupe" />');
        $this->assertSame('', trim($hiddenBtn));

        // Utilisateur sans rôle : bouton et modale masqués dans le layout
        Auth::login($noRoleUser);
        $htmlNoRole = $this->activeRoleService->withUiScope(static fn () => view('layouts.admin-tw')->render());
        $this->assertStringNotContainsString('data-guide-button="navbar"', $htmlNoRole);
        $this->assertStringNotContainsString('aui-guide-modal', $htmlNoRole);

        // _literacy_box : Ancre guide cliquable
        $literacyHtml = view('PkgWidgets::widget.types._literacy_box', [
            'widget' => new Widget(['reference' => 'ActiviteGroupeSeanceWidget', 'name' => 'Test']),
            'widgetSlug' => 'activite-groupe-seance',
            'guideAnchor' => 'suivi-accompagnement-vs-besoin-aide',
        ])->render();

        $this->assertStringContainsString('data-widget-guide-anchor-btn="1"', $literacyHtml);
        $this->assertStringContainsString('#suivi-accompagnement-vs-besoin-aide', $literacyHtml);
        $this->assertStringContainsString('openSoliLmsGuide', $literacyHtml);
    }
}
