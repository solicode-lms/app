<?php

namespace Tests\Feature\PkgRealisationTache\Mvp;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Modules\PkgCreationProjet\Models\Livrable;
use Modules\PkgCreationProjet\Models\NatureLivrable;
use Modules\PkgCreationTache\Models\Tache;
use Modules\PkgFormation\Models\AnneeFormation;
use Modules\PkgFormation\Models\Filiere;
use Modules\PkgRealisationProjets\Models\LivrablesRealisation;
use Modules\PkgRealisationProjets\Models\RealisationProjet;
use Modules\PkgRealisationProjets\Models\EtatsRealisationProjet;
use Modules\PkgRealisationProjets\Services\LivrablesRealisationService;
use Modules\PkgRealisationProjets\Services\RealisationProjetService;
use Modules\PkgRealisationTache\Models\RealisationTache;
use Modules\PkgRealisationTache\Models\TacheAffectation;
use Modules\PkgRealisationTache\Services\RealisationTacheService;
use Tests\Concerns\InteractsWithProjetFixtures;
use Tests\TestCase;

class RealisationTacheLivrablesModalTest extends TestCase
{
    use DatabaseTransactions;
    use InteractsWithProjetFixtures;

    protected function setUp(): void
    {
        parent::setUp();
        $this->ensureProjetTestingTables([
            'realisation_taches',
            'realisation_projets',
            'livrables_realisations',
            'livrables',
            'livrable_tache',
            'etat_realisation_taches',
            'workflow_taches',
        ]);
    }

    private function buildContext(): array
    {
        $filiere = Filiere::query()->first() ?? $this->createFiliereFixture('LIV');
        $annee = AnneeFormation::query()->first();
        $nature = NatureLivrable::query()->first();
        $etatRp = EtatsRealisationProjet::query()->first();
        $etatRt = $this->resolveEtatByWorkflowCode('TODO');

        if (!$annee || !$nature || !$etatRp || !$etatRt) {
            $this->markTestSkipped('Données de référence manquantes pour le test livrables.');
        }

        $suffix = Str::lower(Str::random(6));
        $groupe = $this->createGroupeFixture($filiere, $annee, 'LIV');

        $formateurCtx = $this->createFormateurWithUser([
            'index-realisationProjet', 'show-realisationProjet',
            'index-realisationTache', 'show-realisationTache',
            'index-livrablesRealisation', 'show-livrablesRealisation',
            'create-livrablesRealisation', 'store-livrablesRealisation',
            'edit-livrablesRealisation', 'update-livrablesRealisation',
            'destroy-livrablesRealisation',
        ], $groupe);

        $apprenantPerms = [
            'index-realisationProjet', 'show-realisationProjet',
            'index-realisationTache', 'show-realisationTache',
            'index-livrablesRealisation', 'show-livrablesRealisation',
            'create-livrablesRealisation', 'store-livrablesRealisation',
            'edit-livrablesRealisation', 'update-livrablesRealisation',
            'destroy-livrablesRealisation',
        ];
        $app1Ctx = $this->createApprenantWithUser($groupe, $apprenantPerms);
        $appPeerCtx = $this->createApprenantWithUser($groupe, $apprenantPerms);

        $projet1 = $this->createProjetFixture([
            'filiere_id' => $filiere->id,
            'groupe_id' => $groupe->id,
            'formateur_id' => $formateurCtx['formateur']->id,
            'titre' => 'Projet Livrables 1 ' . $suffix,
        ]);
        $projet2 = $this->createProjetFixture([
            'filiere_id' => $filiere->id,
            'groupe_id' => $groupe->id,
            'formateur_id' => $formateurCtx['formateur']->id,
            'titre' => 'Projet Livrables 2 ' . $suffix,
        ]);

        $livrableVisible = Livrable::create([
            'titre' => 'Repo GitHub ' . $suffix,
            'nature_livrable_id' => $nature->id,
            'projet_id' => $projet1->id,
            'is_affichable_seulement_par_formateur' => false,
            'reference' => 'liv-vis-' . $suffix,
        ]);
        $livrableFormateurOnly = Livrable::create([
            'titre' => 'Grille Formateur ' . $suffix,
            'nature_livrable_id' => $nature->id,
            'projet_id' => $projet1->id,
            'is_affichable_seulement_par_formateur' => true,
            'reference' => 'liv-frm-' . $suffix,
        ]);
        $livrableAutreProjet = Livrable::create([
            'titre' => 'Livrable Autre Projet ' . $suffix,
            'nature_livrable_id' => $nature->id,
            'projet_id' => $projet2->id,
            'is_affichable_seulement_par_formateur' => false,
            'reference' => 'liv-oth-' . $suffix,
        ]);

        $tache1 = Tache::withoutEvents(fn () => Tache::create([
            'ordre' => 1,
            'priorite' => 1,
            'titre' => 'Tâche Livrable ' . $suffix,
            'projet_id' => $projet1->id,
            'note' => 10,
            'reference' => 'tch-liv1-' . $suffix,
        ]));
        $tache1->livrables()->attach([$livrableVisible->id]);

        $tache2 = Tache::withoutEvents(fn () => Tache::create([
            'ordre' => 2,
            'priorite' => 2,
            'titre' => 'Tâche Projet 2 ' . $suffix,
            'projet_id' => $projet2->id,
            'note' => 10,
            'reference' => 'tch-liv2-' . $suffix,
        ]));

        $aff1 = $this->createAffectationFixture($projet1, $groupe, $annee);
        $aff2 = $this->createAffectationFixture($projet2, $groupe, $annee);

        $ta1 = TacheAffectation::create([
            'tache_id' => $tache1->id,
            'affectation_projet_id' => $aff1->id,
            'seuil_live_coding' => 50,
            'pourcentage_realisation_cache' => 0,
            'reference' => 'ta-liv1-' . $suffix,
        ]);
        $ta2 = TacheAffectation::create([
            'tache_id' => $tache2->id,
            'affectation_projet_id' => $aff2->id,
            'seuil_live_coding' => 50,
            'pourcentage_realisation_cache' => 0,
            'reference' => 'ta-liv2-' . $suffix,
        ]);

        $rpApp1 = RealisationProjet::withoutEvents(fn () => RealisationProjet::create([
            'affectation_projet_id' => $aff1->id,
            'apprenant_id' => $app1Ctx['apprenant']->id,
            'etats_realisation_projet_id' => $etatRp->id,
            'date_debut' => now()->format('Y-m-d H:i:s'),
            'cache_nombre_tentatives_prototype' => 0,
            'reference' => 'rp-liv1-' . $suffix,
        ]));
        $rpApp1Proj2 = RealisationProjet::withoutEvents(fn () => RealisationProjet::create([
            'affectation_projet_id' => $aff2->id,
            'apprenant_id' => $app1Ctx['apprenant']->id,
            'etats_realisation_projet_id' => $etatRp->id,
            'date_debut' => now()->format('Y-m-d H:i:s'),
            'cache_nombre_tentatives_prototype' => 0,
            'reference' => 'rp-liv1-p2-' . $suffix,
        ]));
        $rpPeer = RealisationProjet::withoutEvents(fn () => RealisationProjet::create([
            'affectation_projet_id' => $aff1->id,
            'apprenant_id' => $appPeerCtx['apprenant']->id,
            'etats_realisation_projet_id' => $etatRp->id,
            'date_debut' => now()->format('Y-m-d H:i:s'),
            'cache_nombre_tentatives_prototype' => 0,
            'reference' => 'rp-liv-peer-' . $suffix,
        ]));

        $rtApp1 = RealisationTache::withoutEvents(fn () => RealisationTache::create([
            'tache_id' => $tache1->id,
            'realisation_projet_id' => $rpApp1->id,
            'tache_affectation_id' => $ta1->id,
            'etat_realisation_tache_id' => $etatRt->id,
            'dateDebut' => now()->format('Y-m-d H:i:s'),
            'reference' => 'rt-liv1-' . $suffix,
        ]));
        $rtApp1Proj2 = RealisationTache::withoutEvents(fn () => RealisationTache::create([
            'tache_id' => $tache2->id,
            'realisation_projet_id' => $rpApp1Proj2->id,
            'tache_affectation_id' => $ta2->id,
            'etat_realisation_tache_id' => $etatRt->id,
            'dateDebut' => now()->format('Y-m-d H:i:s'),
            'reference' => 'rt-liv1-p2-' . $suffix,
        ]));

        return compact(
            'suffix', 'formateurCtx', 'app1Ctx', 'appPeerCtx',
            'livrableVisible', 'livrableFormateurOnly', 'livrableAutreProjet',
            'rpApp1', 'rpApp1Proj2', 'rpPeer', 'rtApp1', 'rtApp1Proj2'
        );
    }

    public function test_realisation_projet_exposes_quick_livrables_modal_and_direct_taches_filter(): void
    {
        $ctx = $this->buildContext();
        $appUser = $ctx['app1Ctx']['user'];

        $html = $this->actingAs($appUser)
            ->get(route('realisationProjets.index'))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('realisationProjet.quickLivrables', $html);
        $this->assertStringContainsString('realisation-projet:open-livrables', $html);
        $this->assertStringContainsString('item.realisation_taches_url', $html);
        $this->assertStringContainsString('item.can_manage_livrables', $html);

        $service = app(RealisationProjetService::class);
        $this->actingAs($appUser);
        $ownSerialized = $service->serializeItem($ctx['rpApp1']->fresh());
        $peerSerialized = $service->serializeItem($ctx['rpPeer']->fresh());

        $this->assertTrue($ownSerialized['can_manage_livrables']);
        $this->assertFalse($peerSerialized['can_manage_livrables']);
        $this->assertStringContainsString(
            'filters[realisation_projet_id]=' . $ctx['rpApp1']->id,
            (string) $ownSerialized['realisation_taches_url']
        );

        // Navigation directe filtrée vers RealisationTache
        $filteredJson = $this->actingAs($appUser)
            ->getJson(route('realisationTaches.index') . '?filters[realisation_projet_id]=' . $ctx['rpApp1']->id)
            ->assertOk()
            ->json('data');

        $ids = collect($filteredJson)->pluck('id')->all();
        $this->assertContains($ctx['rtApp1']->id, $ids);
        $this->assertNotContains($ctx['rtApp1Proj2']->id, $ids);
    }

    public function test_realisation_tache_renders_native_livrables_modal_and_gates_by_role(): void
    {
        $ctx = $this->buildContext();
        $appUser = $ctx['app1Ctx']['user'];
        $formateurUser = $ctx['formateurCtx']['user'];

        $html = $this->actingAs($appUser)
            ->get(route('realisationTaches.index'))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('realisationTache-livrablesRealisations-form-modal', $html);
        $this->assertStringContainsString('realisationTache.livrablesRealisations', $html);
        $this->assertStringContainsString('openCreateLivrable', $html);
        $this->assertStringContainsString('openEditLivrable', $html);
        $this->assertStringContainsString('deleteLivrable', $html);

        $evalPartial = (string) file_get_contents(
            base_path('modules/PkgRealisationTache/resources/views/realisationTache/custom/_table_evaluation.blade.php')
        );
        $this->assertStringNotContainsString('realisation-tache:open-livrables', $evalPartial);

        $service = app(RealisationTacheService::class);
        $this->actingAs($appUser);
        $appSerialized = $service->serializeItem($ctx['rtApp1']->fresh());
        $this->assertTrue($appSerialized['can_manage_livrables']);

        $this->actingAs($formateurUser);
        $formSerialized = $service->serializeItem($ctx['rtApp1']->fresh());
        $this->assertFalse($formSerialized['can_manage_livrables']);
    }

    public function test_livrables_realisation_apprenant_crud_and_security_rules(): void
    {
        $ctx = $this->buildContext();
        $appUser = $ctx['app1Ctx']['user'];
        $peerUser = $ctx['appPeerCtx']['user'];
        $suffix = $ctx['suffix'];

        // 1. Livrable d'un autre projet -> 422
        $this->actingAs($appUser)
            ->postJson(route('livrablesRealisations.store'), [
                'livrable_id' => $ctx['livrableAutreProjet']->id,
                'lien' => 'https://github.com/solicode/wrong-proj-' . $suffix,
                'titre' => 'Hors projet',
                'realisation_projet_id' => $ctx['rpApp1']->id,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['livrable_id']);

        // 2. Livrable réservé au formateur -> 422
        $this->actingAs($appUser)
            ->postJson(route('livrablesRealisations.store'), [
                'livrable_id' => $ctx['livrableFormateurOnly']->id,
                'lien' => 'https://github.com/solicode/form-only-' . $suffix,
                'titre' => 'Réservé formateur',
                'realisation_projet_id' => $ctx['rpApp1']->id,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['livrable_id']);

        // 3. Création sur la réalisation d'un camarade -> 403
        $this->actingAs($appUser)
            ->postJson(route('livrablesRealisations.store'), [
                'livrable_id' => $ctx['livrableVisible']->id,
                'lien' => 'https://github.com/solicode/peer-' . $suffix,
                'titre' => 'Camarade',
                'realisation_projet_id' => $ctx['rpPeer']->id,
            ])
            ->assertForbidden();

        // 4. Création valide par l'apprenant propriétaire -> 201
        $storeRes = $this->actingAs($appUser)
            ->postJson(route('livrablesRealisations.store'), [
                'livrable_id' => $ctx['livrableVisible']->id,
                'lien' => 'https://github.com/solicode/valid-' . $suffix,
                'titre' => 'Mon dépôt ' . $suffix,
                'description' => '<p>Dépôt initial</p>',
                'realisation_projet_id' => $ctx['rpApp1']->id,
            ])
            ->assertStatus(201);

        $createdId = (int) $storeRes->json('item.id');
        $this->assertGreaterThan(0, $createdId);

        // 5. Doublon (realisation_projet_id, livrable_id) -> 422
        $this->actingAs($appUser)
            ->postJson(route('livrablesRealisations.store'), [
                'livrable_id' => $ctx['livrableVisible']->id,
                'lien' => 'https://github.com/solicode/dup-' . $suffix,
                'titre' => 'Doublon',
                'realisation_projet_id' => $ctx['rpApp1']->id,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['livrable_id']);

        // 6. Modification par le camarade -> 403
        $this->actingAs($peerUser)
            ->putJson(route('livrablesRealisations.update', ['livrablesRealisation' => $createdId]), [
                'livrable_id' => $ctx['livrableVisible']->id,
                'lien' => 'https://github.com/solicode/hack-' . $suffix,
                'titre' => 'Piraté',
                'realisation_projet_id' => $ctx['rpApp1']->id,
            ])
            ->assertForbidden();

        // 7. Modification valide par le propriétaire -> 200
        $this->actingAs($appUser)
            ->putJson(route('livrablesRealisations.update', ['livrablesRealisation' => $createdId]), [
                'livrable_id' => $ctx['livrableVisible']->id,
                'lien' => 'https://github.com/solicode/updated-' . $suffix,
                'titre' => 'Mon dépôt MAJ ' . $suffix,
                'description' => '<p>Dépôt mis à jour</p>',
                'realisation_projet_id' => $ctx['rpApp1']->id,
            ])
            ->assertOk()
            ->assertJsonPath('item.titre', 'Mon dépôt MAJ ' . $suffix);

        // 8. Suppression par le camarade -> 403, puis par le propriétaire -> 200
        $this->actingAs($peerUser)
            ->deleteJson(route('livrablesRealisations.destroy', ['livrablesRealisation' => $createdId]))
            ->assertForbidden();

        $this->actingAs($appUser)
            ->deleteJson(route('livrablesRealisations.destroy', ['livrablesRealisation' => $createdId]))
            ->assertOk();
        $this->assertNull(LivrablesRealisation::find($createdId));

        // 9. Auto-remplissage de `titre` par LivrablesRealisationService::beforeCreateRules si vide
        $this->actingAs($appUser);
        $autoCreated = app(LivrablesRealisationService::class)->create([
            'livrable_id' => $ctx['livrableVisible']->id,
            'lien' => 'https://github.com/solicode/autotitre-' . $suffix,
            'titre' => '',
            'realisation_projet_id' => $ctx['rpApp1']->id,
            'reference' => 'lr-auto-' . $suffix,
        ]);
        $this->assertSame($ctx['livrableVisible']->titre, $autoCreated->titre);
    }
}
