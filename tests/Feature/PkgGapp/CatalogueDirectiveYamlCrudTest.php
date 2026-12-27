<?php

namespace Tests\Feature\PkgGapp;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgGapp\Services\GappStudio\YamlGappRepository;
use Symfony\Component\Yaml\Yaml;
use Tests\TestCase;

class CatalogueDirectiveYamlCrudTest extends TestCase
{
    use DatabaseTransactions;

    private string $tmpGappDir = '';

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

    protected function setUp(): void
    {
        parent::setUp();

        $sourceGapp = base_path('gapp');
        if (!is_dir("{$sourceGapp}/catalogue-directives")) {
            $this->markTestSkipped('Le dossier gapp/catalogue-directives/ est absent.');
        }

        $this->tmpGappDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'gapp_yaml_crud_test_' . Str::random(8);
        $this->copyDirectory($sourceGapp, $this->tmpGappDir);
        app(YamlGappRepository::class)->setBasePath($this->tmpGappDir);
    }

    protected function tearDown(): void
    {
        app(YamlGappRepository::class)->setBasePath(base_path('gapp'));
        if ($this->tmpGappDir !== '' && is_dir($this->tmpGappDir)) {
            $this->deleteDirectory($this->tmpGappDir);
        }
        parent::tearDown();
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
            if ($item->isDir()) {
                @mkdir($target, 0775, true);
            } else {
                copy($item->getPathname(), $target);
            }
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

    private function createRootUser(): User
    {
        $uid = Str::lower(Str::random(8));
        $role = Role::firstOrCreate(['name' => 'root', 'guard_name' => 'web'], ['reference' => 'root']);

        $user = User::create([
            'name' => 'Root YAML ' . $uid,
            'email' => "root_yaml_{$uid}@solicode.test",
            'password' => Hash::make('password'),
            'reference' => "root_yaml_{$uid}",
            'must_change_password' => false,
        ]);
        $user->assignRole($role);

        return $user;
    }

    public function test_catalogue_directive_yaml_crud_reads_creates_updates_deletes_and_rebuilds_index(): void
    {
        $root = $this->createRootUser();

        // 1. Index HTML + JSON paginé sur les 4 fichiers YAML du catalogue
        $this->actingAs($root)
            ->get(route('catalogueDirectives.index'))
            ->assertStatus(200)
            ->assertSee('Catalogue de Directives', false);

        $listRes = $this->actingAs($root)
            ->getJson(route('catalogueDirectives.index', ['scope' => 'project']))
            ->assertStatus(200);
        $this->assertGreaterThanOrEqual(7, (int) $listRes->json('meta.total'));

        // 2. Création -> persiste dans gapp/catalogue-directives/attribute.yaml + régénère INDEX.md
        $storeRes = $this->actingAs($root)
            ->postJson(route('catalogueDirectives.store'), [
                'slug' => 'demo_yaml_flag',
                'scope' => 'attribute',
                'category' => 'attribute.identity',
                'title_fr' => 'Option démo YAML',
                'type' => 'Boolean',
                'is_implemented' => false,
                'description' => 'Directive créée par le CRUD YAML.',
            ])
            ->assertStatus(201);

        $createdId = (int) $storeRes->json('item.id');
        $this->assertGreaterThan(0, $createdId);

        $attrYaml = Yaml::parseFile("{$this->tmpGappDir}/catalogue-directives/attribute.yaml");
        $found = collect($attrYaml['directives'] ?? [])->firstWhere('slug', 'demo_yaml_flag');
        $this->assertNotNull($found);
        $this->assertFalse($found['is_implemented']);

        $indexMd = (string) file_get_contents("{$this->tmpGappDir}/catalogue-directives/INDEX.md");
        $this->assertStringContainsString('`demo_yaml_flag`', $indexMd);

        // 3. Mise à jour -> passe is_implemented à true
        $this->actingAs($root)
            ->putJson(route('catalogueDirectives.update', ['catalogueDirective' => $createdId]), [
                'slug' => 'demo_yaml_flag',
                'scope' => 'attribute',
                'category' => 'attribute.identity',
                'title_fr' => 'Option démo YAML activée',
                'type' => 'Boolean',
                'is_implemented' => true,
                'description' => 'Implémentée.',
            ])
            ->assertStatus(200);

        $attrYamlAfter = Yaml::parseFile("{$this->tmpGappDir}/catalogue-directives/attribute.yaml");
        $updated = collect($attrYamlAfter['directives'] ?? [])->firstWhere('slug', 'demo_yaml_flag');
        $this->assertTrue($updated['is_implemented'] ?? false);

        // 4. Suppression -> retirée du YAML et de INDEX.md
        $this->actingAs($root)
            ->deleteJson(route('catalogueDirectives.destroy', ['catalogueDirective' => $createdId]))
            ->assertStatus(200);

        $indexMdAfter = (string) file_get_contents("{$this->tmpGappDir}/catalogue-directives/INDEX.md");
        $this->assertStringNotContainsString('`demo_yaml_flag`', $indexMdAfter);
    }

    public function test_gapp_entity_yaml_crud_lists_and_updates_entity_directives(): void
    {
        $root = $this->createRootUser();

        $this->actingAs($root)
            ->get(route('gappEntities.index'))
            ->assertStatus(200)
            ->assertSee('Entités Gapp', false);

        $json = $this->actingAs($root)
            ->getJson(route('gappEntities.index', ['storage_driver' => 'yaml']))
            ->assertStatus(200);

        $names = collect($json->json('data'))->pluck('name')->all();
        $this->assertContains('Tag', $names);
        $this->assertContains('CatalogueDirective', $names);
        $this->assertContains('GappEntity', $names);

        $tagRow = collect($json->json('data'))->firstWhere('name', 'Tag');
        $this->assertNotNull($tagRow);

        $this->actingAs($root)
            ->putJson(route('gappEntities.update', ['gappEntity' => $tagRow['id']]), [
                'name' => 'Tag',
                'package_name' => 'PkgBlog',
                'table_name' => 'tags',
                'generation' => 'embedded_crud',
                'storage_driver' => 'yaml',
                'icon' => 'fas fa-tag',
            ])
            ->assertStatus(200);

        $tagYaml = Yaml::parseFile("{$this->tmpGappDir}/entities/PkgBlog/Tag.yaml");
        $this->assertSame('embedded_crud', $tagYaml['entity']['generation'] ?? null);
        $this->assertSame('fas fa-tag', $tagYaml['entity']['icon'] ?? null);
    }
}
