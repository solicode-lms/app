<?php

namespace Tests\Feature\PkgRealisationTache\EtatRealisationTache;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Modules\Core\Controllers\Base\Admin3Controller;
use Modules\Core\Controllers\Base\CrudController;
use Modules\Core\Models\SysColor;
use Modules\Core\Services\Base3Service;
use Modules\PkgAutorisation\Models\Permission;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgFormation\Models\Formateur;
use Modules\PkgRealisationTache\Controllers\EtatRealisationTacheController;
use Modules\PkgRealisationTache\Models\EtatRealisationTache;
use Modules\PkgRealisationTache\Models\WorkflowTache;
use Modules\PkgRealisationTache\Services\EtatRealisationTacheService;
use Tests\TestCase;

class EtatRealisationTacheV3Test extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        $this->afterApplicationCreated(function () {
            try {
                if (!Schema::hasTable('etat_realisation_taches') || !Schema::hasTable('sys_colors')) {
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
            if (!Schema::hasTable('etat_realisation_taches') || !Schema::hasTable('sys_colors') || !Schema::hasTable('workflow_taches')) {
                $this->markTestSkipped('Les tables PkgRealisationTache/sys_colors ne sont pas migrées sur la base de test.');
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

        $permissions = [
            'index-etatRealisationTache',
            'show-etatRealisationTache',
            'create-etatRealisationTache',
            'store-etatRealisationTache',
            'edit-etatRealisationTache',
            'update-etatRealisationTache',
            'destroy-etatRealisationTache',
        ];
        foreach ($permissions as $permName) {
            $perm = Permission::firstOrCreate(
                ['name' => $permName, 'guard_name' => 'web'],
                ['reference' => $permName]
            );
            if (!$role->hasPermissionTo($perm)) {
                $role->givePermissionTo($perm);
            }
        }

        $user = User::create([
            'name' => 'User ' . $roleName . ' ' . $uid,
            'email' => "etat_{$roleName}_{$uid}@solicode.test",
            'password' => Hash::make('password'),
            'reference' => "etat_{$roleName}_{$uid}",
            'must_change_password' => false,
        ]);
        $user->assignRole($role);

        return $user;
    }

    /**
     * @return array<string, mixed>
     */
    private function seedEtatFixture(): array
    {
        $suffix = Str::lower(Str::random(6));

        $colorA = SysColor::create([
            'name' => 'Vert Test ' . $suffix,
            'hex' => '#28a745',
            'reference' => 'color-a-' . $suffix,
        ]);
        $colorB = SysColor::create([
            'name' => 'Bleu Test ' . $suffix,
            'hex' => '#17a2b8',
            'reference' => 'color-b-' . $suffix,
        ]);

        $wfA = WorkflowTache::create([
            'ordre' => 91,
            'code' => 'WF_A_' . strtoupper($suffix),
            'titre' => 'Workflow A ' . $suffix,
            'sys_color_id' => $colorA->id,
            'reference' => 'wf-a-' . $suffix,
        ]);
        $wfB = WorkflowTache::create([
            'ordre' => 92,
            'code' => 'WF_B_' . strtoupper($suffix),
            'titre' => 'Workflow B ' . $suffix,
            'sys_color_id' => $colorB->id,
            'reference' => 'wf-b-' . $suffix,
        ]);

        $userFormateurA = $this->createUserWithRole(User::FORMATEUR);
        $userFormateurB = $this->createUserWithRole(User::FORMATEUR);

        $formateurA = Formateur::create([
            'matricule' => 'MAT-A-' . $suffix,
            'nom' => 'FormateurAlpha_' . $suffix,
            'prenom' => 'Ali',
            'user_id' => $userFormateurA->id,
            'reference' => 'form-a-' . $suffix,
        ]);
        $formateurB = Formateur::create([
            'matricule' => 'MAT-B-' . $suffix,
            'nom' => 'FormateurBeta_' . $suffix,
            'prenom' => 'Sara',
            'user_id' => $userFormateurB->id,
            'reference' => 'form-b-' . $suffix,
        ]);

        $etatA = EtatRealisationTache::create([
            'ordre' => 1,
            'nom' => 'Etat Alpha ' . $suffix,
            'workflow_tache_id' => $wfA->id,
            'sys_color_id' => $colorA->id,
            'is_editable_only_by_formateur' => true,
            'formateur_id' => $formateurA->id,
            'reference' => 'etat-a-' . $suffix,
        ]);
        $etatB = EtatRealisationTache::create([
            'ordre' => 2,
            'nom' => 'Etat Beta ' . $suffix,
            'workflow_tache_id' => $wfB->id,
            'sys_color_id' => $colorB->id,
            'is_editable_only_by_formateur' => false,
            'formateur_id' => $formateurB->id,
            'reference' => 'etat-b-' . $suffix,
        ]);

        return compact(
            'suffix', 'colorA', 'colorB', 'wfA', 'wfB',
            'userFormateurA', 'userFormateurB', 'formateurA', 'formateurB',
            'etatA', 'etatB'
        );
    }

    public function test_architecture_v3_and_v1_views_cleanup(): void
    {
        $service = app(EtatRealisationTacheService::class);
        $controller = app(EtatRealisationTacheController::class);

        $this->assertInstanceOf(Base3Service::class, $service);
        $this->assertInstanceOf(CrudController::class, $controller);
        $this->assertInstanceOf(Admin3Controller::class, $controller);
        $this->assertTrue(method_exists($service, 'isEtatFinal'));

        $baseViews = 'modules/PkgRealisationTache/resources/views/etatRealisationTache';
        foreach (['create.blade.php', 'edit.blade.php', 'show.blade.php', '_edit.blade.php'] as $file) {
            $this->assertFileDoesNotExist(base_path("{$baseViews}/{$file}"));
            $this->assertFileDoesNotExist(base_path("{$baseViews}/custom/{$file}"));
        }
    }

    public function test_owned_by_user_scopes_index_locks_create_and_protects_mutations(): void
    {
        $fx = $this->seedEtatFixture();
        $userA = $fx['userFormateurA'];
        $formateurA = $fx['formateurA'];
        $formateurB = $fx['formateurB'];
        $etatA = $fx['etatA'];
        $etatB = $fx['etatB'];

        // 1. Formateur A ne voit que son propre état dans index JSON + ownedDefaults verrouillé
        $jsonA = $this->actingAs($userA)
            ->getJson('/admin/PkgRealisationTache/etatRealisationTaches')
            ->assertOk()
            ->assertJsonPath('ownedDefaults.formateur_id', $formateurA->id)
            ->assertJsonPath('lockedFields', ['formateur_id']);

        $idsA = collect($jsonA->json('data'))->pluck('id')->all();
        $this->assertContains($etatA->id, $idsA);
        $this->assertNotContains($etatB->id, $idsA);

        // 2. Endpoint create() pré-remplit et verrouille formateur_id
        $this->actingAs($userA)
            ->getJson('/admin/PkgRealisationTache/etatRealisationTaches/create')
            ->assertOk()
            ->assertJsonPath('item.formateur_id', $formateurA->id)
            ->assertJsonPath('lockedFields', ['formateur_id']);

        // 3. Tentative de falsification de formateur_id au store() -> forcée côté serveur sur formateurA
        $storeRes = $this->actingAs($userA)
            ->postJson('/admin/PkgRealisationTache/etatRealisationTaches', [
                'ordre' => 5,
                'nom' => 'Etat Forged ' . $fx['suffix'],
                'workflow_tache_id' => $fx['wfA']->id,
                'sys_color_id' => $fx['colorA']->id,
                'is_editable_only_by_formateur' => true,
                'formateur_id' => $formateurB->id,
            ])
            ->assertStatus(201)
            ->assertJsonPath('item.formateur_id', $formateurA->id);

        $createdId = (int) $storeRes->json('item.id');
        $this->assertSame($formateurA->id, EtatRealisationTache::find($createdId)?->formateur_id);

        // 4. Formateur A est bloqué (403) s'il tente de modifier, patcher inline ou supprimer l'état de Formateur B
        $this->actingAs($userA)
            ->putJson("/admin/PkgRealisationTache/etatRealisationTaches/{$etatB->id}", [
                'ordre' => 9,
                'nom' => 'Hack',
                'workflow_tache_id' => $fx['wfB']->id,
                'sys_color_id' => $fx['colorB']->id,
                'formateur_id' => $formateurB->id,
            ])
            ->assertStatus(403);

        $this->actingAs($userA)
            ->patchJson("/admin/PkgRealisationTache/etatRealisationTaches/{$etatB->id}/inline", [
                'changes' => ['nom' => 'Hack Inline'],
            ])
            ->assertStatus(403);

        $this->actingAs($userA)
            ->deleteJson("/admin/PkgRealisationTache/etatRealisationTaches/{$etatB->id}")
            ->assertStatus(403);

        // 5. Admin voit tous les états sans verrouillage OwnedByUser
        $admin = $this->createUserWithRole(User::ADMIN);
        $jsonAdmin = $this->actingAs($admin)
            ->getJson('/admin/PkgRealisationTache/etatRealisationTaches?per_page=100')
            ->assertOk()
            ->assertJsonPath('ownedDefaults', [])
            ->assertJsonPath('lockedFields', []);

        $adminIds = collect($jsonAdmin->json('data'))->pluck('id')->all();
        $this->assertContains($etatA->id, $adminIds);
        $this->assertContains($etatB->id, $adminIds);
    }

    public function test_syscolor_badges_select2_color_options_and_filters(): void
    {
        $fx = $this->seedEtatFixture();
        $admin = $this->createUserWithRole(User::ADMIN);
        $etatA = $fx['etatA'];
        $etatB = $fx['etatB'];

        // 1. JSON index expose sysColor_hex et workflowTache_color
        $res = $this->actingAs($admin)
            ->getJson('/admin/PkgRealisationTache/etatRealisationTaches?search=' . urlencode($fx['suffix']))
            ->assertOk();

        $itemA = collect($res->json('data'))->firstWhere('id', $etatA->id);
        $this->assertNotNull($itemA);
        $this->assertSame('#28a745', $itemA['sysColor_hex']);
        $this->assertSame('#28a745', $itemA['workflowTache_color']);
        $this->assertSame($fx['colorA']->name, $itemA['sysColor_name']);

        // 2. HTML index embarque badges SysColor et sélecteurs .select2Color + data-color pour sys_color_id et workflow_tache_id
        $html = $this->actingAs($admin)
            ->get('/admin/PkgRealisationTache/etatRealisationTaches')
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('item.sysColor_hex', $html);
        $this->assertStringContainsString('item.workflowTache_color', $html);
        $this->assertStringContainsString('class="form-control select2 select2Color"', $html);
        $this->assertStringContainsString('data-color="#28a745"', $html);
        $this->assertStringContainsString('data-color="#17a2b8"', $html);

        // 3. field.meta expose color dans options pour sys_color_id et workflow_tache_id
        $sysColorMeta = $this->actingAs($admin)
            ->getJson("/admin/PkgRealisationTache/etatRealisationTaches/{$etatA->id}/field/sys_color_id/meta")
            ->assertOk();
        $colorOpt = collect($sysColorMeta->json('options'))->firstWhere('value', (string) $fx['colorA']->id);
        $this->assertSame('#28a745', $colorOpt['color'] ?? null);

        $wfMeta = $this->actingAs($admin)
            ->getJson("/admin/PkgRealisationTache/etatRealisationTaches/{$etatA->id}/field/workflow_tache_id/meta")
            ->assertOk();
        $wfOpt = collect($wfMeta->json('options'))->firstWhere('value', (string) $fx['wfA']->id);
        $this->assertSame('#28a745', $wfOpt['color'] ?? null);

        // 4. Filtres workflow_tache_id et sys_color_id (assertContains + assertNotContains)
        $wfFiltered = $this->actingAs($admin)
            ->getJson("/admin/PkgRealisationTache/etatRealisationTaches?workflow_tache_id={$fx['wfA']->id}")
            ->assertOk();
        $wfIds = collect($wfFiltered->json('data'))->pluck('id')->all();
        $this->assertContains($etatA->id, $wfIds);
        $this->assertNotContains($etatB->id, $wfIds);

        $colorFiltered = $this->actingAs($admin)
            ->getJson("/admin/PkgRealisationTache/etatRealisationTaches?sys_color_id={$fx['colorB']->id}")
            ->assertOk();
        $colorIds = collect($colorFiltered->json('data'))->pluck('id')->all();
        $this->assertContains($etatB->id, $colorIds);
        $this->assertNotContains($etatA->id, $colorIds);
    }

    public function test_ordre_drag_and_drop_reorder_and_ownership_isolation(): void
    {
        $fx = $this->seedEtatFixture();
        $userA = $fx['userFormateurA'];
        $userB = $fx['userFormateurB'];
        $formateurA = $fx['formateurA'];

        // 1. Le HTML expose la poignée .sortable-button et les handlers drag & drop DataGrid
        $html = $this->actingAs($userA)
            ->get('/admin/PkgRealisationTache/etatRealisationTaches')
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('sortable-button', $html);
        $this->assertStringContainsString('dragStartOrdre', $html);
        $this->assertStringContainsString('dropOrdre', $html);

        // Ajout de 2 états supplémentaires pour Formateur A (ordres 1, 2, 3)
        $etatA1 = $fx['etatA'];
        $etatA2 = EtatRealisationTache::create([
            'ordre' => 2,
            'nom' => 'Etat A2 ' . $fx['suffix'],
            'workflow_tache_id' => $fx['wfA']->id,
            'sys_color_id' => $fx['colorA']->id,
            'is_editable_only_by_formateur' => true,
            'formateur_id' => $formateurA->id,
            'reference' => 'etat-a2-' . $fx['suffix'],
        ]);
        $etatA3 = EtatRealisationTache::create([
            'ordre' => 3,
            'nom' => 'Etat A3 ' . $fx['suffix'],
            'workflow_tache_id' => $fx['wfA']->id,
            'sys_color_id' => $fx['colorA']->id,
            'is_editable_only_by_formateur' => true,
            'formateur_id' => $formateurA->id,
            'reference' => 'etat-a3-' . $fx['suffix'],
        ]);

        // 2. Déplacement par drag & drop (etatA1 ordre 1 -> ordre 3 via updateAttributes)
        $this->actingAs($userA)
            ->postJson('/admin/PkgRealisationTache/etatRealisationTaches/update-attributes', [
                'id' => $etatA1->id,
                'ordre' => 3,
            ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('item.ordre', 3);

        $this->assertSame(1, (int) $etatA2->fresh()->ordre);
        $this->assertSame(2, (int) $etatA3->fresh()->ordre);
        $this->assertSame(3, (int) $etatA1->fresh()->ordre);
        // L'état du Formateur B (ordre 2) reste isolé et inchangé
        $this->assertSame(2, (int) $fx['etatB']->fresh()->ordre);

        // 3. Index par défaut trie bien selon ordre croissant (A2 -> A3 -> A1)
        $indexRes = $this->actingAs($userA)
            ->getJson('/admin/PkgRealisationTache/etatRealisationTaches?search=' . urlencode($fx['suffix']))
            ->assertOk();
        $orderedIds = collect($indexRes->json('data'))->pluck('id')->all();
        $this->assertSame([$etatA2->id, $etatA3->id, $etatA1->id], $orderedIds);

        // 4. Formateur B ne peut pas réordonner un état appartenant à Formateur A (403)
        $this->actingAs($userB)
            ->postJson('/admin/PkgRealisationTache/etatRealisationTaches/update-attributes', [
                'id' => $etatA1->id,
                'ordre' => 1,
            ])
            ->assertStatus(403);
    }
}
