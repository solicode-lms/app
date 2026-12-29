<div x-data="{
         currentUrl: '',
         html: '',
         loading: false,
         errorMessage: '',
         _abortCtrl: null,
         open(detail) {
             const url = detail?.url || '';
             if (!url) return;
             $store.activeUi.openModal('widget-detail-modal', {
                 title: detail?.title || @js(__('Détail de l\'indicateur')),
             });
             this.load(url);
         },
         async load(url) {
             if (!url) return;
             if (this._abortCtrl) {
                 try { this._abortCtrl.abort(); } catch (_) {}
             }
             this._abortCtrl = new AbortController();
             this.currentUrl = url;
             this.loading = true;
             this.errorMessage = '';
             const separator = url.includes('?') ? '&' : '?';
             const fetchUrl = url + separator + 'modal=1&_ts=' + Date.now();
             try {
                 const res = await fetch(fetchUrl, {
                     method: 'GET',
                     headers: {
                         'Accept': 'text/html, */*',
                         'X-Requested-With': 'XMLHttpRequest',
                     },
                     credentials: 'same-origin',
                     signal: this._abortCtrl.signal,
                 });
                 if (!res.ok) {
                     throw new Error('HTTP ' + res.status);
                 }
                 this.html = await res.text();
             } catch (err) {
                 if (err?.name === 'AbortError') return;
                 this.errorMessage = @js(__('Impossible de charger les détails de l\'indicateur.'));
             } finally {
                 this.loading = false;
             }
         },
         onModalClosed() {
             if (this._abortCtrl) {
                 try { this._abortCtrl.abort(); } catch (_) {}
                 this._abortCtrl = null;
             }
             this.html = '';
             this.currentUrl = '';
             this.errorMessage = '';
             this.loading = false;
         }
     }"
     x-init="$nextTick(() => {
         const modalEl = document.querySelector('[data-aui-modal-name=\'widget-detail-modal\']');
         if (modalEl && !modalEl.dataset.widgetDetailBound) {
             modalEl.dataset.widgetDetailBound = '1';
             modalEl.addEventListener('gapp:modal-closed', () => onModalClosed());
         }
     })"
     @gapp-open-widget-detail-modal.window="open($event.detail)"
     @gapp-widget-detail-navigate.window="load($event.detail?.url || currentUrl)">
    <x-ui.modal name="widget-detail-modal"
                title="{{ __('Détail de l\'indicateur') }}"
                size="2xl"
                :compactHeader="true"
                bodyClass="p-3.5">
        <x-slot:headerActions>
            <a x-show="currentUrl"
               :href="currentUrl"
               target="_blank"
               rel="noopener"
               class="aui-btn aui-btn-ghost aui-btn-icon-sm"
               title="{{ __('Ouvrir en pleine page') }}"
               aria-label="{{ __('Ouvrir en pleine page') }}">
                <i class="fas fa-external-link-alt text-[11px]"></i>
            </a>
            <button type="button"
                    x-show="html"
                    onclick="window.print()"
                    class="aui-btn aui-btn-ghost aui-btn-icon-sm hidden md:inline-flex"
                    title="{{ __('Imprimer') }}"
                    aria-label="{{ __('Imprimer') }}">
                <i class="fas fa-print text-[11px]"></i>
            </button>
        </x-slot:headerActions>

        <div x-show="loading && !html"
             x-cloak
             class="flex min-h-[240px] items-center justify-center gap-2 text-xs"
             style="color: var(--aui-text-muted);">
            <span class="aui-spinner"></span>
            <span>{{ __('Chargement des détails...') }}</span>
        </div>

        <div x-show="loading && html"
             x-cloak
             class="mb-3 inline-flex items-center gap-2 rounded-md border px-2.5 py-1 text-xs"
             style="background-color: var(--aui-surface-subtle); border-color: var(--aui-border); color: var(--aui-text-muted);">
            <span class="aui-spinner"></span>
            <span>{{ __('Actualisation des données...') }}</span>
        </div>

        <div x-show="errorMessage"
             x-cloak
             class="aui-alert aui-alert-danger text-xs">
            <i class="fas fa-exclamation-triangle"></i>
            <span x-text="errorMessage"></span>
        </div>

        <div x-show="html && !errorMessage"
             class="transition-opacity duration-150"
             :class="loading ? 'opacity-60 pointer-events-none' : 'opacity-100'"
             x-html="html"></div>
    </x-ui.modal>
</div>
