<?php

namespace Tests\Feature\PkgBlog;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgGapp\Services\CrudCustomizationAnalyzerService;
use Modules\PkgGapp\Services\GappStudio\YamlGappRepository;
use Tests\TestCase;

class CustomizationStrategyPhase1Test extends TestCase
{
    use DatabaseTransactions;

    /** @var array<int, string> */
    private array $createdFiles = [];

    /** @var array<int, string> */
    private array $createdDirs = [];

    protected function setUpTraits()
    {
        try {
            if (!Schema::hasTable('users')) {
                config(['database.connections.mysql.database' => env('TEST_MIGRATED_DB', 'solicode_2026')]);
                DB::purge('mysql');
            }
        } catch (\Throwable $e) {
            config(['database.connections.mysql.database' => env('TEST_MIGRATED_DB', 'solicode_2026')]);
            DB::purge('mysql');
        }

        return parent::setUpTraits();
    }

    protected function tearDown(): void
    {
        foreach (array_reverse($this->createdFiles) as $file) {
            if (is_file($file)) {
                @unlink($file);
            }
        }
        foreach (array_reverse($this->createdDirs) as $dir) {
            if (is_dir($dir) && count(scandir($dir) ?: []) <= 2) {
                @rmdir($dir);
            }
        }
        parent::tearDown();
    }

    private function createRootUser(): User
    {
        $uid = Str::lower(Str::random(8));
        $role = Role::firstOrCreate(['name' => 'root', 'guard_name' => 'web'], ['reference' => 'root']);

        $user = User::create([
            'name' => 'Root Custom ' . $uid,
            'email' => "root_custom_{$uid}@solicode.test",
            'password' => Hash::make('password'),
            'reference' => "root_custom_{$uid}",
            'must_change_password' => false,
        ]);
        $user->assignRole($role);

        return $user;
    }

    private function writeTempBlade(string $relativeFromModule, string $content): string
    {
        $fullPath = base_path("modules/PkgBlog/{$relativeFromModule}");
        $dir = dirname($fullPath);
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
            $this->createdDirs[] = $dir;
        }
        file_put_contents($fullPath, $content);
        $this->createdFiles[] = $fullPath;

        return $fullPath;
    }

    public function test_silent_slots_and_unitary_field_override_render_and_keep_parent_in_studio_audit(): void
    {
        $root = $this->createRootUser();

        // 1. Zéro stub vide sur Categorie et Tag (vérifie Zero-Stub sur le prototype)
        $this->assertDirectoryDoesNotExist(base_path('modules/PkgBlog/resources/views/categorie/custom'));
        $this->assertDirectoryDoesNotExist(base_path('modules/PkgBlog/resources/views/tag/custom'));

        // 2. Sans slot ni override champ, l'écran Article s'affiche sans erreur
        $this->actingAs($root)
            ->get(route('articles.index'))
            ->assertOk()
            ->assertDontSee('PHASE1-SLOT-BEFORE-TABLE', false);

        // 3. Injecter un slot silencieux `before_table` + un override unitaire `custom/fields/titre.blade.php`
        $this->writeTempBlade(
            'resources/views/article/custom/slots/before_table.blade.php',
            '<div data-test="phase1-slot">PHASE1-SLOT-BEFORE-TABLE</div>'
        );
        $this->writeTempBlade(
            'resources/views/article/custom/fields/titre.blade.php',
            '<input id="{{ $modalIdPrefix }}_titre" name="titre" type="text" data-test="phase1-field-override" class="aui-input" x-model="form.titre">'
        );

        // 4. Vérifier que le slot et l'override unitaire s'injectent tout en gardant le wrapper Gapp (md:col-span-12, label, erreur)
        $this->actingAs($root)
            ->get(route('articles.index'))
            ->assertOk()
            ->assertSee('PHASE1-SLOT-BEFORE-TABLE', false)
            ->assertSee('data-test="phase1-field-override"', false)
            ->assertSee('errors.titre?.[0]', false);

        // 5. Vérifier dans l'audit Gapp Studio que le slot et l'override unitaire sont classés `Garde parent` (100 % parent exécuté)
        $articleEntry = app(YamlGappRepository::class)->findModelByName('Article');
        $this->assertNotNull($articleEntry);

        $audit = (new CrudCustomizationAnalyzerService())->inspectModel($articleEntry);
        $slotPath = 'resources/views/article/custom/slots/before_table.blade.php';
        $fieldPath = 'resources/views/article/custom/fields/titre.blade.php';

        $this->assertContains($slotPath, $audit['custom_view_files']);
        $this->assertContains($fieldPath, $audit['custom_view_files']);
        $this->assertSame('executed_with_parent', $audit['file_audit_meta'][$slotPath]['execution_status'] ?? null);
        $this->assertSame('executed_with_parent', $audit['file_audit_meta'][$fieldPath]['execution_status'] ?? null);
        $this->assertTrue((bool) ($audit['crud_execution_summary']['gapp_parent_executed'] ?? false));
    }
}
