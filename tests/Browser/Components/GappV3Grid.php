<?php

namespace Tests\Browser\Components;

use Laravel\Dusk\Browser;
use Laravel\Dusk\Component as BaseComponent;

class GappV3Grid extends BaseComponent
{
    protected string $channelSlug;

    public function __construct(string $channelSlug)
    {
        $this->channelSlug = $channelSlug;
    }

    public function selector(): string
    {
        return "#{$this->channelSlug}-crud";
    }

    public function waitUntilReady(Browser $browser): void
    {
        $browser->waitFor($this->selector())
            ->waitFor("#{$this->channelSlug}-crud-card-body table");

        $browser->script([
            "if (window.jQuery && \$('#seancePlanningConfirmModal').length) {
                \$('#seancePlanningConfirmModal').modal('hide');
                \$('#seancePlanningConfirmModal').removeClass('show').css('display', 'none');
                \$('.modal-backdrop').remove();
                \$('body').removeClass('modal-open');
            }",
        ]);
        $browser->pause(250);
    }

    public function clickCreate(Browser $browser): void
    {
        $selector = "#{$this->channelSlug}-crud .crud-action a.btn-outline-info";
        $browser->waitFor($selector)->click($selector);
    }

    public function search(Browser $browser, string $query): void
    {
        $input = "#{$this->channelSlug}-search";
        $browser->waitFor($input)
            ->clear($input)
            ->type($input, $query)
            ->keys($input, '{enter}')
            ->pause(500);
    }

    public function openFirstEdit(Browser $browser): void
    {
        $selector = "#{$this->channelSlug}-crud-card-body table tbody tr:first-child a[href*='?modal=edit']";
        $browser->waitFor($selector)->click($selector);
    }

    public function openRowEdit(Browser $browser, int $id): void
    {
        $selector = "#{$this->channelSlug}-row-{$id} a[href*='?modal=edit']";
        $browser->waitFor($selector)->click($selector);
    }

    public function assertContainsText(Browser $browser, string $text): void
    {
        $browser->waitFor("#{$this->channelSlug}-crud-card-body")
            ->waitForTextIn("#{$this->channelSlug}-crud-card-body", $text, 10);
    }
}
