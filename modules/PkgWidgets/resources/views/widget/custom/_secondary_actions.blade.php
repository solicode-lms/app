@can('create-widget')
    <div class="aui-crud-subbar-label">
        <i class="fas fa-cubes text-[11px]"></i>
        <span>{{ __('Catalogue des widgets') }}</span>
    </div>

    <div class="aui-crud-subbar-group">
        <button type="button"
                id="btn-sync-widgets-from-code"
                data-widget-sync-btn="1"
                class="aui-btn aui-btn-soft aui-btn-sm"
                title="{{ __('Initialiser les nouveaux widgets') }}">
            <i class="fas fa-sync-alt"></i>
            <span>{{ __('Initialiser les nouveaux widgets') }}</span>
        </button>
    </div>

    <script>
        (function () {
            const syncUrl = @json(route('widgets.syncFromCode'), JSON_UNESCAPED_SLASHES);
            const buttonLabel = @json(__('Initialiser les nouveaux widgets'));
            const syncingLabel = @json(__('Initialisation...'));
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

            function notify(type, message) {
                if (!message) return;
                if (window.GappUI?.Notifier && typeof window.GappUI.Notifier[type] === 'function') {
                    window.GappUI.Notifier[type](message);
                    return;
                }
                const store = window.Alpine?.store?.('activeUi');
                if (store && typeof store.notify === 'function') {
                    store.notify({ type: type === 'error' ? 'danger' : type, message });
                } else if (type === 'error') {
                    window.alert(message);
                }
            }

            function bindWidgetSync() {
                const btn = document.getElementById('btn-sync-widgets-from-code');
                if (!btn || btn.dataset.bound === '1') return;
                btn.dataset.bound = '1';

                const textEl = btn.querySelector('span');
                btn.addEventListener('click', async function () {
                    if (btn.disabled) return;
                    btn.disabled = true;
                    if (textEl) textEl.textContent = syncingLabel;

                    try {
                        const res = await fetch(syncUrl, {
                            method: 'POST',
                            headers: {
                                'Accept': 'application/json',
                                'Content-Type': 'application/json',
                                'X-Requested-With': 'XMLHttpRequest',
                                'X-CSRF-TOKEN': csrfToken,
                            },
                            body: '{}',
                        });
                        const data = await res.json().catch(() => ({}));
                        if (!res.ok) {
                            throw new Error(data.message || 'Erreur lors de la synchronisation');
                        }
                        if (data.message) {
                            notify('success', data.message);
                        }
                        window.location.reload();
                    } catch (err) {
                        notify('error', err?.message || 'Erreur lors de la synchronisation');
                    } finally {
                        btn.disabled = false;
                        if (textEl) textEl.textContent = buttonLabel;
                    }
                });
            }

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', bindWidgetSync);
            } else {
                bindWidgetSync();
            }
        })();
    </script>
@endcan
