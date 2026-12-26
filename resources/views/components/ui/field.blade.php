@props([
    'label' => null,
    'for' => null,
    'required' => false,
    'help' => null,
    'error' => null,
])

<div {{ $attributes->merge(['class' => 'flex flex-col']) }}>
    @if ($label)
        <label @if ($for) for="{{ $for }}" @endif class="aui-label">
            <span>{{ $label }}</span>
            @if ($required)
                <span style="color: var(--aui-status-danger);" aria-hidden="true">*</span>
            @endif
        </label>
    @endif

    <div>
        {{ $slot }}
    </div>

    @if ($error)
        <p class="aui-error">
            <i class="fas fa-exclamation-circle mr-1"></i>{{ $error }}
        </p>
    @elseif ($help)
        <p class="aui-help">{{ $help }}</p>
    @endif
</div>
