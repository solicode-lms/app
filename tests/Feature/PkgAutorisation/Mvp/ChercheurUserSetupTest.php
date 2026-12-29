<?php

namespace Tests\Feature\PkgAutorisation\Mvp;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Modules\Core\Services\ActiveRoleService;
use Modules\Core\Services\MenuItemService;
use Modules\PkgAutorisation\Database\Seeders\UserSeeder;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgWidgets\Enums\WidgetSectionEnum;
use Modules\PkgWidgets\Models\Widget;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class ChercheurUserSetupTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        try {
            if (!Schema::hasTable('users') || !Schema::hasTable('roles') || !Schema::hasTable('permissions') || !Schema::hasTable('widgets')) {
                $this->markTestSkipped('Les tables requises ne sont pas migrées sur la base de test.');
            }
        } catch (\Throwable $e) {
            $this->markTestSkipped('Base de test indisponible : ' . $e->getMessage());
        }
    }

    public function test_chercheur_migration_is_idempotent_and_grants_dashboard_profile_and_widgets(): void
    {
        $migrationPath = base_path('modules/PkgAutorisation/Database/Migrations/2026_12_29_000001_create_chercheur_user_and_permissions.php');
        $this->assertFileExists($migrationPath);

        $migration = require $migrationPath;
        $migration->up();
        $migration->up();

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $chercheur = User::where('email', 'chercheur@ofppt-edu.ma')->first();
        $this->assertNotNull($chercheur);
        $this->assertSame('chercheur', $chercheur->name);
        $this->assertFalse((bool) $chercheur->must_change_password);
        $this->assertTrue(Hash::check('chercheur', $chercheur->password));
        $this->assertTrue($chercheur->hasRole(Role::CHERCHEUR_ROLE));
        $this->assertNotNull($chercheur->profile);

        // Permissions via DefaultChercheurPermission
        $this->assertTrue($chercheur->can('index-widgetUtilisateur'));
        $this->assertTrue($chercheur->can('edit-widgetUtilisateur'));
        $this->assertTrue($chercheur->can('update-widgetUtilisateur'));
        $this->assertTrue($chercheur->can('index-profile'));
        $this->assertTrue($chercheur->can('edit-profile'));
        $this->assertTrue($chercheur->can('update-profile'));
        $this->assertTrue($chercheur->can('show-filiere'));
        $this->assertTrue($chercheur->can('show-groupe'));
        $this->assertTrue($chercheur->can('show-projet'));
        $this->assertTrue($chercheur->can('index-notification'));
        $this->assertFalse($chercheur->can('index-user'));

        // Les 11 widgets recherche (9 indicateurs + 2 complémentaires amorçage) sont actifs et réservés au seul rôle chercheur
        $rechercheWidgets = Widget::query()
            ->where('section', WidgetSectionEnum::RECHERCHE->value)
            ->get();
        $this->assertCount(11, $rechercheWidgets);
        foreach ($rechercheWidgets as $widget) {
            $this->assertTrue((bool) $widget->is_active, "Widget {$widget->reference} doit être actif.");
            $this->assertSame([Role::CHERCHEUR_ROLE], $widget->roles()->pluck('name')->all());
        }

        // Menu latéral chercheur
        if (Schema::hasTable('menu_items')) {
            Auth::login($chercheur);
            $tree = app(ActiveRoleService::class)->withUiScope(
                static fn () => app(MenuItemService::class)->getSidebarTreeForUser($chercheur)
            );
            $labels = collect($tree)->flatMap(static fn ($section) => collect($section['items'])->pluck('label'))->all();
            $this->assertContains('Tableau de bord Recherche', $labels);
            $this->assertContains('Mon Profil', $labels);
        }

        // Accès autorisés et interdits en HTTP
        $this->actingAs($chercheur)
            ->get('/admin/PkgWidgets/widgetUtilisateurs')
            ->assertOk();

        $this->actingAs($chercheur)
            ->get('/admin/PkgAutorisation/profiles')
            ->assertOk();

        $this->actingAs($chercheur)
            ->get('/admin/PkgAutorisation/users')
            ->assertStatus(403);
    }

    public function test_user_seeder_from_csv_is_idempotent_and_parses_must_change_password_booleans(): void
    {
        $seeder = new UserSeeder();
        $seeder->seedFromCsv();
        $seeder->seedFromCsv();

        $root = User::where('email', 'root@ofppt-edu.ma')->first();
        $gapp = User::where('email', 'gapp@ofppt-edu.ma')->first();
        $admin = User::where('email', 'admin@ofppt-edu.ma')->first();
        $chercheur = User::where('email', 'chercheur@ofppt-edu.ma')->first();

        $this->assertNotNull($root);
        $this->assertNotNull($gapp);
        $this->assertNotNull($admin);
        $this->assertNotNull($chercheur);

        $this->assertFalse((bool) $root->must_change_password);
        $this->assertFalse((bool) $gapp->must_change_password);
        $this->assertTrue((bool) $admin->must_change_password);
        $this->assertFalse((bool) $chercheur->must_change_password);
        $this->assertTrue($chercheur->hasRole(Role::CHERCHEUR_ROLE));
    }
}
