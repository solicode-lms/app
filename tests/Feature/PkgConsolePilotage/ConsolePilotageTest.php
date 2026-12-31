<?php

namespace Tests\Feature\PkgConsolePilotage;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;
use Modules\Core\Menus\MenuRegistry;
use Modules\Core\Services\MenuItemService;
use Modules\Core\Services\UserModelFilterService;
use Modules\Core\Services\UserPackageParametreService;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgConsolePilotage\Controllers\ConsolePilotageController;
use Tests\TestCase;

class ConsolePilotageTest extends TestCase
{
    public function test_console_pilotage_routes_are_registered(): void
    {
        $this->assertTrue(Route::has('consolePilotage.index'));
        $this->assertTrue(Route::has('consolePilotage.data'));
        $this->assertTrue(Route::has('consolePilotage.checkUpdates'));
        $this->assertTrue(Route::has('consolePilotage.refreshStats'));
        $this->assertTrue(Route::has('consolePilotage.savePreferences'));
        $this->assertTrue(Route::has('consolePilotage.drawer.task'));
    }

    public function test_guest_is_redirected_from_console_pilotage(): void
    {
        $response = $this->get(route('consolePilotage.index'));
        $response->assertRedirect();
    }

    public function test_apprenant_is_forbidden_on_console_pilotage(): void
    {
        $apprenantUser = User::whereHas('roles', fn ($q) => $q->where('name', Role::APPRENANT_ROLE))
            ->whereDoesntHave('roles', fn ($q) => $q->whereIn('name', [Role::FORMATEUR_ROLE, Role::ADMIN_FORMATEUR_ROLE, 'admin', 'root']))
            ->first();

        if (!$apprenantUser) {
            $this->markTestSkipped('Aucun utilisateur purement apprenant disponible dans la base de test.');
        }

        $this->actingAs($apprenantUser)
            ->get(route('consolePilotage.index'))
            ->assertForbidden();
    }

    public function test_formateur_can_access_console_pilotage_and_data_version_short_circuit(): void
    {
        $formateurUser = User::whereHas('roles', fn ($q) => $q->where('name', Role::FORMATEUR_ROLE))->first();

        if (!$formateurUser) {
            $this->markTestSkipped('Aucun utilisateur formateur disponible dans la base de test.');
        }

        $this->actingAs($formateurUser)
            ->get(route('consolePilotage.index'))
            ->assertOk()
            ->assertSee('Console de Pilotage');

        $dataRes = $this->actingAs($formateurUser)
            ->getJson(route('consolePilotage.data'))
            ->assertOk()
            ->assertJsonStructure(['version', 'updated_at', 'badges', 'activite', 'encadrement', 'validation', 'aide', 'absents']);

        $version = (string) $dataRes->json('version');
        $this->assertNotSame('', $version);

        $this->actingAs($formateurUser)
            ->getJson(route('consolePilotage.data', ['_known_version' => $version]))
            ->assertOk()
            ->assertJson(['unchanged' => true, 'version' => $version]);
    }

    public function test_drawer_blade_component_renders_cleanly(): void
    {
        $html = Blade::render('<x-ui.drawer name="test-drawer" title="Test Drawer"><p>Contenu</p></x-ui.drawer>');
        $this->assertStringContainsString('data-aui-modal-name="test-drawer"', $html);
        $this->assertStringContainsString('Contenu', $html);
    }

    public function test_console_pilotage_is_in_formateur_menu_and_hidden_for_apprenant(): void
    {
        $formateurMenu = collect(MenuRegistry::formateurMenu());
        $entry = $formateurMenu->firstWhere('reference', 'menu:formateur:console-pilotage');
        $this->assertNotNull($entry);
        $this->assertSame('Console de Pilotage', $entry['label']);
        $this->assertSame('consolePilotage.index', $entry['route_name']);
        $this->assertSame('admin/console-pilotage*', $entry['url_pattern']);

        $apprenantMenu = collect(MenuRegistry::apprenantMenu());
        $this->assertNull($apprenantMenu->firstWhere('route_name', 'consolePilotage.index'));

        $formateurRole = Role::where('name', Role::FORMATEUR_ROLE)->first();
        $formateurUser = User::whereHas('roles', fn ($q) => $q->where('name', Role::FORMATEUR_ROLE))->first();
        if (!$formateurRole || !$formateurUser) {
            $this->markTestSkipped('Rôle ou utilisateur formateur indisponible en base.');
        }

        $menuService = app(MenuItemService::class);
        $menuService->syncFromCode($formateurRole);

        $this->actingAs($formateurUser);
        $tree = $menuService->getSidebarTreeForUser($formateurUser);
        $labels = collect($tree)->flatMap(fn (array $section) => collect($section['items'])->pluck('label'))->all();
        $urls = collect($tree)->flatMap(fn (array $section) => collect($section['items'])->pluck('url'))->all();

        $this->assertContains('Console de Pilotage', $labels);
        $this->assertContains(route('consolePilotage.index'), $urls);

        $apprenantUser = User::whereHas('roles', fn ($q) => $q->where('name', Role::APPRENANT_ROLE))
            ->whereDoesntHave('roles', fn ($q) => $q->whereIn('name', [Role::FORMATEUR_ROLE, Role::ADMIN_FORMATEUR_ROLE, 'admin', 'root']))
            ->first();
        if ($apprenantUser) {
            $this->actingAs($apprenantUser);
            $apprenantTree = $menuService->getSidebarTreeForUser($apprenantUser);
            $apprenantUrls = collect($apprenantTree)->flatMap(fn (array $section) => collect($section['items'])->pluck('url'))->all();
            $this->assertNotContains(route('consolePilotage.index'), $apprenantUrls);
        }
    }

    public function test_urgences_and_right_panel_preferences_are_persisted_in_database(): void
    {
        $formateurUser = User::whereHas('roles', fn ($q) => $q->where('name', Role::FORMATEUR_ROLE))->first();
        if (!$formateurUser) {
            $this->markTestSkipped('Aucun utilisateur formateur disponible dans la base de test.');
        }

        $prefService = app(UserPackageParametreService::class);
        $previous = $prefService->getParametres($formateurUser->id, ConsolePilotageController::PREF_PACKAGE);

        try {
            $this->actingAs($formateurUser)
                ->postJson(route('consolePilotage.savePreferences'), [
                    'urgences_only' => true,
                    'right_panel_hidden' => true,
                    'activite_view' => 'table',
                    'activite_group_by' => 'parcours',
                ])
                ->assertOk()
                ->assertJsonPath('success', true)
                ->assertJsonPath('preferences.urgences_only', true)
                ->assertJsonPath('preferences.right_panel_hidden', true)
                ->assertJsonPath('preferences.activite_view', 'table')
                ->assertJsonPath('preferences.activite_group_by', 'parcours');

            $this->assertTrue((bool) $prefService->getParametre($formateurUser->id, ConsolePilotageController::PREF_PACKAGE, 'urgences_only'));
            $this->assertTrue((bool) $prefService->getParametre($formateurUser->id, ConsolePilotageController::PREF_PACKAGE, 'right_panel_hidden'));
            $this->assertSame('table', $prefService->getParametre($formateurUser->id, ConsolePilotageController::PREF_PACKAGE, 'activite_view'));
            $this->assertSame('parcours', $prefService->getParametre($formateurUser->id, ConsolePilotageController::PREF_PACKAGE, 'activite_group_by'));

            $res = $this->actingAs($formateurUser)
                ->get(route('consolePilotage.index'))
                ->assertOk();
            $html = $res->getContent();
            $this->assertStringContainsString('"urgences_only":true', $html);
            $this->assertStringContainsString('"right_panel_hidden":true', $html);
            $this->assertStringContainsString('"activite_view":"table"', $html);
            $this->assertStringContainsString('"activite_group_by":"parcours"', $html);
        } finally {
            if (empty($previous)) {
                $prefService->clearParametres($formateurUser->id, ConsolePilotageController::PREF_PACKAGE);
            } else {
                $prefService->setParametres($formateurUser->id, ConsolePilotageController::PREF_PACKAGE, $previous);
            }
        }
    }

    public function test_project_context_filter_pin_unpin_and_native_modals_without_iframe(): void
    {
        $formateurUser = User::whereHas('roles', fn ($q) => $q->where('name', Role::FORMATEUR_ROLE))->first();
        if (!$formateurUser) {
            $this->markTestSkipped('Aucun utilisateur formateur disponible dans la base de test.');
        }

        $filterService = app(UserModelFilterService::class);
        $this->actingAs($formateurUser);
        $previousFilter = $filterService->getLastSavedFilter(
            ConsolePilotageController::FILTER_MODEL_KEY,
            ConsolePilotageController::FILTER_MODEL_KEY
        );

        try {
            $this->actingAs($formateurUser)
                ->postJson(route('userModelFilters.pin'), [
                    'model_name' => ConsolePilotageController::FILTER_MODEL_KEY,
                    'context_key' => ConsolePilotageController::FILTER_MODEL_KEY,
                    'filters' => ['projet_id' => '42'],
                ])
                ->assertOk()
                ->assertJsonPath('pinned', true);

            $html = $this->actingAs($formateurUser)
                ->get(route('consolePilotage.index'))
                ->assertOk()
                ->getContent();

            $this->assertStringContainsString('"projet_id":"42"', $html);
            $this->assertStringContainsString('"isFilterPinned":true', $html);
            $this->assertStringContainsString('Supprimer filtre', $html);
            $this->assertStringContainsString('Fixer le filtre', $html);

            // Zéro iframe dans la Console + 3 modales CRUD V3 natives + leurs modales Edit empilables
            $this->assertStringNotContainsString('console-app-modal', $html);
            $this->assertStringNotContainsString('appModal.embedUrl', $html);
            $this->assertStringNotContainsString(
                '<iframe',
                (string) file_get_contents(base_path('modules/PkgConsolePilotage/resources/views/consolePilotage/index.blade.php'))
                    . (string) file_get_contents(base_path('modules/PkgConsolePilotage/resources/views/consolePilotage/_drawer.blade.php'))
                    . (string) preg_replace('/\{\{--.*?--\}\}/s', '', (string) file_get_contents(base_path('modules/PkgConsolePilotage/resources/views/consolePilotage/_app_modal.blade.php')))
            );
            $this->assertStringContainsString('console-crud-realisation-tache', $html);
            $this->assertStringContainsString('console-crud-suivi-accompagnement', $html);
            $this->assertStringContainsString('console-crud-presence', $html);
            $this->assertStringContainsString('console-realisationTache-form-modal', $html);
            $this->assertStringContainsString('console-suiviAccompagnement-form-modal', $html);
            $this->assertStringContainsString('console-presence-form-modal', $html);

            // Vue Classe Active + 4 onglets underline réactifs au mode Urgences + double signal avatar + Assiduité dédiée à droite
            $this->assertStringContainsString('Ma Classe', $html);
            $this->assertStringContainsString('Mains levées', $html);
            $this->assertStringContainsString('<span>Tableau</span>', $html);
            $this->assertStringContainsString('Au Tableau — Activité actuelle', $html);
            $this->assertStringContainsString('Assiduité du jour', $html);
            $this->assertStringContainsString('tabCountActivite()', $html);
            $this->assertStringContainsString('tabCountAide()', $html);
            $this->assertStringContainsString('tabLabelEncadrement()', $html);
            $this->assertStringContainsString('tabCountValidation()', $html);
            $this->assertStringContainsString('totalUrgenciesCount()', $html);
            $this->assertStringContainsString('aui-avatar-hand-badge', $html);
            $this->assertStringContainsString('aui-avatar-activity-dot', $html);
            $this->assertStringContainsString('fa-hand-paper', $html);
            $this->assertStringContainsString('livePollIntervalMs: 3000', $html);
            $this->assertStringContainsString('pollLive()', $html);
            $this->assertStringContainsString('En direct · 3s', $html);
            $this->assertStringContainsString('activiteFilterCounts()', $html);
            $this->assertStringContainsString('groupedActivite()', $html);
            $this->assertStringContainsString('console-group-by', $html);
            $this->assertStringContainsString('Tutoriel / Tâche', $html);
            $this->assertStringContainsString('Parcours (N1/N2/N3)', $html);
            $this->assertStringContainsString('Situation / Urgence', $html);
            $this->assertStringContainsString('Cohorte / Groupe', $html);
            $this->assertStringContainsString('isRightPanelVisible()', $html);
            $this->assertStringContainsString('toggleRightPanel()', $html);
            $this->assertStringContainsString('lg:col-span-12', $html);

            $this->actingAs($formateurUser)
                ->deleteJson(route('userModelFilters.unpin'), [
                    'model_name' => ConsolePilotageController::FILTER_MODEL_KEY,
                    'context_key' => ConsolePilotageController::FILTER_MODEL_KEY,
                ])
                ->assertOk()
                ->assertJsonPath('pinned', false);
        } finally {
            if (empty($previousFilter)) {
                $filterService->clearLastFilter(
                    ConsolePilotageController::FILTER_MODEL_KEY,
                    ConsolePilotageController::FILTER_MODEL_KEY
                );
            } else {
                $filterService->storeLastFilter(
                    ConsolePilotageController::FILTER_MODEL_KEY,
                    ConsolePilotageController::FILTER_MODEL_KEY,
                    $previousFilter
                );
            }
        }
    }
}
