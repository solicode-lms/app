@php
    $currentResult = $result ?? null;
    $canRenderData = $currentResult ? $currentResult->canRenderData() : true;
    $rowsList = $payload['rows'] ?? [];
    $rowsCount = count($rowsList);
    $canExpand = $canRenderData && $rowsCount > 0;
    $hasFilterInput = $canRenderData && $rowsCount > 6;
    $widgetId = $widget->id ?? null;
    $widgetRef = $widget->reference ?? 'widget';
    $expandStorageKey = 'gapp_widget_expanded_' . (auth()->id() ?? 'guest') . '_' . $widgetRef;
    $initialExpanded = (bool) ($widgetUtilisateur?->is_expanded ?? false);
    $initialColSpan = (int) ($widgetUtilisateur?->getParametre('col_span', 1) ?? 1);
    $initialCollapsed = (bool) ($widgetUtilisateur?->getParametre('is_collapsed', false) ?? false);
    $expandSaveUrl = ($widgetId && \Illuminate\Support\Facades\Route::has('widgetUtilisateurs.savePreference'))
        ? route('widgetUtilisateurs.savePreference')
        : '';
@endphp
<div class="card mb-0 {{ $initialCollapsed ? 'collapsed-card' : '' }}"
     data-expand-key="{{ $expandStorageKey }}"
     data-expand-widget-id="{{ $widgetId ?? '' }}"
     data-expand-save-url="{{ $expandSaveUrl }}"
     x-data="{
         showHelp: false,
         expanded: {{ $initialExpanded ? 'true' : 'false' }},
         colSpan: {{ $initialColSpan === 2 ? 2 : 1 }},
         isCollapsed: {{ $initialCollapsed ? 'true' : 'false' }},
         widgetQuery: '',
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
         },
         toggleExpand() {
             this.expanded = !this.expanded;
             const d = this.$root.dataset;
             try { localStorage.setItem(d.expandKey, this.expanded ? '1' : '0'); } catch (e) {}
             if (d.expandSaveUrl && d.expandWidgetId) {
                 fetch(d.expandSaveUrl, {
                     method: 'POST',
                     credentials: 'same-origin',
                     headers: {
                         'Accept': 'application/json',
                         'Content-Type': 'application/json',
                         'X-Requested-With': 'XMLHttpRequest',
                         'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.getAttribute('content') || ''
                     },
                     body: JSON.stringify({ widget_id: Number(d.expandWidgetId), is_expanded: this.expanded })
                 }).catch(function () {});
             }
         }
     }"
     x-init="if (!$root.dataset.expandSaveUrl) { try { expanded = localStorage.getItem($root.dataset.expandKey) === '1'; } catch (e) {} }">
    <div class="card-header" style="background-color: {{ $bgColor }}; color: {{ $textColor }};">
        <h3 class="card-title mb-0">
            <i class="{{ str_contains($icon, 'fa-') && !str_contains($icon, 'fas ') && !str_contains($icon, 'far ') ? 'fas ' . $icon : $icon }} mr-1"></i>
            {{ $title }}
        </h3>
        <div class="card-tools d-flex align-items-center pr-4">
            @if($canRenderData)
                <span class="badge badge-light mr-1">{{ $payload['count'] ?? $rowsCount }}</span>
            @endif
            @if($canExpand)
                <button type="button"
                        class="btn btn-tool"
                        style="color: {{ $textColor }};"
                        :title="expanded ? '{{ __('Réduire') }}' : '{{ __('Agrandir') }}'"
                        @click.stop="toggleExpand()">
                    <i class="fas" :class="expanded ? 'fa-compress-alt' : 'fa-expand-alt'"></i>
                </button>
            @endif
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
        @if(!empty($payload['body_top_view']))
            @includeIf($payload['body_top_view'])
        @endif
        @if($hasFilterInput)
            <div class="px-2 py-1 border-bottom bg-light">
                <div class="input-group input-group-xs">
                    <input type="text"
                           class="form-control form-control-sm"
                           data-widget-filter-input="1"
                           x-model="widgetQuery"
                           placeholder="{{ __('Filtrer dans ce widget...') }}">
                    <div class="input-group-append" x-show="widgetQuery.length > 0" x-cloak>
                        <button type="button" class="btn btn-sm btn-default" @click="widgetQuery = ''">
                            <i class="fas fa-times text-muted"></i>
                        </button>
                    </div>
                </div>
            </div>
        @endif
        <div class="card-body p-0 table-responsive gapp-widget-scroll-body {{ $initialExpanded ? 'is-expanded' : '' }}" :class="{ 'is-expanded': expanded }">
            <table class="table table-sm table-bordered mb-0">
                @if(!empty($payload['columns']))
                    <thead>
                        <tr>
                            @foreach($payload['columns'] as $column)
                                <th>{{ $column }}</th>
                            @endforeach
                        </tr>
                    </thead>
                @endif
                <tbody>
                    @forelse($rowsList as $rowIndex => $row)
                        @php $rowClass = $payload['row_classes'][$rowIndex] ?? ''; @endphp
                        <tr @if($rowClass) class="{{ $rowClass }}" @endif
                            x-show="!widgetQuery || $el.textContent.toLowerCase().includes(widgetQuery.trim().toLowerCase())">
                            @foreach($row as $cell)
                                <td>@include('PkgWidgets::widget.types._cell', ['cell' => $cell])</td>
                            @endforeach
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ max(1, count($payload['columns'] ?? [1])) }}" class="text-center text-muted py-3">
                                {{ __('Aucune donnée à afficher.') }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if(!empty($payload['is_truncated']) || !empty($payload['link']))
            <div class="card-footer py-2 d-flex justify-content-between align-items-center small">
                <span class="text-muted">
                    @if(!empty($payload['is_truncated']))
                        {{ __('Affichage limité aux :limit premiers sur :total.', ['limit' => $payload['display_limit'] ?? 50, 'total' => $payload['total_items_count'] ?? $rowsCount]) }}
                    @endif
                </span>
                @if(!empty($payload['link']))
                    <a href="{{ $payload['link'] }}"
                       class="text-info font-weight-bold ml-auto"
                       @if(!empty($payload['link_external']) || str_contains((string) $payload['link'], 'realisationTaches')) target="_blank" rel="noopener" @endif>
                        {{ __('Voir tout') }} <i class="fas fa-arrow-circle-right ml-1"></i>
                    </a>
                @endif
            </div>
        @endif
    @endif
</div>
