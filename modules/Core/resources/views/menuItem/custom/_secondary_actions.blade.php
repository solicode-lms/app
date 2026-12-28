@if(auth()->user()?->can('create-menuItem'))
    <div class="aui-crud-subbar-label">
        <i class="fas fa-sliders-h text-[11px]"></i>
        <span>{{ __('Initialisation des menus') }}</span>
    </div>

    <div class="aui-crud-subbar-group"
         x-data="{
             roleId: '',
             isExplicit: true,
             roleLabel: @js(__('Tous les rôles')),
             resetCustom: false,
             submitting: false,
             syncTarget(el) {
                 if (!el) return;
                 this.roleId = el.value;
                 const opt = el.options[el.selectedIndex];
                 this.isExplicit = opt?.dataset?.explicit === '1';
                 this.roleLabel = opt?.textContent?.trim() || @js(__('Tous les rôles'));
             },
             openInitModal() {
                 this.resetCustom = false;
                 this.syncTarget(this.$refs.roleSelect);
                 window.Alpine?.store?.('activeUi')?.openModal('menu-item-init-modal');
             },
             closeInitModal() {
                 window.Alpine?.store?.('activeUi')?.closeModal('menu-item-init-modal');
             },
             notify(type, message) {
                 if (!message) return;
                 if (window.GappUI?.Notifier && typeof window.GappUI.Notifier[type] === 'function') {
                     window.GappUI.Notifier[type](message);
                     return;
                 }
                 const store = window.Alpine?.store?.('activeUi');
                 if (store && typeof store.notify === 'function') {
                     store.notify({ type: type === 'error' ? 'danger' : type, message });
                 }
             },
             async submitInit() {
                 if (this.submitting) return;
                 this.submitting = true;
                 const csrfToken = document.querySelector('meta[name=csrf-token]')?.getAttribute('content') || '';
                 const payload = {
                     role_id: this.roleId ? Number(this.roleId) : null,
                     reset_custom: this.isExplicit ? Boolean(this.resetCustom) : false,
                 };
                 try {
                     const res = await fetch(@js(route('menuItems.syncFromCode')), {
                         method: 'POST',
                         headers: {
                             'Accept': 'application/json',
                             'Content-Type': 'application/json',
                             'X-Requested-With': 'XMLHttpRequest',
                             'X-CSRF-TOKEN': csrfToken,
                         },
                         body: JSON.stringify(payload),
                     });
                     const data = await res.json().catch(() => ({}));
                     if (!res.ok) {
                         throw new Error(data.message || @js(__('Erreur lors de l’initialisation')));
                     }
                     this.closeInitModal();
                     if (data.message) {
                         this.notify('success', data.message);
                     }
                     window.dispatchEvent(new CustomEvent('gapp:saved', {
                         detail: {
                             entity: 'menuItem',
                             channel: @js($channel ?? 'menuItem'),
                             mode: 'sync',
                         },
                     }));
                 } catch (err) {
                     this.notify('error', err?.message || @js(__('Erreur lors de l’initialisation')));
                 } finally {
                     this.submitting = false;
                 }
             }
         }"
         x-init="syncTarget($refs.roleSelect)">
        <select id="select-action-role-id"
                x-ref="roleSelect"
                @change="syncTarget($el)"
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

        <button type="button"
                id="btn-init-role-menus"
                @click="openInitModal()"
                class="aui-btn aui-btn-soft aui-btn-sm"
                title="{{ __('Initialiser ou synchroniser les menus depuis la configuration du code') }}">
            <i class="fas fa-sync-alt"></i>
            <span>{{ __('Initialiser') }}</span>
        </button>

        <x-ui.modal name="menu-item-init-modal"
                    id="menu-item-init-modal"
                    size="sm"
                    :fullscreenable="false"
                    title="{{ __('Initialiser les menus') }}">
            <div class="space-y-3 text-xs" style="color: var(--aui-text);">
                <p>
                    {{ __('Périmètre sélectionné :') }}
                    <strong class="aui-badge aui-badge-brand ml-1" x-text="roleLabel"></strong>
                </p>

                <p class="leading-relaxed" style="color: var(--aui-text-secondary);">
                    <template x-if="isExplicit">
                        <span>{{ __('Synchronise les écrans officiels depuis le code et nettoie les doublons, tout en conservant vos personnalisations manuelles.') }}</span>
                    </template>
                    <template x-if="!isExplicit">
                        <span>{{ __('Génère automatiquement les entrées de menu manquantes à partir des permissions de ce rôle.') }}</span>
                    </template>
                </p>

                @can('edit-menuItem')
                    <label x-show="isExplicit"
                           class="flex cursor-pointer items-start gap-2.5 rounded-lg border p-3 transition-colors"
                           style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                        <input type="checkbox"
                               id="menu-item-init-reset-custom"
                               x-model="resetCustom"
                               class="mt-0.5 rounded border-gray-300">
                        <span class="leading-snug">
                            <span class="block font-semibold" style="color: var(--aui-text);">
                                {{ __("Rétablir le menu d'origine complet") }}
                            </span>
                            <span class="mt-0.5 block text-[11px]" style="color: var(--aui-text-muted);">
                                {{ __('Annule aussi vos modifications manuelles (libellés, ordre et activations personnalisées).') }}
                            </span>
                        </span>
                    </label>
                @endcan
            </div>

            <x-slot:footer>
                <button type="button"
                        class="aui-btn aui-btn-secondary aui-btn-sm"
                        :disabled="submitting"
                        @click="closeInitModal()">
                    {{ __('Annuler') }}
                </button>
                <button type="button"
                        id="menu-item-init-confirm-btn"
                        class="aui-btn aui-btn-primary aui-btn-sm"
                        :disabled="submitting"
                        @click="submitInit()">
                    <i class="fas fa-sync-alt" :class="submitting ? 'fa-spin' : ''"></i>
                    <span x-text="resetCustom && isExplicit ? @js(__('Rétablir le menu')) : @js(__('Initialiser'))"></span>
                </button>
            </x-slot:footer>
        </x-ui.modal>
    </div>
@endif
