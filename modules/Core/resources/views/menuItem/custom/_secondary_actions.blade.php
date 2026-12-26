@if(auth()->user()?->can('create-menuItem') || auth()->user()?->can('edit-menuItem'))
    <div class="aui-crud-subbar-label">
        <i class="fas fa-sliders-h text-[11px]"></i>
        <span>{{ __('Synchronisation des menus') }}</span>
    </div>

    <div class="aui-crud-subbar-group">
        <select id="select-action-role-id"
                class="aui-select aui-select-sm w-auto min-w-[165px]"
                aria-label="{{ __('PkgAutorisation::role.singular') }}">
            <option value="" data-explicit="1">{{ __('Tous les rôles') }}</option>
            @foreach(($roles ?? collect()) as $role)
                <option value="{{ $role->id }}"
                        data-explicit="{{ in_array($role->name, $explicitRoleNames ?? [], true) ? '1' : '0' }}">
                    {{ $role->name }}
                </option>
            @endforeach
        </select>

        @can('create-menuItem')
            <button type="button"
                    id="btn-update-role-menus"
                    class="aui-btn aui-btn-soft aui-btn-sm"
                    title="{{ __('Mettre à jour la liste des écrans autorisés sans effacer vos choix') }}">
                <i class="fas fa-sync-alt"></i>
                <span>{{ __('Mettre à jour les écrans') }}</span>
            </button>
        @endcan

        @can('edit-menuItem')
            <button type="button"
                    id="btn-reset-menu-for-role"
                    class="aui-btn aui-btn-secondary aui-btn-sm"
                    title="{{ __('Annuler vos personnalisations et rétablir le menu prévu par défaut') }}">
                <i class="fas fa-undo-alt" style="color: var(--aui-status-warning-text);"></i>
                <span>{{ __("Rétablir le menu d'origine") }}</span>
            </button>
        @endcan
    </div>

    <script>
        (function () {
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            const channel = @json($channel ?? 'menuItem');
            const syncUrl = @json(route('menuItems.syncFromCode'), JSON_UNESCAPED_SLASHES);
            const generateUrl = @json(route('menuItems.generateForRole'), JSON_UNESCAPED_SLASHES);
            const resetUrl = @json(route('menuItems.resetForRole'), JSON_UNESCAPED_SLASHES);

            function notify(type, message) {
                if (!message) return;
                if (window.GappUI?.Notifier && typeof window.GappUI.Notifier[type] === 'function') {
                    window.GappUI.Notifier[type](message);
                    return;
                }
                const store = window.Alpine?.store?.('activeUi');
                if (store && typeof store.notify === 'function') {
                    store.notify({ type: type === 'error' ? 'danger' : type, message });
                    return;
                }
                if (type === 'error') {
                    window.alert(message);
                }
            }

            async function postAction(url, body, btn) {
                if (btn) btn.disabled = true;
                try {
                    const res = await fetch(url, {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'Content-Type': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                            'X-CSRF-TOKEN': csrfToken,
                        },
                        body: JSON.stringify(body || {}),
                    });
                    const data = await res.json().catch(() => ({}));
                    if (!res.ok) {
                        throw new Error(data.message || 'Erreur lors de l’opération');
                    }
                    if (data.message) {
                        notify('success', data.message);
                    }
                    window.dispatchEvent(new CustomEvent('gapp:saved', {
                        detail: {
                            entity: 'menuItem',
                            channel,
                            mode: 'sync',
                        },
                    }));
                } catch (err) {
                    notify('error', err?.message || 'Erreur lors de l’opération');
                } finally {
                    if (btn) btn.disabled = false;
                }
            }

            function initMenuActions() {
                const roleSelect = document.getElementById('select-action-role-id');
                const updateBtn = document.getElementById('btn-update-role-menus');
                const resetBtn = document.getElementById('btn-reset-menu-for-role');
                if (!roleSelect || roleSelect.dataset.bound === '1') return;
                roleSelect.dataset.bound = '1';

                function updateActionButtons() {
                    const hasRole = Boolean(roleSelect.value);
                    const selectedOption = roleSelect.options[roleSelect.selectedIndex];
                    const isExplicit = selectedOption?.dataset?.explicit === '1';

                    if (updateBtn) updateBtn.disabled = false;
                    if (resetBtn) resetBtn.disabled = !hasRole || !isExplicit;
                }

                roleSelect.addEventListener('change', updateActionButtons);
                updateActionButtons();

                if (updateBtn) {
                    updateBtn.addEventListener('click', () => {
                        const roleId = roleSelect.value;
                        if (roleId) {
                            postAction(generateUrl, { role_id: Number(roleId) }, updateBtn).then(updateActionButtons);
                            return;
                        }
                        postAction(syncUrl, {}, updateBtn).then(updateActionButtons);
                    });
                }

                if (resetBtn) {
                    resetBtn.addEventListener('click', () => {
                        const roleId = roleSelect.value;
                        if (!roleId) {
                            notify('warning', @json(__('Veuillez sélectionner un rôle.')));
                            return;
                        }
                        const selectedOption = roleSelect.options[roleSelect.selectedIndex];
                        if (selectedOption?.dataset?.explicit !== '1') {
                            notify('warning', @json(__("Ce rôle ne dispose pas d'un menu prévu par défaut.")));
                            return;
                        }
                        if (!window.confirm(@json(__('Annuler vos modifications personnelles sur ce rôle et rétablir le menu prévu par défaut ?')))) {
                            return;
                        }
                        postAction(resetUrl, { role_id: Number(roleId) }, resetBtn).then(updateActionButtons);
                    });
                }
            }

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', initMenuActions);
            } else {
                initMenuActions();
            }
        })();
    </script>
@endif
