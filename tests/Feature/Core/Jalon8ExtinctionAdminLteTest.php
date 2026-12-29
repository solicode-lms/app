<?php

namespace Tests\Feature\Core;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Str;
use Modules\Core\Controllers\Base\Admin3Controller;
use Modules\PkgAutorisation\Models\Permission;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgPasserQcm\Controllers\PasserQcmController;
use Modules\PkgTableauBord\Controllers\ActiviteFormateurController;
use Modules\PkgTableauBord\Controllers\IndicateurDetailController;
use Tests\TestCase;

class Jalon8ExtinctionAdminLteTest extends TestCase
{
    use DatabaseTransactions;

    public function test_admin_entry_redirects_to_widget_utilisateurs_and_renders_activeui_without_izimodal(): void
    {
        $role = Role::firstOrCreate(
            ['name' => Role::FORMATEUR_ROLE, 'guard_name' => 'web'],
            ['reference' => Role::FORMATEUR_ROLE]
        );
        $uid = Str::upper(Str::random(6));
        $user = User::create([
            'name' => 'Jalon8 User ' . $uid,
            'email' => 'jalon8-' . strtolower($uid) . '@example.test',
            'password' => Hash::make('password'),
            'reference' => 'USR-J8-' . $uid,
            'must_change_password' => false,
        ]);
        $permission = Permission::firstOrCreate(
            ['name' => 'index-widgetUtilisateur', 'guard_name' => 'web'],
            ['reference' => 'index-widgetUtilisateur']
        );
        $user->assignRole($role);
        $role->givePermissionTo($permission);

        $this->actingAs($user)
            ->get('/admin')
            ->assertRedirect('/admin/tableau-de-bord');

        $dashboardResponse = $this->actingAs($user)
            ->get('/admin/tableau-de-bord')
            ->assertOk();

        $dashboardResponse->assertDontSee('.iziModal', false);
        $dashboardResponse->assertDontSee('Liste des tableau de bord', false);
        $dashboardResponse->assertSee('id="widgetutilisateur-form-modal"', false);
        $dashboardResponse->assertSee('id="widgetutilisateur-show-modal"', false);

        $crudResponse = $this->actingAs($user)
            ->get('/admin/PkgWidgets/widgetUtilisateurs')
            ->assertOk();

        $crudResponse->assertDontSee('.iziModal', false);
        $crudResponse->assertDontSee('Liste des tableau de bord', false);
        $crudResponse->assertSee('id="widgetutilisateur-form-modal"', false);
        $crudResponse->assertSee('id="widgetutilisateur-show-modal"', false);
    }

    public function test_adminlte_and_v1_crud_assets_are_deleted_and_autonomous_controllers_extend_admin3(): void
    {
        $this->assertFalse(View::exists('layouts.admin'));
        $this->assertFalse(View::exists('layouts.left-navbar'));
        $this->assertFalse(File::exists(resource_path('js/crud')));
        $this->assertFalse(File::exists(resource_path('css/admin.css')));
        $this->assertFalse(File::exists(resource_path('js/admin.js')));

        $this->assertTrue(is_subclass_of(PasserQcmController::class, Admin3Controller::class));
        $this->assertTrue(is_subclass_of(ActiviteFormateurController::class, Admin3Controller::class));
        $this->assertTrue(is_subclass_of(IndicateurDetailController::class, Admin3Controller::class));

        $passerQcmLayout = File::get(resource_path('views/layouts/passer-qcm.blade.php'));
        $this->assertStringNotContainsString('https://cdn.tailwindcss.com', $passerQcmLayout);
        $this->assertStringNotContainsString('cdn.jsdelivr.net', $passerQcmLayout);
        $this->assertStringNotContainsString('fonts.googleapis.com', $passerQcmLayout);
        $this->assertStringContainsString('resources/css/admin-tw.css', $passerQcmLayout);
    }
}
