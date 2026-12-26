@php
    $resolvedSlug = $widgetSlug ?? ($widget?->slug ?? 'widget');
@endphp
<button type="button"
        class="aui-badge aui-badge-neutral cursor-pointer font-mono text-[11px] gapp-widget-slug-badge"
        data-widget-slug="{{ $resolvedSlug }}"
        x-data="{ copied: false }"
        :title="copied ? '{{ __('Slug copié !') }}' : '{{ __('Slug du widget (cliquer pour copier) : :slug', ['slug' => $resolvedSlug]) }}'"
        @click.stop.prevent="if (navigator.clipboard && navigator.clipboard.writeText) { navigator.clipboard.writeText(@js($resolvedSlug)).catch(() => {}); } copied = true; setTimeout(() => copied = false, 1500);">
    <i class="fas" :class="copied ? 'fa-check' : 'fa-hashtag'"></i>
    <span x-show="!copied">{{ $resolvedSlug }}</span>
    <span x-show="copied" x-cloak>{{ __('Copié') }}</span>
</button>
