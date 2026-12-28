{{-- Surcharge unitaire champ `display` : modes UI natifs des relations Gapp --}}
<select
    id="{{ $modalIdPrefix }}_display"
    name="display"
    class="aui-select"
    :class="{ 'aui-input-error': errors.display }"
    :disabled="isLocked('display') || isReadOnly('display')"
    x-model="form.display"
    @change="markBulkField('display')"
>
    <option value="">{{ __('— Défaut —') }}</option>
    <option value="searchable_select">searchable_select</option>
    <option value="tags">tags</option>
    <option value="repeater_table">repeater_table</option>
    <option value="relation_manager_tab">relation_manager_tab</option>
</select>
