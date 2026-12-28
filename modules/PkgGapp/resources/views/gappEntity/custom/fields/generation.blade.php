{{-- Surcharge unitaire champ `generation` : 4 modes officiels Gapp --}}
<select
    id="{{ $modalIdPrefix }}_generation"
    name="generation"
    class="aui-select"
    :class="{ 'aui-input-error': errors.generation }"
    :required="mode !== 'bulk'"
    :disabled="isLocked('generation') || isReadOnly('generation')"
    x-model="form.generation"
    @change="markBulkField('generation')"
>
    <option value="full_crud">full_crud</option>
    <option value="embedded_crud">embedded_crud</option>
    <option value="business_only">business_only</option>
    <option value="none">none</option>
</select>
