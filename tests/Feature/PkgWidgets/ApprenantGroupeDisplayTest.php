<?php

namespace Tests\Feature\PkgWidgets;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Modules\Core\Services\ActiveRoleService;
use Modules\PkgApprenants\Models\Apprenant;
use Modules\PkgApprenants\Models\Groupe;
use Modules\PkgAutorisation\Models\Permission;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgFormation\Models\AnneeFormation;
use Modules\PkgFormation\Models\Filiere;
use Modules\PkgWidgets\Services\GroupeDashboardConfigService;
use Tests\TestCase;

class ApprenantGroupeDisplayTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        if (!Schema::hasTable('groupes') || !Schema::hasTable('apprenants') || !Schema::hasTable('roles')) {
            $this->markTestSkipped('Tables groupes, apprenants ou roles non migrées.');
        }

        app(ActiveRoleService::class)->clearCache();
    }

    public function test_apprenant_sees_groupe_name_in_sidebar_menu_and_dashboard_header(): void
    {
        $uid = Str::upper(Str::random(5));
        $appRole = Role::firstOrCreate(
            ['name' => Role::APPRENANT_ROLE, 'guard_name' => 'web'],
            ['reference' => Role::APPRENANT_ROLE]
        );
        $perm = Permission::firstOrCreate(
            ['name' => 'index-widgetUtilisateur', 'guard_name' => 'web'],
            ['reference' => 'index-widgetUtilisateur']
        );
        if (!$appRole->hasPermissionTo($perm)) {
            $appRole->givePermissionTo($perm);
        }

        $appUser = User::create([
            'name' => 'Apprenant Groupe ' . $uid,
            'email' => 'app-grp-' . strtolower($uid) . '@example.test',
            'password' => Hash::make('password'),
            'reference' => 'USR-AGRP-' . $uid,
            'must_change_password' => false,
        ]);
        $appUser->assignRole($appRole);

        $annee = AnneeFormation::first() ?? AnneeFormation::create([
            'titre' => '2026-2027-' . $uid,
            'date_debut' => '2026-09-01',
            'date_fin' => '2027-07-01',
            'reference' => 'ANN-GRP-' . $uid,
        ]);
        $filiere = Filiere::first() ?? Filiere::create([
            'code' => 'FL-' . $uid,
            'nom' => 'Filière ' . $uid,
            'reference' => 'FL-GRP-' . $uid,
        ]);
        $groupe = Groupe::create([
            'code' => 'DW-' . $uid,
            'nom' => 'Développement Web ' . $uid,
            'filiere_id' => $filiere->id,
            'annee_formation_id' => $annee->id,
            'reference' => 'GRP-DISP-' . $uid,
        ]);

        $apprenant = Apprenant::create([
            'nom' => 'Test',
            'prenom' => $uid,
            'nom_arab' => 'تجربة',
            'prenom_arab' => $uid,
            'tele_num' => '0600000000',
            'sexe' => 'M',
            'matricule' => 'MAT-AG-' . $uid,
            'reference' => 'APP-AG-' . $uid,
            'actif' => true,
            'user_id' => $appUser->id,
        ]);
        $apprenant->groupes()->sync([$groupe->id]);

        $expectedLabel = "Développement Web {$uid} (DW-{$uid})";
        $resolved = app(GroupeDashboardConfigService::class)->resolveApprenantGroupeLabel($appUser->fresh(['roles', 'apprenant']));
        $this->assertSame($expectedLabel, $resolved);

        Auth::login($appUser);
        $sidebarHtml = app(ActiveRoleService::class)->withUiScope(
            static fn () => view('layouts.tw._sidebar')->render()
        );
        $this->assertStringContainsString('data-sidebar-apprenant-groupe="1"', $sidebarHtml);
        $this->assertStringContainsString($expectedLabel, $sidebarHtml);

        $dashboardResponse = $this->actingAs($appUser)
            ->get('/admin/PkgWidgets/widgetUtilisateurs')
            ->assertOk();

        $dashboardResponse->assertSee('data-dashboard-apprenant-groupe="1"', false);
        $dashboardResponse->assertSee($expectedLabel, false);
    }

    public function test_formateur_does_not_display_apprenant_groupe_badge(): void
    {
        $uid = Str::upper(Str::random(5));
        $formRole = Role::firstOrCreate(
            ['name' => Role::FORMATEUR_ROLE, 'guard_name' => 'web'],
            ['reference' => Role::FORMATEUR_ROLE]
        );
        $formUser = User::create([
            'name' => 'Formateur Sans Badge ' . $uid,
            'email' => 'frm-nobadge-' . strtolower($uid) . '@example.test',
            'password' => Hash::make('password'),
            'reference' => 'USR-FNB-' . $uid,
            'must_change_password' => false,
        ]);
        $formUser->assignRole($formRole);

        $this->assertNull(
            app(GroupeDashboardConfigService::class)->resolveApprenantGroupeLabel($formUser->fresh('roles'))
        );

        Auth::login($formUser);
        $sidebarHtml = app(ActiveRoleService::class)->withUiScope(
            static fn () => view('layouts.tw._sidebar')->render()
        );
        $this->assertStringNotContainsString('data-sidebar-apprenant-groupe="1"', $sidebarHtml);
    }
}
