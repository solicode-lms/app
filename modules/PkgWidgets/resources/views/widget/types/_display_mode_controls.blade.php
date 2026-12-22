@php
    $normalizedTextColor = strtolower(trim((string) ($textColor ?? '#ffffff')));
    $isDarkText = !in_array($normalizedTextColor, ['#ffffff', '#fff', 'white', 'rgb(255, 255, 255)'], true);
    $groupBg = $isDarkText ? 'rgba(0, 0, 0, 0.08)' : 'rgba(255, 255, 255, 0.16)';
    $activeClasses = $isDarkText ? 'bg-dark text-white shadow-sm' : 'bg-white text-dark shadow-sm';
    $inactiveColor = $textColor ?? '#ffffff';
@endphp
<div class="btn-group btn-group-xs rounded ml-1"
     role="group"
     aria-label="{{ __('Zones affichées du widget') }}"
     data-widget-display-mode-controls="1"
     style="background-color: {{ $groupBg }}; padding: 1px;">
    <button type="button"
            class="btn btn-xs border-0 px-2 py-0"
            data-widget-zone-toggle="indicators"
            :class="showIndicators ? '{{ $activeClasses }}' : ''"
            :style="showIndicators ? '' : 'color: {{ $inactiveColor }}; opacity: 0.6;'"
            :aria-pressed="showIndicators ? 'true' : 'false'"
            :title="showIndicators ? '{{ __('Masquer les indicateurs') }}' : '{{ __('Afficher les indicateurs') }}'"
            @click.stop="toggleZone('indicators')">
        <i class="fas fa-chart-bar"></i>
    </button>
    <button type="button"
            class="btn btn-xs border-0 px-2 py-0"
            data-widget-zone-toggle="actions"
            :class="showActions ? '{{ $activeClasses }}' : ''"
            :style="showActions ? '' : 'color: {{ $inactiveColor }}; opacity: 0.6;'"
            :aria-pressed="showActions ? 'true' : 'false'"
            :title="showActions ? '{{ __('Masquer les actions') }}' : '{{ __('Afficher les actions') }}'"
            @click.stop="toggleZone('actions')">
        <i class="fas fa-th-list"></i>
    </button>
</div>
<button type="button"
        class="btn btn-tool"
        style="color: {{ $textColor ?? '#ffffff' }};"
        data-widget-collapse-toggle="1"
        :title="displayMode === 'title' ? '{{ __('Déplier le widget') }}' : '{{ __('Replier au titre seul') }}'"
        @click.stop="toggleCollapse()">
    <i class="fas" :class="displayMode === 'title' ? 'fa-plus' : 'fa-minus'"></i>
</button>
