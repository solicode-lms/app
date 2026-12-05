<?php

namespace Tests\Feature\PkgWidgets\WidgetUtilisateur;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Modules\Core\Controllers\Base\Admin3Controller;
use Modules\Core\Controllers\Base\CrudController;
use Modules\Core\Services\Base3Service;
use Modules\PkgAutorisation\Models\Permission;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgWidgets\Controllers\WidgetController;
use Modules\PkgWidgets\Controllers\WidgetUtilisateurController;
use Modules\PkgWidgets\Models\Widget;
use Modules\PkgWidgets\Models\WidgetUtilisateur;
use Modules\PkgWidgets\Services\WidgetService;
use Modules\PkgWidgets\Services\WidgetUtilisateurService;
use Modules\PkgWidgets\Widgets\WidgetRegistry;
use Tests\TestCase;

class WidgetUtilisateurV3Test extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        $this->afterApplicationCreated(function () {
            try {
                if (!Schema::hasTable('widgets') || !Schema::hasTable('widget_utilisateurs')) {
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
            if (!Schema::hasTable('widgets') || !Schema::hasTable('widget_utilisateurs') || !Schema::hasColumn('widgets', 'type')) {
                $this->markTestSkipped('La migration V3 de PkgWidgets n est pas encore exécutée sur la base de test.');
            }
        } catch (\Throwable $e) {
            $this->markTestSkipped('Base de test indisponible : ' . $e->getMessage());
        }
    }

    private function createWidgetUser(string $roleName): User
    {
        $uid = Str::lower(Str::random(8));
        $role = Role::firstOrCreate(
            ['name' => $roleName, 'guard_name' => 'web'],
            ['reference' => $roleName]
        );

        $permissions = [
            'index-widget',
            'show-widget',
            'create-widget',
            'store-widget',
            'edit-widget',
            'update-widget',
            'destroy-widget',
            'index-widgetUtilisateur',
            'show-widgetUtilisateur',
            'create-widgetUtilisateur',
            'store-widgetUtilisateur',
            'edit-widgetUtilisateur',
            'update-widgetUtilisateur',
            'destroy-widgetUtilisateur',
        ];
        foreach ($permissions as $permName) {
            $perm = Permission::firstOrCreate(
                ['name' => $permName, 'guard_name' => 'web'],
                ['reference' => $permName]
            );
            if (!$role->hasPermissionTo($perm)) {
                $role->givePermissionTo($perm);
            }
        }

        $user = User::create([
            'name' => 'Widget User ' . $uid,
            'email' => "widget_{$roleName}_{$uid}@solicode.test",
            'password' => Hash::make('password'),
            'reference' => "widget_{$roleName}_{$uid}",
            'must_change_password' => false,
        ]);
        $user->assignRole($role);

        return $user;
    }

    public function test_architecture_v3_and_cleanup_of_obsolete_entities_and_v1_views(): void
    {
        $this->assertInstanceOf(Base3Service::class, app(WidgetService::class));
        $this->assertInstanceOf(Base3Service::class, app(WidgetUtilisateurService::class));
        $this->assertInstanceOf(CrudController::class, app(WidgetController::class));
        $this->assertInstanceOf(Admin3Controller::class, app(WidgetController::class));
        $this->assertInstanceOf(CrudController::class, app(WidgetUtilisateurController::class));
        $this->assertInstanceOf(Admin3Controller::class, app(WidgetUtilisateurController::class));

        $this->assertFalse(Schema::hasTable('widget_operations'));
        $this->assertFalse(Schema::hasTable('widget_types'));
        $this->assertFalse(Schema::hasTable('section_widgets'));
        $this->assertFileDoesNotExist(base_path('modules/PkgWidgets/Services/WidgetServiceOld.php'));
        $this->assertDirectoryDoesNotExist(base_path('modules/PkgWidgets/Services/WidgetServiceTraits'));

        foreach (['widget', 'widgetUtilisateur'] as $dir) {
            foreach (['create.blade.php', 'edit.blade.php', 'show.blade.php', '_edit.blade.php'] as $file) {
                $this->assertFileDoesNotExist(base_path("modules/PkgWidgets/resources/views/{$dir}/{$file}"));
                $this->assertFileDoesNotExist(base_path("modules/PkgWidgets/resources/views/{$dir}/custom/{$file}"));
            }
        }
    }

    public function test_sync_from_code_loads_registry_idempotently(): void
    {
        $admin = $this->createWidgetUser(User::ADMIN);

        $first = $this->actingAs($admin)
            ->postJson('/admin/PkgWidgets/widgets/sync-from-code')
            ->assertOk()
            ->assertJsonPath('success', true);

        $registryCount = count(WidgetRegistry::all());
        $this->assertSame($registryCount, (int) $first->json('summary.total'));
        $this->assertGreaterThanOrEqual($registryCount, Widget::count());

        $second = $this->actingAs($admin)
            ->postJson('/admin/PkgWidgets/widgets/sync-from-code')
            ->assertOk()
            ->assertJsonPath('summary.created', 0)
            ->assertJsonPath('summary.existing', $registryCount);

        $this->assertSame($registryCount, (int) $second->json('summary.total'));

        $widgetsHtml = $this->actingAs($admin)
            ->get('/admin/PkgWidgets/widgets')
            ->assertOk()
            ->getContent();
        $this->assertStringContainsString('widgets/sync-from-code', $widgetsHtml);
    }

    public function test_dashboard_reads_widgets_without_writing_and_persists_lazy_preferences(): void
    {
        $formateur = $this->createWidgetUser(User::FORMATEUR);

        // S'assurer que le catalogue contient les widgets du code
        app(WidgetService::class)->syncFromRegistry();

        $this->assertSame(0, WidgetUtilisateur::where('user_id', $formateur->id)->count());

        // 1. Lecture directe en Vue Widgets (défaut) : 0 INSERT dans widget_utilisateurs
        $widgetsRes = $this->actingAs($formateur)
            ->getJson('/admin/PkgWidgets/widgetUtilisateurs')
            ->assertOk()
            ->assertJsonPath('viewType', 'widgets')
            ->assertJsonPath('hiddenWidgets', []);

        $this->assertSame(0, WidgetUtilisateur::where('user_id', $formateur->id)->count());
        $items = $widgetsRes->json('data');
        $this->assertNotEmpty($items);
        $this->assertNull($items[0]['id']);
        $this->assertNotEmpty($items[0]['widget_html']);

        $firstWidgetId = (int) $items[0]['widget_id'];
        $secondWidgetId = (int) $items[1]['widget_id'];

        // 2. Masquage d'un widget (visible = false) -> écrit uniquement cette surcharge
        $this->actingAs($formateur)
            ->postJson('/admin/PkgWidgets/widgetUtilisateurs/save-preference', [
                'widget_id' => $firstWidgetId,
                'visible' => false,
            ])
            ->assertOk()
            ->assertJsonPath('item.visible', false);

        $this->assertSame(1, WidgetUtilisateur::where('user_id', $formateur->id)->count());

        // 3. Vue Widgets exclut le widget masqué et l'expose dans hiddenWidgets ; Vue Table le garde visible à gérer
        $afterHide = $this->actingAs($formateur)
            ->getJson('/admin/PkgWidgets/widgetUtilisateurs')
            ->assertOk();
        $visibleIds = collect($afterHide->json('data'))->pluck('widget_id')->all();
        $this->assertNotContains($firstWidgetId, $visibleIds);
        $this->assertContains($firstWidgetId, collect($afterHide->json('hiddenWidgets'))->pluck('widget_id')->all());

        $tableRes = $this->actingAs($formateur)
            ->getJson('/admin/PkgWidgets/widgetUtilisateurs?view_type=table')
            ->assertOk()
            ->assertJsonPath('viewType', 'table');
        $tableFirst = collect($tableRes->json('data'))->firstWhere('widget_id', $firstWidgetId);
        $this->assertNotNull($tableFirst);
        $this->assertFalse($tableFirst['visible']);
        $this->assertTrue($tableFirst['is_customized']);

        // 4. Réactivation (visible = true) puis drag-and-drop reorder
        $this->actingAs($formateur)
            ->postJson('/admin/PkgWidgets/widgetUtilisateurs/save-preference', [
                'widget_id' => $firstWidgetId,
                'visible' => true,
            ])
            ->assertOk()
            ->assertJsonPath('item.visible', true);

        $this->actingAs($formateur)
            ->postJson('/admin/PkgWidgets/widgetUtilisateurs/reorder', [
                'ordered_keys' => [$secondWidgetId, $firstWidgetId],
            ])
            ->assertOk()
            ->assertJsonPath('success', true);

        $reorderedRes = $this->actingAs($formateur)
            ->getJson('/admin/PkgWidgets/widgetUtilisateurs')
            ->assertOk();
        $reorderedIds = collect($reorderedRes->json('data'))->pluck('widget_id')->take(2)->all();
        $this->assertSame([$secondWidgetId, $firstWidgetId], $reorderedIds);

        // 5. Réinitialisation : supprime les surcharges de l'utilisateur
        $this->actingAs($formateur)
            ->postJson('/admin/PkgWidgets/widgetUtilisateurs/reset-preferences')
            ->assertOk();
        $this->assertSame(0, WidgetUtilisateur::where('user_id', $formateur->id)->count());
    }

    public function test_html_renders_both_views_drag_and_drop_and_enforces_ownership_isolation(): void
    {
        app(WidgetService::class)->syncFromRegistry();

        $userA = $this->createWidgetUser(User::FORMATEUR);
        $userB = $this->createWidgetUser(User::FORMATEUR);

        $html = $this->actingAs($userA)
            ->get('/admin/PkgWidgets/widgetUtilisateurs')
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('data-gapp-drag-item', $html);
        $this->assertStringContainsString('dragStartOrdre', $html);
        $this->assertStringContainsString('dropOrdre', $html);
        $this->assertStringContainsString('save-preference', $html);
        $this->assertStringContainsString('reset-preferences', $html);

        $widget = Widget::whereHas('roles', fn ($q) => $q->where('name', User::FORMATEUR))->firstOrFail();
        $prefA = app(WidgetUtilisateurService::class)->savePreference($userA, $widget->id, ['visible' => false]);

        $this->actingAs($userB)
            ->putJson("/admin/PkgWidgets/widgetUtilisateurs/{$prefA->id}", [
                'ordre' => 2,
                'user_id' => $userA->id,
                'widget_id' => $widget->id,
                'titre' => 'Hack',
                'visible' => true,
            ])
            ->assertStatus(403);

        $this->actingAs($userB)
            ->deleteJson("/admin/PkgWidgets/widgetUtilisateurs/{$prefA->id}")
            ->assertStatus(403);

        // Compatibilité V1->V3 (ex. BaseUserController) : prepareDataForIndexView fonctionne sur WidgetUtilisateurService
        $compat = app(WidgetUtilisateurService::class)->prepareDataForIndexView([]);
        $this->assertArrayHasKey('widgetUtilisateur_compact_value', $compat);
        $this->assertArrayHasKey('widgetUtilisateurs_initialData', $compat['widgetUtilisateur_compact_value']);
        $this->assertArrayHasKey('widgetUtilisateurs_initialMeta', $compat['widgetUtilisateur_compact_value']);
    }
}
