<?php

namespace Tests\Feature\Core;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Modules\Core\Services\ActiveRoleService;
use Modules\PkgAutorisation\Models\Permission;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Tests\TestCase;

class HomeEntryAndBrandingTest extends TestCase
{
    use DatabaseTransactions;

    private function createFormateurWithDashboardAccess(): User
    {
        $role = Role::firstOrCreate(
            ['name' => Role::FORMATEUR_ROLE, 'guard_name' => 'web'],
            ['reference' => Role::FORMATEUR_ROLE]
        );
        $permission = Permission::firstOrCreate(
            ['name' => 'index-widgetUtilisateur', 'guard_name' => 'web'],
            ['reference' => 'index-widgetUtilisateur']
        );
        if (!$role->hasPermissionTo($permission)) {
            $role->givePermissionTo($permission);
        }

        $uid = Str::upper(Str::random(6));
        $user = User::create([
            'name' => 'Entry User ' . $uid,
            'email' => 'entry-' . strtolower($uid) . '@example.test',
            'password' => Hash::make('password'),
            'reference' => 'USR-ENT-' . $uid,
            'must_change_password' => false,
        ]);
        $user->assignRole($role);

        return $user->fresh('roles');
    }

    public function test_root_entry_redirects_guest_and_authenticated_user_toward_dashboard(): void
    {
        $this->get('/')
            ->assertRedirect('/admin');

        if (!Schema::hasTable('roles') || !Schema::hasTable('users')) {
            $this->markTestSkipped('Base de test non migrée pour Core / PkgAutorisation.');
        }

        $user = $this->createFormateurWithDashboardAccess();

        $this->actingAs($user)
            ->get('/')
            ->assertRedirect('/admin');

        $this->actingAs($user)
            ->followingRedirects()
            ->get('/')
            ->assertOk()
            ->assertSee('id="widgetutilisateur-crud"', false);
    }

    public function test_public_home_page_is_accessible_for_guests_and_authenticated_users_with_soli_lms_branding(): void
    {
        $guestResponse = $this->get(route('public.home'))
            ->assertOk();

        $guestResponse->assertSee('Soli LMS', false);
        $guestResponse->assertSee('Instance Active LMS', false);
        $guestResponse->assertSee('images/logo.png', false);
        $guestResponse->assertSee('Se connecter', false);

        if (!Schema::hasTable('roles') || !Schema::hasTable('users')) {
            return;
        }

        $user = $this->createFormateurWithDashboardAccess();

        $authResponse = $this->actingAs($user)
            ->get(route('public.home'))
            ->assertOk();

        $authResponse->assertSee('Soli LMS', false);
        $authResponse->assertSee('Mon espace', false);
    }

    public function test_admin_topbar_has_public_site_link_and_layouts_preserve_soli_lms_branding(): void
    {
        $loginResponse = $this->get(route('login'))->assertOk();
        $loginResponse->assertSee('Soli', false);
        $loginResponse->assertSee('LMS', false);
        $loginResponse->assertSee('images/logo.png', false);
        $loginResponse->assertSee('Instance Active LMS', false);
        $loginResponse->assertSee(route('public.home'), false);

        if (!Schema::hasTable('roles') || !Schema::hasTable('users')) {
            $this->markTestSkipped('Base de test non migrée pour Core / PkgAutorisation.');
        }

        $user = $this->createFormateurWithDashboardAccess();
        Auth::login($user);

        $topbarHtml = view('layouts.tw._topbar')->render();
        $this->assertStringContainsString(route('public.home'), $topbarHtml);
        $this->assertStringContainsString('Site public', $topbarHtml);
        $this->assertStringContainsString("borderColor: \$store.activeUi.theme === 'dark'", $topbarHtml);

        $sidebarHtml = app(ActiveRoleService::class)->withUiScope(
            static fn () => view('layouts.tw._sidebar')->render()
        );
        $this->assertStringContainsString('Soli LMS', $sidebarHtml);
        $this->assertStringContainsString('Active LMS', $sidebarHtml);
        $this->assertStringContainsString('images/logo.png', $sidebarHtml);

        $dashboardResponse = $this->actingAs($user)
            ->get('/admin/tableau-de-bord')
            ->assertOk();

        $dashboardResponse->assertSee('Soli LMS', false);
        $dashboardResponse->assertSee('Instance Active LMS', false);
        $dashboardResponse->assertSee('images/logo.png', false);
        $dashboardResponse->assertSee(route('public.home'), false);
        $dashboardResponse->assertSee('<title>Tableau de bord — Soli LMS · Active LMS</title>', false);
        $dashboardResponse->assertDontSee('Liste des tableau de bord', false);

        $crudJson = $this->actingAs($user)
            ->getJson('/admin/PkgWidgets/widgetUtilisateurs')
            ->assertOk()
            ->assertJsonPath('viewType', 'table');
        $this->assertSame('table', $crudJson->json('viewType'));

        $crudHtml = $this->actingAs($user)
            ->get('/admin/PkgWidgets/widgetUtilisateurs')
            ->assertOk();
        $crudHtml->assertDontSee('Liste des tableau de bord', false);
    }
}
