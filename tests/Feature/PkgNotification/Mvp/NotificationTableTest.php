<?php

namespace Tests\Feature\PkgNotification\Mvp;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Tests\TestCase;

class NotificationTableTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUpTraits()
    {
        try {
            if (!Schema::hasTable('notifications') || !Schema::hasTable('users')) {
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

        if (!Schema::hasTable('notifications') || !Schema::hasTable('users')) {
            $this->markTestSkipped('Les tables PkgNotification ne sont pas migrées.');
        }
    }

    public function test_notification_custom_table_stub_renders_native_columns_and_data_lien_action(): void
    {
        $customTablePath = base_path('modules/PkgNotification/resources/views/notification/custom/_table.blade.php');
        $this->assertFileExists($customTablePath);
        $this->assertSame("@extends('PkgNotification::notification._table')", trim(file_get_contents($customTablePath) ?: ''));

        $uid = Str::lower(Str::random(6));
        $role = Role::firstOrCreate(['name' => 'root', 'guard_name' => 'web'], ['reference' => 'root']);
        $root = User::create([
            'name' => 'Notif Root ' . $uid,
            'email' => "notif_root_{$uid}@solicode.test",
            'password' => Hash::make('password'),
            'reference' => 'USR-NOTIF-' . $uid,
            'must_change_password' => false,
        ]);
        $root->assignRole($role);

        $html = $this->actingAs($root)
            ->get(route('notifications.index'))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('item.is_read', $html);
        $this->assertStringContainsString('item.sent_at_human', $html);
        $this->assertStringContainsString('item.data_lien', $html);
    }
}
