<?php

namespace Tests\Feature\PkgCreationProjet\Projet;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Modules\Core\Services\ViewStateService;
use Modules\PkgApprenants\Models\Groupe;
use Modules\PkgAutorisation\Models\Permission;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgCreationProjet\Models\Projet;
use Modules\PkgCreationProjet\Models\Resource;
use Modules\PkgCreationProjet\Services\ResourceService;
use Modules\PkgFormation\Models\Filiere;
use Modules\PkgFormation\Models\Formateur;
use Tests\TestCase;

class ProjetEditHasManyV3CompatTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        $this->afterApplicationCreated(function () {
            try {
                if (!Schema::hasTable('projets') || !Schema::hasTable('resources')) {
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
            if (!Schema::hasTable('projets') || !Schema::hasTable('resources')) {
                $this->markTestSkipped('Les tables PkgCreationProjet ne sont pas migrées sur la base de test.');
            }
        } catch (\Throwable $e) {
            $this->markTestSkipped('Base de test indisponible : ' . $e->getMessage());
        }
    }

    private function createRootUser(): User
    {
        $uid = Str::lower(Str::random(8));
        $rootRole = Role::firstOrCreate(
            ['name' => 'root', 'guard_name' => 'web'],
            ['reference' => 'root']
        );

        $permissions = [
            'index-projet', 'show-projet', 'edit-projet', 'update-projet',
            'index-resource', 'show-resource', 'create-resource', 'store-resource',
            'edit-resource', 'update-resource', 'destroy-resource',
        ];
        foreach ($permissions as $permName) {
            $perm = Permission::firstOrCreate(
                ['name' => $permName, 'guard_name' => 'web'],
                ['reference' => $permName]
            );
            if (!$rootRole->hasPermissionTo($perm)) {
                $rootRole->givePermissionTo($perm);
            }
        }

        $user = User::create([
            'name' => 'Root Projet ' . $uid,
            'email' => "root_projet_{$uid}@solicode.test",
            'password' => Hash::make('password'),
            'reference' => 'root_projet_' . $uid,
            'must_change_password' => false,
        ]);
        $user->assignRole($rootRole);

        return $user;
    }

    /**
     * @return array{0: Projet, 1: Projet, 2: Resource, 3: Resource}
     */
    private function createTwoProjectsWithResources(): array
    {
        $suffix = Str::lower(Str::random(6));
        $filiere = Filiere::query()->first();
        $groupe = Groupe::query()->first();
        $formateur = Formateur::query()->first();

        if (!$filiere || !$groupe || !$formateur) {
            $this->markTestSkipped('Données de référence Filiere/Groupe/Formateur absentes pour ce test.');
        }

        $projetA = Projet::create([
            'titre' => 'Projet Compat A ' . $suffix,
            'travail_a_faire' => '<p>Travail A</p>',
            'critere_de_travail' => '<p>Critere A</p>',
            'filiere_id' => $filiere->id,
            'groupe_id' => $groupe->id,
            'formateur_id' => $formateur->id,
            'reference' => 'proj-compat-a-' . $suffix,
        ]);

        $projetB = Projet::create([
            'titre' => 'Projet Compat B ' . $suffix,
            'travail_a_faire' => '<p>Travail B</p>',
            'critere_de_travail' => '<p>Critere B</p>',
            'filiere_id' => $filiere->id,
            'groupe_id' => $groupe->id,
            'formateur_id' => $formateur->id,
            'reference' => 'proj-compat-b-' . $suffix,
        ]);

        $resA = Resource::create([
            'nom' => 'Ressource Alpha ' . $suffix,
            'lien' => 'https://example.test/alpha-' . $suffix,
            'projet_id' => $projetA->id,
            'reference' => 'res-compat-a-' . $suffix,
        ]);

        $resB = Resource::create([
            'nom' => 'Ressource Beta ' . $suffix,
            'lien' => 'https://example.test/beta-' . $suffix,
            'projet_id' => $projetB->id,
            'reference' => 'res-compat-b-' . $suffix,
        ]);

        return [$projetA, $projetB, $resA, $resB];
    }

    public function test_v3_service_exposes_v1_compatibility_methods_and_scoped_data(): void
    {
        $user = $this->createRootUser();
        $this->actingAs($user);

        [$projetA, , $resA, $resB] = $this->createTwoProjectsWithResources();

        /** @var ViewStateService $viewState */
        $viewState = app(ViewStateService::class);
        $viewState->setContextKey('projet.edit_' . $projetA->id);
        $viewState->set('scope.resource.projet_id', $projetA->id);

        /** @var ResourceService $resourceService */
        $resourceService = app(ResourceService::class);
        $data = $resourceService->prepareDataForIndexView();

        $this->assertArrayHasKey('resource_compact_value', $data);
        $compact = $data['resource_compact_value'];
        $this->assertSame(['projet_id' => $projetA->id], $compact['resource_scope']);

        $initialIds = collect($compact['resources_initialData'])->pluck('id')->all();
        $this->assertContains($resA->id, $initialIds);
        $this->assertNotContains($resB->id, $initialIds);
        $this->assertSame([$projetA->id], $compact['resource_relationData']['projets']->pluck('id')->all());
        $this->assertNull($resourceService->getTableRefreshInterval());
        $this->assertIsArray($resourceService->getResourceStats());
    }

    public function test_projet_v1_edit_and_show_render_v3_resource_edit_has_many_cleanly(): void
    {
        $user = $this->createRootUser();
        [$projetA, , $resA, $resB] = $this->createTwoProjectsWithResources();

        // 1. Page complète Edit Projet (V1) embarquant Resource (V3)
        $editHtml = $this->actingAs($user)
            ->get("/admin/PkgCreationProjet/projets/{$projetA->id}/edit")
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString("resource-projet-edit-{$projetA->id}-crud", $editHtml);
        $this->assertStringContainsString("resource-projet-edit-{$projetA->id}-form-modal", $editHtml);
        $this->assertStringContainsString($resA->nom, $editHtml);
        $this->assertStringNotContainsString($resB->nom, $editHtml);
        $this->assertStringContainsString('gapp-ui-context', $editHtml);

        // 2. Modale AJAX Edit Projet (V1 CrudModalManager)
        $this->actingAs($user)
            ->get("/admin/PkgCreationProjet/projets/{$projetA->id}/edit", ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()
            ->assertSee("resource-projet-edit-{$projetA->id}-crud", false)
            ->assertSee($resA->nom, false)
            ->assertDontSee($resB->nom, false);

        // 3. Page complète Show Projet (V1) & AJAX Show
        $this->actingAs($user)
            ->get("/admin/PkgCreationProjet/projets/{$projetA->id}")
            ->assertOk()
            ->assertSee("resource-projet-show-{$projetA->id}-crud", false)
            ->assertSee($resA->nom, false)
            ->assertDontSee($resB->nom, false);

        $this->actingAs($user)
            ->get("/admin/PkgCreationProjet/projets/{$projetA->id}", ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()
            ->assertSee("resource-projet-show-{$projetA->id}-crud", false);
    }
}
