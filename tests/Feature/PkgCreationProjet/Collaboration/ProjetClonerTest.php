<?php

namespace Tests\Feature\PkgCreationProjet\Collaboration;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\Core\App\Exceptions\BlException;
use Modules\PkgCreationProjet\Models\Livrable;
use Modules\PkgCreationProjet\Models\NatureLivrable;
use Modules\PkgCreationProjet\Models\Projet;
use Modules\PkgCreationProjet\Models\Resource;
use Modules\PkgCreationProjet\Services\ProjetService;
use Modules\PkgCreationTache\Models\Tache;
use Modules\PkgFormation\Models\AnneeFormation;
use Modules\PkgFormation\Models\Filiere;
use Tests\Concerns\InteractsWithProjetFixtures;
use Tests\TestCase;

class ProjetClonerTest extends TestCase
{
    use DatabaseTransactions;
    use InteractsWithProjetFixtures;

    protected function setUp(): void
    {
        parent::setUp();
        $this->ensureProjetTestingTables(['projets', 'taches', 'livrables', 'resources', 'livrable_tache']);
    }

    public function test_cloner_projet_copies_taches_livrables_resources_and_pivot(): void
    {
        $filiere = Filiere::query()->first();
        $annee = AnneeFormation::query()->first();
        $nature = NatureLivrable::query()->first();
        if (!$filiere || !$annee || !$nature) {
            $this->markTestSkipped('Données Filiere/AnneeFormation/NatureLivrable absentes.');
        }

        $groupe = $this->createGroupeFixture($filiere, $annee, 'CLN');
        $sourceFormateur = $this->createFormateurWithUser(['index-projet'], $groupe);
        $targetFormateur = $this->createFormateurWithUser(['index-projet', 'clonerProjet-projet'], $groupe);
        $suffix = Str::lower(Str::random(5));

        $projet = $this->createProjetFixture([
            'ordre' => 2,
            'titre' => 'Projet Source ' . $suffix,
            'filiere_id' => $filiere->id,
            'groupe_id' => $groupe->id,
            'formateur_id' => $sourceFormateur['formateur']->id,
        ]);

        $tache = Tache::create([
            'ordre' => 1,
            'priorite' => 1,
            'titre' => 'Tâche à Cloner ' . $suffix,
            'projet_id' => $projet->id,
            'reference' => 'tache-cln-' . $suffix,
        ]);
        $livrable = Livrable::create([
            'titre' => 'Livrable à Cloner ' . $suffix,
            'nature_livrable_id' => $nature->id,
            'projet_id' => $projet->id,
            'reference' => 'liv-cln-' . $suffix,
        ]);
        DB::table('livrable_tache')->insert([
            'tache_id' => $tache->id,
            'livrable_id' => $livrable->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        Resource::create([
            'nom' => 'Ressource Clone ' . $suffix,
            'lien' => 'https://example.test/res',
            'projet_id' => $projet->id,
            'reference' => 'res-cln-' . $suffix,
        ]);

        $resp = $this->actingAs($targetFormateur['user'])
            ->getJson("/admin/PkgCreationProjet/projets/clonerProjet/{$projet->id}")
            ->assertOk()
            ->assertJson(['success' => true]);

        $clone = Projet::with(['taches.livrables', 'livrables', 'resources'])->findOrFail($resp->json('data.item.id'));
        $this->assertSame("Projet Source {$suffix} (Cloné)", $clone->titre);
        $this->assertSame($targetFormateur['formateur']->id, (int) $clone->formateur_id);
        $this->assertCount(1, $clone->taches);
        $this->assertCount(1, $clone->livrables);
        $this->assertCount(1, $clone->resources);
        $this->assertCount(1, $clone->taches->first()->livrables);
        $this->assertSame($livrable->titre, $clone->taches->first()->livrables->first()->titre);
    }

    public function test_cloner_projet_returns_403_without_permission_and_blocks_non_formateur(): void
    {
        $filiere = Filiere::query()->first();
        $annee = AnneeFormation::query()->first();
        if (!$filiere || !$annee) {
            $this->markTestSkipped('Données Filiere/AnneeFormation absentes.');
        }

        $groupe = $this->createGroupeFixture($filiere, $annee, 'CLF');
        $projet = $this->createProjetFixture(['filiere_id' => $filiere->id, 'groupe_id' => $groupe->id]);
        $apprenant = $this->createApprenantWithUser($groupe);

        $this->actingAs($apprenant['user'])
            ->getJson("/admin/PkgCreationProjet/projets/clonerProjet/{$projet->id}")
            ->assertStatus(403);

        $this->actingAs($apprenant['user']);
        $this->expectException(BlException::class);
        app(ProjetService::class)->clonerProjet($projet->id);
    }
}
