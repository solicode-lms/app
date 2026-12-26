<div class="inline-flex items-center rounded-md border p-0.5"
     role="group"
     aria-label="{{ __('Zones affichées du widget') }}"
     data-widget-display-mode-controls="1"
     style="background-color: var(--aui-surface); border-color: var(--aui-border);">
    <button type="button"
            class="inline-flex h-6 items-center justify-center rounded px-1.5 text-[11px] transition"
            data-widget-zone-toggle="indicators"
            :style="showIndicators
                ? 'background-color: var(--aui-brand-soft); color: var(--aui-brand-soft-text);'
                : 'color: var(--aui-text-muted); opacity: 0.65;'"
            :aria-pressed="showIndicators ? 'true' : 'false'"
            :title="showIndicators ? '{{ __('Masquer les indicateurs') }}' : '{{ __('Afficher les indicateurs') }}'"
            @click.stop="toggleZone('indicators')">
        <i class="fas fa-chart-bar"></i>
    </button>
    <button type="button"
            class="inline-flex h-6 items-center justify-center rounded px-1.5 text-[11px] transition"
            data-widget-zone-toggle="actions"
            :style="showActions
                ? 'background-color: var(--aui-brand-soft); color: var(--aui-brand-soft-text);'
                : 'color: var(--aui-text-muted); opacity: 0.65;'"
            :aria-pressed="showActions ? 'true' : 'false'"
            :title="showActions ? '{{ __('Masquer les actions') }}' : '{{ __('Afficher les actions') }}'"
            @click.stop="toggleZone('actions')">
        <i class="fas fa-th-list"></i>
    </button>
</div>
<button type="button"
        class="aui-btn aui-btn-ghost aui-btn-icon-sm"
        data-widget-collapse-toggle="1"
        :title="displayMode === 'title' ? '{{ __('Déplier le widget') }}' : '{{ __('Replier au titre seul') }}'"
        @click.stop="toggleCollapse()">
    <i class="fas text-[11px]" :class="displayMode === 'title' ? 'fa-plus' : 'fa-minus'"></i>
</button>
