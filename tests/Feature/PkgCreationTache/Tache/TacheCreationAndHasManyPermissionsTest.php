<?php

namespace Tests\Feature\PkgCreationTache\Tache;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Modules\PkgApprenants\Models\Groupe;
use Modules\PkgAutorisation\Database\Seeders\DefaultAdminFormateurPermission;
use Modules\PkgAutorisation\Database\Seeders\DefaultResponsableFormationPermission;
use Modules\PkgAutorisation\Database\Seeders\DefaultFormateurPermission;
use Modules\PkgAutorisation\Models\Permission;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgCreationProjet\Models\Projet;
use Modules\PkgCreationTache\Models\Tache;
use Modules\PkgFormation\Models\Filiere;
use Modules\PkgFormation\Models\Formateur;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class TacheCreationAndHasManyPermissionsTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        $this->afterApplicationCreated(function () {
            try {
                if (
                    !Schema::hasTable('taches')
                    || !Schema::hasTable('projets')
                    || !Schema::hasTable('tache_affectations')
                    || !Filiere::query()->exists()
                ) {
                    config(['database.connections.mysql.database' => env('TEST_MIGRATED_DB', 'solicode_2026')]);
                    DB::purge('mysql');
                }
            } catch (\Throwable $e) {
                config(['database.connections.mysql.database' => env('TEST_MIGRATED_DB', 'solicode_2026')]);
                DB::purge('mysql');
            }
        });

        parent::setUp();

        try {
            if (!Schema::hasTable('taches') || !Schema::hasTable('projets') || !Schema::hasTable('tache_affectations')) {
                $this->markTestSkipped('Les tables PkgCreationTache / PkgCreationProjet / PkgRealisationTache ne sont pas migrées.');
            }
        } catch (\Throwable $e) {
            $this->markTestSkipped('Base de test indisponible : ' . $e->getMessage());
        }
    }

    private function createUserWithRole(string $roleName): User
    {
        $uid = Str::lower(Str::random(8));
        $role = Role::firstOrCreate(
            ['name' => $roleName, 'guard_name' => 'web'],
            ['reference' => $roleName]
        );

        $user = User::create([
            'name' => "User {$roleName} {$uid}",
            'email' => "{$roleName}_{$uid}@solicode.test",
            'password' => Hash::make('password'),
            'reference' => "{$roleName}_{$uid}",
            'must_change_password' => false,
        ]);
        $user->assignRole($role);

        return $user;
    }

    private function createTestProjet(?Formateur $formateur = null): Projet
    {
        $suffix = Str::lower(Str::random(6));
        $filiere = Filiere::query()->first();
        $groupe = Groupe::query()->first();
        $formateur = $formateur ?? Formateur::query()->first();

        if (!$filiere || !$groupe || !$formateur) {
            $this->markTestSkipped('Données de référence Filiere/Groupe/Formateur absentes.');
        }

        return Projet::create([
            'titre' => 'Projet Test Tache ' . $suffix,
            'travail_a_faire' => '<p>Travail</p>',
            'critere_de_travail' => '<p>Critère</p>',
            'filiere_id' => $filiere->id,
            'groupe_id' => $groupe->id,
            'formateur_id' => $formateur->id,
            'reference' => 'proj-test-tache-' . $suffix,
        ]);
    }

    public function test_tache_fields_has_no_edit_has_many_tabs_and_closes_after_create(): void
    {
        $user = $this->createUserWithRole(Role::FORMATEUR_ROLE);
        $this->actingAs($user);

        $html = view('PkgCreationTache::tache._fields', [
            'channel' => 'projet.taches',
            'modalIdPrefix' => 'projet-taches',
            'lockedFields' => ['projet_id'],
        ])->render();

        $this->assertStringContainsString('"afterCreateAction":"close"', $html);
        $this->assertStringNotContainsString('"editHasMany":true', $html);
        $this->assertStringNotContainsString('tache.realisationTaches', $html);
        $this->assertStringNotContainsString('tache.tacheAffectations', $html);
        $this->assertStringNotContainsString('PkgRealisationTache::tacheAffectation._index', $html);
        $this->assertStringNotContainsString('PkgRealisationTache::realisationTache._index', $html);
    }

    public function test_tache_affectation_lang_labels_are_distinct_from_realisation_tache(): void
    {
        $realisationPlural = __('PkgRealisationTache::realisationTache.plural');
        $affectationPlural = __('PkgRealisationTache::tacheAffectation.plural');
        $affectationSingular = __('PkgRealisationTache::tacheAffectation.singular');

        $this->assertNotSame(mb_strtolower($realisationPlural), mb_strtolower($affectationPlural));
        $this->assertSame('Affectation de tâche', $affectationSingular);
        $this->assertSame('Affectations par groupe', $affectationPlural);
    }

    public function test_formateur_can_create_tache_and_access_tache_affectations_after_permission_seeders(): void
    {
        $this->artisan('db:seed', ['--class' => DefaultFormateurPermission::class])->assertExitCode(0);
        $this->artisan('db:seed', ['--class' => DefaultResponsableFormationPermission::class])->assertExitCode(0);
        $this->artisan('db:seed', ['--class' => DefaultAdminFormateurPermission::class])->assertExitCode(0);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $formateurRole = Role::where('name', Role::FORMATEUR_ROLE)->firstOrFail();
        foreach (['index-tache', 'create-tache', 'store-tache', 'show-tache', 'edit-tache', 'update-tache'] as $permName) {
            $perm = Permission::firstOrCreate(['name' => $permName, 'guard_name' => 'web'], ['reference' => $permName]);
            if (!$formateurRole->hasPermissionTo($perm)) {
                $formateurRole->givePermissionTo($perm);
            }
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $formateur = Formateur::query()->whereNotNull('user_id')->first();
        if (!$formateur || !$formateur->user) {
            $this->markTestSkipped('Aucun formateur avec utilisateur trouvé en base.');
        }

        $user = $formateur->user;
        $user->must_change_password = false;
        $user->save();
        if (!$user->hasRole(Role::FORMATEUR_ROLE)) {
            $user->assignRole($formateurRole);
        }
        $user->refresh();
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $projet = $this->createTestProjet($formateur);
        $titre = 'Tache Sans 403 ' . Str::random(6);

        $storeRes = $this->actingAs($user)
            ->postJson(route('taches.store'), [
                'titre' => $titre,
                'projet_id' => $projet->id,
                'ordre' => 1,
            ]);

        $this->assertTrue(in_array($storeRes->getStatusCode(), [200, 201], true), $storeRes->getContent());
        $tacheId = $storeRes->json('item.id');
        $this->assertNotEmpty($tacheId);
        $this->assertDatabaseHas('taches', ['id' => $tacheId, 'titre' => $titre]);

        $indexTaRes = $this->actingAs($user)
            ->getJson(route('tacheAffectations.index', ['tache_id' => $tacheId]));
        $indexTaRes->assertStatus(200);

        $adminUser = $this->createUserWithRole(Role::RESPONSABLE_FORMATION_ROLE);
        $this->actingAs($adminUser)
            ->getJson(route('tacheAffectations.index', ['tache_id' => $tacheId]))
            ->assertStatus(200);

        $adminFormateurUser = $this->createUserWithRole(Role::ADMIN_FORMATEUR_ROLE);
        $this->actingAs($adminFormateurUser)
            ->getJson(route('tacheAffectations.index', ['tache_id' => $tacheId]))
            ->assertStatus(200);
        $this->actingAs($adminFormateurUser)
            ->getJson(route('realisationTaches.index', ['tache_id' => $tacheId]))
            ->assertStatus(200);
    }

    public function test_edit_has_many_fields_hide_unauthorized_tabs_and_isolate_nested_channels(): void
    {
        $apprenant = $this->createUserWithRole(Role::APPRENANT_ROLE);
        $this->actingAs($apprenant);

        $htmlApprenant = view('PkgRealisationProjets::affectationProjet._fields', [
            'channel' => 'projet.affectationProjets',
            'modalIdPrefix' => 'projet-affectationProjets',
            'lockedFields' => ['projet_id'],
        ])->render();

        $this->assertStringNotContainsString('projet.affectationProjets.tacheAffectations', $htmlApprenant);
        $this->assertStringNotContainsString("activeTab === 'tacheAffectations'", $htmlApprenant);

        $this->artisan('db:seed', ['--class' => DefaultFormateurPermission::class])->assertExitCode(0);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $formateur = $this->createUserWithRole(Role::FORMATEUR_ROLE);
        $this->actingAs($formateur);

        $htmlFormateur = view('PkgRealisationProjets::affectationProjet._fields', [
            'channel' => 'projet.affectationProjets',
            'modalIdPrefix' => 'projet-affectationProjets',
            'lockedFields' => ['projet_id'],
        ])->render();

        $this->assertStringContainsString('projet.affectationProjets.tacheAffectations', $htmlFormateur);
        $this->assertStringContainsString("activeTab === 'tacheAffectations'", $htmlFormateur);
    }
}
