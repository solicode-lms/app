<?php

namespace Modules\Core\Services;

use Illuminate\Database\Eloquent\Model;

/**
 * Résout un SysColor (modèle, slug, nom ou hex hérité) en slug canonique
 * compatible avec `[data-syscolor="<slug>"]` de `syscolor-themes.css`.
 */
class SysColorThemeResolver
{
    /** @var list<string> */
    public const VALID_SLUGS = [
        'primary', 'secondary', 'success', 'info', 'warning', 'danger',
        'light', 'dark', 'indigo', 'purple', 'pink', 'red', 'orange',
        'yellow', 'green', 'teal', 'cyan', 'white', 'gray', 'gray-dark', 'blue',
    ];

    /** @var array<string, string> */
    public const HEX_TO_SLUG = [
        '#007bff' => 'primary',
        '#6c757d' => 'secondary',
        '#28a745' => 'success',
        '#17a2b8' => 'info',
        '#ffc107' => 'warning',
        '#dc3545' => 'danger',
        '#f8f9fa' => 'light',
        '#343a40' => 'dark',
        '#6610f2' => 'indigo',
        '#6f42c1' => 'purple',
        '#e83e8c' => 'pink',
        '#ff0000' => 'red',
        '#fd7e14' => 'orange',
        '#20c997' => 'teal',
        '#ffffff' => 'white',
        '#fff' => 'white',
        '#000000' => 'dark',
        '#000' => 'dark',
    ];

    public static function resolveSlug(mixed $source, string $fallback = 'secondary'): string
    {
        if ($source instanceof Model) {
            foreach (['reference', 'name', 'hex'] as $attr) {
                $candidate = $source->getAttribute($attr);
                $matched = self::matchString($candidate);
                if ($matched !== null) {
                    return $matched;
                }
            }

            if (method_exists($source, 'sysColor')) {
                $source->loadMissing('sysColor');
                if ($source->sysColor instanceof Model) {
                    return self::resolveSlug($source->sysColor, $fallback);
                }
            }

            return $fallback;
        }

        return self::matchString($source) ?? $fallback;
    }

    private static function matchString(mixed $value): ?string
    {
        if (!is_string($value) && !is_numeric($value)) {
            return null;
        }

        $raw = strtolower(trim((string) $value));
        if ($raw === '') {
            return null;
        }

        if (in_array($raw, self::VALID_SLUGS, true)) {
            return $raw;
        }

        if (isset(self::HEX_TO_SLUG[$raw])) {
            return self::HEX_TO_SLUG[$raw];
        }

        $normalized = trim((string) preg_replace('/[^a-z0-9-]+/', '-', $raw), '-');
        if ($normalized !== '' && in_array($normalized, self::VALID_SLUGS, true)) {
            return $normalized;
        }

        return null;
    }
}
