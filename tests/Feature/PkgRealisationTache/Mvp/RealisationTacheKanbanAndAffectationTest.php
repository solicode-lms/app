<?php

namespace Tests\Feature\PkgRealisationTache\Mvp;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\Core\Controllers\Base\CrudController;
use Modules\Core\Services\ActiveRoleService;
use Modules\Core\Services\Base3Service;
use Modules\PkgAutorisation\Models\Permission;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgCreationProjet\Models\Livrable;
use Modules\PkgCreationProjet\Models\NatureLivrable;
use Modules\PkgCreationTache\Models\Tache;
use Modules\PkgEvaluateurs\Models\Evaluateur;
use Modules\PkgFormation\Models\AnneeFormation;
use Modules\PkgFormation\Models\Filiere;
use Modules\PkgRealisationProjets\Models\EtatsRealisationProjet;
use Modules\PkgRealisationProjets\Models\RealisationProjet;
use Modules\PkgRealisationTache\Controllers\RealisationTacheController;
use Modules\PkgRealisationTache\Controllers\TacheAffectationController;
use Modules\PkgRealisationTache\Models\RealisationTache;
use Modules\PkgRealisationTache\Models\TacheAffectation;
use Modules\PkgRealisationTache\Services\RealisationTacheService;
use Modules\PkgRealisationTache\Services\TacheAffectationService;
use Tests\Concerns\InteractsWithProjetFixtures;
use Tests\TestCase;

class RealisationTacheKanbanAndAffectationTest extends TestCase
{
    use DatabaseTransactions;
    use InteractsWithProjetFixtures;

    protected function setUp(): void
    {
        parent::setUp();
        $this->ensureProjetTestingTables([
            'realisation_taches',
            'tache_affectations',
            'etat_realisation_taches',
            'workflow_taches',
            'livrables',
            'livrable_tache',
        ]);
    }

    public function test_architecture_and_view_types_include_table_kanban_and_evaluation(): void
    {
        $rtService = app(RealisationTacheService::class);
        $taService = app(TacheAffectationService::class);

        $this->assertInstanceOf(Base3Service::class, $rtService);
        $this->assertInstanceOf(CrudController::class, app(RealisationTacheController::class));
        $this->assertInstanceOf(Base3Service::class, $taService);
        $this->assertInstanceOf(CrudController::class, app(TacheAffectationController::class));

        $types = array_column($rtService->getViewTypes(), 'type');
        $this->assertSame(['table', 'kanban', 'table-evaluation'], $types);

        $customIndex = (string) file_get_contents(
            base_path('modules/PkgRealisationTache/resources/views/realisationTache/custom/_index.blade.php')
        );
        $this->assertStringNotContainsString('guide-aide-button', $customIndex);
        $this->assertStringNotContainsString('ViewStateService', $customIndex);
        $this->assertStringContainsString('btn-group btn-group-sm', $customIndex);
        $this->assertStringNotContainsString('viewTypeDropdown', $customIndex);

        $customKanban = (string) file_get_contents(
            base_path('modules/PkgRealisationTache/resources/views/realisationTache/custom/_kanban.blade.php')
        );
        $this->assertStringContainsString('gapp-kanban-board-4col', $customKanban);
        $this->assertStringContainsString('À faire', $customKanban);
        $this->assertStringContainsString('En cours', $customKanban);
        $this->assertStringContainsString('En validation', $customKanban);
        $this->assertStringContainsString('Terminé', $customKanban);
    }

    public function test_index_renders_kanban_and_evaluateur_defaults_to_table_evaluation(): void
    {
        $ctx = $this->createContext();

        $htmlRes = $this->actingAs($ctx['formateurUser'])
            ->get(route('realisationTaches.index'));
        $htmlRes->assertOk();
        $html = $htmlRes->getContent();
        $this->assertStringContainsString('kanban-container', $html);
        $this->assertStringContainsString('situation-pedagogique-container', $html);
        $this->assertStringContainsString('custom-etats-panel', $html);

        $jsonRes = $this->actingAs($ctx['formateurUser'])
            ->getJson(route('realisationTaches.index'));
        $jsonRes->assertOk()
            ->assertJsonPath('viewType', 'table');

        $viewTypes = array_column($jsonRes->json('viewTypes'), 'type');
        $this->assertSame(['table', 'kanban', 'table-evaluation'], $viewTypes);
        $this->assertNotEmpty($jsonRes->json('data.0.etat_options_by_workflow'));
        $this->assertArrayHasKey('tache_bareme', $jsonRes->json('data.0'));
        $this->assertArrayHasKey('is_live_coding_task', $jsonRes->json('data.0'));
        $this->assertArrayHasKey('formateur_id', $jsonRes->json('data.0'));
        $this->assertArrayHasKey('livrables_visibles', $jsonRes->json('data.0'));

        [$rt1, $rt2] = $ctx['rts'];
        $idsAsc = array_column($jsonRes->json('data'), 'id');
        $this->assertSame([$rt1->id, $rt2->id], array_values(array_intersect($idsAsc, [$rt1->id, $rt2->id])));
        $this->assertSame($rt1->tache->titre, collect($jsonRes->json('data'))->firstWhere('id', $rt1->id)['label']);

        $descRes = $this->actingAs($ctx['formateurUser'])
            ->getJson(route('realisationTaches.index', ['sort' => 'tache_ordre', 'dir' => 'desc']))->assertOk();
        $idsDesc = array_column($descRes->json('data'), 'id');
        $this->assertSame([$rt2->id, $rt1->id], array_values(array_intersect($idsDesc, [$rt1->id, $rt2->id])));

        // Évaluateur (non-formateur) => table-evaluation par défaut si view_type absent
        $this->actingAs($ctx['evaluateurUser'])->getJson(route('realisationTaches.index'))
            ->assertOk()->assertJsonPath('viewType', 'table-evaluation');
    }

    public function test_kanban_patch_inline_transition_valide_et_blocage_422_livrable_manquant(): void
    {
        $ctx = $this->createContext(withLivrableOnSecondTask: true);
        [$rtLibre, $rtAvecLivrable] = $ctx['rts'];

        $etatInProgress = $this->resolveEtatByWorkflowCode('IN_PROGRESS', $ctx['formateur']->id);
        $etatToApprove = $this->resolveEtatByWorkflowCode('TO_APPROVE', $ctx['formateur']->id);
        if (!$etatInProgress || !$etatToApprove) {
            $this->markTestSkipped('États IN_PROGRESS / TO_APPROVE absents.');
        }

        // Transition Kanban valide via patchInline (TODO -> IN_PROGRESS)
        $okRes = $this->actingAs($ctx['apprenantUser'])
            ->patchJson(route('realisationTaches.patchInline', ['id' => $rtLibre->id]), [
                'changes' => ['etat_realisation_tache_id' => $etatInProgress->id],
            ]);
        $okRes->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('item.workflow_code', 'IN_PROGRESS');

        // Transition Kanban bloquée 422 par livrable manquant (apprenant -> TO_APPROVE sur rtAvecLivrable)
        $beforeId = $rtAvecLivrable->etat_realisation_tache_id;
        $failRes = $this->actingAs($ctx['apprenantUser'])
            ->patchJson(route('realisationTaches.patchInline', ['id' => $rtAvecLivrable->id]), [
                'changes' => ['etat_realisation_tache_id' => $etatToApprove->id],
            ]);
        $failRes->assertStatus(422)
            ->assertJsonValidationErrors('etat_realisation_tache_id');

        $this->assertSame($beforeId, $rtAvecLivrable->fresh()->etat_realisation_tache_id);

        // Validation dynamique maxNote dans RealisationTacheRequest
        $this->actingAs($ctx['formateurUser'])
            ->putJson(route('realisationTaches.update', ['realisationTache' => $rtLibre->id]), [
                'tache_id' => $rtLibre->tache_id,
                'etat_realisation_tache_id' => $etatInProgress->id,
                'realisation_projet_id' => $rtLibre->realisation_projet_id,
                'dateDebut' => now()->format('Y-m-d H:i:s'),
                'cache_nombre_revisions' => 0,
                'tache_affectation_id' => $rtLibre->tache_affectation_id,
                'note' => 999,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('note');
    }

    public function test_filtre_situation_pedagogique_et_custom_etats(): void
    {
        $ctx = $this->createContext();
        [$rt1, $rt2] = $ctx['rts'];

        $etatInProgress = $this->resolveEtatByWorkflowCode('IN_PROGRESS', $ctx['formateur']->id);
        $etatPaused = $this->resolveEtatByWorkflowCode('PAUSED', $ctx['formateur']->id);
        if (!$etatInProgress || !$etatPaused) {
            $this->markTestSkipped('États IN_PROGRESS / PAUSED absents.');
        }

        Model::withoutEvents(static function () use ($rt1, $rt2, $etatInProgress, $etatPaused): void {
            $rt1->update(['etat_realisation_tache_id' => $etatInProgress->id]);
            $rt2->update(['etat_realisation_tache_id' => $etatPaused->id]);
        });

        // SITUATION_TRAVAIL inclut IN_PROGRESS et exclut PAUSED
        $travailRes = $this->actingAs($ctx['formateurUser'])
            ->getJson(route('realisationTaches.index', ['situation_pedagogique' => 'SITUATION_TRAVAIL']));
        $travailRes->assertOk();
        $travailIds = array_column($travailRes->json('data'), 'id');
        $this->assertContains($rt1->id, $travailIds);
        $this->assertNotContains($rt2->id, $travailIds);

        // SITUATION_CUSTOM avec PAUSED inclut PAUSED et exclut IN_PROGRESS
        $customRes = $this->actingAs($ctx['formateurUser'])
            ->getJson(route('realisationTaches.index', [
                'situation_pedagogique' => 'SITUATION_CUSTOM',
                'custom_etats' => 'PAUSED',
            ]));
        $customRes->assertOk();
        $customIds = array_column($customRes->json('data'), 'id');
        $this->assertContains($rt2->id, $customIds);
        $this->assertNotContains($rt1->id, $customIds);
    }

    public function test_tache_affectation_crud_et_update_seuil_live_coding(): void
    {
        $ctx = $this->createContext();
        $ta = $ctx['ta1'];

        $indexRes = $this->actingAs($ctx['formateurUser'])
            ->getJson(route('tacheAffectations.index'));
        $indexRes->assertOk();
        $this->assertContains($ta->id, array_column($indexRes->json('data'), 'id'));

        $this->actingAs($ctx['formateurUser'])
            ->patchJson(route('tacheAffectations.patchInline', ['id' => $ta->id]), [
                'changes' => ['seuil_live_coding' => 70],
            ])
            ->assertOk()
            ->assertJsonPath('item.seuil_live_coding', 70);

        // Apprenant interdit (403) sur updateSeuilLiveCoding ; Formateur autorisé (200)
        $this->actingAs($ctx['apprenantUser'])
            ->postJson(route('tacheAffectations.updateSeuilLiveCoding', ['id' => $ta->id]), [
                'seuil_live_coding' => 40,
            ])
            ->assertStatus(403);

        $this->actingAs($ctx['formateurUser'])
            ->postJson(route('tacheAffectations.updateSeuilLiveCoding', ['id' => $ta->id]), [
                'seuil_live_coding' => 40,
            ])
            ->assertOk()
            ->assertJsonPath('seuil', 40);

        $this->assertSame(40, (int) $ta->fresh()->seuil_live_coding);
    }

    public function test_remarque_evaluateur_restreint_au_role_evaluateur(): void
    {
        $ctx = $this->createContext();
        [$rt1] = $ctx['rts'];
        $etatInProgress = $this->resolveEtatByWorkflowCode('IN_PROGRESS', $ctx['formateur']->id);

        // Formateur (non-évaluateur) bloqué sur patchInline et sanitized sur PUT
        $this->actingAs($ctx['formateurUser'])
            ->patchJson(route('realisationTaches.patchInline', ['id' => $rt1->id]), [
                'changes' => ['remarque_evaluateur' => 'Modification formateur'],
            ])
            ->assertStatus(422);

        $this->actingAs($ctx['apprenantUser'])
            ->patchJson(route('realisationTaches.patchInline', ['id' => $rt1->id]), [
                'changes' => ['remarque_evaluateur' => 'Modification apprenant'],
            ])
            ->assertStatus(422);

        $this->actingAs($ctx['apprenantUser'])
            ->putJson(route('realisationTaches.update', ['realisationTache' => $rt1->id]), [
                'tache_id' => $rt1->tache_id,
                'etat_realisation_tache_id' => $etatInProgress?->id ?? $rt1->etat_realisation_tache_id,
                'realisation_projet_id' => $rt1->realisation_projet_id,
                'dateDebut' => now()->format('Y-m-d H:i:s'),
                'cache_nombre_revisions' => 0,
                'tache_affectation_id' => $rt1->tache_affectation_id,
                'remarque_evaluateur' => 'Modification interdite',
            ])
            ->assertOk();
        $this->assertNull($rt1->fresh()->remarque_evaluateur);

        $this->actingAs($ctx['formateurUser']);
        $this->assertThrows(
            static fn () => app(RealisationTacheService::class)->update($rt1->id, [
                'remarque_evaluateur' => 'Direct update interdit',
            ]),
            \Illuminate\Validation\ValidationException::class
        );
        $this->assertNull($rt1->fresh()->remarque_evaluateur);

        // Évaluateur autorisé via patchInline
        foreach (['edit-realisationTache', 'update-realisationTache'] as $pName) {
            $perm = Permission::firstOrCreate(['name' => $pName, 'guard_name' => 'web'], ['reference' => $pName]);
            $ctx['evaluateurUser']->givePermissionTo($perm);
        }

        $this->actingAs($ctx['evaluateurUser'])
            ->patchJson(route('realisationTaches.patchInline', ['id' => $rt1->id]), [
                'changes' => ['remarque_evaluateur' => 'Validation évaluateur OK'],
            ])
            ->assertOk();
        $this->assertSame('Validation évaluateur OK', $rt1->fresh()->remarque_evaluateur);
    }

    public function test_chat_whatsapp_crud_et_controle_auteur_strict(): void
    {
        $ctx = $this->createContext();
        [$rt1] = $ctx['rts'];

        // 1. Apprenant propriétaire poste un message
        $storeRes = $this->actingAs($ctx['apprenantUser'])
            ->postJson(route('realisationTaches.messages.store', ['realisationTache' => $rt1->id]), [
                'commentaire' => 'Question sur la tâche',
            ]);
        $storeRes->assertCreated()
            ->assertJsonPath('data.sender_role', 'apprenant')
            ->assertJsonPath('data.is_mine', true)
            ->assertJsonPath('data.is_edited', false)
            ->assertJsonPath('data.can_edit', true)
            ->assertJsonPath('data.can_delete', true);
        $msgId = $storeRes->json('data.id');

        // 2. Formateur lit le fil et ne peut ni modifier ni supprimer le message de l'apprenant (403)
        $this->actingAs($ctx['formateurUser'])
            ->getJson(route('realisationTaches.messages.index', ['realisationTache' => $rt1->id]))
            ->assertOk()
            ->assertJsonPath('data.0.id', $msgId)
            ->assertJsonPath('data.0.is_mine', false)
            ->assertJsonPath('data.0.can_edit', false)
            ->assertJsonPath('data.0.can_delete', false);

        $this->actingAs($ctx['formateurUser'])
            ->patchJson(route('realisationTaches.messages.update', ['realisationTache' => $rt1->id, 'message' => $msgId]), [
                'commentaire' => 'Piratage',
            ])
            ->assertStatus(403);

        $this->actingAs($ctx['formateurUser'])
            ->deleteJson(route('realisationTaches.messages.destroy', ['realisationTache' => $rt1->id, 'message' => $msgId]))
            ->assertStatus(403);

        // 3. Apprenant propriétaire modifie son message -> is_edited = true
        $this->actingAs($ctx['apprenantUser'])
            ->patchJson(route('realisationTaches.messages.update', ['realisationTache' => $rt1->id, 'message' => $msgId]), [
                'commentaire' => 'Question mise à jour',
            ])
            ->assertOk()
            ->assertJsonPath('data.commentaire', 'Question mise à jour')
            ->assertJsonPath('data.is_edited', true);

        // 4. Formateur répond, apprenant bloqué (403) sur le message du formateur, autre apprenant bloqué (403)
        $formMsgId = $this->actingAs($ctx['formateurUser'])
            ->postJson(route('realisationTaches.messages.store', ['realisationTache' => $rt1->id]), [
                'commentaire' => 'Réponse formateur',
            ])
            ->assertCreated()
            ->assertJsonPath('data.sender_role', 'formateur')
            ->json('data.id');

        $this->actingAs($ctx['apprenantUser'])
            ->patchJson(route('realisationTaches.messages.update', ['realisationTache' => $rt1->id, 'message' => $formMsgId]), [
                'commentaire' => 'Edit interdit',
            ])
            ->assertStatus(403);

        $otherApp = $this->createApprenantWithUser($ctx['groupe'], ['index-realisationTache']);
        $this->actingAs($otherApp['user'])
            ->getJson(route('realisationTaches.messages.index', ['realisationTache' => $rt1->id]))
            ->assertStatus(403);

        // 5. Garde must_change_password
        $ctx['apprenantUser']->forceFill(['must_change_password' => true])->save();
        $this->actingAs($ctx['apprenantUser'])
            ->getJson(route('realisationTaches.messages.index', ['realisationTache' => $rt1->id]))
            ->assertStatus(403);
        $ctx['apprenantUser']->forceFill(['must_change_password' => false])->save();

        // 6. Suppression par l'auteur
        $this->actingAs($ctx['apprenantUser'])
            ->deleteJson(route('realisationTaches.messages.destroy', ['realisationTache' => $rt1->id, 'message' => $msgId]))
            ->assertOk();
        $this->assertDatabaseMissing('commentaire_realisation_taches', ['id' => $msgId]);
    }

    private function createContext(bool $withLivrableOnSecondTask = false): array
    {
        $filiere = Filiere::query()->first();
        $annee = AnneeFormation::query()->first();
        $etatRp = EtatsRealisationProjet::query()->first();
        if (!$filiere || !$annee || !$etatRp) {
            $this->markTestSkipped('Données Filiere/AnneeFormation/EtatsRealisationProjet absentes.');
        }

        $groupe = $this->createGroupeFixture($filiere, $annee, 'KB');
        $perms = [
            'index-realisationTache', 'show-realisationTache', 'create-realisationTache', 'store-realisationTache',
            'edit-realisationTache', 'update-realisationTache', 'destroy-realisationTache',
            'index-tacheAffectation', 'show-tacheAffectation', 'edit-tacheAffectation', 'update-tacheAffectation',
        ];
        $formateurCtx = $this->createFormateurWithUser($perms, $groupe);
        $appCtx = $this->createApprenantWithUser($groupe, ['index-realisationTache', 'show-realisationTache', 'edit-realisationTache', 'update-realisationTache']);

        $evalRole = Role::firstOrCreate(['name' => Role::EVALUATEUR_ROLE, 'guard_name' => 'web'], ['reference' => Role::EVALUATEUR_ROLE]);
        foreach (['index-realisationTache', 'show-realisationTache'] as $pName) {
            $perm = Permission::firstOrCreate(['name' => $pName, 'guard_name' => 'web'], ['reference' => $pName]);
            $evalRole->givePermissionTo($perm);
        }
        $uid = Str::lower(Str::random(6));
        $evalUser = User::create([
            'name' => 'Eval ' . $uid,
            'email' => "eval_{$uid}@example.test",
            'password' => bcrypt('password'),
            'reference' => 'eval-usr-' . $uid,
            'must_change_password' => false,
        ]);
        $evalUser->assignRole($evalRole);
        $evaluateur = Evaluateur::create([
            'nom' => 'Eval',
            'prenom' => 'Test',
            'email' => "eval_{$uid}@example.test",
            'user_id' => $evalUser->id,
            'reference' => 'eval-' . $uid,
        ]);

        $etatTodo = $this->resolveEtatByWorkflowCode('TODO', $formateurCtx['formateur']->id);
        if (!$etatTodo) {
            $this->markTestSkipped('État TODO introuvable.');
        }

        $projet = $this->createProjetFixture([
            'filiere_id' => $filiere->id,
            'groupe_id' => $groupe->id,
            'formateur_id' => $formateurCtx['formateur']->id,
        ]);
        $tache1 = Tache::create([
            'ordre' => 1, 'priorite' => 1, 'titre' => 'Tâche Kanban 1 ' . $uid,
            'projet_id' => $projet->id, 'note' => 20, 'is_live_coding_task' => true,
            'seuil_live_coding' => 50, 'reference' => 't-kb1-' . $uid,
        ]);
        $tache2 = Tache::create([
            'ordre' => 2, 'priorite' => 2, 'titre' => 'Tâche Kanban 2 ' . $uid,
            'projet_id' => $projet->id, 'note' => 10, 'reference' => 't-kb2-' . $uid,
        ]);

        if ($withLivrableOnSecondTask) {
            $nature = NatureLivrable::first() ?? NatureLivrable::create(['nom' => 'Code', 'reference' => 'nat-' . $uid]);
            $livrable = Livrable::create([
                'titre' => 'Livrable requis ' . $uid, 'projet_id' => $projet->id,
                'nature_livrable_id' => $nature->id, 'reference' => 'liv-' . $uid,
            ]);
            $tache2->livrables()->attach($livrable->id);
        }

        $affectation = $this->createAffectationFixture($projet, $groupe, $annee);
        $affectation->evaluateurs()->sync([$evaluateur->id]);

        $ta1 = TacheAffectation::create([
            'tache_id' => $tache1->id, 'affectation_projet_id' => $affectation->id,
            'seuil_live_coding' => 50, 'pourcentage_realisation_cache' => 0, 'reference' => 'ta-kb1-' . $uid,
        ]);
        $ta2 = TacheAffectation::create([
            'tache_id' => $tache2->id, 'affectation_projet_id' => $affectation->id,
            'seuil_live_coding' => 50, 'pourcentage_realisation_cache' => 0, 'reference' => 'ta-kb2-' . $uid,
        ]);

        $rp = RealisationProjet::create([
            'affectation_projet_id' => $affectation->id, 'apprenant_id' => $appCtx['apprenant']->id,
            'etats_realisation_projet_id' => $etatRp->id, 'date_debut' => now(),
            'date_fin' => now()->addDays(7), 'reference' => 'rp-kb-' . $uid,
        ]);

        $rt1 = Model::withoutEvents(static fn () => RealisationTache::create([
            'tache_id' => $tache1->id, 'etat_realisation_tache_id' => $etatTodo->id, 'realisation_projet_id' => $rp->id,
            'tache_affectation_id' => $ta1->id, 'dateDebut' => now(), 'cache_nombre_revisions' => 0, 'reference' => 'rt-kb1-' . $uid,
        ]));
        $rt2 = Model::withoutEvents(static fn () => RealisationTache::create([
            'tache_id' => $tache2->id, 'etat_realisation_tache_id' => $etatTodo->id, 'realisation_projet_id' => $rp->id,
            'tache_affectation_id' => $ta2->id, 'dateDebut' => now(), 'cache_nombre_revisions' => 0, 'reference' => 'rt-kb2-' . $uid,
        ]));

        return [
            'groupe' => $groupe,
            'affectation' => $affectation,
            'formateur' => $formateurCtx['formateur'],
            'formateurUser' => $formateurCtx['user'],
            'apprenant' => $appCtx['apprenant'],
            'apprenantUser' => $appCtx['user'],
            'evaluateurUser' => $evalUser,
            'ta1' => $ta1,
            'rts' => [$rt1, $rt2],
        ];
    }

    public function test_index_view_data_and_json_avoid_mass_loading_and_preserve_show_contract(): void
    {
        $ctx = $this->createContext();
        [$rt1] = $ctx['rts'];
        $service = app(RealisationTacheService::class);

        DB::flushQueryLog();
        DB::enableQueryLog();
        $filterNames = $service->getFilterableFieldNames();
        $queriesForNames = DB::getQueryLog();
        DB::disableQueryLog();

        $this->assertSame([], $queriesForNames);
        $this->assertContains('situation_pedagogique', $filterNames);
        $this->assertContains('RealisationProjet.Affectation_projet_id', $filterNames);
        $this->assertContains('tache_id', $filterNames);

        $htmlRes = $this->actingAs($ctx['formateurUser'])
            ->get(route('realisationTaches.index'))
            ->assertOk();
        $htmlRes->assertViewHas('realisationTaches', static fn ($items) => $items->isEmpty());
        $htmlRes->assertViewHas('realisationProjets', static fn ($items) => $items->isEmpty());
        $htmlRes->assertViewHas('tacheAffectations', static fn ($items) => $items->isEmpty());

        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->actingAs($ctx['formateurUser'])
            ->getJson(route('realisationTaches.index', ['page' => 1]))
            ->assertOk();
        $jsonQueries = DB::getQueryLog();
        DB::disableQueryLog();

        foreach ($jsonQueries as $entry) {
            $sql = strtolower($entry['query'] ?? '');
            $this->assertStringNotContainsString('from `filieres` where `id` in', $sql);
        }

        $showRes = $this->actingAs($ctx['formateurUser'])
            ->getJson(route('realisationTaches.show', ['realisationTache' => $rt1->id]))
            ->assertOk()
            ->assertJsonPath('item.id', $rt1->id);

        foreach ([
            'evaluationRealisationTaches_count',
            'evaluationRealisationTaches_preview',
            'historiqueRealisationTaches_count',
            'historiqueRealisationTaches_preview',
            'realisationChapitres_count',
            'realisationChapitres_preview',
            'realisationUaProjets_count',
            'realisationUaProjets_preview',
            'realisationUaPrototypes_count',
            'realisationUaPrototypes_preview',
            'liveCodings_count',
            'liveCodings_preview',
            'presenceTacheAbsences_count',
            'presenceTacheAbsences_preview',
            'revisionTaches_count',
            'revisionTaches_preview',
            'suiviAccompagnements_count',
            'suiviAccompagnements_preview',
        ] as $key) {
            $this->assertArrayHasKey($key, $showRes->json('relations'));
        }
    }

    public function test_kanban_restriction_by_role_and_apprenant_filter(): void
    {
        $ctx = $this->createContext();

        // Formateur sans filtre apprenant => rabattu vers table
        $this->actingAs($ctx['formateurUser'])
            ->getJson(route('realisationTaches.index', ['view_type' => 'kanban']))
            ->assertOk()
            ->assertJsonPath('viewType', 'table');

        // Évaluateur pur sans filtre apprenant => rabattu vers table-evaluation
        $this->actingAs($ctx['evaluateurUser'])
            ->getJson(route('realisationTaches.index', ['view_type' => 'kanban']))
            ->assertOk()
            ->assertJsonPath('viewType', 'table-evaluation');

        // Formateur avec filtre apprenant => kanban autorisé
        $this->actingAs($ctx['formateurUser'])
            ->getJson(route('realisationTaches.index', [
                'view_type' => 'kanban',
                'RealisationProjet.Apprenant_id' => $ctx['apprenant']->id,
            ]))
            ->assertOk()
            ->assertJsonPath('viewType', 'kanban')
            ->assertJsonPath('meta.per_page', 1000);

        // Formateur avec filtre projet (AffectationProjet) => kanban autorisé
        $this->actingAs($ctx['formateurUser'])
            ->getJson(route('realisationTaches.index', [
                'view_type' => 'kanban',
                'RealisationProjet.Affectation_projet_id' => $ctx['affectation']->id,
            ]))
            ->assertOk()
            ->assertJsonPath('viewType', 'kanban')
            ->assertJsonPath('meta.per_page', 1000);

        // Apprenant seul sans filtre => kanban autorisé + sauvegarde de préférence vue en BDD
        $this->actingAs($ctx['apprenantUser'])
            ->postJson(route('realisationTaches.viewPreference'), ['view_type' => 'kanban'])
            ->assertOk()
            ->assertJsonPath('view_type', 'kanban');

        $this->actingAs($ctx['apprenantUser'])
            ->getJson(route('realisationTaches.index'))
            ->assertOk()
            ->assertJsonPath('viewType', 'kanban')
            ->assertJsonPath('meta.per_page', 1000);

        // Multi-rôle (formateur + apprenant) selon ActiveRoleService
        $multiUser = $ctx['formateurUser'];
        $multiUser->assignRole(Role::APPRENANT_ROLE);
        $activeRoleService = app(ActiveRoleService::class);

        $activeRoleService->setActiveRole($multiUser, Role::APPRENANT_ROLE);
        $this->actingAs($multiUser)
            ->getJson(route('realisationTaches.index', ['view_type' => 'kanban']))
            ->assertOk()
            ->assertJsonPath('viewType', 'kanban');

        $activeRoleService->setActiveRole($multiUser, Role::FORMATEUR_ROLE);
        $this->actingAs($multiUser)
            ->getJson(route('realisationTaches.index', ['view_type' => 'kanban']))
            ->assertOk()
            ->assertJsonPath('viewType', 'table');

        // Vue HTML index expose isKanbanApprenantOnly, les gardes UI et le Kanban sans scroll interne ni pagination
        $htmlRes = $this->actingAs($multiUser)->get(route('realisationTaches.index'))->assertOk();
        $htmlRes->assertViewHas('isKanbanApprenantOnly', false);
        $html = $htmlRes->getContent();
        $this->assertStringContainsString('initRealisationTacheKanbanGuard', $html);
        $this->assertStringContainsString('Sélectionnez un apprenant ou un projet dans les filtres pour activer le Kanban', $html);
        $this->assertStringContainsString('uniqueHeaderProjet', $html);
        $this->assertStringContainsString('uniqueHeaderApprenant', $html);
        $this->assertStringNotContainsString('height: calc(100vh - 220px)', $html);

        $customKanban = (string) file_get_contents(
            base_path('modules/PkgRealisationTache/resources/views/realisationTache/custom/_kanban.blade.php')
        );
        $this->assertStringNotContainsString('overflow-y: auto', $customKanban);
        $this->assertStringNotContainsString('paginationPages', $customKanban);
    }

    public function test_chat_typing_status_and_messages_index_typing_users(): void
    {
        $ctx = $this->createContext();
        [$rt1] = $ctx['rts'];

        $this->actingAs($ctx['apprenantUser'])
            ->postJson(route('realisationTaches.messages.typing', ['realisationTache' => $rt1->id]), [
                'typing' => true,
            ])
            ->assertOk()
            ->assertJsonPath('success', true);

        // Le formateur voit l'apprenant en train d'écrire, mais pas l'apprenant lui-même
        $this->actingAs($ctx['formateurUser'])
            ->getJson(route('realisationTaches.messages.index', ['realisationTache' => $rt1->id]))
            ->assertOk()
            ->assertJsonPath('typing_users.0.id', $ctx['apprenantUser']->id);

        $this->actingAs($ctx['apprenantUser'])
            ->getJson(route('realisationTaches.messages.index', ['realisationTache' => $rt1->id]))
            ->assertOk()
            ->assertJsonCount(0, 'typing_users');

        // Vidage du statut typing
        $this->actingAs($ctx['apprenantUser'])
            ->postJson(route('realisationTaches.messages.typing', ['realisationTache' => $rt1->id]), [
                'typing' => false,
            ])
            ->assertOk();

        $this->actingAs($ctx['formateurUser'])
            ->getJson(route('realisationTaches.messages.index', ['realisationTache' => $rt1->id]))
            ->assertOk()
            ->assertJsonCount(0, 'typing_users');

        // Autre apprenant refusé (403)
        $otherApp = $this->createApprenantWithUser($ctx['groupe'], ['index-realisationTache']);
        $this->actingAs($otherApp['user'])
            ->postJson(route('realisationTaches.messages.typing', ['realisationTache' => $rt1->id]), [
                'typing' => true,
            ])
            ->assertStatus(403);
    }

    public function test_edit_modal_fields_renders_whatsapp_colors_recap_polling_without_remarques_formateur_apprenant(): void
    {
        $ctx = $this->createContext();

        $this->actingAs($ctx['formateurUser']);
        $rendered = view('PkgRealisationTache::realisationTache._fields', [
            'isEvaluateur' => false,
            'taches' => collect(),
            'etatRealisationTaches' => collect(),
            'tachesMeta' => [],
            'etatsByFormateur' => ['__default__' => []],
        ])->render();

        $this->assertStringContainsString('card-outline card-success', $rendered);
        $this->assertStringContainsString('#efeae2', $rendered);
        $this->assertStringContainsString('#d9fdd3', $rendered);
        $this->assertStringContainsString('fas fa-comments', $rendered);
        $this->assertStringContainsString('fas fa-paper-plane', $rendered);
        $this->assertStringNotContainsString('fa-whatsapp', $rendered);
        $this->assertStringNotContainsString('remarques_formateur', $rendered);
        $this->assertStringNotContainsString('remarques_apprenant', $rendered);
        $this->assertStringContainsString('Informations générales', $rendered);
        $this->assertStringContainsString('currentCachedItem()?.projet_titre', $rendered);
        $this->assertStringContainsString('currentCachedItem()?.apprenant_nom', $rendered);
        $this->assertStringContainsString('currentCachedItem()?.equipes_apprenant', $rendered);
        $this->assertStringContainsString('startPolling', $rendered);
        $this->assertStringContainsString('1000', $rendered);
        $this->assertStringContainsString('performAutoSave', $rendered);
        $this->assertStringContainsString('pinFeedback', $rendered);
        $this->assertStringContainsString('realisation_projet_id', $rendered);
        $this->assertStringContainsString('tache_affectation_id', $rendered);
    }

    public function test_modal_put_update_without_hidden_required_fields_and_pin_chat_feedback(): void
    {
        $ctx = $this->createContext();
        [$rt1] = $ctx['rts'];
        $etatInProgress = $this->resolveEtatByWorkflowCode('IN_PROGRESS', $ctx['formateur']->id);
        if (!$etatInProgress) {
            $this->markTestSkipped('État IN_PROGRESS absent.');
        }

        // PUT partiel depuis la modale (même sans champs cachés obligatoires) met à jour la réalisation
        $this->actingAs($ctx['formateurUser'])
            ->putJson(route('realisationTaches.update', ['realisationTache' => $rt1->id]), [
                'tache_id' => $rt1->tache_id,
                'etat_realisation_tache_id' => $etatInProgress->id,
                'note' => 15,
            ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('item.etat_realisation_tache_id', $etatInProgress->id);

        $this->assertSame($etatInProgress->id, (int) $rt1->fresh()->etat_realisation_tache_id);

        // Formateur fixe un message du chat comme feedback principal
        $msgId = $this->actingAs($ctx['formateurUser'])
            ->postJson(route('realisationTaches.messages.store', ['realisationTache' => $rt1->id]), [
                'commentaire' => 'Bon travail sur les tests unitaires',
            ])
            ->assertCreated()
            ->json('data.id');

        // Apprenant interdit (403) sur pinFeedback
        $this->actingAs($ctx['apprenantUser'])
            ->postJson(route('realisationTaches.messages.pinFeedback', [
                'realisationTache' => $rt1->id,
                'message' => $msgId,
            ]))
            ->assertStatus(403);

        // Formateur fixe -> remarques_formateur mis à jour et renvoyé
        $this->actingAs($ctx['formateurUser'])
            ->postJson(route('realisationTaches.messages.pinFeedback', [
                'realisationTache' => $rt1->id,
                'message' => $msgId,
            ]))
            ->assertOk()
            ->assertJsonPath('pinned_feedback', 'Bon travail sur les tests unitaires')
            ->assertJsonPath('item.remarques_formateur_text', 'Bon travail sur les tests unitaires');

        $this->assertSame('Bon travail sur les tests unitaires', $rt1->fresh()->remarques_formateur);

        $this->actingAs($ctx['apprenantUser'])
            ->getJson(route('realisationTaches.messages.index', ['realisationTache' => $rt1->id]))
            ->assertOk()
            ->assertJsonPath('pinned_feedback', 'Bon travail sur les tests unitaires')
            ->assertJsonPath('data.0.is_pinned_feedback', true);
    }
}
