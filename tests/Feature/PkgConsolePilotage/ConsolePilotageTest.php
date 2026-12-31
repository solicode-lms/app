<?php

namespace Tests\Feature\PkgConsolePilotage;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;
use Modules\Core\Menus\MenuRegistry;
use Modules\Core\Services\MenuItemService;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Tests\TestCase;

class ConsolePilotageTest extends TestCase
{
    public function test_console_pilotage_routes_are_registered(): void
    {
        $this->assertTrue(Route::has('consolePilotage.index'));
        $this->assertTrue(Route::has('consolePilotage.data'));
        $this->assertTrue(Route::has('consolePilotage.checkUpdates'));
        $this->assertTrue(Route::has('consolePilotage.refreshStats'));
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
}
