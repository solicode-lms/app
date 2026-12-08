@extends('PkgWidgets::widget._index')

@section('widget-index')
@parent
@if(!($isMany ?? false))
    @can('create-widget')
        <script>
        (function () {
            const syncUrl = @json(route('widgets.syncFromCode'), JSON_UNESCAPED_SLASHES);
            const buttonLabel = @json(__('Initialiser les nouveaux widgets'));
            const syncingLabel = @json(__('Initialisation...'));
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

            function injectWidgetSyncButton() {
                const container = document.querySelector('#widget-card-crud .crud-action');
                if (!container || container.querySelector('[data-widget-sync-btn]')) {
                    return;
                }

                const btn = document.createElement('button');
                btn.type = 'button';
                btn.setAttribute('data-widget-sync-btn', '1');
                btn.className = 'btn btn-sm btn-outline-success mr-2';
                btn.title = buttonLabel;

                const icon = document.createElement('i');
                icon.className = 'fas fa-sync-alt mr-1';
                const textEl = document.createElement('span');
                textEl.textContent = buttonLabel;
                btn.appendChild(icon);
                btn.appendChild(textEl);

                btn.addEventListener('click', async function () {
                    if (btn.disabled) return;
                    btn.disabled = true;
                    textEl.textContent = syncingLabel;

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
                        if (window.toastr && data.message) {
                            window.toastr.success(data.message);
                        }
                        window.location.reload();
                    } catch (err) {
                        if (window.toastr) {
                            window.toastr.error(err?.message || 'Erreur lors de la synchronisation');
                        } else {
                            alert(err?.message || 'Erreur lors de la synchronisation');
                        }
                    } finally {
                        btn.disabled = false;
                        textEl.textContent = buttonLabel;
                    }
                });

                container.insertBefore(btn, container.firstChild);
            }

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', injectWidgetSyncButton);
            } else {
                injectWidgetSyncButton();
            }
        })();
        </script>
    @endcan
@endif
@endsection
