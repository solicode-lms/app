<input
    id="{{ $modalIdPrefix }}_note"
    name="note"
    type="number"
    step="0.25"
    min="0"
    :max="mode !== 'bulk' && form.bareme !== null && form.bareme !== '' ? form.bareme : ''"
    class="aui-input aui-tabular"
    :class="{ 'aui-input-error': errors.note }"
    :readonly="isReadOnly('note')"
    :disabled="isLocked('note') || (mode !== 'bulk' && form.bareme !== null && form.bareme !== '' && Number(form.bareme) <= 0)"
    placeholder="{{ __('PkgApprentissage::realisationUaPrototype.note') }}"
    x-model="form.note"
    @input="markBulkField('note')"
>
<p class="mt-1 text-xs aui-tabular"
   style="color: var(--aui-text-muted);"
   x-show="mode === 'bulk' || (form.bareme !== null && form.bareme !== '' && Number(form.bareme) > 0)"
   x-text="mode === 'bulk' ? '{{ __('Plafonnée automatiquement au barème de chaque unité') }}' : ('Barème : 0 à ' + Number(form.bareme).toFixed(2))"></p>
