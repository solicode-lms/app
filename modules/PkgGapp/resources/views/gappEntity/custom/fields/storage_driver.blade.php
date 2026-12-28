{{-- Surcharge unitaire champ `storage_driver` : sql ou yaml --}}
<select
    id="{{ $modalIdPrefix }}_storage_driver"
    name="storage_driver"
    class="aui-select"
    :class="{ 'aui-input-error': errors.storage_driver }"
    :required="mode !== 'bulk'"
    :disabled="isLocked('storage_driver') || isReadOnly('storage_driver')"
    x-model="form.storage_driver"
    @change="markBulkField('storage_driver')"
>
    <option value="sql">sql (MySQL / Eloquent)</option>
    <option value="yaml">yaml (YamlBase3Service)</option>
</select>
