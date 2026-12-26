<div class="pointer-events-none fixed bottom-4 right-4 flex w-full max-w-2xl flex-col items-end gap-2 px-4 sm:px-0"
     style="z-index: var(--aui-z-toast);"
     aria-live="polite">
    <template x-for="toast in $store.activeUi.toasts" :key="toast.id">
        <div x-data="{ copied: false }"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 translate-y-2"
             x-transition:enter-end="opacity-100 translate-y-0"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100 translate-y-0"
             x-transition:leave-end="opacity-0 translate-y-2"
             @mouseenter="$store.activeUi.pauseToast(toast.id)"
             @mouseleave="$store.activeUi.resumeToast(toast.id)"
             @focusin="$store.activeUi.pauseToast(toast.id)"
             @focusout="$store.activeUi.resumeToast(toast.id)"
             class="aui-toast pointer-events-auto flex items-start gap-3 rounded-lg border px-3.5 py-3 text-xs"
             :class="{ 'aui-toast--expanded': (toast.hovered || toast.pinned) && (toast.type === 'danger' || (toast.message && toast.message.length > 120)) }"
             :style="{
                 backgroundColor: `var(--aui-status-${toast.type}-soft, var(--aui-surface))`,
                 borderColor: (toast.type === 'danger' && (toast.hovered || toast.pinned))
                     ? 'var(--aui-status-danger)'
                     : `var(--aui-status-${toast.type}-border, var(--aui-border))`,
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
                <p x-text="toast.message"
                   class="mt-0.5 select-text whitespace-pre-line break-words leading-relaxed"
                   :class="(toast.hovered || toast.pinned) && (toast.type === 'danger' || (toast.message && toast.message.length > 120)) ? 'max-h-[65vh] overflow-y-auto pr-1' : 'line-clamp-3'"></p>

                <p x-show="toast.details && (toast.hovered || toast.pinned)"
                   x-text="toast.details"
                   class="mt-1.5 max-h-40 overflow-y-auto rounded border px-2 py-1.5 font-mono text-[11px] select-text whitespace-pre-line break-words"
                   style="border-color: var(--aui-border); background-color: var(--aui-surface); color: var(--aui-text-secondary);"></p>

                <div x-show="toast.type === 'danger' || (toast.message && toast.message.length > 120)"
                     class="mt-2 flex flex-wrap items-center gap-1.5 border-t pt-1.5"
                     style="border-color: var(--aui-border);">
                    <button type="button"
                            @click="$store.activeUi.togglePinToast(toast.id)"
                            class="inline-flex items-center gap-1 rounded px-1.5 py-0.5 text-[11px] font-medium transition hover:opacity-100"
                            :class="toast.pinned ? 'opacity-100 underline' : 'opacity-80'"
                            :aria-pressed="toast.pinned ? 'true' : 'false'">
                        <i class="fas fa-thumbtack text-[10px]"></i>
                        <span x-text="toast.pinned ? 'Épinglé' : 'Épingler / Agrandir'"></span>
                    </button>

                    <template x-if="toast.type === 'danger'">
                        <div class="inline-flex flex-wrap items-center gap-1.5">
                            <button type="button"
                                    @click="$store.activeUi.copyText(toast.details ? `${toast.title ? toast.title + ' : ' : ''}${toast.message}\n${toast.details}` : toast.message); copied = true; window.setTimeout(() => copied = false, 1500)"
                                    class="inline-flex items-center gap-1 rounded px-1.5 py-0.5 text-[11px] font-medium opacity-80 transition hover:opacity-100">
                                <i class="fas text-[10px]" :class="copied ? 'fa-check' : 'fa-copy'"></i>
                                <span x-text="copied ? 'Copié' : 'Copier'"></span>
                            </button>

                            <button type="button"
                                    @click="$store.activeUi.openErrorHistory()"
                                    class="inline-flex items-center gap-1 rounded px-1.5 py-0.5 text-[11px] font-medium opacity-80 transition hover:opacity-100">
                                <i class="fas fa-history text-[10px]"></i>
                                <span>Journal</span>
                            </button>
                        </div>
                    </template>
                </div>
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
