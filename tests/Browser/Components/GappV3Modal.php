<?php

namespace Tests\Browser\Components;

use Laravel\Dusk\Browser;
use Laravel\Dusk\Component as BaseComponent;

class GappV3Modal extends BaseComponent
{
    protected string $modalIdPrefix;

    public function __construct(string $modalIdPrefix)
    {
        $this->modalIdPrefix = $modalIdPrefix;
    }

    public function selector(): string
    {
        return "#{$this->modalIdPrefix}-form-modal";
    }

    public function waitUntilOpen(Browser $browser): void
    {
        $browser->waitFor("#{$this->modalIdPrefix}-form-modal")
            ->waitFor("#{$this->modalIdPrefix}-form");
    }

    public function fillInput(Browser $browser, string $field, string $value): void
    {
        $inputSelector = "#{$this->modalIdPrefix}_{$field}";
        $browser->waitFor($inputSelector)
            ->clear($inputSelector)
            ->type($inputSelector, $value);
    }

    public function select2(Browser $browser, string $field, string|int $value): void
    {
        $selectSelector = "#{$this->modalIdPrefix}_{$field}";
        $val = addslashes((string) $value);
        $browser->waitFor($selectSelector)
            ->script([
                "\$('{$selectSelector}').val('{$val}').trigger('change');",
            ]);
        $browser->pause(250);
    }

    public function fillRichText(Browser $browser, string $field, string $html): void
    {
        $textareaSelector = "#{$this->modalIdPrefix}_{$field}";
        $escaped = addslashes($html);
        $browser->waitFor($textareaSelector)
            ->script([
                "if (window.jQuery && \$('{$textareaSelector}').data('summernote')) { \$('{$textareaSelector}').summernote('code', '{$escaped}'); } else { document.querySelector('{$textareaSelector}').value = '{$escaped}'; }",
            ]);
    }

    public function switchTab(Browser $browser, string $tabClickExprFragment): void
    {
        $tabSelector = "#{$this->modalIdPrefix}-form-modal ul.nav-tabs a.nav-link[\\@click\\.prevent*=\"{$tabClickExprFragment}\"]";
        $browser->waitFor($tabSelector)->click($tabSelector)->pause(300);
    }

    public function submit(Browser $browser): void
    {
        $btnSelector = "#{$this->modalIdPrefix}-form button[type='submit']";
        $browser->waitFor($btnSelector)->click($btnSelector);
    }

    public function close(Browser $browser): void
    {
        $closeBtn = "#{$this->modalIdPrefix}-form-modal .iziModal-button-close";
        if ($browser->element($closeBtn)) {
            $browser->click($closeBtn);
        }
    }
}
