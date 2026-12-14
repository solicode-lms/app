@if(is_array($cell))
    @if(($cell['type'] ?? '') === 'badge')
        @if(!empty($cell['url']))
            <a href="{{ $cell['url'] }}"
               class="badge"
               style="background-color: {{ $cell['bg'] ?? '#6c757d' }}; color: {{ $cell['color'] ?? '#ffffff' }}; text-decoration: none;"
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
        <button type="button"
                class="{{ $cell['class'] ?? 'btn btn-xs btn-outline-primary' }}"
                data-widget-action-url="{{ $cell['url'] ?? '' }}"
                @click.stop.prevent="
                    const b = $el;
                    if (b.disabled) return;
                    b.disabled = true;
                    fetch(@json($cell['url'] ?? '', JSON_UNESCAPED_SLASHES), {
                        method: @json(strtoupper($cell['method'] ?? 'POST')),
                        headers: {
                            'Accept': 'application/json',
                            'Content-Type': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                            'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.getAttribute('content') || ''
                        },
                        body: JSON.stringify(@json($cell['payload'] ?? []))
                    })
                    .then(async r => { const d = await r.json().catch(() => ({})); if (!r.ok) throw new Error(d.message || 'Erreur'); return d; })
                    .then(d => {
                        if (window.GappUI?.Notifier && d.message) window.GappUI.Notifier.success(d.message);
                        window.dispatchEvent(new CustomEvent('gapp-widget-refresh'));
                    })
                    .catch(e => {
                        if (window.GappUI?.Notifier) window.GappUI.Notifier.error(e.message || 'Erreur');
                    })
                    .finally(() => { b.disabled = false; });
                ">
            @if(!empty($cell['icon']))
                <i class="{{ $cell['icon'] }} mr-1"></i>
            @endif
            {{ $cell['label'] ?? __('Action') }}
        </button>
    @elseif(($cell['type'] ?? '') === 'actions')
        <div class="btn-group btn-group-sm">
            @foreach(($cell['items'] ?? []) as $subAction)
                @include('PkgWidgets::widget.types._cell', ['cell' => $subAction])
            @endforeach
        </div>
    @elseif(($cell['type'] ?? '') === 'link')
        <a href="{{ $cell['url'] ?? '#' }}" class="{{ $cell['class'] ?? 'text-primary font-weight-bold' }}">
            {{ $cell['label'] ?? '—' }}
        </a>
    @else
        {{ $cell['value'] ?? '—' }}
    @endif
@else
    {{ $cell }}
@endif
