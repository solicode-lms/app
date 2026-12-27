@props([
    'id',
    'name',
    'fieldKey' => null,
    'multiple' => false,
    'required' => false,
    'color' => false,
    'placeholder' => null,
    'help' => null,
    'onChange' => null,
])

@php
    $key = $fieldKey ?? str_replace('[]', '', $name);
@endphp

<select
    id="{{ $id }}"
    name="{{ $multiple ? $name . '[]' : $name }}"
    {{ $attributes->class(['aui-select', 'select2', 'select2Color' => (bool) $color]) }}
    :class="{ 'aui-input-error': errors.{{ $key }} }"
    @if($required && !$multiple) :required="mode !== 'bulk'" @endif
    :disabled="isLocked('{{ $key }}') || isReadOnly('{{ $key }}')"
    @if($multiple) multiple="multiple" @endif
    @if(filled($onChange)) data-gapp-on-change="{{ $onChange }}" @endif
>
    @if(!$multiple && $placeholder !== false)
        <option value="">{{ $placeholder ?? __('Sélectionnez une option') }}</option>
    @endif
    {{ $slot }}
</select>

@if(filled($help))
    <p class="mt-1 text-[11px]" style="color: var(--aui-text-muted);">{{ $help }}</p>
@endif
