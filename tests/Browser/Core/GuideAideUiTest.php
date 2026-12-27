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
    public function test_guide_modal_contextual_step_fullpage_and_no_vertical_scrollbar(): void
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
                $browser->visit('/admin/guides?guide=formateur&anchor=affectation-projet-groupe')
                    ->waitFor('#guide-page-workspace.is-single-mode', 15)
                    ->waitFor('#guide-page-content .solilms-guide-step.is-active-step .solilms-guide-cards-grid', 15)
                    ->waitFor('#guide-page-content .solilms-guide-step.is-active-step .solilms-guide-step-media img', 15)
                    ->waitUntil("document.querySelector('#guide-page-content .solilms-guide-step.is-active-step .solilms-guide-step-media img')?.complete === true", 10);

                $pageMetrics = $browser->script("
                    var ws = document.getElementById('guide-page-workspace');
                    var pane = ws ? ws.querySelector('.solilms-guide-content-pane') : null;
                    var visibleSteps = Array.from(document.querySelectorAll('#guide-page-content .solilms-guide-step:not(.hidden)'));
                    var activeImg = visibleSteps[0] ? visibleSteps[0].querySelector('.solilms-guide-step-media img') : null;
                    var firstGrid = visibleSteps[0] ? visibleSteps[0].querySelector('.solilms-guide-cards-grid') : null;
                    var cards = firstGrid ? firstGrid.querySelectorAll('.solilms-guide-card').length : 0;
                    var cols = firstGrid ? getComputedStyle(firstGrid).gridTemplateColumns.split(' ').length : 0;
                    return {
                        visibleStepCount: visibleSteps.length,
                        activeStepSlug: visibleSteps[0] ? visibleSteps[0].dataset.stepSlug : null,
                        imageLoaded: Boolean(activeImg && activeImg.complete && activeImg.naturalWidth > 0),
                        counter: document.getElementById('guide-page-step-counter')?.textContent?.trim() || '',
                        cards: cards,
                        cols: cols,
                        paneOverflowY: pane ? (pane.scrollHeight - pane.clientHeight) : -1,
                        docOverflowY: document.documentElement.scrollHeight - window.innerHeight
                    };
                ")[0];

                $this->assertSame(1, $pageMetrics['visibleStepCount']);
                $this->assertSame('affectation-projet-groupe', $pageMetrics['activeStepSlug']);
                $this->assertTrue($pageMetrics['imageLoaded'], 'L\'image de l\'étape doit être chargée.');
                $this->assertStringContainsString('2 / 8', $pageMetrics['counter']);
                $this->assertSame(2, $pageMetrics['cards']);
                $this->assertSame(2, $pageMetrics['cols']);
                $this->assertLessThanOrEqual(2, $pageMetrics['paneOverflowY'], 'Pas de scrollbar interne en mode Étape courante.');
                $this->assertLessThanOrEqual(2, $pageMetrics['docOverflowY'], 'La page /admin/guides doit tenir sans scrollbar vertical sur 1440x900.');
                $browser->screenshot('guide-page-single-step');

                // Navigation Étape suivante & bascule Workflow complet
                $browser->click('#guide-page-next')
                    ->waitUntil("document.getElementById('guide-page-step-counter')?.textContent?.includes('3 / 8')", 5);

                $browser->click('#guide-page-mode-toggle')
                    ->waitFor('#guide-page-workspace.is-full-mode', 5);

                // 2. Modale ActiveUI contextuelle depuis le bouton ? de la topbar sur la page Projets (sans bouton custom dans le CRUD)
                $browser->visit('/admin/PkgCreationProjet/projets')
                    ->waitFor('button[data-guide-button="navbar"]', 15)
                    ->click('button[data-guide-button="navbar"]')
                    ->waitFor('#aui-guide-layout.is-single-mode', 15)
                    ->waitFor('#aui-guide-content .solilms-guide-step.is-active-step .solilms-guide-cards-grid', 15)
                    ->waitFor('#aui-guide-content .solilms-guide-step.is-active-step .solilms-guide-step-media img', 15)
                    ->waitUntil("document.querySelector('#aui-guide-content .solilms-guide-step.is-active-step .solilms-guide-step-media img')?.complete === true", 10)
                    ->pause(350);

                $modalMetrics = $browser->script("
                    var col = document.getElementById('aui-guide-content-col');
                    var visibleSteps = Array.from(document.querySelectorAll('#aui-guide-content .solilms-guide-step:not(.hidden)'));
                    var activeImg = visibleSteps[0] ? visibleSteps[0].querySelector('.solilms-guide-step-media img') : null;
                    var firstGrid = visibleSteps[0] ? visibleSteps[0].querySelector('.solilms-guide-cards-grid') : null;
                    var cards = firstGrid ? firstGrid.querySelectorAll('.solilms-guide-card').length : 0;
                    var cols = firstGrid ? getComputedStyle(firstGrid).gridTemplateColumns.split(' ').length : 0;
                    var fullHref = document.getElementById('aui-guide-fullpage-link')?.getAttribute('href') || '';
                    return {
                        visibleStepCount: visibleSteps.length,
                        activeStepSlug: visibleSteps[0] ? visibleSteps[0].dataset.stepSlug : null,
                        imageLoaded: Boolean(activeImg && activeImg.complete && activeImg.naturalWidth > 0),
                        counter: document.getElementById('aui-guide-step-counter')?.textContent?.trim() || '',
                        cards: cards,
                        cols: cols,
                        colOverflowY: col ? (col.scrollHeight - col.clientHeight) : -1,
                        modeAttr: document.getElementById('aui-guide-mode-toggle')?.dataset?.guideMode || null,
                        fullHref: fullHref
                    };
                ")[0];

                $this->assertSame('single', $modalMetrics['modeAttr']);
                $this->assertSame(1, $modalMetrics['visibleStepCount']);
                $this->assertSame('affectation-projet-groupe', $modalMetrics['activeStepSlug']);
                $this->assertTrue($modalMetrics['imageLoaded'], 'L\'image de l\'étape dans la modale doit être chargée.');
                $this->assertStringContainsString('2 / 8', $modalMetrics['counter']);
                $this->assertGreaterThanOrEqual(2, $modalMetrics['cards']);
                $this->assertSame(2, $modalMetrics['cols']);
                $this->assertLessThanOrEqual(2, $modalMetrics['colOverflowY'], 'Pas de scrollbar vertical dans la zone contenu de la modale.');
                $this->assertStringContainsString('/admin/guides', $modalMetrics['fullHref']);
                $this->assertStringNotContainsString('/admin/guides/show', $modalMetrics['fullHref']);
                $browser->screenshot('guide-modal-single-step');

                // 3. Clic sur Pleine page ouvre bien la page HTML /admin/guides (pas du JSON)
                $browser->click('#aui-guide-fullpage-link')
                    ->waitFor('#guide-page-workspace.is-single-mode', 15)
                    ->assertPathIs('/admin/guides');
            });
        } finally {
            $user->delete();
        }
    }
}
