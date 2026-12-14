@php
    $currentResult = $result ?? null;
    $canRenderData = $currentResult ? $currentResult->canRenderData() : true;
    $itemsList = $payload['items'] ?? [];
    $itemsCount = count($itemsList);
    $canExpand = $canRenderData && $itemsCount > 0;
    $hasFilterInput = $canRenderData && $itemsCount > 6;
    $widgetId = $widget->id ?? null;
    $widgetRef = $widget->reference ?? 'widget';
    $expandStorageKey = 'gapp_widget_expanded_' . (auth()->id() ?? 'guest') . '_' . $widgetRef;
    $initialExpanded = (bool) ($widgetUtilisateur?->is_expanded ?? false);
    $expandSaveUrl = ($widgetId && \Illuminate\Support\Facades\Route::has('widgetUtilisateurs.savePreference'))
        ? route('widgetUtilisateurs.savePreference')
        : '';
@endphp
<div class="card mb-0"
     data-expand-key="{{ $expandStorageKey }}"
     data-expand-widget-id="{{ $widgetId ?? '' }}"
     data-expand-save-url="{{ $expandSaveUrl }}"
     x-data="{
         showHelp: false,
         expanded: {{ $initialExpanded ? 'true' : 'false' }},
         widgetQuery: '',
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
                <span class="badge badge-light mr-1">{{ $payload['count'] ?? $itemsCount }}</span>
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
            <button type="button" class="btn btn-tool" style="color: {{ $textColor }};" data-card-widget="collapse">
                <i class="fas fa-minus"></i>
            </button>
        </div>
    </div>
    @include('PkgWidgets::widget.types._etat_notice')
    @if($canRenderData)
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
        <div class="card-body p-0 gapp-widget-scroll-body {{ $initialExpanded ? 'is-expanded' : '' }}" :class="{ 'is-expanded': expanded }">
            <ul class="list-group list-group-flush">
                @forelse($itemsList as $row)
                    <li class="list-group-item"
                        x-show="!widgetQuery || $el.textContent.toLowerCase().includes(widgetQuery.trim().toLowerCase())">
                        @if(is_array($row) && array_key_exists('text', $row))
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    @if(!empty($row['badge']))
                                        <span class="badge {{ $row['badge_class'] ?? 'badge-info' }} mr-1">{{ $row['badge'] }}</span>
                                    @endif
                                    <span>{{ $row['text'] }}</span>
                                </div>
                                @if(!empty($row['action']))
                                    <div>@include('PkgWidgets::widget.types._cell', ['cell' => $row['action']])</div>
                                @endif
                            </div>
                        @else
                            @include('PkgWidgets::widget.types._cell', ['cell' => $row])
                        @endif
                    </li>
                @empty
                    <li class="list-group-item text-center text-muted">{{ __('Aucune donnée.') }}</li>
                @endforelse
            </ul>
        </div>
        @if(!empty($payload['is_truncated']) || !empty($payload['link']))
            <div class="card-footer py-2 d-flex justify-content-between align-items-center small">
                <span class="text-muted">
                    @if(!empty($payload['is_truncated']))
                        {{ __('Affichage limité aux :limit premiers sur :total.', ['limit' => $payload['display_limit'] ?? 50, 'total' => $payload['total_items_count'] ?? $itemsCount]) }}
                    @endif
                </span>
                @if(!empty($payload['link']))
                    <a href="{{ $payload['link'] }}" class="text-info font-weight-bold ml-auto">
                        {{ __('Voir tout') }} <i class="fas fa-arrow-circle-right ml-1"></i>
                    </a>
                @endif
            </div>
        @endif
    @endif
</div>
