@props([
    'id',
    'name',
    'rows' => 4,
    'richtext' => false,
    'required' => false,
    'placeholder' => '',
    'help' => null,
    'onChange' => null,
])

<textarea
    id="{{ $id }}"
    name="{{ $name }}"
    rows="{{ $rows }}"
    {{ $attributes->class(['aui-textarea', 'richText' => (bool) $richtext]) }}
    :class="{ 'aui-input-error': errors.{{ $name }} }"
    @if($required) :required="mode !== 'bulk'" @endif
    :readonly="isReadOnly('{{ $name }}')"
    :disabled="isLocked('{{ $name }}')"
    @if(filled($placeholder)) placeholder="{{ $placeholder }}" @endif
    x-model="form.{{ $name }}"
    @input="markBulkField('{{ $name }}')"
    @if(filled($onChange)) @change="triggerFieldHandler('{{ $onChange }}', '{{ $name }}', $event.target.value)" @endif
></textarea>

@if(filled($help))
    <p class="mt-1 text-[11px]" style="color: var(--aui-text-muted);">{{ $help }}</p>
@endif
