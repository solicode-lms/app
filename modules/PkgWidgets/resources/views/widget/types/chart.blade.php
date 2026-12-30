@php
    $currentResult = $result ?? null;
    $canRenderData = $currentResult ? $currentResult->canRenderData() : true;
    $widgetId = $widget->id ?? null;
    $initialColSpan = (int) ($widgetUtilisateur?->getParametre('col_span', 1) ?? 1);
    $initialCollapsed = (bool) ($widgetUtilisateur?->getParametre('is_collapsed', false) ?? false);
    $isPreview = !empty($isPreviewMode);
    $expandSaveUrl = (!$isPreview && $widgetId && \Illuminate\Support\Facades\Route::has('widgetUtilisateurs.savePreference'))
        ? route('widgetUtilisateurs.savePreference')
        : '';

    $resolvedColorSlug = $colorSlug ?? \Modules\PkgWidgets\Widgets\AbstractWidget::resolveSysColorSlug($widget->sysColor?->reference ?? ($bgColor ?? null), 'info');
    $resolvedIcon = str_contains((string) $icon, 'fa-') && !str_contains((string) $icon, 'fas ') && !str_contains((string) $icon, 'far ')
        ? 'fas ' . $icon
        : $icon;
@endphp

<div class="aui-widget-card"
     data-syscolor="{{ $resolvedColorSlug }}"
     @if($isPreview) data-is-preview="1" @endif
     data-expand-widget-id="{{ $widgetId ?? '' }}"
     data-expand-save-url="{{ $expandSaveUrl }}"
     x-data="{
         showHelp: false,
         colSpan: {{ $initialColSpan === 2 ? 2 : 1 }},
         isCollapsed: {{ $initialCollapsed ? 'true' : 'false' }},
         saveWidgetParams(params) {
             const d = this.$root.dataset;
             if (!d.expandSaveUrl || !d.expandWidgetId) return;
             fetch(d.expandSaveUrl, {
                 method: 'POST',
                 credentials: 'same-origin',
                 headers: {
                     'Accept': 'application/json',
                     'Content-Type': 'application/json',
                     'X-Requested-With': 'XMLHttpRequest',
                     'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.getAttribute('content') || ''
                 },
                 body: JSON.stringify({ widget_id: Number(d.expandWidgetId), parametres: params })
             }).then(r => r.json().catch(() => ({}))).then((res) => {
                 if (Array.isArray(res?.ordered_widget_ids)) {
                     window.dispatchEvent(new CustomEvent('gapp-widget-reordered', { detail: { orderedWidgetIds: res.ordered_widget_ids } }));
                 }
             }).catch(function () {});
         },
         toggleColSpan() {
             this.colSpan = this.colSpan === 2 ? 1 : 2;
             const d = this.$root.dataset;
             window.dispatchEvent(new CustomEvent('gapp-widget-col-span', {
                 detail: { widgetId: Number(d.expandWidgetId), colSpan: this.colSpan }
             }));
             this.saveWidgetParams({ col_span: this.colSpan });
         },
         toggleCollapse() {
             this.isCollapsed = !this.isCollapsed;
             this.saveWidgetParams({ is_collapsed: this.isCollapsed });
         }
     }">

    <div class="aui-widget-header aui-widget-drag-handle pr-11">
        <div class="flex min-w-0 flex-1 items-center gap-2">
            <i class="fas fa-grip-vertical shrink-0 text-[11px] opacity-40" aria-hidden="true"></i>
            <span class="aui-widget-icon h-7 w-7 text-xs">
                <i class="{{ $resolvedIcon }}"></i>
            </span>
            <h3 class="whitespace-normal break-words text-sm font-semibold leading-snug" style="color: var(--aui-text);">{{ $title }}</h3>
        </div>
        <div class="flex shrink-0 items-center gap-1">
            @include('PkgWidgets::widget.types._data_literacy_header')
            @if($widgetId && $expandSaveUrl)
                <button type="button"
                        class="aui-btn aui-btn-ghost aui-btn-icon-sm"
                        :title="colSpan === 2 ? '{{ __('Passer à 1 colonne') }}' : '{{ __('Passer à 2 colonnes') }}'"
                        @click.stop="toggleColSpan()">
                    <i class="fas fa-columns text-[11px]"></i>
                </button>
            @endif
            <button type="button" class="aui-btn aui-btn-ghost aui-btn-icon-sm" @click="toggleCollapse()">
                <i class="fas text-[11px]" :class="isCollapsed ? 'fa-plus' : 'fa-minus'"></i>
            </button>
        </div>
    </div>

    @include('PkgWidgets::widget.types._etat_notice')
    @include('PkgWidgets::widget.types._literacy_box')

    @if($canRenderData)
        <div class="aui-card-body space-y-2.5" x-show="!isCollapsed" x-cloak>
            @forelse($payload['items'] ?? [] as $bar)
                @php $pct = max(0, min(100, (int) ($bar['value'] ?? 0))); @endphp
                <div class="space-y-1">
                    <div class="flex items-center justify-between text-xs">
                        <span style="color: var(--aui-text);">{{ $bar['label'] ?? '—' }}</span>
                        <strong class="aui-tabular" style="color: var(--aui-text);">{{ $bar['display'] ?? ($bar['value'] ?? 0) }}</strong>
                    </div>
                    <div class="aui-progress">
                        <div class="aui-progress-bar" style="width: {{ $pct }}%; background-color: var(--sc-accent, var(--aui-brand));"></div>
                    </div>
                </div>
            @empty
                <p class="text-xs" style="color: var(--aui-text-muted);">{{ __('Aucune donnée graphique disponible.') }}</p>
            @endforelse
        </div>

        @if(!empty($payload['link']))
            @php
                $isModalDetailLink = str_contains((string) $payload['link'], '/indicateurs/');
            @endphp
            <div class="aui-card-footer text-xs" x-show="!isCollapsed" x-cloak>
                <a href="{{ $payload['link'] }}"
                   @if($isModalDetailLink)
                       data-widget-detail-modal-trigger="1"
                       @click.prevent="window.dispatchEvent(new CustomEvent('gapp-open-widget-detail-modal', { detail: { url: @js($payload['link']), title: @js($title) } }))"
                   @endif
                   class="ml-auto inline-flex items-center gap-1 font-semibold underline-offset-2 hover:underline"
                   style="color: var(--aui-link);">
                    <span>{{ __('Voir les détails') }}</span>
                    <i class="fas fa-arrow-right text-[11px]"></i>
                </a>
            </div>
        @endif
    @endif
</div>
