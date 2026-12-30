<?php

namespace Tests\Feature\Core;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Modules\Core\App\Exceptions\BlException;
use Modules\Core\Models\SysColor;
use Modules\Core\Models\UserPackageParametre;
use Modules\Core\Services\ActiveRoleService;
use Modules\Core\Services\SessionState;
use Modules\PkgAutorisation\Models\Permission;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgFormation\Models\Formateur;
use Modules\PkgWidgets\Enums\WidgetSectionEnum;
use Modules\PkgWidgets\Enums\WidgetTypeEnum;
use Modules\PkgWidgets\Models\Widget;
use Modules\PkgWidgets\Services\WidgetUtilisateurService;
use Modules\PkgWidgets\Widgets\Planning\AbsentsJourWidget;
use Modules\PkgWidgets\Widgets\WidgetFilterContext;
use Tests\TestCase;

class ActiveRoleSwitchTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        $this->afterApplicationCreated(function () {
            if (!Schema::hasTable('user_package_parametres') || !Schema::hasTable('widgets')) {
                config(['database.connections.mysql.database' => env('TEST_MIGRATED_DB', 'solicode_2026')]);
                DB::purge('mysql');
            }
        });

        parent::setUp();

        if (!Schema::hasTable('user_package_parametres') || !Schema::hasTable('widgets')) {
            $this->markTestSkipped('Base de test non migrée pour Core / PkgWidgets.');
        }

        app(ActiveRoleService::class)->clearCache();
    }

    private function createUserWithRoles(string $suffix, array $roleNames): User
    {
        $user = User::create([
            'name' => 'Multi Role ' . $suffix,
            'email' => 'switch-' . strtolower($suffix) . '@example.test',
            'password' => Hash::make('password'),
            'reference' => 'USR-SW-' . $suffix,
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

    public function test_guest_cannot_switch_active_role(): void
    {
        $response = $this->post(route('core.active-role.switch'), [
            'role' => Role::FORMATEUR_ROLE,
        ]);

        $response->assertRedirect(route('login'));
    }

    public function test_multi_role_user_can_switch_and_reset_active_role_and_403_on_unassigned_role(): void
    {
        $uid = Str::upper(Str::random(6));
        $user = $this->createUserWithRoles($uid, [Role::ADMIN_FORMATEUR_ROLE, Role::FORMATEUR_ROLE]);

        $response = $this->actingAs($user)
            ->from('/admin')
            ->post(route('core.active-role.switch'), [
                'role' => Role::FORMATEUR_ROLE,
            ]);

        $response->assertRedirect('/admin');
        $response->assertSessionHas(ActiveRoleService::SESSION_KEY, Role::FORMATEUR_ROLE);

        $param = UserPackageParametre::where('user_id', $user->id)
            ->where('package', 'Core')
            ->first();
        $this->assertNotNull($param);
        $this->assertSame(Role::FORMATEUR_ROLE, $param->parametres['active_role'] ?? null);

        // Réinitialisation vers "Tous mes rôles"
        $resetResponse = $this->actingAs($user)
            ->from('/admin')
            ->post(route('core.active-role.switch'), [
                'role' => '',
            ]);

        $resetResponse->assertRedirect('/admin');
        $this->assertNull(session(ActiveRoleService::SESSION_KEY));
        $param->refresh();
        $this->assertNull($param->parametres['active_role'] ?? null);

        // Tentative de bascule vers un rôle non détenu -> 403
        $forbiddenResponse = $this->actingAs($user)
            ->post(route('core.active-role.switch'), [
                'role' => Role::APPRENANT_ROLE,
            ]);

        $forbiddenResponse->assertForbidden();
    }

    public function test_widget_listing_hash_and_filter_context_follow_active_role(): void
    {
        $uid = Str::upper(Str::random(6));
        $sysColor = SysColor::first() ?? SysColor::create([
            'name' => 'info',
            'hex' => '#17a2b8',
            'reference' => 'info-' . $uid,
        ]);

        $roleAdmin = Role::firstOrCreate(['name' => Role::RESPONSABLE_FORMATION_ROLE, 'guard_name' => 'web'], ['reference' => Role::RESPONSABLE_FORMATION_ROLE]);
        $roleFormateur = Role::firstOrCreate(['name' => Role::FORMATEUR_ROLE, 'guard_name' => 'web'], ['reference' => Role::FORMATEUR_ROLE]);
        $roleChercheur = Role::firstOrCreate(['name' => Role::CHERCHEUR_ROLE, 'guard_name' => 'web'], ['reference' => Role::CHERCHEUR_ROLE]);

        $widgetAdminOnly = Widget::create([
            'name' => 'Widget Admin Only ' . $uid,
            'label' => 'Admin Only',
            'type' => WidgetTypeEnum::CARD,
            'section' => WidgetSectionEnum::KPI,
            'sys_color_id' => $sysColor->id,
            'is_active' => true,
            'is_default_visible' => true,
            'ordre' => 10,
            'reference' => 'TEST-W-ADM-' . $uid,
        ]);
        $widgetAdminOnly->roles()->sync([$roleAdmin->id]);

        $widgetFormateurOnly = Widget::create([
            'name' => 'Widget Formateur Only ' . $uid,
            'label' => 'Formateur Only',
            'type' => WidgetTypeEnum::CARD,
            'section' => WidgetSectionEnum::KPI,
            'sys_color_id' => $sysColor->id,
            'is_active' => true,
            'is_default_visible' => true,
            'ordre' => 20,
            'reference' => 'TEST-W-FRM-' . $uid,
        ]);
        $widgetFormateurOnly->roles()->sync([$roleFormateur->id]);

        $user = $this->createUserWithRoles($uid, [Role::RESPONSABLE_FORMATION_ROLE, Role::FORMATEUR_ROLE, Role::CHERCHEUR_ROLE]);
        Formateur::create([
            'matricule' => 'MAT-SW-' . $uid,
            'nom' => 'Formateur',
            'prenom' => 'Switch ' . $uid,
            'user_id' => $user->id,
            'reference' => 'FRM-SW-' . $uid,
        ]);
        $user->load('formateur');

        Auth::login($user);
        $activeRoleService = app(ActiveRoleService::class);
        $widgetUtilisateurService = app(WidgetUtilisateurService::class);

        // 1. Mode Tous mes rôles : les deux widgets sont visibles + scope global
        $allKeys = $widgetUtilisateurService->resolveEntriesForUser($user)->pluck('widget_key')->all();
        $this->assertContains($widgetAdminOnly->reference, $allKeys);
        $this->assertContains($widgetFormateurOnly->reference, $allKeys);
        $this->assertSame('global', WidgetFilterContext::fromRequest($user)->roleScope);
        $hashAll = $widgetUtilisateurService->getRefreshVersionHash([], $user);

        // 2. Mode Formateur : uniquement le widget formateur + scope formateur
        $activeRoleService->setActiveRole($user, Role::FORMATEUR_ROLE);
        $formateurKeys = $widgetUtilisateurService->resolveEntriesForUser($user)->pluck('widget_key')->all();
        $this->assertNotContains($widgetAdminOnly->reference, $formateurKeys);
        $this->assertContains($widgetFormateurOnly->reference, $formateurKeys);
        $this->assertSame('formateur', WidgetFilterContext::fromRequest($user)->roleScope);
        $hashFormateur = $widgetUtilisateurService->getRefreshVersionHash([], $user);
        $this->assertNotSame($hashAll, $hashFormateur);

        // 3. Mode Chercheur : anonymisation active
        $activeRoleService->setActiveRole($user, Role::CHERCHEUR_ROLE);
        $chercheurContext = WidgetFilterContext::fromRequest($user);
        $this->assertSame('global', $chercheurContext->roleScope);
        $this->assertTrue($chercheurContext->isAnonymized);
        $this->assertFalse(WidgetFilterContext::optionsForUser($user)['canFilterApprenant']);

        // 4. AbstractWidget::canAccessDetail respecte le rôle actif (AbsentsJourWidget réservé aux rôles BDD ou defaultRoles)
        $kpiWidget = new AbsentsJourWidget();
        $widgetRow = Widget::where('reference', $kpiWidget->key())->first();
        if ($widgetRow) {
            $originalRoles = $widgetRow->roles()->pluck('roles.id')->all();
            $widgetRow->roles()->sync([$roleAdmin->id]);
            $activeRoleService->setActiveRole($user, Role::FORMATEUR_ROLE);
            $this->assertFalse($kpiWidget->canAccessDetail($user));
            $activeRoleService->setActiveRole($user, Role::RESPONSABLE_FORMATION_ROLE);
            $this->assertTrue($kpiWidget->canAccessDetail($user));
            $widgetRow->roles()->sync($originalRoles);
        }
    }

    public function test_views_render_aside_switcher_top_badge_and_scoped_left_navbar(): void
    {
        $uid = Str::upper(Str::random(6));
        $permAdmin = Permission::firstOrCreate(['name' => 'index-projet', 'guard_name' => 'web'], ['reference' => 'index-projet']);
        $permApprenant = Permission::firstOrCreate(['name' => 'index-realisationTache', 'guard_name' => 'web'], ['reference' => 'index-realisationTache']);

        $roleAdmin = Role::firstOrCreate(['name' => Role::RESPONSABLE_FORMATION_ROLE, 'guard_name' => 'web'], ['reference' => Role::RESPONSABLE_FORMATION_ROLE]);
        $roleFormateur = Role::firstOrCreate(['name' => Role::FORMATEUR_ROLE, 'guard_name' => 'web'], ['reference' => Role::FORMATEUR_ROLE]);

        $multiUser = $this->createUserWithRoles('M-' . $uid, [Role::RESPONSABLE_FORMATION_ROLE, Role::FORMATEUR_ROLE]);
        $monoUser = $this->createUserWithRoles('S-' . $uid, [Role::FORMATEUR_ROLE]);

        Auth::login($monoUser);
        $monoSwitcherHtml = view('layouts._role_switcher')->render();
        $this->assertStringNotContainsString('data-role-switcher="aside"', $monoSwitcherHtml);
        $this->assertSame('', trim(view('layouts._active_role_top_badge')->render()));

        Auth::login($multiUser);
        $activeRoleService = app(ActiveRoleService::class);

        // Mode Tous mes rôles : switcher Aside présent, badge Top absent
        $multiSwitcherHtml = view('layouts._role_switcher')->render();
        $this->assertStringContainsString('data-role-switcher="aside"', $multiSwitcherHtml);
        $this->assertStringContainsString('Tous mes rôles', $multiSwitcherHtml);
        $this->assertSame('', trim(view('layouts._active_role_top_badge')->render()));

        // Mode Formateur isolé : badge Top présent avec bouton reset
        $activeRoleService->setActiveRole($multiUser, Role::FORMATEUR_ROLE);
        $topBadgeHtml = view('layouts._active_role_top_badge')->render();
        $this->assertStringContainsString('data-role-indicator="top"', $topBadgeHtml);
        $this->assertStringContainsString('Formateur', $topBadgeHtml);

        // La barre supérieure n'affiche les liens formateur que si le rôle actif correspond
        $activeRoleService->setActiveRole($multiUser, Role::RESPONSABLE_FORMATION_ROLE);
        $topbarAdmin = $activeRoleService->withUiScope(static fn () => view('layouts.tw._topbar')->render());
        $this->assertStringNotContainsString('realisationUaPrototypes', $topbarAdmin);
        $this->assertTrue($permAdmin->exists && $permApprenant->exists);
    }

    public function test_session_state_keeps_inactive_apprenant_check_across_multi_roles(): void
    {
        $uid = Str::upper(Str::random(6));
        $user = $this->createUserWithRoles('INACT-' . $uid, [Role::FORMATEUR_ROLE, Role::APPRENANT_ROLE]);
        Auth::login($user);

        app(ActiveRoleService::class)->setActiveRole($user, Role::FORMATEUR_ROLE);

        $this->expectException(BlException::class);
        app(SessionState::class)->loadUserSessionData();
    }
}
