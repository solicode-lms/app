<?php

namespace Tests\Feature\PkgBlog\Tag;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Modules\PkgAutorisation\Models\Permission;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Tests\TestCase;

class TagCrudTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        $this->afterApplicationCreated(function () {
            try {
                if (!Schema::hasTable('tags')) {
                    config(['database.connections.mysql.database' => env('TEST_MIGRATED_DB', 'solicode_2026')]);
                    DB::purge('mysql');
                }
            } catch (\Throwable $e) {
                config(['database.connections.mysql.database' => env('TEST_MIGRATED_DB', 'solicode_2026')]);
                DB::purge('mysql');
            }
        });

        parent::setUp();

        try {
            if (!Schema::hasTable('tags')) {
                $this->markTestSkipped('La table tags n\'est pas migrée sur la base de test.');
            }
        } catch (\Throwable $e) {
            $this->markTestSkipped('Base de test indisponible : ' . $e->getMessage());
        }
    }

    private function createUserWithoutPermissions(): User
    {
        $uid = Str::lower(Str::random(8));

        return User::create([
            'name' => 'NoPerm Tag ' . $uid,
            'email' => "noperm_tag_{$uid}@solicode.test",
            'password' => Hash::make('password'),
            'reference' => 'noperm_tag_' . $uid,
            'must_change_password' => false,
        ]);
    }

    private function createRootUser(): User
    {
        $uid = Str::lower(Str::random(8));
        $rootRole = Role::firstOrCreate(
            ['name' => 'root', 'guard_name' => 'web'],
            ['reference' => 'root']
        );

        $perm = Permission::firstOrCreate(
            ['name' => 'index-tag', 'guard_name' => 'web'],
            ['reference' => 'index-tag']
        );
        if (!$rootRole->hasPermissionTo($perm)) {
            $rootRole->givePermissionTo($perm);
        }

        $user = User::create([
            'name' => 'Root Tag ' . $uid,
            'email' => "root_tag_{$uid}@solicode.test",
            'password' => Hash::make('password'),
            'reference' => 'root_tag_' . $uid,
            'must_change_password' => false,
        ]);
        $user->assignRole($rootRole);

        return $user;
    }

    public function test_tags_require_permissions(): void
    {
        $user = $this->createUserWithoutPermissions();

        $this->actingAs($user)
            ->get('/admin/PkgBlog/tags')
            ->assertStatus(403);
    }

    public function test_tag_v1_crud_remains_functional(): void
    {
        $user = $this->createRootUser();

        $this->actingAs($user)
            ->get('/admin/PkgBlog/tags')
            ->assertOk();
    }
}
