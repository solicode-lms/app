@props([
    'id',
    'name',
    'yesLabel' => null,
    'noLabel' => null,
    'help' => null,
    'onChange' => null,
])

<label for="{{ $id }}" class="aui-switch mt-1">
    <input
        type="checkbox"
        {{ $attributes->class(['aui-switch-input']) }}
        id="{{ $id }}"
        name="{{ $name }}"
        :disabled="isLocked('{{ $name }}') || isReadOnly('{{ $name }}')"
        x-model="form.{{ $name }}"
        @change="markBulkField('{{ $name }}')@if(filled($onChange)); triggerFieldHandler('{{ $onChange }}', '{{ $name }}', $event.target.checked)@endif"
    >
    <span class="aui-switch-track"></span>
    <span class="text-xs font-medium"
          style="color: var(--aui-text-secondary);"
          x-text="form.{{ $name }} ? '{{ $yesLabel ?? __('Oui') }}' : '{{ $noLabel ?? __('Non') }}'"></span>
</label>

@if(filled($help))
    <p class="mt-1 text-[11px]" style="color: var(--aui-text-muted);">{{ $help }}</p>
@endif
