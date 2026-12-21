@php
    $resolvedSlug = $widgetSlug ?? ($widget?->slug ?? 'widget');
    $resolvedTextColor = $textColor ?? '#212529';
    $isLightText = in_array(strtolower(trim((string) $resolvedTextColor)), ['#ffffff', '#fff'], true);
    $slugBadgeBg = $isLightText ? 'rgba(255, 255, 255, 0.18)' : 'rgba(0, 0, 0, 0.08)';
    $slugBadgeBorder = $isLightText ? 'rgba(255, 255, 255, 0.35)' : 'rgba(0, 0, 0, 0.18)';
@endphp
<button type="button"
        class="badge border px-2 py-1 font-weight-normal text-monospace gapp-widget-slug-badge"
        style="background-color: {{ $slugBadgeBg }}; border-color: {{ $slugBadgeBorder }} !important; color: {{ $resolvedTextColor }}; cursor: pointer; font-size: 0.72rem; line-height: 1.1; vertical-align: middle;"
        data-widget-slug="{{ $resolvedSlug }}"
        x-data="{ copied: false }"
        :title="copied ? '{{ __('Slug copié !') }}' : '{{ __('Slug du widget (cliquer pour copier) : :slug', ['slug' => $resolvedSlug]) }}'"
        @click.stop.prevent="if (navigator.clipboard && navigator.clipboard.writeText) { navigator.clipboard.writeText(@js($resolvedSlug)).catch(() => {}); } copied = true; setTimeout(() => copied = false, 1500);">
    <i class="fas mr-1" :class="copied ? 'fa-check' : 'fa-hashtag'" style="opacity: 0.85;"></i><span x-show="!copied">{{ $resolvedSlug }}</span><span x-show="copied" x-cloak>{{ __('Copié') }}</span>
</button>
