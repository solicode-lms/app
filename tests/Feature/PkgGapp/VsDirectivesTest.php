<?php

namespace Tests\Feature\PkgGapp;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgGapp\Services\CatalogueDirectiveService;
use Modules\PkgGapp\Services\FicheIaDirectiveService;
use Modules\PkgGapp\Services\GappEntityService;
use Modules\PkgGapp\Services\Yaml\YamlGappRepository;
use Modules\PkgGapp\Services\VsDirectives\PendingGenerationService;
use Symfony\Component\Yaml\Yaml;
use Tests\TestCase;

class VsDirectivesTest extends TestCase
{
    use DatabaseTransactions;

    private string $tmpDir = '';

    protected function setUpTraits()
    {
        try {
            if (!Schema::hasTable('users')) {
                config(['database.connections.mysql.database' => env('TEST_MIGRATED_DB', 'solicode_2026')]);
                DB::purge('mysql');
            }
        } catch (\Throwable) {
            config(['database.connections.mysql.database' => env('TEST_MIGRATED_DB', 'solicode_2026')]);
            DB::purge('mysql');
        }

        return parent::setUpTraits();
    }

    protected function setUp(): void
    {
        parent::setUp();

        $sourceGapp = base_path('gapp');
        if (!is_dir("{$sourceGapp}/catalogue-directives")) {
            $this->markTestSkipped('Le dossier gapp/catalogue-directives/ est absent.');
        }

        $this->tmpDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'vs_directives_test_' . Str::random(8);
        $this->copyDirectory($sourceGapp, "{$this->tmpDir}/gapp");
        @mkdir("{$this->tmpDir}/fiches-ia", 0775, true);

        app(YamlGappRepository::class)->setBasePath("{$this->tmpDir}/gapp");
        app(FicheIaDirectiveService::class)->setStorageDir("{$this->tmpDir}/fiches-ia");
        app(PendingGenerationService::class)->setJournalPath("{$this->tmpDir}/pending.json");
    }

    protected function tearDown(): void
    {
        app(YamlGappRepository::class)->setBasePath(base_path('gapp'));
        app(FicheIaDirectiveService::class)->setStorageDir(null);
        app(PendingGenerationService::class)->setJournalPath(null);
        if ($this->tmpDir !== '' && is_dir($this->tmpDir)) {
            $this->deleteDirectory($this->tmpDir);
        }
        parent::tearDown();
    }

    public function test_access_strictly_restricted_to_gapp_and_root_roles(): void
    {
        $gappUser = $this->createUserWithRole(Role::GAPP_ROLE);
        $rootUser = $this->createUserWithRole('root');
        $adminUser = $this->createUserWithRole(Role::RESPONSABLE_FORMATION_ROLE);
        $formateurUser = $this->createUserWithRole(Role::FORMATEUR_ROLE);

        $this->actingAs($gappUser)->get(route('vsDirectives.index'))->assertOk()->assertSee('VS Directives');
        $this->actingAs($rootUser)->get(route('vsDirectives.index'))->assertOk()->assertSee('VS Directives');

        $this->actingAs($adminUser)->get(route('vsDirectives.index'))->assertForbidden();
        $this->actingAs($formateurUser)->get(route('vsDirectives.index'))->assertForbidden();
        $this->actingAs($adminUser)->getJson(route('vsDirectives.fichesIa.index'))->assertForbidden();
    }

    public function test_fiche_ia_async_lifecycle_create_delete_answer_and_apply(): void
    {
        $gappUser = $this->createUserWithRole(Role::GAPP_ROLE);
        $entity = app(GappEntityService::class)->all()->first();
        $this->assertNotNull($entity);

        // 1. Création d'une fiche IA envoyée (statut en_attente_ia + contexte_snapshot auto)
        $resCreate = $this->actingAs($gappUser)->postJson(route('vsDirectives.fichesIa.store'), [
            'gapp_entity_id' => (int) $entity['id'],
            'scope' => 'entity',
            'type_demande' => 'mixte',
            'demande_concepteur' => 'Passer le formulaire en plein écran et préparer une vue custom.',
        ])->assertCreated();

        $ficheId = (int) $resCreate->json('fiche.id');
        $ficheRef = (string) $resCreate->json('fiche.reference');
        $this->assertSame('en_attente_ia', $resCreate->json('fiche.statut'));
        $this->assertNotEmpty($resCreate->json('fiche.contexte_snapshot'));

        // 2. Suppression d'une seconde fiche envoyée par le concepteur
        $resTemp = $this->actingAs($gappUser)->postJson(route('vsDirectives.fichesIa.store'), [
            'gapp_entity_id' => (int) $entity['id'],
            'demande_concepteur' => 'Message envoyé par erreur à supprimer.',
        ])->assertCreated();
        $tempId = (int) $resTemp->json('fiche.id');
        $tempRef = (string) $resTemp->json('fiche.reference');
        $this->assertFileExists("{$this->tmpDir}/fiches-ia/{$tempRef}.yaml");

        $this->actingAs($gappUser)
            ->deleteJson(route('vsDirectives.fichesIa.destroy', ['id' => $tempId]))
            ->assertOk();
        $this->assertFileDoesNotExist("{$this->tmpDir}/fiches-ia/{$tempRef}.yaml");

        // 3. Simulation d'une réponse asynchrone déposée par l'Agent IA (Antigravity) sur disque
        $ficheFile = "{$this->tmpDir}/fiches-ia/{$ficheRef}.yaml";
        $parsedFile = Yaml::parseFile($ficheFile);
        $parsedFile['reponse_ia'] = Yaml::dump([
            'arbitrage' => 'Niveau 1 : directive form_mode native.',
            'directives_patch' => [
                'set' => [
                    ['scope' => 'entity', 'target_key' => '', 'slug' => 'form_mode', 'value' => 'fullscreen'],
                ],
                'unset' => [],
            ],
            'custom_work' => [
                ['id' => 'cw1', 'layer' => 'custom_slot', 'path' => 'custom/slots/header.blade.php', 'action' => 'create', 'description' => 'Bouton rapide', 'approved' => true],
            ],
            'gapp3_gaps' => [],
            'cli_steps' => ["gapp make:crud {$entity['name']} ."],
        ], 6, 2);
        file_put_contents($ficheFile, Yaml::dump($parsedFile, 6, 2));

        // Détection automatique du passage au statut `repondue`
        $resList = $this->actingAs($gappUser)->getJson(route('vsDirectives.fichesIa.index'))->assertOk();
        $found = collect($resList->json('fiches'))->firstWhere('id', $ficheId);
        $this->assertSame('repondue', $found['statut']);
        $this->assertSame('Niveau 1 : directive form_mode native.', $found['parsed_response']['arbitrage']);

        // 4. Application en 1 clic via IaDirectiveProcessorService (Couche Services CRUD Native)
        $resApply = $this->actingAs($gappUser)
            ->postJson(route('vsDirectives.fichesIa.apply', ['id' => $ficheId]))
            ->assertOk();

        $this->assertSame(1, $resApply->json('applied_count'));
        $this->assertGreaterThanOrEqual(1, $resApply->json('pending_changes.total_changes'));

        $afterList = collect($resApply->json('fiches'))->firstWhere('id', $ficheId);
        $this->assertSame('appliquee', $afterList['statut']);
    }

    public function test_save_directive_validation_pending_revert_and_cli_runner(): void
    {
        $gappUser = $this->createUserWithRole(Role::GAPP_ROLE);
        $entity = app(GappEntityService::class)->all()->first();
        $formModeDef = app(CatalogueDirectiveService::class)->all()
            ->first(static fn ($d) => ($d['scope'] ?? '') === 'entity' && ($d['slug'] ?? '') === 'form_mode');

        $this->assertNotNull($entity);
        $this->assertNotNull($formModeDef);

        // Valeur invalide ou non supportée en V3 (`drawer`) rejetée en 422
        $this->actingAs($gappUser)->postJson(route('vsDirectives.saveDirective'), [
            'scope' => 'entity',
            'gapp_entity_id' => (int) $entity['id'],
            'catalogue_directive_id' => (int) $formModeDef['id'],
            'value' => 'drawer',
        ])->assertStatus(422);

        // Valeur valide (`fullscreen` ou `modal` différente de l'état actuel) enregistrée + journalisée dans PendingGenerationService
        $targetFormMode = (($entity['form_mode'] ?? 'modal') === 'fullscreen') ? 'modal' : 'fullscreen';
        $saveRes = $this->actingAs($gappUser)->postJson(route('vsDirectives.saveDirective'), [
            'scope' => 'entity',
            'gapp_entity_id' => (int) $entity['id'],
            'catalogue_directive_id' => (int) $formModeDef['id'],
            'value' => $targetFormMode,
        ])->assertOk();

        $changeKey = $saveRes->json('pending_changes.groups.0.changes.0.change_key');
        $this->assertNotEmpty($changeKey);

        // Annulation via PendingGenerationService::revertChange (Couche Services CRUD)
        $revertRes = $this->actingAs($gappUser)->postJson(route('vsDirectives.pending.revert'), [
            'change_key' => $changeKey,
        ])->assertOk();
        $this->assertSame(0, $revertRes->json('pending_changes.total_changes'));

        // Exécution CLI simulée en test unitaire
        $cliRes = $this->actingAs($gappUser)->postJson(route('vsDirectives.cli.run'), [
            'action' => 'make:crud',
            'entity_id' => (int) $entity['id'],
        ])->assertOk();
        $this->assertTrue((bool) $cliRes->json('success'));
    }

    private function createUserWithRole(string $roleName): User
    {
        $role = Role::firstOrCreate(
            ['name' => $roleName, 'guard_name' => 'web'],
            ['reference' => 'role_' . $roleName . '_' . Str::random(4)]
        );
        $user = User::create([
            'name' => 'Test ' . $roleName,
            'email' => $roleName . '_' . Str::random(6) . '@test.local',
            'password' => Hash::make('password'),
        ]);
        $user->assignRole($role);

        return $user;
    }

    private function copyDirectory(string $src, string $dst): void
    {
        @mkdir($dst, 0775, true);
        $it = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($src, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::SELF_FIRST
        );
        foreach ($it as $item) {
            $target = $dst . DIRECTORY_SEPARATOR . $it->getSubPathname();
            $item->isDir() ? @mkdir($target, 0775, true) : copy($item->getPathname(), $target);
        }
    }

    private function deleteDirectory(string $dir): void
    {
        $it = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($it as $entry) {
            $entry->isDir() ? @rmdir($entry->getPathname()) : @unlink($entry->getPathname());
        }
        @rmdir($dir);
    }
}
