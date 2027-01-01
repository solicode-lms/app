<div x-data="{ get rt() { return $store.rtModals?.get(channel) || {}; } }">
    <template x-if="mode === 'edit' && rt.hasUaEvaluation?.()">
        <div class="flex flex-wrap items-center justify-between gap-2 rounded-lg border px-3 py-2 text-xs"
             style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
            <span class="aui-tabular font-semibold" style="color: var(--aui-text);"
                  x-text="(form.note !== null && form.note !== undefined && form.note !== '' ? Number(form.note).toFixed(2) : '—') + (rt.currentBareme?.() !== null && rt.currentBareme?.() !== undefined ? ' / ' + Number(rt.currentBareme()).toFixed(2) : '')"></span>
            <button type="button"
                    class="aui-btn aui-btn-soft aui-btn-xs"
                    @click="activeTab = rt.isPrototypeEvaluation?.() ? 'realisationUaPrototypes' : 'realisationUaProjets'">
                <i class="fas fa-cogs text-[10px]"></i>
                <span x-text="rt.isPrototypeEvaluation?.() ? '{{ __('Évaluer UA Prototype') }}' : '{{ __('Évaluer UA Projet') }}'"></span>
            </button>
        </div>
    </template>
    <template x-if="!(mode === 'edit' && rt.hasUaEvaluation?.())">
        <div>
            <input
                id="{{ $modalIdPrefix }}_note"
                name="note"
                type="number"
                step="0.25"
                min="0"
                :max="rt.currentBareme?.() !== null && rt.currentBareme?.() !== undefined ? rt.currentBareme() : null"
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
               x-show="rt.noteHintText?.()"
               x-text="rt.noteHintText?.()"></p>
        </div>
    </template>
</div>
