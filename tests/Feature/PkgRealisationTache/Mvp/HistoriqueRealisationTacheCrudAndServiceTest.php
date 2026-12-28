<?php

namespace Tests\Feature\PkgRealisationTache\Mvp;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\Core\Controllers\Base\Admin3Controller;
use Modules\Core\Controllers\Base\CrudController;
use Modules\Core\Services\Base3Service;
use Modules\PkgCreationTache\Models\Tache;
use Modules\PkgFormation\Models\AnneeFormation;
use Modules\PkgFormation\Models\Filiere;
use Modules\PkgNotification\Enums\NotificationType;
use Modules\PkgNotification\Models\Notification;
use Modules\PkgRealisationProjets\Models\EtatsRealisationProjet;
use Modules\PkgRealisationProjets\Models\RealisationProjet;
use Modules\PkgRealisationTache\Controllers\Base\BaseHistoriqueRealisationTacheController;
use Modules\PkgRealisationTache\Controllers\HistoriqueRealisationTacheController;
use Modules\PkgRealisationTache\Models\HistoriqueRealisationTache;
use Modules\PkgRealisationTache\Models\RealisationTache;
use Modules\PkgRealisationTache\Models\TacheAffectation;
use Modules\PkgRealisationTache\Services\HistoriqueRealisationTacheService;
use Tests\Concerns\InteractsWithProjetFixtures;
use Tests\TestCase;

class HistoriqueRealisationTacheCrudAndServiceTest extends TestCase
{
    use DatabaseTransactions;
    use InteractsWithProjetFixtures;

    protected function setUp(): void
    {
        parent::setUp();
        $this->ensureProjetTestingTables([
            'realisation_taches',
            'historique_realisation_taches',
            'etat_realisation_taches',
            'notifications',
        ]);
    }

    private function createContext(): array
    {
        $filiere = Filiere::query()->first();
        $annee = AnneeFormation::query()->first();
        $etatRp = EtatsRealisationProjet::query()->first();
        if (!$filiere || !$annee || !$etatRp) {
            $this->markTestSkipped('Données Filiere/AnneeFormation/EtatsRealisationProjet absentes.');
        }

        $groupe = $this->createGroupeFixture($filiere, $annee, 'HRT');
        $formateurCtx = $this->createFormateurWithUser([
            'index-historiqueRealisationTache',
            'show-historiqueRealisationTache',
            'create-historiqueRealisationTache',
            'store-historiqueRealisationTache',
            'edit-historiqueRealisationTache',
            'update-historiqueRealisationTache',
            'destroy-historiqueRealisationTache',
        ], $groupe);
        $appCtx = $this->createApprenantWithUser($groupe);

        $etatTodo = $this->resolveEtatByWorkflowCode('TODO', $formateurCtx['formateur']->id);
        if (!$etatTodo) {
            $this->markTestSkipped('État TODO introuvable.');
        }

        $projet = $this->createProjetFixture([
            'filiere_id' => $filiere->id,
            'groupe_id' => $groupe->id,
            'formateur_id' => $formateurCtx['formateur']->id,
        ]);
        $suffix = Str::lower(Str::random(5));
        $tache = Tache::create([
            'ordre' => 1,
            'priorite' => 1,
            'titre' => 'Tâche Hist ' . $suffix,
            'projet_id' => $projet->id,
            'reference' => 'tache-hist-' . $suffix,
        ]);
        $affectation = $this->createAffectationFixture($projet, $groupe, $annee);
        $ta = TacheAffectation::create([
            'tache_id' => $tache->id,
            'affectation_projet_id' => $affectation->id,
            'pourcentage_realisation_cache' => 0,
            'reference' => 'ta-hist-' . $suffix,
        ]);
        $rp = RealisationProjet::create([
            'affectation_projet_id' => $affectation->id,
            'apprenant_id' => $appCtx['apprenant']->id,
            'etats_realisation_projet_id' => $etatRp->id,
            'date_debut' => now(),
            'date_fin' => now()->addDays(7),
            'reference' => 'rp-hist-' . $suffix,
        ]);

        $rt = Model::withoutEvents(static fn () => RealisationTache::create([
            'tache_id' => $tache->id,
            'etat_realisation_tache_id' => $etatTodo->id,
            'realisation_projet_id' => $rp->id,
            'tache_affectation_id' => $ta->id,
            'dateDebut' => now(),
            'remarques_formateur' => 'Ancien feedback',
            'note' => 10,
            'reference' => 'rt-hist-' . $suffix,
        ]));

        return [
            'formateurUser' => $formateurCtx['user'],
            'apprenantUser' => $appCtx['user'],
            'groupe' => $groupe,
            'rt' => $rt,
        ];
    }

    public function test_architecture_v3_and_fr_translations(): void
    {
        $service = app(HistoriqueRealisationTacheService::class);
        $controller = app(HistoriqueRealisationTacheController::class);

        $this->assertInstanceOf(Base3Service::class, $service);
        $this->assertInstanceOf(CrudController::class, $controller);
        $this->assertInstanceOf(Admin3Controller::class, $controller);
        $this->assertSame('embedded_crud', BaseHistoriqueRealisationTacheController::GAPP_GENERATION_MODE);

        $this->assertSame('Réalisation des Tâches', __('PkgRealisationTache::PkgRealisationTache.name'));
        $this->assertSame('fas fa-laptop-code', __('PkgRealisationTache::PkgRealisationTache.icon'));
        $this->assertSame('Modification', __('PkgRealisationTache::historiqueRealisationTache.singular'));
        $this->assertSame('Historique des modifications', __('PkgRealisationTache::historiqueRealisationTache.plural'));

        $baseViews = 'modules/PkgRealisationTache/resources/views/historiqueRealisationTache';
        foreach (['create.blade.php', 'edit.blade.php', 'show.blade.php', '_edit.blade.php'] as $file) {
            $this->assertFileDoesNotExist(base_path("{$baseViews}/{$file}"));
        }
    }

    public function test_enregistrer_changement_feedback_notification_modal_edit_and_activity_window(): void
    {
        $ctx = $this->createContext();
        $rt = $ctx['rt'];
        $service = app(HistoriqueRealisationTacheService::class);

        $this->actingAs($ctx['formateurUser']);
        $service->enregistrerChangement($rt, [
            'note' => 18,
            'remarques_formateur' => 'Bravo <script>alert(1)</script> bien joué',
        ]);

        $hist = HistoriqueRealisationTache::where('realisation_tache_id', $rt->id)->latest('id')->first();
        $this->assertNotNull($hist);
        $this->assertTrue((bool) $hist->isFeedback);
        $this->assertStringNotContainsString('Note', $hist->changement);

        $notif = Notification::where('user_id', $ctx['apprenantUser']->id)
            ->where('type', NotificationType::FEEDBACK_FORMATEUR->value)
            ->latest('id')
            ->first();
        $this->assertNotNull($notif);
        $lien = (string) ($notif->data['lien'] ?? '');
        $this->assertStringContainsString('modal=edit', $lien);
        $this->assertStringNotContainsString('action=edit', $lien);
        $this->assertStringContainsString('contextKey=realisationTache.index', $lien);

        $this->assertTrue($service->hasUserActivityBetween(
            $ctx['formateurUser']->id,
            Carbon::now()->subMinutes(5),
            Carbon::now()->addMinutes(5)
        ));
        $this->assertFalse($service->hasUserActivityBetween(
            $ctx['formateurUser']->id,
            Carbon::now()->subDays(2),
            Carbon::now()->subDay()
        ));
    }

    public function test_crud_json_serialize_item_custom_table_and_permissions(): void
    {
        $ctx = $this->createContext();
        $rt = $ctx['rt'];

        $hist = HistoriqueRealisationTache::create([
            'realisation_tache_id' => $rt->id,
            'dateModification' => now()->subMinutes(10),
            'changement' => "Ligne 1 </br> <b>Ligne 2</b> <script>xss()</script>",
            'user_id' => $ctx['formateurUser']->id,
            'isFeedback' => false,
            'reference' => 'hist-ser-' . Str::random(6),
        ]);

        // Accès refusé sans permission
        $unauthorized = $this->createUserWithRole('no-hist-' . Str::lower(Str::random(6)));
        $this->actingAs($unauthorized)
            ->getJson('/admin/PkgRealisationTache/historiqueRealisationTaches')
            ->assertStatus(403);

        // JSON index expose champs formatés sans XSS
        $json = $this->actingAs($ctx['formateurUser'])
            ->getJson('/admin/PkgRealisationTache/historiqueRealisationTaches?realisation_tache_id=' . $rt->id)
            ->assertOk();

        $item = collect($json->json('data'))->firstWhere('id', $hist->id);
        $this->assertNotNull($item);
        $this->assertNotEmpty($item['dateModification_humain']);
        $this->assertNotEmpty($item['dateModification_tooltip']);
        $this->assertSame(['Ligne 1', 'Ligne 2 xss()'], $item['changement_lines']);
        $this->assertStringNotContainsString('</br>', $item['changement_text']);
        $this->assertStringNotContainsString('<script>', $item['changement_text']);

        // HTML index utilise la surcharge custom/_table.blade.php sans x-html
        $html = $this->actingAs($ctx['formateurUser'])
            ->get('/admin/PkgRealisationTache/historiqueRealisationTaches')
            ->assertOk()
            ->getContent();
        $this->assertStringContainsString('item.changement_lines', $html);
        $this->assertStringContainsString('item.dateModification_humain', $html);
        $this->assertStringContainsString("canItem('delete', item.id)", $html);

        // Store + Update + Delete HTTP JSON
        $storeRes = $this->actingAs($ctx['formateurUser'])
            ->postJson('/admin/PkgRealisationTache/historiqueRealisationTaches', [
                'changement' => 'Créé V3',
                'dateModification' => now()->format('Y-m-d H:i:s'),
                'realisation_tache_id' => $rt->id,
                'user_id' => $ctx['formateurUser']->id,
                'isFeedback' => false,
            ])
            ->assertStatus(201);
        $createdId = (int) $storeRes->json('item.id');

        $this->actingAs($ctx['formateurUser'])
            ->putJson("/admin/PkgRealisationTache/historiqueRealisationTaches/{$createdId}", [
                'changement' => 'Modifié V3',
                'dateModification' => now()->format('Y-m-d H:i:s'),
                'realisation_tache_id' => $rt->id,
                'user_id' => $ctx['formateurUser']->id,
                'isFeedback' => true,
            ])
            ->assertOk()
            ->assertJsonPath('item.changement', 'Modifié V3');

        $this->actingAs($ctx['formateurUser'])
            ->deleteJson("/admin/PkgRealisationTache/historiqueRealisationTaches/{$createdId}")
            ->assertOk();
        $this->assertNull(HistoriqueRealisationTache::find($createdId));
    }

    public function test_json_filter_by_realisation_tache_id_avoids_mass_loading_and_init_fields_filterable(): void
    {
        $ctx = $this->createContext();
        $rt = $ctx['rt'];

        $hist = HistoriqueRealisationTache::create([
            'realisation_tache_id' => $rt->id,
            'dateModification' => now(),
            'changement' => 'Filtre léger V3',
            'user_id' => $ctx['formateurUser']->id,
            'isFeedback' => false,
            'reference' => 'hist-flt-' . Str::random(6),
        ]);

        $service = app(HistoriqueRealisationTacheService::class);

        DB::flushQueryLog();
        DB::enableQueryLog();
        $fieldNames = $service->getFilterableFieldNames();
        $queriesForFieldNames = DB::getQueryLog();
        DB::disableQueryLog();

        $this->assertContains('realisation_tache_id', $fieldNames);
        $this->assertSame([], $queriesForFieldNames);

        $filters = $service->getFieldsFilterable();
        $this->assertNotContains('realisation_tache_id', array_column($filters, 'field'));

        DB::flushQueryLog();
        DB::enableQueryLog();
        $json = $this->actingAs($ctx['formateurUser'])
            ->getJson('/admin/PkgRealisationTache/historiqueRealisationTaches?realisation_tache_id=' . $rt->id)
            ->assertOk();
        $queries = DB::getQueryLog();
        DB::disableQueryLog();

        $this->assertContains($hist->id, array_column($json->json('data'), 'id'));

        foreach ($queries as $entry) {
            $sql = strtolower($entry['query'] ?? '');
            $this->assertStringNotContainsString(
                'from `historique_realisation_taches` where `historique_realisation_taches`.`id` in',
                $sql
            );
            $this->assertStringNotContainsString(
                'from `users` where `users`.`id` in (' . $ctx['formateurUser']->id . ',',
                $sql
            );
            if (str_contains($sql, 'from `realisation_taches` where `realisation_taches`.`id` in')) {
                $this->assertStringContainsString('`realisation_taches`.`id` in (' . $rt->id . ')', $sql);
            }
        }

        $htmlRes = $this->actingAs($ctx['formateurUser'])
            ->get('/admin/PkgRealisationTache/historiqueRealisationTaches')
            ->assertOk();
        $htmlRes->assertViewHas('realisationTaches', static fn ($items) => $items->isEmpty());
        $htmlRes->assertViewHas('users', static fn ($items) => $items->isEmpty());
    }

    public function test_historique_strict_realisation_tache_isolation_ownership_and_fillable_logging(): void
    {
        $ctx = $this->createContext();
        $rt = $ctx['rt'];
        $otherRt = Model::withoutEvents(static fn () => RealisationTache::create([
            'tache_id' => $rt->tache_id,
            'etat_realisation_tache_id' => $rt->etat_realisation_tache_id,
            'realisation_projet_id' => $rt->realisation_projet_id,
            'tache_affectation_id' => $rt->tache_affectation_id,
            'dateDebut' => now(),
            'reference' => 'rt-other-' . Str::lower(Str::random(5)),
        ]));

        $histMine = HistoriqueRealisationTache::create([
            'realisation_tache_id' => $rt->id,
            'dateModification' => now(),
            'changement' => 'État : En cours',
            'user_id' => $ctx['formateurUser']->id,
            'isFeedback' => false,
            'reference' => 'hist-iso-1-' . Str::random(5),
        ]);
        $histOther = HistoriqueRealisationTache::create([
            'realisation_tache_id' => $otherRt->id,
            'dateModification' => now(),
            'changement' => 'État : À valider',
            'user_id' => $ctx['formateurUser']->id,
            'isFeedback' => false,
            'reference' => 'hist-iso-2-' . Str::random(5),
        ]);

        // 1) Sans realisation_tache_id : 0 ligne retournée
        $this->actingAs($ctx['formateurUser'])
            ->getJson('/admin/PkgRealisationTache/historiqueRealisationTaches')
            ->assertOk()
            ->assertJsonPath('meta.total', 0)
            ->assertJsonCount(0, 'data');

        // 2) Avec realisation_tache_id : uniquement les lignes de cette tâche
        $scoped = $this->actingAs($ctx['formateurUser'])
            ->getJson('/admin/PkgRealisationTache/historiqueRealisationTaches?realisation_tache_id=' . $rt->id)
            ->assertOk();
        $ids = array_column($scoped->json('data'), 'id');
        $this->assertContains($histMine->id, $ids);
        $this->assertNotContains($histOther->id, $ids);

        // 3) Un autre apprenant ne peut voir ni la liste ni le show d'une tâche d'autrui
        $otherApprenant = $this->createApprenantWithUser($ctx['groupe'], [
            'index-historiqueRealisationTache',
            'show-historiqueRealisationTache',
        ]);
        $this->actingAs($otherApprenant['user'])
            ->getJson('/admin/PkgRealisationTache/historiqueRealisationTaches?realisation_tache_id=' . $rt->id)
            ->assertOk()
            ->assertJsonPath('meta.total', 0);
        $this->actingAs($otherApprenant['user'])
            ->getJson('/admin/PkgRealisationTache/historiqueRealisationTaches/' . $histMine->id)
            ->assertStatus(403);

        // 4) enregistrerChangement ignore les clés non-fillable (ex. labelProjets => [])
        $this->actingAs($ctx['formateurUser']);
        app(HistoriqueRealisationTacheService::class)->enregistrerChangement($rt, [
            'labelProjets' => [],
            'remarques_apprenant' => 'Question ciblée',
        ]);
        $logged = HistoriqueRealisationTache::where('realisation_tache_id', $rt->id)->latest('id')->first();
        $this->assertNotNull($logged);
        $this->assertStringNotContainsString('labelProjets', $logged->changement);
        $this->assertStringContainsString('Question ciblée', $logged->changement);
    }
}
