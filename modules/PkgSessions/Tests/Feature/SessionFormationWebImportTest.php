<?php

namespace Modules\PkgSessions\Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Http;
use Modules\PkgFormation\Models\Filiere;
use Modules\PkgSessions\Models\SessionFormation;
use Modules\PkgSessions\Services\SessionFormationService;
use Tests\TestCase;

class SessionFormationWebImportTest extends TestCase
{
    use DatabaseTransactions;

    public function test_preview_and_apply_web_import_adds_updates_and_deletes_obsolete_records(): void
    {
        $filiere = Filiere::where('code', 'DMB')->first();
        if (!$filiere) {
            $this->markTestSkipped('Filière DMB absente en base de test.');
        }

        $obsoleteUnused = SessionFormation::create([
            'ordre' => 99,
            'titre' => 'Session Obsolète Sans Projet',
            'code' => 'DMB-N3-S99-TEST',
            'filiere_id' => $filiere->id,
            'reference' => 'TEST-WEB-IMPORT-OBS-UNUSED',
        ]);

        Http::fake([
            'https://solicode-web-mobile.github.io/autoformations-professionaliser/export/competences.csv' => Http::response("code,mini_code,nom,module_reference,description,reference\n", 200),
            'https://solicode-web-mobile.github.io/autoformations-professionaliser/export/microCompetences.csv' => Http::response("ordre,code,titre,sous_titre,competence_reference,lien,description,reference\n", 200),
            'https://solicode-web-mobile.github.io/autoformations-professionaliser/export/uniteApprentissages.csv' => Http::response("ordre,code,nom,domaine,micro_competence_reference,lien,description,reference\n", 200),
            'https://solicode-web-mobile.github.io/autoformations-professionaliser/export/chapitres.csv' => Http::response("ordre,code,nom,unite_apprentissage_reference,duree_en_heure,isOfficiel,lien,description,formateur_reference,reference,is_imitation_ua,etape\n", 200),
            'https://solicode-web-mobile.github.io/autoformations-professionaliser/export/sessionFormation.csv' => Http::response(
                "ordre,titre,code,thematique,filiere_reference,objectifs_pedagogique,titre_prototype,description_prototype,contraintes_prototype,titre_projet,description_projet,contraintes_projet,remarques,date_debut,date_fin,jour_feries_vacances,reference,annee_formation_reference\n" .
                "1,\"Nouvelle Session Test\",\"DMB-N3-S100-TEST\",\"\",\"DMB\",\"\",\"\",\"\",\"\",\"\",\"\",\"\",\"\",\"\",\"\",\"\",\"TEST-WEB-IMPORT-NEW\",\"\"\n",
                200
            ),
            'https://solicode-web-mobile.github.io/autoformations-professionaliser/export/alignementUa.csv' => Http::response("ordre,unite_apprentissage_reference,session_formation_reference,description,reference\n", 200),
        ]);

        $service = app(SessionFormationService::class);
        $preview = $service->previewWebImport('N3');

        $this->assertGreaterThanOrEqual(1, $preview['summary']['to_add']);
        $this->assertContains('TEST-WEB-IMPORT-NEW', array_column($preview['to_add'], 'reference'));
        $this->assertContains('TEST-WEB-IMPORT-OBS-UNUSED', array_column($preview['to_delete'], 'reference'));

        $result = $service->applyWebImport('N3');

        $this->assertGreaterThanOrEqual(1, $result['added']);
        $this->assertGreaterThanOrEqual(1, $result['deleted']);
        $this->assertDatabaseHas('session_formations', ['reference' => 'TEST-WEB-IMPORT-NEW']);
        $this->assertDatabaseMissing('session_formations', ['id' => $obsoleteUnused->id]);
    }
}
