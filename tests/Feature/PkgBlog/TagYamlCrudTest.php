<?php

namespace Tests\Feature\PkgBlog;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Symfony\Component\Yaml\Yaml;
use Tests\TestCase;

class TagYamlCrudTest extends TestCase
{
    use DatabaseTransactions;

    private string $tagsYamlPath = '';
    private string $originalYamlContent = '';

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
        $this->tagsYamlPath = base_path('modules/PkgBlog/Database/data/tags.yaml');
        $this->originalYamlContent = is_file($this->tagsYamlPath) ? (string) file_get_contents($this->tagsYamlPath) : '';
    }

    protected function tearDown(): void
    {
        if ($this->originalYamlContent !== '') {
            file_put_contents($this->tagsYamlPath, $this->originalYamlContent);
        }
        parent::tearDown();
    }

    private function createRootUser(): User
    {
        $uid = Str::lower(Str::random(8));
        $role = Role::firstOrCreate(['name' => 'root', 'guard_name' => 'web'], ['reference' => 'root']);

        $user = User::create([
            'name' => 'Root Tag YAML ' . $uid,
            'email' => "root_tag_{$uid}@solicode.test",
            'password' => Hash::make('password'),
            'reference' => "root_tag_{$uid}",
            'must_change_password' => false,
        ]);
        $user->assignRole($role);

        return $user;
    }

    public function test_pkg_blog_tag_crud_persists_directly_in_yaml_file(): void
    {
        $root = $this->createRootUser();

        // 1. Index HTML + JSON
        $this->actingAs($root)
            ->get(route('tags.index'))
            ->assertStatus(200);

        $this->actingAs($root)
            ->getJson(route('tags.index'))
            ->assertStatus(200)
            ->assertJsonStructure(['data', 'meta', 'permissions']);

        // 2. Création dans tags.yaml (zéro SQL)
        $uniqueName = 'YamlTag_' . Str::random(6);
        $createRes = $this->actingAs($root)
            ->postJson(route('tags.store'), [
                'nom' => $uniqueName,
                'description' => 'Stocké en YAML pur.',
            ])
            ->assertStatus(201);

        $tagId = (int) $createRes->json('item.id');
        $this->assertGreaterThan(0, $tagId);

        $yamlData = Yaml::parseFile($this->tagsYamlPath);
        $found = collect($yamlData['items'] ?? [])->firstWhere('id', $tagId);
        $this->assertNotNull($found);
        $this->assertSame($uniqueName, $found['nom']);

        // 3. Mise à jour
        $updatedName = $uniqueName . '_Updated';
        $this->actingAs($root)
            ->putJson(route('tags.update', ['tag' => $tagId]), [
                'nom' => $updatedName,
                'description' => 'Mis à jour en YAML.',
            ])
            ->assertStatus(200);

        $yamlAfterUpdate = Yaml::parseFile($this->tagsYamlPath);
        $foundUpdated = collect($yamlAfterUpdate['items'] ?? [])->firstWhere('id', $tagId);
        $this->assertSame($updatedName, $foundUpdated['nom']);

        // 4. Suppression
        $this->actingAs($root)
            ->deleteJson(route('tags.destroy', ['tag' => $tagId]))
            ->assertStatus(200);

        $yamlAfterDelete = Yaml::parseFile($this->tagsYamlPath);
        $this->assertNull(collect($yamlAfterDelete['items'] ?? [])->firstWhere('id', $tagId));
    }
}
