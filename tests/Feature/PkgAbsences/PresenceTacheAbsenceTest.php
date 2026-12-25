<?php

namespace Tests\Feature\PkgAbsences;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Modules\Core\Controllers\Base\Admin3Controller;
use Modules\Core\Controllers\Base\CrudController;
use Modules\Core\Services\Base3Service;
use Modules\PkgAbsences\Controllers\Base\BasePresenceTacheAbsenceController;
use Modules\PkgAbsences\Controllers\PresenceTacheAbsenceController;
use Modules\PkgAbsences\Models\Presence;
use Modules\PkgAbsences\Models\PresenceTacheAbsence;
use Modules\PkgAbsences\Services\PresenceTacheAbsenceService;
use Modules\PkgAbsences\Services\SeanceFormationService;
use Modules\PkgCreationTache\Models\Tache;
use Modules\PkgFormation\Models\AnneeFormation;
use Modules\PkgFormation\Models\Filiere;
use Modules\PkgRealisationProjets\Models\EtatsRealisationProjet;
use Modules\PkgRealisationProjets\Models\RealisationProjet;
use Modules\PkgRealisationTache\Models\RealisationTache;
use Modules\PkgRealisationTache\Models\TacheAffectation;
use Tests\Concerns\InteractsWithProjetFixtures;
use Tests\TestCase;

class PresenceTacheAbsenceTest extends TestCase
{
    use DatabaseTransactions;
    use InteractsWithProjetFixtures;

    protected function setUp(): void
    {
        parent::setUp();
        $this->ensureProjetTestingTables([
            'presence_tache_absences',
            'presences',
            'seance_formations',
            'realisation_taches',
            'etat_realisation_taches',
        ]);
    }

    public function test_architecture_v3_and_generate_reference(): void
    {
        $service = app(PresenceTacheAbsenceService::class);
        $controller = app(PresenceTacheAbsenceController::class);

        $this->assertInstanceOf(Base3Service::class, $service);
        $this->assertInstanceOf(CrudController::class, $controller);
        $this->assertInstanceOf(Admin3Controller::class, $controller);
        $this->assertSame('embedded_crud', BasePresenceTacheAbsenceController::GAPP_GENERATION_MODE);

        $withIds = new PresenceTacheAbsence(['presence_id' => 12, 'realisation_tache_id' => 45]);
        $this->assertSame('PTA-P12-RT45', $withIds->generateReference());

        $withoutIds = new PresenceTacheAbsence();
        $this->assertStringStartsWith('PTA-', $withoutIds->generateReference());
    }

    public function test_crud_json_and_permissions(): void
    {
        $filiere = Filiere::query()->first();
        $annee = AnneeFormation::query()->first();
        $etatRp = EtatsRealisationProjet::query()->first();
        if (!$filiere || !$annee || !$etatRp) {
            $this->markTestSkipped('Données Filiere/AnneeFormation/EtatsRealisationProjet absentes.');
        }

        $groupe = $this->createGroupeFixture($filiere, $annee, 'PTA');
        $formateurCtx = $this->createFormateurWithUser([
            'index-presenceTacheAbsence',
            'show-presenceTacheAbsence',
            'create-presenceTacheAbsence',
            'store-presenceTacheAbsence',
            'edit-presenceTacheAbsence',
            'update-presenceTacheAbsence',
            'destroy-presenceTacheAbsence',
        ], $groupe);
        $appCtx = $this->createApprenantWithUser($groupe);

        $etatTodo = $this->resolveEtatByWorkflowCode('TODO', $formateurCtx['formateur']->id);
        if (!$etatTodo) {
            $this->markTestSkipped('État TODO introuvable.');
        }

        $this->actingAs($formateurCtx['user']);
        $seance = app(SeanceFormationService::class)->create([
            'formateur_id' => $formateurCtx['formateur']->id,
            'groupe_id' => $groupe->id,
            'code_seance' => 'S1',
            'date_seance' => now()->format('Y-m-d'),
        ]);

        $presence = Presence::firstOrCreate(
            [
                'seance_formation_id' => $seance->id,
                'apprenant_id' => $appCtx['apprenant']->id,
            ],
            [
                'est_present_formateur' => false,
                'reference' => 'pres-pta-' . Str::random(6),
            ]
        );

        $projet = $this->createProjetFixture([
            'filiere_id' => $filiere->id,
            'groupe_id' => $groupe->id,
            'formateur_id' => $formateurCtx['formateur']->id,
        ]);
        $suffix = Str::lower(Str::random(5));
        $tache = Tache::create([
            'ordre' => 1,
            'priorite' => 1,
            'titre' => 'Tâche PTA ' . $suffix,
            'projet_id' => $projet->id,
            'reference' => 'tache-pta-' . $suffix,
        ]);
        $affectation = $this->createAffectationFixture($projet, $groupe, $annee);
        $ta = TacheAffectation::create([
            'tache_id' => $tache->id,
            'affectation_projet_id' => $affectation->id,
            'pourcentage_realisation_cache' => 0,
            'reference' => 'ta-pta-' . $suffix,
        ]);
        $rp = RealisationProjet::create([
            'affectation_projet_id' => $affectation->id,
            'apprenant_id' => $appCtx['apprenant']->id,
            'etats_realisation_projet_id' => $etatRp->id,
            'date_debut' => now(),
            'date_fin' => now()->addDays(7),
            'reference' => 'rp-pta-' . $suffix,
        ]);
        $rt = Model::withoutEvents(static fn () => RealisationTache::create([
            'tache_id' => $tache->id,
            'etat_realisation_tache_id' => $etatTodo->id,
            'realisation_projet_id' => $rp->id,
            'tache_affectation_id' => $ta->id,
            'dateDebut' => now(),
            'reference' => 'rt-pta-' . $suffix,
        ]));

        // 403 sans permission
        $this->actingAs($appCtx['user'])
            ->getJson('/admin/PkgAbsences/presenceTacheAbsences')
            ->assertStatus(403);

        // Store + Index + Delete JSON
        $storeRes = $this->actingAs($formateurCtx['user'])
            ->postJson('/admin/PkgAbsences/presenceTacheAbsences', [
                'presence_id' => $presence->id,
                'realisation_tache_id' => $rt->id,
                'ancien_etat_realisation_tache_id' => $etatTodo->id,
            ])
            ->assertStatus(201)
            ->assertJsonPath('item.reference', "PTA-P{$presence->id}-RT{$rt->id}");

        $createdId = (int) $storeRes->json('item.id');

        $indexRes = $this->actingAs($formateurCtx['user'])
            ->getJson("/admin/PkgAbsences/presenceTacheAbsences?presence_id={$presence->id}")
            ->assertOk();
        $this->assertContains($createdId, collect($indexRes->json('data'))->pluck('id')->all());

        $this->actingAs($formateurCtx['user'])
            ->deleteJson("/admin/PkgAbsences/presenceTacheAbsences/{$createdId}")
            ->assertOk();
        $this->assertNull(PresenceTacheAbsence::find($createdId));
    }
}
