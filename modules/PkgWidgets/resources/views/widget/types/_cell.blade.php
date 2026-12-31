@if(is_array($cell))
    @if(($cell['type'] ?? '') === 'badge')
        @php
            $badgeSlug = \Modules\PkgWidgets\Widgets\AbstractWidget::resolveSysColorSlug($cell['bg'] ?? null, 'secondary');
        @endphp
        @if(!empty($cell['url']))
            <a href="{{ $cell['url'] }}"
               class="aui-syscolor-badge transition hover:brightness-95"
               data-syscolor="{{ $badgeSlug }}"
               @if(!empty($cell['external'])) target="_blank" rel="noopener" @endif
               @if(!empty($cell['title'])) title="{{ $cell['title'] }}" @endif>
                {{ $cell['value'] ?? '—' }}
            </a>
        @else
            <span class="aui-syscolor-badge" data-syscolor="{{ $badgeSlug }}">
                {{ $cell['value'] ?? '—' }}
            </span>
        @endif
    @elseif(($cell['type'] ?? '') === 'progress')
        @php $pct = max(0, min(100, (int) ($cell['value'] ?? 0))); @endphp
        <div class="flex items-center gap-2">
            <div class="aui-progress flex-1">
                <div class="aui-progress-bar" role="progressbar" style="width: {{ $pct }}%; background-color: var(--aui-status-success);"></div>
            </div>
            <span class="aui-tabular text-[11px] font-medium" style="color: var(--aui-text-muted);">{{ $pct }}%</span>
        </div>
    @elseif(($cell['type'] ?? '') === 'action')
        @php
            $isPreview = !empty($isPreviewMode);
            $actionUrl = trim((string) ($cell['url'] ?? ''));
            $hoverReason = trim((string) ($cell['hover_reason'] ?? ''));
        @endphp
        @if(!$isPreview && $actionUrl !== '' && $actionUrl !== '#')
        @if($hoverReason !== '')
        <span class="relative inline-flex"
              x-data="{
                  showTip: false,
                  tipStyle: '',
                  positionTip() {
                      const btn = this.$refs.actionBtn;
                      if (!btn) return;
                      const rect = btn.getBoundingClientRect();
                      const bottom = Math.max(8, window.innerHeight - rect.top + 8);
                      const right = Math.max(8, window.innerWidth - rect.right);
                      this.tipStyle = 'bottom: ' + bottom + 'px; right: ' + right + 'px; z-index: var(--aui-z-toast, 9999);';
                  },
                  openTip() { this.positionTip(); this.showTip = true; },
                  closeTip() { this.showTip = false; }
              }"
              @mouseenter="openTip()"
              @mouseleave="closeTip()"
              @focusin="openTip()"
              @focusout="closeTip()">
        @endif
        <button type="button"
                @if($hoverReason !== '') x-ref="actionBtn" data-hover-reason="{{ $hoverReason }}" @endif
                class="{{ $cell['class'] ?? 'aui-btn aui-btn-xs aui-btn-soft' }}"
                @if(!empty($cell['title'])) title="{{ $cell['title'] }}" @endif
                data-widget-action-url="{{ $actionUrl }}"
                data-widget-action-method="{{ strtoupper($cell['method'] ?? 'POST') }}"
                data-widget-action-payload="{{ json_encode($cell['payload'] ?? [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}"
                @click.stop.prevent="
                    const b = $el;
                    if (b.disabled || b.dataset.busy === '1') return;
                    b.dataset.busy = '1';
                    const origHtml = b.innerHTML;
                    const row = b.closest('tr');
                    b.disabled = true;
                    b.innerHTML = '<i class=&quot;fas fa-spinner fa-spin&quot;></i> ' + (b.dataset.loadingLabel || '{{ __('Traitement...') }}');
                    if (row) { row.style.opacity = '0.55'; row.style.pointerEvents = 'none'; row.setAttribute('aria-busy', 'true'); }
                    fetch(b.dataset.widgetActionUrl || '', {
                        method: b.dataset.widgetActionMethod || 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'Content-Type': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                            'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.getAttribute('content') || ''
                        },
                        body: b.dataset.widgetActionPayload || '[]'
                    })
                    .then(async function (r) { const d = await r.json().catch(function () { return {}; }); if (!r.ok) { const rawErr = d.errors ? Object.values(d.errors).flat()[0] : null; const msg = (d.message && d.message !== 'Certaines données sont invalides.' && d.message !== 'The given data was invalid.') ? d.message : (rawErr || d.message || 'Erreur'); throw new Error(String(msg).replace(/<[^>]*>/g, ' ').replace(/\s+/g, ' ').trim()); } return d; })
                    .then(function (d) {
                        b.innerHTML = '<i class=&quot;fas fa-spinner fa-spin&quot;></i> {{ __('Actualisation...') }}';
                        if (window.GappUI?.Notifier && d.message) window.GappUI.Notifier.success(d.message);
                        window.dispatchEvent(new CustomEvent('gapp-widget-refresh'));
                        setTimeout(function () { if (b.isConnected) { b.disabled = false; b.dataset.busy = '0'; b.innerHTML = origHtml; if (row) { row.style.opacity = ''; row.style.pointerEvents = ''; row.removeAttribute('aria-busy'); } } }, 6000);
                    })
                    .catch(function (e) {
                        b.disabled = false;
                        b.dataset.busy = '0';
                        b.innerHTML = origHtml;
                        if (row) { row.style.opacity = ''; row.style.pointerEvents = ''; row.removeAttribute('aria-busy'); }
                        if (window.GappUI?.Notifier) window.GappUI.Notifier.error(e.message || 'Erreur');
                    });
                ">
            @if(!empty($cell['icon']))
                <i class="{{ $cell['icon'] }}"></i>
            @endif
            <span>{{ $cell['label'] ?? __('Action') }}</span>
        </button>
        @if($hoverReason !== '')
            <div x-show="showTip"
                 x-cloak
                 role="tooltip"
                 data-widget-action-tooltip="1"
                 class="pointer-events-none fixed w-64 rounded-lg border px-2.5 py-2 text-left text-[11px] leading-snug shadow-lg"
                 :style="tipStyle + ' background-color: var(--aui-surface); border-color: var(--aui-status-danger-border, var(--aui-border-strong)); color: var(--aui-text);'">
                <div class="flex items-start gap-1.5">
                    <i class="fas fa-info-circle mt-0.5 shrink-0 text-[11px]" style="color: var(--aui-status-danger-text, #dc3545);"></i>
                    <span class="whitespace-normal">{{ $hoverReason }}</span>
                </div>
            </div>
        </span>
        @endif
        @endif
    @elseif(($cell['type'] ?? '') === 'action_dropdown')
        @php
            $isPreview = !empty($isPreviewMode);
            $primary = $cell['primary'] ?? [];
            $primaryUrl = trim((string) ($primary['url'] ?? ''));
            $dropdownItems = array_values(array_filter(
                is_array($cell['items'] ?? null) ? $cell['items'] : [],
                static fn ($d): bool => is_array($d) && trim((string) ($d['url'] ?? '')) !== '' && trim((string) ($d['url'] ?? '')) !== '#'
            ));
        @endphp
        @if(!$isPreview && $primaryUrl !== '' && $primaryUrl !== '#')
        <div class="relative inline-flex items-center" x-data="{ openDrop: false }" @click.outside="openDrop = false">
            <button type="button"
                    class="{{ $primary['class'] ?? 'aui-btn aui-btn-xs aui-btn-success-soft' }} {{ !empty($dropdownItems) ? 'rounded-r-none' : '' }}"
                    data-widget-action-url="{{ $primaryUrl }}"
                    data-widget-action-method="{{ strtoupper($primary['method'] ?? 'POST') }}"
                    data-widget-action-payload="{{ json_encode($primary['payload'] ?? [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}"
                    @click.stop.prevent="
                        const b = $el;
                        if (b.disabled || b.dataset.busy === '1') return;
                        b.dataset.busy = '1';
                        const origHtml = b.innerHTML;
                        const row = b.closest('tr');
                        b.disabled = true;
                        b.innerHTML = '<i class=&quot;fas fa-spinner fa-spin&quot;></i> {{ __('Traitement...') }}';
                        if (row) { row.style.opacity = '0.55'; row.style.pointerEvents = 'none'; row.setAttribute('aria-busy', 'true'); }
                        fetch(b.dataset.widgetActionUrl || '', {
                            method: b.dataset.widgetActionMethod || 'POST',
                            headers: {
                                'Accept': 'application/json',
                                'Content-Type': 'application/json',
                                'X-Requested-With': 'XMLHttpRequest',
                                'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.getAttribute('content') || ''
                            },
                            body: b.dataset.widgetActionPayload || '{}'
                        })
                        .then(async function (r) { const d = await r.json().catch(function () { return {}; }); if (!r.ok) { const rawErr = d.errors ? Object.values(d.errors).flat()[0] : null; const msg = (d.message && d.message !== 'Certaines données sont invalides.' && d.message !== 'The given data was invalid.') ? d.message : (rawErr || d.message || 'Erreur'); throw new Error(String(msg).replace(/<[^>]*>/g, ' ').replace(/\s+/g, ' ').trim()); } return d; })
                        .then(function (d) {
                            b.innerHTML = '<i class=&quot;fas fa-spinner fa-spin&quot;></i> {{ __('Actualisation...') }}';
                            if (window.GappUI?.Notifier && d.message) window.GappUI.Notifier.success(d.message);
                            window.dispatchEvent(new CustomEvent('gapp-widget-refresh'));
                            setTimeout(function () { if (b.isConnected) { b.disabled = false; b.dataset.busy = '0'; b.innerHTML = origHtml; if (row) { row.style.opacity = ''; row.style.pointerEvents = ''; row.removeAttribute('aria-busy'); } } }, 6000);
                        })
                        .catch(function (e) {
                            b.disabled = false;
                            b.dataset.busy = '0';
                            b.innerHTML = origHtml;
                            if (row) { row.style.opacity = ''; row.style.pointerEvents = ''; row.removeAttribute('aria-busy'); }
                            if (window.GappUI?.Notifier) window.GappUI.Notifier.error(e.message || 'Erreur');
                        });
                    ">
                @if(!empty($primary['icon']))
                    <i class="{{ $primary['icon'] }}"></i>
                @endif
                <span>{{ $primary['label'] ?? __('Valider') }}</span>
            </button>
            @if(!empty($dropdownItems))
                <button type="button"
                        class="{{ $primary['class'] ?? 'aui-btn aui-btn-xs aui-btn-success-soft' }} -ml-px rounded-l-none px-1.5"
                        @if($isPreview) disabled title="{{ __('Lecture seule (Aperçu Apprenant)') }}" @endif
                        @click.stop="openDrop = !openDrop"
                        :aria-expanded="openDrop"
                        aria-label="{{ __('Options') }}">
                    <i class="fas fa-chevron-down text-[9px]"></i>
                </button>
                @if(!$isPreview)
                    <div x-show="openDrop"
                         x-cloak
                         class="absolute right-0 top-full mt-1 w-48 rounded-lg border py-1 text-xs"
                         style="z-index: calc(var(--aui-z-dropdown) + 15); background-color: var(--aui-surface); border-color: var(--aui-border); box-shadow: var(--aui-shadow-md);">
                    @foreach($dropdownItems as $dItem)
                        <button type="button"
                                class="flex w-full items-center gap-2 px-3 py-1.5 text-left hover:bg-[var(--aui-surface-subtle)]"
                                style="color: var(--aui-text);"
                                data-widget-action-url="{{ $dItem['url'] ?? '' }}"
                                data-widget-action-method="{{ strtoupper($dItem['method'] ?? 'POST') }}"
                                data-widget-action-payload="{{ json_encode($dItem['payload'] ?? [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}"
                                @click.stop.prevent="
                                    openDrop = false;
                                    const a = $el;
                                    const row = a.closest('tr');
                                    if (row) { row.style.opacity = '0.55'; row.style.pointerEvents = 'none'; row.setAttribute('aria-busy', 'true'); }
                                    fetch(a.dataset.widgetActionUrl || '', {
                                        method: a.dataset.widgetActionMethod || 'POST',
                                        headers: {
                                            'Accept': 'application/json',
                                            'Content-Type': 'application/json',
                                            'X-Requested-With': 'XMLHttpRequest',
                                            'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.getAttribute('content') || ''
                                        },
                                        body: a.dataset.widgetActionPayload || '{}'
                                    })
                                    .then(async function (r) { const d = await r.json().catch(function () { return {}; }); if (!r.ok) { const rawErr = d.errors ? Object.values(d.errors).flat()[0] : null; const msg = (d.message && d.message !== 'Certaines données sont invalides.' && d.message !== 'The given data was invalid.') ? d.message : (rawErr || d.message || 'Erreur'); throw new Error(String(msg).replace(/<[^>]*>/g, ' ').replace(/\s+/g, ' ').trim()); } return d; })
                                    .then(function (d) {
                                        if (window.GappUI?.Notifier && d.message) window.GappUI.Notifier.success(d.message);
                                        window.dispatchEvent(new CustomEvent('gapp-widget-refresh'));
                                    })
                                    .catch(function (e) {
                                        if (row) { row.style.opacity = ''; row.style.pointerEvents = ''; row.removeAttribute('aria-busy'); }
                                        if (window.GappUI?.Notifier) window.GappUI.Notifier.error(e.message || 'Erreur');
                                    });
                                ">
                            @if(!empty($dItem['icon']))
                                <i class="{{ $dItem['icon'] }} w-3.5 text-center"></i>
                            @endif
                            <span class="truncate">{{ $dItem['label'] ?? __('Action') }}</span>
                        </button>
                    @endforeach
                    </div>
                @endif
            @endif
        </div>
        @endif
    @elseif(($cell['type'] ?? '') === 'select_action')
        @php
            $isPreview = !empty($isPreviewMode);
            $selectUrl = trim((string) ($cell['url'] ?? ''));
            $selectField = $cell['field'] ?? 'value';
            $selectValue = $cell['value'] ?? '';
            $selectOptions = is_array($cell['options'] ?? null) ? $cell['options'] : [];
            $selectPayload = is_array($cell['payload'] ?? null) ? $cell['payload'] : [];
            $selectedText = (string) ($cell['empty_label'] ?? '—');
            foreach ($selectOptions as $opt) {
                if ((string) ($opt['id'] ?? '') === (string) $selectValue) {
                    $selectedText = (string) ($opt['label'] ?? $selectedText);
                    break;
                }
            }
        @endphp
        @if($isPreview || $selectUrl === '' || $selectUrl === '#')
            <span class="aui-badge aui-badge-neutral">{{ $selectedText }}</span>
        @else
        <select class="aui-select aui-select-sm max-w-[230px]"
                @if(!empty($cell['title'])) title="{{ $cell['title'] }}" @endif
                data-widget-select-url="{{ $selectUrl }}"
                data-widget-select-field="{{ $selectField }}"
                data-widget-select-payload="{{ json_encode($selectPayload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}"
                @change.stop="
                    const s = $el;
                    if (s.disabled) return;
                    const base = JSON.parse(s.dataset.widgetSelectPayload || '{}');
                    base[s.dataset.widgetSelectField || 'value'] = s.value === '' ? null : s.value;
                    s.disabled = true;
                    fetch(s.dataset.widgetSelectUrl || '', {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'Content-Type': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                            'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.getAttribute('content') || ''
                        },
                        body: JSON.stringify(base)
                    })
                    .then(async function (r) { const d = await r.json().catch(function () { return {}; }); if (!r.ok) { const rawErr = d.errors ? Object.values(d.errors).flat()[0] : null; const msg = (d.message && d.message !== 'Certaines données sont invalides.' && d.message !== 'The given data was invalid.') ? d.message : (rawErr || d.message || 'Erreur'); throw new Error(String(msg).replace(/<[^>]*>/g, ' ').replace(/\s+/g, ' ').trim()); } return d; })
                    .then(function (d) {
                        if (window.GappUI?.Notifier && d.message) window.GappUI.Notifier.success(d.message);
                        window.dispatchEvent(new CustomEvent('gapp-widget-refresh'));
                    })
                    .catch(function (e) {
                        if (window.GappUI?.Notifier) window.GappUI.Notifier.error(e.message || 'Erreur');
                    })
                    .finally(function () { s.disabled = false; });
                ">
            @if(array_key_exists('empty_label', $cell))
                <option value="" @selected((string) $selectValue === '')>{{ $cell['empty_label'] }}</option>
            @endif
            @foreach($selectOptions as $opt)
                <option value="{{ $opt['id'] ?? '' }}" @selected((string) $selectValue === (string) ($opt['id'] ?? ''))>
                    {{ $opt['label'] ?? '' }}
                </option>
            @endforeach
        </select>
        @endif
    @elseif(($cell['type'] ?? '') === 'event')
        @php
            $eventName = (string) ($cell['event'] ?? '');
            $eventDetail = is_array($cell['detail'] ?? null) ? $cell['detail'] : [];
        @endphp
        <button type="button"
                class="{{ $cell['class'] ?? 'aui-btn aui-btn-xs aui-btn-ghost' }}"
                @if(!empty($cell['title'])) title="{{ $cell['title'] }}" @endif
                @click.stop.prevent="window.dispatchEvent(new CustomEvent(@js($eventName), { detail: @js($eventDetail) }))">
            @if(!empty($cell['icon']))
                <i class="{{ $cell['icon'] }}"></i>
            @endif
            @if(isset($cell['label']) && $cell['label'] !== '')
                <span>{{ $cell['label'] }}</span>
            @endif
        </button>
    @elseif(($cell['type'] ?? '') === 'actions')
        @php
            $actionList = array_values(array_filter(
                is_array($cell['items'] ?? null) ? $cell['items'] : [],
                static fn ($sub): bool => $sub !== null
            ));
        @endphp
        @if(!empty($actionList))
            <div class="flex flex-wrap items-center gap-1">
                @foreach($actionList as $subAction)
                    @include('PkgWidgets::widget.types._cell', ['cell' => $subAction])
                @endforeach
            </div>
        @else
            <span class="text-xs" style="color: var(--aui-text-muted);">—</span>
        @endif
    @elseif(($cell['type'] ?? '') === 'link')
        @php
            $linkUrl = trim((string) ($cell['url'] ?? ''));
            $linkClass = $cell['class'] ?? '';
            $isAuiButton = str_contains($linkClass, 'aui-btn');
        @endphp
        @if($linkUrl !== '' && $linkUrl !== '#')
        <a href="{{ $linkUrl }}"
           class="{{ $isAuiButton ? $linkClass : 'inline-flex items-center gap-1 font-medium underline-offset-2 hover:underline' }}"
           @unless($isAuiButton) style="color: var(--aui-link);" @endunless
           @if(!empty($cell['external'])) target="_blank" rel="noopener" @endif
           @if(!empty($cell['title'])) title="{{ $cell['title'] }}" @endif>
            @if(!empty($cell['icon']))
                <i class="{{ $cell['icon'] }}"></i>
            @endif
            @if(isset($cell['label']) && $cell['label'] !== '')
                <span>{{ $cell['label'] }}</span>
            @endif
        </a>
        @endif
    @elseif(($cell['type'] ?? '') === 'stack')
        <div class="flex flex-col gap-1">
            @if(!empty($cell['title']))
                <div class="font-semibold" style="color: var(--aui-text);">
                    {{ $cell['title'] }}
                </div>
            @endif
            @if(!empty($cell['badges']) && is_array($cell['badges']))
                <div class="flex flex-wrap items-center gap-1">
                    @foreach($cell['badges'] as $subBadge)
                        @include('PkgWidgets::widget.types._cell', ['cell' => $subBadge])
                    @endforeach
                </div>
            @endif
            @if(!empty($cell['subtitle']))
                <div class="{{ $cell['subtitle_class'] ?? 'text-xs' }} whitespace-normal" style="color: var(--aui-text-muted);">
                    {{ $cell['subtitle'] }}
                </div>
            @endif
            @if(!empty($cell['sections']) && is_array($cell['sections']))
                @foreach($cell['sections'] as $sectionIndex => $section)
                    <div class="{{ $sectionIndex > 0 ? 'mt-1 border-t pt-1' : '' }}" style="border-color: var(--aui-border);">
                        @if(!empty($section['badge']))
                            <div class="mb-1">
                                @include('PkgWidgets::widget.types._cell', ['cell' => $section['badge']])
                            </div>
                        @endif
                        @if(!empty($section['text']))
                            <div class="whitespace-normal text-xs" style="color: var(--aui-text);">
                                {{ $section['text'] }}
                            </div>
                        @endif
                    </div>
                @endforeach
            @endif
            @if(!empty($cell['meta_items']) && is_array($cell['meta_items']))
                <div class="mt-0.5 flex flex-col gap-1">
                    @foreach($cell['meta_items'] as $metaItem)
                        @if(($metaItem['kind'] ?? '') === 'task')
                            <div class="flex flex-wrap items-center gap-1.5 text-xs">
                                @if(!empty($metaItem['prefix']))
                                    <span class="aui-badge aui-badge-neutral aui-tabular px-1.5 py-0 text-[10px]">{{ $metaItem['prefix'] }}</span>
                                @endif
                                <span class="inline-flex items-center gap-1 font-medium whitespace-normal" style="color: var(--aui-text-secondary);">
                                    @if(!empty($metaItem['icon']))
                                        <i class="{{ $metaItem['icon'] }} text-[10px] opacity-75"></i>
                                    @endif
                                    <span>{{ $metaItem['label'] ?? '' }}</span>
                                </span>
                            </div>
                        @else
                            <div class="flex flex-wrap items-center gap-1.5 text-[11px]">
                                <span class="inline-flex items-center gap-1 rounded border px-1.5 py-0.5 whitespace-normal"
                                      style="background-color: var(--aui-surface-subtle); border-color: var(--aui-border); color: var(--aui-text-muted);">
                                    @if(!empty($metaItem['icon']))
                                        <i class="{{ $metaItem['icon'] }} text-[10px] opacity-80"></i>
                                    @endif
                                    <span>{{ $metaItem['label'] ?? '' }}</span>
                                </span>
                                @if(!empty($metaItem['badge']))
                                    <span class="aui-badge aui-badge-neutral px-1.5 py-0 text-[10px]">
                                        <i class="fas fa-users mr-1 text-[9px]"></i>{{ $metaItem['badge'] }}
                                    </span>
                                @endif
                            </div>
                        @endif
                    @endforeach
                </div>
            @endif
            @if(!empty($cell['meta']))
                <div class="whitespace-normal text-[11px]" style="color: var(--aui-text-muted);">
                    {{ $cell['meta'] }}
                </div>
            @endif
        </div>
    @else
        {{ $cell['value'] ?? '—' }}
    @endif
@else
    {{ $cell }}
@endif
