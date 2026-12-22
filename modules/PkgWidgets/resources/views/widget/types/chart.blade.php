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
@endphp
<div class="card mb-0 {{ $initialCollapsed ? 'collapsed-card' : '' }}"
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
    <div class="card-header" style="background-color: {{ $bgColor }}; color: {{ $textColor }};">
        <h3 class="card-title mb-0">
            <i class="{{ str_contains($icon, 'fa-') && !str_contains($icon, 'fas ') && !str_contains($icon, 'far ') ? 'fas ' . $icon : $icon }} mr-1"></i>
            {{ $title }}
        </h3>
        <div class="card-tools d-flex align-items-center pr-4">
            @include('PkgWidgets::widget.types._data_literacy_header')
            @if($widgetId && $expandSaveUrl)
                <button type="button"
                        class="btn btn-tool"
                        style="color: {{ $textColor }};"
                        :title="colSpan === 2 ? '{{ __('Passer à 1 colonne') }}' : '{{ __('Passer à 2 colonnes') }}'"
                        @click.stop="toggleColSpan()">
                    <i class="fas fa-arrows-alt-h"></i>
                </button>
            @endif
            <button type="button" class="btn btn-tool" style="color: {{ $textColor }};" data-card-widget="collapse" @click="toggleCollapse()">
                <i class="fas" :class="isCollapsed ? 'fa-plus' : 'fa-minus'"></i>
            </button>
        </div>
    </div>
    @include('PkgWidgets::widget.types._etat_notice')
    @if($canRenderData)
        <div class="card-body">
            @forelse($payload['items'] ?? [] as $bar)
                @php $pct = max(0, min(100, (int) ($bar['value'] ?? 0))); @endphp
                <div class="mb-2">
                    <div class="d-flex justify-content-between small">
                        <span>{{ $bar['label'] ?? '—' }}</span>
                        <strong>{{ $bar['value'] ?? 0 }}</strong>
                    </div>
                    <div class="progress progress-xs">
                        <div class="progress-bar bg-info" style="width: {{ $pct }}%"></div>
                    </div>
                </div>
            @empty
                <p class="text-muted small mb-0">{{ __('Aucune donnée graphique disponible.') }}</p>
            @endforelse
        </div>
    @endif
</div>
