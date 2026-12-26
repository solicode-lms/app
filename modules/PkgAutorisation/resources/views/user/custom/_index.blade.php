@extends('PkgAutorisation::user._index')

@section('user-index')
@parent

@if(!($isMany ?? false))
    {{-- Modale ActiveUI Root : Lien temporaire à usage unique (20 s) --}}
    <x-ui.modal
        id="user-impersonation-modal"
        name="user-impersonation"
        :title="__('Lien temporaire d’assistance (20 s)')"
        size="md"
        :flush="true"
    >
        <div class="flex min-h-0 flex-1 flex-col">
            <div data-aui-modal-body class="flex-1 space-y-3 overflow-y-auto p-5">
                <p class="text-xs" style="color: var(--aui-text-muted);">
                    {{ __('Compte cible :') }}
                    <strong style="color: var(--aui-text);" id="user-impersonation-target-name">—</strong>
                    (<span id="user-impersonation-target-email">—</span>)
                </p>

                <div id="user-impersonation-loading" class="hidden py-4 text-center text-xs" style="color: var(--aui-text-muted);">
                    <i class="fas fa-spinner fa-spin mr-1.5"></i>{{ __('Génération du lien sécurisé...') }}
                </div>

                <div id="user-impersonation-error"
                     class="hidden rounded-lg border px-3.5 py-2.5 text-xs"
                     style="background-color: var(--aui-status-danger-soft); border-color: var(--aui-status-danger-border); color: var(--aui-status-danger-text);"></div>

                <div id="user-impersonation-content" class="hidden space-y-3">
                    <div class="flex items-center gap-2">
                        <input type="text"
                               id="user-impersonation-url"
                               class="aui-input aui-input-sm flex-1 font-mono font-semibold"
                               readonly
                               value="">
                        <button type="button" id="user-impersonation-copy-btn" class="aui-btn aui-btn-primary aui-btn-sm shrink-0">
                            <i class="fas fa-copy"></i>
                            <span>{{ __('Copier') }}</span>
                        </button>
                    </div>

                    <div class="flex items-center justify-between text-xs">
                        <span style="color: var(--aui-text-secondary);">
                            {{ __('Expiration :') }}
                            <span id="user-impersonation-countdown" class="aui-badge aui-badge-warning aui-tabular ml-1">20 s</span>
                        </span>
                        <span id="user-impersonation-copy-feedback"
                              class="hidden font-semibold"
                              style="color: var(--aui-status-success-text);">
                            <i class="fas fa-check mr-1"></i>{{ __('Lien copié') }}
                        </span>
                    </div>

                    <div class="flex items-start gap-2 rounded-lg border px-3 py-2.5 text-xs"
                         style="background-color: var(--aui-status-info-soft); border-color: var(--aui-status-info-border); color: var(--aui-status-info-text);">
                        <i class="fas fa-user-shield mt-0.5 shrink-0"></i>
                        <span>{{ __('Usage unique. Ouvrez ce lien dans une fenêtre de navigation privée pour ne pas remplacer votre session Root actuelle.') }}</span>
                    </div>
                </div>
            </div>

            <div class="aui-modal-footer justify-between">
                <button type="button" id="user-impersonation-regenerate-btn" class="aui-btn aui-btn-soft aui-btn-sm">
                    <i class="fas fa-sync-alt"></i>
                    <span>{{ __('Régénérer (20 s)') }}</span>
                </button>
                <button type="button"
                        class="aui-btn aui-btn-secondary aui-btn-sm"
                        @click="$store.activeUi.closeModal('user-impersonation')">
                    <span>{{ __('Fermer') }}</span>
                </button>
            </div>
        </div>
    </x-ui.modal>

    @push('scripts')
    <script>
    (function () {
        if (window.__userCustomActionsInit) return;
        window.__userCustomActionsInit = true;

        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        const initPasswordUrlTemplate = @json(route('users.initPassword', ['id' => ':id']));
        const impersonationUrlTemplate = @json(route('users.impersonationLink', ['id' => ':id']));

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

        // 1) Action AJAX initPassword
        window.addEventListener('user:init-password', async (event) => {
            const user = event.detail?.user;
            const channel = event.detail?.channel || 'user';
            if (!user?.id) return;

            let confirmed = false;
            if (window.GappUI?.Notifier?.confirm) {
                confirmed = await window.GappUI.Notifier.confirm({
                    title: 'Réinitialiser le mot de passe ?',
                    text: `Le mot de passe de ${user.name || user.email} sera réinitialisé à "12345678".`,
                    confirmText: 'Réinitialiser',
                    cancelText: 'Annuler',
                });
            } else {
                confirmed = window.confirm(`Réinitialiser le mot de passe de ${user.name || user.email} à "12345678" ?`);
            }

            if (!confirmed) return;

            try {
                const response = await fetch(initPasswordUrlTemplate.replace(':id', user.id), {
                    method: 'GET',
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    credentials: 'same-origin',
                });
                const payload = await response.json().catch(() => ({}));
                if (!response.ok) {
                    throw new Error(payload.message || 'Erreur lors de la réinitialisation.');
                }

                window.dispatchEvent(new CustomEvent('gapp:saved', {
                    detail: { entity: 'user', channel },
                }));

                notify('success', payload.message || 'Mot de passe réinitialisé avec succès.');
            } catch (err) {
                notify('error', err.message || 'Erreur lors de la réinitialisation.');
            }
        });

        // 2) Modale Lien temporaire Root (20 s)
        let currentTargetUser = null;
        let countdownTimer = null;

        function stopCountdown() {
            if (countdownTimer) {
                clearInterval(countdownTimer);
                countdownTimer = null;
            }
        }

        function startCountdown(seconds) {
            stopCountdown();
            let remaining = Math.max(0, Number(seconds) || 20);
            const badge = document.getElementById('user-impersonation-countdown');
            const urlInput = document.getElementById('user-impersonation-url');

            const render = () => {
                if (!badge) return;
                if (remaining > 0) {
                    badge.className = remaining <= 5
                        ? 'aui-badge aui-badge-danger aui-tabular ml-1'
                        : 'aui-badge aui-badge-warning aui-tabular ml-1';
                    badge.textContent = `${remaining} s`;
                } else {
                    badge.className = 'aui-badge aui-badge-danger aui-tabular ml-1';
                    badge.textContent = 'Expiré (0 s)';
                    if (urlInput) {
                        urlInput.value = '';
                    }
                    stopCountdown();
                }
            };

            render();
            countdownTimer = setInterval(() => {
                remaining -= 1;
                render();
            }, 1000);
        }

        async function generateLinkFor(user) {
            const loadingEl = document.getElementById('user-impersonation-loading');
            const errorEl = document.getElementById('user-impersonation-error');
            const contentEl = document.getElementById('user-impersonation-content');
            const urlInput = document.getElementById('user-impersonation-url');
            const copyFeedback = document.getElementById('user-impersonation-copy-feedback');

            stopCountdown();
            if (copyFeedback) copyFeedback.classList.add('hidden');
            if (errorEl) {
                errorEl.textContent = '';
                errorEl.classList.add('hidden');
            }
            if (contentEl) contentEl.classList.add('hidden');
            if (loadingEl) loadingEl.classList.remove('hidden');

            try {
                const response = await fetch(impersonationUrlTemplate.replace(':id', user.id), {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': csrfToken,
                    },
                    credentials: 'same-origin',
                    body: JSON.stringify({}),
                });
                const payload = await response.json().catch(() => ({}));
                if (!response.ok || !payload?.data?.url) {
                    throw new Error(payload?.message || 'Impossible de générer le lien temporaire.');
                }

                if (urlInput) urlInput.value = payload.data.url;
                if (contentEl) contentEl.classList.remove('hidden');
                startCountdown(payload.data.expires_in || 20);
            } catch (err) {
                if (errorEl) {
                    errorEl.textContent = err.message;
                    errorEl.classList.remove('hidden');
                }
            } finally {
                if (loadingEl) loadingEl.classList.add('hidden');
            }
        }

        window.addEventListener('user:open-impersonation', (event) => {
            const user = event.detail?.user;
            if (!user?.id) return;

            currentTargetUser = user;
            const nameEl = document.getElementById('user-impersonation-target-name');
            const emailEl = document.getElementById('user-impersonation-target-email');
            if (nameEl) nameEl.textContent = user.name || `#${user.id}`;
            if (emailEl) emailEl.textContent = user.email || '';

            const store = window.Alpine?.store?.('activeUi');
            if (store && typeof store.openModal === 'function') {
                store.openModal('user-impersonation');
            }

            generateLinkFor(user);
        });

        document.addEventListener('click', async (event) => {
            if (event.target.closest('#user-impersonation-copy-btn')) {
                const urlInput = document.getElementById('user-impersonation-url');
                const copyFeedback = document.getElementById('user-impersonation-copy-feedback');
                if (!urlInput || !urlInput.value) return;

                try {
                    if (navigator.clipboard && navigator.clipboard.writeText) {
                        await navigator.clipboard.writeText(urlInput.value);
                    } else {
                        urlInput.select();
                        document.execCommand('copy');
                    }
                    if (copyFeedback) copyFeedback.classList.remove('hidden');
                } catch (_) {
                    urlInput.select();
                }
            }

            if (event.target.closest('#user-impersonation-regenerate-btn')) {
                if (currentTargetUser) {
                    generateLinkFor(currentTargetUser);
                }
            }
        });

        document.addEventListener('DOMContentLoaded', () => {
            const modalEl = document.querySelector('[data-aui-modal-name="user-impersonation"]');
            if (modalEl) {
                modalEl.addEventListener('gapp:modal-closed', stopCountdown);
            }
        });
    })();
    </script>
    @endpush
@endif
@endsection
