{{-- Surcharge unitaire champ `value` : éditeur guidé contextuel (Boolean / Options / Chips / Exemple) --}}
<div class="space-y-2"
     x-data="{
        meta: null,
        toggleChip(val) {
            let list = [];
            try {
                const parsed = JSON.parse(form.value || '[]');
                if (Array.isArray(parsed)) list = parsed.map(String);
            } catch (e) { list = []; }
            const idx = list.indexOf(String(val));
            if (idx >= 0) { list.splice(idx, 1); } else { list.push(String(val)); }
            form.value = JSON.stringify(list);
            markBulkField('value');
        },
        isChipSelected(val) {
            try {
                const parsed = JSON.parse(form.value || '[]');
                return Array.isArray(parsed) && parsed.map(String).includes(String(val));
            } catch (e) { return false; }
        }
     }"
     @gapp-directive-meta-loaded.window="if ($event.detail?.channel === '{{ $channel }}') { meta = $event.detail.meta; }">

    {{-- Mode Boolean --}}
    <template x-if="meta && meta.type === 'Boolean'">
        <div class="inline-flex items-center gap-1.5">
            <button type="button"
                    class="aui-btn aui-btn-sm"
                    :class="String(form.value) === 'true' || String(form.value) === '1' ? 'aui-btn-primary' : 'aui-btn-secondary'"
                    @click="form.value = 'true'; markBulkField('value')">
                <i class="fas fa-check"></i>
                <span>true ({{ __('Oui') }})</span>
            </button>
            <button type="button"
                    class="aui-btn aui-btn-sm"
                    :class="String(form.value) === 'false' || String(form.value) === '0' ? 'aui-btn-primary' : 'aui-btn-secondary'"
                    @click="form.value = 'false'; markBulkField('value')">
                <i class="fas fa-times"></i>
                <span>false ({{ __('Non') }})</span>
            </button>
        </div>
    </template>

    {{-- Propositions contextuelles (chips simples ou multi) --}}
    <template x-if="meta && meta.type !== 'Boolean' && (meta.value_options || []).length > 0">
        <div class="flex flex-wrap gap-1.5">
            <template x-for="opt in meta.value_options" :key="opt.value">
                <button type="button"
                        class="aui-btn aui-btn-xs"
                        :class="meta.value_ui === 'chips_multi'
                            ? (isChipSelected(opt.value) ? 'aui-btn-primary' : 'aui-btn-soft')
                            : (String(form.value) === String(opt.value) ? 'aui-btn-primary' : 'aui-btn-soft')"
                        @click="meta.value_ui === 'chips_multi' ? toggleChip(opt.value) : (form.value = opt.value, markBulkField('value'))"
                        x-text="opt.label"></button>
            </template>
        </div>
    </template>

    {{-- Zone de saisie texte / JSON toujours synchronisée --}}
    <textarea
        id="{{ $modalIdPrefix }}_value"
        name="value"
        rows="3"
        class="aui-textarea font-mono text-xs"
        :class="{ 'aui-input-error': errors.value }"
        placeholder="{{ __('Valeur scalaire ou JSON (ex. true, full_crud, [\"create\",\"edit\"])') }}"
        x-model="form.value"
        @input="markBulkField('value')"
    ></textarea>
</div>
