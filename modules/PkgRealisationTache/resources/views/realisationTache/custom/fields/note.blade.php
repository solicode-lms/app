<div>
    <template x-if="mode === 'edit' && $store.rtModals.hasUaEvaluation(channel, mode)">
        <div class="flex flex-wrap items-center justify-between gap-2 rounded-lg border px-3 py-2 text-xs"
             style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
            <span class="aui-tabular font-semibold" style="color: var(--aui-text);"
                  x-text="(form.note !== null && form.note !== undefined && form.note !== '' ? Number(form.note).toFixed(2) : '—') + ($store.rtModals.currentBareme(channel) !== null && $store.rtModals.currentBareme(channel) !== undefined ? ' / ' + Number($store.rtModals.currentBareme(channel)).toFixed(2) : '')"></span>
            <button type="button"
                    class="aui-btn aui-btn-soft aui-btn-xs"
                    @click="activeTab = $store.rtModals.isPrototypeEvaluation(channel) ? 'realisationUaPrototypes' : 'realisationUaProjets'">
                <i class="fas fa-cogs text-[10px]"></i>
                <span x-text="$store.rtModals.isPrototypeEvaluation(channel) ? '{{ __('Évaluer UA Prototype') }}' : '{{ __('Évaluer UA Projet') }}'"></span>
            </button>
        </div>
    </template>
    <template x-if="mode === 'edit' && !$store.rtModals.hasUaEvaluation(channel, mode) && $store.rtModals.isNotePendingMeta(channel, mode)">
        <div class="flex items-center justify-between gap-2 rounded-lg border px-3 py-2 text-xs"
             style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle); color: var(--aui-text-muted);">
            <span class="aui-tabular font-semibold"
                  x-text="form.note !== null && form.note !== undefined && form.note !== '' ? Number(form.note).toFixed(2) : '—'"></span>
            <span><i class="fas fa-spinner fa-spin text-[10px]"></i></span>
        </div>
    </template>
    <template x-if="!(mode === 'edit' && ($store.rtModals.hasUaEvaluation(channel, mode) || $store.rtModals.isNotePendingMeta(channel, mode)))">
        <div>
            <input
                id="{{ $modalIdPrefix }}_note"
                name="note"
                type="number"
                step="0.25"
                min="0"
                :max="$store.rtModals.currentBareme(channel) !== null && $store.rtModals.currentBareme(channel) !== undefined ? $store.rtModals.currentBareme(channel) : null"
                class="aui-input aui-tabular"
                :class="{ 'is-invalid': errors.note }"
                :readonly="isReadOnly('note')"
                :disabled="isLocked('note')"
                placeholder="{{ __('PkgRealisationTache::realisationTache.note') }}"
                x-model="form.note"
                @input="markBulkField('note')"
            >
            <p class="mt-1 text-xs gapp-note-bareme-hint"
               style="color: var(--aui-text-muted);"
               x-show="$store.rtModals.noteHintText(channel)"
               x-text="$store.rtModals.noteHintText(channel)"></p>
        </div>
    </template>
</div>
