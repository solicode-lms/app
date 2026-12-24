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
        $browser->waitFor("#{$this->modalIdPrefix}-form", 10)
            ->pause(300);
    }

    public function waitUntilClosed(Browser $browser): void
    {
        $modalId = "{$this->modalIdPrefix}-form-modal";
        $browser->waitUsing(10, 100, function () use ($browser, $modalId) {
            $res = $browser->script("
                var el = document.getElementById('{$modalId}');
                var modalClosed = !el || window.getComputedStyle(el).display === 'none';
                var anyOpenModal = Array.from(document.querySelectorAll('.iziModal')).some(function (m) {
                    return window.getComputedStyle(m).display !== 'none';
                });
                var overlay = document.querySelector('.iziModal-overlay');
                return modalClosed && (anyOpenModal || !overlay);
            ");
            return !empty($res[0]);
        });
    }

    public function fillInput(Browser $browser, string $field, string $value): void
    {
        $inputSelector = "#{$this->modalIdPrefix}_{$field}";
        $browser->waitFor($inputSelector)
            ->clear($inputSelector)
            ->type($inputSelector, $value);
    }

    public function fillDateTime(Browser $browser, string $field, string $value): void
    {
        $inputSelector = "#{$this->modalIdPrefix}_{$field}";
        $val = addslashes($value);
        $browser->waitFor($inputSelector)->script([
            "var el = document.querySelector('{$inputSelector}');
             if (el && el._flatpickr) { el._flatpickr.setDate('{$val}', true); }
             else if (el) { el.value = '{$val}'; el.dispatchEvent(new Event('input', { bubbles: true })); }",
        ]);
    }

    public function select2(Browser $browser, string $field, string|int $value): void
    {
        $selectSelector = "#{$this->modalIdPrefix}_{$field}";
        $val = addslashes((string) $value);
        $browser->waitFor($selectSelector)
            ->waitFor("{$selectSelector} option[value='{$val}']", 10)
            ->script([
                "\$('{$selectSelector}').val('{$val}').trigger('change').trigger('select2:select');",
            ]);
        $browser->pause(250);
    }

    public function fillRichText(Browser $browser, string $field, string $html): void
    {
        $textareaSelector = "#{$this->modalIdPrefix}_{$field}";
        $escaped = addslashes($html);
        $browser->waitFor("{$textareaSelector} + .note-editor", 10)
            ->script([
                "if (window.jQuery && \$('{$textareaSelector}').data('summernote')) { \$('{$textareaSelector}').summernote('code', '{$escaped}'); } else { var el = document.querySelector('{$textareaSelector}'); el.value = '{$escaped}'; el.dispatchEvent(new Event('input', { bubbles: true })); }",
            ]);
    }

    public function switchTab(Browser $browser, string $tabName): void
    {
        $modalId = "{$this->modalIdPrefix}-form-modal";
        $browser->waitFor("#{$modalId} ul.nav-tabs", 10)
            ->script([
                "document.querySelectorAll('#{$modalId} ul.nav-tabs a.nav-link').forEach(function (a) {
                    var expr = a.getAttribute('@click.prevent') || '';
                    if (expr.indexOf(\"'\" + '{$tabName}' + \"'\") !== -1) { a.click(); }
                });",
            ]);
        $browser->pause(300);
    }

    public function submit(Browser $browser): void
    {
        $btnSelector = "#{$this->modalIdPrefix}-form button[type='submit']";
        $browser->waitFor($btnSelector)
            ->script([
                "document.querySelectorAll('.phpdebugbar, .phpdebugbar-openhandler, .swal2-container').forEach(function (el) { el.remove(); });",
                "var b = document.querySelector(\"{$btnSelector}\"); if (b) b.scrollIntoView({ block: 'center' });",
            ]);
        $browser->click($btnSelector);
    }

    public function close(Browser $browser): void
    {
        $closeBtn = "#{$this->modalIdPrefix}-form-modal .iziModal-button-close";
        $browser->script([
            "document.querySelectorAll('.swal2-container').forEach(function (el) { el.remove(); });",
        ]);
        $browser->waitFor($closeBtn)->click($closeBtn);
        $this->waitUntilClosed($browser);
    }
}
