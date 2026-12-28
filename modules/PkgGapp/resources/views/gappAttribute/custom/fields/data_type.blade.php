{{-- Surcharge unitaire champ `data_type` : types FieldTypeEnum --}}
<select
    id="{{ $modalIdPrefix }}_data_type"
    name="data_type"
    class="aui-select"
    :class="{ 'aui-input-error': errors.data_type }"
    :required="mode !== 'bulk'"
    :disabled="isLocked('data_type') || isReadOnly('data_type')"
    x-model="form.data_type"
    @change="markBulkField('data_type')"
>
    @foreach(\Modules\PkgGapp\App\Enums\FieldTypeEnum::values() as $typeVal)
        <option value="{{ $typeVal }}">{{ $typeVal }}</option>
    @endforeach
</select>
