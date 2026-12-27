<?php

namespace Modules\PkgSessions\Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Modules\PkgApprenants\Models\Groupe;
use Modules\PkgAutorisation\Database\Seeders\DefaultAdminFormateurPermission;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgCreationProjet\Models\Projet;
use Modules\PkgCreationProjet\Services\ProjetService;
use Modules\PkgFormation\Models\Filiere;
use Modules\PkgFormation\Models\Formateur;
use Modules\PkgGapp\Models\EDataField;
use Modules\PkgGapp\Models\EMetadataDefinition;
use Modules\PkgGapp\Models\EMetadatum;
use Modules\PkgGapp\Models\EModel;
use Modules\PkgGapp\Models\EPackage;
use Modules\PkgSessions\App\Imports\SessionFormationImport;
use Modules\PkgSessions\Database\Seeders\Base\BaseSessionFormationSeeder;
use Modules\PkgSessions\Models\SessionFormation;
use Modules\PkgSessions\Services\SessionFormationService;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class SessionFormationCrudAndImportTest extends TestCase
{
    use DatabaseTransactions;

    private function resolveAdminFormateurUser(): User
    {
        (new BaseSessionFormationSeeder())->addDefaultControllerDomainFeatures();
        $this->seed(DefaultAdminFormateurPermission::class);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $user = User::role(Role::ADMIN_FORMATEUR_ROLE)->first();
        if (!$user) {
            $role = Role::firstOrCreate(
                ['name' => Role::ADMIN_FORMATEUR_ROLE, 'guard_name' => 'web'],
                ['reference' => Role::ADMIN_FORMATEUR_ROLE]
            );
            $user = User::create([
                'name' => 'Admin Formateur Test',
                'email' => 'admin-formateur-test-' . uniqid() . '@solicode.test',
                'password' => Hash::make('password'),
                'must_change_password' => false,
                'reference' => 'TEST-ADMIN-FORMATEUR-' . uniqid(),
            ]);
            $user->assignRole($role);
        } elseif ($user->must_change_password) {
            $user->must_change_password = false;
            $user->save();
        }

        return $user->fresh();
    }

    /**
     * @param array<string, mixed> $overrides
     */
    private function createSessionFormation(int $filiereId, array $overrides = []): SessionFormation
    {
        return SessionFormation::create(array_merge([
            'ordre' => 900,
            'titre' => 'Session Test',
            'code' => 'TEST-SESSION-' . uniqid(),
            'filiere_id' => $filiereId,
            'objectifs_pedagogique' => '<p>Objectifs test</p>',
            'titre_prototype' => 'Prototype test',
            'description_prototype' => '<p>Description prototype test</p>',
            'titre_projet' => 'Projet test',
            'description_projet' => '<p>Description projet test</p>',
            'reference' => 'TEST-SESSION-REF-' . uniqid(),
        ], $overrides));
    }

    public function test_admin_formateur_has_permissions_and_can_create_delete_and_bulk_delete_session_formation(): void
    {
        $user = $this->resolveAdminFormateurUser();
        $filiere = Filiere::first();
        $this->assertNotNull($filiere);

        $this->assertTrue($user->can('create-sessionFormation'));
        $this->assertTrue($user->can('store-sessionFormation'));
        $this->assertTrue($user->can('destroy-sessionFormation'));

        $payload = [
            'ordre' => 901,
            'titre' => 'Session CRUD Test',
            'code' => 'TEST-CRUD-901',
            'thematique' => 'Thématique test',
            'filiere_id' => $filiere->id,
            'objectifs_pedagogique' => '<p>Objectifs test</p>',
            'titre_prototype' => 'Prototype test',
            'description_prototype' => '<p>Description prototype test</p>',
            'contraintes_prototype' => '',
            'titre_projet' => 'Projet test',
            'description_projet' => '<p>Description projet test</p>',
            'contraintes_projet' => '',
        ];

        $createResponse = $this->actingAs($user)
            ->postJson('/admin/PkgSessions/sessionFormations', $payload);

        $createResponse->assertStatus(201)
            ->assertJson(['success' => true]);

        $createdId = $createResponse->json('item.id');
        $this->assertNotNull($createdId);
        $this->assertDatabaseHas('session_formations', [
            'id' => $createdId,
            'titre' => 'Session CRUD Test',
        ]);

        $deleteResponse = $this->actingAs($user)
            ->deleteJson("/admin/PkgSessions/sessionFormations/{$createdId}");

        $deleteResponse->assertStatus(200)
            ->assertJson(['success' => true]);
        $this->assertDatabaseMissing('session_formations', ['id' => $createdId]);

        $session1 = $this->createSessionFormation($filiere->id, [
            'ordre' => 902,
            'titre' => 'Bulk Delete 1',
            'code' => 'TEST-BULK-902',
            'reference' => 'TEST-BULK-DEL-1-' . uniqid(),
        ]);
        $session2 = $this->createSessionFormation($filiere->id, [
            'ordre' => 903,
            'titre' => 'Bulk Delete 2',
            'code' => 'TEST-BULK-903',
            'reference' => 'TEST-BULK-DEL-2-' . uniqid(),
        ]);

        $bulkResponse = $this->actingAs($user)
            ->postJson('/admin/PkgSessions/sessionFormations/bulk-delete', [
                'ids' => [$session1->id, $session2->id],
            ]);

        $bulkResponse->assertStatus(200)
            ->assertJson(['success' => true]);
        $this->assertDatabaseMissing('session_formations', ['id' => $session1->id]);
        $this->assertDatabaseMissing('session_formations', ['id' => $session2->id]);
    }

    public function test_deleting_session_formation_linked_to_projet_preserves_projet_with_null_session_id(): void
    {
        $user = $this->resolveAdminFormateurUser();
        $filiere = Filiere::first();
        $groupe = Groupe::first();
        $formateur = Formateur::first();

        $this->assertNotNull($filiere);
        $this->assertNotNull($groupe);
        $this->assertNotNull($formateur);

        $sessionHttp = $this->createSessionFormation($filiere->id, [
            'ordre' => 910,
            'titre' => 'Session Liée HTTP',
            'code' => 'TEST-LINK-HTTP',
            'reference' => 'TEST-LINK-HTTP-REF-' . uniqid(),
        ]);

        $projetHttp = Projet::create([
            'filiere_id' => $filiere->id,
            'groupe_id' => $groupe->id,
            'formateur_id' => $formateur->id,
            'session_formation_id' => $sessionHttp->id,
            'titre' => 'Projet lié HTTP',
            'travail_a_faire' => 'Travail test',
            'critere_de_travail' => 'Critère test',
            'reference' => 'TEST-PROJET-LINK-HTTP-' . uniqid(),
        ]);

        $this->actingAs($user)
            ->deleteJson("/admin/PkgSessions/sessionFormations/{$sessionHttp->id}")
            ->assertStatus(200)
            ->assertJson(['success' => true]);

        $this->assertDatabaseMissing('session_formations', ['id' => $sessionHttp->id]);
        $this->assertDatabaseHas('projets', [
            'id' => $projetHttp->id,
            'session_formation_id' => null,
        ]);

        $sessionService = $this->createSessionFormation($filiere->id, [
            'ordre' => 911,
            'titre' => 'Session Liée Service',
            'code' => 'TEST-LINK-SVC',
            'reference' => 'TEST-LINK-SVC-REF-' . uniqid(),
        ]);

        $projetService = Projet::create([
            'filiere_id' => $filiere->id,
            'groupe_id' => $groupe->id,
            'formateur_id' => $formateur->id,
            'session_formation_id' => $sessionService->id,
            'titre' => 'Projet lié Service',
            'travail_a_faire' => 'Travail test 2',
            'critere_de_travail' => 'Critère test 2',
            'reference' => 'TEST-PROJET-LINK-SVC-' . uniqid(),
        ]);

        app(SessionFormationService::class)->destroy($sessionService->id);

        $this->assertDatabaseMissing('session_formations', ['id' => $sessionService->id]);
        $this->assertDatabaseHas('projets', [
            'id' => $projetService->id,
            'session_formation_id' => null,
        ]);
    }

    public function test_web_import_and_excel_import_convert_markdown_and_preserve_html(): void
    {
        $filiere = Filiere::where('code', 'DMB')->first();
        $this->assertNotNull($filiere);

        $markdownProto = "# Prototype\n\n- **Étape 1**\n- *Étape 2*";
        $markdownProjet = "Objectif **principal**\nLigne suivante";
        $existingHtml = '<p>Contenu <strong>déjà HTML</strong></p>';

        $csvEscape = static fn (string $v): string => '"' . str_replace('"', '""', $v) . '"';
        $rowMarkdown = implode(',', [
            1,
            $csvEscape('Session MD Web'),
            $csvEscape('DMB-N3-MD-TEST'),
            $csvEscape(''),
            $csvEscape('DMB'),
            $csvEscape('Objectifs'),
            $csvEscape('Proto MD'),
            $csvEscape($markdownProto),
            $csvEscape(''),
            $csvEscape('Projet MD'),
            $csvEscape($markdownProjet),
            $csvEscape(''),
            $csvEscape(''),
            $csvEscape(''),
            $csvEscape(''),
            $csvEscape(''),
            $csvEscape('TEST-MD-WEB-1'),
            $csvEscape(''),
        ]);
        $rowHtml = implode(',', [
            2,
            $csvEscape('Session HTML Web'),
            $csvEscape('DMB-N3-HTML-TEST'),
            $csvEscape(''),
            $csvEscape('DMB'),
            $csvEscape('Objectifs'),
            $csvEscape('Proto HTML'),
            $csvEscape($existingHtml),
            $csvEscape(''),
            $csvEscape('Projet HTML'),
            $csvEscape($existingHtml),
            $csvEscape(''),
            $csvEscape(''),
            $csvEscape(''),
            $csvEscape(''),
            $csvEscape(''),
            $csvEscape('TEST-HTML-WEB-2'),
            $csvEscape(''),
        ]);

        Http::fake([
            'https://solicode-web-mobile.github.io/autoformations-professionaliser/export/competences.csv' => Http::response("code,mini_code,nom,module_reference,description,reference\n", 200),
            'https://solicode-web-mobile.github.io/autoformations-professionaliser/export/microCompetences.csv' => Http::response("ordre,code,titre,sous_titre,competence_reference,lien,description,reference\n", 200),
            'https://solicode-web-mobile.github.io/autoformations-professionaliser/export/uniteApprentissages.csv' => Http::response("ordre,code,nom,domaine,micro_competence_reference,lien,description,reference\n", 200),
            'https://solicode-web-mobile.github.io/autoformations-professionaliser/export/chapitres.csv' => Http::response("ordre,code,nom,unite_apprentissage_reference,duree_en_heure,isOfficiel,lien,description,formateur_reference,reference,is_imitation_ua,etape\n", 200),
            'https://solicode-web-mobile.github.io/autoformations-professionaliser/export/sessionFormation.csv' => Http::response(
                "ordre,titre,code,thematique,filiere_reference,objectifs_pedagogique,titre_prototype,description_prototype,contraintes_prototype,titre_projet,description_projet,contraintes_projet,remarques,date_debut,date_fin,jour_feries_vacances,reference,annee_formation_reference\n"
                . $rowMarkdown . "\n"
                . $rowHtml . "\n",
                200
            ),
            'https://solicode-web-mobile.github.io/autoformations-professionaliser/export/alignementUa.csv' => Http::response("ordre,unite_apprentissage_reference,session_formation_reference,description,reference\n", 200),
        ]);

        $service = app(SessionFormationService::class);
        $preview = $service->previewWebImport('N3');
        $this->assertContains('TEST-MD-WEB-1', array_column($preview['to_add'], 'reference'));
        $this->assertContains('TEST-HTML-WEB-2', array_column($preview['to_add'], 'reference'));

        $service->applyWebImport('N3');

        $importedMd = SessionFormation::where('reference', 'TEST-MD-WEB-1')->firstOrFail();
        $this->assertStringContainsString('<h1>Prototype</h1>', $importedMd->description_prototype);
        $this->assertStringContainsString('<strong>Étape 1</strong>', $importedMd->description_prototype);
        $this->assertStringContainsString('<em>Étape 2</em>', $importedMd->description_prototype);
        $this->assertStringContainsString('<strong>principal</strong>', $importedMd->description_projet);
        $this->assertStringContainsString('<br>', $importedMd->description_projet);

        $importedHtml = SessionFormation::where('reference', 'TEST-HTML-WEB-2')->firstOrFail();
        $this->assertSame($existingHtml, $importedHtml->description_prototype);
        $this->assertSame($existingHtml, $importedHtml->description_projet);

        $importer = new SessionFormationImport();
        $excelMdModel = $importer->model([
            'ordre' => 3,
            'titre' => 'Excel MD',
            'code' => 'EX-MD-1',
            'thematique' => null,
            'filiere_id' => $filiere->id,
            'objectifs_pedagogique' => 'Objectifs',
            'titre_prototype' => 'Proto',
            'description_prototype' => "## Titre Proto\n\n- **Point A**",
            'contraintes_prototype' => null,
            'titre_projet' => 'Projet',
            'description_projet' => "Texte *projet*",
            'contraintes_projet' => null,
            'remarques' => null,
            'date_debut' => null,
            'date_fin' => null,
            'jour_feries_vacances' => null,
            'reference' => 'TEST-EXCEL-MD-' . uniqid(),
            'annee_formation_id' => null,
        ]);

        $this->assertNotNull($excelMdModel);
        $this->assertStringContainsString('<h2>Titre Proto</h2>', $excelMdModel->description_prototype);
        $this->assertStringContainsString('<strong>Point A</strong>', $excelMdModel->description_prototype);
        $this->assertStringContainsString('<em>projet</em>', $excelMdModel->description_projet);

        $excelHtmlModel = $importer->model([
            'ordre' => 4,
            'titre' => 'Excel HTML',
            'code' => 'EX-HTML-1',
            'thematique' => null,
            'filiere_id' => $filiere->id,
            'objectifs_pedagogique' => 'Objectifs',
            'titre_prototype' => 'Proto',
            'description_prototype' => $existingHtml,
            'contraintes_prototype' => null,
            'titre_projet' => 'Projet',
            'description_projet' => $existingHtml,
            'contraintes_projet' => null,
            'remarques' => null,
            'date_debut' => null,
            'date_fin' => null,
            'jour_feries_vacances' => null,
            'reference' => 'TEST-EXCEL-HTML-' . uniqid(),
            'annee_formation_id' => null,
        ]);

        $this->assertNotNull($excelHtmlModel);
        $this->assertSame($existingHtml, $excelHtmlModel->description_prototype);
        $this->assertSame($existingHtml, $excelHtmlModel->description_projet);
    }

    public function test_projet_service_get_tasks_config_converts_markdown_to_html(): void
    {
        $session = new SessionFormation([
            'titre_prototype' => 'Mon Prototype',
            'description_prototype' => "# Prototype\n\n- **Tâche A**",
            'contraintes_prototype' => 'Contrainte P',
            'description_projet' => "Réalisation **finale**\nAvec *détails*",
            'contraintes_projet' => 'Contrainte R',
        ]);

        $tasks = ProjetService::getTasksConfig($session);
        $byTitle = collect($tasks)->keyBy('titre');

        $prototypeTask = $byTitle->get('Prototype : Mon Prototype');
        $realisationTask = $byTitle->get('Réalisation');

        $this->assertNotNull($prototypeTask);
        $this->assertStringContainsString('<h1>Prototype</h1>', $prototypeTask['description']);
        $this->assertStringContainsString('<strong>Tâche A</strong>', $prototypeTask['description']);
        $this->assertStringNotContainsString('# Prototype', $prototypeTask['description']);

        $this->assertNotNull($realisationTask);
        $this->assertStringContainsString('<strong>finale</strong>', $realisationTask['description']);
        $this->assertStringContainsString('<em>détails</em>', $realisationTask['description']);
        $this->assertStringNotContainsString('**finale**', $realisationTask['description']);
    }

    public function test_add_projet_route_is_removed_and_index_view_does_not_expose_it(): void
    {
        $this->assertFalse(Route::has('sessionFormations.add_projet'));

        $user = $this->resolveAdminFormateurUser();
        $response = $this->actingAs($user)->get(route('sessionFormations.index'));

        $response->assertStatus(200);
        $response->assertDontSee('add_projet', false);
        $response->assertDontSee('Ajouter le projet', false);
    }

    public function test_gapp_meta_delete_command_handles_model_field_and_errors(): void
    {
        $package = EPackage::firstOrCreate(
            ['reference' => 'PkgSessions'],
            ['name' => 'PkgSessions']
        );

        $model = EModel::firstOrCreate(
            ['name' => 'SessionFormation'],
            [
                'reference' => 'session_formations',
                'table_name' => 'session_formations',
                'is_pivot_table' => false,
                'e_package_id' => $package->id,
            ]
        );

        $field = EDataField::firstOrCreate(
            ['e_model_id' => $model->id, 'name' => 'titre'],
            [
                'reference' => 'session_formations_titre',
                'column_name' => 'titre',
                'data_type' => 'string',
                'field_order' => 1,
                'db_nullable' => false,
                'db_primaryKey' => false,
                'db_unique' => false,
            ]
        );

        $modelDef = EMetadataDefinition::firstOrCreate(
            ['reference' => 'entityActions'],
            [
                'name' => 'entityActions',
                'groupe' => 'crud',
                'type' => 'json',
                'scope' => 'model',
            ]
        );

        $fieldDef = EMetadataDefinition::firstOrCreate(
            ['reference' => 'metaLabel'],
            [
                'name' => 'metaLabel',
                'groupe' => 'ui',
                'type' => 'string',
                'scope' => 'field',
            ]
        );

        EMetadatum::updateOrCreate(
            [
                'e_model_id' => $model->id,
                'e_data_field_id' => null,
                'e_metadata_definition_id' => $modelDef->id,
            ],
            [
                'reference' => 'TEST-META-DEL-MODEL-' . uniqid(),
                'value_json' => json_encode([]),
            ]
        );

        EMetadatum::updateOrCreate(
            [
                'e_model_id' => null,
                'e_data_field_id' => $field->id,
                'e_metadata_definition_id' => $fieldDef->id,
            ],
            [
                'reference' => 'TEST-META-DEL-FIELD-' . uniqid(),
                'value_string' => 'Label test',
            ]
        );

        $this->artisan('gapp:meta-delete', [
            '--model' => 'SessionFormation',
            '--def' => $modelDef->reference,
        ])->assertExitCode(0);

        $this->assertDatabaseMissing('e_metadata', [
            'e_model_id' => $model->id,
            'e_data_field_id' => null,
            'e_metadata_definition_id' => $modelDef->id,
        ]);

        $this->artisan('gapp:meta-delete', [
            '--model' => 'SessionFormation',
            '--def' => $fieldDef->reference,
            '--field' => $field->name,
        ])->assertExitCode(0);

        $this->assertDatabaseMissing('e_metadata', [
            'e_model_id' => null,
            'e_data_field_id' => $field->id,
            'e_metadata_definition_id' => $fieldDef->id,
        ]);

        $this->artisan('gapp:meta-delete', [
            '--model' => 'ModeleInexistantTest',
            '--def' => $modelDef->reference,
        ])->assertExitCode(1);

        $this->artisan('gapp:meta-delete', [
            '--model' => 'SessionFormation',
            '--def' => 'definition_inexistante_test',
        ])->assertExitCode(1);
    }
}
