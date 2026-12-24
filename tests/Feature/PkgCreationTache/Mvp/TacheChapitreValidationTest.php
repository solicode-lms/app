<?php

namespace Tests\Feature\PkgCreationTache\Mvp;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Modules\PkgApprentissage\Models\EtatRealisationChapitre;
use Modules\PkgApprentissage\Models\RealisationChapitre;
use Modules\PkgApprentissage\Models\RealisationCompetence;
use Modules\PkgApprentissage\Models\RealisationMicroCompetence;
use Modules\PkgApprentissage\Models\RealisationModule;
use Modules\PkgApprentissage\Models\RealisationUa;
use Modules\PkgCompetences\Models\Chapitre;
use Modules\PkgCompetences\Models\MicroCompetence;
use Modules\PkgCompetences\Models\UniteApprentissage;
use Modules\PkgCreationTache\Models\Tache;
use Modules\PkgCreationTache\Services\TacheService;
use Modules\PkgFormation\Models\AnneeFormation;
use Tests\Concerns\InteractsWithProjetFixtures;
use Tests\TestCase;

class TacheChapitreValidationTest extends TestCase
{
    use DatabaseTransactions;
    use InteractsWithProjetFixtures;

    protected function setUp(): void
    {
        parent::setUp();
        $this->ensureProjetTestingTables(['taches', 'chapitres', 'realisation_chapitres', 'realisation_uas']);
    }

    public function test_tache_creation_aborts_if_all_learners_validated_chapitre(): void
    {
        $micro = MicroCompetence::with('competence.module.filiere')->first();
        $annee = AnneeFormation::query()->first();
        $etatDone = EtatRealisationChapitre::where('code', 'DONE')->first();
        if (!$micro || !$micro->competence?->module?->filiere || !$annee || !$etatDone) {
            $this->markTestSkipped('Données MicroCompetence/AnneeFormation/EtatRealisationChapitre DONE absentes.');
        }

        $filiere = $micro->competence->module->filiere;
        $groupe = $this->createGroupeFixture($filiere, $annee, 'TCV');
        $apprenant1 = $this->createApprenantWithUser($groupe);
        $apprenant2 = $this->createApprenantWithUser($groupe);
        $projet = $this->createProjetFixture(['filiere_id' => $filiere->id, 'groupe_id' => $groupe->id]);
        $this->createAffectationFixture($projet, $groupe, $annee);

        $suffix = Str::lower(Str::random(5));
        $ua = UniteApprentissage::create([
            'ordre' => 777,
            'code' => 'UA-TCV-' . $suffix,
            'nom' => 'UA Chapitre ' . $suffix,
            'micro_competence_id' => $micro->id,
            'reference' => 'ua-tcv-' . $suffix,
        ]);
        $chapitre = Chapitre::create([
            'ordre' => 1,
            'code' => 'CH-TCV-' . $suffix,
            'nom' => 'Chapitre Validé ' . $suffix,
            'unite_apprentissage_id' => $ua->id,
            'reference' => 'ch-tcv-' . $suffix,
        ]);

        // Apprenant 1 valide le chapitre, Apprenant 2 pas encore -> création autorisée
        $this->markChapterDoneForApprenant($apprenant1['apprenant']->id, $micro, $ua->id, $chapitre->id, $etatDone->id, $suffix . '1');

        $tacheService = app(TacheService::class);
        $created = $tacheService->create([
            'projet_id' => $projet->id,
            'chapitre_id' => $chapitre->id,
            'titre' => 'Tâche Partielle ' . $suffix,
            'ordre' => 1,
            'priorite' => 1,
        ]);
        $this->assertNotNull($created);
        $this->assertTrue(Tache::where('projet_id', $projet->id)->where('chapitre_id', $chapitre->id)->exists());

        // Apprenant 2 valide aussi le chapitre -> abortCreationIfAllLearnersValidatedChapitre annule la création
        $this->markChapterDoneForApprenant($apprenant2['apprenant']->id, $micro, $ua->id, $chapitre->id, $etatDone->id, $suffix . '2');

        $abortedTitre = 'Tâche Avortée ' . $suffix;
        $tacheService->create([
            'projet_id' => $projet->id,
            'chapitre_id' => $chapitre->id,
            'titre' => $abortedTitre,
            'ordre' => 2,
            'priorite' => 2,
        ]);

        $this->assertFalse(Tache::where('projet_id', $projet->id)->where('titre', $abortedTitre)->exists());
    }

    private function markChapterDoneForApprenant(
        int $apprenantId,
        MicroCompetence $micro,
        int $uaId,
        int $chapitreId,
        int $etatDoneId,
        string $tag
    ): void {
        $rm = RealisationModule::create([
            'module_id' => $micro->competence->module_id,
            'apprenant_id' => $apprenantId,
            'reference' => 'rm-tcv-' . $tag,
        ]);
        $rc = RealisationCompetence::create([
            'competence_id' => $micro->competence_id,
            'realisation_module_id' => $rm->id,
            'apprenant_id' => $apprenantId,
            'reference' => 'rcp-tcv-' . $tag,
        ]);
        $rmc = RealisationMicroCompetence::create([
            'micro_competence_id' => $micro->id,
            'realisation_competence_id' => $rc->id,
            'apprenant_id' => $apprenantId,
            'reference' => 'rmc-tcv-' . $tag,
        ]);
        $rua = RealisationUa::create([
            'unite_apprentissage_id' => $uaId,
            'realisation_micro_competence_id' => $rmc->id,
            'reference' => 'rua-tcv-' . $tag,
        ]);
        RealisationChapitre::create([
            'chapitre_id' => $chapitreId,
            'realisation_ua_id' => $rua->id,
            'etat_realisation_chapitre_id' => $etatDoneId,
            'reference' => 'rc-tcv-' . $tag,
        ]);
    }
}
