<label for="{{ $modalIdPrefix }}_is_live_coding"
       class="mt-1.5 inline-flex cursor-pointer items-center gap-2.5 text-sm"
       style="color: var(--aui-text);">
    <input
        type="checkbox"
        class="aui-switch"
        id="{{ $modalIdPrefix }}_is_live_coding"
        name="is_live_coding"
        :disabled="isLocked('is_live_coding') || isReadOnly('is_live_coding')"
        x-model="form.is_live_coding"
        @change="markBulkField('is_live_coding')"
    >
    <span x-text="form.is_live_coding ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></span>
</label>
