<div x-data="{
         iframeSrc: '',
         externalUrl: '',
         loading: false,
         open(detail) {
             const nextUrl = detail?.url || '';
             if (!nextUrl) return;
             this.externalUrl = detail?.externalUrl || nextUrl;
             this.loading = true;
             this.iframeSrc = nextUrl + (nextUrl.includes('?') ? '&' : '?') + '_ts=' + Date.now();
             $store.activeUi.openModal('w06-suivi-accompagnements-modal', {
                 title: detail?.title || @js(__('Suivi des accompagnements')),
             });
         },
         onModalClosed() {
             this.iframeSrc = '';
             this.loading = false;
             window.dispatchEvent(new CustomEvent('gapp:saved', {
                 detail: { entity: 'widgetUtilisateur', channel: 'widgetUtilisateur' }
             }));
         }
     }"
     x-init="$nextTick(() => {
         const modalEl = document.querySelector('[data-aui-modal-name=\'w06-suivi-accompagnements-modal\']');
         if (modalEl && !modalEl.dataset.w06CloseBound) {
             modalEl.dataset.w06CloseBound = '1';
             modalEl.addEventListener('gapp:modal-closed', () => onModalClosed());
         }
     })"
     @gapp-open-w06-suivi-modal.window="open($event.detail)">
    <div>
        <x-ui.modal name="w06-suivi-accompagnements-modal"
                    title="{{ __('Suivi des accompagnements') }}"
                    size="2xl"
                    :flush="true">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b px-4 py-2 text-xs"
                 style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                <span class="flex items-center gap-1.5" style="color: var(--aui-text-muted);">
                    <i class="fas fa-hands-helping"></i>
                    <span>{{ __('Historique complet des suivis d’accompagnement (À accompagner & Traités).') }}</span>
                </span>
                <a x-show="externalUrl"
                   :href="externalUrl"
                   target="_blank"
                   rel="noopener"
                   class="aui-btn aui-btn-secondary aui-btn-xs">
                    <i class="fas fa-external-link-alt"></i>
                    <span>{{ __('Ouvrir en pleine page') }}</span>
                </a>
            </div>

            <div class="relative flex-1 bg-[var(--aui-bg)]" style="min-height: 75vh;">
                <div x-show="loading"
                     x-cloak
                     class="absolute inset-0 z-10 flex items-center justify-center gap-2 text-xs"
                     style="background-color: var(--aui-surface); color: var(--aui-text-muted);">
                    <span class="aui-spinner"></span>
                    <span>{{ __('Chargement du suivi des accompagnements...') }}</span>
                </div>
                <template x-if="iframeSrc">
                    <iframe :src="iframeSrc"
                            @load="loading = false"
                            class="h-[75vh] w-full border-0"
                            title="{{ __('Suivi des accompagnements') }}"></iframe>
                </template>
            </div>
        </x-ui.modal>
    </div>
</div>
