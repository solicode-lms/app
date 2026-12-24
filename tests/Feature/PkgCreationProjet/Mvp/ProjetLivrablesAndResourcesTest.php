<?php

namespace Tests\Feature\PkgCreationProjet\Mvp;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\Core\Services\ViewStateService;
use Modules\PkgCreationProjet\Models\Livrable;
use Modules\PkgCreationProjet\Models\NatureLivrable;
use Modules\PkgCreationProjet\Models\Resource;
use Modules\PkgCreationProjet\Services\ResourceService;
use Tests\Concerns\InteractsWithProjetFixtures;
use Tests\TestCase;

class ProjetLivrablesAndResourcesTest extends TestCase
{
    use DatabaseTransactions;
    use InteractsWithProjetFixtures;

    protected function setUp(): void
    {
        parent::setUp();
        $this->ensureProjetTestingTables(['projets', 'livrables', 'resources']);
    }

    public function test_livrable_crud_touches_parent_projet_and_generates_reference(): void
    {
        $admin = $this->createUserWithRole('root', [
            'index-livrable', 'show-livrable', 'create-livrable', 'store-livrable',
            'edit-livrable', 'update-livrable', 'destroy-livrable',
        ]);
        $projet = $this->createProjetFixture();
        $nature = NatureLivrable::query()->first();
        if (!$nature) {
            $this->markTestSkipped('Aucune NatureLivrable disponible.');
        }

        $this->actingAs($admin)->get('/admin/PkgCreationProjet/livrables')->assertOk()->assertSee('dataGrid', false);
        $this->actingAs($admin)->getJson('/admin/PkgCreationProjet/livrables')->assertOk()
            ->assertJsonStructure(['data', 'meta', 'stats', 'permissions', 'permissionsByItem', 'inlineFields', 'editableFields']);

        $oldDate = Carbon::now()->subDays(2)->startOfSecond();
        DB::table('projets')->where('id', $projet->id)->update(['updated_at' => $oldDate]);
        $titre = 'Livrable MVP ' . Str::lower(Str::random(5));

        $storeResp = $this->actingAs($admin)->postJson('/admin/PkgCreationProjet/livrables', [
            'nature_livrable_id' => $nature->id,
            'titre' => $titre,
            'projet_id' => $projet->id,
            'description' => '<p>Description livrable</p>',
            'is_affichable_seulement_par_formateur' => true,
        ])->assertStatus(201)->assertJson(['success' => true]);

        $livrableId = $storeResp->json('item.id');
        $livrable = Livrable::findOrFail($livrableId);
        $this->assertSame("{$projet->reference}-{$titre}", $livrable->generateReference());
        $this->assertTrue($projet->fresh()->updated_at->gt($oldDate));

        DB::table('projets')->where('id', $projet->id)->update(['updated_at' => $oldDate]);
        $this->actingAs($admin)->putJson("/admin/PkgCreationProjet/livrables/{$livrableId}", [
            'nature_livrable_id' => $nature->id,
            'titre' => $titre . ' Modifié',
            'projet_id' => $projet->id,
            'description' => '<p>Modifiée</p>',
            'is_affichable_seulement_par_formateur' => false,
        ])->assertOk()->assertJson(['success' => true]);
        $this->assertTrue($projet->fresh()->updated_at->gt($oldDate));

        DB::table('projets')->where('id', $projet->id)->update(['updated_at' => $oldDate]);
        $this->actingAs($admin)->deleteJson("/admin/PkgCreationProjet/livrables/{$livrableId}")
            ->assertOk()->assertJson(['success' => true]);
        $this->assertNull(Livrable::find($livrableId));
        $this->assertTrue($projet->fresh()->updated_at->gt($oldDate));
    }

    public function test_resource_crud_touches_parent_and_edit_has_many_compatibility(): void
    {
        $admin = $this->createUserWithRole('root', [
            'index-projet', 'show-projet', 'edit-projet', 'update-projet',
            'index-resource', 'show-resource', 'create-resource', 'store-resource',
            'edit-resource', 'update-resource', 'destroy-resource',
        ]);

        $projetA = $this->createProjetFixture();
        $projetB = $this->createProjetFixture();
        $suffix = Str::lower(Str::random(5));

        $oldDate = Carbon::now()->subDays(2)->startOfSecond();
        DB::table('projets')->where('id', $projetA->id)->update(['updated_at' => $oldDate]);

        $resResp = $this->actingAs($admin)->postJson('/admin/PkgCreationProjet/resources', [
            'nom' => 'Ressource Alpha ' . $suffix,
            'lien' => 'https://example.test/alpha-' . $suffix,
            'projet_id' => $projetA->id,
        ])->assertStatus(201)->assertJson(['success' => true]);
        $resAId = $resResp->json('item.id');
        $resA = Resource::findOrFail($resAId);
        $this->assertTrue($projetA->fresh()->updated_at->gt($oldDate));

        $resB = Resource::create([
            'nom' => 'Ressource Beta ' . $suffix,
            'lien' => 'https://example.test/beta-' . $suffix,
            'projet_id' => $projetB->id,
            'reference' => 'res-compat-b-' . $suffix,
        ]);

        $this->actingAs($admin);
        /** @var ViewStateService $viewState */
        $viewState = app(ViewStateService::class);
        $viewState->setContextKey('projet.edit_' . $projetA->id);
        $viewState->set('scope.resource.projet_id', $projetA->id);

        /** @var ResourceService $resourceService */
        $resourceService = app(ResourceService::class);
        $compact = $resourceService->prepareDataForIndexView()['resource_compact_value'];
        $this->assertSame(['projet_id' => $projetA->id], $compact['resource_scope']);
        $initialIds = collect($compact['resources_initialData'])->pluck('id')->all();
        $this->assertContains($resA->id, $initialIds);
        $this->assertNotContains($resB->id, $initialIds);
        $this->assertSame(30000, $resourceService->getTableRefreshInterval());
        $this->assertIsArray($resourceService->getResourceStats());

        $compatHtml = view('PkgCreationProjet::resource._index', array_merge($compact, [
            'contextKey' => 'projet.edit_' . $projetA->id,
        ]))->render();
        $this->assertStringContainsString("resource-projet-edit-{$projetA->id}-crud", $compatHtml);
        $this->assertStringContainsString("resource-projet-edit-{$projetA->id}-form-modal", $compatHtml);
        $this->assertStringContainsString($resA->nom, $compatHtml);
        $this->assertStringNotContainsString($resB->nom, $compatHtml);

        $indexHtml = $this->actingAs($admin)->get('/admin/PkgCreationProjet/resources')->assertOk()->getContent();
        $this->assertStringContainsString('gapp-ui-context', $indexHtml);

        $editJson = $this->actingAs($admin)->getJson("/admin/PkgCreationProjet/projets/{$projetA->id}/edit")->assertOk()->json('item');
        $this->assertContains($resA->id, collect($editJson['resources_items'] ?? [])->pluck('id')->all());
        $this->assertNotContains($resB->id, collect($editJson['resources_items'] ?? [])->pluck('id')->all());

        $showJson = $this->actingAs($admin)->getJson("/admin/PkgCreationProjet/projets/{$projetA->id}")->assertOk()->json('item');
        $this->assertContains($resA->id, collect($showJson['resources_items'] ?? [])->pluck('id')->all());
        $this->assertNotContains($resB->id, collect($showJson['resources_items'] ?? [])->pluck('id')->all());

        DB::table('projets')->where('id', $projetA->id)->update(['updated_at' => $oldDate]);
        $this->actingAs($admin)->deleteJson("/admin/PkgCreationProjet/resources/{$resAId}")->assertOk()->assertJson(['success' => true]);
        $this->assertTrue($projetA->fresh()->updated_at->gt($oldDate));
    }
}
