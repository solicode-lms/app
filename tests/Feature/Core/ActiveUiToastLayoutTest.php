<?php

namespace Tests\Feature\Core;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Modules\Core\App\Exceptions\BlException;
use Modules\Core\App\Helpers\JsonResponseHelper;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgCreationProjet\Models\Projet;
use Modules\PkgCreationProjet\Services\ProjetService;
use Tests\TestCase;

class ActiveUiToastLayoutTest extends TestCase
{
    use DatabaseTransactions;

    public function createApplication()
    {
        $app = parent::createApplication();

        if (!Schema::hasTable('roles')) {
            config(['database.connections.mysql.database' => env('TEST_MIGRATED_DB', 'solicode_2026')]);
            DB::purge('mysql');
        }

        return $app;
    }

    public function test_toasts_partial_renders_smart_hover_pin_expand_and_xss_safe_markup(): void
    {
        $html = view('layouts.tw._toasts')->render();

        $this->assertStringContainsString('max-w-2xl', $html);
        $this->assertStringContainsString('items-end', $html);
        $this->assertStringContainsString('aui-toast', $html);
        $this->assertStringContainsString('aui-toast--expanded', $html);
        $this->assertStringContainsString('pauseToast(toast.id)', $html);
        $this->assertStringContainsString('resumeToast(toast.id)', $html);
        $this->assertStringContainsString('togglePinToast(toast.id)', $html);
        $this->assertStringContainsString('openErrorHistory()', $html);
        $this->assertStringContainsString('copyText(', $html);
        $this->assertStringContainsString('whitespace-pre-line', $html);
        $this->assertStringContainsString('break-words', $html);
        $this->assertStringContainsString('select-text', $html);
        $this->assertStringContainsString('max-h-[65vh]', $html);
        $this->assertStringContainsString('overflow-y-auto', $html);
        $this->assertStringContainsString('Épingler / Agrandir', $html);
        $this->assertStringContainsString('Copier', $html);
        $this->assertStringNotContainsString('x-html', $html);
    }

    public function test_topbar_renders_error_history_button_before_help_and_preserves_top_shortcuts(): void
    {
        if (!Schema::hasTable('roles')) {
            $this->markTestSkipped('Table roles non migrée.');
        }

        $uid = Str::upper(Str::random(6));
        $user = User::create([
            'name' => 'Toast User ' . $uid,
            'email' => 'toast-' . strtolower($uid) . '@example.test',
            'password' => Hash::make('password'),
            'reference' => 'USR-TOAST-' . $uid,
            'must_change_password' => false,
        ]);

        $adminRole = Role::firstOrCreate(
            ['name' => Role::RESPONSABLE_FORMATION_ROLE, 'guard_name' => 'web'],
            ['reference' => Role::RESPONSABLE_FORMATION_ROLE]
        );
        $user->assignRole($adminRole);
        Auth::login($user);

        $html = view('layouts.tw._topbar', [
            'topbarTopMenuItems' => [
                [
                    'label' => 'Projets',
                    'icon' => 'fas fa-rocket',
                    'url' => '/admin/PkgCreationProjet/projets',
                    'is_active' => true,
                ],
            ],
        ])->render();

        $this->assertStringContainsString('data-aui-top-shortcuts', $html);
        $this->assertStringContainsString('data-aui-error-history-trigger', $html);
        $this->assertStringContainsString('$store.activeUi.errorHistory.length > 0', $html);
        $this->assertStringContainsString('$store.activeUi.unreadErrorCount', $html);
        $this->assertStringContainsString('$store.activeUi.openErrorHistory()', $html);
        $this->assertStringContainsString('Erreurs', $html);

        $errorBtnPos = strpos($html, 'data-aui-error-history-trigger');
        $helpBtnPos = strpos($html, 'data-guide-button="navbar"');
        $this->assertNotFalse($errorBtnPos);
        if ($helpBtnPos !== false) {
            $this->assertLessThan($helpBtnPos, $errorBtnPos);
        }
    }

    public function test_error_history_drawer_and_admin_layout_and_showcase_render_correctly(): void
    {
        $drawerHtml = view('layouts.tw._error_history_drawer')->render();

        $this->assertStringContainsString('data-aui-modal-name="activeui-error-history"', $drawerHtml);
        $this->assertStringContainsString('Journal des erreurs', $drawerHtml);
        $this->assertStringContainsString('removeErrorHistoryItem(entry.id)', $drawerHtml);
        $this->assertStringContainsString('clearErrorHistory()', $drawerHtml);
        $this->assertStringContainsString('copyText(', $drawerHtml);
        $this->assertStringContainsString('select-text', $drawerHtml);
        $this->assertStringContainsString('whitespace-pre-line', $drawerHtml);
        $this->assertStringNotContainsString('x-html', $drawerHtml);

        $adminTwSource = file_get_contents(resource_path('views/layouts/admin-tw.blade.php'));
        $this->assertNotFalse($adminTwSource);
        $this->assertStringContainsString("@include('layouts.tw._error_history_drawer')", $adminTwSource);

        $showcaseHtml = view('dev.design-system')->render();
        $this->assertStringContainsString('Tester toast erreur long + journal', $showcaseHtml);
    }

    public function test_js_and_css_sources_enforce_duration_history_and_token_rules(): void
    {
        $adminTwJs = file_get_contents(resource_path('js/admin-tw.js'));
        $notifierJs = file_get_contents(resource_path('js/gapp-ui/core/Notifier.js'));
        $componentsCss = file_get_contents(resource_path('css/design-system/components.css'));

        $this->assertNotFalse($adminTwJs);
        $this->assertNotFalse($notifierJs);
        $this->assertNotFalse($componentsCss);

        $this->assertStringContainsString("ERROR_HISTORY_STORAGE_KEY = 'activeui-error-history'", $adminTwJs);
        $this->assertStringContainsString('MAX_ERROR_HISTORY_ITEMS = 25', $adminTwJs);
        $this->assertStringContainsString('DEFAULT_TOAST_DURATION_MS = 4200', $adminTwJs);
        $this->assertStringContainsString('DEFAULT_DANGER_TOAST_DURATION_MS = 8000', $adminTwJs);
        $this->assertStringContainsString('RESUME_TOAST_MIN_MS = 2500', $adminTwJs);

        $this->assertStringContainsString("static error(message = \"Une erreur s'est produite.\", details = '')", $notifierJs);
        $this->assertStringContainsString('duration: 8000', $notifierJs);
        $this->assertStringContainsString('export function normalizeNotificationText(value)', $notifierJs);
        $this->assertStringContainsString('normalizeNotificationText(message)', $notifierJs);
        $this->assertStringContainsString('normalizeNotificationText', $adminTwJs);

        $this->assertStringContainsString('.aui-toast {', $componentsCss);
        $this->assertStringContainsString('.aui-toast--expanded {', $componentsCss);

        $toastCssSegment = substr($componentsCss, (int) strpos($componentsCss, '.aui-toast {'));
        $this->assertSame(0, preg_match('/#[0-9a-fA-F]{3,8}\b/', $toastCssSegment));
    }

    public function test_backend_exceptions_and_json_response_helper_use_newlines_without_invalid_br_tags(): void
    {
        $paths = [
            base_path('modules/PkgCreationProjet/Services/Traits/Projet/ProjetCrudTrait.php'),
            base_path('modules/PkgRealisationProjets/Services/Traits/AffectationProjet/AffectationProjetCrudTrait.php'),
            base_path('modules/PkgCreationProjet/Services/EquipeProjetService.php'),
            base_path('modules/Core/App/Helpers/JsonResponseHelper.php'),
            base_path('modules/PkgRealisationTache/Services/Traits/RealisationTache/RealisationTacheCrudTrait.php'),
        ];

        foreach ($paths as $path) {
            $source = file_get_contents($path);
            $this->assertNotFalse($source);
            $this->assertStringNotContainsString('</br>', $source, "Balise </br> détectée dans {$path}");
        }

        session()->flash('service_messages', [
            ['type' => 'info', 'title' => 'Info', 'message' => 'Détail 1'],
        ]);
        $json = JsonResponseHelper::success('Opération OK')->getData(true);
        $this->assertStringContainsString("Opération OK\nInfo: Détail 1", $json['message']);
        $this->assertStringNotContainsString('</br>', $json['message']);

        $projetMock = new class extends Projet {
            public function affectationProjets(): \Illuminate\Database\Eloquent\Relations\HasMany
            {
                return new class($this->newQuery(), $this, 'projet_id', 'id') extends \Illuminate\Database\Eloquent\Relations\HasMany {
                    public function count($columns = '*'): int
                    {
                        return 2;
                    }
                };
            }
        };

        try {
            app(ProjetService::class)->beforeDeleteRules($projetMock);
            $this->fail('Une BlException était attendue.');
        } catch (BlException $e) {
            $this->assertStringNotContainsString('</br>', $e->getMessage());
            $this->assertStringContainsString("\n", $e->getMessage());
        }
    }
}
