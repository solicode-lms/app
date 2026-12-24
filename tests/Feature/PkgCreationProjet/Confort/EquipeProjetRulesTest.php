<?php

namespace Tests\Feature\PkgCreationProjet\Confort;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Modules\Core\App\Exceptions\BlException;
use Modules\PkgApprenants\Models\Apprenant;
use Modules\PkgApprenants\Models\Groupe;
use Modules\PkgCreationProjet\Services\EquipeProjetService;
use Modules\PkgCreationTache\Models\Tache;
use Modules\PkgFormation\Models\AnneeFormation;
use Modules\PkgRealisationProjets\Models\EtatsRealisationProjet;
use Modules\PkgRealisationProjets\Models\RealisationProjet;
use Modules\PkgRealisationTache\Models\EtatRealisationTache;
use Modules\PkgRealisationTache\Models\RealisationTache;
use Modules\PkgRealisationTache\Models\TacheAffectation;
use Tests\Concerns\InteractsWithProjetFixtures;
use Tests\TestCase;

class EquipeProjetRulesTest extends TestCase
{
    use DatabaseTransactions;
    use InteractsWithProjetFixtures;

    protected function setUp(): void
    {
        parent::setUp();
        $this->ensureProjetTestingTables(['projets', 'equipe_projets', 'realisation_taches']);
    }

    public function test_equipe_projet_apprenants_by_projet_and_crud(): void
    {
        $user = $this->createUserWithRole('root', [
            'index-equipeProjet', 'show-equipeProjet', 'create-equipeProjet',
            'store-equipeProjet', 'edit-equipeProjet', 'update-equipeProjet', 'destroy-equipeProjet',
        ]);

        $groupeA = Groupe::whereHas('apprenants', static fn ($q) => $q->where('actif', true))->first();
        if (!$groupeA) {
            $this->markTestSkipped('Aucun groupe avec apprenants actifs disponible.');
        }

        $projetA = $this->createProjetFixture(['filiere_id' => $groupeA->filiere_id, 'groupe_id' => $groupeA->id]);
        $apprenantA = $groupeA->apprenants()->where('actif', true)->first();

        $this->actingAs($user)->get('/admin/PkgCreationProjet/equipeProjets')->assertOk()->assertSee('dataGrid', false);

        $resp = $this->actingAs($user)
            ->getJson("/admin/PkgCreationProjet/equipeProjets/apprenants-by-projet?projet_id={$projetA->id}")
            ->assertOk()
            ->assertJsonStructure(['apprenants']);

        $returnedIds = collect($resp->json('apprenants'))->pluck('id')->all();
        $this->assertContains($apprenantA->id, $returnedIds);

        $horsGroupe = Apprenant::where('actif', true)
            ->whereDoesntHave('groupes', static fn ($q) => $q->where('groupes.id', $groupeA->id))
            ->first();
        if ($horsGroupe) {
            $this->assertNotContains($horsGroupe->id, $returnedIds);
        }

        $suffix = Str::lower(Str::random(5));
        $storeResp = $this->actingAs($user)->postJson('/admin/PkgCreationProjet/equipeProjets', [
            'nom' => 'Équipe Confort ' . $suffix,
            'projet_id' => $projetA->id,
            'apprenants' => [$apprenantA->id],
            'description' => '<p>Description équipe</p>',
        ])->assertStatus(201)->assertJson(['success' => true]);

        $equipeId = $storeResp->json('item.id');

        $this->actingAs($user)->putJson("/admin/PkgCreationProjet/equipeProjets/{$equipeId}", [
            'nom' => 'Équipe Modifiée ' . $suffix,
            'projet_id' => $projetA->id,
            'apprenants' => [$apprenantA->id],
            'description' => '<p>Description modifiée</p>',
        ])->assertOk()->assertJson(['success' => true]);
    }

    public function test_equipe_projet_before_update_rules_blocks_removal_when_task_is_not_todo(): void
    {
        $user = $this->createUserWithRole('root', [
            'index-equipeProjet', 'store-equipeProjet', 'update-equipeProjet',
        ]);

        $groupeA = Groupe::whereHas('apprenants', static fn ($q) => $q->where('actif', true))->first();
        $annee = AnneeFormation::query()->first();
        $etatRp = EtatsRealisationProjet::query()->first();
        $nonTodoEtat = EtatRealisationTache::withoutGlobalScopes()
            ->whereHas('workflowTache', static fn ($q) => $q->where('code', '!=', 'TODO'))
            ->first();

        if (!$groupeA || !$annee || !$etatRp || !$nonTodoEtat) {
            $this->markTestSkipped('Données de référence absentes pour ce test.');
        }

        $projetA = $this->createProjetFixture(['filiere_id' => $groupeA->filiere_id, 'groupe_id' => $groupeA->id]);
        $apprenantA = $groupeA->apprenants()->where('actif', true)->first();
        $suffix = Str::lower(Str::random(5));

        $equipeId = $this->actingAs($user)->postJson('/admin/PkgCreationProjet/equipeProjets', [
            'nom' => 'Équipe Blocage ' . $suffix,
            'projet_id' => $projetA->id,
            'apprenants' => [$apprenantA->id],
        ])->assertStatus(201)->json('item.id');

        Model::withoutEvents(function () use ($projetA, $groupeA, $equipeId, $apprenantA, $nonTodoEtat, $annee, $etatRp, $suffix): void {
            $tache = Tache::create([
                'ordre' => 1,
                'priorite' => 1,
                'titre' => 'Tâche Équipe ' . $suffix,
                'projet_id' => $projetA->id,
                'equipe_projet_id' => $equipeId,
                'reference' => 'tache-eq-' . $suffix,
            ]);
            $affectation = $this->createAffectationFixture($projetA, $groupeA, $annee, [], false);
            $rp = RealisationProjet::create([
                'affectation_projet_id' => $affectation->id,
                'apprenant_id' => $apprenantA->id,
                'etats_realisation_projet_id' => $etatRp->id,
                'date_debut' => now(),
                'date_fin' => now()->addDays(7),
                'reference' => 'rp-eq-' . $suffix,
            ]);
            $ta = TacheAffectation::create([
                'tache_id' => $tache->id,
                'affectation_projet_id' => $affectation->id,
                'pourcentage_realisation_cache' => 0,
                'reference' => 'ta-eq-' . $suffix,
            ]);
            RealisationTache::create([
                'tache_id' => $tache->id,
                'etat_realisation_tache_id' => $nonTodoEtat->id,
                'realisation_projet_id' => $rp->id,
                'tache_affectation_id' => $ta->id,
                'dateDebut' => now(),
                'cache_nombre_revisions' => 0,
                'reference' => 'rt-eq-' . $suffix,
            ]);
        });

        $this->actingAs($user);
        $this->expectException(BlException::class);
        app(EquipeProjetService::class)->update($equipeId, [
            'nom' => 'Équipe Blocage ' . $suffix,
            'projet_id' => $projetA->id,
            'apprenants' => [],
        ]);
    }
}
