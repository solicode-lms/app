<?php

namespace Tests\Feature\PkgCreationProjet\Collaboration;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Modules\PkgCompetences\Models\Chapitre;
use Modules\PkgCompetences\Models\MicroCompetence;
use Modules\PkgCompetences\Models\UniteApprentissage;
use Modules\PkgCreationProjet\Models\NatureLivrable;
use Modules\PkgCreationProjet\Models\Projet;
use Modules\PkgFormation\Models\AnneeFormation;
use Modules\PkgSessions\Models\AlignementUa;
use Modules\PkgSessions\Models\LivrableSession;
use Tests\Concerns\InteractsWithProjetFixtures;
use Tests\TestCase;

class ProjetFromSessionTest extends TestCase
{
    use DatabaseTransactions;
    use InteractsWithProjetFixtures;

    protected function setUp(): void
    {
        parent::setUp();
        $this->ensureProjetTestingTables(['projets', 'session_formations', 'alignement_uas', 'taches', 'mobilisation_uas']);
    }

    public function test_data_calcul_from_session_and_store_initializes_structure(): void
    {
        $micro = MicroCompetence::with('competence.module.filiere')->first();
        $annee = AnneeFormation::query()->first();
        if (!$micro || !$micro->competence?->module?->filiere || !$annee) {
            $this->markTestSkipped('Données MicroCompetence/Filiere/AnneeFormation absentes.');
        }

        $filiere = $micro->competence->module->filiere;
        $groupe = $this->createGroupeFixture($filiere, $annee, 'SES');
        $owner = $this->createFormateurWithUser(['index-projet', 'create-projet', 'store-projet'], $groupe);

        $suffix = Str::lower(Str::random(5));
        $ua = UniteApprentissage::create([
            'ordre' => 888,
            'code' => 'UA-SES-' . $suffix,
            'nom' => 'UA Session ' . $suffix,
            'micro_competence_id' => $micro->id,
            'reference' => 'ua-ses-' . $suffix,
        ]);
        Chapitre::create([
            'ordre' => 1,
            'code' => 'CH-SES-' . $suffix,
            'nom' => 'Chapitre Session ' . $suffix,
            'unite_apprentissage_id' => $ua->id,
            'reference' => 'ch-ses-' . $suffix,
        ]);

        $session = $this->createSessionFormationFixture($filiere, $annee);
        AlignementUa::create([
            'ordre' => 1,
            'unite_apprentissage_id' => $ua->id,
            'session_formation_id' => $session->id,
            'description' => 'Alignement UA test',
            'reference' => 'al-ses-' . $suffix,
        ]);

        $nature = NatureLivrable::query()->first();
        if ($nature) {
            LivrableSession::create([
                'ordre' => 1,
                'titre' => 'Livrable Session ' . $suffix,
                'description' => '<p>Livrable attendu</p>',
                'session_formation_id' => $session->id,
                'nature_livrable_id' => $nature->id,
                'reference' => 'ls-ses-' . $suffix,
            ]);
        }

        // 1. dataCalcul depuis SessionFormation
        $this->actingAs($owner['user'])
            ->postJson('/admin/PkgCreationProjet/projets/data-calcul', [
                'session_formation_id' => $session->id,
                'is_auto_insert_chapitres' => false,
                'is_auto_calcule_note_realisation' => false,
            ])
            ->assertOk()
            ->assertJsonPath('entity.titre', $session->titre)
            ->assertJsonPath('entity.travail_a_faire', $session->description_projet)
            ->assertJsonPath('entity.critere_de_travail', $session->contraintes_projet)
            ->assertJsonPath('entity.is_auto_insert_chapitres', false)
            ->assertJsonPath('entity.is_auto_calcule_note_realisation', false)
            ->assertJsonPath('entity.filiere_id', $filiere->id);

        // 2. Store Projet lié à la Session -> génère MobilisationUa, Taches et Livrables
        $storeResp = $this->actingAs($owner['user'])
            ->postJson('/admin/PkgCreationProjet/projets', [
                'filiere_id' => $filiere->id,
                'groupe_id' => $groupe->id,
                'session_formation_id' => $session->id,
                'titre' => $session->titre,
                'travail_a_faire' => $session->description_projet,
                'critere_de_travail' => $session->contraintes_projet,
                'is_auto_insert_chapitres' => true,
            ])
            ->assertStatus(201)
            ->assertJson(['success' => true]);

        $projet = Projet::with(['mobilisationUas', 'taches', 'livrables'])->findOrFail($storeResp->json('item.id'));
        $this->assertCount(1, $projet->mobilisationUas);
        $this->assertSame($ua->id, (int) $projet->mobilisationUas->first()->unite_apprentissage_id);
        $this->assertGreaterThanOrEqual(4, $projet->taches->count());

        if ($nature) {
            $this->assertTrue($projet->livrables->contains('titre', 'Livrable Session ' . $suffix));
        }
    }
}
