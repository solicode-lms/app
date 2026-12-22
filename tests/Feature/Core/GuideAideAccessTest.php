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

    public function test_apprenant_can_only_access_apprenant_guide(): void
    {
        $uid = Str::upper(Str::random(6));
        $apprenant = $this->createUserWithRoles('APP-' . $uid, [Role::APPRENANT_ROLE]);

        $response = $this->actingAs($apprenant)
            ->getJson(route('core.guides.show', ['slug' => 'apprenant']));

        $response->assertOk()
            ->assertJsonStructure(['slug', 'title', 'html', 'toc', 'accessibleGuides', 'activeAnchor'])
            ->assertJsonPath('slug', 'apprenant')
            ->assertJsonCount(1, 'accessibleGuides');

        $this->assertStringContainsString('id="besoin-aide-libre"', $response->json('html'));

        foreach (['formateur', 'admin-formateur', 'surveillant-general', 'chercheur', 'admin'] as $forbiddenSlug) {
            $this->actingAs($apprenant)
                ->getJson(route('core.guides.show', ['slug' => $forbiddenSlug]))
                ->assertForbidden();
        }
    }

    public function test_formateur_can_only_access_formateur_guide(): void
    {
        $uid = Str::upper(Str::random(6));
        $formateur = $this->createUserWithRoles('FRM-' . $uid, [Role::FORMATEUR_ROLE]);

        $response = $this->actingAs($formateur)
            ->getJson(route('core.guides.show', ['slug' => 'formateur']));

        $response->assertOk()
            ->assertJsonPath('slug', 'formateur')
            ->assertJsonCount(1, 'accessibleGuides');

        $this->assertStringContainsString('id="affectation-projet-groupe"', $response->json('html'));

        foreach (['admin', 'chercheur', 'apprenant'] as $forbiddenSlug) {
            $this->actingAs($formateur)
                ->getJson(route('core.guides.show', ['slug' => $forbiddenSlug]))
                ->assertForbidden();
        }
    }

    public function test_multi_role_user_respects_active_role_isolation(): void
    {
        $uid = Str::upper(Str::random(6));
        $user = $this->createUserWithRoles('MUL-' . $uid, [Role::ADMIN_FORMATEUR_ROLE, Role::FORMATEUR_ROLE]);

        // Mode "Tous mes rôles" : accès aux 2 guides
        $resAll = $this->actingAs($user)
            ->getJson(route('core.guides.show', ['slug' => 'admin-formateur']));

        $resAll->assertOk()
            ->assertJsonPath('slug', 'admin-formateur')
            ->assertJsonCount(2, 'accessibleGuides');

        $this->actingAs($user)
            ->getJson(route('core.guides.show', ['slug' => 'formateur']))
            ->assertOk();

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
            ->assertJsonCount(1, 'accessibleGuides');
    }

    public function test_admin_and_root_can_access_all_guides_and_unknown_slug_returns_404(): void
    {
        $uid = Str::upper(Str::random(6));
        $admin = $this->createUserWithRoles('ADM-' . $uid, [Role::ADMIN_ROLE]);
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

        $this->actingAs($admin)
            ->getJson(route('core.guides.show', ['slug' => 'guide-inexistant']))
            ->assertNotFound();

        $this->actingAs($admin)
            ->get(route('core.guides.index'))
            ->assertOk()
            ->assertSee('Guide Pilotage');
    }

    public function test_layouts_components_and_literacy_box_render_guide_aide_controls(): void
    {
        $uid = Str::upper(Str::random(6));
        $formateur = $this->createUserWithRoles('LAY-FRM-' . $uid, [Role::FORMATEUR_ROLE]);
        $apprenant = $this->createUserWithRoles('LAY-APP-' . $uid, [Role::APPRENANT_ROLE]);
        $evaluateur = $this->createUserWithRoles('LAY-EV-' . $uid, [Role::EVALUATEUR_ROLE]);

        Auth::login($formateur);
        $htmlV3 = $this->activeRoleService->withUiScope(static fn () => view('layouts.admin-v3')->render());
        $this->assertStringContainsString('data-guide-button="navbar"', $htmlV3);
        $this->assertStringContainsString('id="gapp-guide-modal"', $htmlV3);
        $this->assertStringContainsString('window.openSoliLmsGuide', $htmlV3);

        $htmlV1 = $this->activeRoleService->withUiScope(static fn () => view('layouts.admin', [
            'contextState' => [],
            'sessionState' => [],
            'viewState' => [],
            'unreadNotificationCount' => 0,
        ])->render());
        $this->assertStringContainsString('data-guide-button="navbar"', $htmlV1);
        $this->assertStringContainsString('id="gapp-guide-modal"', $htmlV1);

        // Composant inline avec section explicite visible pour formateur mais masqué pour apprenant
        $formateurBtn = Blade::render('<x-guide-aide-button guide="formateur" section="affectation-projet-groupe" />');
        $this->assertStringContainsString('data-guide-slug="formateur"', $formateurBtn);
        $this->assertStringContainsString('data-guide-section="affectation-projet-groupe"', $formateurBtn);

        Auth::login($apprenant);
        $hiddenBtn = Blade::render('<x-guide-aide-button guide="formateur" section="affectation-projet-groupe" />');
        $this->assertSame('', trim($hiddenBtn));

        // Utilisateur sans guide (evaluateur seul) : bouton et modale masqués dans le layout
        Auth::login($evaluateur);
        $htmlEvaluateur = $this->activeRoleService->withUiScope(static fn () => view('layouts.admin-v3')->render());
        $this->assertStringNotContainsString('data-guide-button="navbar"', $htmlEvaluateur);
        $this->assertStringNotContainsString('id="gapp-guide-modal"', $htmlEvaluateur);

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
