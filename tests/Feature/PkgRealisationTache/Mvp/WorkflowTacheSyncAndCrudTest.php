<?php

namespace Tests\Feature\PkgRealisationTache\Mvp;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Modules\Core\Controllers\Base\CrudController;
use Modules\Core\Models\SysColor;
use Modules\Core\Services\Base3Service;
use Modules\PkgFormation\Models\AnneeFormation;
use Modules\PkgFormation\Models\Filiere;
use Modules\PkgRealisationTache\Controllers\WorkflowTacheController;
use Modules\PkgRealisationTache\Models\EtatRealisationTache;
use Modules\PkgRealisationTache\Models\WorkflowTache;
use Modules\PkgRealisationTache\Services\WorkflowTacheService;
use Tests\Concerns\InteractsWithProjetFixtures;
use Tests\TestCase;

class WorkflowTacheSyncAndCrudTest extends TestCase
{
    use DatabaseTransactions;
    use InteractsWithProjetFixtures;

    protected function setUp(): void
    {
        parent::setUp();
        $this->ensureProjetTestingTables([
            'workflow_taches',
            'etat_realisation_taches',
            'sys_colors',
            'formateurs',
        ]);
    }

    public function test_architecture_v3_translations_and_model_helpers(): void
    {
        $service = app(WorkflowTacheService::class);
        $controller = app(WorkflowTacheController::class);

        $this->assertInstanceOf(Base3Service::class, $service);
        $this->assertInstanceOf(CrudController::class, $controller);

        $this->assertSame('État de Tâche | Solicode', __('PkgRealisationTache::workflowTache.singular'));
        $this->assertSame('État des Tâches | Solicode', __('PkgRealisationTache::workflowTache.plural'));
        $this->assertSame('#', __('PkgRealisationTache::workflowTache.ordre'));
        $this->assertSame(
            'Modifiable uniquement par le formateur',
            __('PkgRealisationTache::workflowTache.is_editable_only_by_formateur')
        );

        $color = SysColor::first() ?? SysColor::create([
            'name' => 'Teal ' . Str::random(4),
            'hex' => '#20c997',
            'reference' => 'clr-' . Str::random(6),
        ]);

        $wf = new WorkflowTache(['code' => 'TEST_WF', 'sys_color_id' => $color->id]);
        $this->assertSame('TEST_WF', $wf->generateReference());
        $this->assertSame('REVISION_NECESSAIRE', $service->getOrCreateWorkflowRevision()->code);
    }

    public function test_workflow_observer_and_resync_etats_formateurs_route_and_crud(): void
    {
        $filiere = Filiere::query()->first();
        $annee = AnneeFormation::query()->first();
        if (!$filiere || !$annee) {
            $this->markTestSkipped('Données Filiere/AnneeFormation absentes.');
        }

        $groupe = $this->createGroupeFixture($filiere, $annee, 'WFT');
        $formateurCtx = $this->createFormateurWithUser([], $groupe);
        $formateur = $formateurCtx['formateur'];

        $unauthorized = $this->createUserWithRole('apprenant');
        $admin = $this->createUserWithRole('admin', [
            'index-workflowTache',
            'create-workflowTache',
            'store-workflowTache',
            'edit-workflowTache',
            'update-workflowTache',
            'destroy-workflowTache',
        ]);

        $color = SysColor::first() ?? SysColor::create([
            'name' => 'Blue ' . Str::random(4),
            'hex' => '#17a2b8',
            'reference' => 'clr-wf-' . Str::random(6),
        ]);

        $suffix = Str::upper(Str::random(5));

        // 1. Permission 403 sur resyncEtatsFormateurs et index
        $this->actingAs($unauthorized)
            ->getJson(route('workflowTaches.resyncEtatsFormateurs'))
            ->assertStatus(403);

        // 2. CRUD store V3 déclenche WorkflowTacheObserver::created -> crée l'état pour le formateur
        $storeRes = $this->actingAs($admin)
            ->postJson('/admin/PkgRealisationTache/workflowTaches', [
                'ordre' => 98,
                'code' => 'WF_TEST_' . $suffix,
                'titre' => 'Titre WF ' . $suffix,
                'description' => 'Desc WF',
                'is_editable_only_by_formateur' => true,
                'sys_color_id' => $color->id,
            ])
            ->assertStatus(201);

        $wfId = (int) $storeRes->json('item.id');
        $etat = EtatRealisationTache::withoutGlobalScopes()
            ->where('workflow_tache_id', $wfId)
            ->where('formateur_id', $formateur->id)
            ->first();
        $this->assertNotNull($etat);
        $this->assertSame('Titre WF ' . $suffix, $etat->nom);

        // 3. Update V3 déclenche WorkflowTacheObserver::updated
        $this->actingAs($admin)
            ->putJson("/admin/PkgRealisationTache/workflowTaches/{$wfId}", [
                'ordre' => 99,
                'code' => 'WF_TEST_' . $suffix,
                'titre' => 'Titre WF Modifié ' . $suffix,
                'description' => 'Desc modifiée',
                'is_editable_only_by_formateur' => false,
                'sys_color_id' => $color->id,
            ])
            ->assertOk();

        $this->assertSame('Titre WF Modifié ' . $suffix, $etat->fresh()->nom);

        // 4. resyncEtatsFormateurs AJAX (JSON) et GET navigateur (redirect)
        $etat->delete();
        $this->actingAs($admin)
            ->getJson(route('workflowTaches.resyncEtatsFormateurs'))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonStructure(['success', 'message', 'data' => ['total']]);

        $this->assertNotNull(
            EtatRealisationTache::withoutGlobalScopes()
                ->where('workflow_tache_id', $wfId)
                ->where('formateur_id', $formateur->id)
                ->first()
        );

        $this->actingAs($admin)
            ->get(route('workflowTaches.resyncEtatsFormateurs'))
            ->assertRedirect(route('workflowTaches.index'));

        // 5. Index HTML expose le bouton resyncEtatsFormateurs + JSON expose sysColor_name
        $html = $this->actingAs($admin)->get('/admin/PkgRealisationTache/workflowTaches')->assertOk()->getContent();
        $this->assertStringContainsString(route('workflowTaches.resyncEtatsFormateurs'), $html);
        $this->assertStringContainsString('fa-sync-alt', $html);

        $jsonIndex = $this->actingAs($admin)->getJson('/admin/PkgRealisationTache/workflowTaches?per_page=100')->assertOk();
        $wfItem = collect($jsonIndex->json('data'))->firstWhere('id', $wfId);
        $this->assertSame($color->name, $wfItem['sysColor_name'] ?? null);

        // 6. Delete V3 déclenche WorkflowTacheObserver::deleted et supprime l'état non lié
        $this->actingAs($admin)
            ->deleteJson("/admin/PkgRealisationTache/workflowTaches/{$wfId}")
            ->assertOk();
        $this->assertNull(
            EtatRealisationTache::withoutGlobalScopes()
                ->where('workflow_tache_id', $wfId)
                ->where('formateur_id', $formateur->id)
                ->first()
        );
    }
}
