@props([
    'id',
    'name',
    'required' => false,
    'placeholder' => 'YYYY-MM-DD HH:mm',
    'help' => null,
    'onChange' => null,
])

<input
    id="{{ $id }}"
    name="{{ $name }}"
    type="text"
    {{ $attributes->class(['aui-input', 'datetimepicker']) }}
    :class="{ 'aui-input-error': errors.{{ $name }} }"
    @if($required) :required="mode !== 'bulk'" @endif
    :readonly="isReadOnly('{{ $name }}')"
    :disabled="isLocked('{{ $name }}')"
    placeholder="{{ $placeholder }}"
    x-model="form.{{ $name }}"
    @input="markBulkField('{{ $name }}')"
    @if(filled($onChange)) @change="triggerFieldHandler('{{ $onChange }}', '{{ $name }}', $event.target.value)" @endif
>

@if(filled($help))
    <p class="mt-1 text-[11px]" style="color: var(--aui-text-muted);">{{ $help }}</p>
@endif
