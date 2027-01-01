@props([
    'id',
    'name',
    'step' => null,
    'min' => null,
    'max' => null,
    'required' => false,
    'placeholder' => '',
    'prefix' => null,
    'suffix' => null,
    'help' => null,
    'onChange' => null,
])

@php
    $hasAdornment = filled($prefix) || filled($suffix);
@endphp

@if($hasAdornment)
<div class="flex items-stretch">
    @if(filled($prefix))
        <span class="inline-flex items-center rounded-l-lg border border-r-0 px-2.5 text-xs"
              style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle); color: var(--aui-text-muted);">{{ $prefix }}</span>
    @endif
@endif
<input
    id="{{ $id }}"
    name="{{ $name }}"
    type="number"
    @if(filled($step)) step="{{ $step }}" @endif
    @if(!is_null($min) && $min !== '') min="{{ $min }}" @endif
    @if(!is_null($max) && $max !== '') max="{{ $max }}" @endif
    {{ $attributes->class([
        'aui-input',
        'aui-tabular',
        'rounded-l-none' => filled($prefix),
        'rounded-r-none' => filled($suffix),
    ]) }}
    :class="{ 'aui-input-error': errors.{{ $name }} }"
    @if($required) :required="mode !== 'bulk'" @endif
    :readonly="isReadOnly('{{ $name }}')"
    :disabled="isLocked('{{ $name }}')"
    placeholder="{{ $placeholder }}"
    x-model="form.{{ $name }}"
    @input="markBulkField('{{ $name }}')"
    @if(filled($onChange)) @change="triggerFieldHandler('{{ $onChange }}', '{{ $name }}', $event.target.value)" @endif
>
@if($hasAdornment)
    @if(filled($suffix))
        <span class="inline-flex items-center rounded-r-lg border border-l-0 px-2.5 text-xs"
              style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle); color: var(--aui-text-muted);">{{ $suffix }}</span>
    @endif
</div>
@endif

@if(filled($help))
    <p class="mt-1 text-[11px]" style="color: var(--aui-text-muted);">{{ $help }}</p>
@endif
