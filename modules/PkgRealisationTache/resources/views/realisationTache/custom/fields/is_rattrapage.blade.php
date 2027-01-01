<label for="{{ $modalIdPrefix }}_is_rattrapage"
       class="mt-1.5 inline-flex cursor-pointer items-center gap-2.5 text-sm"
       style="color: var(--aui-text);">
    <input
        type="checkbox"
        class="aui-switch"
        id="{{ $modalIdPrefix }}_is_rattrapage"
        name="is_rattrapage"
        :disabled="isLocked('is_rattrapage') || isReadOnly('is_rattrapage')"
        x-model="form.is_rattrapage"
        @change="markBulkField('is_rattrapage')"
    >
    <span x-text="form.is_rattrapage ? '{{ __('Oui (rattrapage)') }}' : '{{ __('Non (1er essai)') }}'"></span>
</label>
