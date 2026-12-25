@if(is_array($cell))
    @if(($cell['type'] ?? '') === 'badge')
        @if(!empty($cell['url']))
            <a href="{{ $cell['url'] }}"
               class="badge"
               style="background-color: {{ $cell['bg'] ?? '#6c757d' }}; color: {{ $cell['color'] ?? '#ffffff' }}; text-decoration: none;"
               @if(!empty($cell['external'])) target="_blank" rel="noopener" @endif
               @if(!empty($cell['title'])) title="{{ $cell['title'] }}" @endif>
                {{ $cell['value'] ?? '—' }}
            </a>
        @else
            <span class="badge" style="background-color: {{ $cell['bg'] ?? '#6c757d' }}; color: {{ $cell['color'] ?? '#ffffff' }};">
                {{ $cell['value'] ?? '—' }}
            </span>
        @endif
    @elseif(($cell['type'] ?? '') === 'progress')
        @php $pct = max(0, min(100, (int) ($cell['value'] ?? 0))); @endphp
        <div class="progress progress-xs mb-1">
            <div class="progress-bar bg-success" role="progressbar" style="width: {{ $pct }}%"></div>
        </div>
        <small class="text-muted">{{ $pct }}%</small>
    @elseif(($cell['type'] ?? '') === 'action')
        @php $isPreview = !empty($isPreviewMode); @endphp
        <button type="button"
                class="{{ $cell['class'] ?? 'btn btn-xs btn-outline-primary' }}"
                @if($isPreview) disabled title="{{ __('Lecture seule (Aperçu Apprenant)') }}" @endif
                data-widget-action-url="{{ $cell['url'] ?? '' }}"
                data-widget-action-method="{{ strtoupper($cell['method'] ?? 'POST') }}"
                data-widget-action-payload="{{ json_encode($cell['payload'] ?? [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}"
                @click.stop.prevent="
                    const b = $el;
                    if (b.disabled || b.dataset.busy === '1') return;
                    b.dataset.busy = '1';
                    const origHtml = b.innerHTML;
                    const row = b.closest('tr');
                    b.disabled = true;
                    b.innerHTML = '<i class=&quot;fas fa-spinner fa-spin mr-1&quot;></i>' + (b.dataset.loadingLabel || '{{ __('Traitement...') }}');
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
                        b.innerHTML = '<i class=&quot;fas fa-spinner fa-spin mr-1&quot;></i>{{ __('Actualisation...') }}';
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
                <i class="{{ $cell['icon'] }} mr-1"></i>
            @endif
            {{ $cell['label'] ?? __('Action') }}
        </button>
    @elseif(($cell['type'] ?? '') === 'action_dropdown')
        @php
            $isPreview = !empty($isPreviewMode);
            $primary = $cell['primary'] ?? [];
            $dropdownItems = $cell['items'] ?? [];
        @endphp
        <div class="btn-group btn-group-xs">
            <button type="button"
                    class="{{ $primary['class'] ?? 'btn btn-xs btn-success' }}"
                    @if($isPreview) disabled title="{{ __('Lecture seule (Aperçu Apprenant)') }}" @endif
                    data-widget-action-url="{{ $primary['url'] ?? '' }}"
                    data-widget-action-method="{{ strtoupper($primary['method'] ?? 'POST') }}"
                    data-widget-action-payload="{{ json_encode($primary['payload'] ?? [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}"
                    @click.stop.prevent="
                        const b = $el;
                        if (b.disabled || b.dataset.busy === '1') return;
                        b.dataset.busy = '1';
                        const origHtml = b.innerHTML;
                        const row = b.closest('tr');
                        b.disabled = true;
                        b.innerHTML = '<i class=&quot;fas fa-spinner fa-spin mr-1&quot;></i>{{ __('Traitement...') }}';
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
                            b.innerHTML = '<i class=&quot;fas fa-spinner fa-spin mr-1&quot;></i>{{ __('Actualisation...') }}';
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
                    <i class="{{ $primary['icon'] }} mr-1"></i>
                @endif
                {{ $primary['label'] ?? __('Valider') }}
            </button>
            @if(!empty($dropdownItems))
                <button type="button"
                        class="{{ $primary['class'] ?? 'btn btn-xs btn-success' }} dropdown-toggle dropdown-toggle-split"
                        @if($isPreview) disabled title="{{ __('Lecture seule (Aperçu Apprenant)') }}" @endif
                        data-toggle="dropdown"
                        aria-haspopup="true"
                        aria-expanded="false">
                    <span class="sr-only">{{ __('Options') }}</span>
                </button>
                @if(!$isPreview)
                    <div class="dropdown-menu dropdown-menu-right">
                    @foreach($dropdownItems as $dItem)
                        <a href="#"
                           class="dropdown-item small"
                           data-widget-action-url="{{ $dItem['url'] ?? '' }}"
                           data-widget-action-method="{{ strtoupper($dItem['method'] ?? 'POST') }}"
                           data-widget-action-payload="{{ json_encode($dItem['payload'] ?? [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}"
                           @click.stop.prevent="
                               const a = $el;
                               const row = a.closest('tr');
                               const btn = a.closest('.btn-group')?.querySelector('button');
                               const origBtnHtml = btn ? btn.innerHTML : null;
                               if (btn) { btn.disabled = true; btn.innerHTML = '<i class=&quot;fas fa-spinner fa-spin mr-1&quot;></i>{{ __('Traitement...') }}'; }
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
                                   if (btn) { btn.innerHTML = '<i class=&quot;fas fa-spinner fa-spin mr-1&quot;></i>{{ __('Actualisation...') }}'; }
                                   if (window.GappUI?.Notifier && d.message) window.GappUI.Notifier.success(d.message);
                                   window.dispatchEvent(new CustomEvent('gapp-widget-refresh'));
                                   setTimeout(function () { if (row && row.isConnected) { row.style.opacity = ''; row.style.pointerEvents = ''; row.removeAttribute('aria-busy'); if (btn && origBtnHtml !== null) { btn.disabled = false; btn.innerHTML = origBtnHtml; } } }, 6000);
                               })
                               .catch(function (e) {
                                   if (btn && origBtnHtml !== null) { btn.disabled = false; btn.innerHTML = origBtnHtml; }
                                   if (row) { row.style.opacity = ''; row.style.pointerEvents = ''; row.removeAttribute('aria-busy'); }
                                   if (window.GappUI?.Notifier) window.GappUI.Notifier.error(e.message || 'Erreur');
                               });
                           ">
                            @if(!empty($dItem['icon']))
                                <i class="{{ $dItem['icon'] }} mr-1"></i>
                            @endif
                            {{ $dItem['label'] ?? __('Action') }}
                        </a>
                    @endforeach
                    </div>
                @endif
            @endif
        </div>
    @elseif(($cell['type'] ?? '') === 'select_action')
        @php
            $isPreview = !empty($isPreviewMode);
            $selectField = $cell['field'] ?? 'value';
            $selectValue = $cell['value'] ?? '';
            $selectOptions = is_array($cell['options'] ?? null) ? $cell['options'] : [];
            $selectPayload = is_array($cell['payload'] ?? null) ? $cell['payload'] : [];
        @endphp
        <select class="{{ $cell['class'] ?? 'form-control form-control-sm' }}"
                style="{{ $cell['style'] ?? 'min-width: 170px; max-width: 240px; height: 28px; font-size: 0.78rem;' }}"
                @if($isPreview) disabled title="{{ __('Lecture seule (Aperçu Apprenant)') }}" @endif
                @if(!empty($cell['title'])) title="{{ $cell['title'] }}" @endif
                data-widget-select-url="{{ $cell['url'] ?? '' }}"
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
    @elseif(($cell['type'] ?? '') === 'actions')
        <div class="d-flex flex-wrap align-items-center" style="gap: 4px;">
            @foreach(($cell['items'] ?? []) as $subAction)
                @include('PkgWidgets::widget.types._cell', ['cell' => $subAction])
            @endforeach
        </div>
    @elseif(($cell['type'] ?? '') === 'link')
        <a href="{{ $cell['url'] ?? '#' }}"
           class="{{ $cell['class'] ?? 'text-primary font-weight-bold' }}"
           @if(!empty($cell['external'])) target="_blank" rel="noopener" @endif
           @if(!empty($cell['title'])) title="{{ $cell['title'] }}" @endif>
            @if(!empty($cell['icon']))
                <i class="{{ $cell['icon'] }} mr-1"></i>
            @endif
            {{ $cell['label'] ?? '—' }}
        </a>
    @elseif(($cell['type'] ?? '') === 'stack')
        <div class="d-flex flex-column" style="gap: 4px;">
            @if(!empty($cell['title']))
                <div class="{{ $cell['title_class'] ?? 'font-weight-bold text-dark' }}">
                    {{ $cell['title'] }}
                </div>
            @endif
            @if(!empty($cell['badges']) && is_array($cell['badges']))
                <div class="d-flex flex-wrap align-items-center" style="gap: 4px;">
                    @foreach($cell['badges'] as $subBadge)
                        @include('PkgWidgets::widget.types._cell', ['cell' => $subBadge])
                    @endforeach
                </div>
            @endif
            @if(!empty($cell['subtitle']))
                <div class="{{ $cell['subtitle_class'] ?? 'small text-muted' }}" style="white-space: normal;">
                    {{ $cell['subtitle'] }}
                </div>
            @endif
            @if(!empty($cell['sections']) && is_array($cell['sections']))
                @foreach($cell['sections'] as $sectionIndex => $section)
                    <div class="{{ $sectionIndex > 0 ? 'mt-1 pt-1 border-top' : '' }}">
                        @if(!empty($section['badge']))
                            <div class="mb-1">
                                @include('PkgWidgets::widget.types._cell', ['cell' => $section['badge']])
                            </div>
                        @endif
                        @if(!empty($section['text']))
                            <div class="{{ $section['text_class'] ?? 'small text-dark' }}" style="white-space: normal;">
                                {{ $section['text'] }}
                            </div>
                        @endif
                    </div>
                @endforeach
            @endif
            @if(!empty($cell['meta']))
                <div class="small text-muted" style="white-space: normal;">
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
