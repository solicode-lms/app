{{-- Surcharge unitaire champ `scope` : liste fermée des 4 portées YAML-First --}}
<select
    id="{{ $modalIdPrefix }}_scope"
    name="scope"
    class="aui-select"
    :class="{ 'aui-input-error': errors.scope }"
    :required="mode !== 'bulk'"
    :disabled="isLocked('scope') || isReadOnly('scope')"
    x-model="form.scope"
    @change="markBulkField('scope'); window.dispatchEvent(new CustomEvent('gapp-directive-context-changed', { detail: { channel: '{{ $channel }}' } }))"
>
    <option value="project">{{ __('Projet (Niveau 0)') }}</option>
    <option value="entity">{{ __('Entité (Niveau 1)') }}</option>
    <option value="attribute">{{ __('Attribut (Niveau 2)') }}</option>
    <option value="relation">{{ __('Relation (Niveau 3)') }}</option>
</select>
