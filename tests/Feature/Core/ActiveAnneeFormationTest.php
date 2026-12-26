<?php

namespace Tests\Feature\Core;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Modules\Core\Models\BaseModel;
use Modules\Core\Models\UserPackageParametre;
use Modules\Core\Services\ActiveAnneeFormationService;
use Modules\Core\Services\Base3Service;
use Modules\PkgApprenants\Models\Apprenant;
use Modules\PkgApprenants\Models\Groupe;
use Modules\PkgApprenants\Services\GroupeService;
use Modules\PkgAutorisation\Models\Permission;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgFormation\Models\AnneeFormation;
use Modules\PkgFormation\Models\Filiere;
use Tests\TestCase;

class ActiveAnneeFormationTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        $this->afterApplicationCreated(function (): void {
            if (!Schema::hasTable('user_package_parametres') || !Schema::hasTable('annee_formations')) {
                config(['database.connections.mysql.database' => env('TEST_MIGRATED_DB', 'solicode_2026')]);
                DB::purge('mysql');
            }
        });

        parent::setUp();

        if (!Schema::hasTable('user_package_parametres') || !Schema::hasTable('annee_formations')) {
            $this->markTestSkipped('Base de test non migrée pour Core / AnneeFormation.');
        }

        ActiveAnneeFormationService::clearCache();
    }

    private function createUserWithRole(string $suffix, string $roleName): User
    {
        $user = User::create([
            'name' => 'Annee User ' . $suffix,
            'email' => 'annee-' . strtolower($suffix) . '@example.test',
            'password' => Hash::make('password'),
            'reference' => 'USR-ANN-' . $suffix,
            'must_change_password' => false,
        ]);

        $role = Role::firstOrCreate(
            ['name' => $roleName, 'guard_name' => 'web'],
            ['reference' => $roleName]
        );
        $user->assignRole($role);

        return $user->fresh('roles');
    }

    private function createAnnee(string $ref, string $debut, string $fin): AnneeFormation
    {
        return AnneeFormation::create([
            'titre' => 'Année ' . $ref,
            'date_debut' => $debut,
            'date_fin' => $fin,
            'reference' => $ref,
        ]);
    }

    public function test_guest_cannot_switch_active_annee_formation(): void
    {
        $annee = $this->createAnnee('2091-2092', '2091-09-01', '2092-07-01');

        $response = $this->post(route('core.active-annee-formation.switch'), [
            'annee_formation_id' => $annee->id,
        ]);

        $response->assertRedirect(route('login'));
    }

    public function test_authenticated_apprenant_can_switch_active_annee_and_persist_in_db_and_session(): void
    {
        $uid = Str::upper(Str::random(6));
        $user = $this->createUserWithRole($uid, Role::APPRENANT_ROLE);
        $annee1 = $this->createAnnee('2081-' . $uid, '2081-09-01', '2082-07-01');
        $annee2 = $this->createAnnee('2082-' . $uid, '2082-09-01', '2083-07-01');

        $response = $this->actingAs($user)
            ->from('/admin')
            ->post(route('core.active-annee-formation.switch'), [
                'annee_formation_id' => $annee1->id,
            ]);

        $response->assertRedirect('/admin');
        $response->assertSessionHas(ActiveAnneeFormationService::SESSION_KEY_ID, $annee1->id);

        $param = UserPackageParametre::where('user_id', $user->id)
            ->where('package', 'Core')
            ->first();
        $this->assertNotNull($param);
        $this->assertSame($annee1->id, (int) ($param->parametres['active_annee_formation_id'] ?? 0));

        // Bascule JSON vers annee2
        $jsonResp = $this->actingAs($user)
            ->postJson(route('core.active-annee-formation.switch'), [
                'annee_formation_id' => $annee2->id,
            ]);

        $jsonResp->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('active_annee_formation.id', $annee2->id);
        $this->assertSame($annee2->id, ActiveAnneeFormationService::resolveActiveId($user));
    }

    public function test_get_active_annee_does_not_create_phantom_row_and_without_scope_is_reentrant(): void
    {
        $uid = Str::upper(Str::random(6));
        $user = $this->createUserWithRole($uid, Role::ADMIN_ROLE);
        $countBefore = AnneeFormation::count();

        $service = app(ActiveAnneeFormationService::class);
        $resolved = $service->getActiveAnneeFormation($user);

        $this->assertSame($countBefore, AnneeFormation::count());
        $this->assertFalse(ActiveAnneeFormationService::isScopeSuspended());

        ActiveAnneeFormationService::withoutSystemContextScope(function () use ($resolved): void {
            $this->assertTrue(ActiveAnneeFormationService::isScopeSuspended());
            $this->assertNull(ActiveAnneeFormationService::resolveActiveId());

            ActiveAnneeFormationService::withoutSystemContextScope(function (): void {
                $this->assertTrue(ActiveAnneeFormationService::isScopeSuspended());
            });

            $this->assertTrue(ActiveAnneeFormationService::isScopeSuspended());
            $this->assertTrue($resolved === null || $resolved instanceof AnneeFormation);
        });

        $this->assertFalse(ActiveAnneeFormationService::isScopeSuspended());
    }

    public function test_base3_service_filters_forces_create_and_protects_immutable_update_by_active_annee(): void
    {
        $uid = Str::upper(Str::random(6));
        $admin = $this->createUserWithRole($uid, Role::ADMIN_ROLE);
        $anneeA = $this->createAnnee('2083-' . $uid, '2083-09-01', '2084-07-01');
        $anneeB = $this->createAnnee('2084-' . $uid, '2084-09-01', '2085-07-01');

        $filiere = Filiere::create([
            'code' => 'FL-' . $uid,
            'nom' => 'Filière ' . $uid,
            'reference' => 'FL-' . $uid,
        ]);

        $groupeA = ActiveAnneeFormationService::withoutSystemContextScope(fn () => Groupe::create([
            'code' => 'G-' . $uid,
            'nom' => 'Groupe A',
            'filiere_id' => $filiere->id,
            'annee_formation_id' => $anneeA->id,
            'reference' => 'G-' . $uid . '-' . $anneeA->reference,
        ]));

        $groupeB = ActiveAnneeFormationService::withoutSystemContextScope(fn () => Groupe::create([
            'code' => 'G-' . $uid,
            'nom' => 'Groupe B',
            'filiere_id' => $filiere->id,
            'annee_formation_id' => $anneeB->id,
            'reference' => 'G-' . $uid . '-' . $anneeB->reference,
        ]));

        $this->actingAs($admin);
        $anneeService = app(ActiveAnneeFormationService::class);
        $anneeService->setActiveAnneeFormation($admin, $anneeA->id);

        $groupeService = app(GroupeService::class);

        $listA = $groupeService->all()->pluck('id')->all();
        $selectA = $groupeService->allForSelect()->pluck('id')->all();
        $pageA = $groupeService->paginateStateless([], 50)->getCollection()->pluck('id')->all();

        $this->assertContains($groupeA->id, $listA);
        $this->assertNotContains($groupeB->id, $listA);
        $this->assertContains($groupeA->id, $selectA);
        $this->assertNotContains($groupeB->id, $selectA);
        $this->assertContains($groupeA->id, $pageA);
        $this->assertNotContains($groupeB->id, $pageA);

        // Bascule sur l'année B : seuls les groupes de l'année B sont retournés
        $anneeService->setActiveAnneeFormation($admin, $anneeB->id);
        $listB = $groupeService->all()->pluck('id')->all();
        $this->assertContains($groupeB->id, $listB);
        $this->assertNotContains($groupeA->id, $listB);

        // Création force l'année active (B) même si le client envoie anneeA
        $created = $groupeService->create([
            'code' => 'NEW-' . $uid,
            'nom' => 'Nouveau Groupe',
            'filiere_id' => $filiere->id,
            'annee_formation_id' => $anneeA->id,
        ]);
        $this->assertSame($anneeB->id, (int) $created->annee_formation_id);

        // Mise à jour ignore toute modification client sur annee_formation_id
        $groupeService->update($created->id, [
            'nom' => 'Nouveau Groupe Modifié',
            'annee_formation_id' => $anneeA->id,
        ]);
        $created->refresh();
        $this->assertSame('Nouveau Groupe Modifié', $created->nom);
        $this->assertSame($anneeB->id, (int) $created->annee_formation_id);

        $groupeService->updateOnlyExistanteAttribute($created->id, [
            'nom' => 'Groupe Inline',
            'annee_formation_id' => $anneeA->id,
        ]);
        $created->refresh();
        $this->assertSame('Groupe Inline', $created->nom);
        $this->assertSame($anneeB->id, (int) $created->annee_formation_id);
    }

    public function test_base3_service_supports_explicit_relation_path_system_context_scope(): void
    {
        $uid = Str::upper(Str::random(6));
        $admin = $this->createUserWithRole($uid, Role::ADMIN_ROLE);
        $anneeA = $this->createAnnee('2085-' . $uid, '2085-09-01', '2086-07-01');
        $anneeB = $this->createAnnee('2086-' . $uid, '2086-09-01', '2087-07-01');

        $filiere = Filiere::create([
            'code' => 'FREL-' . $uid,
            'nom' => 'Filière Rel ' . $uid,
            'reference' => 'FREL-' . $uid,
        ]);
        $groupeA = Groupe::create([
            'code' => 'GA-' . $uid,
            'nom' => 'GA',
            'filiere_id' => $filiere->id,
            'annee_formation_id' => $anneeA->id,
            'reference' => 'GA-' . $uid . '-' . $anneeA->reference,
        ]);
        $groupeB = Groupe::create([
            'code' => 'GB-' . $uid,
            'nom' => 'GB',
            'filiere_id' => $filiere->id,
            'annee_formation_id' => $anneeB->id,
            'reference' => 'GB-' . $uid . '-' . $anneeB->reference,
        ]);

        $appA = Apprenant::create([
            'nom' => 'Alpha',
            'prenom' => 'One',
            'nom_arab' => 'ألفا',
            'prenom_arab' => 'واحد',
            'tele_num' => '0600000001',
            'sexe' => 'M',
            'matricule' => 'MAT-REL-A-' . $uid,
            'reference' => 'MAT-REL-A-' . $uid,
            'actif' => true,
        ]);
        $appA->groupes()->sync([$groupeA->id]);

        $appB = Apprenant::create([
            'nom' => 'Beta',
            'prenom' => 'Two',
            'nom_arab' => 'بيتا',
            'prenom_arab' => 'اثنان',
            'tele_num' => '0600000002',
            'sexe' => 'F',
            'matricule' => 'MAT-REL-B-' . $uid,
            'reference' => 'MAT-REL-B-' . $uid,
            'actif' => true,
        ]);
        $appB->groupes()->sync([$groupeB->id]);

        $scopedModel = new Apprenant();
        $scopedModel->systemContextScopes = [[
            'key' => 'annee_formation',
            'column' => 'annee_formation_id',
            'relationPath' => 'groupes',
            'resolver' => ActiveAnneeFormationService::class . '::resolveActiveId',
            'autoFilter' => true,
            'autoAssignOnCreate' => false,
            'immutableOnUpdate' => false,
            'hideInFilters' => true,
            'hideInForm' => false,
        ]];
        $scopedService = new class($scopedModel) extends Base3Service {
            public function __construct(BaseModel $model)
            {
                parent::__construct($model);
            }
        };

        $this->actingAs($admin);
        app(ActiveAnneeFormationService::class)->setActiveAnneeFormation($admin, $anneeA->id);

        $ids = $scopedService->all()->pluck('id')->all();
        $this->assertContains($appA->id, $ids);
        $this->assertNotContains($appB->id, $ids);
    }

    public function test_topbar_renders_annee_formation_selector_with_active_year(): void
    {
        $uid = Str::upper(Str::random(6));
        $user = $this->createUserWithRole($uid, Role::ADMIN_ROLE);
        $perm = Permission::firstOrCreate(
            ['name' => 'index-groupe', 'guard_name' => 'web'],
            ['reference' => 'index-groupe']
        );
        $user->givePermissionTo($perm);

        $annee = $this->createAnnee('2087-' . $uid, '2087-09-01', '2088-07-01');
        $this->actingAs($user);
        app(ActiveAnneeFormationService::class)->setActiveAnneeFormation($user, $annee->id);

        $html = view('layouts.tw._topbar')->render();

        $this->assertStringContainsString('data-aui-annee-selector', $html);
        $this->assertStringContainsString('2087-' . $uid, $html);
        $this->assertStringContainsString(route('core.active-annee-formation.switch'), $html);
    }
}
