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
        $this->assertTrue(Route::has('consolePilotage.apprenant.competences'));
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
            ->assertJsonStructure(['version', 'updated_at', 'badges', 'activite', 'encadrement', 'prototype', 'realisation', 'validation', 'aide', 'absents', 'student_tasks']);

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

    public function test_tache_format_display_title_strips_tuto_sequence_and_redondant_prefixes(): void
    {
        $raw = "Tuto Séquence : Organiser les cas d'utilisation par Acteur et par Sprint (Itération 1 — Sprint 1)";
        $expected = "Organiser les cas d'utilisation par Acteur et par Sprint (Itération 1 — Sprint 1)";

        $this->assertSame($expected, \Modules\PkgCreationTache\Models\Tache::formatDisplayTitle($raw));
        $this->assertSame($expected, \Modules\PkgCreationTache\Models\Tache::formatDisplayTitle('Tutoriel : ' . $expected));
        $this->assertSame($expected, \Modules\PkgCreationTache\Models\Tache::formatDisplayTitle('7 - Tuto Séquence : ' . $expected));

        $tache = new \Modules\PkgCreationTache\Models\Tache(['priorite' => 8, 'titre' => $raw]);
        $this->assertSame('8 - ' . $expected, (string) $tache);
        $this->assertSame($expected, $tache->display_title);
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
                    'activite_group_by' => 'etat',
                    'encadrement_group_by' => 'tutoriel',
                    'tab_views' => [
                        'activite' => 'avatar',
                        'aide' => 'classe',
                        'encadrement' => 'table',
                        'validation' => 'table',
                    ],
                ])
                ->assertOk()
                ->assertJsonPath('success', true)
                ->assertJsonPath('preferences.urgences_only', true)
                ->assertJsonPath('preferences.right_panel_hidden', true)
                ->assertJsonPath('preferences.activite_view', 'avatar')
                ->assertJsonPath('preferences.tab_views.activite', 'avatar')
                ->assertJsonPath('preferences.tab_views.encadrement', 'table')
                ->assertJsonPath('preferences.tab_views.validation', 'table')
                ->assertJsonPath('preferences.activite_group_by', 'etat')
                ->assertJsonPath('preferences.encadrement_group_by', 'tutoriel');

            $this->assertTrue((bool) $prefService->getParametre($formateurUser->id, ConsolePilotageController::PREF_PACKAGE, 'urgences_only'));
            $this->assertTrue((bool) $prefService->getParametre($formateurUser->id, ConsolePilotageController::PREF_PACKAGE, 'right_panel_hidden'));
            $this->assertSame('avatar', $prefService->getParametre($formateurUser->id, ConsolePilotageController::PREF_PACKAGE, 'activite_view'));
            $this->assertSame('etat', $prefService->getParametre($formateurUser->id, ConsolePilotageController::PREF_PACKAGE, 'activite_group_by'));
            $this->assertSame('tutoriel', $prefService->getParametre($formateurUser->id, ConsolePilotageController::PREF_PACKAGE, 'encadrement_group_by'));
            $savedTabViews = $prefService->getParametre($formateurUser->id, ConsolePilotageController::PREF_PACKAGE, 'tab_views');
            $this->assertSame('avatar', $savedTabViews['activite'] ?? null);
            $this->assertSame('table', $savedTabViews['validation'] ?? null);

            $res = $this->actingAs($formateurUser)
                ->get(route('consolePilotage.index'))
                ->assertOk();
            $html = $res->getContent();
            $this->assertStringContainsString('"urgences_only":true', $html);
            $this->assertStringContainsString('"right_panel_hidden":true', $html);
            $this->assertStringContainsString('"tab_views":{"activite":"avatar","aide":"classe","encadrement":"table","prototype":"classe","realisation":"classe","validation":"table","assiduite":"classe"}', $html);
            $this->assertStringContainsString('"activite_group_by":"etat"', $html);
            $this->assertStringContainsString('"encadrement_group_by":"tutoriel"', $html);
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

            // Zéro iframe, zéro tiroir recouvrant et zéro dock bas + Panneau droit split + 3 modales CRUD V3 natives empilables
            $this->assertStringNotContainsString('console-app-modal', $html);
            $this->assertStringNotContainsString('appModal.embedUrl', $html);
            $this->assertStringNotContainsString('console-task-drawer', $html);
            $this->assertStringNotContainsString('openTaskDrawer', $html);
            $this->assertStringNotContainsString('console-quick-action-dock', $html);
            $this->assertStringNotContainsString('En direct · 3s', $html);
            $this->assertStringNotContainsString('raisedHandSummaryText', $html);
            $this->assertStringNotContainsString(
                '<iframe',
                (string) file_get_contents(base_path('modules/PkgConsolePilotage/resources/views/consolePilotage/index.blade.php'))
                    . (string) file_get_contents(base_path('modules/PkgConsolePilotage/resources/views/consolePilotage/_right_panel.blade.php'))
                    . (string) preg_replace('/\{\{--.*?--\}\}/s', '', (string) file_get_contents(base_path('modules/PkgConsolePilotage/resources/views/consolePilotage/_app_modal.blade.php')))
            );
            $this->assertStringContainsString('console-right-panel', $html);
            $this->assertStringContainsString('console-student-tasks-panel', $html);
            $this->assertStringContainsString('selectStudent(', $html);
            $this->assertStringContainsString('selectedStudentTasks()', $html);
            $this->assertStringContainsString('isActionBusy(', $html);
            $this->assertStringContainsString('fa-spinner fa-spin', $html);
            $this->assertStringContainsString('data-aui-tooltip', $html);
            $this->assertStringContainsString('Autoriser Parallèle', $html);
            $this->assertStringContainsString('Mettre en pause', $html);
            $this->assertStringContainsString('openBulkEditForVisibleList(', $html);
            $this->assertStringContainsString('gapp:open-bulk-edit', $html);
            $this->assertStringContainsString('console-job-progress-banner', $html);
            $this->assertStringContainsString('trackBackgroundJob(', $html);
            $this->assertStringContainsString('gapp:job-progress.window', $html);
            $this->assertStringContainsString('formatTaskLabel(', $html);
            $this->assertStringNotContainsString('fa-comments', (string) file_get_contents(base_path('modules/PkgConsolePilotage/resources/views/consolePilotage/_right_panel.blade.php')));
            $this->assertStringNotContainsString('rp-ip-val-', $html);
            $this->assertStringContainsString('openEditRealisationTache(', $html);
            $this->assertStringContainsString('console-crud-realisation-tache', $html);
            $this->assertStringContainsString('console-crud-suivi-accompagnement', $html);
            $this->assertStringContainsString('console-crud-presence', $html);
            $this->assertStringContainsString('console-realisationTache-form-modal', $html);
            $this->assertStringContainsString('console-suiviAccompagnement-form-modal', $html);
            $this->assertStringContainsString('console-presence-form-modal', $html);

            // Listes filtrables ActiveUI <x-ui.select> (sans <select> HTML brut)
            $this->assertStringContainsString('auiSelect(', $html);
            $this->assertStringContainsString('console-filter-projet', $html);
            $this->assertStringContainsString('console-group-by', $html);
            $this->assertStringContainsString('console-encadrement-group-by', $html);
            $this->assertStringContainsString('groupedEncadrement()', $html);
            $this->assertStringContainsString('row.card_tasks', $html);
            $this->assertStringContainsString('showProjectOnTasks()', $html);
            $this->assertStringContainsString('cleanProjectLabel(', $html);
            $this->assertStringNotContainsString("OK: 'En travail'", $html);
            $this->assertStringNotContainsString("label: 'Actives'", $html);

            // 5 onglets underline (Ma Classe et En tutorat toujours libellés ; Besoin d'aide auto-masqué si 0) + Cadres/Liste par onglet
            $this->assertStringContainsString('<span>Ma Classe</span>', $html);
            $this->assertStringContainsString("Besoin d&#039;aide", $html);
            $this->assertStringContainsString('x-show="tabCountAide() > 0"', $html);
            $this->assertStringContainsString("shouldShowPhaseTabLabel('encadrement')", $html);
            $this->assertStringContainsString("shouldShowPhaseTabLabel('prototype')", $html);
            $this->assertStringContainsString("shouldShowPhaseTabLabel('realisation')", $html);
            $this->assertStringContainsString('dominantPhaseTab()', $html);
            $this->assertStringContainsString('Tutoriel', $html);
            $this->assertStringContainsString('Prototype', $html);
            $this->assertStringContainsString('Réalisation', $html);
            $this->assertStringContainsString('REVISION_NECESSAIRE', $html);
            $this->assertStringContainsString('<span x-show="!isRightPanelVisible()">Validation</span>', $html);
            $this->assertStringContainsString('<span x-show="!isRightPanelVisible()">Absences</span>', $html);
            $this->assertStringContainsString('currentTabView()', $html);
            $this->assertStringContainsString('setCurrentTabView(', $html);
            $this->assertStringContainsString('tabCountActivite()', $html);
            $this->assertStringContainsString('tabCountAide()', $html);
            $this->assertStringContainsString('tabCountEncadrement()', $html);
            $this->assertStringNotContainsString('tabTagEncadrement()', $html);
            $this->assertStringContainsString('tabCountValidation()', $html);
            $this->assertStringContainsString('totalUrgenciesCount()', $html);
            $this->assertStringContainsString('aui-avatar-hand-badge', $html);
            $this->assertStringContainsString('aui-avatar-activity-dot', $html);
            $this->assertStringContainsString('fa-hand-paper', $html);
            $this->assertStringContainsString('livePollIntervalMs: 3000', $html);
            $this->assertStringContainsString('pollLive()', $html);
            $this->assertStringContainsString('En direct', $html);
            $this->assertStringContainsString('activiteFilterCounts()', $html);
            $this->assertStringContainsString('groupedActivite()', $html);
            $this->assertStringContainsString('Tutoriel', $html);
            $this->assertStringContainsString('Paliers (Imiter', $html);
            $this->assertStringContainsString('Imiter · Tutoriel', $html);
            $this->assertStringContainsString('Adapter · Prototype', $html);
            $this->assertStringContainsString('Transposer · Réalisation', $html);
            $this->assertStringContainsString('Situation', $html);
            $this->assertStringContainsString('Cohorte', $html);
            $this->assertStringContainsString('isRightPanelVisible()', $html);
            $this->assertStringContainsString('x-show="!isRightPanelVisible()"', $html);
            $this->assertStringContainsString('console-boot-skeleton', $html);
            $this->assertStringContainsString('console-network-offline-banner', $html);
            $this->assertStringContainsString('aui-avatar-tile', $html);
            $this->assertStringContainsString('aui-avatar-hovercard', $html);
            $this->assertStringContainsString('aui-seat-task-list', $html);
            $this->assertStringNotContainsString("'Gérer ('", $html);
            $this->assertStringContainsString('studentAvatarHoverTask(', $html);
            $this->assertStringContainsString('parts[0].length <= 2', $html);
            $this->assertStringContainsString('avatarRingStroke(', $html);
            $this->assertStringContainsString('seatBorderLeftStyle(', $html);
            $this->assertStringContainsString('rightPanelTab', $html);
            $this->assertStringContainsString('activeStudentCompetences()', $html);
            $this->assertStringContainsString('toggleStudentPresence(', $html);
            $this->assertStringContainsString('manquants_avant_seuil', $html);
            $this->assertStringContainsString('openSeancesToCloseCount()', $html);
            $this->assertStringContainsString('aui-card flex flex-col overflow-visible lg:col-span-12', $html);
            $this->assertStringContainsString('sticky top-14 flex flex-wrap items-stretch overflow-visible', $html);
            $this->assertStringContainsString('aui-console-table-wrap', $html);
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

    public function test_student_tasks_deduplicates_same_task_and_exposes_all_distinct_tasks_on_card(): void
    {
        $service = app(\Modules\PkgConsolePilotage\Services\ConsolePilotageService::class);
        $method = new \ReflectionMethod($service, 'enrichClassroomAvatars');
        $method->setAccessible(true);

        $activiteRows = [[
            'id' => 1,
            'apprenant_id' => 77,
            'apprenant_nom' => 'Amina Test',
            'statut_code' => 'OK',
            'parcours_code' => 'N1',
            'groupe_nom' => 'DW101',
            'tache_ordre' => 8,
            'tache_titre' => 'Tuto UML',
            'decorated_in_progress_taches' => [[
                'realisation_tache_id' => 101,
                'tache_ordre' => 8,
                'tache_titre' => 'Tuto UML',
                'parcours_code' => 'N1',
                'etat_nom' => 'En cours',
                'is_multiple' => false,
                'actions' => ['realisation_tache_id' => 101, 'can_edit' => true],
            ]],
            'actions' => ['realisation_tache_id' => 101, 'can_edit' => true],
        ]];

        // Même tâche (#101) en tutorat actif (IN_PROGRESS) -> fusionnée (affichée 1 seule fois avec badge En tutorat)
        // + tâche (#104) déjà validée (APPROVED) dans le suivi -> ne doit PAS afficher le badge En tutorat dans le cadre
        $encadrementRows = [
            [
                'id' => 101,
                'realisation_tache_id' => 101,
                'apprenant_id' => 77,
                'apprenant_nom' => 'Amina Test',
                'tache_ordre' => 8,
                'tache_titre' => 'Tuto UML',
                'parcours_code' => 'N1',
                'etat_code' => 'IN_PROGRESS',
                'etat_nom' => 'En cours',
                'is_presenter' => false,
                'actions' => [
                    'realisation_tache_id' => 101,
                    'can_edit' => true,
                    'choisir_lc_url' => '/fake/presenter/101',
                    'pause_url' => '/fake/pause/101',
                ],
            ],
            [
                'id' => 104,
                'realisation_tache_id' => 104,
                'apprenant_id' => 77,
                'apprenant_nom' => 'Amina Test',
                'tache_ordre' => 5,
                'tache_titre' => 'Ancien Tuto Validé',
                'parcours_code' => 'N1',
                'etat_code' => 'APPROVED',
                'etat_nom' => 'Validée',
                'is_presenter' => false,
                'actions' => ['realisation_tache_id' => 104, 'can_edit' => true],
            ],
        ];

        // Tâche distincte (#102) en Validation
        $validationRows = [[
            'id' => 102,
            'realisation_tache_id' => 102,
            'apprenant_id' => 77,
            'apprenant_nom' => 'Amina Test',
            'tache_ordre' => 7,
            'tache_titre' => 'Maquette Figma',
            'parcours_code' => 'N1',
            'priorite' => 2,
            'pairs_eligibles_count' => 2,
            'is_over_48h' => false,
            'actions' => [
                'realisation_tache_id' => 102,
                'can_edit' => true,
                'valider_url' => '/fake/valider/102',
            ],
        ]];

        // Tâche distincte (#103) en Besoin d'aide (problème)
        $aideRows = [[
            'id' => 103,
            'realisation_tache_id' => 103,
            'apprenant_id' => 77,
            'apprenant_nom' => 'Amina Test',
            'tache_ordre' => 6,
            'tache_titre' => 'Installation Docker',
            'source' => 'Blocage technique',
            'actions' => [
                'realisation_tache_id' => 103,
                'can_edit' => true,
                'marquer_traite_url' => '/fake/traite/103',
            ],
        ]];

        [$outActivite, , , , $studentTasks] = $method->invoke(
            $service,
            $activiteRows,
            $encadrementRows,
            $validationRows,
            $aideRows
        );

        $student = $studentTasks['77'];
        // 3 tâches uniques (#103 Aide, #101 En cours+Encadrement fusionnée, #102 À valider) et non 4
        $this->assertSame(3, $student['counts']['all']);
        $this->assertSame(1, $student['counts']['aide']);
        $this->assertSame(1, $student['counts']['en_cours']);
        $this->assertSame(1, $student['counts']['encadrement']);
        $this->assertSame(1, $student['counts']['validation']);

        // Ordre de priorité : Aide (#103) -> En cours + Encadrement (#101) -> À valider (#102)
        $all = $student['tasks']['all'];
        $this->assertSame(103, $all[0]['realisation_tache_id']);
        $this->assertTrue($all[0]['is_aide']);

        $this->assertSame(101, $all[1]['realisation_tache_id']);
        $this->assertTrue($all[1]['is_en_cours']);
        $this->assertTrue($all[1]['is_encadrement']);
        $this->assertSame('/fake/presenter/101', $all[1]['actions']['choisir_lc_url']);
        $this->assertSame('/fake/pause/101', $all[1]['actions']['pause_url']);

        $this->assertSame(102, $all[2]['realisation_tache_id']);
        $this->assertTrue($all[2]['is_validation']);
        $this->assertSame('/fake/valider/102', $all[2]['actions']['valider_url']);

        // Cadre Ma Classe expose exactement les 3 tâches dédupliquées (+ display_tasks unifié)
        $this->assertCount(3, $outActivite[0]['card_tasks']);
        $this->assertCount(3, $outActivite[0]['display_tasks']);
        $this->assertSame(1, $outActivite[0]['validation_count']);
        $this->assertSame(1, $outActivite[0]['encadrement_count']);
    }

    public function test_apprenant_competences_endpoint_requires_formateur_and_returns_apc_structure(): void
    {
        $apprenantUser = User::whereHas('roles', fn ($q) => $q->where('name', Role::APPRENANT_ROLE))
            ->whereDoesntHave('roles', fn ($q) => $q->whereIn('name', [Role::FORMATEUR_ROLE, Role::ADMIN_FORMATEUR_ROLE, 'admin', 'root']))
            ->first();

        if ($apprenantUser) {
            $this->actingAs($apprenantUser)
                ->getJson(route('consolePilotage.apprenant.competences', ['id' => 1]))
                ->assertForbidden();
        }

        $formateurUser = User::whereHas('roles', fn ($q) => $q->where('name', Role::FORMATEUR_ROLE))->first();
        if (!$formateurUser) {
            $this->markTestSkipped('Aucun utilisateur formateur disponible dans la base de test.');
        }

        $apprenantId = (int) (\Modules\PkgApprenants\Models\Apprenant::query()->value('id') ?? 0);
        if ($apprenantId <= 0) {
            $this->markTestSkipped('Aucun apprenant disponible dans la base de test.');
        }

        $this->actingAs($formateurUser)
            ->getJson(route('consolePilotage.apprenant.competences', ['id' => $apprenantId]))
            ->assertOk()
            ->assertJsonPath('apprenant_id', $apprenantId)
            ->assertJsonStructure([
                'apprenant_id',
                'summary' => ['total', 'validees', 'en_cours', 'avg_progression', 'full_url'],
                'competences',
            ]);
    }

    public function test_decorate_live_coding_banners_calculates_manquants_avant_seuil(): void
    {
        $service = app(\Modules\PkgConsolePilotage\Services\ConsolePilotageService::class);
        $method = new \ReflectionMethod($service, 'decorateLiveCodingBanners');
        $method->setAccessible(true);

        $banners = $method->invoke($service, new User(), [[
            'tache_id' => 12,
            'tache_affectation_id' => 99,
            'tache_titre' => 'Tuto Eloquent',
            'actives_count' => 20,
            'realisees_count' => 7,
            'progression' => 35,
            'seuil' => 50,
            'seuil_atteint' => false,
            'is_running' => false,
        ]]);

        $this->assertSame(3, $banners[0]['manquants_avant_seuil'] ?? null);
    }

    public function test_partition_phase_tabs_separates_tutorat_prototype_and_realisation(): void
    {
        $service = app(\Modules\PkgConsolePilotage\Services\ConsolePilotageService::class);
        $method = new \ReflectionMethod($service, 'partitionPhaseTabs');
        $method->setAccessible(true);

        $activite = [[
            'apprenant_id' => 15,
            'apprenant_nom' => 'Student N2',
            'statut_code' => 'OK',
            'decorated_in_progress_taches' => [[
                'realisation_tache_id' => 501,
                'tache_id' => 41,
                'tache_ordre' => 9,
                'tache_titre' => 'Prototype API',
                'parcours_code' => 'N2',
                'etat_code' => 'IN_PROGRESS',
                'etat_nom' => 'En cours',
                'actions' => ['realisation_tache_id' => 501, 'can_edit' => true],
            ]],
        ]];

        $encadrement = [
            ['id' => 401, 'realisation_tache_id' => 401, 'parcours_code' => 'N1', 'etat_code' => 'IN_PROGRESS'],
            ['id' => 501, 'realisation_tache_id' => 501, 'parcours_code' => 'N2', 'etat_code' => 'IN_PROGRESS'],
            ['id' => 601, 'realisation_tache_id' => 601, 'parcours_code' => 'N3', 'etat_code' => 'IN_PROGRESS'],
        ];

        $banners = [
            ['tache_id' => 10, 'parcours_code' => 'N1'],
            ['tache_id' => 20, 'parcours_code' => 'N2'],
        ];

        [$tutBanners, $tutRows, $protoBanners, $protoRows, $realBanners, $realRows] = $method->invoke(
            $service,
            new User(),
            $activite,
            $encadrement,
            $banners
        );

        $this->assertCount(1, $tutBanners);
        $this->assertCount(1, $tutRows);
        $this->assertCount(1, $protoBanners);
        $this->assertCount(1, $protoRows);
        $this->assertCount(0, $realBanners);
        $this->assertCount(1, $realRows);
        $this->assertSame(501, $protoRows[0]['realisation_tache_id']);
        $this->assertSame(601, $realRows[0]['realisation_tache_id']);
    }
}
