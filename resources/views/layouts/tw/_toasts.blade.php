<div class="pointer-events-none fixed bottom-4 right-4 flex w-full max-w-sm flex-col gap-2 px-4 sm:px-0"
     style="z-index: var(--aui-z-toast);"
     aria-live="polite">
    <template x-for="toast in $store.activeUi.toasts" :key="toast.id">
        <div x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 translate-y-2"
             x-transition:enter-end="opacity-100 translate-y-0"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100 translate-y-0"
             x-transition:leave-end="opacity-0 translate-y-2"
             class="pointer-events-auto flex items-start gap-3 rounded-lg border px-3.5 py-3 text-xs"
             :style="{
                 backgroundColor: `var(--aui-status-${toast.type}-soft, var(--aui-surface))`,
                 borderColor: `var(--aui-status-${toast.type}-border, var(--aui-border))`,
                 color: `var(--aui-status-${toast.type}-text, var(--aui-text))`,
                 boxShadow: 'var(--aui-shadow-md)'
             }">
            <i class="mt-0.5 shrink-0 text-sm fas"
               :class="{
                   'fa-info-circle': toast.type === 'info',
                   'fa-check-circle': toast.type === 'success',
                   'fa-exclamation-triangle': toast.type === 'warning' || toast.type === 'amber',
                   'fa-times-circle': toast.type === 'danger'
               }"></i>
            <div class="min-w-0 flex-1">
                <p x-show="toast.title" x-text="toast.title" class="font-semibold"></p>
                <p x-text="toast.message" class="mt-0.5"></p>
            </div>
            <button type="button"
                    @click="$store.activeUi.dismissToast(toast.id)"
                    class="shrink-0 rounded p-0.5 opacity-75 hover:opacity-100"
                    aria-label="Fermer la notification">
                <i class="fas fa-times"></i>
            </button>
        </div>
    </template>
</div>
