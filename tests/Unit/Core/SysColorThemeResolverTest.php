<?php

namespace Tests\Unit\Core;

use Modules\Core\Models\SysColor;
use Modules\Core\Services\SysColorThemeResolver;
use PHPUnit\Framework\TestCase;

class SysColorThemeResolverTest extends TestCase
{
    public function test_it_resolves_all_21_syscolor_slugs(): void
    {
        $this->assertCount(21, SysColorThemeResolver::VALID_SLUGS);

        foreach (SysColorThemeResolver::VALID_SLUGS as $slug) {
            $this->assertSame($slug, SysColorThemeResolver::resolveSlug($slug));
            $this->assertSame($slug, SysColorThemeResolver::resolveSlug('  ' . strtoupper($slug) . '  '));
        }
    }

    public function test_it_maps_legacy_bootstrap_hex_codes_to_canonical_slugs(): void
    {
        $this->assertSame('warning', SysColorThemeResolver::resolveSlug('#ffc107'));
        $this->assertSame('warning', SysColorThemeResolver::resolveSlug('#FFC107'));
        $this->assertSame('success', SysColorThemeResolver::resolveSlug('#28a745'));
        $this->assertSame('danger', SysColorThemeResolver::resolveSlug('#dc3545'));
        $this->assertSame('primary', SysColorThemeResolver::resolveSlug('#007bff'));
        $this->assertSame('info', SysColorThemeResolver::resolveSlug('#17a2b8'));
        $this->assertSame('light', SysColorThemeResolver::resolveSlug('#f8f9fa'));
        $this->assertSame('dark', SysColorThemeResolver::resolveSlug('#343a40'));
        $this->assertSame('orange', SysColorThemeResolver::resolveSlug('#fd7e14'));
        $this->assertSame('teal', SysColorThemeResolver::resolveSlug('#20c997'));
        $this->assertSame('indigo', SysColorThemeResolver::resolveSlug('#6610f2'));
        $this->assertSame('purple', SysColorThemeResolver::resolveSlug('#6f42c1'));
        $this->assertSame('pink', SysColorThemeResolver::resolveSlug('#e83e8c'));
        $this->assertSame('red', SysColorThemeResolver::resolveSlug('#ff0000'));
    }

    public function test_it_resolves_syscolor_model_prioritizing_reference_then_name_then_hex(): void
    {
        $yellow = new SysColor([
            'name' => 'yellow',
            'reference' => 'yellow',
            'hex' => '#ffc107',
        ]);
        $this->assertSame('yellow', SysColorThemeResolver::resolveSlug($yellow));

        $hexOnly = new SysColor([
            'name' => 'Custom',
            'reference' => 'custom-ref',
            'hex' => '#28a745',
        ]);
        $this->assertSame('success', SysColorThemeResolver::resolveSlug($hexOnly));
    }

    public function test_it_returns_fallback_for_unknown_or_empty_values(): void
    {
        $this->assertSame('secondary', SysColorThemeResolver::resolveSlug(null));
        $this->assertSame('secondary', SysColorThemeResolver::resolveSlug(''));
        $this->assertSame('secondary', SysColorThemeResolver::resolveSlug('#123456'));
        $this->assertSame('info', SysColorThemeResolver::resolveSlug('unknown-color', 'info'));
    }
}
