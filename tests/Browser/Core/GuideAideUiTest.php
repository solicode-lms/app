<?php

namespace Tests\Browser\Core;

use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Dusk\Browser;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Tests\Browser\Pages\Login;
use Tests\DuskTestCase;

class GuideAideUiTest extends DuskTestCase
{
    public function test_guide_modal_and_full_page_render_without_vertical_scrollbar_in_single_step_mode(): void
    {
        $suffix = Str::lower(Str::random(6));
        $password = 'GuideDusk!' . $suffix;

        $role = Role::firstOrCreate(
            ['name' => Role::FORMATEUR_ROLE, 'guard_name' => 'web'],
            ['reference' => Role::FORMATEUR_ROLE]
        );

        $user = User::create([
            'name' => 'Guide Dusk ' . $suffix,
            'email' => 'guide-dusk-' . $suffix . '@example.test',
            'password' => Hash::make($password),
            'reference' => 'USR-GD-DSK-' . strtoupper($suffix),
            'must_change_password' => false,
        ]);
        $user->assignRole($role);

        try {
            $this->browse(function (Browser $browser) use ($user, $password): void {
                $browser->resize(1440, 900);
                (new Login())->loginAs($browser, $user->email, $password);

                // 1. Page dédiée /admin/guides en mode Étape courante par défaut
                $browser->visit('/admin/guides?guide=formateur')
                    ->waitFor('#guide-page-workspace.is-single-mode', 15)
                    ->waitFor('#guide-page-content .solilms-guide-cards-grid', 15);

                $pageMetrics = $browser->script("
                    var ws = document.getElementById('guide-page-workspace');
                    var pane = ws ? ws.querySelector('.solilms-guide-content-pane') : null;
                    var visibleSteps = Array.from(document.querySelectorAll('#guide-page-content .solilms-guide-step:not(.d-none)'));
                    var firstGrid = visibleSteps[0] ? visibleSteps[0].querySelector('.solilms-guide-cards-grid') : null;
                    var cards = firstGrid ? firstGrid.querySelectorAll('.solilms-guide-card').length : 0;
                    var cols = firstGrid ? getComputedStyle(firstGrid).gridTemplateColumns.split(' ').length : 0;
                    return {
                        visibleStepCount: visibleSteps.length,
                        cards: cards,
                        cols: cols,
                        paneOverflowY: pane ? (pane.scrollHeight - pane.clientHeight) : -1,
                        docOverflowY: document.documentElement.scrollHeight - window.innerHeight
                    };
                ")[0];

                $this->assertSame(1, $pageMetrics['visibleStepCount']);
                $this->assertSame(2, $pageMetrics['cards']);
                $this->assertSame(2, $pageMetrics['cols']);
                $this->assertLessThanOrEqual(2, $pageMetrics['paneOverflowY'], 'Pas de scrollbar interne en mode Étape courante.');
                $this->assertLessThanOrEqual(2, $pageMetrics['docOverflowY'], 'La page /admin/guides doit tenir sans scrollbar vertical sur 1440x900.');
                $browser->screenshot('guide-page-single-step');

                // Navigation Étape suivante & bascule Workflow complet
                $browser->click('#guide-page-next')
                    ->waitUntil("document.getElementById('guide-page-step-counter')?.textContent?.includes('2 / 8')", 5);

                $browser->click('#guide-page-mode-toggle')
                    ->waitFor('#guide-page-workspace.is-full-mode', 5);

                // 2. Modale ? depuis le bouton navbar
                $browser->click('button[data-guide-button="navbar"]')
                    ->waitFor('#gapp-guide-modal.show', 15)
                    ->waitFor('#gapp-guide-layout.is-single-mode', 15)
                    ->waitFor('#gapp-guide-content .solilms-guide-cards-grid', 15)
                    ->pause(350);

                $modalMetrics = $browser->script("
                    var col = document.getElementById('gapp-guide-content-col');
                    var modalBody = document.getElementById('gapp-guide-modal-body');
                    var visibleSteps = Array.from(document.querySelectorAll('#gapp-guide-content .solilms-guide-step:not(.d-none)'));
                    var firstGrid = visibleSteps[0] ? visibleSteps[0].querySelector('.solilms-guide-cards-grid') : null;
                    var cards = firstGrid ? firstGrid.querySelectorAll('.solilms-guide-card').length : 0;
                    var cols = firstGrid ? getComputedStyle(firstGrid).gridTemplateColumns.split(' ').length : 0;
                    return {
                        visibleStepCount: visibleSteps.length,
                        cards: cards,
                        cols: cols,
                        colOverflowY: col ? (col.scrollHeight - col.clientHeight) : -1,
                        bodyOverflowY: modalBody ? (modalBody.scrollHeight - modalBody.clientHeight) : -1,
                        modeAttr: document.getElementById('gapp-guide-mode-toggle')?.dataset?.guideMode || null
                    };
                ")[0];

                $this->assertSame('single', $modalMetrics['modeAttr']);
                $this->assertSame(1, $modalMetrics['visibleStepCount']);
                $this->assertGreaterThanOrEqual(2, $modalMetrics['cards']);
                $this->assertSame(2, $modalMetrics['cols']);
                $this->assertLessThanOrEqual(2, $modalMetrics['colOverflowY'], 'Pas de scrollbar vertical dans la zone contenu de la modale.');
                $this->assertLessThanOrEqual(2, $modalMetrics['bodyOverflowY'], 'Pas de scrollbar vertical dans le corps de la modale.');
                $browser->screenshot('guide-modal-single-step');
            });
        } finally {
            $user->delete();
        }
    }
}
