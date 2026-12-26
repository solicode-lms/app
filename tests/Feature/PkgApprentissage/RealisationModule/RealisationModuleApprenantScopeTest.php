<?php

namespace Tests\Feature\PkgApprentissage\RealisationModule;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Modules\Core\Models\SysColor;
use Modules\Core\Services\ActiveRoleService;
use Modules\Core\Services\MenuItemService;
use Modules\PkgApprenants\Models\Apprenant;
use Modules\PkgApprentissage\Models\EtatRealisationModule;
use Modules\PkgApprentissage\Models\RealisationModule;
use Modules\PkgApprentissage\Services\RealisationModuleService;
use Modules\PkgAutorisation\Models\Permission;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgFormation\Models\AnneeFormation;
use Modules\PkgFormation\Models\Filiere;
use Modules\PkgFormation\Models\Module;
use Tests\TestCase;

class RealisationModuleApprenantScopeTest extends TestCase
{
    use DatabaseTransactions;

    public function createApplication()
    {
        $app = parent::createApplication();

        if (
            !Schema::hasTable('realisation_modules')
            || !Schema::hasTable('apprenants')
            || !Schema::hasTable('roles')
            || !Schema::hasTable('seance_formations')
            || !Schema::hasTable('menu_items')
        ) {
            config(['database.connections.mysql.database' => env('TEST_MIGRATED_DB', 'solicode_2026')]);
            DB::purge('mysql');
        }

        return $app;
    }

    protected function setUp(): void
    {
        parent::setUp();

        if (
            !Schema::hasTable('realisation_modules')
            || !Schema::hasTable('apprenants')
            || !Schema::hasTable('roles')
            || !Schema::hasTable('seance_formations')
        ) {
            $this->markTestSkipped('Base de test non migrée pour PkgApprentissage.');
        }

        app(ActiveRoleService::class)->clearCache();
    }

    private function createApprenantAccount(string $suffix): array
    {
        $role = Role::firstOrCreate(
            ['name' => Role::APPRENANT_ROLE, 'guard_name' => 'web'],
            ['reference' => Role::APPRENANT_ROLE]
        );

        foreach (['index-realisationModule', 'show-realisationModule'] as $permName) {
            $perm = Permission::firstOrCreate(
                ['name' => $permName, 'guard_name' => 'web'],
                ['reference' => $permName]
            );
            if (!$role->hasPermissionTo($perm)) {
                $role->givePermissionTo($perm);
            }
        }

        $user = User::create([
            'name' => 'Apprenant Scope ' . $suffix,
            'email' => 'rm-scope-' . strtolower($suffix) . '@example.test',
            'password' => Hash::make('password'),
            'reference' => 'USR-RM-' . $suffix,
            'must_change_password' => false,
        ]);
        $user->assignRole($role);

        $apprenant = Apprenant::create([
            'nom' => 'Nom ' . $suffix,
            'prenom' => 'Prenom ' . $suffix,
            'nom_arab' => 'NomAr ' . $suffix,
            'prenom_arab' => 'PrenomAr ' . $suffix,
            'tele_num' => '0600000000',
            'sexe' => 'M',
            'matricule' => 'MAT-RM-' . $suffix,
            'reference' => 'APP-RM-' . $suffix,
            'user_id' => $user->id,
            'actif' => 1,
        ]);

        return [$user->fresh(['roles', 'apprenant']), $apprenant];
    }

    public function test_apprenant_only_sees_own_realisation_modules_even_with_tampered_view_state(): void
    {
        $uid = Str::upper(Str::random(6));

        if (!AnneeFormation::query()->exists()) {
            AnneeFormation::create([
                'titre' => '2025-2026',
                'date_debut' => now()->startOfYear()->toDateString(),
                'date_fin' => now()->endOfYear()->toDateString(),
                'reference' => 'AF-' . $uid,
            ]);
        }

        $sysColor = SysColor::first() ?? SysColor::create([
            'name' => 'info-' . $uid,
            'hex' => '#17a2b8',
            'reference' => 'CLR-' . $uid,
        ]);

        $filiere = Filiere::first() ?? Filiere::create([
            'code' => 'FIL-' . $uid,
            'nom' => 'Filière Test ' . $uid,
            'reference' => 'FIL-' . $uid,
        ]);

        $module = Module::first() ?? Module::create([
            'code' => 'M-' . $uid,
            'nom' => 'Module Test ' . $uid,
            'masse_horaire' => 40,
            'filiere_id' => $filiere->id,
            'isHaveUa' => false,
            'reference' => 'MOD-' . $uid,
        ]);

        $etat = EtatRealisationModule::where('code', 'TODO')->first()
            ?? EtatRealisationModule::first()
            ?? EtatRealisationModule::create([
                'ordre' => 1,
                'code' => 'TODO',
                'nom' => 'À faire',
                'sys_color_id' => $sysColor->id,
                'reference' => 'ETAT-TODO-' . $uid,
            ]);

        app(MenuItemService::class)->syncFromCode();

        [$user1, $apprenant1] = $this->createApprenantAccount('A-' . $uid);
        [$user2, $apprenant2] = $this->createApprenantAccount('B-' . $uid);

        $rm1 = RealisationModule::create([
            'module_id' => $module->id,
            'apprenant_id' => $apprenant1->id,
            'etat_realisation_module_id' => $etat->id,
            'note_cache' => 16.5,
            'reference' => 'RM-TEST-A-' . $uid,
        ]);

        $rm2 = RealisationModule::create([
            'module_id' => $module->id,
            'apprenant_id' => $apprenant2->id,
            'etat_realisation_module_id' => $etat->id,
            'note_cache' => 12.0,
            'reference' => 'RM-TEST-B-' . $uid,
        ]);

        Auth::login($user1);
        $service = app(RealisationModuleService::class);
        $scopedIds = $service->allQuery()->pluck('realisation_modules.id')->all();
        $this->assertContains($rm1->id, $scopedIds);
        $this->assertNotContains($rm2->id, $scopedIds);
        $this->assertSame(1, $service->count());

        // Même avec des filtres URL manipulés (?filters[apprenant_id] ou viewState), l'apprenant 1 ne voit que son propre module
        $indexResponse = $this->actingAs($user1)->get(route('realisationModules.index', [
            'filters' => [
                'apprenant_id' => $apprenant2->id,
            ],
            'viewState' => [
                'realisationModule.index' => [
                    'scope.realisationModule.apprenant_id' => $apprenant2->id,
                ],
            ],
        ]));
        $indexResponse->assertOk();
        $indexResponse->assertSee('realisationmodule-crud', false);
        $indexResponse->assertSee('"apprenant_id":' . $apprenant1->id, false);

        $jsonResponse = $this->actingAs($user1)->getJson(route('realisationModules.index', [
            'filters' => [
                'apprenant_id' => $apprenant2->id,
            ],
        ]));
        $jsonResponse->assertOk();
        $returnedIds = collect($jsonResponse->json('data'))->pluck('id')->all();
        $this->assertContains($rm1->id, $returnedIds);
        $this->assertNotContains($rm2->id, $returnedIds);

        // Accès direct au show() d'un autre apprenant interdit (403)
        $this->actingAs($user1)
            ->get(route('realisationModules.show', ['realisationModule' => $rm2->id]))
            ->assertForbidden();
    }
}
