<select
    id="{{ $modalIdPrefix }}_tache_id"
    name="tache_id"
    class="aui-select select2"
    :class="{ 'is-invalid': errors.tache_id }"
    :required="mode === 'create'"
    :disabled="isLocked('tache_id') || isReadOnly('tache_id')"
>
    <option value="">{{ __('Sélectionnez une option') }}</option>
    @foreach(($taches ?? collect()) as $tache)
        <option value="{{ $tache->id }}">
            {{ $tache }}
        </option>
    @endforeach
</select>
