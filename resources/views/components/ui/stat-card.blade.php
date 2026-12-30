@props([
    'label',
    'value',
    'icon' => null,
    'tone' => 'brand', // brand | info | success | amber | warning | danger | neutral
    'hint' => null,
    'trend' => null,
    'href' => null,
])

@php
    $toneMap = [
        'brand'   => ['bg' => 'var(--aui-brand-soft)', 'border' => 'var(--aui-brand-soft-border)', 'text' => 'var(--aui-brand-soft-text)', 'accent' => 'var(--aui-brand)'],
        'info'    => ['bg' => 'var(--aui-status-info-soft)', 'border' => 'var(--aui-status-info-border)', 'text' => 'var(--aui-status-info-text)', 'accent' => 'var(--aui-status-info)'],
        'success' => ['bg' => 'var(--aui-status-success-soft)', 'border' => 'var(--aui-status-success-border)', 'text' => 'var(--aui-status-success-text)', 'accent' => 'var(--aui-status-success)'],
        'amber'   => ['bg' => 'var(--aui-status-amber-soft)', 'border' => 'var(--aui-status-amber-border)', 'text' => 'var(--aui-status-amber-text)', 'accent' => 'var(--aui-status-amber)'],
        'warning' => ['bg' => 'var(--aui-status-warning-soft)', 'border' => 'var(--aui-status-warning-border)', 'text' => 'var(--aui-status-warning-text)', 'accent' => 'var(--aui-status-warning)'],
        'danger'  => ['bg' => 'var(--aui-status-danger-soft)', 'border' => 'var(--aui-status-danger-border)', 'text' => 'var(--aui-status-danger-text)', 'accent' => 'var(--aui-status-danger)'],
        'neutral' => ['bg' => 'var(--aui-status-neutral-soft)', 'border' => 'var(--aui-status-neutral-border)', 'text' => 'var(--aui-status-neutral-text)', 'accent' => 'var(--aui-status-neutral)'],
    ];
    $colors = $toneMap[$tone] ?? $toneMap['brand'];
    $tag = $href ? 'a' : 'div';
@endphp

<{{ $tag }}
    @if ($href) href="{{ $href }}" @endif
    {{ $attributes->merge(['class' => 'aui-card block p-4 transition duration-150' . ($href ? ' hover:-translate-y-0.5' : '')]) }}
    style="border-top: 3px solid {{ $colors['accent'] }};">
    <div class="flex items-start justify-between gap-3">
        <div class="min-w-0 flex-1">
            <p class="whitespace-normal break-words text-xs font-medium uppercase tracking-wide leading-snug" style="color: var(--aui-text-muted);" title="{{ $label }}">
                {{ $label }}
            </p>
            <div class="mt-1.5 flex items-baseline gap-2">
                <span class="aui-tabular text-2xl font-bold tracking-tight" style="color: var(--aui-text);">
                    {{ $value }}
                </span>
                @if ($trend)
                    <span class="aui-badge text-[11px]"
                          style="background-color: {{ $colors['bg'] }}; border-color: {{ $colors['border'] }}; color: {{ $colors['text'] }};">
                        {{ $trend }}
                    </span>
                @endif
            </div>
            @if ($hint)
                <p class="mt-1 whitespace-normal break-words text-xs leading-snug" style="color: var(--aui-text-secondary);" title="{{ $hint }}">
                    {{ $hint }}
                </p>
            @endif
        </div>

        @if ($icon)
            <span class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-lg border text-sm"
                  style="background-color: {{ $colors['bg'] }}; border-color: {{ $colors['border'] }}; color: {{ $colors['text'] }};">
                <i class="{{ $icon }}"></i>
            </span>
        @endif
    </div>

    @if (trim($slot) !== '')
        <div class="mt-3 border-t pt-2.5 text-xs" style="border-color: var(--aui-border); color: var(--aui-text-secondary);">
            {{ $slot }}
        </div>
    @endif
</{{ $tag }}>
